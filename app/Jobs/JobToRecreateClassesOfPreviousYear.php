<?php

namespace App\Jobs;

use App\Events\DataUpdatedEvent;
use App\Models\Classe;
use App\Models\SchoolYear;
use App\Models\User;
use App\Notifications\RealTimeNotification;
use Illuminate\Bus\Batch;
use Illuminate\Bus\Batchable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Bus;
use Throwable;

/**
 * Orchestrateur : trouve les classes de l'année précédente
 * et lance un batch de JobToRecreateAClasseFromPreviousYear.
 *
 * Détection année précédente :
 *   previous.max_year === current.min_year
 *   (ex: 2023-2024 → 2024-2025)
 */
class JobToRecreateClassesOfPreviousYear implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, Batchable;

    public int $tries = 1;

    public function __construct(
        public string  $tenantId,
        public ?string $domain = null,
        public ?string $taskTitle = "CREATION DES CLASSES DE L'ANNEE PRECEDENTE",
    ) {}

    public function handle(): void
    {
        try {
            tenancy()->initialize($this->tenantId);

            $director = User::first();

            if (!$director) {
                $this->fail("COMPTE DIRECTEUR INEXISTANT");
                return;
            }

            $currentYear = SchoolYear::current()->first();

            if (!$currentYear) {
                $director->notify(new RealTimeNotification(
                    userEmail: $director->email,
                    tenantId:  $this->tenantId,
                    title:     "ECHEC DE LA CREATION",
                    message:   "Aucune année scolaire active.",
                    type:      'error',
                ));
                $this->fail("Aucune année scolaire active");
                return;
            }

            $previousYear = tenant()->previousYear();

            if (!$previousYear) {
                $director->notify(new RealTimeNotification(
                    userEmail: $director->email,
                    tenantId:  $this->tenantId,
                    title:     "ECHEC DE LA CREATION",
                    message:   "Impossible de déterminer l'année scolaire précédente de {$currentYear->slug}.",
                    type:      'error',
                ));
                $this->fail("Année précédente introuvable");
                return;
            }

            // Collecte des IDs classes ayant un accès actif l'année précédente
            // (id doit être dans le SELECT pour que chunkById soit compatible MySQL + DISTINCT)
            $classes = [];

            Classe::query()
                ->where('school_year_id', $previousYear->id)
                ->where('status', 'active')
                ->select(['id'])
                ->chunkById(200, function ($actives_classes) use (&$classes) {
                    foreach ($actives_classes as $classe) {
                        $classes[] = $classe->id;
                    }
                }, column: 'id');

            $classes = array_values(array_unique($classes));

            if (empty($classes)) {
                $director->notify(new RealTimeNotification(
                    userEmail: $director->email,
                    tenantId:  $this->tenantId,
                    title:     "CREATION TERMINEE",
                    message:   "Aucune classe active trouvée dans l'année {$previousYear->slug}.",
                    type:      'info',
                ));
                return;
            }

            $jobs = collect($classes)->map(
                fn (int $classeId) => new JobToRecreateAClasseFromPreviousYear(
                    tenantId:       $this->tenantId,
                    classeId:      $classeId,
                    previousYearId: $previousYear->id,
                    currentYearId:  $currentYear->id,
                    domain:         $this->domain,
                )
            )->all();

            $tenantId   = $this->tenantId;
            $taskTitle  = $this->taskTitle;
            $prevSlug   = $previousYear->slug;
            $currSlug   = $currentYear->slug;
            $total      = count($jobs);

            Bus::batch($jobs)
                ->name("{$taskTitle} ({$prevSlug} → {$currSlug})")
                ->allowFailures()
                ->then(function (Batch $batch) use ($tenantId, $taskTitle, $prevSlug, $currSlug, $total) {
                    tenancy()->initialize($tenantId);
                    try {
                        $director = User::first();
                        $director?->notify(new RealTimeNotification(
                            userEmail: $director?->email,
                            tenantId:  $tenantId,
                            title:     "{$taskTitle} TERMINEE",
                            message:   "CREATION {$prevSlug} → {$currSlug} terminée. {$total} classes(s) traitée(s).",
                            type:      'success',
                        ));
                        broadcast(new DataUpdatedEvent($tenantId));
                    } finally {
                        tenancy()->end();
                    }
                })
                ->catch(function (Batch $batch, Throwable $e) use ($tenantId, $taskTitle) {
                    tenancy()->initialize($tenantId);
                    try {
                        $director = User::first();
                        $director?->notify(new RealTimeNotification(
                            userEmail: $director?->email,
                            tenantId:  $tenantId,
                            title:     "ECHEC PARTIEL - {$taskTitle}",
                            message:   cutter($e->getMessage(), 180),
                            type:      'error',
                        ));
                    } finally {
                        tenancy()->end();
                    }
                })
                ->finally(function (Batch $batch) use ($tenantId) {
                    // Toujours notifier la fin même en cas d'échec partiel
                    broadcast(new DataUpdatedEvent($tenantId));
                })
                ->dispatch();

            $director->notify(new RealTimeNotification(
                userEmail: $director->email,
                tenantId:  $this->tenantId,
                title:     "{$this->taskTitle} LANCEE",
                message:   "{$total} classes(s) de {$previousYear->slug} → {$currentYear->slug}.",
                type:      'info',
            ));

        } catch (Throwable $th) {
            $director = User::first();
            $director?->notify(new RealTimeNotification(
                userEmail: $director?->email,
                tenantId:  $this->tenantId,
                title:     "ECHEC DE L'EXECUTION " . $this->taskTitle,
                message:   cutter($th->getMessage(), 2000),
                type:      'error',
            ));
            $this->fail($th->getMessage());
        } finally {
            tenancy()->end();
        }
    }

    public function failed(Throwable $exception): void
    {
        tenancy()->initialize($this->tenantId);
        try {
            $director = User::first();
            $director?->notify(new RealTimeNotification(
                userEmail: $director?->email,
                tenantId:  $this->tenantId,
                title:     "ECHEC DE LA CREATION DES CLASSES",
                message:   cutter($exception->getMessage(), 2000),
                type:      'error',
            ));
        } finally {
            tenancy()->end();
        }
    }
}

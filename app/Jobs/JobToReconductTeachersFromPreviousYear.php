<?php

namespace App\Jobs;

use App\Events\DataUpdatedEvent;
use App\Models\SchoolYear;
use App\Models\TeacherYearlyAccess;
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
 * Orchestrateur : trouve les enseignants de l'année précédente
 * et lance un batch de JobToReconductOneTeacherFromPreviousYear.
 *
 * Détection année précédente :
 *   previous.max_year === current.min_year
 *   (ex: 2023-2024 → 2024-2025)
 */
class JobToReconductTeachersFromPreviousYear implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, Batchable;

    public int $tries = 1;

    public function __construct(
        public string  $tenantId,
        public ?string $domain = null,
        public ?string $taskTitle = "RECONDUCTION DES ENSEIGNANTS DE L'ANNEE PRECEDENTE",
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
                    title:     "ECHEC DE LA RECONDUCTION",
                    message:   "Aucune année scolaire active.",
                    type:      'error',
                ));
                $this->fail("Aucune année scolaire active");
                return;
            }

            // Année précédente : celle dont max_year = min_year de l'année courante
            $previousYear = SchoolYear::query()
                ->where('max_year', $currentYear->min_year)
                ->where('id', '!=', $currentYear->id)
                ->first();

            // Fallback : année immédiatement antérieure par min_year
            if (!$previousYear) {
                $previousYear = SchoolYear::query()
                    ->where('min_year', $currentYear->min_year - 1)
                    ->where('id', '!=', $currentYear->id)
                    ->orderByDesc('max_year')
                    ->first();
            }

            if (!$previousYear) {
                $director->notify(new RealTimeNotification(
                    userEmail: $director->email,
                    tenantId:  $this->tenantId,
                    title:     "ECHEC DE LA RECONDUCTION",
                    message:   "Impossible de déterminer l'année scolaire précédente de {$currentYear->slug}.",
                    type:      'error',
                ));
                $this->fail("Année précédente introuvable");
                return;
            }

            // Collecte des IDs enseignants ayant un accès actif l'année précédente
            // (id doit être dans le SELECT pour que chunkById soit compatible MySQL + DISTINCT)
            $teacherIds = [];

            TeacherYearlyAccess::query()
                ->where('school_year_id', $previousYear->id)
                ->where('status', 'active')
                ->select(['id', 'teacher_id'])
                ->chunkById(200, function ($accesses) use (&$teacherIds) {
                    foreach ($accesses as $access) {
                        $teacherIds[] = $access->teacher_id;
                    }
                }, column: 'id');

            $teacherIds = array_values(array_unique($teacherIds));

            if (empty($teacherIds)) {
                $director->notify(new RealTimeNotification(
                    userEmail: $director->email,
                    tenantId:  $this->tenantId,
                    title:     "RECONDUCTION TERMINEE",
                    message:   "Aucun enseignant avec accès valide trouvé pour {$previousYear->slug}.",
                    type:      'info',
                ));
                return;
            }

            $jobs = collect($teacherIds)->map(
                fn (int $teacherId) => new JobToReconductOneTeacherFromPreviousYear(
                    tenantId:       $this->tenantId,
                    teacherId:      $teacherId,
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
                            message:   "Reconduction {$prevSlug} → {$currSlug} terminée. {$total} enseignant(s) traité(s).",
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
                message:   "{$total} enseignant(s) de {$previousYear->slug} → {$currentYear->slug}.",
                type:      'info',
            ));

        } catch (Throwable $th) {
            $director = User::first();
            $director?->notify(new RealTimeNotification(
                userEmail: $director?->email,
                tenantId:  $this->tenantId,
                title:     "ECHEC DE L'EXECUTION " . $this->taskTitle,
                message:   cutter($th->getMessage(), 200),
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
                title:     "ECHEC DE LA RECONDUCTION DES ENSEIGNANTS",
                message:   cutter($exception->getMessage(), 150),
                type:      'error',
            ));
        } finally {
            tenancy()->end();
        }
    }
}

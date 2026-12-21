<?php

namespace App\Jobs;

use App\Models\Classe;
use App\Models\SchoolYear;
use App\Models\User;
use App\Notifications\RealTimeNotification;
use Illuminate\Bus\Batchable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;
use Throwable;

/**
 * Reconduit UN enseignant de l'année précédente vers l'année active :
 * - Crée le TeacherYearlyAccess s'il n'existe pas
 * - Recopie les TeacherYearlySubject de l'année précédente
 *
 * Conçu pour être lancé en batch (un job par enseignant).
 */
class JobToRecreateAClasseFromPreviousYear implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, Batchable;

    public int $tries = 2;

    public function __construct(
        public string $tenantId,
        public int    $classeId,
        public int    $previousYearId,
        public int    $currentYearId,
        public ?string $domain = null,
    ) {}

    public function handle(): void
    {
        // Si le batch a été annulé, on s'arrête
        if ($this->batch()?->cancelled()) {
            return;
        }

        try {
            tenancy()->initialize($this->tenantId);

            $classe = Classe::withTrashed()->find($this->classeId);

            if (!$classe || $classe->trashed()) {
                return;
            }

            $currentYear  = SchoolYear::find($this->currentYearId);
            
            $previousYear = SchoolYear::find($this->previousYearId);

            if (!$currentYear || !$previousYear) {
                return;
            }

            // 1. Accès année courante
            if (!$classe->school_year_id == $currentYear->id) {
                
                $q = Classe::where('school_year_id', $currentYear->id);

                $classe_already_existed = $q->where('name', $classe->name)->exists() || $q->where('slug', $classe->slug)->exists();

                if(!$classe_already_existed){

                    Classe::create([
                        'uuid'           => (string) Str::uuid(),
                        'school_year_id' => $classe->school_year_id,
                        'promotion_id'   => $classe->promotion_id,
                        'slug'           => $classe->slug,
                        'filiar_id'      => $classe->filiar_id,
                        'serial_id'      => $classe->serial_id,
                        'name'           => $classe->name,
                        'code'           => $classe->code ?: null,
                        'level'          => tenant('level'),
                        'effectif_max'   => $classe->effectif_max,
                        'is_active'      => $classe->is_active,
                        'is_new_system'  => $classe->is_new_system,
                        'is_locked'      => $classe->is_locked,
                        'localization'   => $classe->localization,
                    ]);
                }
            }

        } catch (Throwable $th) {
            // On laisse le batch continuer pour les autres classes
            report($th);
            $this->fail($th->getMessage());
        } finally {
            tenancy()->end();
        }
    }

    public function failed(Throwable $exception): void
    {
        tenancy()->initialize($this->tenantId);

        try {
            
            $classe  = Classe::find($this->classeId);
            
            $director = User::first();

            $director?->notify(new RealTimeNotification(
                userEmail: $director?->email,
                tenantId:  $this->tenantId,
                title:     "ECHEC RE-CREATION CLASSE",
                message:   ($classe ? $classe->name . ' : ' : '') . cutter($exception->getMessage(), 2000),
                type:      'error',
            ));
        } finally {
            tenancy()->end();
        }
    }
}

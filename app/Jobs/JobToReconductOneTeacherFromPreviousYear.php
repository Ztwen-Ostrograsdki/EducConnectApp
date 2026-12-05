<?php

namespace App\Jobs;

use App\Models\SchoolYear;
use App\Models\Teacher;
use App\Models\TeacherYearlyAccess;
use App\Models\TeacherYearlySubject;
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
class JobToReconductOneTeacherFromPreviousYear implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, Batchable;

    public int $tries = 2;

    public function __construct(
        public string $tenantId,
        public int    $teacherId,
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

            $teacher = Teacher::withTrashed()->find($this->teacherId);

            if (!$teacher || $teacher->trashed()) {
                return;
            }

            $currentYear  = SchoolYear::find($this->currentYearId);
            $previousYear = SchoolYear::find($this->previousYearId);

            if (!$currentYear || !$previousYear) {
                return;
            }

            // 1. Accès année courante
            if (!$teacher->hasValidAccessForYear($currentYear->id)) {
                TeacherYearlyAccess::create([
                    'teacher_id'         => $teacher->id,
                    'school_year_id'     => $currentYear->id,
                    'token'              => Str::uuid(),
                    'token_expires_at'   => null,
                    'validated_at'       => now(),
                    'token_requested_at' => now(),
                    'status'             => 'active',
                ]);
            }

            // 2. Recopie des matières de l'année précédente
            TeacherYearlySubject::query()
                ->where('teacher_id', $teacher->id)
                ->where('school_year_id', $previousYear->id)
                ->where('is_active', true)
                ->chunkById(50, function ($subjects) use ($teacher, $currentYear) {
                    foreach ($subjects as $prevSubject) {
                        TeacherYearlySubject::updateOrCreate(
                            [
                                'teacher_id'     => $teacher->id,
                                'subject_id'     => $prevSubject->subject_id,
                                'school_year_id' => $currentYear->id,
                            ],
                            [
                                'is_active' => true,
                            ]
                        );
                    }
                });

        } catch (Throwable $th) {
            // On laisse le batch continuer pour les autres enseignants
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
            $teacher  = Teacher::find($this->teacherId);
            $director = User::first();

            $director?->notify(new RealTimeNotification(
                userEmail: $director?->email,
                tenantId:  $this->tenantId,
                title:     "ECHEC RECONDUCTION ENSEIGNANT",
                message:   ($teacher ? $teacher->getFullName() . ' : ' : '') . cutter($exception->getMessage(), 120),
                type:      'error',
            ));
        } finally {
            tenancy()->end();
        }
    }
}

<?php

namespace App\Models;

use App\Exceptions\SchoolYearCannotBeDeleteException;
use App\Models\Classe;
use App\Models\ClasseSubjectOfSchoolYear;
use App\Models\Mark;
use App\Models\Payment;
use App\Models\Presence;
use App\Models\TeacherYearlyAccess;
use App\Models\TutorYearlyAccess;
use App\Models\User;
use App\Notifications\RealTimeNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class SchoolYear extends Model
{
    use SoftDeletes;

    protected $table = 'school_years';

    protected $connection = 'tenant';

    protected $fillable = [
        'uuid',
        'slug',
        'min_year',
        'max_year',
        'periode_type',
        'is_active', //Année en cours : elle peut etre fermée is_closed = true
        'is_closed', // Année fermée = plus aucune modification de l'exterieur. Toute action sur les models et la base de données est imposssible et bloquée. Une année activée fermée === année en cours mais déjà cloturée 
        'locked_for_period',
        'is_current_school_year',
        'marks_locked_for_periods',
        'yearly_average_is_visible',
        'periods',
        'active_period',
        'min_average_to_pass',
        'devoirs_type',

        'module_interro_percentage_for_moy',
        'module_dev_percentage_for_moy',
        'percentage_to_be_declared_successed',
        'default_module_limit_to_be_validated',
        'rattrap_exam_limit_value',
    ];


    protected $casts = [
        'min_year' => 'int',
        'max_year' => 'int',
        'min_average_to_pass' => 'float',
        'devoirs_type' => 'string',
        'is_active' => 'boolean',
        'yearly_average_is_visible' => 'boolean',
        'is_closed' => 'boolean',
        'periods' => 'array',
        'marks_locked_for_periods' => 'array',
        

        #NOUVEAUX CHAMPS POUR LES NOUVEAUX METIERS
        'module_interro_percentage_for_moy' => 'float',
        'module_dev_percentage_for_moy' => 'float',
        'percentage_to_be_declared_successed' => 'float',
        'default_module_limit_to_be_validated' => 'float',
        'rattrap_exam_limit_value' => 'float',

    ];


    protected static function boot()
    {
        parent::boot();

        static::updated(function ($model) {

            if ($model->wasChanged('is_active') && $model->is_active) {

                session()->put('activeSchoolYear', $model->slug);

            }

        });


        static::deleting(function ($model) {

            $director = User::first();

            $schoolYear = $model;

            $schoolYearSlug = $schoolYear->slug;


            $is_deletable = count($schoolYear->classes) == 0;

            if(!$is_deletable){

                $message = "L'année scolaire {$schoolYearSlug} ne peut être supprimée car, elle est réferencée à des données sensibles comme des classes, des matières,...";

                if($director){

                    $director->notify(new RealTimeNotification(
                        userEmail: $director?->email,
                        tenantId: $director->tenant_id,
                        title:             "Vous ne pouvez pas supprimer cette classe!",
                        message:           $message,
                        type:              'error',
                    ));
                }

                throw new SchoolYearCannotBeDeleteException(
                    $message
                );

            }
        });
    }

    // ─── Relations ────────────────────────────────────────────────────
    /**
     * Get all classes for this school year.
     */
    public function classes(): HasMany
    {
        return $this->hasMany(Classe::class, 'school_year_id');
    }

    /**
     * Get all marks for this school year.
     */
    public function marks(): HasMany
    {
        return $this->hasMany(Mark::class, 'school_year_id');
    }

    /**
     * Get all presences for this school year.
     */
    public function presences(): HasMany
    {
        return $this->hasMany(Presence::class, 'school_year_id');
    }

    /**
     * Get all payments for this school year.
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'school_year_id');
    }

    /**
     * Get all teacher yearly accesses for this school year.
     */
    public function teacherAccesses(): HasMany
    {
        return $this->hasMany(TeacherYearlyAccess::class, 'school_year_id');
    }

    /**
     * Get all tutor yearly accesses for this school year.
     */
    public function tutorAccesses(): HasMany
    {
        return $this->hasMany(TutorYearlyAccess::class, 'school_year_id');
    }

    /**
     * Get all classe-subject assignments for this school year.
     */
    public function classeSubjects(): HasMany
    {
        return $this->hasMany(ClasseSubjectOfSchoolYear::class, 'school_year_id');
    }

    // ─── Scopes ───────────────────────────────────────────────────────

    /**
     * Scope to get only active school years.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }


    /**
     * Scope to get only closed school years.
     */
    public function scopeClosed(Builder $query): Builder
    {
        return $query->where('is_closed', true);
    }

    /**
     * Scope to get the current school year (active and not closed).
     */
    public function scopeCurrent(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    // ─── Helpers ──────────────────────────────────────────────────────

    /**
     * Check if the school year is currently active.
     */
    public function isActive(): bool
    {
        return $this->is_active && ! $this->is_closed;
    }


    /**
     * Check if the school year is closed.
     */
    public function isClosed(): bool
    {
        return $this->is_closed;
    }

    /**
     * Check if the school year uses trimesters.
     */
    public function usesTrimestres(): bool
    {
        return $this->periode_type === 'trimestre';
    }

    public function getMarksTypes(?string $type = null) : array
    {
        if($this->devoirs_type === 'devoir1-devoir2'){

            return  [
                'interro1',
                'interro2',
                'interro3',
                'interro4',
                'devoir1',
                'devoir2',
                'examen'
            ];
        }

        return  [
            'interro1',
            'interro2',
            'interro3',
            'interro4',
            'devoir',
            'compo',
            'examen'
        ];

    }

    /** Label de la période */
    public function labelPeriode(): string
    {
        return $this->usesTrimestres() ? 'Trimestre' : 'Semestre';
    }

    /**
     * Get the number of periods for this school year.
     */
    public function periodsCount(): int
    {
        return $this->usesTrimestres() ? 3 : 2;
    }

    /**
     * Get the label for a period (Semestre or Trimestre).
     */
    public function periodLabel(): string
    {
        return $this->usesTrimestres() ? 'Trimestre' : 'Semestre';
    }
    
    /**
     * Get the label for a period (Semestre or Trimestre).
     */
    public function periodLabeliel($gender = 'F'): string
    {
        if($gender == 'F') return $this->usesTrimestres() ? 'Trimestrielle' : 'Semestrielle';

        return $this->usesTrimestres() ? 'Trimestriel' : 'Semestriel';
    }

    /**
     * Get all periods as an array with their number and label.
     *
     * @return array<int, array{index: int, label: string}>
     */
    public function getPeriods(): array
    {
        $label = $this->periodLabel();

        $count = $this->periodsCount();

        return array_map(
            fn (int $i) => ['index' => $i, 'label' => "$label $i"],
            range(1, $count)
        );
    }


    public function getDuration()
    {
        $periods = $this->periods;

        $periods_without_key = [];


        foreach($periods as $p){

            $periods_without_key[] = $p;

        }

        $min = (array)$periods_without_key[0];

        $max = (array)$periods_without_key[count($periods_without_key) - 1];

        $duration = getFulldurationBetween2Dates($min['start'], $max['end']);


        return $duration;
    }


    public function getStartDate()
    {
        $periods = $this->periods ?? null;

        if(!$periods) return "Date initiale non défine!";

        $periods_without_key = [];


        foreach($periods as $p){

            $periods_without_key[] = $p;

        }

        $date = (array)$periods_without_key[0];

        if (! $date['start']) {
            return null;
        }

        $carbon = Carbon::parse($date['start'])->locale('fr');

        // weekday + jour en minuscule, mois avec 1ère lettre en majuscule, année
        return $carbon->translatedFormat('l d') . ' '
            .Str::ucwords($carbon->translatedFormat('F')) . ' '
            . $carbon->format('Y');
    }


    public function getEndDate()
    {
        $periods = $this->periods ?? null;

        if(!$periods) return "Date finale non défine!";

        $periods_without_key = [];


        foreach($periods as $p){

            $periods_without_key[] = $p;

        }

        $date = (array)$periods_without_key[count($periods_without_key) - 1];

        if (! $date['start']) {
            return null;
        }

        $carbon = Carbon::parse($date['start'])->locale('fr');

        // weekday + jour en minuscule, mois avec 1ère lettre en majuscule, année
        return $carbon->translatedFormat('l d') . ' '
            .Str::ucwords($carbon->translatedFormat('F')) . ' '
            . $carbon->format('Y');
    }
}

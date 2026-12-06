<?php

namespace App\Services\MarksServices;

use App\Models\Classe;
use App\Models\SchoolYear;



class SubjectAverageCalculator
{
    protected const INTERRO_TYPES = ['interro1', 'interro2', 'interro3', 'interro4'];

    public static function devoirColumns(): array
    {
        $devoirsType = self::activeSchoolYear()?->devoirs_type ?? 'devoir1-devoir2';

        return $devoirsType === 'devoir1-compo'
            ? ['devoir1', 'compo']
            : ['devoir1', 'devoir2'];
    }

    public static function activeSchoolYear(?Classe $classe = null) : SchoolYear
    {
        return $classe ? $classe->school_year : SchoolYear::current()->first();
    }

    public static function moyInterro(array $studentMarks): ?float
    {
        $values = collect(self::INTERRO_TYPES)
            ->map(fn ($type) => $studentMarks[$type]['value'] ?? null)
            ->filter(fn ($v) => !is_null($v));

        return $values->isNotEmpty() ? round($values->avg(), 2) : null;
    }

    public static function moyDevoirs(array $studentMarks, ?array $devoirColumns = null): ?float
    {
        $devoirColumns ??= self::devoirColumns();

        $values = collect($devoirColumns)
            ->map(fn ($type) => $studentMarks[$type]['value'] ?? null)
            ->filter(fn ($v) => !is_null($v));

        return $values->isNotEmpty() ? round($values->avg(), 2) : null;
    }

    /**
     * Moyenne de matière : (moyInterro + moyDevoirs) / 2 si les deux existent,
     * sinon celle qui existe, sinon null.
     */
    public static function moy(array $studentMarks, ?array $devoirColumns = null): ?float
    {
        $moyInterro = self::moyInterro($studentMarks);
        $moyDevoirs = self::moyDevoirs($studentMarks, $devoirColumns);

        if (!is_null($moyInterro) && !is_null($moyDevoirs)) {
            return round(($moyInterro + $moyDevoirs) / 2, 2);
        }

        return $moyInterro ?? $moyDevoirs ?? null;
    }

    /**
     * Moyenne de matière : (moyInterro + moyDevoirs) / 2 si les deux existent,
     * sinon celle qui existe, sinon null.
     */
    public static function moyForNewSystem(array $studentMarks, ?array $devoirColumns = null, ?Classe $classe = null): ?float
    {
        $moyInterro = self::moyInterro($studentMarks);
        
        $moyDevoirs = self::moyDevoirsForNewSystem($studentMarks, $devoirColumns);

        if (!is_null($moyInterro) && !is_null($moyDevoirs)) {

            $int_per = self::activeSchoolYear($classe)?->module_interro_percentage_for_moy;

            $moyInt = $int_per ? $int_per * $moyInterro : config('metier.interro_percentage') * $moyInterro;

            $dev_per = self::activeSchoolYear($classe)?->module_dev_percentage_for_moy;

            $moyDev = $dev_per ? $dev_per * $moyInterro : config('metier.dev_percentage') * $moyDevoirs;

            return round(($moyInt + $moyDev), 2);
        }

        return $moyInterro ?? $moyDevoirs ?? null;
    }

    public static function moyDevoirsForNewSystem(array $studentMarks, ?array $devoirColumns = null, ?Classe $classe = null): ?float
    {
        $devoirColumns ??= self::devoirColumns();

        $values = collect($devoirColumns)
            ->map(fn ($type) => $studentMarks[$type]['value'] ?? null)
            ->filter(fn ($v) => !is_null($v));

        $exam = $values->count() > 0 ? (float)$values->get(0) : null;

        $rattrap = $values->count() > 1 ? (float)$values->get(1) : null;


        if($values->count() < 1 || $values->isEmpty() || is_null($exam)) return null;

        if(!is_null($exam)){

            if(is_null($rattrap)){

                return (float)$exam;
            }
            else{

                if($exam >= $rattrap){

                    (float)$exam; 
                }
                else{

                    $r = self::activeSchoolYear($classe)?->rattrap_exam_limit_value;

                    if($r){

                        return $r;
                    }
                    else{

                        return config('metier.rattrap_exam_limit_value') ? (float)config('metier.rattrap_exam_limit_value') : $rattrap;
                    }
                }

            }
        }

        return null;
    }


    public static function moyCoef(?float $moy, float $coefficient): ?float
    {
        return !is_null($moy) ? round($moy * $coefficient, 2) : null;
    }

    /**
     * Compte brut des notes obtenues (toutes types confondus) et celles réussies (>= 10),
     * à partir du tableau 'marks' déjà présent dans le cache pour un apprenant/matière.
     *
     * @return array{total: int, success: int}
     */
    public static function successCounts(array $marksForStudent): array
    {
        $values = collect($marksForStudent)
            ->pluck('value')
            ->filter(fn ($v) => !is_null($v));

        return [
            'total'   => $values->count(),
            'success' => $values->filter(fn ($v) => $v >= 10)->count(),
        ];
    }

    /**
     * Pourcentage de notes réussies (>= 10) sur l'ensemble des notes obtenues
     * (interros + devoirs confondus) pour un apprenant dans une matière.
     * Retourne null si aucune note n'a été saisie (pas de division par zéro).
     */
    public static function getSuccessPercentage(array $marksForStudent, ?array $devoirColumns = null): ?float
    {
        $counts = self::successCounts($marksForStudent);

        return $counts['total'] > 0
            ? round(($counts['success'] / $counts['total']) * 100, 2)
            : null;
    }
}
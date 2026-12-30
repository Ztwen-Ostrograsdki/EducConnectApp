<?php

namespace App\Livewire\Tenants\ActionsTraits;

use App\Events\InitProcessToCreateStudentsMarksEvent;
use App\Models\Classe;
use App\Models\ClasseSubjectOfSchoolYear;
use App\Models\Mark;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\Subject;
use App\Services\MarksImport\ExcelMarksImporter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Session;

/**
 * Saisie des notes d'une classe pour une matière (enseignant ET directeur).
 *
 * Le composant qui utilise ce trait doit :
 *  - utiliser aussi WireUi\Traits\WireUiActions et Livewire\WithFileUploads ;
 *  - déclarer la propriété publique $subject_slug (son type diffère : string chez l'enseignant, ?string chez le directeur) ;
 *  - implémenter marksAuthorId() et isDirectorContext() ;
 *  - appeler initializeMarksEntry() à la fin de mount().
 *
 * Il peut redéfinir restrictClasseSubjectQuery() et allowedPeriods().
 *
 * @property-read Classe $classe
 * @property-read ?Subject $subject
 * @property-read ?ClasseSubjectOfSchoolYear $classe_subject
 * @property-read ?SchoolYear $activeYear
 * @property-read array $periods_types
 * @property-read array $periodOptions
 * @property-read array $devoirTypes
 * @property-read array $devoirLabels
 * @property-read Collection<int, Student> $students
 * @property-read Collection $existingMarksByStudent
 */
trait MarksManagerActions
{
    public const INTERRO_TYPES = ['interro1', 'interro2', 'interro3', 'interro4'];

    // ═════════════════════════════════════════════════════════════════
    //  État partagé
    // ═════════════════════════════════════════════════════════════════

    public int $counter = 0;

    #[Locked]
    public string $classe_slug;

    #[Locked]
    public ?int $classe_subject_id = null;

    /** Période de saisie. Toujours revalidée côté serveur par allowedPeriods(). */
    public ?int $period = null;

    /** 'manual' ou 'excel' */
    #[Session(key: 'marks_entry_mode')]
    public string $mode = 'manual';

    /** Fichier Excel temporairement uploadé */
    public $excelFile;

    /** Lignes / cellules ignorées lors du dernier import Excel */
    public array $excelPreviewErrors = [];

    /** Saisies brutes par apprenant : [student_id => ['interro' => '12-15', 'devoir' => '14']] */
    public array $inputs = [];

    /**
     * Notes en attente (persistées en session) :
     * [student_id => ['interro' => [type => note], 'devoir' => [type => note]]].
     * Verrouillée : seule la logique serveur peut la modifier.
     */
    #[Locked]
    public array $pendingMarks = [];

    // ═════════════════════════════════════════════════════════════════
    //  Points d'extension (enseignant ≠ directeur)
    // ═════════════════════════════════════════════════════════════════

    /** Id enregistré comme auteur des notes (null pour le directeur). */
    abstract protected function marksAuthorId(): ?int;

    abstract protected function isDirectorContext(): bool;

    /** Restreint la recherche de l'affectation classe/matière (ex. : à l'enseignant connecté). */
    protected function restrictClasseSubjectQuery(Builder $query): Builder
    {
        return $query;
    }

    /** Périodes dans lesquelles ce profil a le droit de saisir. Par défaut : la période active. */
    protected function allowedPeriods(): array
    {
        $year = $this->activeYear;

        return ($year && $year->is_active && $year->active_period)
            ? [(int) $year->active_period]
            : [];
    }


    public function canAccessToSubjectInThisPeriod(): bool
    {
        if(!$this->period) return false;

        return ClasseSubjectOfSchoolYear::whereHas('classe', fn ($q) => $q->where('slug', $this->classe_slug))
            ->whereHas('subject', fn ($q) => $q->where('slug', $this->subject_slug))
            ->where('school_year_id', $this->activeYearId())
            ->when($this->period, function($q){
                $q->where(function($qq){
                    $qq->where('period', $this->period)->orWhereNull('period');
                });
            })
            ->whereNull('ended_at')
            ->where('is_active', true)->exists();
    }



    // ═════════════════════════════════════════════════════════════════
    //  Initialisation et cycle de vie
    // ═════════════════════════════════════════════════════════════════

    protected function initializeMarksEntry(): void
    {
        $this->loadActivePeriod();

        if (! $this->excelImportAllowed()) {
            $this->mode = 'manual';
        }

        $this->restorePendingMarks();
    }

    #[On('DataUpdatedEventLiveEvent')]
    public function reloaddata(): void
    {
        $this->counter++;

        unset($this->activeYear, $this->periods_types, $this->periodOptions, $this->students, $this->existingMarksByStudent);

        $this->syncPeriodWithYear();
    }

    public function updatedPeriod(): void
    {
        // Toute valeur non autorisée (select trafiqué, période clôturée...) ramène à la période par défaut.
        if (! in_array($this->period, $this->allowedPeriods(), true)) {
            $this->loadActivePeriod();
        }

        $this->excelPreviewErrors = [];
        $this->restorePendingMarks();
    }

    public function switchMode(string $mode): void
    {
        $this->excelPreviewErrors = [];
        $this->mode = ($mode === 'excel' && $this->excelImportAllowed()) ? 'excel' : 'manual';

        if ($this->mode === 'manual') {
            $this->reset('excelFile');
        }
    }

    // ═════════════════════════════════════════════════════════════════
    //  Données calculées
    // ═════════════════════════════════════════════════════════════════

    #[Computed]
    public function activeYear(): ?SchoolYear
    {
        return SchoolYear::current()->first();
    }

    #[Computed]
    public function classe(): Classe
    {
        return Classe::where('slug', $this->classe_slug)
            ->where('school_year_id', $this->activeYearId())
            ->first() ?? abort(404);
    }

    #[Computed]
    public function subject(): ?Subject
    {
        return $this->subject_slug ? Subject::firstWhere('slug', $this->subject_slug) : null;
    }

    #[Computed]
    public function classe_subject(): ?ClasseSubjectOfSchoolYear
    {
        if (! $this->subject_slug) {
            return null;
        }

        $query = ClasseSubjectOfSchoolYear::with(['teacher', 'classe', 'subject'])
            ->whereHas('classe', fn ($q) => $q->where('slug', $this->classe_slug))
            ->whereHas('subject', fn ($q) => $q->where('slug', $this->subject_slug))
            ->where('school_year_id', $this->activeYearId())
            ->when($this->period, function($q){
                $q->where(function($qq){
                    $qq->where('period', $this->period)->orWhereNull('period');
                });
            })
            ->whereNull('ended_at')
            ->where('is_active', true);

        return $this->restrictClasseSubjectQuery($query)->first();
    }

    #[Computed]
    public function periods_types(): array
    {
        return $this->activeYear?->getPeriods() ?? [];
    }

    /** Périodes proposées dans le select : [index => libellé]. */
    #[Computed]
    public function periodOptions(): array
    {
        $allowed = $this->allowedPeriods();

        return collect($this->periods_types)
            ->filter(fn ($p) => in_array((int) $p['index'], $allowed, true))
            ->mapWithKeys(fn ($p) => [(int) $p['index'] => $p['label']])
            ->all();
    }

    /** Types de devoir de l'année (pour les vues). */
    #[Computed]
    public function devoirTypes(): array
    {
        return $this->devoirTypesForTenant();
    }

    /** Libellés des colonnes de devoir (pour les vues). */
    #[Computed]
    public function devoirLabels(): array
    {
        return $this->devoirColumnLabels();
    }

    #[Computed]
    public function students(): Collection
    {
        return Student::whereHas('yearlyClasseStudents', fn ($q) => $q
                ->where('classe_id', $this->classe->id)
                ->where('school_year_id', $this->classe->school_year_id)
                ->where('is_active', true))
            ->orderBy('name')
            ->orderBy('prenames')
            ->get();
    }

    /** Notes déjà en base pour la matière/période, groupées par apprenant. */
    #[Computed]
    public function existingMarksByStudent(): Collection
    {
        if (! $this->period || ! $this->subject) {
            return collect();
        }

        return Mark::query()
            ->where('subject_id', $this->subject->id)
            ->where('school_year_id', $this->activeYearId())
            ->where('period', $this->period)
            ->whereIn('student_id', $this->students->pluck('id'))
            ->get()
            ->groupBy('student_id');
    }

    protected function activeYearId(): int
    {
        return $this->activeYear?->id ?? abort(404, 'Aucune année scolaire active.');
    }

    protected function periodLabel(): string
    {
        return $this->activeYear?->periodLabel() ?? 'période';
    }

    // ═════════════════════════════════════════════════════════════════
    //  Période
    // ═════════════════════════════════════════════════════════════════

    protected function loadActivePeriod(): void
    {
        $year = $this->activeYear;

        $this->period = ($year && $year->is_active && $year->active_period)
            ? (int) $year->active_period
            : null;
    }

    /** Après un changement d'état (période clôturée, nouvelle période activée...) : revient sur une période valide. */
    protected function syncPeriodWithYear(): void
    {
        if ($this->period && in_array($this->period, $this->allowedPeriods(), true)) {
            return;
        }

        $this->loadActivePeriod();
        $this->excelPreviewErrors = [];
        $this->restorePendingMarks();
    }

    /** @throws InvalidArgumentException si la saisie n'est pas possible dans l'état actuel. */
    protected function assertEntryIsOpen(): void
    {
        if (! $this->subject) {
            throw new InvalidArgumentException('Veuillez sélectionner une matière.');
        }

        if (! $this->period) {
            throw new InvalidArgumentException('Veuillez sélectionner une période avant de saisir les notes.');
        }

        if (! in_array($this->period, $this->allowedPeriods(), true)) {
            throw new InvalidArgumentException("Ce {$this->periodLabel()} n'est pas ouvert à la saisie des notes.");
        }
    }

    // ═════════════════════════════════════════════════════════════════
    //  Notes en attente (session)
    // ═════════════════════════════════════════════════════════════════

    protected function hasSessionScope(): bool
    {
        return $this->period && $this->classe_subject_id;
    }

    protected function pendingSessionKey(): string
    {
        return "marks_entry:{$this->classe_subject_id}:pending:{$this->period}";
    }

    protected function restorePendingMarks(): void
    {
        $this->pendingMarks = $this->hasSessionScope()
            ? session()->get($this->pendingSessionKey(), [])
            : [];

        $this->inputs = [];
        $this->syncInputsFromPending();
    }

    protected function persistPendingMarks(): void
    {
        if ($this->hasSessionScope()) {
            session()->put($this->pendingSessionKey(), $this->pendingMarks);
        }
    }

    /** Vide saisies et notes en attente (mémoire + session), sans notification. */
    protected function clearAllEntries(): void
    {
        $this->inputs = [];
        $this->pendingMarks = [];

        if ($this->hasSessionScope()) {
            session()->forget($this->pendingSessionKey());
        }
    }

    /** Les champs de saisie reflètent toujours les notes en attente (affichées désactivées). */
    protected function syncInputsFromPending(): void
    {
        foreach ($this->pendingMarks as $studentId => $marks) {
            $this->inputs[$studentId] = $this->formatInputs($marks['interro'] ?? [], $marks['devoir'] ?? []);
        }
    }

    protected function storePendingMarks(int $studentId, array $interro, array $devoir): void
    {
        $this->pendingMarks[$studentId] = ['interro' => $interro, 'devoir' => $devoir];
        $this->inputs[$studentId] = $this->formatInputs($interro, $devoir);

        $this->persistPendingMarks();
    }

    // ═════════════════════════════════════════════════════════════════
    //  Actions : un apprenant
    // ═════════════════════════════════════════════════════════════════

    public function addStudentMarks(int $studentId): void
    {
        try {
            $this->assertEntryIsOpen();
            $this->findStudent($studentId);

            $marks = $this->buildMarksFromInputs($studentId);

            $this->storePendingMarks($studentId, $marks['interro'], $marks['devoir']);
        } catch (InvalidArgumentException $e) {
            $this->sendNotification('error', 'Erreur de saisie', $e->getMessage());
        }
    }

    /** Sort l'apprenant de la liste d'attente : ses champs redeviennent modifiables. */
    public function editStudentMarks(int $studentId): void
    {
        if (! isset($this->pendingMarks[$studentId])) {
            return;
        }

        unset($this->pendingMarks[$studentId]);

        $this->persistPendingMarks();
    }

    public function removeStudentMarks(int $studentId): void
    {
        if (! isset($this->pendingMarks[$studentId])) {
            return;
        }

        unset($this->pendingMarks[$studentId], $this->inputs[$studentId]);

        $this->persistPendingMarks();
    }

    public function resetStudentInputs(int $studentId): void
    {
        // Les champs d'un apprenant en attente reflètent ses notes : on n'y touche pas.
        if (! isset($this->pendingMarks[$studentId])) {
            unset($this->inputs[$studentId]);
        }
    }

    // ═════════════════════════════════════════════════════════════════
    //  Actions : toute la classe
    // ═════════════════════════════════════════════════════════════════

    /** Efface les saisies non insérées ; les notes en attente restent affichées. */
    public function resetAllInputs(): void
    {
        $this->inputs = [];
        $this->syncInputsFromPending();

        $this->sendNotification('info', 'Saisies non enregistrées effacées');
    }

    public function resetAllPendingMarks(): void
    {
        $this->clearAllEntries();

        $this->sendNotification('success', 'Toutes les notes en attente ont été réinitialisées');
    }

    public function validateAllMarks(): void
    {
        $label = $this->periodLabel();

        if (! $this->activeYear?->active_period) {
            $this->sendNotification(
                'warning',
                "Aucun {$label} n'est actif",
                "Veuillez demander au directeur ou aux administrateurs d'activer le {$label}"
            );

            return;
        }

        if(!$this->canAccessToSubjectInThisPeriod()){

            $msg =   $this->subject->is_module ? "Ce module " : "Cette matière ";

            $this->sendNotification(
                'error',
                "Module | Matière incompatible avec le " . $label,
                $msg . " n'est pas disponible dans ce " . $label
            );

            return;
        }

        try {
            $this->assertEntryIsOpen();
        } catch (InvalidArgumentException $e) {
            $this->sendNotification('warning', 'Saisie impossible', $e->getMessage());

            return;
        }

        if (empty($this->pendingMarks)) {
            $this->sendNotification('warning', 'Aucune note à valider', "Vous n'avez ajouté aucune note pour le moment.");

            return;
        }

        $payload = $this->buildMarksPayload();

        try {
            InitProcessToCreateStudentsMarksEvent::dispatch(
                tenantId:     tenant('id'),
                teacherId:    $this->marksAuthorId(),
                classeId:     $this->classe->id,
                subjectId:    $this->subject->id,
                period:       $this->period,
                data:         $payload,
                schoolYearId: $this->activeYearId(),
                is_director:  $this->isDirectorContext(),
            );

            $this->sendNotification(
                'success',
                'Notes prêtes à être enregistrées',
                count($payload) . " apprenant(s) prêt(s) pour l'enregistrement."
            );

            $this->clearAllEntries();
        } catch (\Throwable $th) {
            $this->sendNotification('error', 'Notes non traitées', "Une erreur s'est produite. " . cutter($th->getMessage(), 1500));
        }
    }

    protected function buildMarksPayload(): array
    {
        $isConduite = (bool) $this->subject->isConduite();

        return collect($this->pendingMarks)
            ->map(fn (array $marks, $studentId) => [
                'student_id'     => (int) $studentId,
                'classe_id'      => $this->classe->id,
                'subject_id'     => $this->subject->id,
                'school_year_id' => $this->activeYearId(),
                'teacher_id'     => $this->marksAuthorId(),
                'period'         => $this->period,
                // La conduite n'a qu'une note, rangée côté « devoir ».
                'marks'          => $isConduite
                    ? ($marks['devoir'] ?? [])
                    : array_merge($marks['interro'] ?? [], $marks['devoir'] ?? []),
            ])
            ->values()
            ->all();
    }

    // ═════════════════════════════════════════════════════════════════
    //  Import Excel
    // ═════════════════════════════════════════════════════════════════

    public function loadExcelFile(): void
    {
        $this->excelPreviewErrors = [];

        try {
            if (! $this->excelImportAllowed()) {
                $this->switchMode('manual');

                throw new InvalidArgumentException("Le mode lecture de fichier n'est pas disponible pour les conduites.");
            }

            $this->validate([
                'excelFile' => 'required|file|mimes:xlsx,xls|max:5120',
            ], [], [
                'excelFile' => 'fichier Excel',
            ]);

            $this->assertEntryIsOpen();

            $result = $this->excelImporter()->import(
                $this->excelFile->getRealPath(),
                $this->existingTypesByStudent(),
                array_keys($this->pendingMarks),
            );

            // Les saisies non insérées sont remplacées par le contenu du fichier ;
            // les notes déjà en attente ne sont jamais touchées.
            foreach ($result['marks'] as $studentId => $marks) {
                $this->pendingMarks[$studentId] = $marks;
            }

            $this->inputs = [];
            $this->syncInputsFromPending();
            $this->persistPendingMarks();

            $this->excelPreviewErrors = $result['errors'];
            $this->reset('excelFile');
            $this->mode = 'manual';

            $this->notifyImportResult(count($result['marks']), count($result['errors']));
        } catch (InvalidArgumentException $e) {
            $this->sendNotification('error', 'Erreur de chargement', $e->getMessage());
        } catch (ValidationException $e) {
            throw $e; // Livewire affiche l'erreur de validation du fichier
        } catch (\Throwable $e) {
            report($e);

            $this->sendNotification(
                'error',
                'Erreur inattendue',
                "Le fichier n'a pas pu être lu. Vérifiez qu'il s'agit bien d'un fichier Excel valide (.xlsx ou .xls)."
            );
        }
    }

    protected function excelImporter(): ExcelMarksImporter
    {
        return new ExcelMarksImporter(
            students:     $this->students,
            devoirTypes:  $this->devoirTypesForTenant(),
            devoirLabels: $this->devoirColumnLabels(),
            newSystem:    (bool) $this->classe->is_new_system,
        );
    }

    protected function excelImportAllowed(): bool
    {
        return ! $this->subject?->isConduite();
    }

    private function notifyImportResult(int $loaded, int $ignored): void
    {
        if ($loaded === 0) {
            $this->sendNotification('error', 'Aucune note importée', 'Vérifiez le format du fichier et les messages ci-dessous.');

            return;
        }

        $this->sendNotification(
            'success',
            'Notes importées et ajoutées',
            "{$loaded} apprenant(s) ajouté(s) automatiquement à la liste en attente"
                . ($ignored ? ", {$ignored} ligne(s)/cellule(s) ignorée(s) (voir détails ci-dessous)." : '.')
        );
    }

    // ═════════════════════════════════════════════════════════════════
    //  Règles métier des notes
    // ═════════════════════════════════════════════════════════════════

    /** Types de « devoir » de l'année : devoir1 + (devoir2 | compo). */
    protected function devoirTypesForTenant(): array
    {
        return $this->activeYear?->devoirs_type === 'devoir1-devoir2'
            ? ['devoir1', 'devoir2']
            : ['devoir1', 'compo'];
    }

    /** Libellés des colonnes de devoir (en-têtes Excel et affichage). */
    protected function devoirColumnLabels(): array
    {
        if ($this->classe->is_new_system) {
            return ['devoir1' => 'Examen', 'devoir2' => 'Rattrap.'];
        }

        return [
            'devoir1' => 'Devoir 1',
            'devoir2' => $this->devoirTypesForTenant()[1] === 'compo' ? 'Composition' : 'Devoir 2',
        ];
    }

    /** La conduite n'a qu'une seule note (premier créneau « devoir »), pas d'interrogation. */
    protected function devoirSlots(): array
    {
        $types = $this->devoirTypesForTenant();

        return $this->subject?->isConduite() ? array_slice($types, 0, 1) : $types;
    }

    protected function getExistingTypesForStudent(int $studentId): array
    {
        return $this->existingMarksByStudent
            ->get($studentId, collect())
            ->pluck('type')
            ->all();
    }

    /** @return array<int, string[]> types déjà en base, par apprenant */
    protected function existingTypesByStudent(): array
    {
        return $this->existingMarksByStudent
            ->map(fn (Collection $marks) => $marks->pluck('type')->all())
            ->all();
    }

    protected function findStudent(int $studentId): Student
    {
        return $this->students->firstWhere('id', $studentId)
            ?? throw new InvalidArgumentException("Cet apprenant n'appartient pas à cette classe.");
    }

    /**
     * Transforme les champs de saisie d'un apprenant en notes rangées dans les créneaux libres.
     *
     * @return array{interro: array<string, float>, devoir: array<string, float>}
     */
    protected function buildMarksFromInputs(int $studentId): array
    {
        $isConduite = (bool) $this->subject->isConduite();

        $interroValues = $isConduite ? [] : $this->parseMarksInput($this->inputText($studentId, 'interro'));
        $devoirValues  = $this->parseMarksInput($this->inputText($studentId, 'devoir'));

        if (empty($interroValues) && empty($devoirValues)) {
            throw new InvalidArgumentException(
                $isConduite ? 'Veuillez saisir la note de conduite.' : 'Veuillez saisir au moins une note (interrogation ou devoir).'
            );
        }

        $existing = $this->getExistingTypesForStudent($studentId);

        return [
            'interro' => $this->fillFreeSlots($interroValues, self::INTERRO_TYPES, $existing, "d'interrogation"),
            'devoir'  => $this->fillFreeSlots($devoirValues, $this->devoirSlots(), $existing, 'de devoir'),
        ];
    }

    /** Range les valeurs dans l'ordre sur les créneaux encore libres, ou refuse si le quota est dépassé. */
    protected function fillFreeSlots(array $values, array $slotTypes, array $existingTypes, string $label): array
    {
        if (empty($values)) {
            return [];
        }

        $free = array_values(array_diff($slotTypes, $existingTypes));

        if (count($values) > count($free)) {
            $taken = count($slotTypes) - count($free);

            throw new InvalidArgumentException(
                "Cet apprenant a déjà {$taken} note(s) {$label} enregistrée(s). Vous ne pouvez en ajouter que " . count($free) . ' de plus.'
            );
        }

        return array_combine(array_slice($free, 0, count($values)), $values);
    }

    private function inputText(int $studentId, string $field): string
    {
        $value = $this->inputs[$studentId][$field] ?? '';

        return is_string($value) ? $value : '';
    }

    // ═════════════════════════════════════════════════════════════════
    //  Conversion saisie ⇄ notes
    // ═════════════════════════════════════════════════════════════════

    /** "12-09-13,5" → [12.0, 9.0, 13.5]. Lève une exception si une valeur est invalide. */
    protected function parseMarksInput(?string $raw): array
    {
        $raw = trim((string) $raw);

        if ($raw === '') {
            return [];
        }

        $values = [];

        foreach (explode('-', $raw) as $part) {
            $part = trim($part);

            if ($part === '') {
                continue;
            }

            $normalized = str_replace(',', '.', $part);

            if (! is_numeric($normalized)) {
                throw new InvalidArgumentException("La valeur \"{$part}\" n'est pas une note valide.");
            }

            $value = round((float) $normalized, 2);

            if ($value < 0 || $value > 20) {
                throw new InvalidArgumentException("La note \"{$part}\" doit être comprise entre 0 et 20.");
            }

            $values[] = $value;
        }

        return $values;
    }

    protected function formatInputs(array $interro, array $devoir): array
    {
        return [
            'interro' => $this->formatMarksForInput($interro, self::INTERRO_TYPES),
            'devoir'  => $this->formatMarksForInput($devoir, $this->devoirTypesForTenant()),
        ];
    }

    /** [type => note] → "12-9-13,5" (ordre des créneaux). */
    protected function formatMarksForInput(array $typedValues, array $typeOrder): string
    {
        $ordered = [];

        foreach ($typeOrder as $type) {
            if (array_key_exists($type, $typedValues)) {
                $ordered[] = $this->formatMarkValue($typedValues[$type]);
            }
        }

        return implode('-', $ordered);
    }

    protected function formatMarkValue(float $value): string
    {
        $formatted = rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');

        return str_replace('.', ',', $formatted);
    }

    // ═════════════════════════════════════════════════════════════════
    //  Notifications
    // ═════════════════════════════════════════════════════════════════

    protected function sendNotification(string $icon, string $title, ?string $description = null): void
    {
        $this->notification()->send(array_filter([
            'icon'        => $icon,
            'title'       => $title,
            'description' => $description,
        ]));
    }
}
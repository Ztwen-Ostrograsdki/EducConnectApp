<?php

namespace App\Livewire\Tenants\Classes;

use App\Events\InitProcessToUpdateStudentsMarksEvent;
use App\Livewire\Tenants\ActionsTraits\ClassesActions;
use App\Models\Classe;
use App\Models\ClasseSubjectOfSchoolYear;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\Subject;
use App\Services\ClassesServices\ClasseEffectifsService;
use App\Services\MarksServices\ClasseSubjectMarksCacheService;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;
use WireUi\Traits\WireUiActions;

#[Layout('livewire.layouts.tenant-auth-layout')]
#[Title("Notes de classe")]
class StudentsMarksManagerComponent extends Component
{
    use WireUiActions, ClassesActions;

    protected const INTERRO_TYPES = ['interro1', 'interro2', 'interro3', 'interro4'];

    public $counter = 0;

    public string $classe_slug;

    public ?string $subject_slug = null;

    public ?int $classe_subject_id = null;

    public ?int $period = null;

    public ?int $editingStudentId = null;

    public array $editInputs = [];

    public array $pendingEdits = [];

    public function mount(string $classe_slug, ?string $subject_slug = null)
    {
        if (!$classe_slug) {
            abort(404);
        }

        $this->classe_slug = $classe_slug;

        $this->loadActivePeriod();

        // Priorité à l'URL
        if ($subject_slug) {
            $this->subject_slug = $subject_slug;
            session()->put($this->subjectSessionKey(), $subject_slug);
        }
        // Sinon on regarde la session
        elseif (session()->has($this->subjectSessionKey())) {
            $this->subject_slug = session()->get($this->subjectSessionKey());
        }
        // Aucune matière → on nettoie les sessions liées aux notes
        else {
            $this->clearMarksSessions();
            $this->subject_slug = null;
        }

        if ($this->subject_slug) {
            $this->classe_subject_id = $this->classe_subject?->id;
        }

        $this->loadPendingEditsFromSession();
    }

    public function loadActivePeriod()
    {
        if ($this->activeYear && $this->activeYear->is_active && $this->activeYear->active_period) {
            $this->period = $this->activeYear->active_period;
        }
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

    #[On('DataUpdatedEventLiveEvent')]
    public function reloaddata()
    {
        unset($this->marksData);
        $this->counter++;
    }

    public function updatedPeriod()
    {
        unset($this->marksData);

        $this->editingStudentId = null;
        $this->editInputs = [];

        $this->loadPendingEditsFromSession();
    }

    public function updatedSubjectSlug(?string $slug)
    {
        if ($slug && $slug !== '') {
            return $this->redirectRoute(
                name: 'tenant.classe.students.marks.manager',
                parameters: [
                    'classe_slug'  => $this->classe_slug,
                    'subject_slug' => $slug,
                ],
                navigate: true
            );
        }

        // Désélection
        session()->forget($this->subjectSessionKey());
        $this->subject_slug = null;
        $this->classe_subject_id = null;

        return $this->redirectRoute(
            name: 'tenant.classe.students.marks.manager',
            parameters: ['classe_slug' => $this->classe_slug],
            navigate: true
        );
    }

    // ─── Session helpers ───────────────────────────────────────────────

    private function subjectSessionKey(): string
    {
        return "director_marks_subject:{$this->classe_slug}";
    }

    private function pendingEditsSessionKey(): string
    {
        return "director_marks_edit:{$this->classe_subject_id}:pending:{$this->period}";
    }

    private function clearMarksSessions(): void
    {
        session()->forget($this->subjectSessionKey());

        // On nettoie tous les pending edits de cette classe
        $keys = collect(session()->all())
            ->keys()
            ->filter(fn ($k) => str_starts_with($k, "director_marks_edit:"));

        foreach ($keys as $key) {
            session()->forget($key);
        }
    }

    private function loadPendingEditsFromSession(): void
    {
        $this->pendingEdits = ($this->period && $this->classe_subject_id)
            ? session()->get($this->pendingEditsSessionKey(), [])
            : [];
    }

    private function savePendingEditsToSession(): void
    {
        if (!$this->period || !$this->classe_subject_id) {
            return;
        }

        session()->put($this->pendingEditsSessionKey(), $this->pendingEdits);
    }

    private function formatMarkValue(float $value): string
    {
        $formatted = rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');

        return str_replace('.', ',', $formatted);
    }

    // ─── Édition d'un apprenant ────────────────────────────────────────

    public function editStudentMark(int $student_id)
    {
        if (!$this->period) {
            return;
        }

        $student = $this->students->firstWhere('id', $student_id);

        if (!$student) {
            return;
        }

        $currentMarks = [];

        if (isset($this->marksData[$student_id]['marks'])) {
            $currentMarks = $this->marksData[$student_id]['marks'];
        }

        $existingTypes = collect($this->markColumns())
            ->keys()
            ->filter(fn ($type) => !is_null($currentMarks[$type]['value'] ?? null))
            ->values()
            ->all();

        if (empty($existingTypes)) {
            $this->notification()->send([
                'icon'        => 'warning',
                'title'       => 'Aucune note à modifier',
                'description' => "{$student->getFullName()} n'a aucune note enregistrée pour cette période.",
            ]);

            return;
        }

        $this->editingStudentId = $student_id;

        $pending = $this->pendingEdits[$student_id] ?? null;

        $this->editInputs = [];

        foreach ($existingTypes as $type) {
            $value = $pending
                ? ($pending[$type] ?? null)
                : ($currentMarks[$type]['value'] ?? null);

            $this->editInputs[$type] = !is_null($value) ? $this->formatMarkValue((float) $value) : '';
        }
    }

    public function cancelEditStudentMark(): void
    {
        $this->editingStudentId = null;
        $this->editInputs = [];
    }

    public function finishEditStudentMark(): void
    {
        if (!$this->editingStudentId) {
            return;
        }

        $studentId = $this->editingStudentId;
        $student   = $this->students->firstWhere('id', $studentId);

        try {
            $values = [];

            foreach ($this->editInputs as $type => $raw) {
                $raw = trim((string) $raw);

                if ($raw === '') {
                    $values[$type] = null;
                    continue;
                }

                $normalized = str_replace(',', '.', $raw);
                $label      = $this->markColumns()[$type] ?? $type;

                if (!is_numeric($normalized)) {
                    throw new \InvalidArgumentException("La valeur \"{$raw}\" n'est pas une note valide pour \"{$label}\".");
                }

                $value = round((float) $normalized, 2);

                if ($value < 0 || $value > 20) {
                    throw new \InvalidArgumentException("La note \"{$raw}\" pour \"{$label}\" doit être comprise entre 0 et 20.");
                }

                $values[$type] = $value;
            }

            $this->pendingEdits[$studentId] = $values;
            $this->savePendingEditsToSession();

            $this->editingStudentId = null;
            $this->editInputs = [];

            $this->notification()->send([
                'icon'        => 'success',
                'title'       => 'Modifications enregistrées',
                'description' => "Les modifications de {$student?->getFullName()} sont en attente de confirmation.",
            ]);
        } catch (\InvalidArgumentException $e) {
            $this->notification()->send([
                'icon'        => 'error',
                'title'       => 'Erreur de saisie',
                'description' => $e->getMessage(),
            ]);
        }
    }

    public function removePendingEdit(int $student_id): void
    {
        unset($this->pendingEdits[$student_id]);
        $this->savePendingEditsToSession();
    }

    public function cancelAllPendingEdits(): void
    {
        $this->pendingEdits = [];

        if ($this->period && $this->classe_subject_id) {
            session()->forget($this->pendingEditsSessionKey());
        }

        $this->notification()->send([
            'icon'  => 'success',
            'title' => 'Toutes les modifications en attente ont été annulées',
        ]);
    }


    protected function periodLabel(): string
    {
        return $this->activeYear?->periodLabel() ?? 'période';
    }

    public function confirmMarksUpdate(): void
    {
        $label = $this->periodLabel();

        if (empty($this->pendingEdits)) {
            $this->notification()->send([
                'icon'  => 'warning',
                'title' => 'Aucune modification en attente',
            ]);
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


        $payload = collect($this->pendingEdits)
            ->map(fn ($marks, $studentId) => [
                'student_id' => (int) $studentId,
                'marks'      => $marks,
            ])
            ->values()
            ->all();



        event(new InitProcessToUpdateStudentsMarksEvent(
            tenantId: tenancy()->tenant->id,
            teacherId: null,
            classeId: $this->classe->id,
            subjectId: $this->subject->id,
            period: $this->period,
            data: $payload,
            schoolYearId: $this->activeYear->id,
            is_director: true
        ));

        $this->pendingEdits = [];
        session()->forget($this->pendingEditsSessionKey());

        $this->notification()->send([
            'icon'        => 'success',
            'title'       => 'Mise à jour lancée',
            'description' => count($payload) . " apprenant(s) en cours de traitement.",
        ]);
    }

    // ─── Computed ──────────────────────────────────────────────────────

    #[Computed]
    public function classe_subject()
    {
        if (!$this->subject_slug) {
            return null;
        }

        $classe_subject = ClasseSubjectOfSchoolYear::with(['teacher', 'classe', 'subject'])
            ->whereHas('classe', fn ($qc) => $qc->where('slug', $this->classe_slug))
            ->whereHas('subject', fn ($qs) => $qs->where('slug', $this->subject_slug))
            ->where('school_year_id', $this->activeYear->id)
            ->when($this->period, function($q){
                $q->where(function($qq){
                    $qq->where('period', $this->period)->orWhereNull('period');
                });
                })
            ->whereNull('ended_at')
            ->where('is_active', true)
            ->first();

        if (!$classe_subject) {
            abort(404);
        }

        return $classe_subject;
    }

    #[Computed]
    public function availableSubjects()
    {
        return Subject::query()
            ->whereHas('classeSubjects', fn ($q) =>
                $q->where('classe_id', $this->classe->id)
                  ->where('school_year_id', $this->activeYear->id)
                  ->where('is_active', true)
                  ->when($this->period, function($q){
                    $q->where(function($qq){
                        $qq->where('period', $this->period)->orWhereNull('period');
                    });
                  })
                  ->whereNull('ended_at')
            )
            ->orderBy('name')
            ->get();
    }

    #[Computed]
    public function classe()
    {
        if (!$this->classe_slug) {
            abort(404);
        }

        $classe = Classe::where('slug', $this->classe_slug)
            ->where('school_year_id', $this->activeYear->id)
            ->first();

        if (!$classe) {
            abort(404);
        }

        return $classe;
    }

    #[Computed]
    public function effectifs()
    {
        return app(ClasseEffectifsService::class)->getEffectifs($this->classe->id);
    }

    #[Computed]
    public function students()
    {
        return Student::whereHas('yearlyClasseStudents', fn ($q) =>
            $q->where('classe_id', $this->classe->id)
              ->where('school_year_id', $this->classe->school_year_id)
              ->where('is_active', true)
        )
        ->orderBy('name')
        ->orderBy('prenames')
        ->get();
    }

    #[Computed]
    public function subject()
    {
        if (!$this->subject_slug) {
            return null;
        }

        $subject = Subject::firstWhere('slug', $this->subject_slug);

        if (!$subject) {
            abort(404);
        }

        return $subject;
    }

    #[Computed]
    public function user()
    {
        return auth('tenant')->user();
    }

    #[Computed]
    public function activeYear(): ?SchoolYear
    {
        return SchoolYear::current()->first();
    }

    #[Computed]
    public function periods_types()
    {
        return $this->activeYear->getPeriods();
    }

    #[Computed]
    public function marksData(): array
    {
        if (!$this->period || !$this->subject_slug) {
            return [];
        }

        return app(ClasseSubjectMarksCacheService::class)->get(
            $this->classe->id,
            $this->subject->id,
            $this->period,
            $this->activeYear->id
        );
    }

    #[Computed]
    public function studentsRows(): array
    {
        $marksData = $this->marksData;

        return $this->students->map(function (Student $student) use ($marksData) {
            $data = $marksData[$student->id] ?? [
                'marks'       => [],
                'moy_interro' => null,
                'moy'         => null,
                'moy_coef'    => null,
                'rank'        => null,
                'total'       => 0,
            ];

            return [
                'student'     => $student,
                'marks'       => collect(array_keys($this->markColumns()))
                    ->mapWithKeys(fn ($t) => [$t => $data['marks'][$t]['value'] ?? null])
                    ->all(),
                'moy_interro' => $data['moy_interro'],
                'moy'         => $data['moy'],
                'moy_coef'    => $data['moy_coef'],
                'rank'        => $data['rank'],
            ];
        })
        ->sortBy(fn ($row) => $row['student']->name . $row['student']->prenames)
        ->values()
        ->all();
    }

    #[Computed]
    public function devoirColumns(): array
    {
        $devoirsType = tenant()->devoirs_type ?? 'devoir1-devoir2';

        if ($this->classe->is_new_system) {
            return [
                'devoir1' => 'Examen',
                'devoir2' => 'Rattrap.',
            ];
        }

        return $devoirsType === 'devoir1-compo'
            ? ['devoir1' => 'Devoir 1', 'compo' => 'Compo']
            : ['devoir1' => 'Devoir 1', 'devoir2' => 'Devoir 2'];
    }

    #[Computed]
    public function markColumns(): array
    {
        return [
            'interro1' => 'Interro 1',
            'interro2' => 'Interro 2',
            'interro3' => 'Interro 3',
            'interro4' => 'Interro 4',
        ] + $this->devoirColumns();
    }

    public function render()
    {
        return view('livewire.tenants.classes.students-marks-manager-component');
    }
}
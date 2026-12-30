<?php

namespace App\Livewire\Tenants\Teachers;

use App\Events\DataUpdatedEvent;
use App\Models\Filiar;
use App\Models\SchoolYear;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeacherYearlySubject;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Session;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use WireUi\Traits\WireUiActions;

#[Layout('livewire.layouts.tenant-auth-layout')]
#[Title("Gestion des matière de prof")]
class ManageTeacherSubjectsComponent extends Component
{
    use WireUiActions, WithPagination;

    public int $counter = 1;

    // ─── Sélection prof ───────────────────────────────────────────────
    public ?Teacher    $teacher     = null;

    #[Session]
    public ?int    $teacherId     = null;

    #[Session]
    public string  $teacherSearch = '';

    #[Session]
    public bool    $showDropdown  = false;

    // ─── Filtres matières disponibles ─────────────────────────────────
    #[Session]
    public string $subjectSearch = '';
    
    #[Session]
    public string $subjectLevel  = '';
    
    #[Session]
    public string $subjectType   = '';
    
    #[Session]
    public string $subjectSystem = 'all';

    #[Session]
    public ?int $filiar_id = null;
    

    public array $systems = [
        'all' => "Toutes les matières y compris les modules",
        'modules' => "Les modules",
        'default' => "Les matières non modules"
    ];

    public function mount(?string $teacher_uuid = null)
    {
        if ($teacher_uuid) {
            $teacher = Teacher::where('uuid', $teacher_uuid)->first();
            if ($teacher) {
                $this->teacher     = $teacher;
                $this->teacherId     = $teacher->id;
                $this->teacherSearch = $teacher->user?->name ?? $teacher->email;
                $this->showDropdown  = false;
            }
            else{
                return $this->redirect(route('tenant.teacher.manage.subjects'), navigate:true);
            }
        }

        if($this->teacherId){

            $this->showDropdown  = false;
        }
    }

    public function updatedTeacherSearch(): void
    {
        $this->showDropdown = strlen($this->teacherSearch) >= 2;
    }

    public function updatedSubjectSearch(): void { 


        $this->resetPage(); 
    }
    
    public function updatedSubjectType(): void   { 

        $this->resetPage(); 
    }

    public function updatedSubjectSystem(): void   { 

        $this->resetPage(); 
    }

    public function updatedFiliarId(): void   { 

        $this->resetPage(); 
    }

    // ─── Sélection prof ───────────────────────────────────────────────

    public function selectTeacher(int $id, string $name): void
    {
        $this->teacherId     = $id;
        $this->teacherSearch = $name;
        $this->teacher = $this->selectedTeacher;
        $this->showDropdown  = false;
        $this->resetPage();

    }

    public function clearTeacher()
    {
        $this->teacherId     = null;
        $this->teacher     = null;
        $this->teacherSearch = '';
        $this->showDropdown  = false;
        $this->resetPage();

        return $this->redirect(route('tenant.teacher.manage.subjects'), navigate:true);

    }

    #[On('DataUpdatedEventLiveEvent')]
    public function reloaddata()
    {
        $this->counter++;
    }

    // ─── Computed ─────────────────────────────────────────────────────
    #[Computed]
    public function activeYear(): ?SchoolYear
    {
        return SchoolYear::current()->first();
    }


    #[Computed]
    public function filiars()
    {
        return Filiar::query()
        ->where('is_new_system', true)
        ->orderBy('name')
        ->get(['id', 'name', 'code']);
    }

    #[Computed]
    public function teacherResults()
    {
        if (strlen($this->teacherSearch) < 2) {
            return collect();
        }

        return Teacher::where('status', 'active')
            ->whereHas('user', fn($q) =>
                $q->where('name', 'like', '%'.$this->teacherSearch.'%')
            )
            ->whereHas('yearlyAccesses', fn($qq) =>
                $qq->where('school_year_id', $this->activeYear->id)
                ->where('status', 'active')
            )
            ->orWhere('email', 'like', '%'.$this->teacherSearch.'%')
            ->orWhere('identifiant', 'like', '%'.$this->teacherSearch.'%')
            ->with('user')
            ->limit(8)
            ->get();
    }

    #[Computed]
    public function selectedTeacher(): ?Teacher
    {
        return $this->teacherId ? Teacher::with('user')->find($this->teacherId) : null;
    }

    #[Computed]
    public function linkedSubjects()
    {
        if (!$this->teacherId || !$this->activeYear) {
            return collect();
        }

        return TeacherYearlySubject::where('teacher_id', $this->teacherId)
            ->where('school_year_id', $this->activeYear->id)
            ->where('is_active', true)
            ->with('subject')
            ->get();
    }

    #[Computed]
    public function availableSubjects()
    {
        return Subject::where('is_active', true)
            ->conduiteless()
            ->when($this->subjectSearch, function ($q) {
                $q->where(function ($q) {
                    $q->where('name', 'like', '%'.$this->subjectSearch.'%')
                    ->orWhere('code', 'like', '%'.$this->subjectSearch.'%');
                });
            })
            ->when($this->filiar_id, fn ($q) => $q->where('filiar_id', $this->filiar_id))
            ->when($this->subjectType, fn ($q) => $q->where('type', $this->subjectType))
            ->when($this->subjectSystem === 'modules', fn ($q) => $q->where('is_module', true))
            ->when($this->subjectSystem === 'default', fn ($q) => $q->where('is_module', false))
            // Pas de when pour 'all' → on ne filtre pas sur is_module
            ->orderBy('name')
            ->paginate(12);
    }

    public function isLinked(int $subjectId): bool
    {
        return $this->linkedSubjects->contains('subject_id', $subjectId);
    }

    // ─── Actions ──────────────────────────────────────────────────────

    public function linkSubject(int $subjectId): void
    {
        if (!$this->teacherId || !$this->activeYear) {
            return;
        }

        $subject = Subject::find($subjectId);

        if (!$subject) {
            $this->notification()->error(
                title: 'Erreur',
                description: 'Matière introuvable.',
            );
            return;
        }

        TeacherYearlySubject::updateOrCreate(
            [
                'teacher_id'     => $this->teacherId,
                'subject_id'     => $subjectId,
                'school_year_id' => $this->activeYear->id,
            ],
            [
                'is_active' => true,
            ]
        );

        broadcast(new DataUpdatedEvent(tenant('id')));

        unset($this->linkedSubjects);
    }

    public function unlinkSubject(int $subjectId): void
    {
        if (!$this->teacherId || !$this->activeYear) return;

        $subject = Subject::find($subjectId);

        if(!$this->selectedTeacher->ensureThatTeacherDoesntHaveClasseWithThisSubject($subjectId)){

            $this->notification()->send([
                'icon'        => 'warning',
                'timeout' => 0,
                'title'       => "Vous ne pouvez pas retirer cette matière!",
                'description' => $this->selectedTeacher->getFullName() . " enseigne cette matière « {$subject->name} » dans au moins une classe. Pour lui retirer cette matière, vous devez d'abord lui retirer cette ou ces classe(s) concernée(s)!",
            ]);


            return;

        }

        TeacherYearlySubject::where('teacher_id', $this->teacherId)
            ->where('subject_id', $subjectId)
            ->where('school_year_id', $this->activeYear->id)
            ->delete();

        broadcast(new DataUpdatedEvent(tenant('id')));

        unset($this->linkedSubjects);
    }

    // ─── Render ───────────────────────────────────────────────────────

    public function render()
    {
        return view('livewire.tenants.teachers.manage-teacher-subjects-component');
    }
}

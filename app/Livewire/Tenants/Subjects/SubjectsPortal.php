<?php

namespace App\Livewire\Tenants\Subjects;

use App\Livewire\Tenants\ActionsTraits\SubjectsActions;
use App\Models\Filiar;
use App\Models\SchoolYear;
use App\Models\Subject;
use App\Models\SubjectAnimationTime;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Session;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use WireUi\Traits\WireUiActions;

#[Layout('livewire.layouts.tenant-auth-layout')]
#[Title("Portail des matières")]
class SubjectsPortal extends Component
{

    use WireUiActions, WithPagination, SubjectsActions;

    public $perPage = 15;

    public $counter = 0;

    #[Session]
    public ?string $search = null;

    #[Session]
    public ?string $is_active = 'actives';

    #[Session]
    public ?string $system = 'all';

    #[Session]
    public ?string $type = null;

    #[Session]
    public ?int $filiar_id = null;


    public ?string $school_year_selected;


    public array $systems = [
        'all' => "Toutes les matières modules ou non",
        'modules' => "Les modules",
        'default' => "Toutes les matières non modules",
    ];

    public function clearFilters()
    {
        $this->reset('search', 'type', 'is_active', 'system', 'filiar_id');


    }

    #[On('DataUpdatedEventLiveEvent')]
    public function reloaddata()
    {
        $this->counter++;
        unset($this->subjects);
    }

    #[Computed]
    public function activeYear(): ?SchoolYear
    {
        return SchoolYear::current()->first();
    }
    
    #[On('yearChanged')]
    public function onYearChanged(?string $schoolYear)
    {
        $this->school_year_selected = $schoolYear;
    }


    public function updatingType()
    {
        $this->resetPage();
    }

    public function updatingFiliarId()
    {
        $this->resetPage();
    }


    public function updatingSearch()
    {
        $this->resetPage();
    } 
    
    public function updatingIsActive()
    {
        $this->resetPage();
    }

    #[Computed]
    public function filiars()
    {
        return Filiar::query()
        ->when($this->system && $this->system === 'modules', fn($qa) =>
            $qa->where('is_new_system', true)
        )
        ->when($this->system && $this->system === 'default', fn($qa) =>
            $qa->where('is_new_system', false)
        )
        ->orderBy('name')
        ->get(['id', 'name', 'code']);
    }

    

    #[Computed]
    public function subjects()
    {
        return Subject::withTrashed($this->is_active && $this->is_active === 'corbeille')
                        ->when($this->search, fn($qs) =>
                            $qs->where('name', 'like', '%' . $this->search . '%')
                            ->orWhere('code', 'like', '%' . $this->search . '%')
                        )
                        ->when($this->is_active && $this->is_active === 'actives', fn($qa) =>
                            $qa->where('is_active', true)
                        )
                        ->when($this->filiar_id, fn($qa) =>
                            $qa->where('filiar_id', $this->filiar_id)
                        )
                        ->when($this->is_active && $this->is_active === 'desactives', fn($qa) =>
                            $qa->where('is_active', false)
                        )
                        ->when($this->system && $this->system === 'modules', fn($qa) =>
                            $qa->where('is_module', true)
                        )
                        ->when($this->system && $this->system === 'default', fn($qa) =>
                            $qa->where('is_module', false)
                        )
                        ->when($this->system && $this->system === 'all', fn($qa) =>
                            $qa->where('is_module', false)->orWhere('is_module', true)
                        )
                        ->when($this->is_active && $this->is_active === 'corbeille', fn($qa) =>
                            $qa->whereNotNull('deleted_at')
                        )
                        ->when($this->type, fn($qt) =>
                            $qt->where('type', $this->type)
                        )
                        ->orderBy('name')
                        ->paginate($this->perPage);
    }


    public function render()
    {
        return view('livewire.tenants.subjects.subjects-portal');
    }
}

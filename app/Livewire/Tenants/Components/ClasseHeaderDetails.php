<?php

namespace App\Livewire\Tenants\Components;

use App\Models\Classe;
use App\Models\ClasseSubjectOfSchoolYear;
use App\Models\SchoolYear;
use App\Models\Subject;
use App\Services\ClassesServices\ClasseEffectifsService;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

class ClasseHeaderDetails extends Component
{

    public Classe $classe;

    public Subject $subject;

    public $counter = 0;


    #[Computed]
    public function effectifs()
    {
        $effectifs = app(ClasseEffectifsService::class)->getEffectifs($this->classe->id);

        return $effectifs;
    }

    #[Computed]
    public function principal()
    {
        return $this->classe ? $this->classe->principal : null;
    }


    #[Computed]
    public function principalSubjects()
    {
        if($this->principal){

            return $this->principal->getSubjectsForThisClasse($this->classe->id);
        }

        return [];
    }

    public function loadActivePeriod()
    {
        if($this->activeYear && $this->activeYear->is_active && $this->activeYear->active_period){

            return $this->activeYear->active_period;
        }

        return null;

    }

    public function canAccessToSubjectInThisPeriod(): bool
    {
        if(!$this->loadActivePeriod()) return false;

        return ClasseSubjectOfSchoolYear::where('classe_id', $this->classe->id)
            ->where('subject_id', $this->subject->id)
            ->where('school_year_id', $this->activeYear->id)
            ->when($this->loadActivePeriod(), function($q){
                $q->where(function($qq){
                    $qq->where('period', $this->loadActivePeriod())->orWhereNull('period');
                });
            })
        ->whereNull('ended_at')
        ->where('is_active', true)->exists();
    }

    #[Computed]
    public function activeYear(): ?SchoolYear
    {
        return SchoolYear::current()->first();
    }

    #[On("NewSchoolYearCreatedLiveEvent")]
    public function newSchoolYearCreated()
    {
        $this->counter++;
    }

    #[On("SchoolYearUpdatedLiveEvent")]
    public function schoolYearUpdated()
    {
        $this->counter++;
    }

    #[On('DataUpdatedEventLiveEvent')]
    public function reloadData(): void
    {
        $this->counter++;
    }

    public function render()
    {
        return view('livewire.tenants.components.classe-header-details');
    }
}

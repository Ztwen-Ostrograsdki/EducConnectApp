<?php

namespace App\Livewire\Tenants\Classes;

use App\Events\DataUpdatedEvent;
use App\Models\Classe;
use App\Models\ClasseSubjectOfSchoolYear;
use App\Models\SchoolYear;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Session;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use WireUi\Traits\WireUiActions;

#[Layout('livewire.layouts.tenant-auth-layout')]
#[Title('Gestion : modules de classe')]
class ManageClasseModulesPeriods extends Component
{
    use WireUiActions, WithPagination;

    public ?Classe $classe = null;

    #[Session]
    public ?int $classeId = null;


    #[Session]
    public ?int $period = null;

    #[Session]
    public ?int $classeSubjectId = null;

    // ─── Computed ─────────────────────────────────────────────────────

    #[Computed]
    public function activeYear(): ?SchoolYear
    {
        return SchoolYear::current()->first();
    }

    #[Computed]
    public function classes()
    {
        return Classe::where('school_year_id', $this->activeYear?->id)
            ->with(['classeSubjects', 'subjects'])
            ->get();
    }

    #[Computed]
    public function periods()
    {
        return $this->activeYear->getPeriods();
    }

    #[Computed]
    public function selectedClasse()
    {
        if($this->classeId){

            return Classe::find($this->classeId);
        }

        return null;
    }

    #[Computed]
    public function module()
    {
        if($this->classeSubjectId){

            return ClasseSubjectOfSchoolYear::find($this->classeSubjectId)?->module;
        }

        return null;
    }

    #[Computed]
    public function modules()
    {
        if($this->classeId){

            return Classe::find($this->classeId)->classeSubjects;
        }

        return null;
    }

    public function save(): void
    {
        if($this->selectedClasse && $this->module){

            try {

                $this->module->update(['period' => $this->period]);

                unset($this->module);

                $this->reset('classeSubjectId');
                
                $this->notification()->success(
                    title: 'Classe mise à jour',
                    description: "Le module dans la classe a été mis à jour avec succès.",
                );

            } catch (\Throwable $th) {
                
                $this->notification()->error(
                    title: 'Une erreur s\'est produite lors de la mise à jour de la période du module dans la classe',
                    description: 'Erreur : ' . cutter($th->getMessage(), 1500),
                );
            }
        }

        broadcast(new DataUpdatedEvent(tenant('id')));
    }

    public function render()
    {
        return view('livewire.tenants.classes.manage-classe-modules-periods');
    }


    
}

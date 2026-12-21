<?php

namespace App\Livewire\Tenants\ActionsTraits;

use App\Events\DataUpdatedEvent;
use App\Events\InitProcessToShareClasseStudentsNotesEvent;
use App\Jobs\JobToGeneratePrintableClassesDataForThePrintViewComponent;
use App\Jobs\JobToRecreateClassesOfPreviousYear;
use App\Models\Classe;
use App\Models\Filiar;
use App\Models\Promotion;
use App\Models\SchoolYear;
use App\Models\Serial;
use App\Services\DashboardCounterService;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Attributes\Session;
use Livewire\WithPagination;
use WireUi\Traits\WireUiActions;

trait ClassesActions{


	use WithPagination, WireUiActions;

    public string $search      = '';
    public string $level       = '';
    public int    $perPage     = 10;


    #[Session(key: 'classes_portal.filters.promotion')]
    public string $promotion = '';

    #[Session(key: 'classes_portal.filters.system')]
    public string $system = '';

    #[Session(key: 'classes_portal.filters.filiar')]
    public string $filiar = '';

    #[Session(key: 'classes_portal.filters.serial')]
    public string $serial = '';

    #[Session(key: 'classes_portal.filters.status')]
    public string $status = 'actives';



    public ?string $targetedClasseUuid = null;


    // Reset pagination quand un filtre change
    public function updated($property): void
    {
        if (in_array($property, ['search', 'promotion', 'system', 'filiar', 'serial', 'status', 'level', 'perPage'])) {
            $this->resetPage();
        }
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'promotion', 'filiar', 'serial', 'level', 'status', 'system']);

        $this->resetPage();
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }
    
    public function updatingStatus()
    {
        $this->resetPage();
    }

    public function updatingPromotion()
    {
        $this->resetPage();
    }

    public function updatingFiliar()
    {
        $this->resetPage();
    }

    public function updatingSerial()
    {
        $this->resetPage();
    }

    public function updatingSystem()
    {
        $this->resetPage();
    }


    #[On('DataUpdatedEventLiveEvent')]
    public function reloadData(): void
    {
        $this->resetPage();
    }

    // ─── Computed ─────────────────────────────────────────────────────

    #[Computed]
    public function activeYear(): ?SchoolYear
    {
        return SchoolYear::current()->first();
    }


    #[Computed]
    public function previousYear(): ?SchoolYear
    {
        return tenant()->previousYear();
    }

    #[Computed]
    public function promotions()
    {
        return array_unique(Promotion::where('is_active', true)->orderBy('name')->pluck('name')->toArray());
    }

    #[Computed]
    public function filiars()
    {
        return Filiar::where('is_active', true)->orderBy('name')->get(['id', 'name']);
    }

    #[Computed]
    public function serials()
    {
        return Serial::where('is_active', true)->orderBy('name')->get(['id', 'name']);
    }

    #[Computed]
    public function stats(): array
    {
        return app(DashboardCounterService::class)->getMany([
            'students',
            'students_in_classe',
            'teachers_in_classes',
            'teachers',
            'classes_actives',
            'classes_closeds',
            'classes_unactives',
            'promotions_actives',
            'serials_actives',
            'filiars_actives',
        ]);
    }


    public function lockClasse(?int $classeId = null)
    {
         $this->dispatch('swal', [
            'title'             => 'Verrouiller la classe ?',
            'text'              => "Les enseignants n'auront plus accès.",
            'icon'              => 'warning',
            'showCancelButton'  => true,
            'confirmButtonText' => 'Oui, verrouiller',
            'cancelButtonText'  => 'Annuler',
            'confirmButtonColor' => '#6366f1',
            'cancelButtonColor'  => '#475569',
            'onConfirmed'        => 'ConfirmClasseLock',
            'onConfirmedParams'  => ['classeId' => $classeId], // ← paramètres transmis
        ]);
    }

    #[On('ConfirmClasseLock')]
    public function onConfirmClasseLock(?int $classeId = null): void
    {
        $classe = Classe::findOrFail($classeId);

        $classe?->update(['is_locked' => true]);

        broadcast(new DataUpdatedEvent(tenant('id')));

        $this->notification()->success(
                title: 'Classe ' . $classe->name . 'Verrouillée',
                description: "La classe {$classe->name} a été verrouillée avec succès.",
            );
    }


    public function unlockClasse(?int $classeId = null)
    {
         $this->dispatch('swal', [
            'title'             => 'Déverrouiller la classe ?',
            'text'              => 'La classe sera de nouveau accessible',
            'icon'              => 'warning',
            'showCancelButton'  => true,
            'confirmButtonText' => 'Oui, déverrouiller',
            'cancelButtonText'  => 'Annuler',
            'confirmButtonColor' => '#6366f1',
            'cancelButtonColor'  => '#475569',
            'onConfirmed'        => 'ConfirmClasseUnlock',
            'onConfirmedParams'  => ['classeId' => $classeId], // ← paramètres transmis
        ]);
    }

    #[On('ConfirmClasseUnlock')]
    public function onConfirmClasseLocked(?int $classeId = null): void
    {
        $classe = Classe::findOrFail($classeId);

        $classe?->update(['is_locked' => false]);

        broadcast(new DataUpdatedEvent(tenant('id')));

        $this->notification()->success(
                title: 'Classe ' . $classe->name . 'déverrouillée',
                description: "La classe {$classe->name} a été déverrouillée avec succès.",
            );
    }


    public function activateClasse(?int $classeId = null)
    {
         $this->dispatch('swal', [
            'title'             => 'Activer la classe ?',
            'text'              => 'La classe sera de nouveau accessible',
            'icon'              => 'warning',
            'showCancelButton'  => true,
            'confirmButtonText' => 'Oui, Activer',
            'cancelButtonText'  => 'Annuler',
            'confirmButtonColor' => '#6366f1',
            'cancelButtonColor'  => '#475569',
            'onConfirmed'        => 'ConfirmClasseActivation',
            'onConfirmedParams'  => ['classeId' => $classeId], // ← paramètres transmis
        ]);
    }

    #[On('ConfirmClasseActivation')]
    public function onConfirmClasseActivation(?int $classeId = null): void
    {
        $classe = Classe::findOrFail($classeId);

        $classe?->update(['is_active' => true]);

        broadcast(new DataUpdatedEvent(tenant('id')));

        $this->notification()->success(
                title: 'Classe ' . $classe->name . 'activée',
                description: "La classe {$classe->name} a été activée | réouverte avec succès.",
            );
    }


    public function closeClasse(?int $classeId = null)
    {
        $this->dispatch('swal', [
            'title'             => 'Fermer la classe ?',
            'text'              => 'La classe ne plus sera plus accessible au cours de cette année',
            'icon'              => 'warning',
            'showCancelButton'  => true,
            'confirmButtonText' => 'Oui, fermer',
            'cancelButtonText'  => 'Annuler',
            'confirmButtonColor' => '#6366f1',
            'cancelButtonColor'  => '#475569',
            'onConfirmed'        => 'ConfirmToClasseClose',
            'onConfirmedParams'  => ['classeId' => $classeId], // ← paramètres transmis
        ]);
    }

    #[On('ConfirmToClasseClose')]
    public function onConfirmToClasseClose(?int $classeId = null): void
    {
        $classe = Classe::findOrFail($classeId);

        $classe?->update(['is_active' => false]);

        broadcast(new DataUpdatedEvent(tenant('id')));

        $this->notification()->success(
                title: 'Classe ' . $classe->name . 'fermée',
                description: "La classe {$classe->name} a été fermée avec succès.",
            );
    }


	public function moveClasseToTrash(int $classeId): void
    {
        $this->dispatch('swal', [
            'title'             => 'Supprimer la classe ?',
            'text'              => 'La classe sera envoyée dans la corbeille et sera définitivement supprimée après 30 jours',
            'icon'              => 'warning',
            'showCancelButton'  => true,
            'confirmButtonText' => 'Oui, Supprimer',
            'cancelButtonText'  => 'Annuler',
            'confirmButtonColor' => '#6366f1',
            'cancelButtonColor'  => '#475569',
            'onConfirmed'        => 'ConfirmToMoveClasseToTrash',
            'onConfirmedParams'  => ['classeId' => $classeId], // ← paramètres transmis
        ]);

    }

    #[On('ConfirmToMoveClasseToTrash')]
    public function onConfirmToMoveClasseToTrash(int $classeId): void
    {
       $classe = Classe::find($classeId);

        if($classe){

			$classe_name = $classe->name;

			$classe?->delete();

			$this->notification()->send([
				'icon'        => 'success',
				'title'       => 'Classe envoyée dans la corbeille',
				'description' => "Le classe " . $classe_name . " a été envoyée dans la corbeille et ne sera donc plus accessible sur la plateforme. Elle sera complètement supprimée après une durée de 30 jours",
			]);

            broadcast(new DataUpdatedEvent(tenant('id')));

        }
        else{

            $this->notification()->send([
                'icon'        => 'error',
                'title'       => 'Classe introuvable',
                'description' => "La classe n'existe pas dans la base de données",
            ]);
            
        }
        
        
    }


    public function generateClassesListAsPDF()
    {
        $config = [
            "activeConfig"       => null,
            "lockedConfig"       => null,
            "ppConfig"           => null,
            "hasStudentsConfig"  => null,
            "hasTeachersConfig"  => null,
            "filiar_id"          => null,
            "serial_id"          => null,
            "promotion_id"       => null,
            "promotionInGroups"  => null,
            "level"              => null,
        ];

        JobToGeneratePrintableClassesDataForThePrintViewComponent::dispatch(
            tenantId:       tenant('id'),
            notifiableId:   auth('tenant')->user()->id,
            docTitle:       "Liste-des-classes-avec-PP-et-respos-effectifs",
            school_year_id: null,
            config: [
                ...$config,
                'tableColumns' => null,
            ],
        );

        $this->notification()->success(title: 'Génération de la liste des classes en PDF est lancée');

    }


    public function shareClasseStudentsNotes(int $classeId, ?int $subjectId = null)
    {
        $classe = Classe::find($classeId);

        $period = $this->period ?? SchoolYear::current()->first()?->active_period;

        if (! $period) {
            $this->notification()->error(title: "Aucune période active définie.");
            return;
        }

        $domain = request()->getSchemeAndHttpHost();

        $space_url = get_tenant_url($domain);

        InitProcessToShareClasseStudentsNotesEvent::dispatch(
            tenantId:       tenant('id'),
            notifiableId:   auth('tenant')->user()->id,
            classeId:       $classeId,
            period:         $period,
            subjectId:     $subjectId,
            schoolYearId: SchoolYear::current()->first()?->id,
            space_url: $space_url,

        );

        $this->notification()->success(title: 'Chargement des notes... Génération du document...');
    }


    public function createClassesOfThePreviousYear(): void
    {
        $this->dispatch('swal', [
            'title'              => "Reconduire les classes de l'an dernier ?",
            'text'               => "Les classes actives de l'année précédente seront crées pour " . ($this->activeYear?->slug ?? 'l\'année active'),
            'icon'               => 'info',
            'showCancelButton'   => true,
            'confirmButtonText'  => 'Oui, re-créer',
            'cancelButtonText'   => 'Annuler',
            'confirmButtonColor' => '#84cc16',
            'cancelButtonColor'  => '#475569',
            'onConfirmed'        => 'RecreateClassesFromPreviousYear',
        ]);
    }

    #[On('RecreateClassesFromPreviousYear')]
    public function OnRecreateClassesFromPreviousYear(): void
    {
        $domain = request()->getSchemeAndHttpHost();

        JobToRecreateClassesOfPreviousYear::dispatch(
            tenantId: tenant('id'),
            domain:   $domain,
            taskTitle: "RE-CREATION DES CLASSES DE L'ANNEE PRECEDENTE",
        );

        $this->notification()->success(
            title: "Reconduction lancée",
            description: "Le processus de reconduction des classes de l'an a été lancé en arrière-plan.",
        );

        broadcast(new DataUpdatedEvent(tenant('id')));
    }




	
}
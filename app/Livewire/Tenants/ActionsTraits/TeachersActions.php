<?php

namespace App\Livewire\Tenants\ActionsTraits;

use App\Events\DataUpdatedEvent;
use App\Events\InitProcessToGrantYearlyAccessToTeachersEvent;
use App\Events\TeacherWasBlockedEvent;
use App\Jobs\JobBulkerActionsOnModels;
use App\Jobs\JobToReconductTeachersFromPreviousYear;
use App\Jobs\JobToSendCredentialsToUser;
use App\Models\Classe;
use App\Models\SchoolYear;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeacherYearlySubject;
use App\Models\User;
use Livewire\Attributes\On;
use Livewire\WithPagination;
use WireUi\Traits\WireUiActions;

trait TeachersActions{


	use WithPagination, WireUiActions;
    
    public $counterl = 3;

    public ?SchoolYear $current_active_year;

    #[On('DataUpdatedEventLiveEvent')]
    public function reloaddata()
    {
        $this->counterl++;
    }

    
    // ─── Actions individuelles ─────────────────────────────────────────

    public function lockTeacher(int $teacherId): void
    {
        $this->dispatch('swal', [
            'title'              => 'Bloquer cet enseignant ?',
            'text'               => 'L\'enseignant n\'aura plus accès à son espace.',
            'icon'               => 'warning',
            'showCancelButton'   => true,
            'confirmButtonText'  => 'Oui, bloquer',
            'cancelButtonText'   => 'Annuler',
            'confirmButtonColor' => '#f97316',
            'cancelButtonColor'  => '#475569',
            'onConfirmed'        => 'ConfirmTeacherLocking',
            'onConfirmedParams'  => ['teacherId' => $teacherId],
        ]);
    }

    #[On('ConfirmTeacherLocking')]
    public function ConfirmTeacherLocking(int $teacherId): void
    {
        $teacher = Teacher::find($teacherId);

        if (!$teacher) {
            $this->notification()->error(title: 'Enseignant introuvable');
            return;
        }

        $teacher->update(['blocked' => true]);

        broadcast(new TeacherWasBlockedEvent(tenant('id'), $teacher->user->id));

        $this->notification()->success(
            title: 'Enseignant bloqué',
            description: "L'enseignant {$teacher->getFullName()} a été bloqué.",
        );

        broadcast(new DataUpdatedEvent(tenant('id')));
    }

    public function lockAccessToClasse(int $teacherId, int $classeId): void
    {
        $this->dispatch('swal', [
            'title'              => "Restreindre l'accès de cet enseignant à la classe?",
            'text'               =>"L'enseignant ne pourra plus insérer ou éditer les notes dans cette classe!",
            'icon'               => 'question',
            'showCancelButton'   => true,
            'confirmButtonText'  => 'Oui, restreindre son accès',
            'cancelButtonText'   => 'Annuler',
            'confirmButtonColor' => '#84cc16',
            'cancelButtonColor'  => '#475569',
            'onConfirmed'        => 'ConfirmToLockTeacherAccessToClasse',
            'onConfirmedParams'  => ['teacherId' => $teacherId, 'classeId' => $classeId],
        ]);
    }

    #[On('ConfirmToLockTeacherAccessToClasse')]
    public function OnConfirmToLockTeacherAccessToClasse(int $teacherId, int $classeId): void
    {
        $teacher = Teacher::find($teacherId);

        $classe = Classe::find($classeId);

        if (!$teacher) {
            $this->notification()->error(title: 'Enseignant introuvable');
            return;
        }

        if (!$classe) {
            $this->notification()->error(title: 'Classe introuvable');
            return;
        }

        try {
            if($teacher->canAccessIntoClasse($classe->id)){

                $locked_for_teachers = $classe->locked_for_teachers;

                $locked_for_teachers[$teacherId] = $teacherId;

                $classe->update(['locked_for_teachers' => $locked_for_teachers]);

            }

            $this->notification()->success(
                title: "L'accès de l'enseignant à été restreint",
                description: "{$teacher->getFullName()} ne pourra plus insérer ou éditer les notes dans la classe de " . $classe->name,
            );

            broadcast(new DataUpdatedEvent(tenant('id')));

        } catch (\Throwable $th) {
            $this->notification()->error(
                title: "La restriction de l'accès de l'enseignant {$teacher?->getFullName()} à la classe {$classe->name} n'a pas pu être résolu ",
                description: "Raisons : " . cutter($th->getMessage(), 150),
            );
        }
    }

    public function unLockAccessToClasse(int $teacherId, int $classeId): void
    {
        $this->dispatch('swal', [
            'title'              => "Autoriser cet enseignant à éditer ou insérer les notes dans la classe?",
            'text'               =>"L'enseignant aura de nouveau libre accès aux notes",
            'icon'               => 'question',
            'showCancelButton'   => true,
            'confirmButtonText'  => 'Oui, Autoriser son accès',
            'cancelButtonText'   => 'Annuler',
            'confirmButtonColor' => '#84cc16',
            'cancelButtonColor'  => '#475569',
            'onConfirmed'        => 'UnlockAccessToClasse',
            'onConfirmedParams'  => ['teacherId' => $teacherId, 'classeId' => $classeId],
        ]);
    }

    #[On('UnlockAccessToClasse')]
    public function OnUnlockAccessToClasse(int $teacherId, int $classeId): void
    {
        $teacher = Teacher::find($teacherId);

        $classe = Classe::find($classeId);

        if (!$teacher) {
            $this->notification()->error(title: 'Enseignant introuvable');
            return;
        }

        if (!$classe) {
            $this->notification()->error(title: 'Classe introuvable');
            return;
        }

        try {
            if($teacher->cannotAccessIntoClasse($classe->id)){

                $locked_for_teachers = $classe->locked_for_teachers;

                unset($locked_for_teachers[$teacherId]);

                array_values($locked_for_teachers);

                $classe->update(['locked_for_teachers' => $locked_for_teachers]);

                broadcast(new DataUpdatedEvent(tenant('id')));

                $this->notification()->success(
                    title: "L'accès de l'enseignant à été autorisé",
                    description: "L'enseignant {$teacher->getFullName()} a de nouveau libre accès aux notes (édition et insertion) de la classe de " . $classe->name,
                );

            }

            

        } catch (\Throwable $th) {
            $this->notification()->error(
                title: "L'accès de l'enseignant {$teacher?->getFullName()} à la classe {$classe->name} n'a pas pu être résolu ",
                description: "Raisons : " . cutter($th->getMessage(), 150),
            );
        }
    }

    public function unlockTeacher(int $teacherId): void
    {
        $this->dispatch('swal', [
            'title'              => 'Débloquer cet enseignant ?',
            'text'               => 'L\'enseignant retrouvera accès à son espace.',
            'icon'               => 'question',
            'showCancelButton'   => true,
            'confirmButtonText'  => 'Oui, débloquer',
            'cancelButtonText'   => 'Annuler',
            'confirmButtonColor' => '#84cc16',
            'cancelButtonColor'  => '#475569',
            'onConfirmed'        => 'ConfirmTeacherUnLocking',
            'onConfirmedParams'  => ['teacherId' => $teacherId],
        ]);
    }

    #[On('ConfirmTeacherUnLocking')]
    public function OnConfirmTeacherUnLocking(int $teacherId): void
    {
        $teacher = Teacher::find($teacherId);


        if (!$teacher) {
            $this->notification()->error(title: 'Enseignant introuvable');
            return;
        }

        $teacher->update(['blocked' => false]);

        $this->notification()->success(
            title: 'Enseignant débloqué',
            description: "L'enseignant {$teacher->getFullName()} a été débloqué.",
        );

        broadcast(new DataUpdatedEvent(tenant('id')));
    }

    public function giveAccessForThisSchoolYear(int $teacherId): void
    {
        $this->dispatch('swal', [
            'title'              => 'Accorder l\'accès ?',
            'text'               => 'L\'enseignant sera enrôlé pour l\'année ' . ($this->activeYear?->slug ?? ''),
            'icon'               => 'info',
            'showCancelButton'   => true,
            'confirmButtonText'  => 'Oui, enrôler',
            'cancelButtonText'   => 'Annuler',
            'confirmButtonColor' => '#84cc16',
            'cancelButtonColor'  => '#475569',
            'onConfirmed'        => 'ConfirmGivingAccessToTeacher',
            'onConfirmedParams'  => ['teacherId' => $teacherId],
        ]);
    }

    #[On('ConfirmGivingAccessToTeacher')]
    public function OnConfirmGivingAccessToTeacher(int $teacherId): void
    {
        $teacher = Teacher::whereId($teacherId)->first();

        if (!$teacher) {
            $this->notification()->error(title: 'Enseignant introuvable');
            return;
        }
        $teacher->giveAccessToTeacherForThisSchoolYear(tenant('id'), null, request()->getSchemeAndHttpHost());
        $this->notification()->success(
            title: 'Processus lancé...',
            description: "Le processus d'accès pour {$teacher->getFullName()} a été lancé.",
        );


        broadcast(new DataUpdatedEvent(tenant('id')));
    }


    public function removeAccessForThisSchoolYear(int $teacherId): void
    {
        $this->dispatch('swal', [
            'title'              => 'Révoquer l\'accès ?',
            'text'               => 'L\'enseignant ne sera plus enrôlé pour l\'année ' . ($this->activeYear?->slug ?? ''),
            'icon'               => 'info',
            'showCancelButton'   => true,
            'confirmButtonText'  => 'Oui, retirer l\'accès ',
            'cancelButtonText'   => 'Annuler',
            'confirmButtonColor' => '#84cc16',
            'cancelButtonColor'  => '#475569',
            'onConfirmed'        => 'ConfirmToRemoveAccessToTeacher',
            'onConfirmedParams'  => ['teacherId' => $teacherId],
        ]);
    }

    #[On('ConfirmToRemoveAccessToTeacher')]
    public function OnConfirmToRemoveAccessToTeacher(int $teacherId): void
    {
        $teacher = Teacher::whereId($teacherId)->first();

        if (!$teacher) {
            $this->notification()->error(title: 'Enseignant introuvable');
            return;
        }

        //Assert if teacher don't have classes before

        if(!$teacher->ensureThatTeacherDoesntHaveClasse()){

            $this->notification()->send([
                'icon'        => 'warning',
                'timeout' => 0,
                'title'       => "Vous ne pouvez pas supprimer l'accès de cet enseignant!",
                'description' => $teacher->getFullName() . " enseigne dans au moins une classe. Pour supprimer l'accès de cet enseigant, vous devez d'abord lui retirer toutes ses classes !",
            ]);


            return;

        }

        $teacher->removeTeacherAccessForThisSchoolYear(tenant('id'), null, request()->getSchemeAndHttpHost());
        $this->notification()->success(
            title: 'Accès révoqué',
            description: "Le processus de suppression d'accès pour l'enseignant {$teacher->getFullName()} a été lancé.",
        );

        broadcast(new DataUpdatedEvent(tenant('id')));
    }

    public function deleteTeacher(int $teacherId): void
    {
        $this->dispatch('swal', [
            'title'              => 'Envoyer à la corbeille ?',
            'text'               => 'L\'enseignant n\'aura plus accès à son espace.',
            'icon'               => 'warning',
            'showCancelButton'   => true,
            'confirmButtonText'  => 'Oui, corbeille',
            'cancelButtonText'   => 'Annuler',
            'confirmButtonColor' => '#ef4444',
            'cancelButtonColor'  => '#475569',
            'onConfirmed'        => 'ConfirmTeacherDeletion',
            'onConfirmedParams'  => ['teacherId' => $teacherId],
        ]);
    }

    #[On('ConfirmTeacherDeletion')]
    public function OnConfirmTeacherDeletion(int $teacherId): void
    {
        $teacher = Teacher::find($teacherId);
        
        if (!$teacher) {

            $this->notification()->error(title: 'Enseignant introuvable');
            return;
        }

        //Assert if teacher don't have classes before

        if(!$teacher->ensureThatTeacherDoesntHaveClasse()){

            $this->notification()->send([
                'icon'        => 'warning',
                'timeout' => 0,
                'title'       => "Vous ne pouvez pas supprimer cet enseignant!",
                'description' => $teacher->getFullName() . " enseigne dans au moins une classe. Pour supprimer cet enseigant, vous devez d'abord lui retirer toutes ses classes !",
            ]);


            return;

        }


        $teacher->delete();

        $this->notification()->success(
            title: 'Enseignant mis en corbeille',
            description: "L'enseignant {$teacher->getFullName()} a été envoyé à la corbeille.",
        );

        broadcast(new DataUpdatedEvent(tenant('id')));
    }

    public function restoreTeacher(int $teacherId): void
    {
        $this->dispatch('swal', [
            'title'              => 'Restorer cet enseignant ?',
            'text'               => 'L\'enseignant retrouvera accès à son espace.',
            'icon'               => 'question',
            'showCancelButton'   => true,
            'confirmButtonText'  => 'Oui, restorer',
            'cancelButtonText'   => 'Annuler',
            'confirmButtonColor' => '#a855f7',
            'cancelButtonColor'  => '#475569',
            'onConfirmed'        => 'ConfirmTeacherRestoration',
            'onConfirmedParams'  => ['teacherId' => $teacherId],
        ]);
    }

    #[On('ConfirmTeacherRestoration')]
    public function OnConfirmTeacherRestoration(int $teacherId): void
    {
        $teacher = Teacher::withTrashed()->whereId($teacherId)->first();

        if (!$teacher) {
            $this->notification()->error(title: 'Enseignant introuvable');
            return;
        }
        $teacher->restore();
        $this->notification()->success(
            title: 'Enseignant restauré',
            description: "L'enseignant {$teacher->getFullName()} a été restauré.",
        );

        broadcast(new DataUpdatedEvent(tenant('id')));
    }

    public function forceDeleteTeacher(int $teacherId): void
    {
        $this->dispatch('swal', [
            'title'              => 'Suppression définitive ?',
            'text'               => 'Cette action est irréversible. Elle sera effective dans 30 jours.',
            'icon'               => 'error',
            'showCancelButton'   => true,
            'confirmButtonText'  => 'Oui, supprimer déf.',
            'cancelButtonText'   => 'Annuler',
            'confirmButtonColor' => '#ef4444',
            'cancelButtonColor'  => '#475569',
            'onConfirmed'        => 'ConfirmTeacherForceDelete',
            'onConfirmedParams'  => ['teacherId' => $teacherId],
        ]);
    }

    #[On('ConfirmTeacherForceDelete')]
    public function OnConfirmTeacherForceDelete(int $teacherId): void
    {
        $teacher = Teacher::withTrashed()->whereId($teacherId)->first();

        $teacherName = $teacher->getFullName() . ' (' . $teacher->user?->email .')';

        if (!$teacher) {
            $this->notification()->error(title: 'Enseignant introuvable');
            return;
        }

        if(!$teacher->ensureThatTeacherDoesntHaveClasse()){

            $this->notification()->send([
                'icon'        => 'warning',
                'timeout' => 0,
                'title'       => "Vous ne pouvez pas supprimer cet enseignant!",
                'description' => $teacher->getFullName() . " enseigne dans au moins une classe. Pour supprimer cet enseigant, vous devez d'abord lui retirer toutes ses classes !",
            ]);


            return;

        }

        if($teacher->created_at->gt(now()->subMonths(3))){

            $this->notification()->success(
                title: 'Suppression planifiée',
                description: "Effective dans 30 jours.",
            );
        }
        else{
            $teacher->forceDelete();

            $this->notification()->success(
            title: "Enseignant supprimé définitivement",
                description: "L'enseignant " . $teacherName . " a été supprimé définitivement de la plateforme!",
            );

        }
        broadcast(new DataUpdatedEvent(tenant('id')));
    }

    // ─── Actions groupées ──────────────────────────────────────────────

    public function lockTeachers(): void
    {
        $this->dispatch('swal', [
            'title'              => "Bloquer l'accès aux notes (édition et insertion) à tous les enseignants ?",
            'text'               => 'Tous les enseignants actifs n\'auront plus accès pour éditer ou insérer des notes dans leurs classes.',
            'icon'               => 'warning',
            'showCancelButton'   => true,
            'confirmButtonText'  => "Oui, empêcher l'accès aux notes",
            'cancelButtonText'   => 'Annuler',
            'confirmButtonColor' => '#f97316',
            'cancelButtonColor'  => '#475569',
            'onConfirmed'        => 'ConfirmTeachersLocking',
        ]);
    }

    #[On('ConfirmTeachersLocking')]
    public function OnConfirmTeachersLocking(): void
    {
        $ids = Teacher::where('blocked', false)->pluck('id')->toArray();

        JobBulkerActionsOnModels::dispatch(
            tenantId: tenant('id'),
            model: Teacher::class,
            ids: $ids,
            method: 'update',
            options: ['blocked' => true],
            withTrashedDeleted: true,
            taskTitle: "BLOCAGE EN MASSE DE L'ACCES DES ENSEIGNANTS AUX NOTES"
        );
        
        
        $this->notification()->success(
            title: "Accès aux notes vérrouillé!",
            description: "Tous les enseignants n'auront plus accès aux notes pour les éditer ou pour en insérer!",
        );


        broadcast(new DataUpdatedEvent(tenant('id')));
    }

    public function unlockTeachers(): void
    {
        $this->dispatch('swal', [
            'title'              => "Accorder à tous les enseignants l'accès aux notes ?",
            'icon'               => 'question',
            'showCancelButton'   => true,
            'confirmButtonText'  => 'Oui, accorder accès à tous',
            'cancelButtonText'   => 'Annuler',
            'confirmButtonColor' => '#84cc16',
            'cancelButtonColor'  => '#475569',
            'onConfirmed'        => 'ConfirmTeachersUnLocking',
        ]);
    }

    #[On('ConfirmTeachersUnLocking')]
    public function OnConfirmTeachersUnLocking(): void
    {
        $ids = Teacher::where('blocked', true)->pluck('id')->toArray();

        JobBulkerActionsOnModels::dispatch(
            tenantId: tenant('id'),
            model: Teacher::class,
            ids: $ids,
            method: 'update',
            options: ['blocked' => false],
            withTrashedDeleted: false,
            taskTitle: "DEVERROUILLAGE EN MASSE DES ENSEIGNANTS "
        );

        $this->notification()->success(
            title: "Accès aux notes accordé aux nnseignants",
            description: 'Tous les enseignants ont à présent accès aux notes.',
        );

        broadcast(new DataUpdatedEvent(tenant('id')));
    }

    public function restoreTeachers(): void
    {
        $this->dispatch('swal', [
            'title'              => 'Restorer tous les enseignants ?',
            'icon'               => 'question',
            'showCancelButton'   => true,
            'confirmButtonText'  => 'Oui, restorer tous',
            'cancelButtonText'   => 'Annuler',
            'confirmButtonColor' => '#a855f7',
            'cancelButtonColor'  => '#475569',
            'onConfirmed'        => 'ConfirmTeacherRestoration',
        ]);
    }

    #[On('ConfirmTeachersRestoration')]
    public function OnConfirmTeachersRestoration(): void
    {
        $ids = Teacher::onlyTrashed()->pluck('id')->toArray();

        JobBulkerActionsOnModels::dispatch(
            tenantId: tenant('id'),
            model: Teacher::class,
            ids: $ids,
            method: 'restore',
            options: [],
            withTrashedDeleted: true,
            taskTitle: "RESTORATION EN MASSE DES ENSEIGNANTS EN CORBEILLE"
        );

        $this->notification()->success(
            title: 'Enseignants restorés',
            description: 'Tous les enseignants ont été restorés.',
        );

        broadcast(new DataUpdatedEvent(tenant('id')));
    }

    public function forceDeleteTeachers(): void
    {
        $this->dispatch('swal', [
            'title'              => 'Suppression définitive de tous ?',
            'text'               => 'Irréversible. Effective dans 30 jours.',
            'icon'               => 'error',
            'showCancelButton'   => true,
            'confirmButtonText'  => 'Oui, supprimer déf. tous',
            'cancelButtonText'   => 'Annuler',
            'confirmButtonColor' => '#ef4444',
            'cancelButtonColor'  => '#475569',
            'onConfirmed'        => 'ConfirmTeachersForceDelete',
        ]);
    }

    #[On('ConfirmTeachersForceDelete')]
    public function OnConfirmTeachersForceDelete()
    {
        $school_year = SchoolYear::current()->first();

        if(!$school_year){

            $this->notification()->send([
                'icon'        => 'error',
                'title'       => 'Erreur processus',
                'description' => "La reqûete ne peut aboutir car aucune année scolaire n'est active",
            ]);
            
            return;

        } 

        $ids = Teacher::onlyTrashed()
                        ->whereDoesntHave('classeSubjects', fn($q) => 
                            $q->where('school_year_id', $school_year->id)
                              ->where('is_active', true)
                              ->whereNull('ended_at')
                        ) 
                        ->pluck('id')
                        ->toArray();

        JobBulkerActionsOnModels::dispatch(tenantId: tenant('id'),
            model: Teacher::class,
            ids: $ids,
            method: 'forceDelete',
            options: [],
            withTrashedDeleted: true,
            taskTitle: "SUPPRESSION DEFINITIVE EN MASSE DES ENSEIGNANTS"
        );

        $this->notification()->success(
            title: 'Suppression planifiée',
            description: 'Effective dans 30 jours.',
        );

        broadcast(new DataUpdatedEvent(tenant('id')));
    }

    public function sendCredentialsToTeacher(string $userUuid)
	{
		$user = User::firstWhere('uuid', $userUuid);

        if($user){

			$domain = request()->getSchemeAndHttpHost();

            $space_url = get_tenant_url($domain, 'login');

            JobToSendCredentialsToUser::dispatch(tenant('id'), $user->email, null, $space_url, 'Enseignant');

            $this->notification()->send([
                'icon'        => 'success',
                'title'       => "Envoi des données espace enseignant ",
                'description' => "Processus lancé ...",
            ]);
        }
        else{

            $this->notification()->send([
                'icon'        => 'error',
                'title'       => 'Erreur processus',
                'description' => "La reqûete n'existe pas ou n'a pas encore été validée!",
            ]);
        }
	}


    public function giveAccessesToTeachersForThisSchoolYear(): void
    {
        $this->dispatch('swal', [
            'title'              => "Accorder l'accès aux enseignants ?",
            'text'               => "Les enseignants indexés auront accès à leurs classes respectives pour l'année scolaire ". ($this->activeYear?->slug ?? ''),
            'icon'               => 'info',
            'showCancelButton'   => true,
            'confirmButtonText'  => 'Oui, enrôler',
            'cancelButtonText'   => 'Annuler',
            'confirmButtonColor' => '#84cc16',
            'cancelButtonColor'  => '#475569',
            'onConfirmed'        => 'ConfirmGivingAccessesToTeachers',
        ]);
    }

    #[On('ConfirmGivingAccessesToTeachers')]
    public function OnConfirmGivingAccessesToTeachers(): void
    {
        $domain = request()->getSchemeAndHttpHost();

        InitProcessToGrantYearlyAccessToTeachersEvent::dispatch(
            tenantId: tenant('id'),
            onlyForSubjects: null,
            excepts: null,
            school_year_id: null,
            domain: $domain
        );
       
        $this->notification()->success(
            title: "Création d'accès lancée",
            description: "Le processus de création d'accès lancé.",
        );

        broadcast(new DataUpdatedEvent(tenant('id')));
    }


    public function giveAccessesToNextSchoolYearTeachers(): void
    {
        $this->dispatch('swal', [
            'title'              => "Reconduire les enseignants de l'an dernier ?",
            'text'               => "Les enseignants ayant eu un accès valide l'année précédente seront enrôlés pour " . ($this->activeYear?->slug ?? 'l\'année active') . " et leurs matières de l'an dernier seront recopiées.",
            'icon'               => 'info',
            'showCancelButton'   => true,
            'confirmButtonText'  => 'Oui, reconduire',
            'cancelButtonText'   => 'Annuler',
            'confirmButtonColor' => '#84cc16',
            'cancelButtonColor'  => '#475569',
            'onConfirmed'        => 'ConfirmGivingAccessesToNextSchoolYearTeachers',
        ]);
    }

    #[On('ConfirmGivingAccessesToNextSchoolYearTeachers')]
    public function OnConfirmGivingAccessesToNextSchoolYearTeachers(): void
    {
        $domain = request()->getSchemeAndHttpHost();

        // Job dédié : crée les accès + recopie les matières de l'année précédente
        JobToReconductTeachersFromPreviousYear::dispatch(
            tenantId: tenant('id'),
            domain:   $domain,
            taskTitle: "RECONDUCTION DES ENSEIGNANTS DE L'ANNEE PRECEDENTE",
        );

        $this->notification()->success(
            title: "Reconduction lancée",
            description: "Le processus de reconduction des enseignants de l'an dernier (accès + matières) a été lancé en arrière-plan.",
        );

        broadcast(new DataUpdatedEvent(tenant('id')));
    }


    public function retrieveSubject(int $teacherId, int $subjectId): void
    {
        $this->dispatch('swal', [
            'title'              => 'Retirer la matière au prof ?',
            'text'               => 'Cette action est irréversible.',
            'icon'               => 'error',
            'showCancelButton'   => true,
            'confirmButtonText'  => 'Oui, retirer.',
            'cancelButtonText'   => 'Annuler',
            'onConfirmed'        => 'ConfirmToRetrieveTeacherSubject',
            'onConfirmedParams'  => ['teacherId' => $teacherId, 'subjectId' => $subjectId],
        ]);
    }


    #[On("ConfirmToRetrieveTeacherSubject")]
    public function onConfirmToRetrieveTeacherSubject(int $teacherId, int $subjectId)
    {
        $school_year = SchoolYear::current()->first();

        if(!$school_year){

            $this->notification()->send([
                'icon'        => 'error',
                'title'       => 'Erreur processus',
                'description' => "La reqûete ne peut aboutir car aucune année scolaire n'est active",
            ]);
             return;

        } 


        $subject = Subject::find($subjectId);

        $teacher = Teacher::find($teacherId);

        if(!$subject || !$teacher){

            $this->notification()->send([
                'icon'        => 'error',
                'title'       => 'Erreur processus',
                'description' => "La reqûete ne peut aboutir car la matière ou l'enseignant est introuvable",
            ]);
             return;
        }

        if(!$teacher->ensureThatTeacherDoesntHaveClasseWithThisSubject($subjectId)){

            $this->notification()->send([
                'icon'        => 'warning',
                'timeout' => 0,
                'title'       => "Vous ne pouvez pas retirer cette matière!",
                'description' => $teacher->getFullName() . " enseigne cette matière « {$subject->name} » dans au moins une classe. Pour lui retirer cette matière, vous devez d'abord lui retirer cette ou ces classe(s) concernée(s)!",
            ]);


            return;

        }

        TeacherYearlySubject::where('teacher_id', $teacherId)
            ->where('subject_id', $subjectId)
            ->where('school_year_id', $school_year->id)
            ->delete();

        broadcast(new DataUpdatedEvent(tenant('id')));

        $this->notification()->warning(
            title: 'Matière retirée',
            description: "« {$subject->name} » a été retirée du prof.",
        );



    }


    public function createTeachersFromExcelFile()
    {
        session()->put('showImportMode', true);
    }


    public function exportToExcelFile()
    {

    }
    
    
}
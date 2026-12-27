<?php

namespace App\Livewire\Tenants\Users\Teacher;

use App\Livewire\Tenants\ActionsTraits\MarksManagerActions;
use App\Models\Teacher;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use WireUi\Traits\WireUiActions;

#[Title('Gestion - Edition des notes de classes')]
class TeacherClasseMarksManagerComponent extends Component
{
    use WireUiActions, WithFileUploads, MarksManagerActions;

    #[Locked]
    public string $subject_slug;

    public function mount(string $classe_slug, string $subject_slug): void
    {
        $this->classe_slug = $classe_slug;
        $this->subject_slug = $subject_slug;

        // L'affectation est recherchée pour l'enseignant connecté : 404 si la matière n'est pas la sienne.
        abort_unless($this->classe_subject, 404);
        $this->classe_subject_id = $this->classe_subject->id;

        abort_if($this->classe->is_locked || ! $this->classe->is_active, 403);

        $this->initializeMarksEntry();
    }

    #[Computed]
    public function teacher(): Teacher
    {
        return auth('tenant')->user()?->teacher ?? abort(403);
    }

    // ─── Points d'extension du trait ──────────────────────────────────

    protected function restrictClasseSubjectQuery(Builder $query): Builder
    {
        return $query->whereHas('teacher', fn ($q) => $q->whereKey($this->teacher->id));
    }

    protected function marksAuthorId(): ?int
    {
        return $this->teacher->id;
    }

    protected function isDirectorContext(): bool
    {
        return false;
    }

    // ─── Événements ───────────────────────────────────────────────────

    #[On('TeacherWasBlockedLiveEvent')]
    public function teacherBlocked()
    {
        $this->notification()->send([
            'icon'    => 'warning',
            'title'   => 'Votre compte enseignant a été bloqué',
            'timeout' => 0,
        ]);

        $this->counter++;

        return $this->redirect(route('tenant.my.profil'));
    }

    public function render()
    {
        /** @var \App\Models\User $user */
        $user = auth('tenant')->user();

        $view = view('livewire.tenants.users.teacher.teacher-classe-marks-manager-component');

        /** @disregard P1013 `layout()` est ajoutée à View par Livewire (macro) */
        return $view->layout($user->getDashboardLayout());
    }
}
<?php

namespace App\Livewire\Tenants\Classes;

use App\Livewire\Tenants\ActionsTraits\MarksManagerActions;
use App\Models\Subject;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use WireUi\Traits\WireUiActions;

#[Title('Gestion - Edition des notes de classes')]
#[Layout('livewire.layouts.tenant-auth-layout')]
class InsertStudentsMarksIntoDBComponent extends Component
{
    // ⚠ Garde ici ton trait qui fournit lockClasse() / unlockClasse() (ajoute-le à cette liste).
    use WireUiActions, WithFileUploads, MarksManagerActions;

    /** Modifiable depuis le select de matières (wire:model.live). */
    public ?string $subject_slug = null;

    public function mount(string $classe_slug, ?string $subject_slug = null): void
    {
        $this->classe_slug = $classe_slug;
        $this->subject_slug = $subject_slug;

        // Une matière passée dans l'URL doit être enseignée dans cette classe cette année.
        abort_if($subject_slug && ! $this->classe_subject, 404);
        $this->classe_subject_id = $this->classe_subject?->id;

        $this->initializeMarksEntry();
    }

    /** Changer de matière recharge la page : l'état de saisie repart proprement. */
    public function updatedSubjectSlug(?string $slug)
    {
        return $this->redirectRoute(
            name: 'tenant.classe.students.marks.insertion',
            parameters: array_filter(['classe_slug' => $this->classe_slug, 'subject_slug' => $slug]),
            navigate: true
        );
    }

    /** Matières enseignées dans la classe pour l'année active. */
    #[Computed]
    public function availableSubjects()
    {
        return Subject::query()
            ->whereHas('classeSubjects', fn ($q) => $q
                ->where('classe_id', $this->classe->id)
                ->where('school_year_id', $this->activeYearId())
                ->where('is_active', true)
                ->when($this->period, function($q){
                    $q->where(function($qq){
                        $qq->where('period', $this->period)->orWhereNull('period');
                    });
                  })
                ->whereNull('ended_at'))
            ->orderBy('name')
            ->get();
    }

    // ─── Points d'extension du trait ──────────────────────────────────

    /** Le directeur peut saisir dans n'importe quelle période de l'année active. */
    protected function allowedPeriods(): array
    {
        if (! $this->activeYear?->is_active) {
            return [];
        }

        return collect($this->periods_types)
            ->pluck('index')
            ->map(fn ($index) => (int) $index)
            ->all();
    }

    /** Pas d'enseignant auteur : le directeur saisit pour le compte de la classe. */
    protected function marksAuthorId(): ?int
    {
        return null;
    }

    protected function isDirectorContext(): bool
    {
        return true;
    }

    public function render()
    {
        return view('livewire.tenants.classes.insert-students-marks-into-d-b-component');
    }
}
<?php

namespace App\Livewire\Tenants\Schoolyears;

use App\Events\NewSchoolYearCreated;
use App\Livewire\Traits\ManagesSchoolYearPeriods;
use App\Livewire\Traits\ValidatorTrait;
use App\Models\SchoolYear;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;
use WireUi\Traits\WireUiActions;

#[Title('Ajout de nouvelle année scolaire')]
#[Layout('livewire.layouts.tenant-auth-layout')]
class CreateSchoolYear extends Component
{
    use WireUiActions, ValidatorTrait, ManagesSchoolYearPeriods;

    public ?string $schoolYear = null;
    public ?string $year_min = null;
    public ?string $year_max = null;

    #[Validate('required|in:devoir1-devoir2,devoir-compo')]
    public string $devoirs_type = 'devoir1-devoir2';

    public string $periode_type = 'Semestre';
    public array $periods = [];

    // Section nouveaux métiers
    public ?float $module_interro_percentage_for_moy = null;
    public ?float $module_dev_percentage_for_moy = null;
    public ?float $percentage_to_be_declared_successed = null;
    public ?float $default_module_limit_to_be_validated = null;
    public ?float $rattrap_exam_limit_value = null;

    private const DRAFT_TTL_MINUTES = 120;

    public function mount(): void
    {
        if (! $this->restoreDraft()) {
            $this->initPeriods();
        }
    }

    /*
    |--------------------------------------------------------------------
    | Brouillon de session
    |--------------------------------------------------------------------
    */

    private function draftSessionKey(): string
    {
        return 'school_year_draft:' . tenant('id') . ':' . auth('tenant')->id();
    }

    private function restoreDraft(): bool
    {
        $draft = session()->get($this->draftSessionKey());

        if (! $draft) {
            return false;
        }

        if (now()->diffInMinutes($draft['saved_at'] ?? now()->subDay()) > self::DRAFT_TTL_MINUTES) {
            $this->clearDraft();
            return false;
        }

        $this->schoolYear   = $draft['schoolYear']   ?? null;
        $this->periode_type = $draft['periode_type'] ?? $this->periode_type;
        $this->periods       = $draft['periods']      ?? [];
        $this->year_min      = $draft['year_min']     ?? null;
        $this->year_max      = $draft['year_max']     ?? null;
        $this->devoirs_type  = $draft['devoirs_type']     ?? 'devoir1-devoir2';

        // Nouveaux métiers
        $this->module_interro_percentage_for_moy   = $draft['module_interro_percentage_for_moy']   ?? null;
        $this->module_dev_percentage_for_moy       = $draft['module_dev_percentage_for_moy']       ?? null;
        $this->percentage_to_be_declared_successed = $draft['percentage_to_be_declared_successed'] ?? null;
        $this->default_module_limit_to_be_validated = $draft['default_module_limit_to_be_validated'] ?? null;
        $this->rattrap_exam_limit_value            = $draft['rattrap_exam_limit_value']            ?? null;

        if (empty($this->periods)) {
            $this->initPeriods();
        }

        $this->notification()->info(
            title: 'Brouillon restauré',
            description: 'Vos saisies précédentes ont été récupérées.',
        );

        return true;
    }

    private function saveDraft(): void
    {
        session()->put($this->draftSessionKey(), [
            'schoolYear'   => $this->schoolYear,
            'periode_type' => $this->periode_type,
            'periods'      => $this->periods,
            'year_min'     => $this->year_min,
            'year_max'     => $this->year_max,
            'devoirs_type' => $this->devoirs_type,

            // Nouveaux métiers
            'module_interro_percentage_for_moy'   => $this->module_interro_percentage_for_moy,
            'module_dev_percentage_for_moy'       => $this->module_dev_percentage_for_moy,
            'percentage_to_be_declared_successed' => $this->percentage_to_be_declared_successed,
            'default_module_limit_to_be_validated' => $this->default_module_limit_to_be_validated,
            'rattrap_exam_limit_value'            => $this->rattrap_exam_limit_value,

            'saved_at'     => now(),
        ]);
    }

    private function clearDraft(): void
    {
        session()->forget($this->draftSessionKey());
    }

    public function dehydrate(): void
    {
        $this->saveDraft();
    }

    public function discardDraft(): void
    {
        $this->clearDraft();
        $this->reset([
            'schoolYear',
            'year_min',
            'year_max',
            'module_interro_percentage_for_moy',
            'module_dev_percentage_for_moy',
            'percentage_to_be_declared_successed',
            'default_module_limit_to_be_validated',
            'rattrap_exam_limit_value',
        ]);
        $this->periode_type = 'Semestre';
        $this->initPeriods();

        $this->notification()->success(title: 'Formulaire réinitialisé');
    }

    /*
    |--------------------------------------------------------------------
    | Validation
    |--------------------------------------------------------------------
    | Logique des dates (cascade, bornes, periodsRules()) héritée du trait
    | ManagesSchoolYearPeriods — ne pas dupliquer ici.
    */

    protected function rules(): array
    {
        return array_merge([
            'schoolYear' => [
                'required', 'string', 'regex:/^\d{4}-\d{4}$/',
                Rule::in(__defaultSchoolYears()),
                'unique:school_years,slug',
            ],
            'periode_type' => ['required', 'string', Rule::in(config('app.periode_types'))],

            // Nouveaux métiers — pourcentages / seuils (interro + devoir = 1)
            'module_interro_percentage_for_moy'   => ['nullable', 'numeric', 'min:0', 'max:1'],
            'module_dev_percentage_for_moy'       => ['nullable', 'numeric', 'min:0', 'max:1'],
            'percentage_to_be_declared_successed' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'default_module_limit_to_be_validated' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'rattrap_exam_limit_value'            => ['nullable', 'numeric', 'min:0', 'max:20'],
        ], $this->periodsRules());
    }

    /**
     * Complète automatiquement l'autre part pour que interro + devoir = 1.
     */
    public function updatedModuleInterroPercentageForMoy(mixed $value): void
    {
        if ($value === null || $value === '') {
            return;
        }

        $interro = (float) $value;
        $this->module_dev_percentage_for_moy = round(max(0, min(1, 1 - $interro)));
    }

    public function updatedModuleDevPercentageForMoy(mixed $value): void
    {
        if ($value === null || $value === '') {
            return;
        }

        $devoir = (float) $value;
        $this->module_interro_percentage_for_moy = round(max(0, min(1, 1 - $devoir)));
    }

    /**
     * Vérifie que interro + devoir = 1 (ou les deux vides).
     * @return bool true si valide
     */
    protected function validateModulePercentagesSum(): bool
    {
        $interro = $this->module_interro_percentage_for_moy;
        $devoir  = $this->module_dev_percentage_for_moy;

        // Normalise les chaînes vides en null
        if ($interro === '' || $interro === null) {
            $interro = null;
        }
        if ($devoir === '' || $devoir === null) {
            $devoir = null;
        }

        if ($interro === null && $devoir === null) {
            return true;
        }

        if ($interro === null || $devoir === null) {
            $this->addError(
                'module_interro_percentage_for_moy',
                'Les deux pourcentages (interro et devoir) doivent être renseignés ensemble.'
            );
            return false;
        }

        if (abs(((float) $interro + (float) $devoir)) != 1) {
            $this->addError(
                'module_interro_percentage_for_moy',
                'La somme du % interro et du % devoir doit être égale à 1.'
            );
            $this->addError(
                'module_dev_percentage_for_moy',
                'La somme du % interro et du % devoir doit être égale à 1.'
            );
            return false;
        }

        return true;
    }

    /*
    |--------------------------------------------------------------------
    | Création
    |--------------------------------------------------------------------
    */

    public function create(): void
    {
        $this->validate();

        if (! $this->validateModulePercentagesSum()) {
            return;
        }

        try {
            [$startYear, $endYear] = explode('-', $this->schoolYear);

            $done = SchoolYear::create([
                'slug' => trim($this->schoolYear),
                'min_year' => trim($startYear),
                'max_year' => trim($endYear),
                'periode_type' => trim($this->periode_type),
                'periods' => $this->buildPeriodsData(), // cast 'array' requis sur le modèle
                'devoirs_type' => $this->devoirs_type,
                'locked_for_period' => null,
                'marks_locked_for_periods' => null,

                // Nouveaux métiers
                'module_interro_percentage_for_moy'   => $this->module_interro_percentage_for_moy,
                'module_dev_percentage_for_moy'       => $this->module_dev_percentage_for_moy,
                'percentage_to_be_declared_successed' => $this->percentage_to_be_declared_successed,
                'default_module_limit_to_be_validated' => $this->default_module_limit_to_be_validated,
                'rattrap_exam_limit_value'            => $this->rattrap_exam_limit_value,
            ]);

            if ($done) {
                $this->clearDraft();

                $this->reset();

                broadcast(new NewSchoolYearCreated(tenant('id'), $done->slug));

            }

        } catch (\Throwable $th) {
            $this->notification()->error(
                title: 'Une erreur s\'est produite',
                description: 'Erreur : ' . cutter($th->getMessage(), 150),
            );
        }
    }

    public function render()
    {
        return view('livewire.tenants.schoolyears.create-school-year');
    }
}

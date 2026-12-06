<?php

namespace App\Livewire\Tenants\Schoolyears;


use App\Livewire\Traits\ManagesSchoolYearPeriods;
use App\Livewire\Traits\ValidatorTrait;
use App\Models\SchoolYear;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;
use WireUi\Traits\WireUiActions;

#[Title('Modifier une année scolaire')]
#[Layout('livewire.layouts.tenant-auth-layout')]
class ManageSchoolYearComponent extends Component
{
    use WireUiActions, ValidatorTrait, ManagesSchoolYearPeriods;

    public SchoolYear $school_year_model;

    public ?string $schoolYear = null;
    public ?string $year_min = null;
    public ?string $year_max = null;

    // Section nouveaux métiers
    public ?float $module_interro_percentage_for_moy = null;
    public ?float $module_dev_percentage_for_moy = null;
    public ?float $percentage_to_be_declared_successed = null;
    public ?float $default_module_limit_to_be_validated = null;
    public ?float $rattrap_exam_limit_value = null;

    #[Validate('required|in:devoir1-devoir2,devoir-compo')]
    public string $devoirs_type = 'devoir1-devoir2';

    public string $periode_type = 'Semestre';
    public array $periods = [];

    public function mount(string $school_year)
    {
        if(!$school_year) return abort(404);

        $school_year_model = SchoolYear::whereSlug($school_year)->first();

        if(!$school_year_model) return abort(404);

        $this->school_year_model = $school_year_model;

        if ($this->school_year_model->is_closed) {
            $this->notification()->error(
                title: 'Modification impossible',
                description: 'Cette année scolaire est clôturée et ne peut plus être modifiée.',
            );
            $this->redirect(route('tenant.schoolyear.profil', ['school_year' => $school_year]), navigate: true);
            return;
        }

        $this->schoolYear   = $school_year_model->slug;
        $this->devoirs_type = $school_year_model->devoirs_type;
        $this->year_min     = "{$school_year_model->min_year}-09-01";
        $this->year_max     = "{$school_year_model->max_year}-08-31";
        $this->periode_type = Str::ucfirst($school_year_model->periode_type);

        // Chargement des champs nouveaux métiers
        $this->module_interro_percentage_for_moy   = $school_year_model->module_interro_percentage_for_moy;
        $this->module_dev_percentage_for_moy       = $school_year_model->module_dev_percentage_for_moy;
        $this->percentage_to_be_declared_successed = $school_year_model->percentage_to_be_declared_successed;
        $this->default_module_limit_to_be_validated = $school_year_model->default_module_limit_to_be_validated;
        $this->rattrap_exam_limit_value            = $school_year_model->rattrap_exam_limit_value;

        $this->periods = collect($school_year_model->periods ?? [])
            ->values()
            ->map(fn ($p) => ['start' => $p['start'] ?? null, 'end' => $p['end'] ?? null])
            ->toArray();

        if (empty($this->periods)) {
            $this->initPeriods();
        }
    }

    /**
     * Liste déroulante des années — on garde la valeur actuelle même si elle
     * sort de la fenêtre glissante de __defaultSchoolYears(), sinon une
     * vieille année scolaire ne s'afficherait plus correctement dans le select.
     */
    public function getYearOptionsProperty(): array
    {
        $defaults = __defaultSchoolYears();

        if ($this->schoolYear && ! in_array($this->schoolYear, $defaults, true)) {
            array_unshift($defaults, $this->schoolYear);
        }

        return $defaults;
    }

    protected function rules(): array
    {
        return array_merge([
            'schoolYear' => [
                'required', 'string', 'regex:/^\d{4}-\d{4}$/',
                Rule::unique('school_years', 'slug')->ignore($this->school_year_model->id),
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

    public function update(): void
    {
        $this->validate();

        if (! $this->validateModulePercentagesSum()) {
            return;
        }

        try {
            [$startYear, $endYear] = explode('-', $this->schoolYear);

            $this->school_year_model->update([
                'slug' => trim($this->schoolYear),
                'min_year' => trim($startYear),
                'max_year' => trim($endYear),
                'periode_type' => trim($this->periode_type),
                'devoirs_type' => trim($this->devoirs_type),
                'periods' => $this->buildPeriodsData(),

                // Nouveaux métiers
                'module_interro_percentage_for_moy'   => $this->module_interro_percentage_for_moy,
                'module_dev_percentage_for_moy'       => $this->module_dev_percentage_for_moy,
                'percentage_to_be_declared_successed' => $this->percentage_to_be_declared_successed,
                'default_module_limit_to_be_validated' => $this->default_module_limit_to_be_validated,
                'rattrap_exam_limit_value'            => $this->rattrap_exam_limit_value,
            ]);

            $this->notification()->success(
                title: 'Année scolaire mise à jour',
                description: "L'année scolaire {$this->schoolYear} a été modifiée avec succès.",
            );

            $this->redirect(route('tenant.schoolyear.profil', ['school_year' => $this->school_year_model->slug]), navigate: true);

        } catch (\Throwable $th) {
            $this->notification()->error(
                title: 'Une erreur s\'est produite',
                description: 'Erreur : ' . cutter($th->getMessage(), 150),
            );
        }
    }

    public function render()
    {
        return view('livewire.tenants.schoolyears.manage-school-year-component');
    }
}

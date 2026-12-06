<?php

namespace App\Livewire\Tenants;

use App\Events\DataUpdatedEvent;
use App\Helpers\Support\TenantStorage;
use App\Livewire\Tenants\ActionsTraits\SchoolYearsActions;
use App\Models\SchoolYear;
use App\Tools\BeninData;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Laravel\Facades\Image;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\WithFileUploads;
use WireUi\Traits\WireUiActions;

#[Layout('livewire.layouts.tenant-auth-layout')]
#[Title('PAGE DES PARAMETRES')]
class SettingsComponent extends Component
{
    use WireUiActions, SchoolYearsActions, WithFileUploads;

    public $cities = [];

    public string $activeTab = 'general';

    // ── Général ──
    #[Validate('required|string|max:255')]
    public string $school_name = '';

    #[Validate('nullable|string|max:255')]
    public string $school_devise = '';

    public string $school_vision = '';

    #[Validate('nullable|string|max:50')]
    public string $contacts = '';

    #[Validate('nullable|string|max:255')]
    public string $adresse = '';

    public ?string $city = null;

    public ?string $email = null;

    public ?string $department = null;
    
    
    // ── Notifications ──
    public bool $notify_parents_marks = true;
    public bool $notify_teachers_absences = true;
    public bool $notify_director_payments = true;
    public bool $email_digest = false;

    

    public function mount(): void
    {
        if(session()->has('settings_tab')){

            $this->activeTab = session('settings_tab');

        }

        session()->put('settings_tab', $this->activeTab);

        $this->initAcademic();

        $this->initGeneral();

        $this->initSecurity();

        $this->initHomePage();
    }

    #[Computed]
    public function activeYear(): ?SchoolYear { return SchoolYear::current()->first(); }


    // ── Académique ──
    #[Validate('nullable|numeric|min:10|max:20')]
    public ?float $min_average_to_pass = 10.0;

    #[Validate('required|in:semestre,trimestre')]
    public ?string $periode_type = 'semestre';

    #[Validate('required|in:devoir1-devoir2,devoir-compo')]
    public ?string $devoirs_type = 'devoir1-devoir2';

    public ?string $activeSchoolYearSlug = null;

    #[Validate('nullable|integer|min:1')]
    public ?int $active_period = null;

    public bool $is_active = false;

    public bool $is_closed = false;

    #[Validate('nullable|array')]
    public ?array $marks_locked_for_periods = [];

    #[Validate('nullable|integer|min:1')]
    public ?string $locked_for_period = null;

    public bool $yearly_average_is_visible = true;

    public bool $is_current_school_year = true;

    public bool $teachers_can_see_students_average = false;

    public bool $tutors_can_see_students_average = false;

    public ?int $mark_updatable_time_delay = 72;

    // ── Nouveaux métiers ──
    public ?float $module_interro_percentage_for_moy = null;
    public ?float $module_dev_percentage_for_moy = null;
    public ?float $percentage_to_be_declared_successed = null;
    public ?float $default_module_limit_to_be_validated = null;
    public ?float $rattrap_exam_limit_value = null;

    /**
     * Liste des périodes disponibles selon periode_type.
     * semestre => [1 => 'Semestre 1', 2 => 'Semestre 2']
     * trimestre => [1 => 'Trimestre 1', 2 => 'Trimestre 2', 3 => 'Trimestre 3']
     */
    #[Computed]
    public function periodOptions(): array
    {
        if ($this->periode_type === 'trimestre') {
            return [
                1 => 'Trimestre 1',
                2 => 'Trimestre 2',
                3 => 'Trimestre 3',
            ];
        }

        return [
            1 => 'Semestre 1',
            2 => 'Semestre 2',
        ];
    }

    public function initAcademic()
    {
        $school_year = $this->activeYear;

        $tenant = tenancy()->tenant;

        if ($school_year) {
            $this->min_average_to_pass = $school_year->min_average_to_pass;
            $this->periode_type = $school_year->periode_type;
            $this->devoirs_type = $school_year->devoirs_type;
            $this->activeSchoolYearSlug = $school_year->slug;
            $this->active_period = $school_year->active_period;
            $this->is_active = $school_year->is_active;
            $this->is_closed = $school_year->is_closed;
            $this->marks_locked_for_periods = $school_year->marks_locked_for_periods ?? [];
            $this->yearly_average_is_visible = $school_year->yearly_average_is_visible;
            $this->is_current_school_year = $school_year->is_current_school_year;
            $this->locked_for_period = $school_year->locked_for_period;

            // Nouveaux métiers
            $this->module_interro_percentage_for_moy   = $school_year->module_interro_percentage_for_moy;
            $this->module_dev_percentage_for_moy       = $school_year->module_dev_percentage_for_moy;
            $this->percentage_to_be_declared_successed = $school_year->percentage_to_be_declared_successed;
            $this->default_module_limit_to_be_validated = $school_year->default_module_limit_to_be_validated;
            $this->rattrap_exam_limit_value            = $school_year->rattrap_exam_limit_value;

            $this->mark_updatable_time_delay = $tenant->mark_updatable_time_delay;
            $this->tutors_can_see_students_average = $tenant->tutors_can_see_students_average;
            $this->teachers_can_see_students_average = $tenant->teachers_can_see_students_average;
        }
    }

    /**
     * Si periode_type change, on reset active_period / locked_for_period /
     * marks_locked_for_periods pour éviter des valeurs incohérentes
     * (ex: period 3 sélectionné alors qu'on repasse en semestre).
     */
    public function updatedPeriodeType(): void
    {
        $validPeriods = array_keys($this->periodOptions);

        if ($this->active_period && ! in_array($this->active_period, $validPeriods)) {
            $this->active_period = null;
        }

        if ($this->locked_for_period && ! in_array((int) $this->locked_for_period, $validPeriods)) {
            $this->locked_for_period = null;
        }

        $this->marks_locked_for_periods = array_values(array_intersect(
            $this->marks_locked_for_periods ?? [],
            $validPeriods
        ));
    }

    public function saveAcademic(): void
    {
        $validated = $this->validate([
            'min_average_to_pass'         => 'nullable|numeric|min:10|max:20',
            'mark_updatable_time_delay'   => 'integer',
            'periode_type'                => 'required|in:semestre,trimestre',
            'devoirs_type'                => 'required|in:devoir1-devoir2,devoir-compo',
            'active_period'               => 'nullable|integer|min:1|max:' . count($this->periodOptions),
            'locked_for_period'           => 'nullable|integer|min:1|max:' . count($this->periodOptions),
            'marks_locked_for_periods'    => 'nullable|array',
            'marks_locked_for_periods.*'  => 'integer|min:1|max:' . count($this->periodOptions),
            'yearly_average_is_visible'   => 'boolean',
            'teachers_can_see_students_average'   => 'boolean',
            'tutors_can_see_students_average'   => 'boolean',
        ]);

        $schoolYear = $this->activeYear;

        $tenant = tenancy()->tenant;

        if (! $schoolYear) {
            $this->addError('periode_type', "Aucune année scolaire active n'a été trouvée.");
            return;
        }

        $schoolYear->update($validated);

        $tenant->update(
            [
                'teachers_can_see_students_average' => $this->teachers_can_see_students_average,
                'tutors_can_see_students_average' => $this->tutors_can_see_students_average,
                'mark_updatable_time_delay' => $this->mark_updatable_time_delay,
            ]
        );

        unset($this->activeYear, $this->periodOptions);

        broadcast(new DataUpdatedEvent(tenant('id')));

        $this->notification()->success(
            title: 'Paramètres académiques mis à jour',
            description: 'Les modifications ont été enregistrées avec succès.',
        );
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

    public function saveNewTrades(): void
    {
        $validated = $this->validate([
            'module_interro_percentage_for_moy'   => 'nullable|numeric|min:0|max:1',
            'module_dev_percentage_for_moy'       => 'nullable|numeric|min:0|max:1',
            'percentage_to_be_declared_successed' => 'nullable|numeric|min:0|max:100',
            'default_module_limit_to_be_validated' => 'nullable|numeric|min:0|max:100',
            'rattrap_exam_limit_value'            => 'nullable|numeric|min:0|max:20',
        ]);

        $interro = $this->module_interro_percentage_for_moy;
        $devoir  = $this->module_dev_percentage_for_moy;

        if (($interro !== null || $devoir !== null) && ($interro === null || $devoir === null)) {
            $this->addError('module_interro_percentage_for_moy', 'Les deux pourcentages (interro et devoir) doivent être renseignés ensemble.');
            return;
        }

        if ($interro !== null && $devoir !== null && abs(((float) $interro + (float) $devoir)) != 1) {
            $this->addError('module_interro_percentage_for_moy', 'La somme du % interro et du % devoir doit être égale à 1.');
            $this->addError('module_dev_percentage_for_moy', 'La somme du % interro et du % devoir doit être égale à 1.');
            return;
        }

        $schoolYear = $this->activeYear;

        if (! $schoolYear) {
            $this->addError('module_interro_percentage_for_moy', "Aucune année scolaire active n'a été trouvée.");
            return;
        }

        $schoolYear->update($validated);

        unset($this->activeYear);

        broadcast(new DataUpdatedEvent(tenant('id')));

        $this->notification()->success(
            title: 'Paramètres nouveaux métiers mis à jour',
            description: 'Les seuils et pourcentages ont été enregistrés avec succès.',
        );
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = $tab;

        session()->put('settings_tab', $tab);
    }

    public function saveNotifications(): void
    {
    }



    // ── Sécurité ──
    public bool $force_2fa = false;
    public int  $session_lifetime = 120;
    public bool $tutors_can_see_bulletin = false;
    public bool $tutors_can_download_bulletin = false;
    public bool $pp_can_edit_coef = false;
    public bool $ae_can_edit_coef = false;
    public bool $ca_can_edit_coef = false;
    public bool $open_only_for_tenant = false;

    public function initSecurity()
    {
        $tenant = tenancy()->tenant;

        if ($tenant) {
            $this->force_2fa = (bool) $tenant->force_2fa;
            // $this->session_lifetime = $tenant->session_lifetime ?? 120;
            $this->tutors_can_see_bulletin = (bool) $tenant->tutors_can_see_bulletin;
            $this->tutors_can_download_bulletin = (bool) $tenant->tutors_can_download_bulletin;
            $this->pp_can_edit_coef = (bool) $tenant->pp_can_edit_coef;
            $this->ae_can_edit_coef = (bool) $tenant->ae_can_edit_coef;
            $this->ca_can_edit_coef = (bool) $tenant->ca_can_edit_coef;
            $this->open_only_for_tenant = (bool) $tenant->open_only_for_tenant;
            
        }
    }

    public function saveSecurity(): void
    {
        $validated = $this->validate([
            'force_2fa'                     => 'boolean',
            // Laravel gère nativement le lifetime en minutes ; on borne à 24h max
            // pour éviter des sessions ouvertes indéfiniment sur un système scolaire multi-rôles.
            // 'session_lifetime'               => 'required|integer|min:15|max:1440',
            'tutors_can_see_bulletin'        => 'boolean',
            'tutors_can_download_bulletin'   => 'boolean',
            'pp_can_edit_coef'                => 'boolean',
            'ae_can_edit_coef'                => 'boolean',
            'ca_can_edit_coef'                => 'boolean',
            'open_only_for_tenant'            => 'boolean',
        ]);

        $tenant = tenancy()->tenant;

        if (! $tenant) {
            $this->addError('force_2fa', "Le tenant courant est introuvable.");
            return;
        }

        $tenant->update($validated);

        // Le lifetime doit être appliqué immédiatement à la session en cours,
        // sinon l'utilisateur connecté verrait sa session expirer selon l'ancienne valeur
        // jusqu'à son prochain login.
        
        
        // config(['session.lifetime' => $validated['session_lifetime']]);

        broadcast(new DataUpdatedEvent(tenant('id')));

        $this->notification()->success(
            title: 'Paramètres de sécurité mis à jour',
            description: 'Les modifications ont été enregistrées avec succès.',
        );
    }


    public bool $hide_personnels_on_home_page = false;
    public bool $hide_testimonials_on_home_page = false;
    public bool $hide_galleries_on_home_page = false;
    public bool $hide_serials_on_home_page = false;
    public bool $hide_filiars_on_home_page = false;
    public $background_image;
    public $logo;
    public $header_image;
    public ?string $current_background_image = null;
    public ?string $current_logo = null;
    public ?string $current_header_image = null;

    /**
     * Largeur max du bandeau PDF (A4 paysage ≈ 277 mm utiles ≈ 2000 px @ ~180 dpi).
     * On ne borne plus en hauteur au resize : une contrainte hauteur trop basse
     * (ex. 220 px) réduisait aussi la largeur et produisait une image minuscule.
     * La hauteur d’affichage est gérée en CSS (object-fit: cover).
     */
    protected int $headerMaxWidth = 2000;

    public function initHomePage()
    {
        $tenant = tenancy()->tenant;

        if ($tenant) {
            $this->hide_personnels_on_home_page = $tenant->hide_personnels_on_home_page;
            $this->hide_testimonials_on_home_page = $tenant->hide_testimonials_on_home_page;
            $this->hide_galleries_on_home_page = $tenant->hide_galleries_on_home_page;
            $this->hide_serials_on_home_page = $tenant->hide_serials_on_home_page;
            $this->hide_filiars_on_home_page = $tenant->hide_filiars_on_home_page;
            $this->current_background_image = $tenant->background_image;
            $this->current_logo = $tenant->logo;
            $this->current_header_image = $tenant->header_image_path;
        }
    }

    public function removeBackgroundImage(): void
    {
        $tenant = tenancy()->tenant;

        if (! $tenant) {
            return;
        }

        try {
            if ($tenant->background_image) {
                TenantStorage::delete($tenant->background_image);
            }

            $tenant->update(['background_image' => null]);

            $this->current_background_image = null;

            broadcast(new DataUpdatedEvent(tenant('id')));

            $this->notification()->success(
                title: 'Photo de couverture supprimée',
                description: "La photo de couverture a été retirée.",
            );
        } catch (\Throwable $th) {
            $this->notification()->error(
                title: 'ECHEC DE LA SUPPRESSION DE LA PHOTO DE COUVERTURE',
                description: "Une erreur est survenue : " . cutter($th->getMessage(), 2000),
            );
        }
    }


    public function removeLogo(): void
    {
        $tenant = tenancy()->tenant;

        if (! $tenant) {
            return;
        }

        try {
            if ($tenant->logo) {
                TenantStorage::delete($tenant->logo);
            }

            $tenant->update(['logo' => null]);

            $this->current_logo = null;

            broadcast(new DataUpdatedEvent(tenant('id')));

            $this->notification()->success(
                title: 'Logo supprimé',
                description: "Le logo de l'école a été retiré.",
            );
        } catch (\Throwable $th) {
            $this->notification()->error(
                title: 'ECHEC DE LA SUPPRESSION DU LOGO',
                description: "Une erreur est survenue : " . cutter($th->getMessage(), 2000),
            );
        }
    }

    public function removeHeaderImage(): void
    {
        $tenant = tenancy()->tenant;

        if (! $tenant) {
            return;
        }

        try {
            $oldPath = $tenant->header_image_path;

            if ($oldPath) {
                TenantStorage::delete($oldPath);
                $this->forgetHeaderImageCache($tenant->id, $oldPath);
            }

            $tenant->update(['header_image_path' => null]);

            $this->current_header_image = null;

            broadcast(new DataUpdatedEvent(tenant('id')));

            $this->notification()->success(
                title: 'En-tête PDF supprimée',
                description: "L'image d'en-tête des documents a été retirée.",
            );
        } catch (\Throwable $th) {
            $this->notification()->error(
                title: "ECHEC DE LA SUPPRESSION DE L'EN-TÊTE PDF",
                description: 'Une erreur est survenue : ' . cutter($th->getMessage(), 2000),
            );
        }
    }

    public function saveHomePage(): void
    {
        $validated = $this->validate([
            'hide_personnels_on_home_page'   => 'boolean',
            'hide_testimonials_on_home_page' => 'boolean',
            'hide_galleries_on_home_page'    => 'boolean',
            'hide_serials_on_home_page'      => 'boolean',
            'hide_filiars_on_home_page'      => 'boolean',
            'background_image'               => 'nullable|image|max:4678',
            'logo'                           => 'nullable|image|max:1024',
            'header_image'                   => 'nullable|image|max:5120',
        ]);

        unset($validated['background_image'], $validated['logo'], $validated['header_image']);

        $tenant = tenancy()->tenant;

        if (! $tenant) {
            $this->addError('hide_personnels_on_home_page', 'Le tenant courant est introuvable.');
            return;
        }

        if ($this->background_image) {
            try {
                if ($tenant->background_image) {
                    TenantStorage::delete($tenant->background_image);
                }

                $path = TenantStorage::store($this->background_image, 'profiles');

                $tenant->update(['background_image' => $path]);

                $this->current_background_image = $path;
                $this->background_image = null;
            } catch (\Throwable $th) {
                $this->notification()->error(
                    title: 'Photo de couverture non mise à jour',
                    description: 'Une erreur est survenue : ' . cutter($th->getMessage(), 2000),
                );
                return;
            }
        }

        if ($this->logo) {
            try {
                if ($tenant->logo) {
                    TenantStorage::delete($tenant->logo);
                }

                $path = TenantStorage::store($this->logo, 'profiles');

                $tenant->update(['logo' => $path]);

                $this->current_logo = $path;
                $this->logo = null;
            } catch (\Throwable $th) {
                $this->notification()->error(
                    title: 'Logo non mise à jour',
                    description: 'Une erreur est survenue : ' . cutter($th->getMessage(), 2000),
                );
                return;
            }
        }

        if ($this->header_image) {
            try {
                $oldPath = $tenant->header_image_path;

                if ($oldPath) {
                    TenantStorage::delete($oldPath);
                    $this->forgetHeaderImageCache($tenant->id, $oldPath);
                }

                $path = TenantStorage::store($this->header_image, 'headers');

                // Redimensionne uniquement si trop large (garde le ratio, largeur prioritaire)
                $this->resizeStoredImageIfNeeded($path, $this->headerMaxWidth);

                $tenant->update(['header_image_path' => $path]);

                $this->current_header_image = $path;
                $this->header_image = null;
            } catch (\Throwable $th) {
                $this->notification()->error(
                    title: 'En-tête PDF non mise à jour',
                    description: 'Une erreur est survenue : ' . cutter($th->getMessage(), 2000),
                );
                return;
            }
        }

        $tenant->update([
            'hide_personnels_on_home_page'   => $this->hide_personnels_on_home_page,
            'hide_testimonials_on_home_page' => $this->hide_testimonials_on_home_page,
            'hide_galleries_on_home_page'    => $this->hide_galleries_on_home_page,
            'hide_serials_on_home_page'      => $this->hide_serials_on_home_page,
            'hide_filiars_on_home_page'      => $this->hide_filiars_on_home_page,
        ]);

        broadcast(new DataUpdatedEvent(tenant('id')));

        $this->notification()->success(
            title: "Paramètres de la page d'accueil mis à jour",
            description: 'Les modifications ont été enregistrées avec succès.',
        );
    }



    /**
     * Réduit l’image si elle dépasse maxWidth (largeur prioritaire pour un bandeau pleine page).
     */
    protected function resizeStoredImageIfNeeded(string $relativePath, int $maxWidth): void
    {
        $absolute = Storage::disk('public')->path($relativePath);

        if (! is_file($absolute)) {
            return;
        }

        try {
            // scaleDown(width only) : ne touche pas aux images déjà plus étroites
            Image::read($absolute)
                ->scaleDown(width: $maxWidth)
                ->save($absolute);

            return;
        } catch (\Throwable) {
            // fallback GD
        }

        $this->resizeWithGd($absolute, $maxWidth);
    }

    protected function resizeWithGd(string $absolute, int $maxWidth): void
    {
        if (! function_exists('imagecreatefromstring')) {
            return;
        }

        $binary = @file_get_contents($absolute);
        if ($binary === false) {
            return;
        }

        $src = @imagecreatefromstring($binary);
        if ($src === false) {
            return;
        }

        $width = imagesx($src);
        $height = imagesy($src);

        if ($width <= $maxWidth) {
            return;
        }

        $ratio = $maxWidth / max(1, $width);
        $newW = max(1, (int) round($width * $ratio));
        $newH = max(1, (int) round($height * $ratio));

        $dst = imagecreatetruecolor($newW, $newH);
        if ($dst === false) {
            return;
        }

        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagefilledrectangle($dst, 0, 0, $newW, $newH, imagecolorallocatealpha($dst, 0, 0, 0, 127));
        imagealphablending($dst, true);

        imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $width, $height);

        $ext = strtolower(pathinfo($absolute, PATHINFO_EXTENSION) ?: '');

        match (true) {
            in_array($ext, ['jpg', 'jpeg'], true) => imagejpeg($dst, $absolute, 85),
            $ext === 'webp' && function_exists('imagewebp') => imagewebp($dst, $absolute, 85),
            default => imagepng($dst, $absolute, 6),
        };
    }

    protected function forgetHeaderImageCache(string|int $tenantId, ?string $path): void
    {
        if ($path === null || $path === '') {
            return;
        }

        cache()->forget('tenant.' . $tenantId . '.header_data_uri.' . md5($path));
    }


    #[Computed]
    public function enseignement_types() { return BeninData::getSytems();}

    #[Computed]
    public function school_types() { return config('app.school_types');}

    #[Computed]
    public function periode_types() { return config('app.periode_types');}
  
  
    #[Computed]
    public function devoirs_types() { return config('app.devoirs_types');}


    #[Computed]
    public function departments() { return BeninData::getDepartments();}
 
    #[Computed]
    public function countries() { return ['BENIN' => 'BENIN'];}

    public function updatedDepartment(?string $department)
    {

        if($department){

            $this->cities = [];

            $this->city = null;

            $departments = BeninData::getDepartments();

            $department_key = array_keys($departments, $department)[0];

            $this->cities = BeninData::getCities($department_key);

        }

    }


    public function initGeneral()
    {
        $tenant = tenancy()->tenant;

        if ($tenant) {

            $this->school_name = $tenant?->school_name ?? '';

            $this->school_devise = $tenant?->school_devise ?? '';

            $this->school_vision = $tenant?->school_vision ?? '';

            $this->contacts = $tenant?->contacts ?? '';

            $this->email = $tenant?->email ?? '';

            $this->city = $tenant?->city ?? '';

            $this->department = $tenant?->department ?? '';

            $this->adresse = $tenant?->adresse ?? '';

            if($this->department){

                $departments = BeninData::getDepartments();

                $department_key = array_keys($departments, $this->department)[0];

                $this->cities = BeninData::getCities($department_key);


            }
        }
    }


    public function saveGeneral(): void
    {
        $this->validate(
            [
                'school_devise' => 'nullable|string|max:255',
                'adresse' => 'nullable|string|max:255',
                'school_vision' => 'nullable|string',
            ]
        );

        $tenant = tenancy()->tenant;

        if (! $tenant) {
            $this->addError('hide_personnels_on_home_page', "Le tenant courant est introuvable.");
            return;
        }


        try {


            $tenant->update([
                'school_devise' => $this->school_devise,
                'school_vision' => $this->school_vision,
                'city' => $this->city,
                'department' => $this->department,
                'adresse' => $this->city . ' (' . $this->department .  ')',
                
            ]);

            broadcast(new DataUpdatedEvent(tenant('id')));

            $this->notification()->success(
                title: "Données mises à jour",
                description: 'Les modifications ont été enregistrées avec succès.',
            );



        } catch (\Throwable $th) {
            $this->notification()->error(
                title: 'ECHEC DE LA MISE A JOUR',
                description: "Une erreur est survenue : " . cutter($th->getMessage(), 2000),
            );
            return;
        }

    }



    

    public function render()
    {
        return view('livewire.tenants.settings-component');
    }
}

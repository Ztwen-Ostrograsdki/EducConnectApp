<?php

namespace App\Livewire\Tenants\Teachers;

use App\Events\InitProcessToCreateTeachersEvent;
use App\Livewire\Traits\ExcelHeaderTrait;
use App\Livewire\Traits\ValidatorTrait;
use App\Models\Teacher;
use App\Models\Tenant;
use App\Models\User;
use App\Tools\BeninData;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Session;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use PhpOffice\PhpSpreadsheet\IOFactory;
use WireUi\Traits\WireUiActions;

#[Layout('livewire.layouts.tenant-auth-layout')]
#[Title("Créations | ajout des enseignants")]
class CreateTeachers extends Component
{
    use WireUiActions, WithFileUploads, ValidatorTrait, ExcelHeaderTrait;

    public $adresse;

    public ?string $birth_date;

    public $department_key;

    public $department_name, $department;

    public $done = false;

    public $error_message = '';

    public $cities = [];

    public $showTeacherRemoveModal = false;

    public ?string $deletingUuid = null;

    public string $name = '';
    public string $prenames = '';
    public string $job_name = '';

    #[Session]
    public string $country = '';

    public ?string $city = '';

    public string $email = '';
    public string $contacts = '';

    public string $gender = '';

    public ?string $editingUuid = null;

    public $excelFile = null;

    #[Session]
    public bool $showImportMode = false;

    public array $importErrors = [];


    public int $step = 1;


    private const TEACHER_HEADERS = [
        'name'       => ['nom'],
        'prenames'   => ['prénom'],
        'email'      => ['email', 'e-mail', 'mail', 'adresse email', 'adresse mail', 'courriel'],
        'contacts'   => ['contact', 'téléphone', 'tel', 'numéro'],
        'gender'     => ['genre', 'sexe'],
        'country'    => ['pays', 'nationalité'],
        'department' => ['département'],
        'city'       => ['ville', 'commune'],
        'job_name'   => ['fonction', 'poste', 'profession', 'matière'],
        'birth_date' => ['date de naissance', 'date naissance', 'naissance', 'né le', 'anniversaire'],
    ];


    public function mount(): void
    {
        // session()->forget('pending_teachers');
        session()->put(
            'pending_teachers',
            session('pending_teachers', [])
        );
    }

    protected function rules(): array
    {
        return [

            'name' => 'required|string|max:255',
            'prenames' => 'required|string|max:255',
            'job_name' => 'nullable|string|max:255',

            'country' => 'nullable|string|max:100',
            'city' => 'nullable|string|max:100',
            'gender' => 'nullable|string|max:10',

            'email' => [
                'required',
                app()->isProduction() ? 'email:rfc,dns' :'email',
                'max:255',
                function ($attribute, $value, $fail) {
                    $existsUser = User::where('email', $value)->exists();
                    $existsInTenants = Tenant::where('email', $value)->exists();

                    if ($existsUser || $existsInTenants) {
                        $fail("Vous ne pouvez pas utiliser cet email.");
                    }
                }
            ],

            'contacts' => [
                'nullable',
                'string',
                'between:4,50',
                function ($attribute, $value, $fail) {
                    $existsUser = User::where('contacts', $value)->exists();
                    $existsInTenants = Tenant::where('contacts', $value)->exists();

                    if ($existsUser || $existsInTenants) {
                        $fail("Vous ne pouvez pas utiliser cet contact.");
                    }
                }
            ],

            'department' => 'nullable|string',
        ];
    }

    #[Computed]
    public function genders()
    {
        return config('app.genders');
    }


    #[Computed]
    public function departments()
    {
        return BeninData::getDepartments();
    }


    #[Computed]
    public function countries()
    {
        return ['BENIN' => 'BENIN'];
    }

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

    public function addTeacher(): void
    {
        $teachers = session(
            'pending_teachers',
            []
        );

        $this->validate();

        $this->validatePhoneNumber();

        // Session

        $emailExists = collect($teachers)

            ->contains(
                fn ($teacher) =>
                    strtolower($teacher['email'])
                    ===
                    strtolower($this->email)
            );

        if ($emailExists) {

            $this->notification()->error(
                title: 'Email déjà utilisé',
                description: 'Cet email existe déjà.'
            );

            return;
        }

        // Base

        if (
            User::query()
                ->where('email', $this->email)
                ->exists()
        ) {

            $this->notification()->error(
                title: 'Email existant',
                description: 'Cet email est déjà enregistré.'
            );

            return;
        }

        $teachers[] = [
            'uuid' => (string) Str::uuid(),
            'name' => Str::upper($this->name),
            'prenames' => ucwords($this->prenames),
            'department' => Str::upper($this->department) ?? null,
            'gender' => $this->gender ?? null,
            'job_name' => $this->job_name ?? null,
            'contacts' => $this->contacts ?? null,
            'country' => Str::upper($this->country) ?? null,
            'city' => Str::upper($this->city) ?? null,
            'birth_date' => $this->birth_date ?? null,
            'email' => $this->email,
        ];

        session([
            'pending_teachers' => $teachers
        ]);

        $this->resetForm();

        $this->notification()->success(
            title: 'Succès',
            description: 'Enseignant ajouté.'
        );
    }

    public function getTeachersProperty(): array
    {
        return session('pending_teachers', []);
    }

    public function deleteTeacher(string $uuid): void
    {
        $this->deletingUuid = $uuid;

        $uuid = $this->deletingUuid;

        $teachers = session('pending_teachers', []);

        $teachers = collect($teachers)
            ->reject(fn ($t) => $t['uuid'] === $uuid)
            ->values()
            ->toArray();

        session([
            'pending_teachers' => $teachers
        ]);

        $this->notification()->success(
            title: 'RETRAIT ENSEIGNANT',
            description: 'Enseignant retiré de la liste.'
        );

    }


    public function resetModal()
    {
        $this->reset('deletingUuid', 'showTeacherRemoveModal');
    }

    public function editTeacher(string $uuid): void
    {
        $teacher = collect(session('pending_teachers', []))
            ->firstWhere('uuid', $uuid);

        if (! $teacher) {
            $this->notification()->error(
                title: 'Erreur',
                description: 'Enseignant introuvable.'
            );

            return;
        }

        $this->editingUuid = $uuid;

        $this->name = $teacher['name'];
        $this->prenames = $teacher['prenames'];
        $this->email = $teacher['email'];
        $this->department = $teacher['department'] ?? '';
        $this->gender = $teacher['gender'] ?? '';
        $this->contacts = $teacher['contacts'] ?? '';
        $this->job_name = $teacher['job_name'] ?? '';
        $this->country = $teacher['country'] ?? '';
        $this->birth_date = $teacher['birth_date'] ?? '';
        $this->city = $teacher['city'] ?? '';

        if($this->department){

            $departments = BeninData::getDepartments();

            $this->cities = [];

            $this->city = null;

            $departments = BeninData::getDepartments();

            $department_key = array_keys($departments, $this->department)[0];

            $this->cities = BeninData::getCities($department_key);

            $this->city = $teacher['city'];

        }

        $this->notification()->info(
            title: 'Mode édition',
            description: 'Vous modifiez cet enseignant.'
        );
    }

    public function updateTeacher(): void
    {
        $this->validate();

        $teachers = session('pending_teachers', []);

        // Vérifier doublon email (hors lui-même)
        $emailExists = collect($teachers)
            ->where('uuid', '!=', $this->editingUuid)
            ->contains(fn ($t) => strtolower($t['email']) === strtolower($this->email));

        $nameExists = collect($teachers)
            ->where('uuid', '!=', $this->editingUuid)
            ->contains(fn ($t) => strtolower($t['name']) === $this->name && strtolower($t['prenames']) === $this->prenames);

        if ($emailExists) {
            $this->notification()->error(
                title: 'Erreur',
                description: 'Email déjà utilisé dans la liste.'
            );

            return;
        }
        
        if ($nameExists) {
            $this->notification()->error(
                title: 'Erreur',
                description: 'Nom et Prénoms déjà utilisés dans la liste.'
            );

            return;
        }
        

        $teachers = collect($teachers)
            ->map(function ($teacher) {

                if ($teacher['uuid'] !== $this->editingUuid) {
                    return $teacher;
                }

                return [
                    ...$teacher,
                    'name' => $this->name,
                    'prenames' => $this->prenames,
                    'email' => $this->email,
                    'department' => $this->department,
                    'city' => $this->city,
                    'country' => $this->country,
                    'gender' => $this->gender,
                    'job_name' => $this->job_name,
                    'birth_date' => $this->birth_date,
                    'contacts' => $this->contacts,
                ];
            })
            ->values()
            ->toArray();

        session([
            'pending_teachers' => $teachers
        ]);

        $this->resetForm();

        $this->notification()->success(
            title: 'Mis à jour',
            description: 'Données enseignant modifiées avec succès.'
        );
    }



    public function resetForm(): void
    {
        $this->reset([
            'name',
            'prenames',
            'email',
            'contacts',
            'birth_date',
            'city',
            'department',
            'job_name',
            'gender',
            'editingUuid',
        ]);
    }

    public function finish(): void
    {
        $teachers = session('pending_teachers', []);

        if (empty($teachers)) {
            $this->notification()->error(
                title: 'Erreur',
                description: 'Aucun enseignant à traiter.'
            );

            return;
        }

        $domain = request()->getSchemeAndHttpHost();

        InitProcessToCreateTeachersEvent::dispatch(tenant('id'), $teachers, $domain);

        $this->resetExcept('showImportMode');

        $this->resetErrorBag();

        session()->forget('pending_teachers');
    }
    
    public function clearAddedData()
    {
        
        $this->resetExcept('showImportMode');

        $this->resetErrorBag();

        session()->forget('pending_teachers');

        $this->notification()->success(
            title: 'Nettoyage effectué!',
            description: 'Les données ajoutées ont été nettoyées'
        );
        
    }

    public function updatedExcelFile(): void
    {
        $this->importErrors = [];

        $this->validate([
            'excelFile' => 'required|file|mimes:xlsx,xls|max:2048',
        ]);

        try {
            $spreadsheet = IOFactory::load($this->excelFile->getRealPath());
            $sheet       = $spreadsheet->getActiveSheet();
            $rows        = $sheet->toArray(null, true, true, true);

            [$headerLine, $columns] = $this->locateExcelHeader(
                $rows,
                self::TEACHER_HEADERS,
                ['name', 'prenames', 'email'],
            );

            if ($headerLine === null) {
                $this->excelFile = null;
                $this->notification()->error(
                    title: 'Colonnes manquantes',
                    description: 'Le fichier doit contenir les colonnes « Nom », « Prénoms » et « Email » dans ses 10 premières lignes.',
                );

                return;
            }

            $teachers = session('pending_teachers', []);
            $errors   = [];
            $loaded   = 0;

            foreach ($rows as $line => $row) {
                if ($line <= $headerLine || trim(implode('', array_map('strval', $row))) === '') {
                    continue;
                }

                // Valeur d'un champ, ou null si la colonne est absente ou la cellule vide
                $get = function (string $field) use ($row, $columns): ?string {
                    $value = trim((string) ($row[$columns[$field] ?? ''] ?? ''));

                    return $value === '' ? null : $value;
                };

                $name     = $get('name');
                $prenames = $get('prenames');
                $email    = $get('email');

                if ($name === null || $prenames === null || $email === null) {
                    $errors[] = "Ligne {$line} : nom, prénoms ou email manquant.";
                    continue;
                }

                $name     = Str::upper($name);
                $prenames = mb_convert_case($prenames, MB_CASE_TITLE, 'UTF-8');
                $email    = Str::lower($email);
                $contacts = $get('contacts');

                if (($error = $this->validateEmailSilently($email, true)) !== null) {
                    $errors[] = "Ligne {$line} : {$error}";
                    continue;
                }

                if ($contacts !== null && ($error = $this->validatePhoneNumberSilently($contacts)) !== null) {
                    $errors[] = "Ligne {$line} : {$error}";
                    continue;
                }

                // Doublons dans la liste en attente
                $pending = collect($teachers);

                if ($pending->contains(fn ($t) => Str::lower($t['email']) === $email)) {
                    $errors[] = "Ligne {$line} : email {$email} déjà dans la liste.";
                    continue;
                }

                if ($contacts !== null && $pending->contains(fn ($t) => (string) $t['contacts'] === $contacts)) {
                    $errors[] = "Ligne {$line} : contact {$contacts} déjà dans la liste.";
                    continue;
                }

                if ($pending->contains(fn ($t) => Str::lower($t['name'] . '|' . $t['prenames']) === Str::lower("{$name}|{$prenames}"))) {
                    $errors[] = "Ligne {$line} : {$name} {$prenames} déjà dans la liste.";
                    continue;
                }

                // Doublons en base (le contact n'est comparé que s'il est renseigné)
                $sameAccess = fn ($q) => $q->where('email', $email)
                    ->when($contacts, fn ($q) => $q->orWhere('contacts', $contacts));

                if (User::where($sameAccess)->exists()
                    || Tenant::where($sameAccess)->exists()
                    || Teacher::where('email', $email)->exists()) {
                    $errors[] = "Ligne {$line} : l'email ou le contact existe déjà dans la base de données.";
                    continue;
                }

                if (User::where('name', $name)->where('prenames', $prenames)->exists()) {
                    $errors[] = "Ligne {$line} : l'enseignant {$name} {$prenames} existe déjà dans la base de données.";
                    continue;
                }

                $rawDate = isset($columns['birth_date'])
                    ? $sheet->getCell($columns['birth_date'] . $line)->getCalculatedValue()
                    : null;
                $birthDate = $this->readExcelDate($rawDate);

                if ($birthDate === null && trim((string) $rawDate) !== '') {
                    $errors[] = "Ligne {$line} : date de naissance invalide (format attendu JJ/MM/AAAA).";
                    continue;
                }

                $gender     = $get('gender');
                $country    = $get('country');
                $department = $get('department');
                $city       = $get('city');

                $teachers[] = [
                    'uuid'       => (string) Str::uuid(),
                    'name'       => $name,
                    'prenames'   => $prenames,
                    'email'      => $email,
                    'contacts'   => $contacts,
                    'gender'     => $gender !== null ? genderFormatter($gender) : null,
                    'country'    => $country !== null ? Str::upper($country) : null,
                    'department' => $department !== null ? Str::upper($department) : null,
                    'city'       => $city !== null ? Str::upper($city) : null,
                    'job_name'   => $get('job_name'),
                    'birth_date' => $birthDate,
                ];

                $loaded++;
            }

            session(['pending_teachers' => $teachers]);

            $this->importErrors   = $errors;
            $this->excelFile      = null;
            // Les erreurs ne s'affichent qu'en mode import : on y reste s'il y en a

            if ($loaded && $errors) {
                $this->notification()->warning(
                    title: 'Importation partiellement réussie',
                    description: $loaded . ' enseignant(s) chargé(s), ' . count($errors) . ' ligne(s) ignorée(s). Voir les détails.',
                );
            } elseif ($loaded) {
                $this->notification()->success(
                    title: 'Importation des données réussie',
                    description: $loaded . ' enseignant(s) chargé(s) depuis le fichier.',
                );
            } else {
                $this->notification()->error(
                    title: 'Échec du chargement des données depuis le fichier',
                    description: $errors
                        ? count($errors) . ' ligne(s) ignorée(s). Voir les détails.'
                        : 'Le fichier ne contient aucune ligne de données.',
                );
            }
        } catch (\Throwable $e) {
            $this->notification()->error(
                title: 'Erreur de lecture',
                description: 'Impossible de lire le fichier : ' . $e->getMessage(),
            );
        }
    }



    

    public function toggleImportMode(): void
    {
        $this->showImportMode = ! $this->showImportMode;

        $this->importErrors   = [];
        $this->excelFile      = null;
    }


     public function render()
    {

        return view('livewire.tenants.teachers.create-teachers');
    }

}

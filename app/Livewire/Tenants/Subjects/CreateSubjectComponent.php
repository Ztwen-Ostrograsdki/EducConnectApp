<?php

namespace App\Livewire\Tenants\Subjects;

use App\Events\DataUpdatedEvent;
use App\Models\Filiar;
use App\Models\Subject;
use App\Securities\Rules\Subjects\SubjectExists;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Session;
use Livewire\Attributes\Title;
use Livewire\Component;
use WireUi\Traits\WireUiActions;

#[Layout('livewire.layouts.tenant-auth-layout')]
#[Title("Création d'une matière")]
class CreateSubjectComponent extends Component
{
    use WireUiActions;


    #[Session]
    public string $name        = '';

    #[Session]
    public string $code        = '';

    #[Session]
    public string $description = '';

    #[Session]
    public string $type        = 'scientifique';

    #[Session]
    public ?int $filiar_id   = null;

    #[Session]
    public bool   $is_module   = false;
    
    #[Session]
    public string $previewSlug = '';


    #[Computed]
    public function filiars()
    {
        return Filiar::query()
        ->where('is_new_system', $this->is_module)
        ->orderBy('name')
        ->get(['id', 'name', 'code']);
    }


    #[Computed]
    public function filiar()
    {
        if($this->filiar_id) return Filiar::find($this->filiar_id);

        return null;
    }

    public function updatedName(?string $value): void
    {
        $this->name = preg_replace('/\([^)]*\)/', '', $this->name);

        $prefix = trim($this->name);

        if($this->filiar_id && $this->filiar){

            $suffix = $this->filiar->code ? $this->filiar->code : $this->filiar->slug;

            $slug = str()->slug($prefix . ' ' . $suffix);
        }
        else{

            $slug = str()->slug($prefix);
        }

        $this->previewSlug = $slug;
    } 

    public function updatedFiliarId(?int $value): void
    {
        $this->name = preg_replace('/\([^)]*\)/', '', $this->name);

        $prefix = trim($this->name);

        if($this->filiar_id && $this->filiar){

            $suffix = $this->filiar->code ? $this->filiar->code : $this->filiar->slug;

            $slug = str()->slug($prefix . ' ' . $suffix);
        }
        else{

            $slug = str()->slug($prefix);
        }

        $this->previewSlug = $slug;
    } 

    #[Computed]
    public function subjectTypes()
    {
        return config('app.subject_types');
    }

    public function save(): void
    {

        $validTypes = array_keys(config('app.subject_types'));

        try {

            $this->name = $this->getFormattedName();

            if($this->filiar_id && $this->filiar){

                $this->validate([
                    'name' => [
                        'required', 'string', 'max:100',
                        Rule::unique('subjects', 'name')->whereNull('deleted_at'),
                    ],
                    'code'        => 'nullable|string|max:20',
                    'description' => 'nullable|string|max:255',
                    'type'        => ['required', Rule::in($validTypes)],
                    'is_module'   => 'boolean',
                    'filiar_id'   => 'nullable|integer', 
                ]);
            }
            else{

                $this->validate([
                    'name' => [
                        'required', 'string', 'max:100',
                        Rule::unique('subjects', 'name')->whereNull('deleted_at'),
                    ],
                    'code'        => 'nullable|string|max:20',
                    'description' => 'nullable|string|max:255',
                    'type'        => ['required', Rule::in($validTypes)],
                    'is_module'   => 'boolean',
                    'filiar_id'   => 'nullable|integer',
                ]);
            }

            $prefix = $this->name;

            $slug = str()->slug($prefix);


            $Subject = Subject::create([
                'uuid'        => (string) Str::uuid(),
                'slug'        => $slug,
                'name'        => $this->name,
                'code'        => $this->code ?? Str::slug($this->name),
                'description' => $this->description ?: null,
                'type'        => $this->type,
                'level'       => tenant('level'),
                'is_active'   => true,
                'is_module'   => $this->is_module,
                'filiar_id'   => $this->filiar_id,
            ]);

            if($Subject){

                $ttle = $this->is_module ? "Nouveau module créé" : "Nouvelle matière créée";
                $description = $this->is_module ? "Le module {$this->name} a été créé avec succès." : "La matière {$this->name} a été créée avec succès.";

                $this->notification()->success(
                    title: $ttle,
                    description: $description,
                );

                broadcast(new DataUpdatedEvent(tenant('id')));

                $this->reset('description');

            }
        } catch (\Throwable $th) {

            $this->notification()->error(
                title: 'Une erreur s\'est produite lors de la création ' . $this->is_module ? ' du module ' : 'de la matière',
                description: 'Erreur : ' . cutter($th->getMessage(), 1500),
            );
        }

    }


    public function getFormattedName(bool $with_suffix = true)
    {
        $this->name = preg_replace('/\([^)]*\)/', '', $this->name);

        if($this->filiar_id && $this->filiar){

            $compl = ' (' . $this->filiar->code . ')';

            $name = trim(str_replace($compl, '', trim($this->name))) . $compl;

        }
        else{

            $name = trim($this->name);
        }

        return $name;

        
    }

    public function render()
    {
        return view('livewire.tenants.subjects.create-subject-component');
    }
}

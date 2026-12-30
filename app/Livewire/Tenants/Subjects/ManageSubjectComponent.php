<?php

namespace App\Livewire\Tenants\Subjects;

use App\Events\DataUpdatedEvent;
use App\Models\Filiar;
use App\Models\Subject;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use WireUi\Traits\WireUiActions;

#[Layout('livewire.layouts.tenant-auth-layout')]
#[Title("Edition de matière")]
class ManageSubjectComponent extends Component
{
    use WireUiActions;

    public Subject $subject;

    public ?string $name        = '';
    public ?string $code        = '';
    public ?string $description = '';
    public ?string $type        = 'scientifique';
    public bool   $is_active   = true;
    public bool   $is_module   = true;
    public string $previewSlug = '';
    public string $subject_slug = '';

    public ?int $filiar_id   = null;

    public function mount(string $subject_slug)
    {
        if(!$subject_slug) return abort(404);

        $this->subject_slug  = $subject_slug;

        $subject = Subject::whereSlug($subject_slug)?->first();

        if(!$subject) return abort(404);

        $this->subject     = $subject;
        $this->name        = $subject->name;
        $this->code        = $subject->code ?? '';
        $this->description = $subject->description ?? '';
        $this->type        = $subject->type;
        $this->is_active   = $subject->is_active;
        $this->is_module   = $subject->is_module;
        $this->previewSlug = $subject->slug;
        $this->filiar_id   = $subject->filiar_id;
        
    }

    #[Computed]
    public function filiars()
    {
        return Filiar::query()
        ->where('is_new_system', $this->is_module)
        ->orderBy('name')
        ->get(['id', 'name']);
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
        $validTypes = array_keys($this->subjectTypes);

        try {
            
            $this->name = $this->getFormattedName();

            $this->validate([
                'name' => [
                    'required', 'string', 'max:100',
                    Rule::unique('subjects', 'name')
                        ->ignore($this->subject->id)
                        ->whereNull('deleted_at'),
                ],
                'code'        => 'nullable|string|max:20',
                'description' => 'nullable|string|max:255',
                'type'        => ['required', Rule::in($validTypes)],
                'is_active'   => 'boolean',
                'is_module'   => 'boolean',
            ]);

            $prefix = $this->name;

            $slug = str()->slug($prefix);

            $done = $this->subject->update([
                'slug'        => $slug,
                'name'        => $this->name,
                'code'        => $this->code ?? $slug,
                'description' => $this->description ?: null,
                'type'        => $this->type,
                'level'       => tenant('level'),
                'is_active'   => true,
                'is_module'   => $this->is_module,
                'filiar_id'   => $this->filiar_id,
            ]);


            if($done){

                $ttle = $this->is_module ? "Module mis à jour" : "Matière mise à jour";
                $description = $this->is_module ? "Le module {$this->name} a été mis à jour avec succès." : "La matière {$this->name} a été mise à jour avec succès.";

                $this->notification()->success(
                    title: $ttle,
                    description: $description,
                );

                broadcast(new DataUpdatedEvent(tenant('id')));

                $this->redirect(route('tenant.subjects.portal'), navigate: true);
            }


        } catch (\Throwable $th) {
            $this->notification()->error(
                title: 'Une erreur s\'est produite lors de la mise à jour de la matière',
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
        return view('livewire.tenants.subjects.manage-subject-component');
    }
}

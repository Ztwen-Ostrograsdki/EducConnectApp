<div>
    {{-- ========== ACTIONS ========== --}}
    <div class="flex flex-wrap items-center justify-end gap-2 mb-6">

        {{-- Verrouiller / Déverrouiller --}}
        <button
            wire:click="{{ $this->classe->is_locked ? 'unlockClasse(' . $this->classe->id . ')' : 'lockClasse(' . $this->classe->id . ')' }}"
            wire:loading.attr="disabled" wire:target="lockClasse, unlockClasse"
            class="inline-flex items-center gap-2 h-9 px-3.5 rounded-xl text-xs font-medium
                   transition-all duration-200 disabled:opacity-50
                   {{ $this->classe->is_locked
                       ? 'bg-emerald-500/15 text-emerald-400 border border-emerald-500/25 hover:bg-emerald-500 hover:text-white hover:border-emerald-500'
                       : 'bg-rose-500/15 text-rose-400 border border-rose-500/25 hover:bg-rose-500 hover:text-white hover:border-rose-500' }}">
            <span wire:loading.remove wire:target="lockClasse, unlockClasse" class="inline-flex items-center gap-2">
                @if ($this->classe->is_locked)
                    <x-lucide-lock-open class="w-3.5 h-3.5" />
                    Déverrouiller
                @else
                    <x-lucide-lock class="w-3.5 h-3.5" />
                    Verrouiller l’insertion
                @endif
            </span>
            <span wire:loading wire:target="lockClasse, unlockClasse">
                <x-lucide-loader-2 class="w-3.5 h-3.5 animate-spin" />
            </span>
        </button>

        @hasrole('directeur')
            @if ($this->classe)
                <a wire:navigate
                    href="{{ route('tenant.classe.students.marks.insertion', ['classe_slug' => $this->classe->slug]) }}"
                    class="inline-flex items-center gap-2 h-9 px-3.5 rounded-xl text-sm font-medium text-white hover:text-black bg-blue-600/45 hover:bg-blue-600 border border-blue-500/60 shadow-sm shadow-blue-950/50 transition-colors duration-150">
                    <x-lucide-plus class="w-4 h-4 shrink-0" />
                    <span>Insérer des notes de classe</span>
                </a>
                <a wire:navigate
                    href="{{ route('tenant.classe.students.marks.manager', ['classe_slug' => $this->classe->slug]) }}"
                    class="inline-flex items-center gap-2 h-9 px-3.5 rounded-xl text-sm font-medium text-white hover:text-black bg-indigo-600/45 hover:bg-indigo-600 border border-indigo-500/60 shadow-sm shadow-indigo-950/50 transition-colors duration-150">
                    <x-lucide-pen-line class="w-4 h-4 shrink-0" />
                    <span>Editer les notes de cette classe</span>
                </a>
            @endif
        @endhasrole

        {{-- PDF --}}
        <a wire:navigate href="{{ route('tenant.notes.print.configuration') }}"
            class="inline-flex items-center gap-2 h-9 px-3.5 rounded-xl text-xs font-medium
                  bg-violet-500/15 text-violet-400 border border-violet-500/25
                  hover:bg-violet-500 hover:text-white hover:border-violet-500
                  transition-all duration-200">
            <x-lucide-printer class="w-3.5 h-3.5" />
            Générer PDF
        </a>

        {{-- Envoyer aux parents --}}
        <button type="button" wire:click="shareClasseStudentsNotes({{ $this->classe->id }})"
            wire:loading.attr="disabled" wire:target="shareClasseStudentsNotes({{ $this->classe->id }})"
            class="inline-flex items-center gap-2 h-9 px-3.5 rounded-xl text-xs font-medium
                       bg-amber-500/15 text-amber-400 border border-amber-500/25
                       hover:bg-amber-500 hover:text-white hover:border-amber-500
                       transition-all duration-200 disabled:opacity-50 active:scale-[0.97]">
            <span wire:loading.remove wire:target="shareClasseStudentsNotes({{ $this->classe->id }})"
                class="inline-flex items-center gap-2">
                <x-lucide-send class="w-3.5 h-3.5" />
                Envoyer aux parents
            </span>
            <span wire:loading wire:target="shareClasseStudentsNotes({{ $this->classe->id }})"
                class="inline-flex items-center gap-2">
                <x-lucide-loader-2 class="w-3.5 h-3.5 animate-spin" />
                Envoi…
            </span>
        </button>
    </div>

    @livewire('tenants.components.classe-students-marks-lister-component', [
        'classe' => $this->classe,
        'classe_slug' => $this->classe_slug,
    ])
</div>


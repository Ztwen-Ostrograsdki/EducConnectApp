<div class="min-h-screen bg-[#070a12] text-slate-100 shadow-sm shadow-sky-600">

    {{-- Chargement global --}}
    <div wire:loading wire:target="switchMode,resetAllInputs,reloaddata"
        class="fixed inset-0 z-[200] flex items-center justify-center bg-[#0b0f19]/70 backdrop-blur-xs">
        <div class="flex flex-col items-center gap-3 text-slate-400">
            <x-lucide-loader-2 class="w-8 h-8 text-violet-400 animate-spin" />
            <span class="text-sm font-mono">Chargement…</span>
        </div>
    </div>

    <div class="max-w-[1600px] mx-auto px-4 py-6 sm:py-8 space-y-6 mb-24">

        <div class="w-full mx-auto space-y-3">

            <header>
                <div class="flex flex-wrap items-center gap-3 mb-2 trebuchet">
                    <h1
                        class="text-xl sm:text-2xl font-bold text-orange-500 tracking-tight inline-flex items-center gap-x-1 underline-offset-4 underline">
                        <x-lucide-pen-line class="w-5 h-5" />
                        Page d'insertion des notes de
                        <span class="text-sky-400 font-mono uppercase">{{ $this->classe->code }}</span>
                    </h1>
                    <span
                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-medium bg-indigo-500/15 text-indigo-400 border border-indigo-500/25">
                        {{ count($this->students) }} apprenant{{ count($this->students) > 1 ? 's' : '' }}
                    </span>
                </div>
                <p class="text-sm text-slate-500">Gestion administrative des notes de classes</p>
            </header>

            {{-- KPI --}}
            <div class="grid grid-cols-2 xl:grid-cols-4 gap-3 sm:gap-4">
                <div class="rounded-2xl border border-white/[0.06] bg-white/[0.02] p-4 sm:p-5">
                    <p class="text-[11px] uppercase tracking-wider text-slate-500 font-medium">Moyenne générale</p>
                    <p class="mt-2 text-2xl sm:text-3xl font-bold text-slate-600">—</p>
                </div>
                <div class="rounded-2xl border border-white/[0.06] bg-white/[0.02] p-4 sm:p-5">
                    <p class="text-[11px] uppercase tracking-wider text-slate-500 font-medium">Taux de réussite</p>
                    <p class="mt-2 text-2xl sm:text-3xl font-bold text-slate-600">—</p>
                </div>
                <div class="rounded-2xl border border-white/[0.06] bg-white/[0.02] p-4 sm:p-5">
                    <p class="text-[11px] uppercase tracking-wider text-slate-500 font-medium">Matière</p>
                    <p
                        class="mt-2 text-lg sm:text-xl font-bold uppercase tracking-tight {{ $this->subject ? 'text-white' : 'text-slate-600' }}">
                        {{ $this->subject?->code ?? 'Non sélectionnée' }}
                    </p>
                </div>
                <div class="rounded-2xl border border-white/[0.06] bg-white/[0.02] p-4 sm:p-5">
                    <p class="text-[11px] uppercase tracking-wider text-slate-500 font-medium">
                        {{ $this->activeYear?->periodLabel() ?? 'Période' }}
                    </p>
                    <p
                        class="mt-2 text-lg sm:text-xl font-bold tracking-tight {{ $this->period ? 'text-white' : 'text-slate-600' }}">
                        {{ $this->period ? $this->activeYear->periodLabel() . ' ' . $this->period : 'Non sélectionnée' }}
                    </p>
                </div>
            </div>

            {{-- Choix de la matière --}}
            <div class="rounded-2xl border border-white/[0.06] bg-white/[0.02] p-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 items-center">
                    <select wire:model.live="subject_slug"
                        class="h-11 rounded-xl bg-[#070a12] border border-white/[0.08] px-3 text-sm text-slate-300 focus:border-indigo-500/50 focus:outline-none transition">
                        <option value="">Sélectionner une matière</option>
                        @foreach ($this->availableSubjects as $subj)
                            <option value="{{ $subj->slug }}">{{ $subj->name }}</option>
                        @endforeach
                    </select>

                    <x-lucide-loader-2 wire:loading wire:target="subject_slug"
                        class="w-4 h-4 text-orange-400 animate-spin" />
                </div>
            </div>

            {{-- Actions sur la classe (lockClasse / unlockClasse : trait du composant) --}}
            <div class="flex flex-wrap items-center justify-end gap-2 mb-6">
                @php $locked = $this->classe->is_locked; @endphp

                <x-marks.button :click="($locked ? 'unlockClasse(' : 'lockClasse(') . $this->classe->id . ')'"
                    :tone="$locked ? 'emerald' : 'rose'" :icon="$locked ? 'lock-open' : 'lock'">
                    {{ $locked ? 'Déverrouiller' : 'Verrouiller l’insertion' }}
                </x-marks.button>

                <a wire:navigate href="{{ route('tenant.classe.profil', ['classe_slug' => $this->classe->slug]) }}"
                    class="inline-flex items-center gap-2 h-9 px-3.5 rounded-xl text-xs font-medium bg-violet-500/15 text-violet-400 border border-violet-500/25 hover:bg-violet-500 hover:text-white hover:border-violet-500 transition-all duration-200">
                    <x-lucide-home class="w-3.5 h-3.5" />
                    Repartir à la classe
                </a>
            </div>
        </div>

        @if ($this->subject)
            @include('livewire.tenants.shared.marks-workspace', ['c' => $this])
        @else
            <div class="rounded-2xl border border-white/[0.06] bg-white/[0.02] py-16 text-center">
                <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-indigo-500/10 mb-4">
                    <x-lucide-book-open class="w-7 h-7 text-indigo-400" />
                </div>
                <p class="text-slate-300 font-medium mb-1">Aucune matière sélectionnée</p>
                <p class="text-sm text-slate-500">Choisissez une matière ci-dessus pour commencer la saisie.</p>
            </div>
        @endif

    </div>
</div>
<div class="min-h-screen bg-[#070a12] text-slate-100 py-6">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6 shadow-xs shadow-gray-600 rounded-2xl mt-11">

        {{-- ========== HEADER ========== --}}
        <div class="flex items-start gap-4 border-b border-b-orange-300/35 mb-5 pb-2">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-indigo-400/80 mb-1">
                    Organisation modulaire de l'année scolaire {{ $this->activeYear->slug }}
                </p>
                <h1 class="text-[15px] sm:text-lg font-bold text-slate-300 tracking-tight">
                    Gestion des modules de classe : Planification des périodes modulaires
                </h1>
                <p class="mt-1 text-sm text-slate-500 flex items-center gap-1">
                    <a wire:navigate
                        href="{{ route('tenant.classe.profil', ['classe_slug' => $this->selectedClasse->slug]) }}"
                        class="rounded-lg p-2 px-3 bg-sky-500/20 text-sky-400 hover:underline underline-offset-2 hover:bg-sky-400 hover:text-black">
                        {{ $this->selectedClasse ? $this->selectedClasse->name : '' }}
                    </a>
                    <span class="rounded-lg p-2 px-3 bg-orange-500/20 text-orange-400">
                        <span class="text-orange-300">{{ $this->module ? $this->module->name : '' }}</span>
                        @if ($this->moduleRelation)
                            : <span>
                                @if ($this->moduleRelation->period)
                                    Valable seulement
                                    au
                                    <span class="uppercase underline underline-offset-4">
                                        {{ $this->activeYear->periodLabel() . ' ' . $this->moduleRelation->period }}
                                    </span>
                                @else
                                    <span class="uppercase underline underline-offset-4">
                                        sur tous les {{ $this->activeYear->periodLabel() . 's' }}
                                    </span>
                                @endif
                            </span>

                        @endif
                    </span>
                </p>
            </div>
        </div>

        <div class="space-y-3">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 trebuchet">
                <div class="">
                    <label class="flex items-center gap-1.5 text-[11px] font-medium uppercase text-slate-500 mb-1.5">
                        <x-lucide-school class="w-3.5 h-3.5 text-indigo-400" />
                        Classe ciblée <span class="text-rose-400">*</span>
                    </label>
                    <select wire:model.live="classeId"
                        class="w-full h-12 rounded-xl border border-white/[0.08] bg-[#070a12]
                                   px-3 text-sm ">
                        <option class="text-slate-500" value="0">Sélectionner la classe</option>
                        @foreach ($this->classes as $cl)
                            <option class="text-slate-400" value="{{ $cl->id }}">
                                {{ $cl->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('classeId')
                        <p class="mt-1 text-xs text-rose-400">{{ $message }}</p>
                    @enderror
                </div>

                @if ($classeId)
                    <div class="">
                        <label
                            class="flex items-center gap-1.5 text-[11px] font-medium uppercase text-slate-500 mb-1.5">
                            <x-lucide-git-branch class="w-3.5 h-3.5 text-indigo-400" />
                            Module ciblé <span class="text-rose-400">*</span>
                        </label>
                        <select wire:model.live="classeSubjectId"
                            class="w-full h-12 rounded-xl border border-white/[0.08] bg-[#070a12]
                                   px-3 text-sm ">
                            <option class="text-slate-500" value="0">Sélectionner le module | matière</option>
                            @foreach ($this->modules as $modl)
                                <option class="text-slate-400" value="{{ $modl->id }}">
                                    <span class="inline-flex items-center gap-x-2">
                                        <span>
                                            {{ $modl->subject->name }}
                                        </span>
                                        @if ($modl->subject->code)
                                            <span>
                                                ▶ ({{ $modl->subject->code }})
                                            </span>
                                        @endif
                                    </span>
                                </option>
                            @endforeach
                        </select>
                        @error('classeSubjectId')
                            <p class="mt-1 text-xs text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>
                @endif

            </div>

            @if ($classeId && $classeSubjectId)
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 trebuchet">
                    <div class="">
                        <label
                            class="flex items-center gap-1.5 text-[11px] font-medium uppercase text-slate-500 mb-1.5">
                            <x-lucide-calendar class="w-3.5 h-3.5 text-indigo-400" />
                            {{ $this->activeYear->periodLabel() }} <span class="text-rose-400">*</span>
                        </label>
                        <select wire:model.live="period"
                            class="w-full h-12 rounded-xl border border-white/[0.08] bg-[#070a12]
                                   px-3 text-sm ">
                            <option class="text-slate-500" value="0">Sélectionner le
                                {{ $this->activeYear->periodLabel() }}</option>
                            <option class="text-slate-400" value="{{ null }}">
                                Toute l'année
                            </option>
                            @foreach ($this->periods as $p)
                                <option class="text-slate-400" value="{{ $p['index'] }}">
                                    {{ $p['label'] }}
                                </option>
                            @endforeach
                        </select>
                        @error('period')
                            <p class="mt-1 text-xs text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            @endif
        </div>

        <div class="flex justify-end gap-2 p-3 mb-16 py-8">
            <a href="{{ route('tenant.classes.portal') }}" wire:navigate
                class="inline-flex items-center h-10 px-4 rounded-xl text-sm font-medium
                      border bg-gray-800 text-slate-400
                      hover:bg-gray-400 hover:text-black transition-all">
                Annuler
            </a>
            <button wire:click="save" wire:loading.attr="disabled"
                class="inline-flex items-center gap-2 h-10 px-6 rounded-xl text-sm font-medium
                           bg-indigo-500/35 hover:bg-indigo-600 text-white
                           transition-all disabled:opacity-50 hover:text-black">
                <span wire:loading.remove wire:target="save" class="inline-flex items-center gap-2">
                    <x-lucide-check class="w-4 h-4" />
                    Sauvegarder les modifications
                </span>
                <span wire:loading wire:target="save" class="inline-flex items-center gap-2">
                    <span class="inline-flex items-center gap-x-2">
                        <x-lucide-loader-2 class="w-4 h-4 animate-spin" />
                        <span> Enregistrement…</span>
                    </span>
                </span>
            </button>
        </div>

    </div>

</div>


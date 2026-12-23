<div class="min-h-screen bg-[#070a12] text-slate-100">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-8 space-y-6">

        {{-- ========== HEADER ========== --}}
        <div class="flex items-center gap-4">
            <a href="{{ route('tenant.classes.portal') }}" wire:navigate
                class="inline-flex items-center justify-center w-9 h-9 rounded-xl
                      border border-white/[0.08] text-slate-400
                      hover:text-white hover:bg-white/[0.06] transition-all">
                <x-lucide-arrow-left class="w-4 h-4" />
            </a>
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-white tracking-tight">
                    Nouvelle classe

                    @if ($bis_a_classe)
                        <span class="inline-flex items-center gap-x-2 px-4 text-slate-400 trebuchet">
                            <span>Copie</span>
                            <span>
                                @if ($classe_to_bis_id)
                                    <span
                                        class="underline uppercase underline-offset-4 text-amber-600">{{ $this->classeToBis->name }}</span>
                                @else
                                    <span> de classe </span>
                                @endif
                            </span>
                        </span>
                    @endif
                </h1>
                <p class="text-sm text-slate-500 mt-0.5">
                    Année scolaire
                    <span class="text-amber-400 font-mono font-semibold">{{ $school_year }}</span>
                </p>
            </div>
        </div>

        {{-- ========== FORMULAIRE ========== --}}
        <div class="rounded-2xl border border-white/[0.06] bg-white/[0.02] p-5 sm:p-6 space-y-6">

            {{-- Année + Effectif --}}
            <div class="grid grid-cols-1 sm:grid-cols-5 gap-4">
                <div class="sm:col-span-3">
                    <label
                        class="flex items-center gap-1.5 text-[11px] font-medium uppercase tracking-wider text-slate-500 mb-1.5">
                        <x-lucide-calendar class="w-3.5 h-3.5 text-indigo-400" />
                        Année scolaire <span class="text-rose-400">*</span>
                    </label>
                    <select disabled wire:model.live="school_year_id"
                        class="w-full h-10 rounded-xl border border-white/[0.08] bg-[#070a12]
                                   px-3 text-sm text-slate-500 opacity-50 cursor-not-allowed
                                   focus:outline-none">
                        <option value="0" disabled>Sélectionner une année</option>
                        @foreach ($this->schoolYears as $year)
                            <option @selected($year->is_active) value="{{ $year->id }}">
                                {{ $year->slug }}{{ $year->is_active ? ' (active)' : '' }}
                            </option>
                        @endforeach
                    </select>
                    @error('school_year_id')
                        <p class="mt-1 text-xs text-rose-400">{{ $message }}</p>
                    @enderror
                </div>
                <div class="sm:col-span-2">
                    <label
                        class="flex items-center gap-1.5 text-[11px] font-medium uppercase tracking-wider text-slate-500 mb-1.5">
                        <x-lucide-users class="w-3.5 h-3.5 text-emerald-400" />
                        Effectif max <span class="text-rose-400">*</span>
                    </label>
                    <input type="number" wire:model="effectif_max" min="1" max="200"
                        class="w-full h-10 rounded-xl border border-white/[0.08] bg-[#070a12]
                                  px-3 text-sm text-white
                                  focus:border-indigo-500/50 focus:ring-1 focus:ring-indigo-500/20
                                  outline-none transition-all" />
                    @error('effectif_max')
                        <p class="mt-1 text-xs text-rose-400">{{ $message }}</p>
                    @enderror
                </div>
            </div>

        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div x-data="{ enabled: $wire.entangle('is_new_system').live }"
                class="flex items-center justify-between gap-4 rounded-xl bg-[#070b14] border border-white/[0.05] px-4 py-3.5 cursor-pointer"
                @click="enabled = !enabled">
                <div class="flex items-center gap-3 min-w-0">
                    <x-lucide-school class="w-4 h-4 text-green-400 shrink-0" />
                    <div>
                        <p class="text-sm font-medium text-slate-200">
                            Classe de nouveau métier
                        </p>
                        <p class="text-[11px] text-slate-500">
                            Préciser si la classe est de nouveau métier
                        </p>
                        <p class="text-[11px] text-orange-500">

                        </p>
                    </div>
                </div>
                <span class="relative h-6 w-11 rounded-full transition-colors duration-200 shrink-0"
                    :class="enabled ? 'bg-green-500' : 'bg-slate-700'">
                    <span
                        class="absolute top-0.5 left-0.5 h-5 w-5 rounded-full bg-white shadow transition-transform duration-200"
                        :class="enabled ? 'translate-x-5' : 'translate-x-0'"></span>
                </span>
            </div>
            <div x-data="{ enabled: $wire.entangle('bis_a_classe').live }"
                class="flex items-center justify-between gap-4 rounded-xl bg-[#070b14] border border-white/[0.05] px-4 py-3.5 cursor-pointer"
                @click="enabled = !enabled">
                <div class="flex items-center gap-3 min-w-0">
                    <x-lucide-copy class="w-4 h-4 text-rose-400 shrink-0" />
                    <div>
                        <p class="text-sm font-medium text-slate-200">
                            Copier une classe
                        </p>
                        <p class="text-[11px] text-slate-500">
                            Dupliquer une classe existente
                        </p>
                        <p class="text-[11px] text-orange-500">

                        </p>
                    </div>
                </div>
                <span class="relative h-6 w-11 rounded-full transition-colors duration-200 shrink-0"
                    :class="enabled ? 'bg-rose-500' : 'bg-slate-700'">
                    <span
                        class="absolute top-0.5 left-0.5 h-5 w-5 rounded-full bg-white shadow transition-transform duration-200"
                        :class="enabled ? 'translate-x-5' : 'translate-x-0'"></span>
                </span>
            </div>
        </div>
        @if ($bis_a_classe)
            <div class="grid grid-cols-1 sm:grid-cols-5 gap-4">
                <div class="sm:col-span-3">
                    <label class="flex items-center gap-1.5 text-[11px] font-medium uppercase text-slate-500 mb-1.5">
                        <x-lucide-school class="w-3.5 h-3.5 text-indigo-400" />
                        Classe à copier <span class="text-rose-400">*</span>
                    </label>
                    <select wire:model.live="classe_to_bis_id"
                        class="w-full h-10 rounded-xl border border-white/[0.08] bg-[#070a12]
                                   px-3 text-sm ">
                        <option class="text-slate-500" value="0">Sélectionner la classe</option>
                        @foreach ($this->classes as $cl)
                            <option class="text-slate-300" value="{{ $cl->id }}">
                                {{ $cl->name }}{{ $cl->is_new_system ? ' (nouveaux métier)' : '' }}
                            </option>
                        @endforeach
                    </select>
                    @error('classe_to_bis_id')
                        <p class="mt-1 text-xs text-rose-400">{{ $message }}</p>
                    @enderror
                </div>

            </div>
        @endif
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            @if (!$bis_a_classe)
                <div>
                    <label
                        class="flex items-center gap-1.5 text-[11px] font-medium uppercase tracking-wider text-slate-500 mb-1.5">
                        <x-lucide-layers class="w-3.5 h-3.5 text-violet-400" />
                        Promotion <span class="text-rose-400">*</span>
                    </label>
                    <select wire:model.live="promotion_id"
                        class="w-full h-10 rounded-xl border border-white/[0.08] bg-[#070a12]
                                   px-3 text-sm text-white
                                   focus:border-indigo-500/50 focus:outline-none transition-all">
                        <option value="0" disabled>Sélectionner</option>
                        @foreach ($this->promotions as $promotion)
                            <option value="{{ $promotion->id }}">
                                {{ $promotion->name }}{{ $promotion->code ? ' (' . $promotion->code . ')' : '' }}
                            </option>
                        @endforeach
                    </select>
                    @error('promotion_id')
                        <p class="mt-1 text-xs text-rose-400">{{ $message }}</p>
                    @enderror
                </div>

                <div wire:loading wire:target="promotion_id"
                    class="sm:col-span-2 flex items-center gap-2 text-slate-500">
                    <x-lucide-loader-2 class="w-4 h-4 animate-spin text-indigo-400" />
                    <span class="text-sm">Chargement…</span>
                </div>

                @if ($promotion_id)
                    @if (tenancy()->tenant?->promotionCanHasFiliarOrSerial($promotion_id))
                        <div wire:loading.remove wire:target="promotion_id">
                            <label
                                class="flex items-center gap-1.5 text-[11px] font-medium uppercase tracking-wider text-slate-500 mb-1.5">
                                <x-lucide-git-branch class="w-3.5 h-3.5 text-sky-400" />
                                Filière <span class="text-slate-600 normal-case">(optionnel)</span>
                            </label>
                            <select wire:model.live="filiar_id"
                                class="w-full h-10 rounded-xl border border-white/[0.08] bg-[#070a12]
                                           px-3 text-sm text-white
                                           focus:border-indigo-500/50 focus:outline-none transition-all">
                                <option value="">— Aucune —</option>
                                @foreach ($this->filiars as $filiar)
                                    <option value="{{ $filiar->id }}">
                                        {{ $filiar->name }}{{ $filiar->code ? ' (' . $filiar->code . ')' : '' }}
                                    </option>
                                @endforeach
                            </select>
                            @error('filiar_id')
                                <p class="mt-1 text-xs text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div wire:loading.remove wire:target="promotion_id">
                            <label
                                class="flex items-center gap-1.5 text-[11px] font-medium uppercase tracking-wider text-slate-500 mb-1.5">
                                <x-lucide-list-tree class="w-3.5 h-3.5 text-cyan-400" />
                                Série <span class="text-slate-600 normal-case">(optionnel)</span>
                            </label>
                            <select wire:model.live="serial_id"
                                class="w-full h-10 rounded-xl border border-white/[0.08] bg-[#070a12]
                                           px-3 text-sm text-white
                                           focus:border-indigo-500/50 focus:outline-none transition-all">
                                <option value="">— Aucune —</option>
                                @foreach ($this->serials as $serial)
                                    <option value="{{ $serial->id }}">
                                        {{ $serial->name }}{{ $serial->code ? ' (' . $serial->code . ')' : '' }}
                                    </option>
                                @endforeach
                            </select>
                            @error('serial_id')
                                <p class="mt-1 text-xs text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>
                    @endif
                @endif
            @endif

        </div>

        {{-- Classes déjà créées pour cette sélection --}}
        @if ($promotion_id)
            <div wire:loading.remove wire:target="promotion_id, filiar_id, serial_id"
                class="rounded-xl border border-white/[0.06] bg-[#070a12]/60 p-4">

                <div class="flex items-center justify-between gap-2 mb-3">
                    <p
                        class="flex items-center gap-1.5 text-[11px] font-medium uppercase tracking-wider text-slate-500">
                        <x-lucide-info class="w-3.5 h-3.5 text-sky-400" />
                        Classes déjà créées pour cette sélection ({{ $school_year }})
                    </p>
                    <span class="px-2 py-0.5 rounded-md text-[11px] font-medium bg-sky-500/10 text-sky-400">
                        {{ $this->existingClasses->count() }}
                    </span>
                </div>

                @if ($this->existingClasses->isEmpty())
                    <p class="text-xs text-slate-500">
                        Aucune classe existante, vous pouvez créer la première.
                    </p>
                @else
                    <div class="flex flex-wrap gap-2">
                        @foreach ($this->existingClasses as $existing)
                            <div wire:key="existing-classe-{{ $existing->id }}"
                                class="inline-flex items-center gap-2 px-2.5 py-1.5 rounded-lg text-xs
                                           border {{ $existing->trashed()
                                               ? 'border-rose-500/20 bg-rose-500/10 text-rose-300'
                                               : 'border-white/[0.08] bg-white/[0.03] text-slate-300' }}">
                                <span
                                    class="font-medium">{{ str()->replace(['-', '_'], ' ', $existing->name) }}</span>

                                @if ($existing->code)
                                    <span class="font-mono text-[10px] text-slate-500">{{ $existing->code }}</span>
                                @endif

                                @if ($existing->trashed())
                                    <span class="text-[10px] text-rose-400">en corbeille</span>
                                @else
                                    <span class="text-[10px] text-slate-500">
                                        {{ $existing->students_count }}/{{ $existing->effectif_max }}
                                    </span>
                                    @unless ($existing->is_active)
                                        <span class="text-[10px] text-slate-500">inactive</span>
                                    @endunless
                                    @if ($existing->is_locked)
                                        <x-lucide-lock class="w-3 h-3 text-amber-400" />
                                    @endif
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif

                @if ($this->nameAlreadyTaken)
                    <p class="mt-3 flex items-center gap-1.5 text-xs text-amber-400">
                        <x-lucide-triangle-alert class="w-3.5 h-3.5" />
                        Le nom « {{ $name }} » existe déjà pour cette année : la création sera refusée.
                    </p>
                @endif
            </div>
        @endif

        {{-- Nom + Code + Nouveau métier --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-end">
            <div>
                <label
                    class="flex items-center gap-1.5 text-[11px] font-medium uppercase tracking-wider text-slate-500 mb-1.5">
                    <x-lucide-school class="w-3.5 h-3.5 text-amber-400" />
                    Nom de la classe <span class="text-rose-400">*</span>
                </label>
                <input type="text" wire:model.live.debounce.400ms="name" placeholder="ex: Terminale BTP 2"
                    class="w-full h-10 rounded-xl border border-white/[0.08] bg-[#070a12]
                                  px-3 text-sm text-white placeholder:text-slate-600
                                  focus:border-indigo-500/50 focus:ring-1 focus:ring-indigo-500/20
                                  outline-none transition-all" />
                @error('name')
                    <p class="mt-1 text-xs text-rose-400">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label
                    class="flex items-center gap-1.5 text-[11px] font-medium uppercase tracking-wider text-slate-500 mb-1.5">
                    <x-lucide-hash class="w-3.5 h-3.5 text-orange-400" />
                    Code <span class="text-slate-600 normal-case">(optionnel)</span>
                </label>
                <input type="text" wire:model.live.debounce="code" placeholder="ex: TLE-BTP-2"
                    class="w-full h-10 rounded-xl border border-white/[0.08] bg-[#070a12]
                                  px-3 text-sm text-white placeholder:text-slate-600
                                  focus:border-indigo-500/50 focus:ring-1 focus:ring-indigo-500/20
                                  outline-none transition-all" />
                @error('code')
                    <p class="mt-1 text-xs text-rose-400">{{ $message }}</p>
                @enderror
            </div>

        </div>

        {{-- Localisation + toggles --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-start">
            <div>
                <label
                    class="flex items-center gap-1.5 text-[11px] font-medium uppercase tracking-wider text-slate-500 mb-1.5">
                    <x-lucide-map-pin class="w-3.5 h-3.5 text-rose-400" />
                    Localisation <span class="text-slate-600 normal-case">(optionnel)</span>
                </label>
                <input type="text" wire:model="localization" placeholder="ex: Bâtiment H salle 1"
                    class="w-full h-10 rounded-xl border border-white/[0.08] bg-[#070a12]
                                  px-3 text-sm text-white placeholder:text-slate-600
                                  focus:border-indigo-500/50 focus:ring-1 focus:ring-indigo-500/20
                                  outline-none transition-all" />
                @error('localization')
                    <p class="mt-1 text-xs text-rose-400">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </div>

    {{-- ========== FOOTER ========== --}}
    <div class="flex justify-end gap-2 p-3">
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
                Créer la classe
            </span>
            <span wire:loading wire:target="save" class="inline-flex items-center gap-2">
                <x-lucide-loader-2 class="w-4 h-4 animate-spin" />
                Enregistrement…
            </span>
        </button>
    </div>

</div>


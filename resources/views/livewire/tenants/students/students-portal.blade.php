<div class="w-full overflow-x-hidden bg-[#0b0f19] min-h-screen">

    <div class="mx-auto w-full max-w-[1850px] px-4 sm:px-6 lg:px-8 py-8">

        {{-- ===================== HEADER ===================== --}}
        <header class="mb-10">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.25em] text-violet-400/80 mb-2">
                        Administration
                    </p>
                    <h1 class="text-3xl sm:text-4xl font-semibold text-white tracking-tight">
                        Portail des apprenants
                    </h1>
                    <p class="mt-2 text-slate-400 text-sm max-w-lg">
                        Vue globale des apprenants de l’établissement
                    </p>

                    {{-- Stats --}}
                    <div class="mt-4 flex flex-wrap gap-2">
                        <span
                            class="inline-flex items-center px-3 py-1.5 rounded-full bg-indigo-500/10 text-indigo-300 border border-indigo-500/25 text-xs font-medium">
                            {{ $this->stats['students'] }} apprenants
                        </span>
                        <span
                            class="inline-flex items-center px-3 py-1.5 rounded-full bg-emerald-500/10 text-emerald-300 border border-emerald-500/25 text-xs font-medium">
                            {{ $this->stats['students_in_classe'] }} avec classe
                        </span>
                        @if ($this->stats['students'] - $this->stats['students_in_classe'])
                            <span
                                class="inline-flex items-center px-3 py-1.5 rounded-full bg-rose-500/10 text-rose-300 border border-rose-500/25 text-xs font-medium animate-pulse">
                                {{ $this->stats['students'] - $this->stats['students_in_classe'] }} sans classe
                            </span>
                        @endif
                    </div>
                </div>
            </div>
        </header>

        {{-- ===================== FILTERS ===================== --}}
        <section class="mb-8">
            <div class="rounded-2xl bg-[#121826] border border-white/5 p-5">
                <div class="flex flex-col gap-4">
                    <div class="flex flex-col sm:flex-row gap-3">
                        <div class="relative flex-1">
                            <input wire:model.live.debounce.400ms="search" type="text"
                                placeholder="Rechercher un apprenant…"
                                class="w-full h-11 rounded-xl bg-[#0b0f19] border border-white/10 pl-11 pr-4 text-sm text-slate-200 placeholder:text-slate-600 focus:outline-none focus:border-violet-500/50 focus:ring-1 focus:ring-violet-500/30 transition-all">
                            <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-500">🔍</span>
                        </div>
                        <button wire:click="clearFilters"
                            class="h-11 px-5 rounded-xl bg-white/5 hover:bg-white/10 border border-white/10 text-sm text-slate-300 transition-all shrink-0">
                            <span wire:loading.remove wire:target="clearFilters" class="inline-flex items-center gap-2">
                                <x-lucide-refresh-ccw class="w-4 h-4" />
                                Réinitialiser
                            </span>
                            <span wire:loading wire:target="clearFilters" class="inline-flex items-center gap-2">
                                <x-lucide-refresh-ccw class="w-4 h-4 animate-spin" />
                                Rechargement…
                            </span>
                        </button>
                    </div>

                    <div class="flex flex-wrap gap-2.5">
                        <select wire:model.live="classe_id"
                            class="h-10 min-w-[160px] rounded-lg bg-[#0b0f19] border border-white/10 px-3 text-xs text-slate-300 focus:outline-none focus:border-violet-500/40">
                            <option value="">Toutes les classes</option>
                            @foreach ($this->classes as $cl)
                                <option value="{{ $cl->id }}">{{ $cl->code ?: $cl->name }}</option>
                            @endforeach
                        </select>

                        <select wire:model.live="filiar_id"
                            class="h-10 min-w-[150px] rounded-lg bg-[#0b0f19] border border-white/10 px-3 text-xs text-slate-300 focus:outline-none focus:border-violet-500/40">
                            <option value="">Toutes les filières</option>
                            @foreach ($this->filiars as $f)
                                <option value="{{ $f->id }}">{{ $f->code ?: $f->name }}</option>
                            @endforeach
                        </select>

                        <select wire:model.live="promotion_id"
                            class="h-10 min-w-[160px] rounded-lg bg-[#0b0f19] border border-white/10 px-3 text-xs text-slate-300 focus:outline-none focus:border-violet-500/40">
                            <option value="">Toutes les promotions</option>
                            @foreach ($this->promotions as $promo)
                                <option value="{{ $promo->id }}">{{ $promo->code ?: $promo->name }}</option>
                            @endforeach
                        </select>

                        <select wire:model.live="department"
                            class="h-10 min-w-[130px] rounded-lg bg-[#0b0f19] border border-white/10 px-3 text-xs text-slate-300 focus:outline-none focus:border-violet-500/40">
                            <option value="">Département</option>
                            @foreach ($this->departments as $dp => $dpv)
                                <option value="{{ $dpv }}">{{ $dpv }}</option>
                            @endforeach
                        </select>

                        <select wire:model.live="city"
                            class="h-10 min-w-[120px] rounded-lg bg-[#0b0f19] border border-white/10 px-3 text-xs text-slate-300 focus:outline-none focus:border-violet-500/40">
                            <option value="">Ville</option>
                            @foreach ($this->cities as $ct => $ctv)
                                <option value="{{ $ctv }}">{{ $ctv }}</option>
                            @endforeach
                        </select>

                        <select wire:model.live="gender"
                            class="h-10 min-w-[100px] rounded-lg bg-[#0b0f19] border border-white/10 px-3 text-xs text-slate-300 focus:outline-none focus:border-violet-500/40">
                            <option value="">Sexe</option>
                            @foreach ($this->genders as $gk => $gdr)
                                <option value="{{ $gk }}">{{ $gdr }}</option>
                            @endforeach
                        </select>

                        <select wire:model.live="status"
                            class="h-10 min-w-[140px] rounded-lg bg-[#0b0f19] border border-white/10 px-3 text-xs text-slate-300 focus:outline-none focus:border-violet-500/40">
                            <option value="">Tout statut</option>
                            <option value="actifs">Actifs</option>
                            <option value="desactives">Désactivés</option>
                            <option value="ayant de classe">Ayant de classe</option>
                            <option value="ayant abandonés">Déclarés abandons</option>
                            <option value="sans classe">Sans classe</option>
                            <option value="de la corbeille">Corbeille</option>
                        </select>
                    </div>
                </div>
            </div>
        </section>

        {{-- ===================== ACTIONS BAR ===================== --}}
        <section class="mb-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="flex flex-wrap gap-2">
                    <a wire:navigate href="{{ route('tenant.students.create') }}"
                        class="h-9 px-3.5 rounded-lg text-xs font-medium bg-violet-600 hover:bg-violet-500 text-white transition-all inline-flex items-center gap-1.5">
                        <x-lucide-user-plus class="w-3.5 h-3.5" />
                        Ajouter apprenants
                    </a>
                    <a wire:navigate href="{{ route('tenant.students.docs') }}"
                        class="h-9 px-3.5 rounded-lg text-xs font-medium bg-sky-500/10 text-sky-300 border border-sky-500/20 hover:bg-sky-500/20 transition-all inline-flex items-center gap-1.5">
                        <x-lucide-file class="w-3.5 h-3.5" />
                        Documents PDF/Excel
                    </a>
                </div>

                <div class="flex flex-wrap gap-2">
                    @if ($this->hasPrintSessionConfig)
                        <button wire:click="printStudentsList"
                            class="h-9 px-3.5 rounded-lg text-xs font-medium bg-sky-500/10 text-sky-300 border border-sky-500/20 hover:bg-sky-500/20 transition-all">
                            <span wire:loading.remove wire:target="printStudentsList"
                                class="inline-flex items-center gap-1.5">
                                <x-lucide-save class="w-3.5 h-3.5" /> Exporter PDF
                            </span>
                            <span wire:loading wire:target="printStudentsList" class="inline-flex items-center gap-1.5">
                                <x-lucide-refresh-ccw class="w-3.5 h-3.5 animate-spin" /> …
                            </span>
                        </button>
                    @endif
                    <a href="{{ route('tenant.students.print.list') }}"
                        class="h-9 px-3.5 rounded-lg text-xs font-medium bg-white/5 text-slate-300 border border-white/10 hover:bg-white/10 transition-all inline-flex items-center gap-1.5">
                        <x-lucide-eye class="w-3.5 h-3.5" />
                        Aperçu
                    </a>
                    <a wire:navigate href="{{ route('tenant.students.print.configuration') }}"
                        class="h-9 px-3.5 rounded-lg text-xs font-medium bg-violet-500/10 text-violet-300 border border-violet-500/20 hover:bg-violet-500/20 transition-all inline-flex items-center gap-1.5">
                        <x-lucide-printer class="w-3.5 h-3.5" />
                        Génération PDF
                    </a>
                </div>
            </div>
        </section>

        {{-- ===================== BULK (sélection) ===================== --}}
        @if (count($this->students))
            <section class="mb-6">
                <div
                    class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 rounded-2xl border border-white/5 bg-[#121826] px-4 py-3">
                    <div class="flex flex-wrap items-center gap-3">
                        <button type="button" wire:click="toggleSelectAllOnPage"
                            class="h-9 px-3 rounded-lg text-xs font-medium bg-white/5 hover:bg-white/10 border border-white/10 text-slate-300 transition-all inline-flex items-center gap-2">
                            <span
                                class="inline-flex h-4 w-4 items-center justify-center rounded border {{ $this->areAllOnPageSelected() ? 'bg-violet-600 border-violet-500' : 'border-white/30 bg-transparent' }}">
                                @if ($this->areAllOnPageSelected())
                                    <x-lucide-check class="w-3 h-3 text-white" />
                                @endif
                            </span>
                            {{ $this->areAllOnPageSelected() ? 'Tout désélectionner (page)' : 'Tout sélectionner (page)' }}
                        </button>

                        @if (count($selectedStudents))
                            <span
                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-violet-500/15 text-violet-300 border border-violet-500/25 text-xs font-medium">
                                {{ count($selectedStudents) }} sélectionné(s)
                            </span>
                            <button type="button" wire:click="clearSelection"
                                class="h-9 px-2.5 border border-black rounded-xl text-xs text-white hover:text-black bg-amber-500/40 hover:bg-amber-500 transition-all inline-flex items-center">
                                <span class="inline-flex items-center gap-x-1.5">
                                    <x-lucide-brush-cleaning class="h-4 w-4" />
                                    <span>Effacer la sélection</span>
                                </span>
                            </button>
                        @else
                            <span class="text-xs text-slate-500">Sélectionnez des apprenants pour des actions en
                                masse</span>
                        @endif
                    </div>

                    @if (count($selectedStudents))
                        <div class="flex flex-wrap gap-2">
                            <button wire:click="bulkActivateStudents" wire:loading.attr="disabled"
                                wire:target="bulkActivateStudents,ConfirmBulkActivateStudents"
                                class="h-9 px-3 rounded-lg text-xs font-medium bg-emerald-500/10 text-emerald-300 border border-emerald-500/20 hover:bg-emerald-500/20 transition-all disabled:opacity-50 inline-flex items-center gap-1.5">
                                <span wire:loading.remove
                                    wire:target="bulkActivateStudents,ConfirmBulkActivateStudents"
                                    class="inline-flex items-center gap-1.5">
                                    <x-lucide-user-check class="w-3.5 h-3.5" /> Activer
                                </span>
                                <span wire:loading wire:target="bulkActivateStudents,ConfirmBulkActivateStudents">
                                    <x-lucide-refresh-ccw class="w-3.5 h-3.5 animate-spin" />
                                </span>
                            </button>

                            <button wire:click="bulkDeactivateStudents" wire:loading.attr="disabled"
                                wire:target="bulkDeactivateStudents,ConfirmBulkDeactivateStudents"
                                class="h-9 px-3 rounded-lg text-xs font-medium bg-amber-500/10 text-amber-300 border border-amber-500/20 hover:bg-amber-500/20 transition-all disabled:opacity-50 inline-flex items-center gap-1.5">
                                <span wire:loading.remove
                                    wire:target="bulkDeactivateStudents,ConfirmBulkDeactivateStudents"
                                    class="inline-flex items-center gap-1.5">
                                    <x-lucide-user-x class="w-3.5 h-3.5" /> Désactiver
                                </span>
                                <span wire:loading wire:target="bulkDeactivateStudents,ConfirmBulkDeactivateStudents">
                                    <x-lucide-refresh-ccw class="w-3.5 h-3.5 animate-spin" />
                                </span>
                            </button>

                            <button wire:click="bulkRestoreStudents" wire:loading.attr="disabled"
                                wire:target="bulkRestoreStudents,ConfirmBulkRestoreStudents"
                                class="h-9 px-3 rounded-lg text-xs font-medium bg-violet-500/10 text-violet-300 border border-violet-500/20 hover:bg-violet-500/20 transition-all disabled:opacity-50 inline-flex items-center gap-1.5">
                                <span wire:loading.remove wire:target="bulkRestoreStudents,ConfirmBulkRestoreStudents"
                                    class="inline-flex items-center gap-1.5">
                                    <x-lucide-recycle class="w-3.5 h-3.5" /> Restaurer
                                </span>
                                <span wire:loading wire:target="bulkRestoreStudents,ConfirmBulkRestoreStudents">
                                    <x-lucide-refresh-ccw class="w-3.5 h-3.5 animate-spin" />
                                </span>
                            </button>

                            <button wire:click="bulkDeleteStudents" wire:loading.attr="disabled"
                                wire:target="bulkDeleteStudents,ConfirmBulkDeleteStudents"
                                class="h-9 px-3 rounded-lg text-xs font-medium bg-orange-500/15 text-orange-300 border border-orange-500/25 hover:bg-orange-500/25 transition-all disabled:opacity-50 inline-flex items-center gap-1.5">
                                <span wire:loading.remove wire:target="bulkDeleteStudents,ConfirmBulkDeleteStudents"
                                    class="inline-flex items-center gap-1.5">
                                    <x-lucide-trash class="w-3.5 h-3.5" /> Corbeille
                                </span>
                                <span wire:loading wire:target="bulkDeleteStudents,ConfirmBulkDeleteStudents">
                                    <x-lucide-refresh-ccw class="w-3.5 h-3.5 animate-spin" />
                                </span>
                            </button>

                            <button wire:click="bulkForceDeleteStudents" wire:loading.attr="disabled"
                                wire:target="bulkForceDeleteStudents,ConfirmBulkForceDeleteStudents"
                                class="h-9 px-3 rounded-lg text-xs font-medium bg-red-500/20 text-red-200 border border-red-500/30 hover:bg-red-500/30 transition-all disabled:opacity-50 inline-flex items-center gap-1.5">
                                <span wire:loading.remove
                                    wire:target="bulkForceDeleteStudents,ConfirmBulkForceDeleteStudents"
                                    class="inline-flex items-center gap-1.5">
                                    <x-lucide-trash-2 class="w-3.5 h-3.5" /> Suppr. déf.
                                </span>
                                <span wire:loading
                                    wire:target="bulkForceDeleteStudents,ConfirmBulkForceDeleteStudents">
                                    <x-lucide-refresh-ccw class="w-3.5 h-3.5 animate-spin" />
                                </span>
                            </button>
                            <button
                                title="Forcer la suppression d'apprenants ainsi que les données liées définitivement"
                                wire:click="bulkSForceDeleteStudentsEvenIfHasData" wire:loading.attr="disabled"
                                wire:target="bulkSForceDeleteStudentsEvenIfHasData,ConfirmBulk2ForcedDeleteStudents"
                                class="h-9 px-3 rounded-lg text-xs font-medium bg-red-500/60 text-yellow-400 border border-red-500/30 hover:bg-red-600/80 transition-all disabled:opacity-50 inline-flex items-center gap-1.5">
                                <span wire:loading.remove
                                    wire:target="bulkSForceDeleteStudentsEvenIfHasData,ConfirmBulk2ForcedDeleteStudents"
                                    class="inline-flex items-center gap-1.5">
                                    <x-lucide-user-round-x class="w-3.5 h-3.5" /> Forcer Suppr.
                                </span>
                                <span wire:loading
                                    wire:target="bulkSForceDeleteStudentsEvenIfHasData,ConfirmBulk2ForcedDeleteStudents">
                                    <x-lucide-refresh-ccw class="w-3.5 h-3.5 animate-spin" />
                                </span>
                            </button>
                        </div>
                    @endif
                </div>
            </section>
        @endif

        {{-- ===================== LIST ===================== --}}
        <section class="relative mb-16" wire:loading.class="opacity-40" wire:target="search">
            <div wire:loading
                wire:target="gender,status,department,city,clearFilters,subject_id,classe_id,promotion_id,filiar_id,forceDeleteTeachers,previousPage,nextPage,gotoPage"
                class="relative w-full flex items-center justify-center bg-[#0b0f19]/70">
                <div class="flex flex-col items-center gap-3 text-slate-400 my-2">
                    <svg class="animate-spin w-5 h-5 text-violet-400" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                            stroke-width="4" />
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z" />
                    </svg>
                    <span class="text-sm font-mono">Chargement…</span>
                </div>
            </div>

            @if (count($this->students))
                <div class="space-y-4">
                    @foreach ($this->students as $student)
                        @php
                            $orderNumber = $this->students->firstItem() + $loop->iteration - 1;
                        @endphp

                        <article wire:key="liste-apprenants-{{ $student->id }}"
                            class="rounded-2xl bg-[#121826] border transition-all overflow-hidden {{ in_array($student->id, $selectedStudents, true) ? 'border-violet-500/40 ring-1 ring-violet-500/20' : 'border-white/5 hover:border-violet-500/20' }}">
                            <div class="p-5 sm:p-6">
                                <div class="flex flex-col xl:flex-row gap-6">

                                    {{-- Sélection + N° + IDENTITY --}}
                                    <div class="flex items-center gap-3 min-w-0 xl:w-[360px] shrink-0">
                                        <button type="button" wire:click="toggleSelectStudent({{ $student->id }})"
                                            class="shrink-0 h-9 w-9 rounded-xl border flex items-center justify-center transition-all
                                                {{ in_array($student->id, $selectedStudents, true)
                                                    ? 'bg-violet-600 border-violet-500 text-white'
                                                    : 'bg-[#0b0f19] border-white/15 text-slate-500 hover:border-violet-500/40 hover:text-violet-300' }}"
                                            title="{{ in_array($student->id, $selectedStudents, true) ? 'Désélectionner' : 'Sélectionner' }}">
                                            @if (in_array($student->id, $selectedStudents, true))
                                                <x-lucide-check class="w-4 h-4" />
                                            @else
                                                <span
                                                    class="w-3.5 h-3.5 rounded border border-current opacity-60"></span>
                                            @endif
                                        </button>

                                        <div class="flex items-start pt-1">
                                            <span
                                                class="inline-flex items-center justify-center px-2 h-9 rounded-xl bg-violet-500/15 border border-violet-500/25 text-violet-300 text-xs font-bold tabular-nums">
                                                N° {{ __zero($orderNumber) }}
                                            </span>
                                        </div>

                                        <a href="{{ route('tenant.student.profil', ['student_uuid' => $student->uuid]) }}"
                                            class="flex gap-3 min-w-0 flex-1 group">
                                            <img src="{{ $student->profil_photo_url() }}" alt="photo de profil"
                                                class="h-11 w-11 rounded-2xl object-cover ring-2 ring-white/10 group-hover:ring-violet-500/40 transition-all shrink-0">
                                            <div class="min-w-0">
                                                <h3
                                                    class="font-semibold text-slate-300 group-hover:text-violet-300 transition-colors break-normal group-hover:underline underline-offset-2">
                                                    {{ $student->getFullName() }}
                                                </h3>
                                                @if ($student->email)
                                                    <p
                                                        class="mt-1 text-xs text-slate-400 flex items-center gap-1.5 truncate">
                                                        <x-lucide-mail class="w-3.5 h-3.5 shrink-0 text-slate-500" />
                                                        {{ $student->email }}
                                                    </p>
                                                @endif
                                                @if ($student->contacts)
                                                    <p
                                                        class="mt-0.5 text-xs text-slate-400 flex items-center gap-1.5 truncate">
                                                        <x-lucide-phone class="w-3.5 h-3.5 shrink-0 text-slate-500" />
                                                        {{ $student->contacts }}
                                                    </p>
                                                @endif
                                            </div>
                                        </a>
                                        @hasrole('directeur')
                                            @php
                                                $gender = $student->gender;
                                            @endphp
                                            <div class="inline-flex" wire:key='gender-toggler-{{ $student->id }}'>
                                                <div>
                                                    @if ($gender)
                                                        {{-- Genre déjà défini : bouton de bascule --}}
                                                        <button
                                                            title="{{ $gender === 'M' ? 'Changer le sexe en féminin' : 'Changer le sexe en masculin' }}"
                                                            wire:click="{{ $gender === 'M' ? 'toFemale(' . $student->id . ')' : 'toMale(' . $student->id . ')' }}"
                                                            wire:loading.attr="disabled"
                                                            wire:target="toMale({{ $student->id }}), toFemale({{ $student->id }})"
                                                            class="h-7 px-3 rounded-lg text-xs font-medium flex items-center justify-center gap-1.5 transition-all disabled:opacity-50 text-black bg-green-500/60 hover:bg-green-500/90 border border-green-500/20">
                                                            <span wire:loading.remove
                                                                wire:target="toMale({{ $student->id }}), toFemale({{ $student->id }})"
                                                                class="inline-flex items-center gap-1.5">
                                                                @if ($gender === 'M')
                                                                    <x-lucide-arrow-right class="w-3.5 h-3.5" />
                                                                    <span>F</span>
                                                                @else
                                                                    <x-lucide-arrow-right class="w-3.5 h-3.5" />
                                                                    <span>M</span>
                                                                @endif
                                                            </span>

                                                            <span wire:loading
                                                                wire:target="toMale({{ $student->id }}), toFemale({{ $student->id }})">
                                                                <x-lucide-refresh-ccw class="w-3.5 h-3.5 animate-spin" />
                                                            </span>
                                                        </button>
                                                    @else
                                                        {{-- Genre non défini : deux boutons séparés --}}
                                                        <div class="inline-flex flex-col items-center gap-2">
                                                            <button title="Définir le sexe sur masculin"
                                                                wire:click="toMale({{ $student->id }})"
                                                                wire:loading.attr="disabled"
                                                                wire:target="toMale({{ $student->id }})"
                                                                class="h-7 px-3 rounded-lg text-xs font-medium flex items-center justify-center gap-1.5 transition-all disabled:opacity-50 text-black bg-lime-500/60 hover:bg-lime-500/90 border border-lime-500/20">
                                                                <span wire:loading.remove
                                                                    wire:target="toMale({{ $student->id }})"
                                                                    class="inline-flex items-center gap-1.5">
                                                                    <x-lucide-arrow-right class="w-3.5 h-3.5" />
                                                                    <span>M</span>
                                                                </span>
                                                                <span wire:loading
                                                                    wire:target="toMale({{ $student->id }})">
                                                                    <x-lucide-refresh-ccw
                                                                        class="w-3.5 h-3.5 animate-spin" />
                                                                </span>
                                                            </button>

                                                            <button title="Définir le sexe sur féminin"
                                                                wire:click="toFemale({{ $student->id }})"
                                                                wire:loading.attr="disabled"
                                                                wire:target="toFemale({{ $student->id }})"
                                                                class="h-7 px-3 rounded-lg text-xs font-medium flex items-center justify-center gap-1.5 transition-all disabled:opacity-50 text-black bg-sky-500/60 hover:bg-sky-500/90 border border-sky-500/20">
                                                                <span wire:loading.remove
                                                                    wire:target="toFemale({{ $student->id }})"
                                                                    class="inline-flex items-center gap-1.5">
                                                                    <x-lucide-arrow-right class="w-3.5 h-3.5" />
                                                                    <span>F</span>
                                                                </span>
                                                                <span wire:loading
                                                                    wire:target="toFemale({{ $student->id }})">
                                                                    <x-lucide-refresh-ccw
                                                                        class="w-3.5 h-3.5 animate-spin" />
                                                                </span>
                                                            </button>
                                                        </div>
                                                    @endif
                                                </div>
                                            </div>
                                        @endhasrole
                                    </div>

                                    {{-- CLASSE + STATUT --}}
                                    <div
                                        class="flex-1 min-w-0 border-t xl:border-t-0 xl:border-l border-white/5 pt-4 xl:pt-0 xl:pl-6 flex flex-wrap items-start gap-4">
                                        <div>
                                            <p class="text-[11px] uppercase tracking-wider text-slate-500 mb-1.5">
                                                Classe</p>
                                            @if ($student->currentClasse() && $student->currentClasse()->classe)
                                                @php $rel = $student->currentClasse()->classe; @endphp
                                                <a wire:navigate
                                                    href="{{ route('tenant.classe.profil', ['classe_slug' => $rel->slug]) }}"
                                                    class="inline-flex px-3 py-1.5 rounded-lg bg-emerald-500/10 border border-emerald-500/25 text-emerald-300 text-xs font-mono hover:bg-emerald-500/20 transition-all">
                                                    {{ $rel->code ?: $rel->name }}
                                                </a>
                                            @else
                                                <span class="text-xs text-slate-600 italic">
                                                    Pas de classe · {{ $this->activeYear?->slug }}
                                                </span>
                                            @endif
                                        </div>

                                        <div>
                                            <p class="text-[11px] uppercase tracking-wider text-slate-500 mb-1.5">
                                                Statut</p>
                                            <span
                                                class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-emerald-500/10 text-emerald-400 text-[11px] font-medium border border-emerald-500/20">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                                                Actif
                                            </span>
                                        </div>
                                    </div>

                                    {{-- ACTIONS --}}
                                    <div
                                        class="xl:w-[180px] shrink-0 border-t xl:border-t-0 xl:border-l border-white/5 pt-4 xl:pt-0 xl:pl-5 flex flex-col gap-2">
                                        <button
                                            wire:click="{{ $student->is_active ? 'desactivateStudent(' . $student->id . ')' : 'activateStudent(' . $student->id . ')' }}"
                                            wire:loading.attr="disabled"
                                            wire:target="activateStudent({{ $student->id }}), desactivateStudent({{ $student->id }})"
                                            class="h-9 px-3 rounded-lg text-xs font-medium flex items-center justify-center gap-1.5 transition-all disabled:opacity-50 hidden
                                                       {{ $student->is_active
                                                           ? 'bg-amber-500/10 hover:bg-amber-500/20 border border-amber-500/20 text-amber-300'
                                                           : 'bg-emerald-500/10 hover:bg-emerald-500/20 border border-emerald-500/20 text-emerald-300' }}">
                                            <span wire:loading.remove
                                                wire:target="activateStudent({{ $student->id }}), desactivateStudent({{ $student->id }})"
                                                class="inline-flex items-center gap-1.5">
                                                @if ($student->is_active)
                                                    <x-lucide-user-x class="w-3.5 h-3.5" /> Désactiver
                                                @else
                                                    <x-lucide-user-check class="w-3.5 h-3.5" /> Activer
                                                @endif
                                            </span>
                                            <span wire:loading
                                                wire:target="activateStudent({{ $student->id }}), desactivateStudent({{ $student->id }})">
                                                <x-lucide-refresh-ccw class="w-3.5 h-3.5 animate-spin" />
                                            </span>
                                        </button>

                                        <button
                                            wire:click="{{ $student->deleted_at ? 'restoreStudent(' . $student->id . ')' : 'deleteStudent(' . $student->id . ')' }}"
                                            wire:loading.attr="disabled"
                                            wire:target="deleteStudent({{ $student->id }}), restoreStudent({{ $student->id }})"
                                            class="h-9 px-3 rounded-lg text-xs font-medium flex items-center justify-center gap-1.5 transition-all disabled:opacity-50
                                                       {{ $student->deleted_at
                                                           ? 'bg-violet-500/10 hover:bg-violet-500/20 border border-violet-500/20 text-violet-300'
                                                           : 'bg-orange-700/40 hover:bg-orange-500/80 border border-orange-500/20 text-orange-300 hover:text-black' }}">
                                            <span wire:loading.remove
                                                wire:target="deleteStudent({{ $student->id }}), restoreStudent({{ $student->id }})"
                                                class="inline-flex items-center gap-1.5">
                                                @if ($student->deleted_at)
                                                    <x-lucide-recycle class="w-3.5 h-3.5" /> Restaurer
                                                @else
                                                    <x-lucide-trash class="w-3.5 h-3.5" /> Corbeille
                                                @endif
                                            </span>
                                            <span wire:loading
                                                wire:target="deleteStudent({{ $student->id }}), restoreStudent({{ $student->id }})">
                                                <x-lucide-refresh-ccw class="w-3.5 h-3.5 animate-spin" />
                                            </span>
                                        </button>

                                        <button wire:click="forceDeleteStudent({{ $student->id }})"
                                            wire:loading.attr="disabled"
                                            wire:target="forceDeleteStudent({{ $student->id }})"
                                            class="h-9 px-3 rounded-lg bg-red-500/60 hover:bg-red-500/80 hover:text-black border border-red-500/20 text-red-200 text-xs font-medium flex items-center justify-center gap-1.5 transition-all disabled:opacity-50">
                                            <span wire:loading.remove
                                                wire:target="forceDeleteStudent({{ $student->id }})"
                                                class="inline-flex items-center gap-1.5">
                                                <x-lucide-trash-2 class="w-3.5 h-3.5" /> Suppr. déf.
                                            </span>
                                            <span wire:loading wire:target="forceDeleteStudent({{ $student->id }})">
                                                <x-lucide-refresh-ccw class="w-3.5 h-3.5 animate-spin" />
                                            </span>
                                        </button>
                                    </div>

                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>

                {{-- Pagination --}}
                @if ($this->students->hasPages())
                    <div class="mt-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <p class="text-xs text-slate-500">
                            Affichage {{ $this->students->firstItem() }} à {{ $this->students->lastItem() }}
                            sur {{ $this->students->total() }} apprenants
                        </p>
                        <div class="flex items-center gap-1.5 flex-wrap">
                            @if (!$this->students->onFirstPage())
                                <button wire:click="previousPage" wire:loading.attr="disabled"
                                    wire:target="previousPage"
                                    class="h-9 px-3 rounded-lg bg-white/5 hover:bg-white/10 border border-white/10 text-xs text-slate-300 transition-all disabled:opacity-50">
                                    ← Précédent
                                </button>
                            @endif
                            @foreach ($this->students->getUrlRange(1, $this->students->lastPage()) as $page => $url)
                                <button @disabled($page === $this->students->currentPage()) wire:click="gotoPage({{ $page }})"
                                    class="h-9 min-w-[36px] px-2 rounded-lg text-xs font-medium transition-all
                                               {{ $page === $this->students->currentPage()
                                                   ? 'bg-violet-600 text-white'
                                                   : 'bg-white/5 hover:bg-white/10 border border-white/10 text-slate-300' }}">
                                    {{ $page }}
                                </button>
                            @endforeach
                            @if ($this->students->hasMorePages())
                                <button wire:click="nextPage" wire:loading.attr="disabled" wire:target="nextPage"
                                    class="h-9 px-3 rounded-lg bg-white/5 hover:bg-white/10 border border-white/10 text-xs text-slate-300 transition-all disabled:opacity-50">
                                    Suivant →
                                </button>
                            @endif
                        </div>
                    </div>
                @endif
            @else
                <div class="rounded-2xl bg-[#121826] border border-white/5 py-20 text-center">
                    <span class="text-4xl mb-4 block">🎓</span>
                    <p class="text-slate-500 text-sm mb-4">Aucune donnée trouvée</p>
                    @if ($search || $gender || $serial_id || $status || $classe_id || $promotion_id || $filiar_id)
                        <button wire:click="clearFilters"
                            class="h-9 px-4 rounded-lg bg-white/5 hover:bg-white/10 border border-white/10 text-sm text-slate-300 transition-all">
                            Réinitialiser les filtres
                        </button>
                    @endif
                </div>
            @endif
        </section>

    </div>
</div>


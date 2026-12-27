<div class="mx-auto max-w-6xl space-y-5 p-3 sm:p-5">

    {{-- ===================== HEADER COMPACT ===================== --}}
    <div class="relative overflow-hidden rounded-2xl border border-slate-700/80 bg-slate-900/90">
        <div class="absolute inset-0 bg-gradient-to-br from-indigo-600/10 via-transparent to-violet-600/10"></div>

        <div class="relative flex flex-col gap-4 p-4 sm:flex-row sm:items-center sm:justify-between sm:p-5">
            <div class="flex items-center gap-3.5">
                <div
                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-indigo-500/20 text-indigo-300">
                    <x-lucide-user-round-plus class="h-5 w-5" />
                </div>
                <div>
                    <h1 class="text-base font-semibold text-white sm:text-lg">Migrations enseignants</h1>
                    <p class="text-xs text-slate-400">Ajout manuel ou import Excel</p>
                </div>
            </div>

            <a href="{{ route('tenant.teachers.crud.tasks') }}"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-slate-800 px-4 py-2.5 text-sm font-medium text-slate-200 ring-1 ring-slate-700 transition hover:bg-slate-700 hover:text-white">
                <x-lucide-activity class="h-4 w-4" />
                Statut des migrations
            </a>
        </div>
    </div>

    {{-- ===================== TOGGLE + COMPTEUR ===================== --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <button wire:click="toggleImportMode"
            class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold transition active:scale-95
                       {{ $showImportMode
                           ? 'bg-slate-800 text-slate-300 ring-1 ring-slate-700 hover:bg-slate-700'
                           : 'bg-emerald-600 text-white hover:bg-emerald-500' }}">
            <span wire:loading.remove wire:target="toggleImportMode" class="flex items-center gap-2">
                @if ($showImportMode)
                    <x-lucide-pen-line class="h-4 w-4" />
                    Saisie manuelle
                @else
                    <x-lucide-file-spreadsheet class="h-4 w-4" />
                    Import Excel
                @endif
            </span>
            <span wire:loading wire:target="toggleImportMode" class="flex items-center gap-2">
                <x-lucide-loader-2 class="h-4 w-4 animate-spin" />
                ...
            </span>
        </button>

        @if (count($this->teachers))
            <div class="flex items-center gap-2">
                <a href="#inserts-teachers"
                    class="inline-flex items-center gap-1.5 rounded-lg bg-amber-500/15 px-3 py-1.5 text-xs font-medium text-amber-300 ring-1 ring-amber-500/30">
                    <x-lucide-database class="h-3.5 w-3.5" />
                    {{ count($this->teachers) }} en attente
                </a>
                <button wire:click="clearAddedData"
                    class="inline-flex items-center gap-1.5 rounded-lg bg-rose-600/90 px-3 py-1.5 text-xs font-medium text-white transition hover:bg-rose-500">
                    <span wire:loading.remove wire:target="clearAddedData" class="flex items-center gap-1.5">
                        <x-lucide-trash-2 class="h-3.5 w-3.5" />
                        Vider
                    </span>
                    <span wire:loading wire:target="clearAddedData">
                        <x-lucide-loader-2 class="h-3.5 w-3.5 animate-spin" />
                    </span>
                </button>
            </div>
        @endif
    </div>

    {{-- ===================== LOADING ===================== --}}
    <div wire:loading wire:target="toggleImportMode" class="flex flex-col items-center gap-3 py-16">
        <x-lucide-loader-2 class="h-10 w-10 animate-spin text-violet-400" />
        <p class="text-sm text-slate-400">Changement de mode...</p>
    </div>

    <div wire:loading.remove wire:target="toggleImportMode" class="space-y-5">

        {{-- ===================== MODE IMPORT ===================== --}}
        @if ($showImportMode)
            <div class="rounded-2xl border border-slate-700/80 bg-slate-900/80 p-4 sm:p-5">
                <div class="mb-4 flex items-center gap-3">
                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-violet-500/20 text-violet-300">
                        <x-lucide-file-up class="h-4.5 w-4.5" />
                    </div>
                    <div>
                        <h3 class="text-sm font-semibold text-white">Import Excel</h3>
                        <p class="text-xs text-slate-400">Fichier .xlsx / .xls</p>
                    </div>
                </div>

                <div class="mb-4 rounded-xl bg-slate-950/60 px-3.5 py-2.5 text-xs text-slate-400">
                    Colonnes attendues : <span class="font-trebuchet text-violet-300">Nom | Prénoms | Email</span>
                    <span class="text-slate-500"> (ordre libre)</span>
                </div>

                <input type="file" wire:model="excelFile" accept=".xlsx,.xls"
                    class="block w-full cursor-pointer rounded-xl border border-dashed border-slate-600 bg-slate-950/50 p-3 text-xs text-slate-400
                              file:mr-4 file:rounded-lg file:border-0 file:bg-violet-600 file:px-4 file:py-2 file:text-xs file:font-semibold file:text-white
                              hover:border-violet-500/50 hover:file:bg-violet-500" />

                <div wire:loading wire:target="excelFile"
                    class="mt-4 flex items-center justify-center gap-2 text-sm text-violet-300">
                    <x-lucide-loader-2 class="h-4 w-4 animate-spin" />
                    Lecture du fichier...
                </div>

                @if (!empty($importErrors))
                    <div class="mt-4 space-y-1.5">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-rose-400">Lignes ignorées</p>
                        @foreach ($importErrors as $err)
                            <div class="rounded-lg bg-rose-500/10 px-3 py-2 text-xs text-rose-300">
                                {{ $err }}
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- ===================== MODE MANUEL (FORMULAIRE COMPACT) ===================== --}}
        @else
            <div class="space-y-4">

                <div
                    class="flex items-start gap-2.5 rounded-xl border border-violet-500/25 bg-violet-500/10 px-3.5 py-3 text-xs text-violet-100/90">
                    <x-lucide-info class="mt-0.5 h-4 w-4 shrink-0 text-violet-300" />
                    <p>
                        Remplissez puis <strong class="text-white">Ajouter</strong>.
                        Quand vous avez terminé → <strong class="text-white">Terminer</strong>.
                    </p>
                </div>

                {{-- Carte Infos personnelles --}}
                <div class="rounded-2xl border border-slate-700/80 bg-slate-900/80 p-4 sm:p-5">
                    <div class="mb-4 flex items-center gap-2.5">
                        <div
                            class="flex h-8 w-8 items-center justify-center rounded-lg bg-violet-500/20 text-violet-300">
                            <x-lucide-user class="h-4 w-4" />
                        </div>
                        <h3 class="text-sm font-semibold text-white">Informations personnelles</h3>
                    </div>

                    <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2 lg:grid-cols-3">
                        {{-- Nom --}}
                        <div>
                            <label for="name" class="mb-1.5 block text-xs font-medium text-slate-400">
                                Nom <span class="text-rose-400">*</span>
                            </label>
                            <input wire:model.live="name" type="text" id="name"
                                class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2.5 text-sm text-white placeholder-slate-500
                                          focus:border-violet-500 focus:outline-none focus:ring-2 focus:ring-violet-500/20"
                                placeholder="Nom">
                            @error('name')
                                <p class="mt-1 flex items-center gap-1 text-xs text-rose-400">
                                    <x-lucide-alert-circle class="h-3.5 w-3.5" /> {{ $message }}
                                </p>
                            @enderror
                        </div>

                        {{-- Prénoms --}}
                        <div>
                            <label for="prenames" class="mb-1.5 block text-xs font-medium text-slate-400">
                                Prénoms <span class="text-rose-400">*</span>
                            </label>
                            <input wire:model.live="prenames" type="text" id="prenames"
                                class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2.5 text-sm text-white placeholder-slate-500
                                          focus:border-violet-500 focus:outline-none focus:ring-2 focus:ring-violet-500/20"
                                placeholder="Prénoms">
                            @error('prenames')
                                <p class="mt-1 flex items-center gap-1 text-xs text-rose-400">
                                    <x-lucide-alert-circle class="h-3.5 w-3.5" /> {{ $message }}
                                </p>
                            @enderror
                        </div>

                        {{-- Email --}}
                        <div class="sm:col-span-2 lg:col-span-1">
                            <label for="email" class="mb-1.5 block text-xs font-medium text-slate-400">
                                Email <span class="text-rose-400">*</span>
                            </label>
                            <input wire:model.live="email" type="email" id="email"
                                class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2.5 text-sm text-white placeholder-slate-500
                                          focus:border-violet-500 focus:outline-none focus:ring-2 focus:ring-violet-500/20"
                                placeholder="email@exemple.com">
                            @error('email')
                                <p class="mt-1 flex items-center gap-1 text-xs text-rose-400">
                                    <x-lucide-alert-circle class="h-3.5 w-3.5" /> {{ $message }}
                                </p>
                            @enderror
                        </div>

                        {{-- Contact --}}
                        <div>
                            <label for="contacts" class="mb-1.5 block text-xs font-medium text-slate-400">
                                Contact <span class="text-rose-400">*</span>
                            </label>
                            <input wire:model.live="contacts" type="text" id="contacts"
                                class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2.5 text-sm text-white placeholder-slate-500
                                          focus:border-violet-500 focus:outline-none focus:ring-2 focus:ring-violet-500/20"
                                placeholder="01 61 77 77 77">
                            @error('contacts')
                                <p class="mt-1 flex items-center gap-1 text-xs text-rose-400">
                                    <x-lucide-alert-circle class="h-3.5 w-3.5" /> {{ $message }}
                                </p>
                            @enderror
                        </div>

                        {{-- Date naissance --}}
                        <div>
                            <label for="birth_date" class="mb-1.5 block text-xs font-medium text-slate-400">
                                Date de naissance <span class="text-rose-400">*</span>
                            </label>
                            <input wire:model.live="birth_date" type="date" id="birth_date"
                                class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2.5 text-sm text-white
                                          focus:border-violet-500 focus:outline-none focus:ring-2 focus:ring-violet-500/20">
                            @error('birth_date')
                                <p class="mt-1 flex items-center gap-1 text-xs text-rose-400">
                                    <x-lucide-alert-circle class="h-3.5 w-3.5" /> {{ $message }}
                                </p>
                            @enderror
                        </div>

                        {{-- Genre --}}
                        <div>
                            <label for="gender" class="mb-1.5 block text-xs font-medium text-slate-400">
                                Genre <span class="text-rose-400">*</span>
                            </label>
                            <select wire:model.live="gender" id="gender"
                                class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2.5 text-sm text-white
                                           focus:border-violet-500 focus:outline-none focus:ring-2 focus:ring-violet-500/20">
                                <option value="">Sélectionnez</option>
                                @foreach ($this->genders as $gk => $g)
                                    <option value="{{ $gk }}">{{ $g }}</option>
                                @endforeach
                            </select>
                            @error('gender')
                                <p class="mt-1 flex items-center gap-1 text-xs text-rose-400">
                                    <x-lucide-alert-circle class="h-3.5 w-3.5" /> {{ $message }}
                                </p>
                            @enderror
                        </div>

                        {{-- Fonction --}}
                        <div class="sm:col-span-2 lg:col-span-3">
                            <label for="job_name" class="mb-1.5 block text-xs font-medium text-slate-400">
                                Fonction
                            </label>
                            <input wire:model.live="job_name" type="text" id="job_name"
                                class="w-full max-w-md rounded-lg border border-slate-700 bg-slate-950 px-3 py-2.5 text-sm text-white placeholder-slate-500
                                          focus:border-violet-500 focus:outline-none focus:ring-2 focus:ring-violet-500/20"
                                placeholder="Ex: Enseignant de Mathématiques">
                            @error('job_name')
                                <p class="mt-1 flex items-center gap-1 text-xs text-rose-400">
                                    <x-lucide-alert-circle class="h-3.5 w-3.5" /> {{ $message }}
                                </p>
                            @enderror
                        </div>
                    </div>
                </div>

                {{-- Carte Adresse --}}
                <div class="rounded-2xl border border-slate-700/80 bg-slate-900/80 p-4 sm:p-5">
                    <div class="mb-4 flex items-center gap-2.5">
                        <div
                            class="flex h-8 w-8 items-center justify-center rounded-lg bg-fuchsia-500/20 text-fuchsia-300">
                            <x-lucide-map-pin class="h-4 w-4" />
                        </div>
                        <h3 class="text-sm font-semibold text-white">Adresse</h3>
                    </div>

                    <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-3">
                        {{-- Pays --}}
                        <div>
                            <label for="country" class="mb-1.5 block text-xs font-medium text-slate-400">
                                Pays <span class="text-rose-400">*</span>
                            </label>
                            <select wire:model.live="country" id="country"
                                class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2.5 text-sm text-white
                                           focus:border-fuchsia-500 focus:outline-none focus:ring-2 focus:ring-fuchsia-500/20">
                                <option value="">Pays</option>
                                @foreach ($this->countries as $ck => $ctn)
                                    <option value="{{ $ctn }}">{{ $ctn }}</option>
                                @endforeach
                            </select>
                            @error('country')
                                <p class="mt-1 flex items-center gap-1 text-xs text-rose-400">
                                    <x-lucide-alert-circle class="h-3.5 w-3.5" /> {{ $message }}
                                </p>
                            @enderror
                        </div>

                        {{-- Département --}}
                        <div>
                            <label for="department" class="mb-1.5 block text-xs font-medium text-slate-400">
                                Département <span class="text-rose-400">*</span>
                            </label>
                            <select wire:model.live="department" id="department"
                                class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2.5 text-sm text-white
                                           focus:border-fuchsia-500 focus:outline-none focus:ring-2 focus:ring-fuchsia-500/20">
                                <option value="">Département</option>
                                @foreach ($this->departments as $dk => $dn)
                                    <option value="{{ $dn }}">{{ $dn }}</option>
                                @endforeach
                            </select>
                            @error('department')
                                <p class="mt-1 flex items-center gap-1 text-xs text-rose-400">
                                    <x-lucide-alert-circle class="h-3.5 w-3.5" /> {{ $message }}
                                </p>
                            @enderror
                        </div>

                        {{-- Ville --}}
                        <div>
                            <div wire:loading wire:target="department"
                                class="flex h-[42px] items-center gap-2 text-xs text-slate-400">
                                <x-lucide-loader-2 class="h-4 w-4 animate-spin" />
                                Chargement...
                            </div>

                            @if ($department)
                                <div wire:loading.remove wire:target="department">
                                    <label for="city" class="mb-1.5 block text-xs font-medium text-slate-400">
                                        Ville <span class="text-rose-400">*</span>
                                    </label>
                                    <select wire:model.live="city" id="city"
                                        class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2.5 text-sm text-white
                                                   focus:border-fuchsia-500 focus:outline-none focus:ring-2 focus:ring-fuchsia-500/20">
                                        <option value="">Ville</option>
                                        @foreach ($cities as $ck => $cn)
                                            <option value="{{ $cn }}">{{ $cn }}</option>
                                        @endforeach
                                    </select>
                                    @error('city')
                                        <p class="mt-1 flex items-center gap-1 text-xs text-rose-400">
                                            <x-lucide-alert-circle class="h-3.5 w-3.5" /> {{ $message }}
                                        </p>
                                    @enderror
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Bouton Ajouter --}}
                <button type="button" wire:click="{{ $editingUuid ? 'updateTeacher' : 'addTeacher' }}"
                    wire:loading.attr="disabled"
                    class="flex w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-violet-600 to-fuchsia-600 py-3 text-sm font-semibold text-white transition hover:from-violet-500 hover:to-fuchsia-500 active:scale-[0.98] disabled:opacity-70 sm:w-auto sm:min-w-[220px] sm:px-8">
                    <span wire:loading.remove wire:target="updateTeacher,addTeacher" class="flex items-center gap-2">
                        <x-lucide-user-plus class="h-4 w-4" />
                        {{ $editingUuid ? 'Mettre à jour' : 'Ajouter l\'enseignant' }}
                    </span>
                    <span wire:loading.flex wire:target="updateTeacher,addTeacher" class="items-center gap-2">
                        <x-lucide-loader-2 class="h-4 w-4 animate-spin" />
                        Traitement...
                    </span>
                </button>
            </div>
        @endif
    </div>

    {{-- ===================== LISTE DES ENSEIGNANTS ===================== --}}
    <div id="inserts-teachers">
        @if (count($this->teachers))
            <div class="overflow-hidden rounded-2xl border border-slate-700/80 bg-slate-900/80">

                {{-- Header liste --}}
                <div
                    class="flex flex-col gap-3 border-b border-slate-800 px-4 py-3.5 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                    <div class="flex items-center gap-2.5">
                        <div
                            class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-500/15 text-emerald-300">
                            <x-lucide-users class="h-4 w-4" />
                        </div>
                        <div>
                            <h4 class="text-sm font-semibold text-white">Enseignants ajoutés</h4>
                            <p class="text-xs text-slate-400">{{ count($this->teachers) }} enregistrement(s)</p>
                        </div>
                    </div>

                    <div class="flex gap-2">
                        <button wire:click="finish" wire:loading.attr="disabled"
                            class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-emerald-500 active:scale-95">
                            <span wire:loading.remove wire:target="finish" class="flex items-center gap-1.5">
                                <x-lucide-send class="h-3.5 w-3.5" />
                                Terminer
                            </span>
                            <span wire:loading wire:target="finish">
                                <x-lucide-loader-2 class="h-3.5 w-3.5 animate-spin" />
                            </span>
                        </button>
                        <button wire:click="clearAddedData"
                            class="inline-flex items-center gap-1.5 rounded-lg bg-rose-600/90 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-rose-500 active:scale-95">
                            <span wire:loading.remove wire:target="clearAddedData" class="flex items-center gap-1.5">
                                <x-lucide-trash-2 class="h-3.5 w-3.5" />
                                Vider
                            </span>
                            <span wire:loading wire:target="clearAddedData">
                                <x-lucide-loader-2 class="h-3.5 w-3.5 animate-spin" />
                            </span>
                        </button>
                    </div>
                </div>

                {{-- ===== VERSION DESKTOP (TABLE) ===== --}}
                <div class="hidden overflow-x-auto md:block">
                    <table class="w-full text-sm">
                        <thead>
                            <tr
                                class="border-b border-slate-800 text-left text-xs uppercase tracking-wider text-slate-500">
                                <th class="px-5 py-3 font-medium">#</th>
                                <th class="px-5 py-3 font-medium">Enseignant</th>
                                <th class="px-5 py-3 font-medium">Email</th>
                                <th class="px-5 py-3 font-medium">Contact</th>
                                <th class="px-5 py-3 font-medium">Naissance</th>
                                <th class="px-5 py-3 text-right font-medium">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800/80">
                            @foreach ($this->teachers as $teacher)
                                <tr wire:key="{{ $teacher['uuid'] }}" class="hover:bg-slate-800/40">
                                    <td class="px-5 py-3.5 font-trebuchet text-xs text-slate-500">
                                        {{ $loop->iteration }}
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <div class="font-medium text-slate-300">{{ $teacher['name'] }}
                                            {{ $teacher['prenames'] }}</div>
                                        <div class="mt-0.5 flex items-center gap-2 text-xs text-slate-500">
                                            <span
                                                class="rounded bg-amber-500/15 px-1.5 py-0.5 text-amber-300">{{ $teacher['gender'] }}</span>
                                            @if (!empty($teacher['job_name']))
                                                <span>{{ $teacher['job_name'] }}</span>
                                            @endif
                                        </div>
                                        <div class="mt-0.5 text-xs text-slate-500">
                                            {{ $teacher['city'] }} · {{ $teacher['department'] }}
                                        </div>
                                    </td>
                                    <td class="px-5 py-3.5 text-slate-300">{{ $teacher['email'] }}</td>
                                    <td class="px-5 py-3.5 font-trebuchet text-slate-300">{{ $teacher['contacts'] }}
                                    </td>
                                    <td class="px-5 py-3.5 text-slate-300">{{ $teacher['birth_date'] }}</td>
                                    <td class="px-5 py-3.5">
                                        <div class="flex justify-end gap-1.5">
                                            <button title="Modifier les informations"
                                                wire:click="editTeacher('{{ $teacher['uuid'] }}')"
                                                wire:loading.attr="disabled"
                                                class="inline-flex items-center gap-1 rounded-lg bg-sky-500/15 px-2.5 py-1.5 text-xs font-medium text-sky-300 ring-1 ring-sky-500/30 transition hover:bg-sky-500 hover:text-black">
                                                <span wire:loading.remove
                                                    wire:target="editTeacher('{{ $teacher['uuid'] }}')">
                                                    <x-lucide-pen class="h-3.5 w-3.5" />
                                                </span>
                                                <span wire:loading
                                                    wire:target="editTeacher('{{ $teacher['uuid'] }}')">
                                                    <x-lucide-loader-2 class="h-3.5 w-3.5 animate-spin" />
                                                </span>
                                            </button>
                                            <button title="Supprimer cette donnée"
                                                wire:click="deleteTeacher('{{ $teacher['uuid'] }}')"
                                                wire:loading.attr="disabled"
                                                class="inline-flex items-center gap-1 rounded-lg bg-rose-500/15 px-2.5 py-1.5 text-xs font-medium text-rose-300 ring-1 ring-rose-500/30 transition hover:bg-rose-500 hover:text-black">
                                                <span wire:loading.remove
                                                    wire:target="deleteTeacher('{{ $teacher['uuid'] }}')">
                                                    <x-lucide-trash-2 class="h-3.5 w-3.5" />
                                                </span>
                                                <span wire:loading
                                                    wire:target="deleteTeacher('{{ $teacher['uuid'] }}')">
                                                    <x-lucide-loader-2 class="h-3.5 w-3.5 animate-spin" />
                                                </span>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- ===== VERSION MOBILE (CARDS) ===== --}}
                <div class="space-y-3 p-3 md:hidden">
                    @foreach ($this->teachers as $teacher)
                        <div wire:key="mobile-{{ $teacher['uuid'] }}"
                            class="rounded-xl border border-slate-700/70 bg-slate-950/60 p-3.5">

                            {{-- En-tête card --}}
                            <div class="mb-3 flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <span
                                            class="flex h-6 w-6 shrink-0 items-center justify-center rounded-md bg-slate-800 text-[11px] font-trebuchet text-slate-400">
                                            {{ $loop->iteration }}
                                        </span>
                                        <h5 class="break-normal font-medium text-white">
                                            {{ $teacher['name'] }} {{ $teacher['prenames'] }}
                                        </h5>
                                    </div>
                                    <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                                        <span class="rounded bg-amber-500/15 px-1.5 py-0.5 text-[11px] text-amber-300">
                                            {{ $teacher['gender'] }}
                                        </span>
                                        @if (!empty($teacher['job_name']))
                                            <span class="text-[11px] text-slate-400">{{ $teacher['job_name'] }}</span>
                                        @endif
                                    </div>
                                </div>

                                <div class="flex shrink-0 gap-1.5">
                                    <button title="Modifier les informations"
                                        wire:click="editTeacher('{{ $teacher['uuid'] }}')"
                                        wire:loading.attr="disabled"
                                        class="flex h-8 w-8 items-center justify-center rounded-lg bg-sky-500/15 text-sky-300 ring-1 ring-sky-500/30 hover:bg-indigo-600 hover:text-black">
                                        <span wire:loading.remove wire:target="editTeacher('{{ $teacher['uuid'] }}')">
                                            <x-lucide-pen class="h-3.5 w-3.5" />
                                        </span>
                                        <span wire:loading wire:target="editTeacher('{{ $teacher['uuid'] }}')">
                                            <x-lucide-loader-2 class="h-3.5 w-3.5 animate-spin" />
                                        </span>
                                    </button>
                                    <button title="Supprimer cette donnée"
                                        wire:click="deleteTeacher('{{ $teacher['uuid'] }}')"
                                        wire:loading.attr="disabled"
                                        class="flex h-8 w-8 items-center justify-center rounded-lg bg-rose-500/15 text-rose-300 ring-1 ring-rose-500/30 hover:bg-rose-500 hover:text-black">
                                        <span wire:loading.remove
                                            wire:target="deleteTeacher('{{ $teacher['uuid'] }}')">
                                            <x-lucide-trash-2 class="h-3.5 w-3.5" />
                                        </span>
                                        <span wire:loading wire:target="deleteTeacher('{{ $teacher['uuid'] }}')">
                                            <x-lucide-loader-2 class="h-3.5 w-3.5 animate-spin" />
                                        </span>
                                    </button>
                                </div>
                            </div>

                            {{-- Infos --}}
                            <div class="space-y-1.5 text-xs">
                                <div class="flex items-center gap-2 text-slate-300">
                                    <x-lucide-mail class="h-3.5 w-3.5 shrink-0 text-slate-500" />
                                    <span class="break-normal">{{ $teacher['email'] }}</span>
                                </div>
                                <div class="flex items-center gap-2 text-slate-300">
                                    <x-lucide-phone class="h-3.5 w-3.5 shrink-0 text-slate-500" />
                                    <span class="font-trebuchet">{{ $teacher['contacts'] }}</span>
                                </div>
                                <div class="flex items-center gap-2 text-slate-300">
                                    <x-lucide-calendar class="h-3.5 w-3.5 shrink-0 text-slate-500" />
                                    <span>{{ $teacher['birth_date'] }}</span>
                                </div>
                                <div class="flex items-center gap-2 text-slate-400">
                                    <x-lucide-map-pin class="h-3.5 w-3.5 shrink-0 text-slate-500" />
                                    <span>{{ $teacher['city'] }} · {{ $teacher['department'] }} ·
                                        {{ $teacher['country'] }}</span>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- Footer --}}
                <div class="border-t border-slate-800 p-4">
                    <button wire:click="finish" wire:loading.attr="disabled"
                        class="flex w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 py-3 text-sm font-semibold text-white transition hover:from-emerald-500 hover:to-teal-500 active:scale-[0.98]">
                        <span wire:loading.remove wire:target="finish" class="flex items-center gap-2">
                            <x-lucide-send class="h-4 w-4" />
                            Terminer & Lancer la migration
                        </span>
                        <span wire:loading.flex wire:target="finish" class="items-center gap-2">
                            <x-lucide-loader-2 class="h-4 w-4 animate-spin" />
                            Traitement...
                        </span>
                    </button>
                </div>
            </div>
        @endif
    </div>
</div>


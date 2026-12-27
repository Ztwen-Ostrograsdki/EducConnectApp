{{--
    Espace de saisie des notes, commun à l'enseignant et au directeur.
    Inclus depuis chaque blade avec : @include('livewire.tenants.shared.marks-workspace', ['c' => $this])
    $c = le composant Livewire (propriétés publiques et computed uniquement).
--}}
@php
    $subject = $c->subject;
@endphp

@if (!$c->period)

    {{-- Saisie indisponible (aucune période ouverte) --}}
    <div class="rounded-2xl border border-white/[0.06] bg-white/[0.02] py-16 text-center">
        <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-amber-500/10 mb-4">
            <x-lucide-lock class="w-7 h-7 text-amber-400" />
        </div>
        <p class="text-amber-400 font-medium mb-1">Saisie temporairement indisponible</p>
        <p class="text-sm text-slate-500 mb-6 max-w-md mx-auto">
            Veuillez vous rapprocher de l’administration pour plus de détails.
        </p>
        <x-marks.button click="reloaddata" tone="amber" icon="refresh-cw" size="lg">Recharger</x-marks.button>
    </div>
@else
    @php
        $isConduite = (bool) $subject->isConduite();
        $newSystem = (bool) $c->classe->is_new_system;
        $devoirTypes = $c->devoirTypes;
        $labels = $c->devoirLabels;
        $periodName = $c->activeYear->periodLabel();

        [$devoirHeading, $devoirHint] = match (true) {
            $isConduite => ['Conduite', 'Une seule note'],
            $newSystem => ['Examen · Rattrap.', 'examen puis rattrapage, séparées par -'],
            default => ['Devoirs', 'max ' . count($devoirTypes) . ' · séparées par -'],
        };

        $inputClass =
            'w-full h-9 rounded-lg bg-[#070a12] border border-white/[0.08] px-2.5 text-sm font-mono text-slate-200 tracking-wide placeholder:text-slate-600 focus:border-indigo-500/50 focus:ring-1 focus:ring-indigo-500/20 outline-none transition-all disabled:opacity-40 disabled:cursor-not-allowed';

        $expectedColumns = [
            ['Matricule', ' — ou EducMaster, ou Nom et Prénoms'],
            $newSystem
                ? ['Interro 1–4 ou CCF 1 et CCF 2', ' — notes /20 (facultatives)']
                : ['Interro 1–4', ' — notes /20 (facultatives)'],
            [$labels['devoir1'] . ', ' . $labels['devoir2'], ' — notes /20 (facultatives)'],
        ];
    @endphp

    {{-- ───────── Barre d'outils ───────── --}}
    <section class="rounded-2xl border border-white/[0.06] bg-white/[0.02] p-3 sm:p-4">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">

            <div class="flex flex-wrap items-center gap-3">

                @unless ($isConduite)
                    <div class="relative flex rounded-xl border border-white/[0.08] bg-[#070a12] p-1">
                        <div class="absolute top-1 bottom-1 w-[calc(50%-2px)] rounded-lg bg-indigo-500 shadow-lg shadow-indigo-500/30 transition-transform duration-300 ease-out"
                            style="transform: translateX({{ $c->mode === 'excel' ? '100%' : '0' }}); left: 2px;">
                        </div>
                        @foreach (['manual' => 'Saisie manuelle', 'excel' => 'Import Excel'] as $key => $text)
                            <button type="button" wire:click="switchMode('{{ $key }}')"
                                class="relative z-10 h-9 px-4 text-sm font-medium transition-colors duration-300 {{ $c->mode === $key ? 'text-white' : 'text-slate-500 hover:text-slate-300' }}">
                                {{ $text }}
                            </button>
                        @endforeach
                    </div>
                @endunless

                <select wire:model.live="period"
                    class="h-10 rounded-xl bg-[#070a12] border border-white/[0.08] px-3 text-sm text-slate-300 font-mono uppercase focus:border-indigo-500/50 focus:outline-none transition">
                    @foreach ($c->periodOptions as $index => $text)
                        <option value="{{ $index }}">{{ $text }}</option>
                    @endforeach
                </select>

                <x-lucide-loader-2 wire:loading wire:target="period" class="w-4 h-4 text-indigo-400 animate-spin" />
            </div>

            <div x-data x-show="$wire.mode === 'manual'" x-cloak x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 -translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
                class="flex flex-wrap gap-2">
                <x-marks.button click="validateAllMarks" icon="check-check" tone="emerald">Valider tout</x-marks.button>
                <x-marks.button click="resetAllInputs" icon="rotate-ccw" tone="amber">Réinitialiser</x-marks.button>
            </div>
        </div>
    </section>

    {{-- ───────── Carte principale ───────── --}}
    <section class="rounded-2xl border border-white/[0.06] bg-white/[0.02] overflow-hidden">

        <div class="px-5 sm:px-6 py-4 border-b border-white/[0.05]">
            <h2 class="text-base sm:text-lg font-semibold text-white">
                Saisie des notes
                <span class="text-amber-400 font-mono">{{ $subject->code }}</span>
                <span class="text-slate-500 font-normal">·</span>
                <span class="text-sky-400 font-mono text-sm">{{ $periodName }} {{ $c->period }}</span>
            </h2>
            <p class="mt-1 text-sm text-slate-500">
                {{ $c->mode === 'manual' ? 'Ajoutez rapidement les notes des apprenants par saisie.' : 'Chargez les notes depuis un fichier Excel.' }}
            </p>
        </div>

        {{-- Lignes / cellules ignorées lors du dernier import --}}
        @if (count($c->excelPreviewErrors))
            <div wire:transition
                class="mx-4 mt-4 rounded-xl border border-amber-500/25 bg-amber-500/10 p-4 text-amber-300 max-h-48 overflow-y-auto">
                <p class="text-sm font-medium mb-2">
                    {{ count($c->excelPreviewErrors) }} ligne(s)/cellule(s) ignorée(s) :
                </p>
                <ul class="list-disc list-inside space-y-1 text-xs text-amber-300/80">
                    @foreach ($c->excelPreviewErrors as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- ===== IMPORT EXCEL ===== --}}
        @unless ($isConduite)
            <div x-data x-show="$wire.mode === 'excel'" x-cloak x-transition:enter="transition ease-out duration-250"
                x-transition:enter-start="opacity-0 translate-x-3" x-transition:enter-end="opacity-100 translate-x-0"
                class="p-5 sm:p-6 space-y-5">

                <div class="rounded-xl border border-white/[0.06] bg-[#070a12]/80 p-5">
                    <p class="text-sm font-medium text-white mb-2">Format attendu</p>
                    <p class="text-xs text-slate-500 mb-3">La première ligne doit contenir les en-têtes (ordre libre) :</p>
                    <ul class="space-y-1.5 text-xs text-slate-400">
                        @foreach ($expectedColumns as [$title, $hint])
                            <li class="flex items-start gap-2">
                                <span class="w-1 h-1 rounded-full bg-indigo-400 mt-1.5 shrink-0"></span>
                                <span><span class="text-slate-200 font-medium">{{ $title }}</span>{{ $hint }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div class="flex flex-col sm:flex-row sm:items-center gap-3">
                    <input type="file" wire:model="excelFile" accept=".xlsx,.xls"
                        class="block w-full text-sm text-slate-400 file:h-10 file:px-4 file:rounded-xl file:border-0 file:bg-indigo-500 file:text-white file:text-sm file:font-medium file:mr-3 file:cursor-pointer bg-[#070a12] border border-white/[0.08] rounded-xl transition-colors" />

                    <x-lucide-loader-2 wire:loading wire:target="excelFile"
                        class="w-5 h-5 text-indigo-400 animate-spin shrink-0" />

                    <x-marks.button click="loadExcelFile" icon="upload" tone="solid" size="lg">Charger</x-marks.button>
                </div>

                @error('excelFile')
                    <p class="text-sm text-rose-400">{{ $message }}</p>
                @enderror
            </div>
        @endunless

        {{-- ===== SAISIE MANUELLE ===== --}}
        <div x-data x-show="$wire.mode === 'manual'" x-cloak x-transition:enter="transition ease-out duration-250"
            x-transition:enter-start="opacity-0 -translate-x-3" x-transition:enter-end="opacity-100 translate-x-0">

            <div class="overflow-x-auto" wire:loading.class="opacity-50" wire:target="period">
                <table class="w-full text-sm border-collapse" style="min-width: 700px;">
                    <thead>
                        <tr class="border-b border-white/[0.05] text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            <th class="sticky left-0 z-20 bg-[#0c101c] px-2 py-3 text-center w-10 min-w-[40px]">N°</th>
                            <th
                                class="sticky left-10 z-20 bg-[#0c101c] px-3 py-3 text-left w-[140px] min-w-[140px] max-w-[140px] sm:w-[180px] sm:min-w-[180px] sm:max-w-[180px] shadow-[3px_0_6px_-3px_rgba(0,0,0,0.5)]">
                                Apprenant
                            </th>
                            @unless ($isConduite)
                                <th class="px-3 py-3 text-center min-w-[150px]">
                                    Interros
                                    <span class="block font-normal normal-case text-slate-600 mt-0.5">max 4 · séparées par -</span>
                                </th>
                            @endunless
                            <th class="px-3 py-3 text-center min-w-[150px]">
                                {{ $devoirHeading }}
                                <span class="block font-normal normal-case text-slate-600 mt-0.5">{{ $devoirHint }}</span>
                            </th>
                            <th class="px-3 py-3 text-center min-w-[100px]">Actions</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-white/[0.04]">
                        @foreach ($c->students as $student)
                            @php
                                $pending = $c->pendingMarks[$student->id] ?? null;
                                $existing = $c->existingMarksByStudent->get($student->id, collect())->pluck('type');
                                $nInterro = $existing->intersect($c::INTERRO_TYPES)->count();
                                $nDevoir = $existing->intersect($devoirTypes)->count();
                                // Conduite : une seule note ; déjà en base → plus rien à saisir.
                                $done = $isConduite && $nDevoir > 0;
                                $name = $student->getFullName();
                            @endphp

                            <tr class="group hover:bg-white/[0.02] transition-colors duration-150"
                                wire:key="student-row-{{ $student->id }}">

                                <td
                                    class="sticky left-0 z-10 bg-[#0c101c] group-hover:bg-[#0e1320] px-2 py-2.5 text-center font-mono text-xs text-slate-600 transition-colors">
                                    {{ $loop->iteration }}
                                </td>

                                <td
                                    class="sticky left-10 z-10 bg-[#0c101c] group-hover:bg-[#0e1320] px-3 py-2.5 transition-colors w-[140px] min-w-[140px] max-w-[140px] sm:w-[180px] sm:min-w-[180px] sm:max-w-[180px] shadow-[3px_0_6px_-3px_rgba(0,0,0,0.5)]">
                                    <div class="min-w-0">
                                        <p class="font-medium text-slate-200 truncate text-xs sm:text-sm leading-snug"
                                            title="{{ $name }}">{{ $name }}</p>
                                        <div class="flex items-center gap-1.5 mt-0.5">
                                            @if ($student->gender)
                                                <span class="text-[12px] font-mono uppercase text-amber-600">
                                                    {{ str()->initials($student->gender) }}/
                                                </span>
                                            @endif
                                            <span class="text-[12px] text-slate-400 truncate">
                                                @if ($isConduite)
                                                    {{ $nDevoir }} note
                                                @else
                                                    Int : {{ $nInterro }}/4 · Dev : {{ $nDevoir }}/{{ count($devoirTypes) }}
                                                @endif
                                            </span>
                                        </div>
                                    </div>
                                </td>

                                @unless ($isConduite)
                                    <td class="px-3 py-2.5">
                                        <input type="text" placeholder="12-09-13,5"
                                            wire:model="inputs.{{ $student->id }}.interro" @disabled($pending)
                                            class="{{ $inputClass }}" />
                                    </td>
                                @endunless

                                <td class="px-3 py-2.5">
                                    <input type="text"
                                        placeholder="{{ $done ? 'Déjà renseignée' : ($isConduite ? 'Conduite…' : ($newSystem ? '15-12' : '14-17')) }}"
                                        wire:model="inputs.{{ $student->id }}.devoir" @disabled($pending || $done)
                                        class="{{ $inputClass }}" />
                                </td>

                                <td class="px-3 py-2.5">
                                    <div class="flex items-center justify-center gap-1">
                                        @if ($pending)
                                            <x-marks.button :click="'editStudentMarks(' . $student->id . ')'" icon="pen" tone="indigo"
                                                :icon-only="true" :title="'Editer les notes de ' . $name" />
                                            <x-marks.button :click="'removeStudentMarks(' . $student->id . ')'" icon="trash-2" tone="rose"
                                                :icon-only="true" :title="'Retirer les notes de ' . $name" />
                                        @elseif ($done)
                                            <x-lucide-check class="w-4 h-4 text-emerald-500" />
                                        @else
                                            <x-marks.button :click="'addStudentMarks(' . $student->id . ')'" icon="plus" tone="emerald"
                                                :icon-only="true" :title="'Insérer les notes de ' . $name" />
                                            <x-marks.button :click="'resetStudentInputs(' . $student->id . ')'" icon="eraser" tone="amber"
                                                :icon-only="true" :title="'Vider les notes saisies de ' . $name" />
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div
                class="px-5 sm:px-6 py-4 border-t border-white/[0.05] flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <p class="text-sm text-slate-500">
                    <span class="text-slate-300 font-medium">{{ $c->students->count() }}</span> apprenants ·
                    <span class="text-amber-400 font-medium">{{ count($c->pendingMarks) }}</span> en attente
                </p>
                <div class="flex flex-wrap gap-2">
                    <x-marks.button click="resetAllPendingMarks" icon="trash-2" tone="rose"
                        title="Effacer toutes les notes saisies">Tout effacer</x-marks.button>
                    <x-marks.button click="validateAllMarks" icon="check-check" tone="emerald">Valider tout</x-marks.button>
                </div>
            </div>
        </div>

    </section>
@endif
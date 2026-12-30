<div class="min-h-screen bg-[#070a12] text-slate-100 px-4 sm:px-6 pt-16 pb-24">
    @php
        $hasClasse = (bool) $classeId;
        $hasModule = $hasClasse && $classeSubjectId;
        $dot =
            'relative z-10 flex size-10 shrink-0 items-center justify-center rounded-full border transition-colors duration-300';
        $dotOn = 'border-indigo-400/60 bg-indigo-500/20 text-indigo-300';
        $dotOff = 'border-white/10 bg-[#0d1220] text-slate-600';
        $select =
            'peer w-full h-12 appearance-none rounded-xl border border-white/10 bg-[#0d1220] pl-4 pr-11 text-sm text-slate-200 [color-scheme:dark] transition hover:border-indigo-400/40 focus:border-indigo-400 focus:outline-none focus:ring-4 focus:ring-indigo-500/15';
        $chevron =
            'pointer-events-none absolute right-4 top-1/2 size-4 -translate-y-1/2 text-slate-500 peer-focus:text-indigo-300';
        $choice =
            'flex h-full min-h-20 flex-col justify-between gap-3 rounded-xl border border-white/10 bg-[#0d1220] p-3.5 text-slate-400 transition hover:border-indigo-400/40 peer-checked:border-indigo-400 peer-checked:bg-indigo-500/15 peer-checked:text-white peer-focus-visible:ring-4 peer-focus-visible:ring-indigo-500/30';
    @endphp

    <div class="mx-auto max-w-6xl">

        {{-- ========== HEADER ========== --}}
        <header class="mb-8">
            <div class="flex items-start gap-4">
                <div
                    class="flex size-12 shrink-0 items-center justify-center rounded-2xl border border-indigo-400/30 bg-indigo-500/15 text-indigo-300">
                    <x-lucide-calendar-range class="size-6" />
                </div>
                <div class="min-w-0">
                    <h1 class="text-lg sm:text-2xl font-semibold tracking-tight text-white">Planification des périodes
                        modulaires</h1>
                    <p class="mt-1 text-sm text-slate-400">Modules de classe, année scolaire
                        {{ $this->activeYear->slug }}</p>
                </div>
            </div>

            <div class="mt-5 flex flex-wrap items-center gap-2 text-sm">
                @if ($this->selectedClasse)
                    <a wire:navigate
                        href="{{ route('tenant.classe.profil', ['classe_slug' => $this->selectedClasse->slug]) }}"
                        class="inline-flex items-center gap-2 rounded-lg border border-sky-400/25 bg-sky-500/10 px-3 py-1.5 text-sky-300 transition hover:bg-sky-400 hover:text-slate-950 hover:underline underline-offset-2"><x-lucide-school
                            class="size-4" />{{ $this->selectedClasse->name }}</a>
                @endif
                @if ($this->module)
                    <x-lucide-chevron-right class="size-4 text-slate-600" />
                    <span
                        class="inline-flex items-center gap-2 rounded-lg border border-orange-400/25 bg-orange-500/10 px-3 py-1.5 text-orange-300"><x-lucide-book-open
                            class="size-4" />{{ $this->module->name }}</span>
                @endif
                @if ($this->moduleRelation)
                    <span
                        class="inline-flex items-center gap-2 rounded-lg border border-white/10 px-3 py-1.5 text-slate-300">
                        <x-lucide-calendar-check class="size-4 text-emerald-400" />
                        {{ $this->moduleRelation->period ? 'Seulement au ' . $this->activeYear->periodLabel() . ' ' . $this->moduleRelation->period : 'Sur tous les ' . $this->activeYear->periodLabel() . 's' }}
                    </span>
                @endif
            </div>
        </header>

        <div class="rounded-2xl border border-white/10 bg-white/[0.02] shadow-2xl shadow-black/40">
            <div class="p-5 sm:p-8">

                {{-- ========== 1. CLASSE ========== --}}
                <section class="relative flex gap-4 pb-8">
                    <span
                        class="absolute left-5 top-10 bottom-0 w-px {{ $hasClasse ? 'bg-indigo-400/50' : 'bg-white/10' }}"></span>
                    <div class="{{ $dot }} {{ $dotOn }}"><x-lucide-school class="size-4" /></div>
                    <div class="min-w-0 flex-1">
                        <label for="classeId" class="mb-2 block pt-2 text-sm font-medium text-slate-200">Classe ciblée
                            <span class="text-rose-400">*</span></label>
                        <div class="relative">
                            <select id="classeId" wire:model.live="classeId" class="{{ $select }}">
                                <option value="0">Sélectionner la classe</option>
                                @foreach ($this->classes as $cl)
                                    <option wire:key="classe-{{ $cl->id }}" value="{{ $cl->id }}">
                                        {{ $cl->name }}</option>
                                @endforeach
                            </select>
                            <x-lucide-chevron-down class="{{ $chevron }}" />
                        </div>
                        <p wire:loading.flex wire:target="classeId"
                            class="mt-2 items-center gap-2 text-xs text-indigo-300"><x-lucide-loader-2
                                class="size-3.5 animate-spin" />Chargement des modules…</p>
                        @error('classeId')
                            <p class="mt-2 flex items-center gap-1.5 text-xs text-rose-400"><x-lucide-info
                                    class="size-3.5" />{{ $message }}</p>
                        @enderror
                    </div>
                </section>

                {{-- ========== 2. MODULE ========== --}}
                <section class="relative flex gap-4 pb-8">
                    <span
                        class="absolute left-5 top-10 bottom-0 w-px {{ $hasModule ? 'bg-indigo-400/50' : 'bg-white/10' }}"></span>
                    <div class="{{ $dot }} {{ $hasClasse ? $dotOn : $dotOff }}"><x-lucide-book-open
                            class="size-4" /></div>
                    <div class="min-w-0 flex-1">
                        <label for="classeSubjectId"
                            class="mb-2 block pt-2 text-sm font-medium {{ $hasClasse ? 'text-slate-200' : 'text-slate-500' }}">Module
                            ciblé <span class="text-rose-400">*</span></label>
                        @if ($hasClasse)
                            <div class="relative">
                                <select id="classeSubjectId" wire:model.live="classeSubjectId"
                                    class="{{ $select }}">
                                    <option value="0">Sélectionner le module ou la matière</option>
                                    @foreach ($this->modules as $modl)
                                        <option wire:key="module-{{ $modl->id }}" value="{{ $modl->id }}">
                                            {{ $modl->subject->name }}{{ $modl->subject->code ? ' (' . $modl->subject->code . ')' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                                <x-lucide-chevron-down class="{{ $chevron }}" />
                            </div>
                        @else
                            <p class="rounded-xl border border-dashed border-white/10 px-4 py-3 text-sm text-slate-500">
                                Choisissez d'abord une classe.</p>
                        @endif
                        @error('classeSubjectId')
                            <p class="mt-2 flex items-center gap-1.5 text-xs text-rose-400"><x-lucide-info
                                    class="size-3.5" />{{ $message }}</p>
                        @enderror
                    </div>
                </section>

                {{-- ========== 3. PÉRIODE ========== --}}
                <section class="relative flex gap-4">
                    <div class="{{ $dot }} {{ $hasModule ? $dotOn : $dotOff }}"><x-lucide-calendar-days
                            class="size-4" /></div>
                    <fieldset class="min-w-0 flex-1">
                        <legend
                            class="mb-2 pt-2 text-sm font-medium {{ $hasModule ? 'text-slate-200' : 'text-slate-500' }}">
                            {{ $this->activeYear->periodLabel() }} <span class="text-rose-400">*</span></legend>
                        @if ($hasModule)
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                                <label wire:key="period-all" class="cursor-pointer">
                                    <input type="radio" name="period" value="" wire:model.live="period"
                                        class="peer sr-only">
                                    <span class="{{ $choice }}"><x-lucide-infinity class="size-5" /><span
                                            class="text-sm font-medium">Toute l'année</span></span>
                                </label>
                                @foreach ($this->periods as $p)
                                    <label wire:key="period-{{ $p['index'] }}" class="cursor-pointer">
                                        <input type="radio" name="period" value="{{ $p['index'] }}"
                                            wire:model.live="period" class="peer sr-only">
                                        <span class="{{ $choice }}"><x-lucide-calendar class="size-5" /><span
                                                class="text-sm font-medium">{{ $p['label'] }}</span></span>
                                    </label>
                                @endforeach
                            </div>
                        @else
                            <p class="rounded-xl border border-dashed border-white/10 px-4 py-3 text-sm text-slate-500">
                                Choisissez d'abord un module.</p>
                        @endif
                        @error('period')
                            <p class="mt-2 flex items-center gap-1.5 text-xs text-rose-400"><x-lucide-info
                                    class="size-3.5" />{{ $message }}</p>
                        @enderror
                    </fieldset>
                </section>
            </div>

            {{-- ========== ACTIONS ========== --}}
            <footer
                class="flex flex-col-reverse sm:flex-row sm:justify-end gap-3 rounded-b-2xl border-t border-white/10 bg-white/[0.02] px-5 sm:px-8 py-4">
                <a href="{{ route('tenant.classes.portal') }}" wire:navigate
                    class="inline-flex h-11 items-center justify-center gap-2 rounded-xl border border-white/10 px-4 text-sm font-medium text-slate-400 transition hover:bg-white/10 hover:text-white"><x-lucide-arrow-left
                        class="size-4" />Annuler</a>
                <button type="button" wire:click="save" wire:loading.attr="disabled" wire:target="save"
                    class="inline-flex h-11 items-center justify-center rounded-xl bg-indigo-500/35 px-6 text-sm font-semibold text-white transition hover:bg-indigo-500 active:scale-[0.98] focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-indigo-500/40 disabled:opacity-50 motion-reduce:transform-none hover:text-black">
                    <span wire:loading.remove wire:target="save" class="inline-flex items-center gap-2"><x-lucide-check
                            class="size-4" />Sauvegarder les modifications</span>
                    <span wire:loading wire:target="save">
                        <span class="inline-flex items-center">
                            <span class="inline-flex items-center gap-2">
                                <x-lucide-loader-2 class="size-4 animate-spin" />
                                Enregistrement…
                            </span>
                        </span>
                    </span>
                </button>
            </footer>
        </div>
    </div>
</div>


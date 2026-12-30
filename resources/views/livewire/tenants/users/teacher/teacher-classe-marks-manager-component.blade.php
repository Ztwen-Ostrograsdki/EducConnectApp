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

        @livewire('tenants.Components.classe-header-details', ['classe' => $this->classe, 'subject' => $this->subject])

        @if ($this->canAccessToSubjectInThisPeriod())
            @include('livewire.tenants.shared.marks-workspace', ['c' => $this])
        @else
            <div
                class="relative overflow-hidden rounded-2xl border border-amber-200/60 bg-gradient-to-br from-amber-50 via-orange-50/40 to-white p-8 shadow-sm dark:border-amber-900/40 dark:from-amber-950/40 dark:via-orange-950/20 dark:to-slate-900">

                {{-- Décoration de fond subtile --}}
                <div
                    class="pointer-events-none absolute -right-8 -top-8 h-40 w-40 rounded-full bg-amber-200/30 blur-3xl dark:bg-amber-800/20">
                </div>
                <div
                    class="pointer-events-none absolute -bottom-10 -left-10 h-32 w-32 rounded-full bg-orange-200/20 blur-2xl dark:bg-orange-900/10">
                </div>

                <div
                    class="relative flex flex-col items-center text-center sm:flex-row sm:items-start sm:text-left gap-6">

                    {{-- Icône animée --}}
                    <div class="flex-shrink-0">
                        <div
                            class="relative flex h-16 w-16 items-center justify-center rounded-2xl bg-amber-100 shadow-inner dark:bg-amber-900/50">
                            {{-- Lucide: calendar-x --}}
                            <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24"
                                fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"
                                stroke-linejoin="round"
                                class="text-amber-600 dark:text-amber-400 animate-[pulse_2.5s_ease-in-out_infinite]">
                                <path d="M8 2v4" />
                                <path d="M16 2v4" />
                                <rect width="18" height="18" x="3" y="4" rx="2" />
                                <path d="M3 10h18" />
                                <path d="m14 14-4 4" />
                                <path d="m10 14 4 4" />
                            </svg>

                            {{-- Petit badge d’alerte --}}
                            <span
                                class="absolute -right-1.5 -top-1.5 flex h-5 w-5 items-center justify-center rounded-full bg-amber-500 text-[10px] font-bold text-white shadow-sm ring-2 ring-white dark:ring-slate-900">
                                !
                            </span>
                        </div>
                    </div>

                    {{-- Contenu --}}
                    <div class="flex-1 space-y-2">
                        <h5 class="text-lg font-semibold tracking-tight text-slate-800 dark:text-slate-100">
                            Matière / Module indisponible
                        </h5>

                        <p class="text-[15px] leading-relaxed text-slate-600 dark:text-slate-300">
                            Cette matière ou ce module n’est pas disponible au cours de ce
                            <span class="font-medium text-amber-700 dark:text-amber-400">
                                {{ $this->activeYear->periodLabel() }}
                            </span>
                            dans cette classe.
                        </p>

                        <p class="pt-1 text-sm text-slate-500 dark:text-slate-400">
                            Vérifiez le planning ou changez de période scolaire pour y accéder.
                        </p>
                    </div>
                </div>
            </div>
        @endif

    </div>
</div>


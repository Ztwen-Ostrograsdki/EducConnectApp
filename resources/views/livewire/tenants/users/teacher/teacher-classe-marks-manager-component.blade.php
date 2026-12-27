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

        @include('livewire.tenants.shared.marks-workspace', ['c' => $this])

    </div>
</div>
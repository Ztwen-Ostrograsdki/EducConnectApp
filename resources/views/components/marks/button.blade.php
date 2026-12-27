{{--
    Bouton d'action Livewire avec spinner pendant la requête.

    <x-marks.button click="validateAllMarks" icon="check-check" tone="emerald">Valider tout</x-marks.button>
    <x-marks.button :click="'addStudentMarks('.$student->id.')'" icon="plus" :icon-only="true" :title="..." />

    Props : click (méthode Livewire, aussi utilisée comme wire:target), tone, icon, icon-only, size (sm|lg).
    Les classes de couleur sont écrites en toutes lettres pour que Tailwind les détecte.
--}}
@props([
    'click',
    'tone' => 'emerald',
    'icon' => null,
    'iconOnly' => false,
    'size' => 'sm',
])

@php
    $tones = [
        'emerald' => 'bg-emerald-500/15 text-emerald-400 border-emerald-500/25 hover:bg-emerald-500 hover:text-white hover:border-emerald-500',
        'amber' => 'bg-amber-500/10 text-amber-400 border-amber-500/20 hover:bg-amber-500 hover:text-white hover:border-amber-500',
        'rose' => 'bg-rose-500/10 text-rose-400 border-rose-500/20 hover:bg-rose-500 hover:text-white hover:border-rose-500',
        'indigo' => 'bg-indigo-500/15 text-indigo-400 border-indigo-500/25 hover:bg-indigo-500 hover:text-white hover:border-indigo-500',
        'violet' => 'bg-violet-500/15 text-violet-400 border-violet-500/25 hover:bg-violet-500 hover:text-white hover:border-violet-500',
        'solid' => 'bg-emerald-500 hover:bg-emerald-400 text-white border-transparent shadow-lg shadow-emerald-500/20',
    ];

    $shape = match (true) {
        $iconOnly => 'w-8 h-8 justify-center rounded-lg text-xs',
        $size === 'lg' => 'h-10 px-5 justify-center gap-2 rounded-xl text-sm font-medium shrink-0',
        default => 'h-9 px-3.5 gap-2 rounded-xl text-xs font-medium',
    };
@endphp

<button type="button" wire:click="{{ $click }}" wire:loading.attr="disabled" wire:target="{{ $click }}"
    {{ $attributes->class(['inline-flex items-center border transition-all duration-200 disabled:opacity-50', $shape, $tones[$tone] ?? $tones['emerald']]) }}>
    <span wire:loading.remove wire:target="{{ $click }}" class="inline-flex items-center gap-2">
        @if ($icon)
            <x-dynamic-component :component="'lucide-' . $icon" class="w-3.5 h-3.5" />
        @endif
        {{ $slot }}
    </span>
    <span wire:loading wire:target="{{ $click }}">
        <x-lucide-loader-2 class="w-3.5 h-3.5 animate-spin" />
    </span>
</button>
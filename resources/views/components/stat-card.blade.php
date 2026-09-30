@props(['label', 'value', 'icon' => null, 'hint' => null, 'tone' => 'navy'])

@php
    $tones = [
        'navy' => 'bg-navy-50 text-navy-700',
        'brand' => 'bg-brand-50 text-brand-700',
        'green' => 'bg-emerald-50 text-emerald-700',
        'amber' => 'bg-amber-50 text-amber-700',
        'red' => 'bg-red-50 text-red-700',
        'slate' => 'bg-slate-100 text-slate-600',
    ];
    $toneClass = $tones[$tone] ?? $tones['navy'];
@endphp

<div {{ $attributes->merge(['class' => 'card p-5']) }}>
    <div class="flex items-start justify-between gap-4">
        <div>
            <p class="text-sm font-medium text-slate-500">{{ $label }}</p>
            <p class="mt-2 text-2xl font-bold tracking-tight text-navy-900">{{ $value }}</p>
            @if($hint)
                <p class="mt-1 text-xs text-slate-400">{{ $hint }}</p>
            @endif
        </div>
        @if($icon)
            <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg {{ $toneClass }}">
                <x-icon :name="$icon" class="h-5 w-5" />
            </span>
        @endif
    </div>
</div>

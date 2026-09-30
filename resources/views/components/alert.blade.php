@props(['type' => 'info', 'title' => null, 'dismissible' => false])

@php
    $styles = [
        'info' => ['bg-brand-50 text-brand-800 border-brand-200', 'information', 'text-brand-500'],
        'success' => ['bg-emerald-50 text-emerald-800 border-emerald-200', 'check', 'text-emerald-500'],
        'warning' => ['bg-amber-50 text-amber-800 border-amber-200', 'exclamation', 'text-amber-500'],
        'error' => ['bg-red-50 text-red-800 border-red-200', 'exclamation', 'text-red-500'],
    ];
    [$classes, $icon, $iconColor] = $styles[$type] ?? $styles['info'];
@endphp

<div {{ $attributes->merge(['class' => "flex items-start gap-3 rounded-lg border px-4 py-3 text-sm $classes"]) }}
     @if($dismissible) x-data="{ show: true }" x-show="show" @endif>
    <x-icon :name="$icon" class="mt-0.5 h-5 w-5 shrink-0 {{ $iconColor }}" />
    <div class="flex-1">
        @if($title)
            <p class="font-semibold">{{ $title }}</p>
        @endif
        <div class="{{ $title ? 'mt-0.5' : '' }}">{{ $slot }}</div>
    </div>
    @if($dismissible)
        <button type="button" @click="show = false" class="shrink-0 opacity-60 hover:opacity-100">
            <x-icon name="x-mark" class="h-4 w-4" />
        </button>
    @endif
</div>

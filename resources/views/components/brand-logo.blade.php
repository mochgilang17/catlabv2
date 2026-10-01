@props(['class' => 'h-8 w-auto', 'variant' => 'dark', 'showText' => true])

@php
    $logoPath = setting('site_logo');
    $siteName = setting('site_name', config('catlab.name'));
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2']) }}>
    @if($logoPath)
        <img src="{{ asset('storage/' . $logoPath) }}" alt="{{ $siteName }}" class="{{ $class }}">
    @else
        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-navy-900 text-white">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M4 6.5A2.5 2.5 0 0 1 6.5 4H17a1 1 0 0 1 1 1v11a1 1 0 0 1-.4.8l-6 4.5A1 1 0 0 1 10 20.5V18H6.5A2.5 2.5 0 0 1 4 15.5v-9Z" fill="currentColor" fill-opacity="0.18"/>
                <path d="M4 6.5A2.5 2.5 0 0 1 6.5 4H17a1 1 0 0 1 1 1v11a1 1 0 0 1-.4.8l-6 4.5A1 1 0 0 1 10 20.5V18H6.5A2.5 2.5 0 0 1 4 15.5v-9Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/>
                <path d="M9 9.5h6M9 12.5h4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
            </svg>
        </span>
        @if($showText)
            <span class="text-lg font-bold tracking-tight {{ $variant === 'light' ? 'text-white' : 'text-navy-900' }}">
                {{ $siteName }}
            </span>
        @endif
    @endif
</span>

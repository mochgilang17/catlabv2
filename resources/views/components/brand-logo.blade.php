@props(['class' => 'h-14 w-auto', 'variant' => 'dark', 'showText' => true])

@php
    $siteName = setting('site_name', config('catlab.name'));
    $logoPath = asset('images/cat-lab logo.png');
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2']) }}>
    <img src="{{ $logoPath }}" alt="{{ $siteName }}" class="{{ $class }}">
</span>

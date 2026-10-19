@props(['title' => null, 'heading' => null, 'subheading' => null])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Masuk' }} — {{ setting('site_name', config('catlab.name')) }}</title>

    @php($logoPath = setting('site_logo'))
    @if($logoPath)
        <link rel="shortcut icon" href="{{ asset('storage/' . $logoPath) }}" type="image/png">
    @else
        <link rel="shortcut icon" href="{{ asset('favicon.ico') }}" type="image/x-icon">
    @endif

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen font-sans antialiased" style="background: linear-gradient(135deg, #36506C 0%, #2a5298 100%);">
    <div class="flex min-h-screen flex-col items-center justify-center px-4 py-10">

        {{-- Card Login --}}
        <div class="w-full max-w-md rounded-2xl bg-white p-8 shadow-2xl sm:p-10">
            {{-- Header dengan Logo --}}
            <div class="mb-6 text-center">
                @if($logoPath)
                    <img src="{{ asset('storage/' . $logoPath) }}" alt="{{ setting('site_name') }}" class="mx-auto h-20 w-auto object-contain">
                @else
                    <x-brand-logo class="h-12 w-auto mx-auto" />
                @endif

                @if($heading)
                    <h1 class="mt-4 text-2xl font-bold text-[#1e3c72]">{{ $heading }}</h1>
                @endif
                @if($subheading)
                    <p class="mt-1 text-sm text-slate-500">{{ $subheading }}</p>
                @endif
            </div>

            {{ $slot }}
        </div>

        <a href="{{ route('home') }}" class="mt-6 text-sm text-white/80 hover:text-white">&larr; Kembali ke beranda</a>
        <p class="mt-4 text-xs text-white/60">&copy; {{ date('Y') }} {{ setting('site_name', config('catlab.name')) }}. All rights reserved.</p>
    </div>

    <x-whatsapp-button />
</body>
</html>

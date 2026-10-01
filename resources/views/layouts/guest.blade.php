<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ setting('site_name', config('catlab.name')) }}</title>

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
<body class="font-sans antialiased bg-slate-50">
    <div class="flex min-h-screen flex-col items-center justify-center px-4 py-10">
        <div class="mb-8">
            <a href="{{ route('home') }}">
                <x-brand-logo />
            </a>
        </div>
        <div class="w-full max-w-md card p-6 sm:p-8">
            {{ $slot }}
        </div>
        <a href="{{ route('home') }}" class="mt-6 text-sm text-slate-500 hover:text-navy-900">&larr; Kembali ke beranda</a>
    </div>
</body>
</html>

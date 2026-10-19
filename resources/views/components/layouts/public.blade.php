@props(['title' => null])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? setting('site_name', config('catlab.name')) }} — {{ setting('site_tagline', config('catlab.tagline')) }}</title>
    <meta name="description" content="{{ setting('site_description', config('catlab.description')) }}">

    @php($logoPath = setting('site_logo'))
    @if($logoPath)
        <link rel="shortcut icon" href="{{ asset('storage/' . $logoPath) }}" type="image/png">
    @else
        <link rel="shortcut icon" href="{{ asset('favicon.ico') }}" type="image/x-icon">
    @endif

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased bg-white text-slate-800 overflow-x-hidden">
    {{ $slot }}
    <x-whatsapp-button />
    @stack('scripts')
</body>
</html>

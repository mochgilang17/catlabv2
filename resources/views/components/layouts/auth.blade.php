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
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased bg-slate-50">
    <div class="flex min-h-screen">
        {{-- Panel kiri (branding) --}}
        <div class="hidden w-1/2 flex-col justify-between bg-navy-950 p-12 lg:flex">
            <a href="{{ route('home') }}">
                <x-brand-logo variant="light" />
            </a>

            <div class="max-w-md">
                <h2 class="text-3xl font-bold leading-tight text-white">
                    {{ setting('site_tagline', config('catlab.tagline')) }}
                </h2>
                <p class="mt-4 text-navy-200">{{ setting('site_description', config('catlab.description')) }}</p>

                <ul class="mt-8 space-y-4">
                    @foreach([
                        'Simulasi tes CAT dengan sistem penilaian real',
                        'Pembahasan lengkap tiap soal',
                        'Analisis hasil per kategori TWK, TIU, TKP',
                        '5 kali tes gratis untuk pengguna baru',
                    ] as $feature)
                        <li class="flex items-start gap-3 text-navy-100">
                            <span class="mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-brand-600 text-white">
                                <x-icon name="check" class="h-3.5 w-3.5" />
                            </span>
                            <span class="text-sm">{{ $feature }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>

            <p class="text-xs text-navy-400">&copy; {{ date('Y') }} {{ setting('site_name', config('catlab.name')) }}. Semua hak dilindungi.</p>
        </div>

        {{-- Panel kanan (form) --}}
        <div class="flex w-full flex-col justify-center px-6 py-10 lg:w-1/2 lg:px-16">
            <div class="mx-auto w-full max-w-md">
                <div class="mb-8 lg:hidden">
                    <a href="{{ route('home') }}">
                        <x-brand-logo />
                    </a>
                </div>

                @if($heading)
                    <h1 class="text-2xl font-bold tracking-tight text-navy-900">{{ $heading }}</h1>
                @endif
                @if($subheading)
                    <p class="mt-2 text-sm text-slate-500">{{ $subheading }}</p>
                @endif

                <div class="mt-8">
                    {{ $slot }}
                </div>
            </div>
        </div>
    </div>
</body>
</html>

@props(['title' => null, 'active' => null])

@php
    $user = auth()->user();
    $logoPath = setting('site_logo');
    $siteName = setting('site_name', config('catlab.name'));
@endphp

<x-layouts.base :title="$title">
    <div class="min-h-screen bg-slate-50">
        {{-- Header (CAT BKN Style) --}}
        <header class="text-white shadow-lg" style="background: linear-gradient(135deg, #36506C 0%, #2a5298 100%);">
            <div class="mx-auto flex max-w-6xl flex-col items-center justify-between gap-4 px-4 py-4 sm:flex-row sm:px-6">
                {{-- Logo & Judul --}}
                <a href="{{ route('user.dashboard') }}" class="flex items-center gap-3">
                    @if($logoPath)
                        <img src="{{ asset('storage/' . $logoPath) }}" alt="{{ $siteName }}" class="h-14 w-auto object-contain rounded-lg bg-white/10 p-1">
                    @else
                        <span class="inline-flex h-12 w-12 items-center justify-center rounded-xl bg-white/15">
                            <x-icon name="trophy" class="h-7 w-7" />
                        </span>
                    @endif
                    <div>
                        <h1 class="text-lg font-bold leading-tight">{{ $siteName }} v2.0</h1>
                        <p class="text-xs text-white/80">Platform Latihan & Tryout CAT CPNS</p>
                    </div>
                </a>

                {{-- User Info & Menu --}}
                <div class="flex flex-wrap items-center justify-center gap-3">
                    <div class="flex items-center gap-2 text-sm">
                        <x-icon name="user-circle" class="h-6 w-6" />
                        <span>Halo, <strong>{{ $user->name }}</strong></span>
                    </div>
                    <a href="{{ route('user.dashboard') }}"
                       class="flex items-center gap-2 rounded-lg bg-white/20 px-4 py-2 text-sm font-medium transition-colors hover:bg-white/30">
                        <x-icon name="dashboard" class="h-4 w-4" /> Dashboard
                    </a>
                    <a href="{{ route('user.tests.index') }}"
                       class="flex items-center gap-2 rounded-lg bg-white/20 px-4 py-2 text-sm font-medium transition-colors hover:bg-white/30">
                        <x-icon name="clipboard-list" class="h-4 w-4" /> Riwayat
                    </a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit"
                                class="flex items-center gap-2 rounded-lg bg-white/20 px-4 py-2 text-sm font-medium transition-colors hover:bg-white/30">
                            <x-icon name="logout" class="h-4 w-4" /> Keluar
                        </button>
                    </form>
                </div>
            </div>
        </header>

        {{-- Content --}}
        <main class="mx-auto max-w-6xl px-4 py-8 sm:px-6">
            @if(session('success'))
                <x-alert type="success" dismissible class="mb-6">{{ session('success') }}</x-alert>
            @endif
            @if(session('error'))
                <x-alert type="error" dismissible class="mb-6">{{ session('error') }}</x-alert>
            @endif

            {{ $slot }}
        </main>

        {{-- Footer --}}
        <footer class="border-t border-slate-200 bg-white py-4">
            <div class="mx-auto max-w-6xl px-4 text-center text-sm text-slate-500 sm:px-6">
                &copy; {{ date('Y') }} {{ $siteName }}. Platform latihan & tryout CAT CPNS.
            </div>
        </footer>
    </div>
</x-layouts.base>

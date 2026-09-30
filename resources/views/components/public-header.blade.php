@php($user = auth()->user())
<header x-data="{ open: false }" class="sticky top-0 z-40 border-b border-slate-200 bg-white/95 backdrop-blur">
    <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
        <a href="{{ route('home') }}">
            <x-brand-logo />
        </a>

        <nav class="hidden items-center gap-8 md:flex">
            <a href="{{ route('home') }}#fitur" class="text-sm font-medium text-slate-600 hover:text-navy-900">Fitur</a>
            <a href="{{ route('home') }}#kategori" class="text-sm font-medium text-slate-600 hover:text-navy-900">Kategori Soal</a>
            <a href="{{ route('home') }}#paket" class="text-sm font-medium text-slate-600 hover:text-navy-900">Paket</a>
            <a href="{{ route('about') }}" class="text-sm font-medium text-slate-600 hover:text-navy-900">Tentang Kami</a>
        </nav>

        <div class="hidden items-center gap-3 md:flex">
            @auth
                @if($user->isAdmin())
                    <a href="{{ route('admin.dashboard') }}" class="btn-primary btn-sm">Dashboard Admin</a>
                @else
                    <a href="{{ route('user.dashboard') }}" class="btn-primary btn-sm">Dashboard</a>
                @endif
            @else
                <a href="{{ route('login') }}" class="btn-ghost btn-sm">Masuk</a>
                <a href="{{ route('register') }}" class="btn-brand btn-sm">Daftar Gratis</a>
            @endauth
        </div>

        <button @click="open = !open" class="rounded-lg p-2 text-slate-500 hover:bg-slate-100 md:hidden">
            <x-icon name="menu" class="h-6 w-6" />
        </button>
    </div>

    {{-- Mobile menu --}}
    <div x-show="open" x-transition class="border-t border-slate-200 bg-white md:hidden">
        <div class="space-y-1 px-4 py-4">
            <a href="{{ route('home') }}#fitur" class="block rounded-lg px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">Fitur</a>
            <a href="{{ route('home') }}#kategori" class="block rounded-lg px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">Kategori Soal</a>
            <a href="{{ route('home') }}#paket" class="block rounded-lg px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">Paket</a>
            <div class="flex gap-3 pt-3">
                @auth
                    <a href="{{ $user->isAdmin() ? route('admin.dashboard') : route('user.dashboard') }}" class="btn-primary flex-1">Dashboard</a>
                @else
                    <a href="{{ route('login') }}" class="btn-secondary flex-1">Masuk</a>
                    <a href="{{ route('register') }}" class="btn-brand flex-1">Daftar</a>
                @endauth
            </div>
        </div>
    </div>
</header>

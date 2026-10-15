@php($user = auth()->user())
<header x-data="{ open: false }" class="sticky top-0 z-40 border-b border-slate-200/80 bg-white/90 backdrop-blur-xl">
    <div class="mx-auto flex h-20 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8 md:grid md:grid-cols-3">        <a href="{{ route('home') }}" class="justify-self-start">
            <x-brand-logo />
        </a>

        <nav class="hidden items-center justify-center gap-8 md:flex">
            <a href="{{ route('home') }}#leaderboard" class="text-sm font-medium text-slate-600 hover:text-navy-900">Leaderboard</a>
            <a href="{{ route('home') }}#paket" class="text-sm font-medium text-slate-600 hover:text-navy-900">Paket</a>
            <a href="{{ route('about') }}" class="text-sm font-medium text-slate-600 hover:text-navy-900">Tentang Kami</a>
        </nav>

        <div class="hidden items-center justify-self-end gap-2 md:flex">
            @auth
                @if($user->isAdmin())
                    <a href="{{ route('admin.dashboard') }}" class="inline-flex items-center rounded-full bg-slate-900 px-4 py-2 text-xs font-semibold text-white transition-all hover:bg-slate-800">Dashboard Admin</a>
                @else
                    <a href="{{ route('user.dashboard') }}" class="inline-flex items-center rounded-full bg-slate-900 px-4 py-2 text-xs font-semibold text-white transition-all hover:bg-slate-800">Dashboard</a>
                @endif
            @else
                <a href="{{ route('login') }}" class="inline-flex items-center rounded-full px-3 py-2 text-xs font-semibold text-slate-700 transition-all hover:text-slate-900">Masuk</a>
                <a href="{{ route('register') }}" class="inline-flex items-center rounded-full bg-sky-500 px-4 py-2 text-xs font-semibold text-white shadow-sm shadow-sky-200 transition-all hover:bg-sky-600">Daftar Gratis</a>
            @endauth
        </div>

        <button type="button" @click="open = !open" :aria-expanded="open.toString()" aria-label="Buka menu navigasi" class="rounded-lg p-2 text-slate-500 transition-colors hover:bg-slate-100 md:hidden">
            <x-icon name="menu" class="h-6 w-6" />
        </button>
    </div>

    {{-- Running text promo --}}
    <div class="overflow-hidden bg-gradient-to-r from-sky-500 via-sky-600 to-sky-500 py-1.5">
        <div class="marquee flex whitespace-nowrap">
            @for($i = 0; $i < 2; $i++)
                <span class="mx-8 text-xs font-bold uppercase tracking-wider text-white">
                    &#127881; Khusus bulan Oktober masih GRATIS! &nbsp;&bull;&nbsp; Daftar sekarang dan dapatkan 5x simulasi tes gratis &nbsp;&bull;&nbsp; Khusus bulan Oktober masih GRATIS! &nbsp;&bull;&nbsp; Ayo mulai persiapan CAT CPNS Anda hari ini &#127881;
                </span>
            @endfor
        </div>
    </div>

    {{-- Mobile menu --}}
    <div x-show="open" x-transition class="border-t border-slate-200 bg-white md:hidden">
        <div class="space-y-1 px-4 py-4">
            <a href="{{ route('home') }}#leaderboard" class="block rounded-lg px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">Leaderboard</a>
            <a href="{{ route('home') }}#paket" class="block rounded-lg px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">Paket</a>
            <a href="{{ route('about') }}" class="block rounded-lg px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">Tentang Kami</a>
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

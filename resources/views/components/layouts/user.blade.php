@props(['title' => null, 'active' => null])

@php
    $user = auth()->user();
    $navItems = [
        ['key' => 'dashboard', 'label' => 'Dashboard', 'route' => route('user.dashboard'), 'icon' => 'dashboard'],
        ['key' => 'start', 'label' => 'Mulai Tes', 'route' => route('user.tests.create'), 'icon' => 'play'],
        ['key' => 'history', 'label' => 'Riwayat Tes', 'route' => route('user.tests.index'), 'icon' => 'clipboard-list'],
        ['key' => 'packages', 'label' => 'Paket', 'route' => route('user.packages.index'), 'icon' => 'cube'],
        ['key' => 'transactions', 'label' => 'Pembelian', 'route' => route('user.transactions.index'), 'icon' => 'credit-card'],
        ['key' => 'profile', 'label' => 'Profil', 'route' => route('user.profile.edit'), 'icon' => 'user-circle'],
    ];
    $quotaLeft = $user->totalQuotaLeft();
@endphp

<x-layouts.base :title="$title">
    <div x-data="{ sidebarOpen: false }" class="min-h-screen bg-slate-50">
        {{-- Sidebar --}}
        <aside class="fixed inset-y-0 left-0 z-40 w-64 -translate-x-full border-r border-slate-200 bg-white transition-transform duration-200 lg:translate-x-0"
               :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'">
            <div class="flex h-16 items-center border-b border-slate-200 px-5">
                <a href="{{ route('user.dashboard') }}">
                    <x-brand-logo />
                </a>
            </div>

            <div class="flex h-[calc(100vh-4rem)] flex-col overflow-y-auto scrollbar-thin px-3 py-4">
                <x-sidebar-nav :items="$navItems" :active="$active" />

                <div class="mt-auto pt-6">
                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                        <p class="text-xs font-medium text-slate-500">Sisa Kuota Tes</p>
                        <p class="mt-1 text-2xl font-bold text-navy-900">{{ $quotaLeft }}<span class="text-sm font-medium text-slate-400"> tes</span></p>
                        @if($quotaLeft <= 0)
                            <a href="{{ route('user.packages.index') }}" class="mt-3 block text-xs font-semibold text-brand-600 hover:text-brand-700">
                                Beli paket &rarr;
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </aside>

        {{-- Overlay --}}
        <div x-show="sidebarOpen" @click="sidebarOpen = false"
             x-transition.opacity
             class="fixed inset-0 z-30 bg-navy-950/40 lg:hidden"></div>

        {{-- Content --}}
        <div class="lg:pl-64">
            {{-- Topbar --}}
            <header class="sticky top-0 z-20 flex h-16 items-center gap-4 border-b border-slate-200 bg-white px-4 sm:px-6">
                <button @click="sidebarOpen = true" class="rounded-lg p-2 text-slate-500 hover:bg-slate-100 lg:hidden">
                    <x-icon name="menu" class="h-6 w-6" />
                </button>

                <div class="flex-1">
                    <p class="text-sm font-semibold text-navy-900">{{ $title ?? 'Dashboard' }}</p>
                </div>

                <div x-data="{ open: false }" class="relative">
                    <button @click="open = !open" class="flex items-center gap-2 rounded-lg py-1.5 pl-2 pr-1.5 hover:bg-slate-100">
                        <span class="flex h-8 w-8 items-center justify-center rounded-full bg-navy-900 text-xs font-semibold text-white">
                            {{ strtoupper(substr($user->name, 0, 1)) }}
                        </span>
                        <span class="hidden text-sm font-medium text-slate-700 sm:block">{{ $user->name }}</span>
                        <x-icon name="chevron-down" class="hidden h-4 w-4 text-slate-400 sm:block" />
                    </button>
                    <div x-show="open" @click.outside="open = false" x-transition
                         class="absolute right-0 mt-2 w-56 rounded-lg border border-slate-200 bg-white py-1 shadow-dropdown">
                        <div class="border-b border-slate-100 px-4 py-2.5">
                            <p class="text-sm font-semibold text-navy-900">{{ $user->name }}</p>
                            <p class="truncate text-xs text-slate-500">{{ $user->email }}</p>
                        </div>
                        <a href="{{ route('user.profile.edit') }}" class="flex items-center gap-2 px-4 py-2 text-sm text-slate-600 hover:bg-slate-50">
                            <x-icon name="user-circle" class="h-4 w-4" /> Profil Saya
                        </a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="flex w-full items-center gap-2 px-4 py-2 text-sm text-red-600 hover:bg-red-50">
                                <x-icon name="logout" class="h-4 w-4" /> Keluar
                            </button>
                        </form>
                    </div>
                </div>
            </header>

            <main class="px-4 py-6 sm:px-6 lg:px-8">
                {{ $slot }}
            </main>
        </div>
    </div>
</x-layouts.base>

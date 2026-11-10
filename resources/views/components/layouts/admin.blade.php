@props(['title' => null, 'active' => null])

@php
    $user = auth()->user();
    $navItems = [
        ['key' => 'dashboard', 'label' => 'Dashboard', 'route' => route('admin.dashboard'), 'icon' => 'dashboard'],
        ['key' => 'questions', 'label' => 'Soal', 'route' => route('admin.questions.index'), 'icon' => 'document'],
        ['key' => 'categories', 'label' => 'Kategori', 'route' => route('admin.categories.index'), 'icon' => 'folder'],
        ['key' => 'exam-sets', 'label' => 'Paket Soal', 'route' => route('admin.exam-sets.index'), 'icon' => 'clipboard-list'],
        ['key' => 'packages', 'label' => 'Paket', 'route' => route('admin.packages.index'), 'icon' => 'cube'],
        ['key' => 'users', 'label' => 'User', 'route' => route('admin.users.index'), 'icon' => 'users'],
        ['key' => 'transactions', 'label' => 'Transaksi', 'route' => route('admin.transactions.index'), 'icon' => 'credit-card'],
        ['key' => 'payments', 'label' => 'Verifikasi Pembayaran', 'route' => route('admin.payments.index'), 'icon' => 'check'],
        ['key' => 'results', 'label' => 'Hasil Tes', 'route' => route('admin.results.index'), 'icon' => 'trophy'],
        ['key' => 'settings', 'label' => 'Pengaturan', 'route' => route('admin.settings.index'), 'icon' => 'cog'],
    ];
@endphp

<x-layouts.base :title="$title">
    <div x-data="{ sidebarOpen: false }" class="min-h-screen bg-slate-50">
        {{-- Sidebar --}}
        <aside class="fixed inset-y-0 left-0 z-40 w-64 -translate-x-full border-r border-navy-800 bg-navy-950 transition-transform duration-200 lg:translate-x-0"
               :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'">
            <div class="flex h-16 items-center border-b border-navy-800 px-5">
                <a href="{{ route('admin.dashboard') }}">
                    <x-brand-logo variant="light" />
                </a>
            </div>

            <div class="flex h-[calc(100vh-4rem)] flex-col overflow-y-auto scrollbar-thin px-3 py-4">
                <p class="px-3 pb-2 text-xs font-semibold uppercase tracking-wider text-navy-400">Administrasi</p>
                <nav class="flex flex-col gap-1">
                    @foreach($navItems as $item)
                        @php($isActive = $active === $item['key'])
                        <a href="{{ $item['route'] }}"
                           class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition-colors
                                  {{ $isActive ? 'bg-brand-600 text-white' : 'text-navy-100 hover:bg-navy-900 hover:text-white' }}">
                            <x-icon :name="$item['icon']" class="h-5 w-5 shrink-0" />
                            <span>{{ $item['label'] }}</span>
                        </a>
                    @endforeach
                </nav>

                <div class="mt-auto pt-6">
                    <a href="{{ route('user.dashboard') }}" class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium text-navy-300 hover:bg-navy-900 hover:text-white">
                        <x-icon name="arrow-left" class="h-4 w-4" /> Kembali ke Situs
                    </a>
                </div>
            </div>
        </aside>

        {{-- Overlay --}}
        <div x-show="sidebarOpen" @click="sidebarOpen = false"
             x-transition.opacity
             class="fixed inset-0 z-30 bg-navy-950/50 lg:hidden"></div>

        {{-- Content --}}
        <div class="lg:pl-64">
            <header class="sticky top-0 z-20 flex h-16 items-center gap-4 border-b border-slate-200 bg-white px-4 sm:px-6">
                <button @click="sidebarOpen = true" class="rounded-lg p-2 text-slate-500 hover:bg-slate-100 lg:hidden">
                    <x-icon name="menu" class="h-6 w-6" />
                </button>

                <div class="flex-1">
                    <p class="text-sm font-semibold text-navy-900">{{ $title ?? 'Dashboard' }}</p>
                </div>

                <span class="badge-navy hidden sm:inline-flex">Administrator</span>

                <div x-data="{ open: false }" class="relative">
                    <button @click="open = !open" class="flex items-center gap-2 rounded-lg py-1.5 pl-2 pr-1.5 hover:bg-slate-100">
                        <span class="flex h-8 w-8 items-center justify-center rounded-full bg-brand-600 text-xs font-semibold text-white">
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

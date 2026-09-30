@php
    $user = auth()->user();
    $sliderImages = array_filter([
        setting('slider_image_1'),
        setting('slider_image_2'),
        setting('slider_image_3'),
    ]);
@endphp

<x-layouts.public title="Beranda">
    <x-public-header />

    {{-- Hero --}}
    <section class="relative border-b border-slate-200 bg-white overflow-hidden">
        <div class="relative mx-auto max-w-7xl px-4 py-16 sm:px-6 sm:py-24 lg:px-8">
            <div class="grid items-center gap-12 lg:grid-cols-2">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="badge-navy">Platform Simulasi CAT CPNS</span>
                        <span class="badge-brand"><x-icon name="users" class="h-3.5 w-3.5" /> {{ number_format($totalUsers) }} Peserta Terdaftar</span>
                    </div>

                    <h1 class="mt-4 text-4xl font-extrabold leading-tight tracking-tight text-navy-900 sm:text-5xl">
                        Latih kemampuan, raih skor terbaik untuk CPNS.
                    </h1>
                    <p class="mt-5 max-w-lg text-lg leading-relaxed text-slate-600">
                        {{ config('catlab.description') }}
                    </p>

                    <div class="mt-8 flex flex-wrap items-center gap-3">
                        @guest
                            <a href="{{ route('register') }}" class="btn-brand">
                                Mulai Tes Gratis
                                <x-icon name="arrow-right" class="h-4 w-4" />
                            </a>
                            <a href="{{ route('login') }}" class="btn-secondary">Masuk</a>
                        @else
                            <a href="{{ $user->isAdmin() ? route('admin.dashboard') : route('user.dashboard') }}" class="btn-brand">
                                Buka Dashboard
                                <x-icon name="arrow-right" class="h-4 w-4" />
                            </a>
                        @endguest
                    </div>

                    <p class="mt-6 flex items-center gap-2 text-sm text-slate-500">
                        <x-icon name="check" class="h-4 w-4 text-emerald-500" />
                        Gratis 5 kali tes untuk pengguna baru. Tanpa kartu kredit.
                    </p>
                </div>

                {{-- Photo Slider (Otomatis Berganti) --}}
                <div class="relative">
                    @if(count($sliderImages) > 0)
                        <div x-data="{
                                active: 0,
                                images: {{ json_encode(array_map(fn($img) => asset('storage/' . $img), array_values($sliderImages))) }},
                                init() {
                                    setInterval(() => {
                                        this.active = (this.active + 1) % this.images.length;
                                    }, 4000);
                                }
                             }"
                             class="card relative overflow-hidden shadow-dropdown h-[340px] sm:h-[400px]">
                            
                            <template x-for="(img, index) in images" :key="index">
                                <div x-show="active === index"
                                     x-transition:enter="transition opacity duration-700 ease-out"
                                     x-transition:enter-start="opacity-0"
                                     x-transition:enter-end="opacity-100"
                                     x-transition:leave="transition opacity duration-500 ease-in"
                                     x-transition:leave-start="opacity-100"
                                     x-transition:leave-end="opacity-0"
                                     class="absolute inset-0">
                                    <img :src="img" class="h-full w-full object-cover rounded-xl" alt="Slider CATLAB">
                                </div>
                            </template>

                            {{-- Indicator Dots --}}
                            <div class="absolute bottom-4 left-0 right-0 flex justify-center gap-2 z-10">
                                <template x-for="(img, index) in images" :key="index">
                                    <button @click="active = index"
                                            class="h-2 rounded-full transition-all"
                                            :class="active === index ? 'w-6 bg-white' : 'w-2 bg-white/50'"></button>
                                </template>
                            </div>
                        </div>
                    @else
                        {{-- Placeholder visual jika belum ada foto slider di-upload --}}
                        <div class="card flex flex-col items-center justify-center p-12 text-center bg-slate-50 border-dashed border-2 border-slate-300 rounded-2xl h-[340px] sm:h-[400px]">
                            <span class="inline-flex h-12 w-12 items-center justify-center rounded-full bg-navy-100 text-navy-700">
                                <x-icon name="cube" class="h-6 w-6" />
                            </span>
                            <p class="mt-4 font-semibold text-navy-900">Slider Foto CATLAB</p>
                            <p class="mt-1 text-xs text-slate-500 max-w-xs">Admin dapat mengunggah hingga 3 foto slider hero melalui menu Pengaturan.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>

    {{-- Section Ranking (Leaderboard) --}}
    <section class="border-b border-slate-200 bg-slate-50 py-16 sm:py-24">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="mx-auto max-w-2xl text-center">
                <span class="badge-brand mb-2 inline-flex items-center gap-1.5 px-3 py-1">
                    <x-icon name="trophy" class="h-3.5 w-3.5" /> Peringkat Peserta
                </span>
                <h2 class="text-3xl font-bold tracking-tight text-navy-900">Leaderboard CATLAB</h2>
                <p class="mt-2 text-sm text-slate-600">Peserta dengan perolehan skor akumulasi tertinggi pada periode ini.</p>
            </div>

            <div class="mt-10" x-data="{ tab: 'weekly' }">
                {{-- Toggle Switch --}}
                <div class="flex justify-center mb-8">
                    <div class="inline-flex rounded-xl border border-slate-200 bg-white p-1.5 shadow-sm">
                        <button @click="tab = 'weekly'"
                                :class="tab === 'weekly' ? 'bg-navy-900 text-white shadow' : 'text-slate-600 hover:text-navy-900'"
                                class="rounded-lg px-5 py-2 text-sm font-semibold transition-all">
                            Minggu Ini
                        </button>
                        <button @click="tab = 'monthly'"
                                :class="tab === 'monthly' ? 'bg-navy-900 text-white shadow' : 'text-slate-600 hover:text-navy-900'"
                                class="rounded-lg px-5 py-2 text-sm font-semibold transition-all">
                            Bulan Ini
                        </button>
                    </div>
                </div>

                <div class="max-w-2xl mx-auto">
                    {{-- Tab Mingguan --}}
                    <div x-show="tab === 'weekly'" class="card overflow-hidden shadow-card">
                        <div class="border-b border-slate-100 bg-slate-50/50 px-6 py-4 flex items-center justify-between">
                            <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Peringkat</span>
                            <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Akumulasi Skor</span>
                        </div>
                        <ul class="divide-y divide-slate-100">
                            @forelse($weeklyRanking as $rank)
                                @php
                                    $badgeColor = match($loop->iteration) {
                                        1 => 'bg-amber-400 text-white shadow-sm ring-2 ring-amber-200',
                                        2 => 'bg-slate-300 text-slate-800',
                                        3 => 'bg-amber-600 text-white',
                                        default => 'bg-slate-100 text-slate-600'
                                    };
                                @endphp
                                <li class="flex items-center justify-between px-6 py-4 hover:bg-slate-50/60 transition-colors">
                                    <div class="flex items-center gap-4">
                                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-xs font-extrabold {{ $badgeColor }}">
                                            #{{ $loop->iteration }}
                                        </span>
                                        <div>
                                            <p class="font-bold text-navy-900">{{ $rank->user?->name ?? 'Peserta' }}</p>
                                            <p class="text-xs text-slate-400">Peserta CATLAB</p>
                                        </div>
                                    </div>
                                    <div class="text-right">
                                        <span class="text-lg font-extrabold text-navy-900">{{ number_format($rank->total_score, 0) }}</span>
                                        <span class="text-xs font-medium text-slate-400 block">poin</span>
                                    </div>
                                </li>
                            @empty
                                <li class="p-8 text-center text-sm text-slate-500">Belum ada data nilai minggu ini. Jadilah yang pertama!</li>
                            @endforelse
                        </ul>
                    </div>

                    {{-- Tab Bulanan --}}
                    <div x-show="tab === 'monthly'" class="card overflow-hidden shadow-card" x-cloak>
                        <div class="border-b border-slate-100 bg-slate-50/50 px-6 py-4 flex items-center justify-between">
                            <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Peringkat</span>
                            <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Akumulasi Skor</span>
                        </div>
                        <ul class="divide-y divide-slate-100">
                            @forelse($monthlyRanking as $rank)
                                @php
                                    $badgeColor = match($loop->iteration) {
                                        1 => 'bg-amber-400 text-white shadow-sm ring-2 ring-amber-200',
                                        2 => 'bg-slate-300 text-slate-800',
                                        3 => 'bg-amber-600 text-white',
                                        default => 'bg-slate-100 text-slate-600'
                                    };
                                @endphp
                                <li class="flex items-center justify-between px-6 py-4 hover:bg-slate-50/60 transition-colors">
                                    <div class="flex items-center gap-4">
                                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-xs font-extrabold {{ $badgeColor }}">
                                            #{{ $loop->iteration }}
                                        </span>
                                        <div>
                                            <p class="font-bold text-navy-900">{{ $rank->user?->name ?? 'Peserta' }}</p>
                                            <p class="text-xs text-slate-400">Peserta CATLAB</p>
                                        </div>
                                    </div>
                                    <div class="text-right">
                                        <span class="text-lg font-extrabold text-navy-900">{{ number_format($rank->total_score, 0) }}</span>
                                        <span class="text-xs font-medium text-slate-400 block">poin</span>
                                    </div>
                                </li>
                            @empty
                                <li class="p-8 text-center text-sm text-slate-500">Belum ada data nilai bulan ini. Jadilah yang pertama!</li>
                            @endforelse
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Section Founder Spotlight (3 Founders) --}}
    <section class="bg-white py-16 sm:py-24 border-b border-slate-100">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="mx-auto max-w-2xl text-center">
                <span class="badge-brand mb-2 inline-flex items-center gap-1.5 px-3 py-1">
                    The Leadership Team
                </span>
                <h2 class="text-3xl font-bold tracking-tight text-navy-900 sm:text-4xl">Founders & Pengembang CATLAB</h2>
                <p class="mt-3 text-slate-600">Para inisiator di balik platform latihan dan tryout CAT CPNS terdepan.</p>
            </div>

            <div class="mt-12 grid gap-8 md:grid-cols-3">
                @for($i = 1; $i <= 3; $i++)
                    @php
                        $photo = setting("founder_{$i}_photo");
                        $name = setting("founder_{$i}_name", "Founder $i");
                        $title = setting("founder_{$i}_title", "Co-Founder");
                        $bio = setting("founder_{$i}_bio", "");
                    @endphp
                    <div class="card overflow-hidden transition-all duration-200 hover:-translate-y-1 hover:shadow-lg">
                        <div class="aspect-[4/3] bg-slate-100 relative overflow-hidden">
                            @if($photo)
                                <img src="{{ asset('storage/' . $photo) }}" alt="{{ $name }}" class="h-full w-full object-cover">
                            @else
                                <div class="flex h-full w-full items-center justify-center bg-navy-950 text-slate-400">
                                    <x-icon name="user-circle" class="h-20 w-20 opacity-30 text-white" />
                                </div>
                            @endif
                        </div>
                        <div class="p-6">
                            <h3 class="text-lg font-bold text-navy-900">{{ $name }}</h3>
                            <p class="text-xs font-semibold text-brand-600 mt-0.5">{{ $title }}</p>
                            @if($bio)
                                <p class="mt-3 text-sm text-slate-500 leading-relaxed italic">"{{ $bio }}"</p>
                            @endif
                        </div>
                    </div>
                @endfor
            </div>

            <div class="mt-10 text-center">
                <a href="{{ route('about') }}" class="btn-secondary">
                    Pelajari Visi & Cerita Kami di Halaman Tentang Kami &rarr;
                </a>
            </div>
        </div>
    </section>

    {{-- Kategori --}}
    <section id="kategori" class="bg-white py-16 sm:py-24">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="max-w-2xl">
                <p class="text-sm font-semibold uppercase tracking-wider text-brand-600">Kategori Soal</p>
                <h2 class="mt-2 text-3xl font-bold tracking-tight text-navy-900">Kelompok soal sesuai kisi-kisi CPNS.</h2>
            </div>

            <div class="mt-12 grid gap-6 md:grid-cols-3">
                @forelse($categories as $category)
                    <div class="card p-6">
                        <div class="flex items-center justify-between">
                            <h3 class="text-lg font-bold text-navy-900">{{ $category->name }}</h3>
                            <span class="badge-slate">{{ $category->children->count() }} subkategori</span>
                        </div>
                        @if($category->description)
                            <p class="mt-2 text-sm text-slate-500">{{ $category->description }}</p>
                        @endif
                        <ul class="mt-4 space-y-2">
                            @foreach($category->children as $child)
                                <li class="flex items-center gap-2 text-sm text-slate-600">
                                    <span class="h-1.5 w-1.5 rounded-full bg-brand-500"></span>
                                    {{ $child->name }}
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @empty
                    <p class="text-slate-500">Belum ada kategori.</p>
                @endforelse
            </div>
        </div>
    </section>

    {{-- Paket --}}
    <section id="paket" class="border-t border-slate-200 bg-slate-50 py-16 sm:py-24">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="mx-auto max-w-2xl text-center">
                <p class="text-sm font-semibold uppercase tracking-wider text-brand-600">Paket</p>
                <h2 class="mt-2 text-3xl font-bold tracking-tight text-navy-900">Pilih paket yang sesuai kebutuhan Anda.</h2>
                <p class="mt-4 text-slate-600">Mulai gratis, lanjutkan dengan paket berbayar saat kuota habis.</p>
            </div>

            <div class="mt-12 grid gap-6 md:grid-cols-3">
                @forelse($packages as $package)
                    @php($featured = $loop->index === 1)
                    <div class="card relative flex flex-col p-6 {{ $featured ? 'ring-2 ring-brand-600' : '' }}">
                        @if($featured)
                            <span class="absolute -top-3 left-6 badge-brand">Paling Populer</span>
                        @endif
                        <h3 class="text-lg font-bold text-navy-900">{{ $package->name }}</h3>
                        @if($package->description)
                            <p class="mt-2 text-sm text-slate-500">{{ $package->description }}</p>
                        @endif
                        <p class="mt-5 text-3xl font-extrabold tracking-tight text-navy-900">
                            {{ rupiah($package->price) }}
                        </p>
                        <p class="mt-1 text-sm text-slate-500">{{ $package->quota }} kali tes &middot; berlaku {{ $package->valid_days }} hari</p>
                        <a href="{{ route('register') }}" class="btn-brand mt-6 w-full {{ $featured ? '' : 'btn-secondary' }}">
                            Pilih Paket
                        </a>
                    </div>
                @empty
                    <p class="text-slate-500">Belum ada paket tersedia.</p>
                @endforelse
            </div>
        </div>
    </section>

    {{-- CTA --}}
    <section class="bg-navy-950 py-16 sm:py-20">
        <div class="mx-auto max-w-4xl px-4 text-center sm:px-6 lg:px-8">
            <h2 class="text-3xl font-bold tracking-tight text-white">Siap mengukur kesiapan Anda?</h2>
            <p class="mx-auto mt-4 max-w-xl text-navy-200">Buat akun sekarang dan kerjakan 5 simulasi tes gratis dengan sistem penilaian yang sesungguhnya.</p>
            <div class="mt-8 flex justify-center gap-3">
                @guest
                    <a href="{{ route('register') }}" class="btn-brand">Daftar Sekarang</a>
                @else
                    <a href="{{ $user->isAdmin() ? route('admin.dashboard') : route('user.dashboard') }}" class="btn-brand">Buka Dashboard</a>
                @endguest
            </div>
        </div>
    </section>

    {{-- Footer --}}
    <footer class="border-t border-slate-200 bg-white">
        <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-4 px-4 py-8 sm:flex-row sm:px-6 lg:px-8">
            <x-brand-logo />
            <p class="text-sm text-slate-500">&copy; {{ date('Y') }} {{ config('catlab.name') }}. Platform latihan & tryout CAT CPNS.</p>
        </div>
    </footer>
</x-layouts.public>
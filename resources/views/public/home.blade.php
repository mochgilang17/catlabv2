@php
    $user = auth()->user();
    // Foto founder diambil dari setting "Foto Founder 1", bukan slider hero.
    // slider_image_1 dipakai sebagai cadangan agar data lama tetap tampil.
    $founderPhoto = setting('founder_1_photo') ?: setting('slider_image_1');
    $founder = [
        'photo' => $founderPhoto ? public_url($founderPhoto) : public_url('foto/founder.png'),
        'name' => setting('founder_1_name', 'dr. Iskandar Ahmaddien'),
        'role' => setting('founder_1_title', 'ASN | Dosen'),
    ];
@endphp

<x-layouts.public title="Beranda">
    <x-public-header />

    <!-- Main Container: Soft Blue Gradient & Glassmorphism Background -->
    <div class="relative min-h-screen overflow-hidden bg-slate-50">
        
        <!-- Floating Hero Section -->
        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-8 pb-16 lg:pt-12 lg:pb-20 relative z-10">
            <!-- Glassmorphism Floating Hero Container -->
            <div class="relative overflow-hidden rounded-3xl border border-slate-200/70 bg-white p-6 shadow-xl shadow-slate-900/5 sm:p-10 lg:p-14">
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-10 lg:gap-12 items-center">

                    <!-- Left: Hero Text & Actions -->
                    <div class="flex flex-col items-center lg:items-start text-center lg:text-left">
                        <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-primary-50 border border-primary-100 text-xs font-bold uppercase tracking-wider text-primary-700 mb-5">
                            <span class="w-2 h-2 rounded-full bg-sky-500 animate-pulse"></span>
                            {{ setting('site_tagline', config('catlab.tagline')) }}
                        </div>

                        <h1 class="text-3xl sm:text-4xl lg:text-[42px] font-extrabold text-slate-900 leading-[1.2] tracking-tight">
                            Persiapkan Diri Menjadi ASN Bersama <br class="hidden sm:inline" />
                            <span class="relative inline-block text-slate-900 mt-1">
                                {{ setting('site_name', config('catlab.name')) }}
                                <!-- Decorative Underline -->
                                <svg class="absolute -bottom-2 left-0 w-full h-3 text-primary-500" viewBox="0 0 200 12" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M2 8.5C50 2 150 2 198 8.5" stroke="currentColor" stroke-width="4" stroke-linecap="round"/>
                                </svg>
                            </span>
                        </h1>

                        <p class="mt-5 text-sm sm:text-base text-slate-600 leading-relaxed max-w-xl">
                            {{ setting('site_description', config('catlab.description')) }}
                        </p>

                        <!-- Action Buttons (Pill-shaped) -->
                        <div class="mt-8 flex flex-wrap items-center justify-center lg:justify-start gap-4">
                            @guest
                                <a href="{{ route('register') }}" class="inline-flex items-center gap-2 px-7 py-3.5 rounded-full text-sm font-semibold text-white bg-sky-500 hover:bg-sky-600 transition-all duration-200 shadow-lg shadow-sky-200 hover:-translate-y-0.5">
                                    Daftar Disini
                                    <x-icon name="arrow-right" class="w-4 h-4" />
                                </a>
                            @else
                                <a href="{{ $user->isAdmin() ? route('admin.dashboard') : route('user.dashboard') }}" class="inline-flex items-center gap-2 px-7 py-3.5 rounded-full text-sm font-semibold text-white bg-slate-900 hover:bg-slate-800 transition-all duration-200 shadow-lg hover:-translate-y-0.5">
                                    Buka Dashboard Saya
                                    <x-icon name="arrow-right" class="w-4 h-4" />
                                </a>
                            @endguest
                        </div>

                        <!-- Note Info -->
                        <div class="mt-6 flex items-center gap-2 text-xs font-medium text-slate-500">
                            <x-icon name="check" class="w-4 h-4 text-emerald-500 shrink-0" />
                            <span>Tanpa biaya pendaftaran &middot; Dapatkan kuota gratis saat pertama kali bergabung.</span>
                        </div>
                    </div>

                    <!-- Right: Foto Founder + Leaderboard Mini -->
                    <div class="relative w-full flex flex-col items-center lg:items-end gap-5">
                        <div class="relative w-full max-w-md aspect-video">
                            <!-- Decorative Organic Background Arch -->
                            <div class="absolute inset-0 rounded-3xl bg-primary-200/60 rotate-1 scale-[0.98]"></div>

                            <!-- Main Frame dengan Glass Border -->
                            <div class="relative w-full h-full bg-white rounded-3xl overflow-hidden shadow-xl shadow-slate-900/10 border border-slate-200">
                                <img src="{{ $founder['photo'] }}"
                                     class="w-full h-full object-cover object-top"
                                     alt="Foto">
                            </div>
                        </div>

                        <!-- Leaderboard Mini -->
                        <div id="leaderboard" class="w-full max-w-md scroll-mt-24" x-data="{ tab: 'daily' }">
                            <div class="rounded-2xl border border-slate-200 bg-white/95 backdrop-blur-md shadow-lg shadow-slate-900/5 overflow-hidden">
                                <!-- Header -->
                                <div class="flex items-center justify-between gap-2 px-4 py-3 border-b border-slate-100 bg-slate-50/70">
                                    <span class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-700">
                                        <x-icon name="trophy" class="w-3.5 h-3.5 text-sky-500" /> Peringkat
                                    </span>
                                    <div class="inline-flex rounded-full border border-slate-200 bg-white p-0.5 shadow-sm">
                                        <button type="button" @click="tab = 'daily'"
                                                :class="tab === 'daily' ? 'bg-slate-900 text-white shadow' : 'text-slate-500 hover:text-slate-900'"
                                                class="rounded-full px-2.5 py-1 text-[10px] font-semibold transition-all">Hari</button>
                                        <button type="button" @click="tab = 'weekly'"
                                                :class="tab === 'weekly' ? 'bg-slate-900 text-white shadow' : 'text-slate-500 hover:text-slate-900'"
                                                class="rounded-full px-2.5 py-1 text-[10px] font-semibold transition-all">Minggu</button>
                                        <button type="button" @click="tab = 'monthly'"
                                                :class="tab === 'monthly' ? 'bg-slate-900 text-white shadow' : 'text-slate-500 hover:text-slate-900'"
                                                class="rounded-full px-2.5 py-1 text-[10px] font-semibold transition-all">Bulan</button>
                                    </div>
                                </div>

                                <!-- Harian -->
                                <ul x-show="tab === 'daily'" class="divide-y divide-slate-100 text-sm">
                                    @forelse($dailyRanking as $rank)
                                        @php($badge = match($loop->iteration) {
                                            1 => 'bg-amber-400 text-white',
                                            2 => 'bg-slate-300 text-slate-800',
                                            3 => 'bg-amber-600 text-white',
                                            default => 'bg-slate-100 text-slate-600'
                                        })
                                        <li class="flex items-center justify-between px-4 py-2.5">
                                            <div class="flex items-center gap-2.5 min-w-0">
                                                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-lg text-[10px] font-extrabold {{ $badge }}">#{{ $loop->iteration }}</span>
                                                <span class="truncate text-xs font-semibold text-slate-800">{{ $rank->user?->name ?? 'Peserta' }}</span>
                                            </div>
                                            <span class="text-xs font-extrabold text-sky-600 shrink-0">{{ number_format($rank->total_score, 0) }}</span>
                                        </li>
                                    @empty
                                        <li class="px-4 py-5 text-center text-xs text-slate-400">Belum ada data hari ini.</li>
                                    @endforelse
                                </ul>

                                <!-- Mingguan -->
                                <ul x-show="tab === 'weekly'" x-cloak class="divide-y divide-slate-100 text-sm">
                                    @forelse($weeklyRanking as $rank)
                                        @php($badge = match($loop->iteration) {
                                            1 => 'bg-amber-400 text-white',
                                            2 => 'bg-slate-300 text-slate-800',
                                            3 => 'bg-amber-600 text-white',
                                            default => 'bg-slate-100 text-slate-600'
                                        })
                                        <li class="flex items-center justify-between px-4 py-2.5">
                                            <div class="flex items-center gap-2.5 min-w-0">
                                                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-lg text-[10px] font-extrabold {{ $badge }}">#{{ $loop->iteration }}</span>
                                                <span class="truncate text-xs font-semibold text-slate-800">{{ $rank->user?->name ?? 'Peserta' }}</span>
                                            </div>
                                            <span class="text-xs font-extrabold text-sky-600 shrink-0">{{ number_format($rank->total_score, 0) }}</span>
                                        </li>
                                    @empty
                                        <li class="px-4 py-5 text-center text-xs text-slate-400">Belum ada data minggu ini.</li>
                                    @endforelse
                                </ul>

                                <!-- Bulanan -->
                                <ul x-show="tab === 'monthly'" x-cloak class="divide-y divide-slate-100 text-sm">
                                    @forelse($monthlyRanking as $rank)
                                        @php($badge = match($loop->iteration) {
                                            1 => 'bg-amber-400 text-white',
                                            2 => 'bg-slate-300 text-slate-800',
                                            3 => 'bg-amber-600 text-white',
                                            default => 'bg-slate-100 text-slate-600'
                                        })
                                        <li class="flex items-center justify-between px-4 py-2.5">
                                            <div class="flex items-center gap-2.5 min-w-0">
                                                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-lg text-[10px] font-extrabold {{ $badge }}">#{{ $loop->iteration }}</span>
                                                <span class="truncate text-xs font-semibold text-slate-800">{{ $rank->user?->name ?? 'Peserta' }}</span>
                                            </div>
                                            <span class="text-xs font-extrabold text-sky-600 shrink-0">{{ number_format($rank->total_score, 0) }}</span>
                                        </li>
                                    @empty
                                        <li class="px-4 py-5 text-center text-xs text-slate-400">Belum ada data bulan ini.</li>
                                    @endforelse
                                </ul>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </section>

        <!-- Kenapa CATLAB Beda Section -->
        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-4">
            <div class="text-center max-w-2xl mx-auto">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-100 text-emerald-700 text-xs font-bold uppercase tracking-wider mb-2">
                    <x-icon name="shield" class="w-3.5 h-3.5" /> Pembeda CATLAB
                </span>
                <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                    Kenapa CATLAB Berbeda?
                </h2>
            </div>

            <div class="mt-8 grid grid-cols-1 gap-4 sm:grid-cols-2 max-w-4xl mx-auto">
                <div class="flex items-start gap-4 rounded-2xl border border-slate-100 bg-white/90 backdrop-blur-md p-5 shadow-lg shadow-sky-100/30">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-sky-100 text-sky-600">
                        <x-icon name="shield" class="w-5 h-5" />
                    </span>
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Semirip Mungkin dengan CAT BKN</h3>
                        <p class="mt-1 text-xs text-slate-500 leading-relaxed">
                            Simulasi dirancang menyerupai tampilan dan alur ujian CAT BKN yang sebenarnya, sehingga Anda terbiasa sebelum hari-H.
                        </p>
                    </div>
                </div>

                <div class="flex items-start gap-4 rounded-2xl border border-slate-100 bg-white/90 backdrop-blur-md p-5 shadow-lg shadow-sky-100/30">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-emerald-600">
                        <x-icon name="users" class="w-5 h-5" />
                    </span>
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Dibangun oleh Founder &amp; Co-Founder ASN</h3>
                        <p class="mt-1 text-xs text-slate-500 leading-relaxed">
                            Dikembangkan oleh founder dan co-founder yang berlatar belakang ASN, memahami langsung standar dan kebutuhan peserta.
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Paket Section (Modern Showcase) -->
        <section id="paket" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
            <div class="text-center max-w-2xl mx-auto">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-sky-100 text-sky-700 text-xs font-bold uppercase tracking-wider mb-2">
                    Pilihan Paket
                </span>
                <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                    Investasi Terbaik untuk Kelulusan NIP
                </h2>
                <p class="mt-2 text-sm text-slate-500">
                    Beli paket sesuai kebutuhan tryout Anda. Kuota aktif selamanya tanpa batas waktu.
                </p>
            </div>

            <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                @forelse($packages as $package)
                    @php($comingSoon = $package->coming_soon || ! $package->is_active)
                    <div class="relative bg-white rounded-3xl p-7 border {{ $comingSoon ? 'border-dashed border-slate-200 opacity-90' : 'border-sky-500 ring-2 ring-sky-400 shadow-xl shadow-sky-100' }} flex flex-col justify-between hover:shadow-xl transition-all">
                        @if($comingSoon)
                            <span class="absolute -top-3.5 left-1/2 -translate-x-1/2 px-3.5 py-1 rounded-full bg-slate-400 text-white text-[11px] font-bold uppercase tracking-wider shadow-sm">
                                Coming Soon
                            </span>
                        @else
                            <span class="absolute -top-3.5 left-1/2 -translate-x-1/2 px-3.5 py-1 rounded-full bg-sky-500 text-white text-[11px] font-bold uppercase tracking-wider shadow-sm">
                                Tersedia Sekarang
                            </span>
                        @endif

                        <div>
                            <h3 class="text-lg font-bold text-slate-900">{{ $package->name }}</h3>
                            @if($package->description)
                                <p class="mt-1.5 text-xs text-slate-500">{{ $package->description }}</p>
                            @endif

                            <div class="mt-5">
                                <span class="text-3xl font-extrabold text-slate-900">{{ rupiah($package->price) }}</span>
                                <span class="text-xs text-slate-400">/ paket</span>
                            </div>

                            <div class="mt-6 border-t border-slate-100 pt-5">
                                <p class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-3">Benefit Termasuk:</p>
                                <ul class="space-y-2.5 text-xs sm:text-sm text-slate-600">
                                    <li class="flex items-center gap-2">
                                        <x-icon name="check" class="w-4 h-4 text-emerald-500 shrink-0" />
                                        <span><strong>{{ $package->quota }} kali</strong> simulasi tes</span>
                                    </li>
                                    <li class="flex items-center gap-2">
                                        <x-icon name="check" class="w-4 h-4 text-emerald-500 shrink-0" />
                                        <span>Masa aktif <strong>selamanya</strong></span>
                                    </li>
                                    @if(!empty($package->features))
                                        @foreach($package->features as $feature)
                                            <li class="flex items-center gap-2">
                                                <x-icon name="check" class="w-4 h-4 text-emerald-500 shrink-0" />
                                                <span>{{ $feature }}</span>
                                            </li>
                                        @endforeach
                                    @endif
                                </ul>
                            </div>
                        </div>

                        <div class="mt-8">
                            @if($comingSoon)
                                <button type="button" disabled
                                        class="w-full inline-flex items-center justify-center py-3 rounded-full text-xs sm:text-sm font-semibold bg-slate-100 text-slate-400 cursor-not-allowed">
                                    Segera Hadir
                                </button>
                            @else
                                @auth
                                    <a href="{{ route('user.transactions.create', $package) }}" class="w-full inline-flex items-center justify-center py-3 rounded-full text-xs sm:text-sm font-semibold transition-all bg-sky-500 hover:bg-sky-600 text-white shadow-md shadow-sky-200">
                                        Pilih Paket Ini
                                    </a>
                                @else
                                    <a href="{{ route('register') }}" class="w-full inline-flex items-center justify-center py-3 rounded-full text-xs sm:text-sm font-semibold transition-all bg-sky-500 hover:bg-sky-600 text-white shadow-md shadow-sky-200">
                                        Pilih Paket Ini
                                    </a>
                                @endauth
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="text-slate-400 text-sm text-center col-span-full">Belum ada paket tersedia.</p>
                @endforelse
            </div>
        </section>
        <!-- Floating Stats Bar (Elevated Horizontal Card) -->
            <div class="mt-10 lg:mt-12 bg-white rounded-2xl p-6 sm:p-8 shadow-card border border-slate-200/70">
                <div class="grid grid-cols-2 md:grid-cols-4 gap-6 divide-y md:divide-y-0 md:divide-x divide-slate-100">
                </div>
            </div>
        <!-- CTA Section -->
        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
            <div class="bg-gradient-to-r from-slate-900 via-navy-950 to-slate-900 rounded-3xl p-8 sm:p-14 text-center text-white relative overflow-hidden shadow-2xl">
                <div class="relative z-10 max-w-2xl mx-auto">
                    <h2 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold tracking-tight">
                        Siap Mengukur Kesiapan Anda Hari Ini?
                    </h2>
                    <p class="mt-4 text-sm sm:text-base text-slate-300 leading-relaxed">
                        Bergabung sekarang untuk mendapatkan akses langsung ke 5 kali simulasi tes gratis dengan analisis hasil instan.
                    </p>
                    <div class="mt-8 flex justify-center gap-4">
                        @guest
                            <a href="{{ route('register') }}" class="px-8 py-3.5 rounded-full text-sm font-bold text-slate-900 bg-white hover:bg-slate-100 transition-all shadow-lg hover:-translate-y-0.5">
                                Daftar Akun Gratis
                            </a>
                        @else
                            <a href="{{ $user->isAdmin() ? route('admin.dashboard') : route('user.dashboard') }}" class="px-8 py-3.5 rounded-full text-sm font-bold text-white bg-sky-500 hover:bg-sky-600 transition-all shadow-lg hover:-translate-y-0.5">
                                Buka Dashboard
                            </a>
                        @endguest
                    </div>
                </div>
            </div>
        </section>

    </div>

    <!-- Footer -->
    <footer class="border-t border-slate-200 bg-white">
        <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-4 px-4 py-8 sm:flex-row sm:px-6 lg:px-8 text-xs text-slate-500">
            <x-brand-logo />
            <p>&copy; {{ date('Y') }} {{ setting('site_name', config('catlab.name')) }}. Platform latihan & tryout CAT CPNS.</p>
        </div>
    </footer>
</x-layouts.public>

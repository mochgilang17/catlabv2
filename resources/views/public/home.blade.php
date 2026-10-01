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

    <!-- Main Container: Soft Blue Gradient & Glassmorphism Background -->
    <div class="relative overflow-hidden bg-gradient-to-br from-sky-50 via-white to-sky-50/40 min-h-screen">
        
        <!-- Floating Hero Section -->
        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-8 pb-16 lg:pt-12 lg:pb-20 relative z-10">
            <!-- Glassmorphism Floating Hero Container -->
            <div class="bg-white/70 backdrop-blur-xl rounded-3xl p-6 sm:p-10 lg:p-14 shadow-2xl shadow-sky-100/60 border border-white/80">
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-10 lg:gap-12 items-center">

                    <!-- Left: Hero Text & Actions -->
                    <div class="flex flex-col items-center lg:items-start text-center lg:text-left">
                        <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-sky-100/70 border border-sky-200/60 text-xs font-bold uppercase tracking-wider text-sky-700 mb-5">
                            <span class="w-2 h-2 rounded-full bg-sky-500 animate-pulse"></span>
                            {{ setting('site_tagline', config('catlab.tagline')) }}
                        </div>

                        <h1 class="text-3xl sm:text-4xl lg:text-[42px] font-extrabold text-slate-900 leading-[1.2] tracking-tight">
                            Persiapkan Diri Menjadi ASN Bersama <br class="hidden sm:inline" />
                            <span class="relative inline-block text-slate-900 mt-1">
                                {{ setting('site_name', config('catlab.name')) }}
                                <!-- Decorative Underline -->
                                <svg class="absolute -bottom-2 left-0 w-full h-3 text-sky-400" viewBox="0 0 200 12" fill="none" xmlns="http://www.w3.org/2000/svg">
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
                                    Mulai Tes Gratis (5x)
                                    <x-icon name="arrow-right" class="w-4 h-4" />
                                </a>
                                <a href="{{ route('login') }}" class="inline-flex items-center gap-2 px-7 py-3.5 rounded-full text-sm font-semibold text-slate-800 bg-white hover:bg-slate-50 border border-slate-200 transition-all duration-200 shadow-sm hover:-translate-y-0.5">
                                    Masuk ke Akun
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

                    <!-- Right: Dynamic Slider (Medium, Landscape 16:9) -->
                    <div class="relative w-full flex justify-center lg:justify-end">
                        <div class="relative w-full max-w-md aspect-video">
                            <!-- Decorative Organic Background Arch -->
                            <div class="absolute inset-0 bg-sky-300 rounded-3xl transform rotate-1 scale-[0.98] opacity-50 filter blur-sm"></div>

                            <!-- Main Frame Slider with Glass Border -->
                            <div class="relative w-full h-full bg-white rounded-3xl overflow-hidden shadow-xl shadow-sky-200/50 border-4 border-white">
                                @if(count($sliderImages) > 0)
                                    @php
                                        $sliderUrls = array_map(fn($img) => asset('storage/' . $img), array_values($sliderImages));
                                    @endphp
                                    <div x-data="{
                                            active: 0,
                                            images: @js($sliderUrls),
                                            init() {
                                                if (this.images.length > 1) {
                                                    setInterval(() => {
                                                        this.active = (this.active + 1) % this.images.length;
                                                    }, 4000);
                                                }
                                            }
                                         }" class="relative w-full h-full overflow-hidden">

                                        @foreach($sliderUrls as $i => $url)
                                            <div
                                                x-show="active === {{ $i }}"
                                                x-transition:enter="transition ease-in-out duration-700"
                                                x-transition:enter-start="opacity-0 translate-x-8"
                                                x-transition:enter-end="opacity-100 translate-x-0"
                                                x-transition:leave="transition ease-in-out duration-700"
                                                x-transition:leave-start="opacity-100 translate-x-0"
                                                x-transition:leave-end="opacity-0 -translate-x-8"
                                                @if($i !== 0) style="display:none;" @endif
                                                class="absolute inset-0">
                                                <img src="{{ $url }}"
                                                     class="w-full h-full object-cover"
                                                     alt="CATLAB Showcase {{ $i + 1 }}">
                                            </div>
                                        @endforeach

                                        <!-- Dots Indicator -->
                                        <div class="absolute bottom-3 left-0 right-0 flex justify-center gap-2 z-10">
                                            @foreach($sliderUrls as $i => $url)
                                                <button type="button" @click="active = {{ $i }}"
                                                        class="h-2 rounded-full transition-all duration-300"
                                                        :class="active === {{ $i }} ? 'w-6 bg-white shadow-sm' : 'w-2 bg-white/60 hover:bg-white/90'"></button>
                                            @endforeach
                                        </div>
                                    </div>
                                @else
                                    <div class="w-full h-full flex flex-col items-center justify-center p-8 text-center bg-gradient-to-tr from-sky-50 to-white">
                                        <div class="w-16 h-16 rounded-2xl bg-sky-100 flex items-center justify-center text-sky-600 mb-4 shadow-inner">
                                            <x-icon name="trophy" class="w-8 h-8" />
                                        </div>
                                        <h3 class="text-base font-bold text-slate-800">Simulasi CAT CPNS</h3>
                                        <p class="mt-1 text-xs text-slate-500 max-w-xs leading-relaxed">
                                            Latihan soal TWK, TIU, dan TKP berstandar resmi Badan Kepegawaian Negara.
                                        </p>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                </div>
            </div>

            <!-- Floating Stats Bar (Elevated Horizontal Card) -->
            <div class="mt-10 lg:mt-12 bg-white/80 backdrop-blur-md rounded-2xl p-6 sm:p-8 shadow-xl shadow-slate-200/50 border border-white">
                <div class="grid grid-cols-2 md:grid-cols-4 gap-6 divide-y md:divide-y-0 md:divide-x divide-slate-100">
                    
                    <div class="flex flex-col items-center text-center pt-3 md:pt-0">
                        <span class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">{{ number_format($totalUsers) }}<span class="text-sky-500">+</span></span>
                        <span class="text-xs font-medium text-slate-500 mt-1">Pejuang Terdaftar</span>
                    </div>

                    <div class="flex flex-col items-center text-center pt-3 md:pt-0">
                        <span class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">3<span class="text-sky-500"> Subtes</span></span>
                        <span class="text-xs font-medium text-slate-500 mt-1">TWK, TIU & TKP</span>
                    </div>

                    <div class="flex flex-col items-center text-center pt-3 md:pt-0">
                        <span class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">100<span class="text-sky-500">%</span></span>
                        <span class="text-xs font-medium text-slate-500 mt-1">Standar Resmi BKN</span>
                    </div>

                    <div class="flex flex-col items-center text-center pt-3 md:pt-0">
                        <span class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Real<span class="text-sky-500">-Time</span></span>
                        <span class="text-xs font-medium text-slate-500 mt-1">Timer & Scoring</span>
                    </div>

                </div>
            </div>
        </section>

        <!-- Leaderboard Section -->
        <section id="leaderboard" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 lg:py-16">
            <div class="text-center max-w-2xl mx-auto">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-sky-100 text-sky-700 text-xs font-bold uppercase tracking-wider mb-2">
                    <x-icon name="trophy" class="w-3.5 h-3.5" /> Peringkat Tryout
                </span>
                <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                    Leaderboard CATLAB
                </h2>
                <p class="mt-2 text-sm text-slate-500">
                    Akumulasi nilai tertinggi dari peserta yang telah menyelesaikan simulasi.
                </p>
            </div>

            <div class="mt-8" x-data="{ tab: 'weekly' }">
                <!-- Toggle Switch (Pill) -->
                <div class="flex justify-center mb-6">
                    <div class="inline-flex rounded-full border border-slate-200 bg-white/80 backdrop-blur-md p-1 shadow-sm">
                        <button @click="tab = 'weekly'"
                                :class="tab === 'weekly' ? 'bg-slate-900 text-white shadow' : 'text-slate-600 hover:text-slate-900'"
                                class="rounded-full px-5 py-2 text-xs sm:text-sm font-semibold transition-all">
                            Minggu Ini
                        </button>
                        <button @click="tab = 'monthly'"
                                :class="tab === 'monthly' ? 'bg-slate-900 text-white shadow' : 'text-slate-600 hover:text-slate-900'"
                                class="rounded-full px-5 py-2 text-xs sm:text-sm font-semibold transition-all">
                            Bulan Ini
                        </button>
                    </div>
                </div>

                <div class="max-w-2xl mx-auto">
                    <!-- Weekly Tab -->
                    <div x-show="tab === 'weekly'" class="bg-white/90 backdrop-blur-md rounded-2xl overflow-hidden shadow-xl shadow-sky-100/40 border border-slate-100">
                        <div class="border-b border-slate-100 bg-slate-50/60 px-6 py-3.5 flex items-center justify-between text-xs font-bold uppercase tracking-wider text-slate-400">
                            <span>Peringkat</span>
                            <span>Total Nilai</span>
                        </div>
                        <ul class="divide-y divide-slate-100 text-sm">
                            @forelse($weeklyRanking as $rank)
                                @php
                                    $badge = match($loop->iteration) {
                                        1 => 'bg-amber-400 text-white ring-2 ring-amber-200',
                                        2 => 'bg-slate-300 text-slate-800',
                                        3 => 'bg-amber-600 text-white',
                                        default => 'bg-slate-100 text-slate-600'
                                    };
                                @endphp
                                <li class="flex items-center justify-between px-6 py-4 hover:bg-slate-50/50 transition-colors">
                                    <div class="flex items-center gap-3.5">
                                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl text-xs font-extrabold {{ $badge }}">
                                            #{{ $loop->iteration }}
                                        </span>
                                        <div>
                                            <p class="font-bold text-slate-900">{{ $rank->user?->name ?? 'Peserta' }}</p>
                                            <p class="text-xs text-slate-400">Peserta CATLAB</p>
                                        </div>
                                    </div>
                                    <div class="text-right">
                                        <span class="text-base font-extrabold text-sky-600">{{ number_format($rank->total_score, 0) }}</span>
                                        <span class="text-xs font-medium text-slate-400 block">poin</span>
                                    </div>
                                </li>
                            @empty
                                <li class="p-8 text-center text-sm text-slate-400">Belum ada data pengerjaan minggu ini.</li>
                            @endforelse
                        </ul>
                    </div>

                    <!-- Monthly Tab -->
                    <div x-show="tab === 'monthly'" class="bg-white/90 backdrop-blur-md rounded-2xl overflow-hidden shadow-xl shadow-sky-100/40 border border-slate-100" x-cloak>
                        <div class="border-b border-slate-100 bg-slate-50/60 px-6 py-3.5 flex items-center justify-between text-xs font-bold uppercase tracking-wider text-slate-400">
                            <span>Peringkat</span>
                            <span>Total Nilai</span>
                        </div>
                        <ul class="divide-y divide-slate-100 text-sm">
                            @forelse($monthlyRanking as $rank)
                                @php
                                    $badge = match($loop->iteration) {
                                        1 => 'bg-amber-400 text-white ring-2 ring-amber-200',
                                        2 => 'bg-slate-300 text-slate-800',
                                        3 => 'bg-amber-600 text-white',
                                        default => 'bg-slate-100 text-slate-600'
                                    };
                                @endphp
                                <li class="flex items-center justify-between px-6 py-4 hover:bg-slate-50/50 transition-colors">
                                    <div class="flex items-center gap-3.5">
                                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl text-xs font-extrabold {{ $badge }}">
                                            #{{ $loop->iteration }}
                                        </span>
                                        <div>
                                            <p class="font-bold text-slate-900">{{ $rank->user?->name ?? 'Peserta' }}</p>
                                            <p class="text-xs text-slate-400">Peserta CATLAB</p>
                                        </div>
                                    </div>
                                    <div class="text-right">
                                        <span class="text-base font-extrabold text-sky-600">{{ number_format($rank->total_score, 0) }}</span>
                                        <span class="text-xs font-medium text-slate-400 block">poin</span>
                                    </div>
                                </li>
                            @empty
                                <li class="p-8 text-center text-sm text-slate-400">Belum ada data pengerjaan bulan ini.</li>
                            @endforelse
                        </ul>
                    </div>
                </div>
            </div>
        </section>

        <!-- Kategori Section (Elevated Cards Grid) -->
        <section id="kategori" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
            <div class="text-center max-w-2xl mx-auto">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-sky-100 text-sky-700 text-xs font-bold uppercase tracking-wider mb-2">
                    Materi Ujian
                </span>
                <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                    Kategori & Kisi-Kisi Soal
                </h2>
                <p class="mt-2 text-sm text-slate-500">
                    Sistem soal disusun dinamis sesuai dengan kompetensi dasar Seleksi Calon Pegawai Negeri Sipil.
                </p>
            </div>

            <div class="mt-12 grid gap-6 md:grid-cols-3">
                @forelse($categories as $category)
                    <div class="group bg-white/80 backdrop-blur-md rounded-2xl p-6 border border-slate-100 shadow-lg shadow-slate-100/60 hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                        <div class="flex items-center justify-between">
                            <h3 class="text-lg font-bold text-slate-900 group-hover:text-sky-600 transition-colors">{{ $category->name }}</h3>
                            <span class="px-2.5 py-1 rounded-full bg-sky-50 text-sky-700 text-xs font-semibold">{{ $category->children->count() }} sub</span>
                        </div>
                        @if($category->description)
                            <p class="mt-2 text-xs sm:text-sm text-slate-500">{{ $category->description }}</p>
                        @endif
                        <ul class="mt-4 space-y-2 border-t border-slate-100 pt-4">
                            @foreach($category->children as $child)
                                <li class="flex items-center gap-2 text-xs sm:text-sm text-slate-600">
                                    <span class="h-1.5 w-1.5 rounded-full bg-sky-500 shrink-0"></span>
                                    {{ $child->name }}
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @empty
                    <p class="text-slate-400 text-sm text-center col-span-3">Belum ada kategori soal.</p>
                @endforelse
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

            <div class="mt-12 grid gap-6 md:grid-cols-3">
                @forelse($packages as $package)
                    @php($featured = $loop->index === 1)
                    <div class="relative bg-white rounded-3xl p-7 border {{ $featured ? 'border-sky-500 ring-2 ring-sky-400 shadow-xl shadow-sky-100' : 'border-slate-100 shadow-lg' }} flex flex-col justify-between hover:shadow-xl transition-all">
                        @if($featured)
                            <span class="absolute -top-3.5 left-1/2 -translate-x-1/2 px-3.5 py-1 rounded-full bg-sky-500 text-white text-[11px] font-bold uppercase tracking-wider shadow-sm">
                                Rekomendasi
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
                            <a href="{{ route('register') }}" class="w-full inline-flex items-center justify-center py-3 rounded-full text-xs sm:text-sm font-semibold transition-all {{ $featured ? 'bg-sky-500 hover:bg-sky-600 text-white shadow-md shadow-sky-200' : 'bg-slate-900 hover:bg-slate-800 text-white' }}">
                                Pilih Paket Ini
                            </a>
                        </div>
                    </div>
                @empty
                    <p class="text-slate-400 text-sm text-center col-span-3">Belum ada paket tersedia.</p>
                @endforelse
            </div>
        </section>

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

<x-layouts.public title="Tentang Kami">
    <x-public-header />

    <!-- Hero Section -->
    <section class="relative bg-gradient-to-br from-sky-50 to-white py-20 overflow-hidden">
        <div class="max-w-7xl mx-auto px-6 text-center">
            <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-sky-100 text-sky-700 text-xs font-bold uppercase tracking-wider mb-4">
                Tentang Kami
            </span>
            <h1 class="text-4xl sm:text-5xl font-extrabold text-slate-900 tracking-tight">Dedikasi untuk <span class="text-sky-500">Masa Depan Anda</span></h1>
            <p class="mt-6 text-lg text-slate-600 max-w-2xl mx-auto">
                CATLAB hadir untuk mempermudah akses latihan tryout CPNS berkualitas dengan sistem yang akurat dan standar ujian BKN.
            </p>
        </div>
    </section>

    <!-- Section Founders -->
    <section class="py-20 bg-white">
        <div class="mx-auto max-w-7xl px-6">
            <div class="text-center mb-16">
                <h2 class="text-3xl font-bold text-slate-900">Tim di Balik CATLAB</h2>
                <p class="mt-3 text-slate-500">Profesional dan praktisi yang siap mendampingi perjalanan karier ASN Anda.</p>
            </div>

            <div class="grid md:grid-cols-3 gap-8">
                @for($i = 1; $i <= 3; $i++)
                    @php
                        $photo = setting("founder_{$i}_photo");
                        $name = setting("founder_{$i}_name", "Founder $i");
                        $title = setting("founder_{$i}_title", "Co-Founder");
                        $bio = setting("founder_{$i}_bio", "");
                    @endphp
                    <div class="group flex flex-col items-center p-8 rounded-3xl bg-slate-50 border border-slate-100 shadow-sm hover:shadow-xl transition-all duration-300">
                        <div class="h-32 w-32 rounded-full overflow-hidden border-4 border-white shadow-md mb-6">
                            @if($photo)
                                <img src="{{ asset('storage/' . $photo) }}" alt="{{ $name }}" class="h-full w-full object-cover">
                            @else
                                <div class="h-full w-full bg-slate-200 flex items-center justify-center text-slate-400">
                                    <x-icon name="user-circle" class="h-16 w-16" />
                                </div>
                            @endif
                        </div>
                        <h3 class="text-xl font-bold text-slate-900">{{ $name }}</h3>
                        <p class="text-sm font-semibold text-sky-600 mt-1">{{ $title }}</p>
                        <p class="mt-4 text-center text-sm text-slate-600 leading-relaxed">"{{ $bio }}"</p>
                    </div>
                @endfor
            </div>
        </div>
    </section>

    <!-- Stats -->
    <section class="py-16 bg-slate-900 text-white">
        <div class="mx-auto max-w-7xl px-6 grid grid-cols-2 md:grid-cols-3 gap-8">
            <div class="text-center">
                <p class="text-4xl font-extrabold">{{ number_format($stats['total_users']) }}+</p>
                <p class="mt-2 text-sm text-slate-400">Peserta Terdaftar</p>
            </div>
            <div class="text-center">
                <p class="text-4xl font-extrabold">{{ number_format($stats['total_tests']) }}+</p>
                <p class="mt-2 text-sm text-slate-400">Tryout Selesai</p>
            </div>
            <div class="text-center col-span-2 md:col-span-1">
                <p class="text-4xl font-extrabold">{{ number_format($stats['total_questions']) }}+</p>
                <p class="mt-2 text-sm text-slate-400">Bank Soal</p>
            </div>
        </div>
    </section>

    <!-- Contact -->
    <section class="py-20 bg-slate-50">
        <div class="mx-auto max-w-7xl px-6 grid lg:grid-cols-2 gap-12">
            <div class="space-y-6">
                <h2 class="text-3xl font-bold text-slate-900">Hubungi Kami</h2>
                <div class="space-y-4">
                    <div class="flex items-center gap-4 p-4 bg-white rounded-xl shadow-sm border border-slate-100">
                        <x-icon name="mail" class="w-6 h-6 text-sky-500" />
                        <span class="text-slate-700">{{ setting('contact_email') }}</span>
                    </div>
                    <div class="flex items-center gap-4 p-4 bg-white rounded-xl shadow-sm border border-slate-100">
                        <x-icon name="whatsapp" class="w-6 h-6 text-sky-500" />
                        <span class="text-slate-700">{{ setting('contact_phone') }}</span>
                    </div>
                    <div class="flex items-center gap-4 p-4 bg-white rounded-xl shadow-sm border border-slate-100">
                        <x-icon name="map-pin" class="w-6 h-6 text-sky-500" />
                        <span class="text-slate-700">{{ setting('contact_address') }}</span>
                    </div>
                </div>
            </div>

            <div class="space-y-6">
                <h2 class="text-3xl font-bold text-slate-900">Sosial Media</h2>
                <div class="grid grid-cols-2 gap-4">
                    @foreach(['instagram', 'tiktok', 'youtube', 'telegram'] as $soc)
                        @if($val = setting('social_' . $soc))
                            <a href="#" class="p-4 bg-white rounded-xl border border-slate-100 shadow-sm hover:border-sky-300 transition-all flex items-center gap-3">
                                <x-icon :name="$soc" class="w-5 h-5 text-sky-500" />
                                <span class="font-semibold text-slate-700">{{ $val }}</span>
                            </a>
                        @endif
                    @endforeach
                </div>
            </div>
        </div>
    </section>
</x-layouts.public>

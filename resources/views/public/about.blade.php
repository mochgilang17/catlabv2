<x-layouts.public title="Tentang Kami">
    <x-public-header />

    {{-- Hero Tentang Kami --}}
    <section class="bg-navy-950 py-20 text-white">
        <div class="mx-auto max-w-7xl px-4 text-center sm:px-6 lg:px-8">
            <h1 class="text-4xl font-extrabold tracking-tight sm:text-5xl">Tentang CATLAB</h1>
            <p class="mx-auto mt-4 max-w-2xl text-lg text-navy-200">
                Partner terpercaya para pejuang NIP untuk menaklukkan ujian CPNS dengan simulasi yang akurat dan terstandar.
            </p>
        </div>
    </section>

    {{-- Section Founders (3 Founders) --}}
    <section class="bg-white py-16 sm:py-24">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="mx-auto max-w-2xl text-center">
                <span class="text-sm font-semibold uppercase tracking-wider text-brand-600">The Founders & Team</span>
                <h2 class="mt-2 text-3xl font-bold tracking-tight text-navy-900 sm:text-4xl">Tim di Balik CATLAB</h2>
                <p class="mt-3 text-slate-600">Didirikan oleh profesional dan praktisi yang berikhtiar mempermudah kelulusan peserta CPNS.</p>
            </div>

            <div class="mt-12 grid gap-8 md:grid-cols-3">
                @for($i = 1; $i <= 3; $i++)
                    @php
                        $photo = setting("founder_{$i}_photo");
                        $name = setting("founder_{$i}_name", "Founder $i");
                        $title = setting("founder_{$i}_title", "Co-Founder");
                        $bio = setting("founder_{$i}_bio", "");
                    @endphp
                    <div class="card overflow-hidden">
                        <div class="aspect-[4/5] bg-slate-100 relative overflow-hidden">
                            @if($photo)
                                <img src="{{ asset('storage/' . $photo) }}" alt="{{ $name }}" class="h-full w-full object-cover">
                            @else
                                <div class="flex h-full w-full items-center justify-center bg-navy-950 text-slate-400">
                                    <x-icon name="user-circle" class="h-24 w-24 opacity-30 text-white" />
                                </div>
                            @endif
                        </div>
                        <div class="p-6">
                            <h3 class="text-xl font-bold text-navy-900">{{ $name }}</h3>
                            <p class="text-sm font-semibold text-brand-600 mt-1">{{ $title }}</p>
                            @if($bio)
                                <p class="mt-4 text-sm text-slate-600 leading-relaxed italic">"{{ $bio }}"</p>
                            @endif
                        </div>
                    </div>
                @endfor
            </div>
        </div>
    </section>

    {{-- Statistik --}}
    <section class="bg-slate-50 py-16">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-2 gap-8 md:grid-cols-3">
                <div class="text-center">
                    <p class="text-4xl font-extrabold text-navy-900">{{ number_format($stats['total_users']) }}+</p>
                    <p class="mt-2 text-sm font-medium text-slate-500">Pejuang Terdaftar</p>
                </div>
                <div class="text-center">
                    <p class="text-4xl font-extrabold text-navy-900">{{ number_format($stats['total_tests']) }}+</p>
                    <p class="mt-2 text-sm font-medium text-slate-500">Tes Diselesaikan</p>
                </div>
                <div class="text-center">
                    <p class="text-4xl font-extrabold text-navy-900">{{ number_format($stats['total_questions']) }}+</p>
                    <p class="mt-2 text-sm font-medium text-slate-500">Bank Soal Aktif</p>
                </div>
            </div>
        </div>
    </section>

    {{-- Lokasi & Kontak --}}
    <section class="bg-white py-16 sm:py-24">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="grid gap-12 lg:grid-cols-3">
                {{-- Alamat --}}
                <div class="card p-8">
                    <span class="inline-flex h-12 w-12 items-center justify-center rounded-xl bg-navy-50 text-navy-600">
                        <x-icon name="building" class="h-6 w-6" />
                    </span>
                    <h3 class="mt-6 text-lg font-bold text-navy-900">Kantor Kami</h3>
                    <p class="mt-2 text-slate-600 leading-relaxed">
                        {{ setting('contact_address', 'Jl. Pendidikan No. 88, Jakarta Selatan, Indonesia') }}
                    </p>
                </div>

                {{-- Kontak --}}
                <div class="card p-8 border-brand-200 ring-1 ring-brand-50 bg-brand-50/30">
                    <span class="inline-flex h-12 w-12 items-center justify-center rounded-xl bg-brand-600 text-white">
                        <x-icon name="currency" class="h-6 w-6" />
                    </span>
                    <h3 class="mt-6 text-lg font-bold text-navy-900">Hubungi Kami</h3>
                    <div class="mt-2 space-y-1">
                        <p class="text-slate-600">WA: {{ setting('contact_phone', '081234567890') }}</p>
                        <p class="text-slate-600">Email: {{ setting('contact_email', 'support@catlab.test') }}</p>
                    </div>
                </div>

                {{-- Sosial Media --}}
                <div class="card p-8">
                    <span class="inline-flex h-12 w-12 items-center justify-center rounded-xl bg-navy-50 text-navy-600">
                        <x-icon name="trophy" class="h-6 w-6" />
                    </span>
                    <h3 class="mt-6 text-lg font-bold text-navy-900">Ikuti Kami</h3>
                    <div class="mt-3 grid grid-cols-2 gap-3">
                        <div class="text-sm text-slate-500 font-medium">IG: <span class="text-navy-900">{{ setting('social_instagram', '@catlab.id') }}</span></div>
                        <div class="text-sm text-slate-500 font-medium">TikTok: <span class="text-navy-900">{{ setting('social_tiktok', '@catlab.official') }}</span></div>
                        <div class="text-sm text-slate-500 font-medium">YT: <span class="text-navy-900">{{ setting('social_youtube', 'CATLAB Official') }}</span></div>
                        <div class="text-sm text-slate-500 font-medium">Tele: <span class="text-navy-900">{{ setting('social_telegram', '@catlab_cpns') }}</span></div>
                    </div>
                </div>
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

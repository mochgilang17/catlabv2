<x-layouts.user title="Dashboard" active="dashboard">
    @php
        $user = auth()->user();
    @endphp

    {{-- Welcome Section --}}
    <div class="mb-8">
        <h2 class="flex items-center gap-2 text-2xl font-bold text-[#1e3c72]">
            <x-icon name="dashboard" class="h-7 w-7" /> Dashboard
        </h2>
        <p class="mt-1 text-slate-600">Selamat datang, {{ $user->name }}. Silakan pilih menu yang tersedia.</p>
    </div>

    {{-- Ringkasan Kuota --}}
    <div class="mb-8 grid gap-4 sm:grid-cols-3">
        <div class="rounded-2xl p-5 text-white shadow-md" style="background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);">
            <p class="text-sm text-white/80">Sisa Kuota Tes</p>
            <p class="mt-1 text-3xl font-extrabold">{{ $stats['quota_left'] }}</p>
            <p class="mt-1 text-xs text-white/70">{{ $stats['free_left'] }} gratis &middot; {{ $stats['paid_left'] }} berbayar</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Tes Gratis Terpakai</p>
            <p class="mt-1 text-3xl font-extrabold text-[#1e3c72]">{{ $stats['free_used'] }}<span class="text-lg text-slate-400">/{{ $stats['free_total'] }}</span></p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Nilai Terbaik</p>
            <p class="mt-1 text-3xl font-extrabold text-[#1e3c72]">{{ $bestScore ? number_format((float) $bestScore, 0) : '—' }}</p>
        </div>
    </div>

    {{-- Grid Menu (CAT BKN Style) --}}
    <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">

        {{-- Menu: Paket yang Dibeli & Mulai Tes --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-md transition-all hover:-translate-y-1 hover:shadow-xl">
            <div class="mb-4 inline-flex h-14 w-14 items-center justify-center rounded-xl text-white" style="background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);">
                <x-icon name="play" class="h-7 w-7" />
            </div>
            <h3 class="text-lg font-bold text-[#1e3c72]">Mulai Tes</h3>
            <p class="mt-1 text-sm text-slate-600">Kerjakan simulasi tryout CAT CPNS sekarang.</p>

            @if($activePackage)
                <div class="mt-3 rounded-lg bg-emerald-50 px-3 py-2 text-xs text-emerald-700">
                    Paket aktif: <strong>{{ $activePackage->package->name }}</strong> ({{ $activePackage->quotaLeft() }} tes tersisa)
                </div>
            @endif

            @if($stats['quota_left'] > 0)
                <a href="{{ route('user.tests.create') }}"
                   class="mt-4 inline-block w-full rounded-lg px-4 py-2.5 text-center text-sm font-bold text-white shadow-sm transition-all hover:-translate-y-0.5"
                   style="background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);">
                    Mulai Ujian
                </a>
            @else
                <a href="{{ route('user.packages.index') }}"
                   class="mt-4 inline-block w-full rounded-lg px-4 py-2.5 text-center text-sm font-bold text-white shadow-sm transition-all hover:-translate-y-0.5"
                   style="background: linear-gradient(135deg, #ff9800 0%, #f57c00 100%);">
                    Kuota Habis — Beli Paket
                </a>
            @endif
        </div>

        {{-- Menu: Paket Saya (yang sudah dibeli) --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-md transition-all hover:-translate-y-1 hover:shadow-xl">
            <div class="mb-4 inline-flex h-14 w-14 items-center justify-center rounded-xl bg-emerald-100 text-emerald-600">
                <x-icon name="cube" class="h-7 w-7" />
            </div>
            <h3 class="text-lg font-bold text-[#1e3c72]">Paket Saya</h3>
            <p class="mt-1 text-sm text-slate-600">Lihat paket yang sudah Anda beli dan sisa kuotanya.</p>
            <a href="{{ route('user.transactions.index') }}"
               class="mt-4 inline-block w-full rounded-lg border-2 border-[#1e3c72] px-4 py-2.5 text-center text-sm font-bold text-[#1e3c72] transition-all hover:bg-[#1e3c72] hover:text-white">
                Lihat Paket Saya
            </a>
        </div>

        {{-- Menu: Beli Paket Baru --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-md transition-all hover:-translate-y-1 hover:shadow-xl">
            <div class="mb-4 inline-flex h-14 w-14 items-center justify-center rounded-xl bg-sky-100 text-sky-600">
                <x-icon name="credit-card" class="h-7 w-7" />
            </div>
            <h3 class="text-lg font-bold text-[#1e3c72]">Beli Paket</h3>
            <p class="mt-1 text-sm text-slate-600">Tambah kuota tes dengan membeli paket tryout.</p>
            <a href="{{ route('user.packages.index') }}"
               class="mt-4 inline-block w-full rounded-lg border-2 border-[#1e3c72] px-4 py-2.5 text-center text-sm font-bold text-[#1e3c72] transition-all hover:bg-[#1e3c72] hover:text-white">
                Lihat Paket
            </a>
        </div>

        {{-- Menu: Riwayat Tes --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-md transition-all hover:-translate-y-1 hover:shadow-xl">
            <div class="mb-4 inline-flex h-14 w-14 items-center justify-center rounded-xl bg-amber-100 text-amber-600">
                <x-icon name="clipboard-list" class="h-7 w-7" />
            </div>
            <h3 class="text-lg font-bold text-[#1e3c72]">Riwayat Ujian</h3>
            <p class="mt-1 text-sm text-slate-600">Lihat hasil ujian yang telah Anda selesaikan.</p>
            <a href="{{ route('user.tests.index') }}"
               class="mt-4 inline-block w-full rounded-lg border-2 border-[#1e3c72] px-4 py-2.5 text-center text-sm font-bold text-[#1e3c72] transition-all hover:bg-[#1e3c72] hover:text-white">
                Lihat Riwayat
            </a>
        </div>

        {{-- Menu: Profil --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-md transition-all hover:-translate-y-1 hover:shadow-xl">
            <div class="mb-4 inline-flex h-14 w-14 items-center justify-center rounded-xl bg-slate-100 text-slate-600">
                <x-icon name="user-circle" class="h-7 w-7" />
            </div>
            <h3 class="text-lg font-bold text-[#1e3c72]">Profil</h3>
            <p class="mt-1 text-sm text-slate-600">Kelola informasi akun dan password Anda.</p>
            <a href="{{ route('user.profile.edit') }}"
               class="mt-4 inline-block w-full rounded-lg border-2 border-[#1e3c72] px-4 py-2.5 text-center text-sm font-bold text-[#1e3c72] transition-all hover:bg-[#1e3c72] hover:text-white">
                Edit Profil
            </a>
        </div>

        {{-- Menu: Bantuan --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-md transition-all hover:-translate-y-1 hover:shadow-xl">
            <div class="mb-4 inline-flex h-14 w-14 items-center justify-center rounded-xl bg-purple-100 text-purple-600">
                <x-icon name="information" class="h-7 w-7" />
            </div>
            <h3 class="text-lg font-bold text-[#1e3c72]">Bantuan</h3>
            <p class="mt-1 text-sm text-slate-600">Panduan penggunaan dan informasi kontak.</p>
            <a href="{{ route('about') }}"
               class="mt-4 inline-block w-full rounded-lg border-2 border-[#1e3c72] px-4 py-2.5 text-center text-sm font-bold text-[#1e3c72] transition-all hover:bg-[#1e3c72] hover:text-white">
                Lihat Bantuan
            </a>
        </div>
    </div>

    {{-- Riwayat Terakhir --}}
    @if($recentTests->isNotEmpty())
        <div class="mt-10">
            <h3 class="mb-4 text-lg font-bold text-[#1e3c72]">Riwayat Tes Terakhir</h3>
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Jumlah Soal</th>
                                <th>Nilai</th>
                                <th>Waktu</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($recentTests as $test)
                                <tr>
                                    <td>{{ $test->finished_at?->translatedFormat('d M Y, H:i') }}</td>
                                    <td>{{ $test->total_questions }}</td>
                                    <td><span class="font-bold text-[#1e3c72]">{{ number_format((float) $test->score, 0) }}</span></td>
                                    <td class="text-slate-500">{{ $test->durationFormatted() }}</td>
                                    <td class="text-right">
                                        <a href="{{ route('user.tests.result', $test) }}" class="text-sm font-semibold text-[#1e3c72] hover:underline">Detail</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif
</x-layouts.user>

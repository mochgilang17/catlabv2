<x-layouts.user title="Info Ujian">
    <div class="mb-6">
        <a href="{{ route('user.dashboard') }}" class="inline-flex items-center gap-2 text-sm font-medium text-[#1e3c72] hover:underline">
            <x-icon name="arrow-left" class="h-4 w-4" /> Kembali ke Dashboard
        </a>
    </div>

    @if(session('error'))
        <x-alert type="error" dismissible class="mb-6">{{ session('error') }}</x-alert>
    @endif

    @if($quotaLeft <= 0)
        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-8 text-center shadow-sm">
            <span class="mx-auto inline-flex h-16 w-16 items-center justify-center rounded-full bg-amber-100 text-amber-600">
                <x-icon name="exclamation" class="h-8 w-8" />
            </span>
            <h2 class="mt-4 text-xl font-bold text-slate-800">Kuota tes Anda telah habis</h2>
            <p class="mx-auto mt-2 max-w-md text-sm text-slate-600">
                Anda telah menggunakan seluruh kesempatan tes. Beli paket untuk mendapatkan tambahan kuota dan lanjutkan latihan.
            </p>
            <a href="{{ route('user.packages.index') }}"
               class="mt-6 inline-flex items-center gap-2 rounded-lg px-6 py-3 text-sm font-bold text-white shadow-md"
               style="background: linear-gradient(135deg, #ff9800 0%, #f57c00 100%);">
                <x-icon name="cube" class="h-4 w-4" /> Lihat Paket
            </a>
        </div>
    @else
        <div class="grid gap-6 lg:grid-cols-3">
            {{-- Kiri: Detail Ujian --}}
            <div class="lg:col-span-2">
                <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="px-6 py-4 text-white" style="background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);">
                        <h3 class="flex items-center gap-2 text-lg font-bold">
                            <x-icon name="information" class="h-5 w-5" /> Simulasi Tryout CAT CPNS
                        </h3>
                    </div>
                    <div class="p-6">
                        <p class="text-sm text-slate-500">Deskripsi Ujian: Simulasi lengkap SKD CPNS (TWK, TIU, TKP).</p>

                        <div class="mt-6 grid gap-6 sm:grid-cols-2">
                            {{-- Info Ujian --}}
                            <div>
                                <h6 class="mb-3 border-b-2 border-slate-100 pb-2 text-sm font-bold text-slate-700">Informasi Ujian</h6>
                                <table class="w-full text-sm">
                                    <tbody>
                                        <tr class="border-b border-slate-50">
                                            <td class="py-2 text-slate-500"><x-icon name="clock" class="mr-2 inline h-4 w-4 text-amber-500" />Durasi</td>
                                            <td class="py-2 text-right font-semibold text-slate-800">{{ $duration }} menit</td>
                                        </tr>
                                        <tr class="border-b border-slate-50">
                                            <td class="py-2 text-slate-500"><x-icon name="document" class="mr-2 inline h-4 w-4 text-emerald-500" />Total Soal</td>
                                            <td class="py-2 text-right font-semibold text-slate-800">Semua soal terpilih</td>
                                        </tr>
                                        <tr>
                                            <td class="py-2 text-slate-500"><x-icon name="trophy" class="mr-2 inline h-4 w-4 text-sky-500" />Sisa Kuota</td>
                                            <td class="py-2 text-right font-semibold text-slate-800">{{ $quotaLeft }} tes</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            {{-- Materi Ujian --}}
                            <div>
                                <h6 class="mb-3 border-b-2 border-slate-100 pb-2 text-sm font-bold text-slate-700">Materi Ujian</h6>
                                <ul class="space-y-2 text-sm">
                                    @forelse($categories as $category)
                                        <li class="flex items-center justify-between border-b border-slate-50 py-2">
                                            <span class="flex items-center gap-2 text-slate-700">
                                                <x-icon name="book-open" class="h-4 w-4 text-[#1e3c72]" />
                                                {{ $category->name }}
                                            </span>
                                            <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-600">{{ $category->children->count() }} sub</span>
                                        </li>
                                    @empty
                                        <li class="py-2 text-slate-400">Belum ada materi.</li>
                                    @endforelse
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Kanan: Perhatian & Tombol Mulai --}}
            <div class="space-y-6">
                <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="bg-amber-400 px-5 py-3">
                        <h5 class="flex items-center gap-2 text-sm font-bold text-amber-900">
                            <x-icon name="exclamation" class="h-4 w-4" /> Perhatian Penting
                        </h5>
                    </div>
                    <div class="p-5">
                        <ul class="space-y-2.5 text-sm text-slate-600">
                            <li class="flex items-start gap-2"><x-icon name="check" class="mt-0.5 h-4 w-4 shrink-0 text-emerald-500" /> Pastikan koneksi internet stabil</li>
                            <li class="flex items-start gap-2"><x-icon name="check" class="mt-0.5 h-4 w-4 shrink-0 text-emerald-500" /> Siapkan alat tulis untuk coret-coretan</li>
                            <li class="flex items-start gap-2"><x-icon name="check" class="mt-0.5 h-4 w-4 shrink-0 text-emerald-500" /> Jawaban tersimpan otomatis</li>
                            <li class="flex items-start gap-2"><x-icon name="x-mark" class="mt-0.5 h-4 w-4 shrink-0 text-red-500" /> Jangan refresh atau tutup browser</li>
                            <li class="flex items-start gap-2"><x-icon name="x-mark" class="mt-0.5 h-4 w-4 shrink-0 text-red-500" /> Ujian hanya dapat dikerjakan 1 kali</li>
                            <li class="flex items-start gap-2"><x-icon name="clock" class="mt-0.5 h-4 w-4 shrink-0 text-amber-500" /> Waktu berjalan otomatis setelah mulai</li>
                        </ul>
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-6 text-center shadow-sm">
                    <button type="button" @click="$dispatch('open-confirm')"
                            class="flex w-full items-center justify-center gap-2 rounded-lg px-6 py-3.5 text-base font-bold text-white shadow-md transition-all hover:-translate-y-0.5"
                            style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%);">
                        <x-icon name="play" class="h-5 w-5" /> Mulai Ujian Sekarang
                    </button>
                    <a href="{{ route('user.dashboard') }}"
                       class="mt-3 flex w-full items-center justify-center gap-2 rounded-lg bg-slate-200 px-6 py-3 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-300">
                        <x-icon name="arrow-left" class="h-4 w-4" /> Kembali
                    </a>
                </div>
            </div>
        </div>

        {{-- Content di-generate via form saat konfirmasi --}}
        <form method="POST" action="{{ route('user.tests.store') }}" x-data="{ open: false }"
              @open-confirm.window="open = true" x-cloak>
            @csrf
            <div x-show="open" class="fixed inset-0 z-50 flex items-center justify-center p-4">
                <div class="absolute inset-0 bg-slate-900/50" @click="open = false"></div>
                <div class="relative w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
                    <h3 class="flex items-center gap-2 text-lg font-bold text-slate-800">
                        <x-icon name="exclamation" class="h-5 w-5 text-amber-500" /> Konfirmasi Mulai Ujian
                    </h3>
                    <div class="mt-4 text-sm text-slate-600">
                        <p><strong>Apakah Anda yakin ingin memulai ujian?</strong></p>
                        <ul class="mt-3 list-inside list-disc space-y-1">
                            <li>Timer akan berjalan otomatis</li>
                            <li>Anda tidak dapat mengulangi ujian</li>
                            <li>Pastikan koneksi internet stabil</li>
                        </ul>
                    </div>
                    <div class="mt-6 flex justify-end gap-3">
                        <button type="button" @click="open = false" class="rounded-lg bg-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-300">
                            Batal
                        </button>
                        <button type="submit" class="flex items-center gap-2 rounded-lg px-5 py-2.5 text-sm font-bold text-white"
                                style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%);">
                            <x-icon name="play" class="h-4 w-4" /> Ya, Mulai Ujian
                        </button>
                    </div>
                </div>
            </div>
        </form>
    @endif
</x-layouts.user>

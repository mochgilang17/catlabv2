<x-layouts.user title="Riwayat Ujian">
    <div class="mb-6">
        <a href="{{ route('user.dashboard') }}" class="inline-flex items-center gap-2 text-sm font-medium text-[#1e3c72] hover:underline">
            <x-icon name="arrow-left" class="h-4 w-4" /> Kembali ke Dashboard
        </a>
    </div>

    <div class="mb-8 flex items-center justify-between">
        <div>
            <h2 class="flex items-center gap-2 text-2xl font-bold text-[#1e3c72]">
                <x-icon name="clipboard-list" class="h-7 w-7" /> Riwayat Ujian
            </h2>
            <p class="mt-1 text-slate-600">Daftar ujian yang telah Anda selesaikan.</p>
        </div>
        <a href="{{ route('user.tests.create') }}"
           class="inline-flex items-center gap-2 rounded-lg px-5 py-2.5 text-sm font-bold text-white shadow-sm"
           style="background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);">
            <x-icon name="play" class="h-4 w-4" /> Mulai Ujian
        </a>
    </div>

    @if($tests->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-12 text-center">
            <x-icon name="clipboard-list" class="mx-auto h-12 w-12 text-slate-300" />
            <h3 class="mt-4 font-bold text-slate-700">Belum ada riwayat ujian</h3>
            <p class="mt-1 text-sm text-slate-500">Mulai ujian pertama Anda untuk melihat riwayat di sini.</p>
            <a href="{{ route('user.tests.create') }}"
               class="mt-5 inline-flex items-center gap-2 rounded-lg px-5 py-2.5 text-sm font-bold text-white"
               style="background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);">
                Mulai Ujian
            </a>
        </div>
    @else
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="bg-slate-50 px-6 py-3 text-xs font-bold uppercase tracking-wider text-slate-500" style="display:grid;grid-template-columns: 1.5fr 1fr 1fr 1fr 1fr 0.5fr;">
                <span>Tanggal</span>
                <span>Jumlah Soal</span>
                <span>Benar</span>
                <span>Salah</span>
                <span>Nilai</span>
                <span class="text-right">Aksi</span>
            </div>
            <div class="divide-y divide-slate-100">
                @foreach($tests as $test)
                    <div class="items-center px-6 py-4 text-sm hover:bg-slate-50" style="display:grid;grid-template-columns: 1.5fr 1fr 1fr 1fr 1fr 0.5fr;">
                        <span class="text-slate-600">{{ $test->finished_at?->translatedFormat('d M Y, H:i') }}</span>
                        <span class="text-slate-600">{{ $test->total_questions }}</span>
                        <span class="font-semibold text-emerald-600">{{ $test->correct_count }}</span>
                        <span class="font-semibold text-red-600">{{ $test->wrong_count }}</span>
                        <span class="font-bold text-[#1e3c72]">{{ number_format((float) $test->score, 0) }}</span>
                        <span class="text-right">
                            <a href="{{ route('user.tests.result', $test) }}" class="font-semibold text-[#1e3c72] hover:underline">Detail</a>
                        </span>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="mt-6">{{ $tests->links() }}</div>
    @endif
</x-layouts.user>

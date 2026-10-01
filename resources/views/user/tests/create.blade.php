<x-layouts.user title="Mulai Tes" active="start">
    <div class="mx-auto max-w-3xl space-y-6">
        <x-page-header title="Mulai Tes Baru" subtitle="Pilih kategori dan jumlah soal, lalu mulai mengerjakan." />

        @if(session('error'))
            <x-alert type="error" dismissible>{{ session('error') }}</x-alert>
        @endif

        @if($quotaLeft <= 0)
            <div class="card p-8 text-center">
                <span class="mx-auto inline-flex h-12 w-12 items-center justify-center rounded-full bg-amber-50 text-amber-600">
                    <x-icon name="exclamation" class="h-6 w-6" />
                </span>
                <h2 class="mt-4 text-lg font-bold text-navy-900">Kuota tes Anda telah habis</h2>
                <p class="mx-auto mt-2 max-w-md text-sm text-slate-500">
                    Anda telah menggunakan seluruh kesempatan tes gratis. Beli paket untuk mendapatkan tambahan kuota dan lanjutkan latihan.
                </p>
                <a href="{{ route('user.packages.index') }}" class="btn-brand mt-6 inline-flex">
                    <x-icon name="cube" class="h-4 w-4" /> Lihat Paket
                </a>
            </div>
        @else
            <form method="POST" action="{{ route('user.tests.store') }}" class="space-y-6"
                  x-data="{ selectedSet: null }">
                @csrf

                @if ($errors->any())
                    <x-alert type="error">
                        <ul class="list-inside list-disc space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </x-alert>
                @endif

                {{-- Info kuota --}}
                <div class="card flex items-center justify-between p-5">
                    <div class="flex items-center gap-3">
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-lg bg-brand-50 text-brand-600">
                            <x-icon name="play" class="h-5 w-5" />
                        </span>
                        <div>
                            <p class="text-sm font-semibold text-navy-900">Sisa kuota: {{ $quotaLeft }} tes</p>
                            <p class="text-xs text-slate-500">1 sesi tes mencakup seluruh soal dari paket yang dipilih.</p>
                        </div>
                    </div>
                </div>

                {{-- Pilih paket soal tetap --}}
                <div class="card p-6">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <h2 class="font-semibold text-navy-900">Pilih Paket Soal</h2>
                            <p class="mt-1 text-sm text-slate-500">Setiap paket berisi soal tetap. Semua peserta mendapat daftar soal yang sama.</p>
                        </div>
                        <x-icon name="document" class="h-5 w-5 shrink-0 text-brand-500" />
                    </div>

                    @if($examSets->isEmpty())
                        <div class="mt-5 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
                            Belum ada paket soal aktif. Hubungi admin untuk menyiapkan paket soal.
                        </div>
                    @else
                        <div class="mt-5 grid gap-3 sm:grid-cols-2">
                            @foreach($examSets as $examSet)
                                @php
                                    $setGroups = $examSet->questions->groupBy(fn ($question) => $question->category?->name ?? 'Lainnya');
                                @endphp
                                <label class="group relative cursor-pointer rounded-xl border border-slate-200 p-4 transition hover:border-brand-400 hover:bg-brand-50/40 has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50">
                                    <input type="radio" name="exam_set_id" value="{{ $examSet->id }}" class="sr-only" required @change="selectedSet = {{ $examSet->id }}">
                                    <div class="flex items-start justify-between gap-3">
                                        <div>
                                            <p class="font-semibold text-navy-900">{{ $examSet->name }}</p>
                                            <p class="mt-1 text-xs text-slate-500">{{ $examSet->questions->count() }} soal tetap</p>
                                        </div>
                                        <span class="inline-flex h-5 w-5 items-center justify-center rounded-full border border-slate-300 text-white group-has-[:checked]:border-brand-600 group-has-[:checked]:bg-brand-600">
                                            <x-icon name="check" class="h-3 w-3" />
                                        </span>
                                    </div>
                                    @if($setGroups->isNotEmpty())
                                        <div class="mt-3 flex flex-wrap gap-1.5">
                                            @foreach($setGroups as $group => $questions)
                                                <span class="badge-slate">{{ $group }}: {{ $questions->count() }}</span>
                                            @endforeach
                                        </div>
                                    @endif
                                </label>
                            @endforeach
                        </div>
                    @endif
                </div>

                {{-- Info durasi --}}
                <x-alert type="info" title="Informasi">
                    Durasi pengerjaan {{ $duration }} menit. Timer berjalan otomatis setelah tes dimulai dan tidak dapat dijeda.
                </x-alert>

                <div class="flex justify-end gap-3">
                    <a href="{{ route('user.dashboard') }}" class="btn-secondary">Batal</a>
                    <button type="submit" class="btn-brand" :disabled="!selectedSet">
                        <x-icon name="play" class="h-4 w-4" /> Mulai Sekarang
                    </button>
                </div>
            </form>
        @endif
    </div>
</x-layouts.user>

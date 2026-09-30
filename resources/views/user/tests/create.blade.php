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
                  x-data="{ count: {{ $defaultCount }} }">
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
                            <p class="text-xs text-slate-500">1 sesi tes menggunakan 1 kuota.</p>
                        </div>
                    </div>
                </div>

                {{-- Pilih kategori --}}
                <div class="card p-6">
                    <h2 class="font-semibold text-navy-900">Pilih Kategori</h2>
                    <p class="mt-1 text-sm text-slate-500">Kosongkan pilihan untuk mengambil soal dari semua kategori.</p>

                    <div class="mt-4 space-y-4">
                        @foreach($categories as $category)
                            <div class="rounded-lg border border-slate-200 p-4">
                                <label class="flex items-center gap-3">
                                    <input type="checkbox" name="category_ids[]" value="{{ $category->id }}"
                                           class="rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                                    <span class="font-medium text-navy-900">{{ $category->name }}</span>
                                </label>
                                @if($category->children->isNotEmpty())
                                    <div class="mt-3 flex flex-wrap gap-2 pl-7">
                                        @foreach($category->children as $child)
                                            <span class="badge-slate">{{ $child->name }}</span>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Atur jumlah soal --}}
                <div class="card p-6">
                    <h2 class="font-semibold text-navy-900">Jumlah Soal</h2>
                    <p class="mt-1 text-sm text-slate-500">Tentukan banyak soal yang ingin dikerjakan (5–110).</p>

                    <div class="mt-4 flex items-center gap-4">
                        <input type="range" min="5" max="110" step="5" x-model.number="count"
                               class="h-2 w-full cursor-pointer appearance-none rounded-lg bg-slate-200 accent-brand-600">
                        <span class="w-16 shrink-0 text-center text-lg font-bold text-navy-900" x-text="count"></span>
                    </div>
                    <input type="hidden" name="question_count" :value="count">
                </div>

                {{-- Info durasi --}}
                <x-alert type="info" title="Informasi">
                    Durasi pengerjaan {{ $duration }} menit. Timer berjalan otomatis setelah tes dimulai dan tidak dapat dijeda.
                </x-alert>

                <div class="flex justify-end gap-3">
                    <a href="{{ route('user.dashboard') }}" class="btn-secondary">Batal</a>
                    <button type="submit" class="btn-brand">
                        <x-icon name="play" class="h-4 w-4" /> Mulai Sekarang
                    </button>
                </div>
            </form>
        @endif
    </div>
</x-layouts.user>

<x-layouts.user title="Pilih Paket Soal">
    <div class="mb-6">
        <a href="{{ route('user.dashboard') }}" class="inline-flex items-center gap-2 text-sm font-medium text-[#1e3c72] hover:underline">
            <x-icon name="arrow-left" class="h-4 w-4" /> Kembali ke Dashboard
        </a>
    </div>

    <div class="mb-8">
        <h1 class="text-2xl font-bold text-slate-800">Pilih Paket Soal</h1>
        <p class="mt-1 text-sm text-slate-500">
            Paket soal <strong>1 &amp; 2 gratis</strong> untuk semua pengguna. Paket <strong>3–10</strong> terbuka setelah Anda memiliki paket berbayar.
            Sisa kuota Anda: <strong>{{ $quotaLeft }} tes</strong>.
        </p>
    </div>

    @if(session('error'))
        <x-alert type="error" dismissible class="mb-6">{{ session('error') }}</x-alert>
    @endif

    <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
        @forelse($examSets as $item)
            @php($set = $item['exam_set'])
            @php($accessible = $item['accessible'])
            <div class="flex flex-col justify-between rounded-2xl border {{ $accessible ? 'border-slate-200' : 'border-slate-200 bg-slate-50' }} bg-white p-6 shadow-sm hover:shadow-md transition-all">
                <div>
                    <div class="flex items-start justify-between gap-3">
                        <h3 class="text-base font-bold text-slate-800">{{ $set->name }}</h3>
                        @if($set->is_free)
                            <span class="shrink-0 rounded-full bg-emerald-100 px-3 py-0.5 text-[10px] font-bold uppercase tracking-wide text-emerald-700">Gratis</span>
                        @else
                            <span class="shrink-0 rounded-full bg-slate-200 px-3 py-0.5 text-[10px] font-bold uppercase tracking-wide text-slate-500">Premium</span>
                        @endif
                    </div>
                    @if($set->description)
                        <p class="mt-2 text-xs text-slate-500">{{ $set->description }}</p>
                    @endif
                </div>

                <div class="mt-6">
                    @if($accessible)
                        <form method="POST" action="{{ route('user.tests.store') }}">
                            @csrf
                            <input type="hidden" name="exam_set_id" value="{{ $set->id }}">
                            <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-lg bg-emerald-500 px-4 py-2.5 text-sm font-bold text-white shadow-sm transition-all hover:bg-emerald-600">
                                <x-icon name="play" class="h-4 w-4" /> Mulai
                            </button>
                        </form>
                    @else
                        <a href="{{ route('user.packages.index') }}"
                           class="flex w-full items-center justify-center gap-2 rounded-lg bg-amber-500 px-4 py-2.5 text-sm font-bold text-white shadow-sm transition-all hover:bg-amber-600">
                            <x-icon name="lock-closed" class="h-4 w-4" /> Buka dengan Paket
                        </a>
                    @endif
                </div>
            </div>
        @empty
            <p class="col-span-full text-center text-sm text-slate-400">Belum ada paket soal.</p>
        @endforelse
    </div>
</x-layouts.user>

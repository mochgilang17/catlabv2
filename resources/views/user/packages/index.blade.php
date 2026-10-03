<x-layouts.user title="Paket">
    <div class="mb-6">
        <a href="{{ route('user.dashboard') }}" class="inline-flex items-center gap-2 text-sm font-medium text-[#1e3c72] hover:underline">
            <x-icon name="arrow-left" class="h-4 w-4" /> Kembali ke Dashboard
        </a>
    </div>

    <div class="mb-6">
        <h2 class="flex items-center gap-2 text-2xl font-bold text-[#1e3c72]">
            <x-icon name="cube" class="h-7 w-7" /> Paket Latihan
        </h2>
        <p class="mt-1 text-slate-600">Beli paket untuk menambah kuota tes Anda.</p>
    </div>

    {{-- Info Kuota --}}
    <div class="mb-8 grid gap-4 sm:grid-cols-3">
        <div class="rounded-2xl p-5 text-white shadow-md" style="background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);">
            <p class="text-sm text-white/80">Sisa Kuota Anda</p>
            <p class="mt-1 text-3xl font-extrabold">{{ auth()->user()->totalQuotaLeft() }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Kuota Gratis Tersisa</p>
            <p class="mt-1 text-3xl font-extrabold text-[#1e3c72]">{{ auth()->user()->freeQuotaLeft() }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Kuota Berbayar Tersisa</p>
            <p class="mt-1 text-3xl font-extrabold text-[#1e3c72]">{{ auth()->user()->paidQuotaLeft() }}</p>
        </div>
    </div>

    @if($packages->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-12 text-center">
            <x-icon name="cube" class="mx-auto h-12 w-12 text-slate-300" />
            <h3 class="mt-4 font-bold text-slate-700">Belum ada paket tersedia</h3>
            <p class="mt-1 text-sm text-slate-500">Paket akan segera tersedia. Silakan cek kembali nanti.</p>
        </div>
    @else
        <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
            @foreach($packages as $package)
                @php($featured = $loop->index === 1)
                <div class="relative flex flex-col rounded-2xl border {{ $featured ? 'border-[#1e3c72] ring-2 ring-[#1e3c72]/20' : 'border-slate-200' }} bg-white p-6 shadow-md transition-all hover:-translate-y-1 hover:shadow-xl">
                    @if($featured)
                        <span class="absolute -top-3 left-1/2 -translate-x-1/2 rounded-full px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-white shadow-sm"
                              style="background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);">
                            Rekomendasi
                        </span>
                    @endif

                    <h3 class="text-lg font-bold text-[#1e3c72]">{{ $package->name }}</h3>
                    @if($package->description)
                        <p class="mt-1.5 text-sm text-slate-500">{{ $package->description }}</p>
                    @endif

                    <p class="mt-4 text-3xl font-extrabold text-slate-900">{{ rupiah($package->price) }}</p>

                    <ul class="mt-5 flex-1 space-y-2.5 border-t border-slate-100 pt-5 text-sm text-slate-600">
                        <li class="flex items-center gap-2">
                            <x-icon name="check" class="h-4 w-4 shrink-0 text-emerald-500" />
                            <span><strong>{{ $package->quota }} kali</strong> simulasi tes</span>
                        </li>
                        <li class="flex items-center gap-2">
                            <x-icon name="check" class="h-4 w-4 shrink-0 text-emerald-500" />
                            <span>Masa aktif <strong>selamanya</strong></span>
                        </li>
                        @if(!empty($package->features))
                            @foreach($package->features as $feature)
                                <li class="flex items-center gap-2">
                                    <x-icon name="check" class="h-4 w-4 shrink-0 text-emerald-500" />
                                    <span>{{ $feature }}</span>
                                </li>
                            @endforeach
                        @endif
                    </ul>

                    <a href="{{ route('user.transactions.create', $package) }}"
                       class="mt-6 inline-flex w-full items-center justify-center gap-2 rounded-lg px-4 py-3 text-sm font-bold text-white shadow-sm transition-all hover:-translate-y-0.5"
                       style="{{ $featured ? 'background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);' : 'background: linear-gradient(135deg, #28a745 0%, #20c997 100%);' }}">
                        <x-icon name="credit-card" class="h-4 w-4" /> Beli Paket
                    </a>
                </div>
            @endforeach
        </div>
    @endif
</x-layouts.user>

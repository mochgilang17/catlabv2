<x-layouts.user title="Paket" active="packages">
    <div class="space-y-6">
        <x-page-header title="Paket Latihan" subtitle="Beli paket untuk menambah kuota tes Anda." />

        @if(session('error'))
            <x-alert type="error" dismissible>{{ session('error') }}</x-alert>
        @endif

        {{-- Info kuota saat ini --}}
        <div class="card flex flex-wrap items-center gap-6 p-5">
            <div>
                <p class="text-sm text-slate-500">Sisa kuota Anda</p>
                <p class="text-2xl font-bold text-navy-900">{{ auth()->user()->totalQuotaLeft() }} <span class="text-sm font-medium text-slate-400">tes</span></p>
            </div>
            <div class="h-10 w-px bg-slate-200"></div>
            <div>
                <p class="text-sm text-slate-500">Kuota gratis tersisa</p>
                <p class="text-2xl font-bold text-navy-900">{{ auth()->user()->freeQuotaLeft() }}</p>
            </div>
            <div class="h-10 w-px bg-slate-200"></div>
            <div>
                <p class="text-sm text-slate-500">Kuota berbayar tersisa</p>
                <p class="text-2xl font-bold text-navy-900">{{ auth()->user()->paidQuotaLeft() }}</p>
            </div>
        </div>

        @if($packages->isEmpty())
            <x-empty-state icon="cube" title="Belum ada paket tersedia" description="Paket akan segera tersedia. Silakan cek kembali nanti." />
        @else
            <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                @foreach($packages as $package)
                    @php($featured = $loop->index === 1)
                    <div class="card flex flex-col p-6 {{ $featured ? 'ring-2 ring-brand-600' : '' }}">
                        <h3 class="text-lg font-bold text-navy-900">{{ $package->name }}</h3>
                        @if($package->description)
                            <p class="mt-2 text-sm text-slate-500">{{ $package->description }}</p>
                        @endif
                        <p class="mt-5 text-3xl font-extrabold tracking-tight text-navy-900">{{ rupiah($package->price) }}</p>
                        <ul class="mt-5 flex-1 space-y-2.5 text-sm text-slate-600">
                            <li class="flex items-center gap-2">
                                <x-icon name="check" class="h-4 w-4 text-emerald-500" />
                                {{ $package->quota }} kali tes
                            </li>
                            <li class="flex items-center gap-2">
                                <x-icon name="check" class="h-4 w-4 text-emerald-500" />
                                Berlaku {{ $package->valid_days }} hari
                            </li>
                            <li class="flex items-center gap-2">
                                <x-icon name="check" class="h-4 w-4 text-emerald-500" />
                                {{ $package->category_ids ? count($package->category_ids) . ' kategori soal' : 'Semua kategori soal' }}
                            </li>
                        </ul>
                        <a href="{{ route('user.transactions.create', $package) }}"
                           class="mt-6 w-full {{ $featured ? 'btn-brand' : 'btn-secondary' }}">
                            Beli Paket
                        </a>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</x-layouts.user>

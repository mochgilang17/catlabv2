<x-layouts.admin :title="'User — ' . $user->name" active="users">
    <div class="space-y-6">
        <x-page-header :title="$user->name" :subtitle="$user->email">
            <x-slot:actions>
                <a href="{{ route('admin.users.index') }}" class="btn-secondary btn-sm">Kembali</a>
                <a href="{{ route('admin.users.edit', $user) }}" class="btn-primary btn-sm">Edit</a>
            </x-slot:actions>
        </x-page-header>

        @if(session('success'))
            <x-alert type="success" dismissible>{{ session('success') }}</x-alert>
        @endif
        @if(session('error'))
            <x-alert type="error" dismissible>{{ session('error') }}</x-alert>
        @endif

        {{-- Statistik user --}}
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <x-stat-card label="Sisa Kuota" :value="$user->totalQuotaLeft()" icon="play" tone="brand" :hint="$user->freeQuotaLeft() . ' gratis + ' . $user->paidQuotaLeft() . ' berbayar'" />
            <x-stat-card label="Tes Gratis Terpakai" :value="$user->free_quota_used . ' / ' . $user->free_quota" icon="clipboard-list" tone="navy" />
            <x-stat-card label="Total Tes" :value="$tests->count()" icon="chart" tone="slate" />
            <x-stat-card label="Status Akun" :value="$user->is_active ? 'Aktif' : 'Nonaktif'" icon="shield" :tone="$user->is_active ? 'green' : 'red'" />
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            {{-- Info akun --}}
            <div class="card p-6">
                <h2 class="font-semibold text-navy-900">Informasi Akun</h2>
                <dl class="mt-4 space-y-3 text-sm">
                    <div class="flex justify-between"><dt class="text-slate-500">Role</dt><dd class="font-medium text-navy-900">{{ $user->isAdmin() ? 'Admin' : 'User' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">No. WhatsApp</dt><dd class="text-navy-900">{{ $user->phone ?? '—' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Bergabung</dt><dd class="text-navy-900">{{ $user->created_at->translatedFormat('d F Y') }}</dd></div>
                </dl>

                <div class="mt-6 border-t border-slate-100 pt-5">
                    <form method="POST" action="{{ route('admin.users.quota', $user) }}" class="flex items-end gap-3">
                        @csrf
                        <div class="flex-1">
                            <label class="form-label">Tambah Kuota Berbayar</label>
                            <input type="number" name="quota" min="1" value="10" class="form-input">
                        </div>
                        <button type="submit" class="btn-secondary">Tambah</button>
                    </form>
                </div>

                @if($user->id !== auth()->id())
                    <div class="mt-5 border-t border-slate-100 pt-5">
                        <form method="POST" action="{{ route('admin.users.toggle', $user) }}">
                            @csrf
                            <button type="submit" class="{{ $user->is_active ? 'btn-danger' : 'btn-primary' }} w-full">
                                {{ $user->is_active ? 'Nonaktifkan Akun' : 'Aktifkan Akun' }}
                            </button>
                        </form>
                    </div>
                @endif
            </div>

            {{-- Paket aktif --}}
            <div class="card p-6">
                <h2 class="font-semibold text-navy-900">Paket yang Dimiliki</h2>
                @if($packages->isEmpty())
                    <p class="mt-3 text-sm text-slate-500">Belum ada paket.</p>
                @else
                    <ul class="mt-4 divide-y divide-slate-100">
                        @foreach($packages as $up)
                            <li class="flex items-center justify-between py-3">
                                <div>
                                    <p class="text-sm font-medium text-navy-900">{{ $up->package?->name }}</p>
                                    <p class="text-xs text-slate-500">
                                        {{ $up->quotaLeft() }} tes tersisa
                                        @if($up->expires_at) &middot; s/d {{ $up->expires_at->translatedFormat('d M Y') }} @endif
                                    </p>
                                </div>
                                <x-status-badge :status="$up->isUsable() ? 'active' : 'inactive'" />
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            {{-- Riwayat tes --}}
            <div class="card">
                <div class="border-b border-slate-200 px-6 py-4">
                    <h2 class="font-semibold text-navy-900">Riwayat Tes</h2>
                </div>
                @if($tests->isEmpty())
                    <p class="px-6 py-6 text-sm text-slate-500">Belum ada tes.</p>
                @else
                    <div class="table-wrap">
                        <table class="table">
                            <thead><tr><th>Tanggal</th><th>Nilai</th><th>Status</th><th></th></tr></thead>
                            <tbody>
                                @foreach($tests as $test)
                                    <tr>
                                        <td class="text-slate-500">{{ $test->finished_at?->translatedFormat('d M Y') }}</td>
                                        <td class="font-semibold text-navy-900">{{ number_format((float) $test->score, 0) }}</td>
                                        <td><x-status-badge :status="$test->status" /></td>
                                        <td class="text-right"><a href="{{ route('admin.results.show', $test) }}" class="text-sm text-brand-600 hover:text-brand-700">Detail</a></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            {{-- Riwayat transaksi --}}
            <div class="card">
                <div class="border-b border-slate-200 px-6 py-4">
                    <h2 class="font-semibold text-navy-900">Riwayat Transaksi</h2>
                </div>
                @if($transactions->isEmpty())
                    <p class="px-6 py-6 text-sm text-slate-500">Belum ada transaksi.</p>
                @else
                    <div class="table-wrap">
                        <table class="table">
                            <thead><tr><th>Paket</th><th>Jumlah</th><th>Status</th></tr></thead>
                            <tbody>
                                @foreach($transactions as $trx)
                                    <tr>
                                        <td class="font-medium text-navy-900">{{ $trx->package_name }}</td>
                                        <td>{{ rupiah($trx->amount) }}</td>
                                        <td><x-status-badge :status="$trx->status" /></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-layouts.admin>

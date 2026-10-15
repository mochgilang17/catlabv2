<x-layouts.admin title="Paket" active="packages">
    <div class="space-y-6">
        <x-page-header title="Paket" subtitle="Kelola paket kuota tes.">
            <x-slot:actions>
                <a href="{{ route('admin.packages.create') }}" class="btn-brand">
                    <x-icon name="plus" class="h-4 w-4" /> Tambah Paket
                </a>
            </x-slot:actions>
        </x-page-header>

        @if(session('success'))
            <x-alert type="success" dismissible>{{ session('success') }}</x-alert>
        @endif
        @if(session('error'))
            <x-alert type="error" dismissible>{{ session('error') }}</x-alert>
        @endif

        @if($packages->isEmpty())
            <x-empty-state icon="cube" title="Belum ada paket" description="Buat paket pertama untuk dijual kepada user.">
                <a href="{{ route('admin.packages.create') }}" class="btn-brand">Tambah Paket</a>
            </x-empty-state>
        @else
            <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                @foreach($packages as $package)
                    <div class="card flex flex-col p-6">
                        <div class="flex items-start justify-between">
                            <h3 class="font-bold text-navy-900">{{ $package->name }}</h3>
                            @if($package->coming_soon)
                                <x-status-badge status="pending" label="Coming Soon" />
                            @else
                                <x-status-badge :status="$package->is_active ? 'active' : 'inactive'" />
                            @endif
                        </div>
                        @if($package->description)
                            <p class="mt-2 text-sm text-slate-500">{{ $package->description }}</p>
                        @endif
                        <p class="mt-4 text-2xl font-extrabold text-navy-900">{{ rupiah($package->price) }}</p>
                        <div class="mt-3 flex flex-wrap gap-2 text-xs text-slate-500">
                            <span class="badge-slate">{{ $package->quota }} kuota tes</span>
                            <span class="badge-slate">{{ $package->user_packages_count }}x dibeli</span>
                        </div>

                        <div class="mt-auto flex items-center justify-end gap-1 border-t border-slate-100 pt-4">
                            <form method="POST" action="{{ route('admin.packages.toggle', $package) }}">
                                @csrf
                                <button class="btn-ghost btn-sm">{{ $package->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                            </form>
                            <a href="{{ route('admin.packages.edit', $package) }}" class="btn-ghost btn-sm">
                                <x-icon name="pencil" class="h-4 w-4" />
                            </a>
                            <x-delete-form :action="route('admin.packages.destroy', $package)" message="Hapus paket ini?" />
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</x-layouts.admin>

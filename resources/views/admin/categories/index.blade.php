<x-layouts.admin title="Kategori" active="categories">
    <div class="space-y-6">
        <x-page-header title="Kategori Soal" subtitle="Kelola kategori dan subkategori soal. Mendukung struktur parent–child.">
            <x-slot:actions>
                <a href="{{ route('admin.categories.create') }}" class="btn-brand">
                    <x-icon name="plus" class="h-4 w-4" /> Tambah Kategori
                </a>
            </x-slot:actions>
        </x-page-header>

        @if(session('success'))
            <x-alert type="success" dismissible>{{ session('success') }}</x-alert>
        @endif
        @if(session('error'))
            <x-alert type="error" dismissible>{{ session('error') }}</x-alert>
        @endif

        @if($parents->isEmpty())
            <x-empty-state icon="folder" title="Belum ada kategori" description="Buat kategori utama terlebih dahulu, lalu tambahkan subkategori.">
                <a href="{{ route('admin.categories.create') }}" class="btn-brand">Tambah Kategori</a>
            </x-empty-state>
        @else
            <div class="space-y-4">
                @foreach($parents as $parent)
                    <div class="card">
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-6 py-4">
                            <div class="flex items-center gap-3">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <h3 class="font-semibold text-navy-900">{{ $parent->name }}</h3>
                                        <x-status-badge :status="$parent->is_active ? 'active' : 'inactive'" />
                                        <span class="badge-slate">{{ $parent->scoring_type === 'weighted' ? 'Berbobot' : 'Pilihan Ganda' }}</span>
                                    </div>
                                    <p class="mt-0.5 text-xs text-slate-500">{{ $parent->questions_count }} soal langsung &middot; {{ $parent->children->count() }} subkategori</p>
                                </div>
                            </div>
                            <div class="flex items-center gap-1">
                                <a href="{{ route('admin.categories.create', ['parent' => $parent->id]) }}" class="btn-ghost btn-sm">+ Sub</a>
                                <form method="POST" action="{{ route('admin.categories.toggle', $parent) }}">
                                    @csrf
                                    <button class="btn-ghost btn-sm">{{ $parent->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                </form>
                                <a href="{{ route('admin.categories.edit', $parent) }}" class="btn-ghost btn-sm">
                                    <x-icon name="pencil" class="h-4 w-4" />
                                </a>
                                <x-delete-form :action="route('admin.categories.destroy', $parent)" message="Hapus kategori ini beserta subkategorinya?" />
                            </div>
                        </div>

                        @if($parent->children->isNotEmpty())
                            <div class="table-wrap">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Subkategori</th>
                                            <th>Skema</th>
                                            <th>Soal</th>
                                            <th>Status</th>
                                            <th></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($parent->children as $child)
                                            <tr>
                                                <td class="font-medium text-navy-900">{{ $child->name }}</td>
                                                <td>{{ $child->scoring_type === 'weighted' ? 'Berbobot' : 'Pilihan Ganda' }}</td>
                                                <td>{{ $child->questions_count }}</td>
                                                <td><x-status-badge :status="$child->is_active ? 'active' : 'inactive'" /></td>
                                                <td class="text-right">
                                                    <div class="flex items-center justify-end gap-1">
                                                        <form method="POST" action="{{ route('admin.categories.toggle', $child) }}">
                                                            @csrf
                                                            <button class="btn-ghost btn-sm">{{ $child->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                                        </form>
                                                        <a href="{{ route('admin.categories.edit', $child) }}" class="btn-ghost btn-sm">
                                                            <x-icon name="pencil" class="h-4 w-4" />
                                                        </a>
                                                        <x-delete-form :action="route('admin.categories.destroy', $child)" />
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</x-layouts.admin>

<x-layouts.admin title="Tambah Kategori" active="categories">
    <div class="mx-auto max-w-2xl space-y-6">
        <x-page-header title="Tambah Kategori" subtitle="Buat kategori utama atau subkategori baru." />
        @include('admin.categories._form', [
            'category' => null,
            'parents' => $parents,
            'action' => route('admin.categories.store'),
            'method' => 'POST',
        ])
    </div>
</x-layouts.admin>

<x-layouts.admin title="Tambah Paket" active="packages">
    <div class="space-y-6">
        <x-page-header title="Tambah Paket" subtitle="Buat paket kuota tes baru." />
        @include('admin.packages._form', [
            'package' => null,
            'categories' => $categories,
            'action' => route('admin.packages.store'),
            'method' => 'POST',
        ])
    </div>
</x-layouts.admin>

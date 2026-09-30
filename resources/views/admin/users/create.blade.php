<x-layouts.admin title="Tambah User" active="users">
    <div class="space-y-6">
        <x-page-header title="Tambah User" subtitle="Buat akun pengguna atau administrator baru." />
        @include('admin.users._form', [
            'user' => null,
            'action' => route('admin.users.store'),
            'method' => 'POST',
        ])
    </div>
</x-layouts.admin>

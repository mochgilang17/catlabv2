<x-layouts.admin :title="'Edit User — ' . $user->name" active="users">
    <div class="space-y-6">
        <x-page-header title="Edit User" :subtitle="$user->name" />
        @include('admin.users._form', [
            'user' => $user,
            'action' => route('admin.users.update', $user),
            'method' => 'PUT',
        ])
    </div>
</x-layouts.admin>

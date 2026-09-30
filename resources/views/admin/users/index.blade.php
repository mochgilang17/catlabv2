<x-layouts.admin title="User" active="users">
    <div class="space-y-6">
        <x-page-header title="Manajemen User" subtitle="Kelola akun pengguna dan administrator.">
            <x-slot:actions>
                <a href="{{ route('admin.users.create') }}" class="btn-brand">
                    <x-icon name="plus" class="h-4 w-4" /> Tambah User
                </a>
            </x-slot:actions>
        </x-page-header>

        @if(session('success'))
            <x-alert type="success" dismissible>{{ session('success') }}</x-alert>
        @endif
        @if(session('error'))
            <x-alert type="error" dismissible>{{ session('error') }}</x-alert>
        @endif

        <form method="GET" class="card flex flex-wrap items-end gap-3 p-4">
            <div class="min-w-[200px] flex-1">
                <label class="form-label">Cari</label>
                <input type="text" name="q" value="{{ request('q') }}" class="form-input" placeholder="Nama atau email...">
            </div>
            <div>
                <label class="form-label">Role</label>
                <select name="role" class="form-select">
                    <option value="">Semua</option>
                    <option value="user" {{ request('role') === 'user' ? 'selected' : '' }}>User</option>
                    <option value="admin" {{ request('role') === 'admin' ? 'selected' : '' }}>Admin</option>
                </select>
            </div>
            <div>
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="">Semua</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Aktif</option>
                    <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Nonaktif</option>
                </select>
            </div>
            <button type="submit" class="btn-primary">Filter</button>
        </form>

        <div class="card">
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Role</th>
                            <th>Kuota</th>
                            <th>Tes</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($users as $user)
                            <tr>
                                <td>
                                    <p class="font-medium text-navy-900">{{ $user->name }}</p>
                                    <p class="text-xs text-slate-500">{{ $user->email }}</p>
                                </td>
                                <td>
                                    <span class="badge-{{ $user->isAdmin() ? 'brand' : 'slate' }}">
                                        {{ $user->isAdmin() ? 'Admin' : 'User' }}
                                    </span>
                                </td>
                                <td>
                                    <span class="font-medium text-navy-900">{{ $user->totalQuotaLeft() }}</span>
                                    <span class="text-xs text-slate-400">/ {{ $user->free_quota + $user->paid_quota }}</span>
                                </td>
                                <td>{{ $user->tests_count }}</td>
                                <td><x-status-badge :status="$user->is_active ? 'active' : 'inactive'" /></td>
                                <td class="text-right">
                                    <div class="flex items-center justify-end gap-1">
                                        <a href="{{ route('admin.users.show', $user) }}" class="btn-ghost btn-sm">Detail</a>
                                        <a href="{{ route('admin.users.edit', $user) }}" class="btn-ghost btn-sm">
                                            <x-icon name="pencil" class="h-4 w-4" />
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-8 text-center text-slate-500">Tidak ada user.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div>{{ $users->links() }}</div>
    </div>
</x-layouts.admin>

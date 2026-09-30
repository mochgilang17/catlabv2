<x-layouts.admin title="Edit Paket" active="packages">
    <div class="space-y-6">
        <x-page-header title="Edit Paket" :subtitle="$package->name" />
        @include('admin.packages._form', [
            'package' => $package,
            'categories' => $categories,
            'action' => route('admin.packages.update', $package),
            'method' => 'PUT',
        ])
    </div>
</x-layouts.admin>

<x-layouts.admin title="Edit Kategori" active="categories">
    <div class="mx-auto max-w-2xl space-y-6">
        <x-page-header title="Edit Kategori" :subtitle="$category->name" />
        @include('admin.categories._form', [
            'category' => $category,
            'parents' => $parents,
            'action' => route('admin.categories.update', $category),
            'method' => 'PUT',
        ])
    </div>
</x-layouts.admin>

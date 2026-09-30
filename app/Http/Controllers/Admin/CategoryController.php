<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(Request $request): View
    {
        $parents = Category::parents()
            ->with(['children' => fn ($q) => $q->withCount('questions')->orderBy('order')])
            ->withCount('questions')
            ->orderBy('order')
            ->get();

        return view('admin.categories.index', compact('parents'));
    }

    public function create(): View
    {
        $parents = Category::parents()->orderBy('name')->get();
        return view('admin.categories.create', compact('parents'));
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['slug'] = Category::generateSlug($data['name']);

        Category::create($data);

        return redirect()->route('admin.categories.index')->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function edit(Category $category): View
    {
        $parents = Category::parents()->whereKeyNot($category->id)->orderBy('name')->get();
        return view('admin.categories.edit', compact('category', 'parents'));
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $data = $request->validated();

        // Cegah kategori menjadi parent dirinya sendiri
        if (! empty($data['parent_id']) && (int) $data['parent_id'] === $category->id) {
            return back()->with('error', 'Kategori tidak dapat menjadi subkategori dirinya sendiri.');
        }

        if ($data['name'] !== $category->name) {
            $data['slug'] = Category::generateSlug($data['name'], $category->id);
        }

        $category->update($data);

        return redirect()->route('admin.categories.index')->with('success', 'Kategori berhasil diperbarui.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->questions()->exists()) {
            return back()->with('error', 'Kategori tidak dapat dihapus karena masih memiliki soal.');
        }

        $category->delete();

        return redirect()->route('admin.categories.index')->with('success', 'Kategori berhasil dihapus.');
    }

    /**
     * Toggle aktif/nonaktif.
     */
    public function toggle(Category $category): RedirectResponse
    {
        $category->update(['is_active' => ! $category->is_active]);

        return back()->with('success', 'Status kategori diperbarui.');
    }
}

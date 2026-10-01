<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PackageRequest;
use App\Models\Category;
use App\Models\Package;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PackageController extends Controller
{
    public function index(): View
    {
        $packages = Package::withCount('userPackages')
            ->orderBy('order')
            ->orderBy('price')
            ->get();

        return view('admin.packages.index', compact('packages'));
    }

    public function create(): View
    {
        $categories = Category::parents()->orderBy('name')->get();
        return view('admin.packages.create', compact('categories'));
    }

    public function store(PackageRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['slug'] = Package::generateSlug($data['name']);
        $data['category_ids'] = $request->input('category_ids');
        $data['features'] = array_values(array_filter($request->input('features', [])));

        Package::create($data);

        return redirect()->route('admin.packages.index')->with('success', 'Paket berhasil ditambahkan.');
    }

    public function edit(Package $package): View
    {
        $categories = Category::parents()->orderBy('name')->get();
        return view('admin.packages.edit', compact('package', 'categories'));
    }

    public function update(PackageRequest $request, Package $package): RedirectResponse
    {
        $data = $request->validated();

        if ($data['name'] !== $package->name) {
            $data['slug'] = Package::generateSlug($data['name'], $package->id);
        }

        $data['category_ids'] = $request->input('category_ids');
        $data['features'] = array_values(array_filter($request->input('features', [])));

        $package->update($data);

        return redirect()->route('admin.packages.index')->with('success', 'Paket berhasil diperbarui.');
    }

    public function destroy(Package $package): RedirectResponse
    {
        if ($package->userPackages()->exists()) {
            return back()->with('error', 'Paket tidak dapat dihapus karena sudah pernah dibeli.');
        }

        $package->delete();

        return redirect()->route('admin.packages.index')->with('success', 'Paket berhasil dihapus.');
    }

    public function toggle(Package $package): RedirectResponse
    {
        $package->update(['is_active' => ! $package->is_active]);

        return back()->with('success', 'Status paket diperbarui.');
    }
}

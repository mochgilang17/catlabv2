<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Package;
use Illuminate\View\View;

class PackageController extends Controller
{
    /**
     * Daftar paket yang tersedia untuk dibeli.
     */
    public function index(): View
    {
        $packages = Package::active()
            ->orderBy('order')
            ->orderBy('price')
            ->get();

        return view('user.packages.index', compact('packages'));
    }
}

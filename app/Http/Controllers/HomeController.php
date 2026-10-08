<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Package;
use App\Models\Question;
use App\Models\Test;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class HomeController extends Controller
{
    /**
     * Landing page publik.
     */
    public function index(): View
    {
        $totalUsers = User::where('role', User::ROLE_USER)->count();

        $packages = Package::active()
            ->orderBy('order')
            ->orderBy('price')
            ->get();

        $categories = Category::parents()
            ->active()
            ->with(['children' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('order')
            ->get();

        // Ranking Harian
        $dailyRanking = Test::where('status', 'completed')
            ->where('finished_at', '>=', now()->startOfDay())
            ->select('user_id', DB::raw('SUM(score) as total_score'))
            ->groupBy('user_id')
            ->orderByDesc('total_score')
            ->limit(3)
            ->with('user')
            ->get();

        // Ranking Mingguan
        $weeklyRanking = Test::where('status', 'completed')
            ->where('finished_at', '>=', now()->startOfWeek())
            ->select('user_id', DB::raw('SUM(score) as total_score'))
            ->groupBy('user_id')
            ->orderByDesc('total_score')
            ->limit(3)
            ->with('user')
            ->get();

        // Ranking Bulanan
        $monthlyRanking = Test::where('status', 'completed')
            ->where('finished_at', '>=', now()->startOfMonth())
            ->select('user_id', DB::raw('SUM(score) as total_score'))
            ->groupBy('user_id')
            ->orderByDesc('total_score')
            ->limit(3)
            ->with('user')
            ->get();

        return view('public.home', compact('packages', 'categories', 'totalUsers', 'dailyRanking', 'weeklyRanking', 'monthlyRanking'));
    }

    /**
     * Halaman Tentang Kami.
     */
    public function about(): View
    {
        $stats = [
            'total_users' => User::where('role', User::ROLE_USER)->count(),
            'total_tests' => Test::where('status', 'completed')->count(),
            'total_questions' => Question::active()->count(),
        ];

        return view('public.about', compact('stats'));
    }
}

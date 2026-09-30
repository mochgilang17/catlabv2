<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Package;
use App\Models\Question;
use App\Models\Test;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(): View
    {
        $stats = [
            'total_users' => User::where('role', User::ROLE_USER)->count(),
            'active_users' => User::where('role', User::ROLE_USER)->where('is_active', true)->count(),
            'total_questions' => Question::count(),
            'total_packages' => Package::count(),
            'total_tests' => Test::whereIn('status', [Test::STATUS_COMPLETED, Test::STATUS_EXPIRED])->count(),
            'total_transactions' => Transaction::where('status', Transaction::STATUS_SUCCESS)->count(),
            'revenue' => (float) Transaction::where('status', Transaction::STATUS_SUCCESS)->sum('amount'),
        ];

        $recentTests = Test::with('user')
            ->whereIn('status', [Test::STATUS_COMPLETED, Test::STATUS_EXPIRED])
            ->latest('finished_at')
            ->limit(8)
            ->get();

        $recentTransactions = Transaction::with('user')
            ->latest()
            ->limit(5)
            ->get();

        // Tes 7 hari terakhir untuk mini chart
        $chart = Test::where('finished_at', '>=', now()->subDays(6)->startOfDay())
            ->whereIn('status', [Test::STATUS_COMPLETED, Test::STATUS_EXPIRED])
            ->selectRaw('DATE(finished_at) as date, COUNT(*) as count')
            ->groupBy('date')
            ->pluck('count', 'date');

        $chartData = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i)->toDateString();
            $chartData[] = [
                'label' => now()->subDays($i)->translatedFormat('d M'),
                'value' => (int) ($chart[$date] ?? 0),
            ];
        }

        return view('admin.dashboard', compact('stats', 'recentTests', 'recentTransactions', 'chartData'));
    }
}

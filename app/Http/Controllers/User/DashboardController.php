<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Test;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $stats = [
            'free_used' => $user->free_quota_used,
            'free_total' => $user->free_quota,
            'quota_left' => $user->totalQuotaLeft(),
            'free_left' => $user->freeQuotaLeft(),
            'paid_left' => $user->paidQuotaLeft(),
            'tests_taken' => $user->tests()->whereIn('status', [Test::STATUS_COMPLETED, Test::STATUS_EXPIRED])->count(),
        ];

        $activePackage = $user->activePackage();

        $recentTests = $user->tests()
            ->whereIn('status', [Test::STATUS_COMPLETED, Test::STATUS_EXPIRED])
            ->latest('finished_at')
            ->limit(5)
            ->get();

        $lastTest = $recentTests->first();

        $bestScore = $user->tests()
            ->where('status', Test::STATUS_COMPLETED)
            ->max('score');

        return view('user.dashboard', compact(
            'stats',
            'activePackage',
            'recentTests',
            'lastTest',
            'bestScore'
        ));
    }
}

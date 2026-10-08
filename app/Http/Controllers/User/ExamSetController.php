<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExamSetController extends Controller
{
    /**
     * Halaman pilih paket soal (grid 1–10, gratis vs terkunci).
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('user.tests.paket-soal', [
            'examSets' => $user->examSetAccessList(),
            'quotaLeft' => $user->totalQuotaLeft(),
        ]);
    }
}

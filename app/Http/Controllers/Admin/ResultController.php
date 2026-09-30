<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Test;
use App\Models\TestAnswer;
use App\Models\TestQuestion;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ResultController extends Controller
{
    public function index(Request $request): View
    {
        $query = Test::with('user')
            ->whereIn('status', [Test::STATUS_COMPLETED, Test::STATUS_EXPIRED]);

        if ($search = $request->input('q')) {
            $query->whereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%"));
        }

        $tests = $query->latest('finished_at')->paginate(15)->withQueryString();

        return view('admin.results.index', compact('tests'));
    }

    public function show(Test $test): View
    {
        abort_unless(in_array($test->status, [Test::STATUS_COMPLETED, Test::STATUS_EXPIRED]), 404);

        $test->load('user');

        $testQuestions = TestQuestion::where('test_id', $test->id)
            ->with(['question.options', 'question.category'])
            ->orderBy('order')
            ->get();

        $answers = TestAnswer::where('test_id', $test->id)
            ->get()
            ->keyBy('test_question_id');

        return view('admin.results.show', compact('test', 'testQuestions', 'answers'));
    }
}

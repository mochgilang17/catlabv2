<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\StartTestRequest;
use App\Models\Category;
use App\Models\ExamSet;
use App\Models\Test;
use App\Models\TestAnswer;
use App\Models\TestQuestion;
use App\Services\TestService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class TestController extends Controller
{
    public function __construct(private readonly TestService $tests) {}

    /**
     * Halaman "Mulai Tes": pilih kategori & jumlah soal.
     */
    public function create(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        // Jika masih ada sesi berjalan, lanjutkan
        $ongoing = $user->tests()->where('status', Test::STATUS_IN_PROGRESS)->first();
        if ($ongoing) {
            return redirect()->route('user.tests.take', $ongoing);
        }

        $categories = Category::parents()
            ->active()
            ->with(['children' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('order')
            ->get();

        $examSets = ExamSet::active()
            ->with(['questions' => fn ($q) => $q->where('is_active', true)->with('category')])
            ->orderBy('order')
            ->get();

        return view('user.tests.create', [
            'categories' => $categories,
            'examSets' => $examSets,
            'quotaLeft' => $user->totalQuotaLeft(),
            'examSetId' => $request->integer('exam_set_id') ?: null,
            'defaultCount' => (int) setting('questions_per_test', config('catlab.questions_per_test.total', 40)),
            'duration' => (int) setting('default_duration', config('catlab.default_duration', 60)),
        ]);
    }

    /**
     * Buat sesi tes (kuota divalidasi & dikurangi di backend via TestService).
     */
    public function store(StartTestRequest $request): RedirectResponse
    {
        try {
            $test = $this->tests->startTest(
                $request->user(),
                (int) $request->input('exam_set_id'),
            );
        } catch (RuntimeException $e) {
            return redirect()->route('user.tests.create')->with('error', $e->getMessage());
        }

        return redirect()->route('user.tests.take', $test);
    }

    /**
     * Halaman pengerjaan tes.
     */
    public function take(Request $request, Test $test): View|RedirectResponse
    {
        $this->authorize('view', $test);

        // Jika sudah selesai, arahkan ke hasil
        if (! $test->isInProgress()) {
            return redirect()->route('user.tests.result', $test);
        }

        // Jika melewati batas waktu, auto-submit
        if ($test->remainingSeconds() <= 0) {
            $this->tests->finishTest($test, auto: true);

            return redirect()->route('user.tests.result', $test)
                ->with('info', 'Waktu pengerjaan telah habis. Tes diselesaikan otomatis.');
        }

        $testQuestions = TestQuestion::where('test_id', $test->id)
            ->with('question.options')
            ->orderBy('order')
            ->get();

        // Jawaban yang sudah tersimpan (tanpa membocorkan kunci)
        $answers = TestAnswer::where('test_id', $test->id)
            ->pluck('question_option_id', 'test_question_id');

        return view('user.tests.take', [
            'test' => $test,
            'testQuestions' => $testQuestions,
            'answers' => $answers,
            'remainingSeconds' => $test->remainingSeconds(),
        ]);
    }

    /**
     * Simpan jawaban (AJAX). Backend tidak mengembalikan kunci jawaban.
     */
    public function saveAnswer(Request $request, Test $test, TestQuestion $testQuestion): JsonResponse
    {
        $this->authorize('update', $test);

        if ($testQuestion->test_id !== $test->id) {
            abort(404);
        }

        $validated = $request->validate([
            'option_id' => ['nullable', 'integer', 'exists:question_options,id'],
        ]);

        try {
            $this->tests->saveAnswer($test, $testQuestion->id, $validated['option_id'] ?? null);
        } catch (RuntimeException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }

        return response()->json([
            'ok' => true,
            'answered' => ! empty($validated['option_id']),
            'remaining' => $test->remainingSeconds(),
        ]);
    }

    /**
     * Selesaikan tes & hitung nilai.
     */
    public function finish(Request $request, Test $test): RedirectResponse
    {
        $this->authorize('update', $test);

        if ($test->isInProgress()) {
            // Jika waktu sudah habis, tandai sebagai expired (bukan completed).
            $this->tests->finishTest($test, auto: $test->remainingSeconds() <= 0);
        }

        return redirect()->route('user.tests.result', $test);
    }

    /**
     * Riwayat tes.
     */
    public function index(Request $request): View
    {
        $tests = $request->user()->tests()
            ->whereIn('status', [Test::STATUS_COMPLETED, Test::STATUS_EXPIRED])
            ->latest('finished_at')
            ->paginate(10);

        return view('user.tests.index', compact('tests'));
    }

    /**
     * Detail hasil tes (dengan pembahasan).
     */
    public function result(Request $request, Test $test): View|RedirectResponse
    {
        $this->authorize('view', $test);

        if ($test->isInProgress()) {
            return redirect()->route('user.tests.take', $test);
        }

        $testQuestions = TestQuestion::where('test_id', $test->id)
            ->with(['question.options', 'question.category'])
            ->orderBy('order')
            ->get();

        $answers = TestAnswer::where('test_id', $test->id)
            ->get()
            ->keyBy('test_question_id');

        $summary = $this->buildSummary($test);

        return view('user.tests.result', compact('test', 'testQuestions', 'answers', 'summary'));
    }

    /**
     * Tampilan pembahasan (concept: same page, but ensure answers revealed).
     */
    public function review(Request $request, Test $test): View|RedirectResponse
    {
        return $this->result($request, $test);
    }

    private function buildSummary(Test $test): array
    {
        $total = $test->total_questions;
        $answered = $test->correct_count + $test->wrong_count;

        return [
            'total' => $total,
            'correct' => $test->correct_count,
            'wrong' => $test->wrong_count,
            'unanswered' => $test->unanswered_count,
            'score' => (float) $test->score,
            'score_twk' => (float) $test->score_twk,
            'score_tiu' => (float) $test->score_tiu,
            'score_tkp' => (float) $test->score_tkp,
            'duration' => $test->durationFormatted(),
        ];
    }
}

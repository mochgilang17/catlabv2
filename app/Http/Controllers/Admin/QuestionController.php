<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\QuestionRequest;
use App\Models\Category;
use App\Models\Question;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class QuestionController extends Controller
{
    public function index(Request $request): View
    {
        $query = Question::with(['category', 'subcategory'])
            ->withCount('options');

        if ($search = $request->input('q')) {
            $query->where('question_text', 'like', "%{$search}%");
        }

        if ($categoryId = $request->input('category_id')) {
            $query->where('category_id', $categoryId);
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->input('status') === 'active');
        }

        $questions = $query->latest()->paginate(15)->withQueryString();
        $categories = Category::parents()->orderBy('name')->get();

        return view('admin.questions.index', compact('questions', 'categories'));
    }

    public function create(): View
    {
        $categories = Category::parents()->with('children')->orderBy('order')->get();
        return view('admin.questions.create', compact('categories'));
    }

    public function store(QuestionRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request) {
            $question = Question::create([
                'category_id' => $request->category_id,
                'subcategory_id' => $request->subcategory_id,
                'question_text' => $request->question_text,
                'explanation' => $request->explanation,
                'scoring_type' => $request->scoring_type,
                'is_active' => $request->boolean('is_active', true),
            ]);

            $this->saveOptions($question, $request);
        });

        return redirect()->route('admin.questions.index')->with('success', 'Soal berhasil ditambahkan.');
    }

    public function edit(Question $question): View
    {
        $question->load(['options' => fn ($q) => $q->orderBy('order')]);
        $categories = Category::parents()->with('children')->orderBy('order')->get();

        return view('admin.questions.edit', compact('question', 'categories'));
    }

    public function update(QuestionRequest $request, Question $question): RedirectResponse
    {
        DB::transaction(function () use ($request, $question) {
            $question->update([
                'category_id' => $request->category_id,
                'subcategory_id' => $request->subcategory_id,
                'question_text' => $request->question_text,
                'explanation' => $request->explanation,
                'scoring_type' => $request->scoring_type,
                'is_active' => $request->boolean('is_active', true),
            ]);

            $question->options()->delete();
            $this->saveOptions($question, $request);
        });

        return redirect()->route('admin.questions.index')->with('success', 'Soal berhasil diperbarui.');
    }

    public function destroy(Question $question): RedirectResponse
    {
        $question->delete();

        return redirect()->route('admin.questions.index')->with('success', 'Soal berhasil dihapus.');
    }

    public function toggle(Question $question): RedirectResponse
    {
        $question->update(['is_active' => ! $question->is_active]);

        return back()->with('success', 'Status soal diperbarui.');
    }

    /**
     * Simpan opsi A-E beserta jawaban benar / bobot.
     */
    private function saveOptions(Question $question, QuestionRequest $request): void
    {
        $options = $request->input('options', []);
        $order = 0;

        foreach ($options as $opt) {
            // Lewati baris kosong
            if (empty(trim($opt['option_text'] ?? ''))) {
                continue;
            }

            $question->options()->create([
                'label' => strtoupper($opt['label']),
                'option_text' => $opt['option_text'],
                'is_correct' => ! empty($opt['is_correct']),
                'weight' => (int) ($opt['weight'] ?? 0),
                'order' => $order++,
            ]);
        }
    }
}

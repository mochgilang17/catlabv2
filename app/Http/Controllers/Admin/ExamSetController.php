<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ExamSetRequest;
use App\Models\Category;
use App\Models\ExamSet;
use App\Models\ExamSetQuestion;
use App\Models\Package;
use App\Models\Question;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ExamSetController extends Controller
{
    public function index(): View
    {
        $examSets = ExamSet::withCount('examSetQuestions')
            ->orderBy('order')
            ->orderBy('name')
            ->get();

        return view('admin.exam-sets.index', compact('examSets'));
    }

    public function create(): View
    {
        return view('admin.exam-sets.create', [
            'examSet' => null,
            'questions' => $this->questionOptions(),
            'packages' => Package::orderBy('name')->get(),
        ]);
    }

    public function store(ExamSetRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['slug'] = ExamSet::generateSlug($data['name']);

        $questionIds = $request->input('question_ids', []);
        unset($data['question_ids']);

        $packageIds = $request->input('package_ids', []);
        unset($data['package_ids']);

        DB::transaction(function () use ($data, $questionIds, $packageIds) {
            $examSet = ExamSet::create($data);
            $this->syncQuestions($examSet, $questionIds);
            $examSet->packages()->sync($packageIds);
        });

        return redirect()->route('admin.exam-sets.index')->with('success', 'Paket soal berhasil ditambahkan.');
    }

    public function edit(ExamSet $examSet): View
    {
        $examSet->load(['examSetQuestions', 'packages']);

        return view('admin.exam-sets.edit', [
            'examSet' => $examSet,
            'questions' => $this->questionOptions($examSet->id),
            'packages' => Package::orderBy('name')->get(),
        ]);
    }

    public function update(ExamSetRequest $request, ExamSet $examSet): RedirectResponse
    {
        $data = $request->validated();

        if ($data['name'] !== $examSet->name) {
            $data['slug'] = ExamSet::generateSlug($data['name'], $examSet->id);
        }

        $questionIds = $request->input('question_ids', []);
        unset($data['question_ids']);

        $packageIds = $request->input('package_ids', []);
        unset($data['package_ids']);

        DB::transaction(function () use ($examSet, $data, $questionIds, $packageIds) {
            $examSet->update($data);
            $this->syncQuestions($examSet, $questionIds);
            $examSet->packages()->sync($packageIds);
        });

        return redirect()->route('admin.exam-sets.index')->with('success', 'Paket soal berhasil diperbarui.');
    }

    public function destroy(ExamSet $examSet): RedirectResponse
    {
        if ($examSet->tests()->exists()) {
            return back()->with('error', 'Paket soal tidak dapat dihapus karena sudah pernah dikerjakan.');
        }

        $examSet->delete();

        return redirect()->route('admin.exam-sets.index')->with('success', 'Paket soal berhasil dihapus.');
    }

    public function toggle(ExamSet $examSet): RedirectResponse
    {
        $examSet->update(['is_active' => ! $examSet->is_active]);

        return back()->with('success', 'Status paket soal diperbarui.');
    }

    protected function questionOptions(?int $currentExamSetId = null)
    {
        $parents = Category::parents()->orderBy('order')->get();

        // Peta question_id => [nama paket] yang memakainya (selain paket yang sedang diedit).
        $usedIn = ExamSetQuestion::query()
            ->with('examSet:id,name')
            ->when($currentExamSetId, fn ($q) => $q->where('exam_set_id', '!=', $currentExamSetId))
            ->get()
            ->groupBy('question_id')
            ->map(fn ($rows) => $rows->map(fn ($row) => $row->examSet?->name)->filter()->values());

        return Question::with(['category', 'subcategory'])
            ->where('is_active', true)
            ->whereHas('category', fn ($q) => $q->where('is_active', true))
            ->when($parents->isNotEmpty(), fn ($q) => $q->whereIn('category_id', $parents->pluck('id')))
            ->get()
            ->sortBy(fn ($question) => sprintf('%03d-%03d', (int) $question->category_id, (int) $question->id))
            ->map(function (Question $question) use ($usedIn) {
                $question->used_in_sets = $usedIn->get($question->id, collect())->all();

                return $question;
            })
            ->groupBy(fn ($question) => $question->category?->name ?? 'Tanpa Kategori');
    }

    /**
     * Sinkronkan daftar soal anggota paket dengan urutan sesuai urutan pengiriman.
     *
     * @param  array<int,int>  $questionIds
     */
    protected function syncQuestions(ExamSet $examSet, array $questionIds): void
    {
        // Hilangkan duplikat, pertahankan urutan asli.
        $ids = array_values(array_unique(array_map('intval', $questionIds)));

        $examSet->examSetQuestions()->delete();

        foreach ($ids as $index => $questionId) {
            $examSet->examSetQuestions()->create([
                'question_id' => $questionId,
                'order' => $index + 1,
            ]);
        }
    }
}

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
    public function exportTemplate()
    {
        $headers = [
            'question_text',
            'explanation',
            'category',
            'subcategory',
            'scoring_type',
            'option_a',
            'option_b',
            'option_c',
            'option_d',
            'option_e',
            'correct_answer',
            'weight_a',
            'weight_b',
            'weight_c',
            'weight_d',
            'weight_e',
        ];

        $callback = function () use ($headers) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $headers);

            // Contoh 1: Pilihan Ganda (TWK/TIU)
            fputcsv($file, [
                'Sikap yang mencerminkan nilai nasionalisme adalah...',
                'Nasionalisme diwujudkan lewat menghargai keberagaman.',
                'TWK',
                'Nasionalisme',
                'correct',
                'Mengutamakan kepentingan pribadi',
                'Menghargai keberagaman suku dan budaya',
                'Membatasi interaksi kelompok',
                'Menganggap budaya sendiri paling unggul',
                'Menolak produk dalam negeri',
                'B',
                '0', '0', '0', '0', '0',
            ]);

            // Contoh 2: Berbobot (TKP)
            fputcsv($file, [
                'Seorang warga mengeluh karena antrean panjang. Tindakan Anda...',
                'Pelayanan publik mengutamakan komunikasi dan prosedur.',
                'TKP',
                'Pelayanan Publik',
                'weighted',
                'Menyuruhnya kembali besok',
                'Memintanya bersabar tanpa penjelasan',
                'Menjelaskan alur dan mempercepat proses',
                'Mengabaikan keluhan',
                'Menyalahkan sistem di depan warga',
                '',
                '1', '2', '5', '1', '2',
            ]);

            fclose($file);
        };

        return response()->stream($callback, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="template_soal_catlab.csv"',
        ]);
    }

    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ]);

        $file = fopen($request->file('csv_file')->getPathname(), 'r');
        $header = fgetcsv($file);

        if (!$header || count($header) < 11) {
            fclose($file);
            return back()->with('error', 'Format header CSV tidak valid. Gunakan template yang disediakan.');
        }

        $imported = 0;

        DB::transaction(function () use ($file, &$imported) {
            while (($row = fgetcsv($file)) !== false) {
                if (empty(trim($row[0] ?? ''))) {
                    continue;
                }

                $questionText = trim($row[0]);
                $explanation = trim($row[1] ?? '');
                $categoryName = trim($row[2] ?? '');
                $subcategoryName = trim($row[3] ?? '');
                $scoringType = strtolower(trim($row[4] ?? 'correct')) === 'weighted' ? 'weighted' : 'correct';

                // Cari atau buat kategori utama
                $category = Category::firstOrCreate(
                    ['name' => $categoryName, 'parent_id' => null],
                    ['scoring_type' => $scoringType, 'is_active' => true]
                );

                // Cari atau buat subkategori
                $subcategory = null;
                if (!empty($subcategoryName)) {
                    $subcategory = Category::firstOrCreate(
                        ['name' => $subcategoryName, 'parent_id' => $category->id],
                        ['scoring_type' => $scoringType, 'is_active' => true]
                    );
                }

                $question = Question::create([
                    'category_id' => $category->id,
                    'subcategory_id' => $subcategory?->id,
                    'question_text' => $questionText,
                    'explanation' => $explanation,
                    'scoring_type' => $scoringType,
                    'is_active' => true,
                ]);

                $correctLabel = strtoupper(trim($row[10] ?? ''));
                $labels = ['A', 'B', 'C', 'D', 'E'];
                $optionIndexes = [5, 6, 7, 8, 9];
                $weightIndexes = [11, 12, 13, 14, 15];

                foreach ($labels as $idx => $label) {
                    $optText = trim($row[$optionIndexes[$idx]] ?? '');
                    if (empty($optText)) {
                        continue;
                    }

                    $weight = (int) ($row[$weightIndexes[$idx]] ?? 0);
                    $isCorrect = ($scoringType === 'correct') ? ($correctLabel === $label) : ($weight >= 4);

                    $question->options()->create([
                        'label' => $label,
                        'option_text' => $optText,
                        'is_correct' => $isCorrect,
                        'weight' => $weight,
                        'order' => $idx,
                    ]);
                }

                $imported++;
            }
        });

        fclose($file);

        return redirect()->route('admin.questions.index')->with('success', "Berhasil mengimpor {$imported} soal.");
    }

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

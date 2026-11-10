<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\QuestionRequest;
use App\Models\Category;
use App\Models\Question;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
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

    /**
     * Tahap 1: unggah CSV, parsing, tampilkan preview (belum menyimpan apa pun).
     */
    public function import(Request $request): View|RedirectResponse
    {
        $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ]);

        $file = fopen($request->file('csv_file')->getPathname(), 'r');
        $header = fgetcsv($file);

        if (! $header || count($header) < 11) {
            fclose($file);

            return back()->with('error', 'Format header CSV tidak valid. Gunakan template yang disediakan.');
        }

        $rows = [];
        $line = 1;

        while (($row = fgetcsv($file)) !== false) {
            $line++;

            if (empty(trim($row[0] ?? ''))) {
                continue;
            }

            $rows[] = $this->parseRow($row, $line);
        }

        fclose($file);

        if (empty($rows)) {
            return back()->with('error', 'File CSV tidak berisi data soal.');
        }

        // Simpan sementara (15 menit) sampai admin menekan tombol konfirmasi.
        $token = (string) Str::uuid();
        Cache::put('question_import:'.$token, $rows, now()->addMinutes(15));

        return view('admin.questions.import-preview', [
            'rows' => $rows,
            'token' => $token,
            'originalName' => $request->file('csv_file')->getClientOriginalName(),
        ]);
    }

    /**
     * Tahap 2: simpan hasil import yang sudah dikonfirmasi admin.
     */
    public function confirmImport(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
        ]);

        $rows = Cache::pull('question_import:'.$validated['token']);

        if (empty($rows)) {
            return redirect()->route('admin.questions.index')
                ->with('error', 'Sesi import sudah kedaluwarsa. Silakan unggah ulang file CSV.');
        }

        $imported = 0;

        DB::transaction(function () use ($rows, &$imported) {
            foreach ($rows as $row) {
                $this->persistRow($row);
                $imported++;
            }
        });

        return redirect()->route('admin.questions.index')->with('success', "Berhasil mengimpor {$imported} soal.");
    }

    /**
     * Ubah satu baris CSV menjadi struktur data tervalidasi untuk preview/simpan.
     *
     * @param  array<int,string>  $row
     * @return array<string,mixed>
     */
    protected function parseRow(array $row, int $line): array
    {
        $questionText = trim($row[0] ?? '');
        $explanation = trim($row[1] ?? '');
        $categoryName = trim($row[2] ?? '');
        $subcategoryName = trim($row[3] ?? '');
        $scoringType = strtolower(trim($row[4] ?? 'correct')) === 'weighted' ? 'weighted' : 'correct';
        $correctLabel = strtoupper(trim($row[10] ?? ''));

        $labels = ['A', 'B', 'C', 'D', 'E'];
        $optionIndexes = [5, 6, 7, 8, 9];
        $weightIndexes = [11, 12, 13, 14, 15];

        $options = [];
        foreach ($labels as $idx => $label) {
            $optText = trim($row[$optionIndexes[$idx]] ?? '');
            if ($optText === '') {
                continue;
            }

            $weight = (int) ($row[$weightIndexes[$idx]] ?? 0);
            $isCorrect = ($scoringType === 'correct') ? ($correctLabel === $label) : ($weight >= 4);

            $options[] = [
                'label' => $label,
                'option_text' => $optText,
                'is_correct' => $isCorrect,
                'weight' => $weight,
            ];
        }

        return [
            'line' => $line,
            'question_text' => $questionText,
            'explanation' => $explanation,
            'category' => $categoryName,
            'subcategory' => $subcategoryName,
            'scoring_type' => $scoringType,
            'options' => $options,
            'error' => $this->validateRow($questionText, $categoryName, $scoringType, $options, $correctLabel),
        ];
    }

    /**
     * Validasi isi baris import. Mengembalikan pesan error atau null jika valid.
     *
     * @param  array<int,array<string,mixed>>  $options
     */
    protected function validateRow(string $questionText, string $categoryName, string $scoringType, array $options, string $correctLabel): ?string
    {
        if ($questionText === '') {
            return 'Pertanyaan kosong.';
        }

        if ($categoryName === '') {
            return 'Kategori utama kosong.';
        }

        if (count($options) < 2) {
            return 'Minimal 2 opsi jawaban.';
        }

        if ($scoringType === 'correct') {
            $labels = array_column($options, 'label');
            if ($correctLabel === '' || ! in_array($correctLabel, $labels, true)) {
                return 'Kunci jawaban (correct_answer) tidak sesuai opsi yang ada.';
            }
        }

        return null;
    }

    /**
     * Simpan satu baris import ke database (membuat kategori bila belum ada).
     *
     * @param  array<string,mixed>  $row
     */
    protected function persistRow(array $row): void
    {
        $category = Category::firstOrCreate(
            ['name' => $row['category'], 'parent_id' => null],
            ['scoring_type' => $row['scoring_type'], 'is_active' => true]
        );

        $subcategory = null;
        if (! empty($row['subcategory'])) {
            $subcategory = Category::firstOrCreate(
                ['name' => $row['subcategory'], 'parent_id' => $category->id],
                ['scoring_type' => $row['scoring_type'], 'is_active' => true]
            );
        }

        $question = Question::create([
            'category_id' => $category->id,
            'subcategory_id' => $subcategory?->id,
            'question_text' => $row['question_text'],
            'explanation' => $row['explanation'],
            'scoring_type' => $row['scoring_type'],
            'is_active' => true,
        ]);

        foreach ($row['options'] as $idx => $option) {
            $question->options()->create([
                'label' => $option['label'],
                'option_text' => $option['option_text'],
                'is_correct' => $option['is_correct'],
                'weight' => $option['weight'],
                'order' => $idx,
            ]);
        }
    }

    public function index(Request $request): View
    {
        // Filter multi-nilai: categories[], subcategories[], schemas[], statuses[].
        $filters = [
            'q' => $request->input('q'),
            'categories' => array_filter((array) $request->input('categories', [])),
            'subcategories' => array_filter((array) $request->input('subcategories', [])),
            'schemas' => array_filter((array) $request->input('schemas', [])),
            'statuses' => array_filter((array) $request->input('statuses', [])),
        ];

        $questions = $this->filteredQuery($filters)
            ->with(['category', 'subcategory'])
            ->withCount('options')
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $categories = Category::parents()->orderBy('name')->get();
        $subcategories = Category::whereNotNull('parent_id')->orderBy('name')->get(['id', 'name', 'parent_id']);

        return view('admin.questions.index', compact('questions', 'categories', 'subcategories', 'filters'));
    }

    /**
     * Query bank soal dengan dukungan filter multi-nilai.
     *
     * @param  array<string,mixed>  $filters
     */
    protected function filteredQuery(array $filters): Builder
    {
        $query = Question::query();

        if (! empty($filters['q'])) {
            $query->where('question_text', 'like', '%'.$filters['q'].'%');
        }

        if (! empty($filters['categories'])) {
            $query->whereIn('category_id', $filters['categories']);
        }

        if (! empty($filters['subcategories'])) {
            $query->whereIn('subcategory_id', $filters['subcategories']);
        }

        if (! empty($filters['schemas'])) {
            $query->whereIn('scoring_type', $filters['schemas']);
        }

        if (! empty($filters['statuses'])) {
            $statuses = array_map(fn ($s) => $s === 'active', $filters['statuses']);
            $query->whereIn('is_active', $statuses);
        }

        return $query;
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'question_ids' => ['required', 'array', 'min:1'],
            'question_ids.*' => ['integer', 'exists:questions,id'],
        ], [
            'question_ids.required' => 'Pilih minimal satu soal untuk dihapus.',
        ]);

        $questions = Question::with('options')->whereIn('id', $validated['question_ids'])->get();

        foreach ($questions as $question) {
            $this->deleteImage($question->image_path);
            $question->options->each(fn ($option) => $this->deleteImage($option->image_path));
        }

        $deleted = Question::whereIn('id', $validated['question_ids'])->delete();

        return redirect()->route('admin.questions.index')
            ->with('success', "{$deleted} soal berhasil dihapus.");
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
                'image_path' => $this->storeImage($request->file('image')),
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
            $oldImages = $question->options()->pluck('image_path', 'label')->filter()->all();

            $question->update([
                'category_id' => $request->category_id,
                'subcategory_id' => $request->subcategory_id,
                'question_text' => $request->question_text,
                'image_path' => $request->hasFile('image')
                    ? tap($this->storeImage($request->file('image')), fn () => $this->deleteImage($question->image_path))
                    : $question->image_path,
                'explanation' => $request->explanation,
                'scoring_type' => $request->scoring_type,
                'is_active' => $request->boolean('is_active', true),
            ]);

            $question->options()->delete();
            $this->saveOptions($question, $request, $oldImages);
        });

        return redirect()->route('admin.questions.index')->with('success', 'Soal berhasil diperbarui.');
    }

    public function destroy(Question $question): RedirectResponse
    {
        $this->deleteImage($question->image_path);
        $question->options()->pluck('image_path')->filter()->each(fn ($path) => $this->deleteImage($path));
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
    private function saveOptions(Question $question, QuestionRequest $request, array $oldImages = []): void
    {
        $options = $request->input('options', []);
        $order = 0;

        foreach ($options as $index => $opt) {
            // Lewati baris kosong
            if (empty(trim($opt['option_text'] ?? ''))) {
                continue;
            }

            $label = strtoupper($opt['label']);
            $file = $request->file("options.{$index}.image");

            $question->options()->create([
                'label' => $label,
                'option_text' => $opt['option_text'],
                'image_path' => $file ? $this->storeImage($file) : ($oldImages[$label] ?? null),
                'is_correct' => ! empty($opt['is_correct']),
                'weight' => (int) ($opt['weight'] ?? 0),
                'order' => $order++,
            ]);
        }
    }

    private function storeImage($file): ?string
    {
        return $file?->store('questions', 'public');
    }

    private function deleteImage(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }
}

<x-layouts.admin title="Edit Soal" active="questions">
    <div class="space-y-6">
        <x-page-header title="Edit Soal" subtitle="Perbarui pertanyaan atau pilihan jawaban." />
        @include('admin.questions._form', [
            'question' => $question,
            'categories' => $categories,
            'action' => route('admin.questions.update', $question),
            'method' => 'PUT',
        ])
    </div>
</x-layouts.admin>

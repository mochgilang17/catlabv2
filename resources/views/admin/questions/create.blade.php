<x-layouts.admin title="Tambah Soal" active="questions">
    <div class="space-y-6">
        <x-page-header title="Tambah Soal" subtitle="Lengkapi pertanyaan, pilihan jawaban, dan pengaturan penilaian." />
        @include('admin.questions._form', [
            'question' => null,
            'categories' => $categories,
            'action' => route('admin.questions.store'),
            'method' => 'POST',
        ])
    </div>
</x-layouts.admin>

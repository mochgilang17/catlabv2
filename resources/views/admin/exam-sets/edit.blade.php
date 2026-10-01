<x-layouts.admin title="Edit Paket Soal" active="exam-sets">
    <div class="mx-auto max-w-4xl">
        <x-page-header title="Edit {{ $examSet->name }}" subtitle="Atur ulang daftar dan urutan soal paket ini." />
        @include('admin.exam-sets._form', [
            'examSet' => $examSet,
            'questions' => $questions,
            'action' => route('admin.exam-sets.update', $examSet),
            'method' => 'PUT',
        ])
    </div>
</x-layouts.admin>

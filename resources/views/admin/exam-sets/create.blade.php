<x-layouts.admin title="Tambah Paket Soal" active="exam-sets">
    <div class="mx-auto max-w-4xl">
        <x-page-header title="Tambah Paket Soal" subtitle="Tentukan nama paket lalu pilih soal yang menjadi anggotanya." />
        @include('admin.exam-sets._form', [
            'examSet' => $examSet,
            'questions' => $questions,
            'action' => route('admin.exam-sets.store'),
            'method' => 'POST',
        ])
    </div>
</x-layouts.admin>

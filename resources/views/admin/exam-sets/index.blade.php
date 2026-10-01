<x-layouts.admin title="Paket Soal" active="exam-sets">
    <div class="space-y-6">
        <x-page-header title="Paket Soal" subtitle="Susun set soal tetap untuk tryout peserta.">
            <x-slot:actions>
                <a href="{{ route('admin.exam-sets.create') }}" class="btn-brand">
                    <x-icon name="plus" class="h-4 w-4" /> Tambah Paket Soal
                </a>
            </x-slot:actions>
        </x-page-header>

        @if(session('success')) <x-alert type="success" dismissible>{{ session('success') }}</x-alert> @endif
        @if(session('error')) <x-alert type="error" dismissible>{{ session('error') }}</x-alert> @endif

        @if($examSets->isEmpty())
            <x-empty-state icon="document" title="Belum ada paket soal" description="Buat Paket 1 dan masukkan soal sesuai komposisi TWK, TIU, dan TKP." />
        @else
            <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                @foreach($examSets as $examSet)
                    <div class="card flex flex-col p-6">
                        <div class="flex items-start justify-between gap-3">
                            <h3 class="font-bold text-navy-900">{{ $examSet->name }}</h3>
                            <x-status-badge :status="$examSet->is_active ? 'active' : 'inactive'" />
                        </div>
                        @if($examSet->description)
                            <p class="mt-2 text-sm text-slate-500">{{ $examSet->description }}</p>
                        @endif
                        <div class="mt-4 flex flex-wrap gap-2">
                            <span class="badge-brand">{{ $examSet->exam_set_questions_count }} soal</span>
                            <span class="badge-slate">Urutan tetap</span>
                        </div>
                        <div class="mt-auto flex items-center justify-end gap-1 border-t border-slate-100 pt-4">
                            <form method="POST" action="{{ route('admin.exam-sets.toggle', $examSet) }}">
                                @csrf
                                <button type="submit" class="btn-ghost btn-sm">{{ $examSet->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                            </form>
                            <a href="{{ route('admin.exam-sets.edit', $examSet) }}" class="btn-ghost btn-sm" aria-label="Edit paket soal">
                                <x-icon name="pencil" class="h-4 w-4" />
                            </a>
                            <x-delete-form :action="route('admin.exam-sets.destroy', $examSet)" message="Hapus paket soal ini?" />
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</x-layouts.admin>

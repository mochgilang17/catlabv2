<x-layouts.admin title="Bank Soal" active="questions">
    <div class="space-y-6">
        <x-page-header title="Bank Soal" subtitle="Kelola seluruh soal ujian.">
            <x-slot:actions>
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('admin.questions.export-template') }}" class="btn-secondary btn-sm">
                        <x-icon name="document" class="h-4 w-4" /> Download Template CSV
                    </a>
                    
                    <form action="{{ route('admin.questions.import') }}" method="POST" enctype="multipart/form-data" class="inline-flex">
                        @csrf
                        <input type="file" name="csv_file" id="csv_file" class="hidden" accept=".csv,.txt" onchange="this.form.submit()">
                        <label for="csv_file" class="btn-secondary btn-sm cursor-pointer">
                            <x-icon name="play" class="h-4 w-4 rotate-90" /> Import CSV
                        </label>
                    </form>

                    <a href="{{ route('admin.questions.create') }}" class="btn-brand btn-sm">
                        <x-icon name="plus" class="h-4 w-4" /> Tambah Soal
                    </a>
                </div>
            </x-slot:actions>
        </x-page-header>

        @if(session('success'))
            <x-alert type="success" dismissible>{{ session('success') }}</x-alert>
        @endif
        @if(session('error'))
            <x-alert type="error" dismissible>{{ session('error') }}</x-alert>
        @endif

        {{-- Filter --}}
        <form method="GET" class="card flex flex-wrap items-end gap-3 p-4">
            <div class="min-w-[200px] flex-1">
                <label class="form-label">Cari Soal</label>
                <input type="text" name="q" value="{{ request('q') }}" class="form-input" placeholder="Kata kunci pertanyaan...">
            </div>
            <div>
                <label class="form-label">Kategori</label>
                <select name="category_id" class="form-select">
                    <option value="">Semua</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ (string) request('category_id') === (string) $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="">Semua</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Aktif</option>
                    <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Nonaktif</option>
                </select>
            </div>
            <button type="submit" class="btn-primary">Filter</button>
            @if(request()->hasAny(['q', 'category_id', 'status']))
                <a href="{{ route('admin.questions.index') }}" class="btn-ghost">Reset</a>
            @endif
        </form>

        @if($questions->isEmpty())
            <x-empty-state icon="document" title="Belum ada soal" description="Tambahkan soal untuk mulai membangun bank soal.">
                <a href="{{ route('admin.questions.create') }}" class="btn-brand">Tambah Soal</a>
            </x-empty-state>
        @else
            <div class="card">
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Pertanyaan</th>
                                <th>Kategori</th>
                                <th>Skema</th>
                                <th>Opsi</th>
                                <th>Status</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($questions as $question)
                                <tr>
                                    <td class="max-w-md">
                                        <p class="line-clamp-2 text-navy-900">{{ $question->question_text }}</p>
                                    </td>
                                    <td>
                                        <div class="text-slate-700">{{ $question->category?->name }}</div>
                                        @if($question->subcategory)
                                            <div class="text-xs text-slate-400">{{ $question->subcategory->name }}</div>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge-{{ $question->isWeighted() ? 'brand' : 'slate' }}">
                                            {{ $question->isWeighted() ? 'Berbobot' : 'PG' }}
                                        </span>
                                    </td>
                                    <td>{{ $question->options_count }}</td>
                                    <td><x-status-badge :status="$question->is_active ? 'active' : 'inactive'" /></td>
                                    <td class="text-right">
                                        <div class="flex items-center justify-end gap-1">
                                            <form method="POST" action="{{ route('admin.questions.toggle', $question) }}">
                                                @csrf
                                                <button class="btn-ghost btn-sm">{{ $question->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                            </form>
                                            <a href="{{ route('admin.questions.edit', $question) }}" class="btn-ghost btn-sm">
                                                <x-icon name="pencil" class="h-4 w-4" />
                                            </a>
                                            <x-delete-form :action="route('admin.questions.destroy', $question)" message="Hapus soal ini?" />
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div>{{ $questions->links() }}</div>
        @endif
    </div>
</x-layouts.admin>

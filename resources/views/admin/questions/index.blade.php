<x-layouts.admin title="Bank Soal" active="questions">
    <div class="space-y-6">
        <x-page-header title="Bank Soal" subtitle="Kelola seluruh soal ujian.">
            <x-slot:actions>
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('admin.questions.export-template') }}" class="btn-secondary btn-sm">
                        <x-icon name="document" class="h-4 w-4" /> Download Template CSV
                    </a>
                    
                    <form action="{{ route('admin.questions.import') }}" method="POST" enctype="multipart/form-data" class="inline-flex items-center gap-2">
                        @csrf
                        <input type="file" name="csv_file" id="csv_file" class="hidden" accept=".csv,.txt" onchange="this.form.closest('form').querySelector('button[type=submit]').disabled = !this.files.length">
                        <label for="csv_file" class="btn-secondary btn-sm cursor-pointer">
                            <x-icon name="play" class="h-4 w-4 rotate-90" /> Import CSV
                        </label>
                        <button type="submit" class="btn-primary btn-sm" disabled>
                            Preview
                        </button>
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

        {{-- Filter multi-select --}}
        <form method="GET" class="card p-4">
            <div class="grid gap-4 lg:grid-cols-4">
                <div class="lg:col-span-1">
                    <label class="form-label">Cari Soal</label>
                    <input type="text" name="q" value="{{ $filters['q'] }}" class="form-input" placeholder="Kata kunci pertanyaan...">
                </div>
                <div>
                    <span class="form-label">Kategori Utama</span>
                    <div class="space-y-1 rounded-lg border border-slate-200 p-3">
                        @foreach($categories as $cat)
                            <label class="flex cursor-pointer items-center gap-2 text-sm text-slate-700">
                                <input type="checkbox" name="categories[]" value="{{ $cat->id }}" @checked(in_array($cat->id, $filters['categories'])) class="rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                                {{ $cat->name }}
                            </label>
                        @endforeach
                    </div>
                </div>
                <div>
                    <span class="form-label">Subkategori</span>
                    <div class="max-h-36 space-y-1 overflow-y-auto rounded-lg border border-slate-200 p-3">
                        @foreach($subcategories as $sub)
                            <label class="flex cursor-pointer items-center gap-2 text-sm text-slate-700">
                                <input type="checkbox" name="subcategories[]" value="{{ $sub->id }}" @checked(in_array($sub->id, $filters['subcategories'])) class="rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                                {{ $sub->name }}
                            </label>
                        @endforeach
                    </div>
                </div>
                <div>
                    <span class="form-label">Tipe & Status</span>
                    <div class="space-y-1 rounded-lg border border-slate-200 p-3">
                        <label class="flex cursor-pointer items-center gap-2 text-sm text-slate-700">
                            <input type="checkbox" name="schemas[]" value="correct" @checked(in_array('correct', $filters['schemas'])) class="rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                            Pilihan ganda
                        </label>
                        <label class="flex cursor-pointer items-center gap-2 text-sm text-slate-700">
                            <input type="checkbox" name="schemas[]" value="weighted" @checked(in_array('weighted', $filters['schemas'])) class="rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                            Berbobot
                        </label>
                        <hr class="my-2 border-slate-100">
                        <label class="flex cursor-pointer items-center gap-2 text-sm text-slate-700">
                            <input type="checkbox" name="statuses[]" value="active" @checked(in_array('active', $filters['statuses'])) class="rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                            Aktif
                        </label>
                        <label class="flex cursor-pointer items-center gap-2 text-sm text-slate-700">
                            <input type="checkbox" name="statuses[]" value="inactive" @checked(in_array('inactive', $filters['statuses'])) class="rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                            Nonaktif
                        </label>
                    </div>
                </div>
            </div>
            <div class="mt-4 flex flex-wrap gap-2">
                <button type="submit" class="btn-primary">Terapkan Filter</button>
                @if($filters['q'] || $filters['categories'] || $filters['subcategories'] || $filters['schemas'] || $filters['statuses'])
                    <a href="{{ route('admin.questions.index') }}" class="btn-ghost">Reset</a>
                @endif
            </div>
        </form>

        @if($questions->isEmpty())
            <x-empty-state icon="document" title="Belum ada soal" description="Tambahkan soal untuk mulai membangun bank soal.">
                <a href="{{ route('admin.questions.create') }}" class="btn-brand">Tambah Soal</a>
            </x-empty-state>
        @else
            <form method="POST" action="{{ route('admin.questions.bulk-destroy') }}" x-data="{ selected: [], all: false }" onsubmit="return confirm('Hapus soal yang dipilih?')">
                @csrf
                <div class="mb-3 flex flex-wrap items-center justify-between gap-3 rounded-lg border border-red-100 bg-red-50 px-4 py-3">
                    <label class="flex cursor-pointer items-center gap-2 text-sm font-medium text-red-800">
                        <input type="checkbox" x-model="all" @change="selected = all ? [{{ $questions->pluck('id')->implode(',') }}] : []" class="rounded border-red-300 text-red-600 focus:ring-red-500">
                        Pilih semua di halaman ini
                    </label>
                    <button type="submit" class="btn-danger btn-sm" :disabled="selected.length === 0">
                        <x-icon name="trash" class="h-4 w-4" /> Hapus yang dipilih (<span x-text="selected.length">0</span>)
                    </button>
                </div>
                <div class="card">
                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th class="w-10">Pilih</th>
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
                                    <td>
                                        <input type="checkbox" name="question_ids[]" value="{{ $question->id }}"
                                               x-model.number="selected"
                                               class="rounded border-slate-300 text-red-600 focus:ring-red-500">
                                    </td>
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
            </form>

            <div>{{ $questions->links() }}</div>
        @endif
    </div>
</x-layouts.admin>

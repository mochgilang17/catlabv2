<x-layouts.admin title="Pengaturan" active="settings">
    <div class="mx-auto max-w-4xl" x-data="{ tab: 'Situs' }">
        <x-page-header title="Pengaturan Platform" subtitle="Konfigurasi menyeluruh sistem CATLAB." />

        @if(session('success'))
            <x-alert type="success" dismissible class="mt-6">{{ session('success') }}</x-alert>
        @endif
        @if(session('error'))
            <x-alert type="error" dismissible class="mt-6">{{ session('error') }}</x-alert>
        @endif

        {{-- Tabs --}}
        <div class="mt-6 border-b border-slate-200">
            <div class="flex gap-2">
                @foreach(array_unique(array_column($definitions, 'group')) as $group)
                    <button @click="tab = '{{ $group }}'"
                            :class="tab === '{{ $group }}' ? 'border-brand-600 text-brand-700' : 'border-transparent text-slate-500 hover:text-navy-900'"
                            class="border-b-2 px-4 py-3 text-sm font-semibold transition-colors">
                        {{ $group }}
                    </button>
                @endforeach
            </div>
        </div>

        <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" class="mt-6 card p-6">
            @csrf
            @method('PUT')

            <div class="space-y-6">
                @foreach($definitions as $key => $def)
                    <div x-show="tab === '{{ $def['group'] }}'" class="space-y-4">
                        <label for="{{ $key }}" class="form-label font-medium text-navy-900">{{ $def['label'] }}</label>

                        @if($def['type'] === 'image')
                            @if(!empty($values[$key]))
                                <div class="mb-3 flex items-center gap-4">
                                    <div class="relative inline-block overflow-hidden rounded-lg border border-slate-200 bg-slate-50 p-1">
                                        <img src="{{ asset('storage/' . $values[$key]) }}" alt="{{ $def['label'] }}" class="h-20 w-auto object-cover rounded">
                                    </div>
                                    {{-- Tombol hapus terhubung ke form terpisah di luar (via form="...") --}}
                                    <button type="submit" form="delete-form-{{ $key }}" class="btn-ghost btn-sm text-red-600 hover:bg-red-50">
                                        <x-icon name="trash" class="h-4 w-4" /> Hapus
                                    </button>
                                </div>
                            @endif
                            <input id="{{ $key }}" type="file" name="{{ $key }}" class="form-input text-sm" accept="image/*">
                        @elseif($def['type'] === 'textarea')
                            <textarea id="{{ $key }}" name="{{ $key }}" rows="3" class="form-textarea">{{ old($key, $values[$key]) }}</textarea>
                        @elseif($def['type'] === 'number')
                            <input id="{{ $key }}" type="number" name="{{ $key }}" min="0" value="{{ old($key, $values[$key]) }}" class="form-input">
                        @elseif($def['type'] === 'toggle')
                            <input type="hidden" name="{{ $key }}" value="0">
                            <label class="flex items-center gap-3">
                                <input id="{{ $key }}" type="checkbox" name="{{ $key }}" value="1"
                                       class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500"
                                       @checked((string) old($key, $values[$key]) === '1')>
                                <span class="text-sm text-slate-600">Aktif</span>
                            </label>
                        @else
                            <input id="{{ $key }}" type="text" name="{{ $key }}" value="{{ old($key, $values[$key]) }}" class="form-input">
                        @endif
                        @error($key) <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                @endforeach
            </div>

            <div class="mt-8 flex justify-end border-t border-slate-100 pt-6">
                <button type="submit" class="btn-brand">Simpan Perubahan</button>
            </div>
        </form>

        {{-- Form hapus gambar (di LUAR form utama untuk menghindari nested form) --}}
        @foreach($definitions as $key => $def)
            @if($def['type'] === 'image' && !empty($values[$key]))
                <form id="delete-form-{{ $key }}" method="POST" action="{{ route('admin.settings.remove-image', $key) }}" class="hidden">
                    @csrf
                </form>
            @endif
        @endforeach
    </div>
</x-layouts.admin>

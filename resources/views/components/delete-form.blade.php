@props(['action', 'method' => 'DELETE', 'message' => 'Yakin ingin menghapus data ini?', 'label' => 'Hapus', 'class' => 'btn-ghost btn-sm text-red-600 hover:bg-red-50'])

<form method="POST" action="{{ $action }}" class="inline"
      onsubmit="return confirm('{{ $message }}')"
      x-data="{ submitting: false }" @submit="submitting = true">
    @csrf
    @method($method)
    <button type="submit" class="{{ $class }}" :disabled="submitting">
        {{ $slot->isEmpty() ? $label : $slot }}
    </button>
</form>

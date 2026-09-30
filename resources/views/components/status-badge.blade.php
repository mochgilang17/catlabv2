@props(['status' => 'slate', 'label' => null])

@php
    $map = [
        'pending' => ['badge-amber', 'Pending'],
        'success' => ['badge-green', 'Berhasil'],
        'failed' => ['badge-red', 'Gagal'],
        'expired' => ['badge-slate', 'Expired'],
        'in_progress' => ['badge-brand', 'Berlangsung'],
        'completed' => ['badge-green', 'Selesai'],
        'abandoned' => ['badge-slate', 'Dibatalkan'],
        'active' => ['badge-green', 'Aktif'],
        'inactive' => ['badge-slate', 'Nonaktif'],
    ];
    [$class, $defaultLabel] = $map[$status] ?? ['badge-slate', ucfirst($status)];
@endphp

<span class="{{ $class }}">
    <span class="h-1.5 w-1.5 rounded-full bg-current opacity-70"></span>
    {{ $label ?? $defaultLabel }}
</span>

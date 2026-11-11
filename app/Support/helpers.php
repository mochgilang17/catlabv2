<?php

use App\Models\Setting;
use Illuminate\Support\Facades\Storage;

if (! function_exists('setting')) {
    /**
     * Ambil nilai pengaturan dari DB, fallback ke default config.
     */
    function setting(string $key, mixed $default = null): mixed
    {
        static $cache = [];

        if (array_key_exists($key, $cache)) {
            return $cache[$key] ?? $default;
        }

        try {
            $value = Setting::get($key);
        } catch (\Throwable $e) {
            $value = null;
        }

        $cache[$key] = $value;

        return $value ?? $default;
    }
}

if (! function_exists('rupiah')) {
    /**
     * Format angka menjadi Rupiah.
     */
    function rupiah(float|int|string|null $value): string
    {
        return 'Rp' . number_format((float) $value, 0, ',', '.');
    }
}

if (! function_exists('public_url')) {
    /**
     * URL untuk file di disk 'public'.
     *
     * Jangan pakai asset('storage/...') langsung: bila hosting tidak memakai
     * symlink storage (PUBLIC_DISK_ROOT / PUBLIC_DISK_URL), path itu 404.
     */
    function public_url(?string $path): ?string
    {
        if (blank($path)) {
            return null;
        }

        return Storage::disk('public')->url($path);
    }
}

<?php

use App\Models\Setting;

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

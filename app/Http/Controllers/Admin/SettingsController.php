<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\Storage;

class SettingsController extends Controller
{
    /**
     * Kunci pengaturan yang dapat dikelola (dengan nilai default).
     */
    private function definitions(): array
    {
        return [
            // Identitas Platform
            'site_name' => ['label' => 'Nama Platform', 'default' => config('catlab.name'), 'type' => 'text', 'group' => 'Situs'],
            'site_tagline' => ['label' => 'Tagline', 'default' => config('catlab.tagline'), 'type' => 'text', 'group' => 'Situs'],
            'site_description' => ['label' => 'Deskripsi Singkat', 'default' => config('catlab.description'), 'type' => 'textarea', 'group' => 'Situs'],

            // Tampilan Beranda
            'slider_image_1' => ['label' => 'Slider Hero 1', 'default' => null, 'type' => 'image', 'group' => 'Beranda'],
            'slider_image_2' => ['label' => 'Slider Hero 2', 'default' => null, 'type' => 'image', 'group' => 'Beranda'],
            'slider_image_3' => ['label' => 'Slider Hero 3', 'default' => null, 'type' => 'image', 'group' => 'Beranda'],

            // Profil Para Founder / Owner (3 Orang)
            'founder_1_photo' => ['label' => 'Foto Founder 1', 'default' => null, 'type' => 'image', 'group' => 'Founder'],
            'founder_1_name' => ['label' => 'Nama Founder 1', 'default' => 'Gilang', 'type' => 'text', 'group' => 'Founder'],
            'founder_1_title' => ['label' => 'Jabatan Founder 1', 'default' => 'CEO', 'type' => 'text', 'group' => 'Founder'],
            'founder_1_bio' => ['label' => 'Bio Founder 1', 'default' => '', 'type' => 'textarea', 'group' => 'Founder'],

            'founder_2_photo' => ['label' => 'Foto Founder 2', 'default' => null, 'type' => 'image', 'group' => 'Founder'],
            'founder_2_name' => ['label' => 'Nama Founder 2', 'default' => 'Ahmad', 'type' => 'text', 'group' => 'Founder'],
            'founder_2_title' => ['label' => 'Jabatan Founder 2', 'default' => 'CTO', 'type' => 'text', 'group' => 'Founder'],
            'founder_2_bio' => ['label' => 'Bio Founder 2', 'default' => '', 'type' => 'textarea', 'group' => 'Founder'],

            'founder_3_photo' => ['label' => 'Foto Founder 3', 'default' => null, 'type' => 'image', 'group' => 'Founder'],
            'founder_3_name' => ['label' => 'Nama Founder 3', 'default' => 'Siti', 'type' => 'text', 'group' => 'Founder'],
            'founder_3_title' => ['label' => 'Jabatan Founder 3', 'default' => 'Content Head', 'type' => 'text', 'group' => 'Founder'],
            'founder_3_bio' => ['label' => 'Bio Founder 3', 'default' => '', 'type' => 'textarea', 'group' => 'Founder'],

            // Kontak & Lokasi
            'contact_address' => ['label' => 'Alamat Kantor', 'default' => '', 'type' => 'textarea', 'group' => 'Kontak'],
            'contact_phone' => ['label' => 'WhatsApp', 'default' => '', 'type' => 'text', 'group' => 'Kontak'],
            'contact_email' => ['label' => 'Email Resmi', 'default' => '', 'type' => 'text', 'group' => 'Kontak'],

            // Sosial Media
            'social_instagram' => ['label' => 'Instagram', 'default' => '', 'type' => 'text', 'group' => 'Sosial Media'],
            'social_tiktok' => ['label' => 'TikTok', 'default' => '', 'type' => 'text', 'group' => 'Sosial Media'],
            'social_youtube' => ['label' => 'YouTube', 'default' => '', 'type' => 'text', 'group' => 'Sosial Media'],
            'social_telegram' => ['label' => 'Telegram', 'default' => '', 'type' => 'text', 'group' => 'Sosial Media'],

            // Ujian & Kuota
            'free_quota' => ['label' => 'Tes Gratis (User Baru)', 'default' => '5', 'type' => 'number', 'group' => 'Sistem'],
            'questions_per_test' => ['label' => 'Soal per Sesi', 'default' => '40', 'type' => 'number', 'group' => 'Sistem'],
            'default_duration' => ['label' => 'Durasi (menit)', 'default' => '60', 'type' => 'number', 'group' => 'Sistem'],
            'payment_expiry_minutes' => ['label' => 'Bayar Expired (menit)', 'default' => '1440', 'type' => 'number', 'group' => 'Sistem'],

            // Pembayaran Manual (QRIS statis & transfer bank)
            'manual_transfer_bank_enabled' => ['label' => 'Aktifkan Transfer Bank', 'default' => '1', 'type' => 'toggle', 'group' => 'Pembayaran'],
            'manual_qris_enabled' => ['label' => 'Aktifkan QRIS', 'default' => '1', 'type' => 'toggle', 'group' => 'Pembayaran'],
            'manual_unique_code_enabled' => ['label' => 'Pakai Kode Unik 3 Digit (Transfer)', 'default' => '1', 'type' => 'toggle', 'group' => 'Pembayaran'],
            'dana_number' => ['label' => 'Nomor Rekening / Tujuan Transfer', 'default' => '', 'type' => 'text', 'group' => 'Pembayaran'],
            'dana_holder' => ['label' => 'Nama Pemilik Rekening', 'default' => 'CATLAB', 'type' => 'text', 'group' => 'Pembayaran'],
            'qris_image' => ['label' => 'Gambar QRIS Statis', 'default' => null, 'type' => 'image', 'group' => 'Pembayaran'],
            'qris_holder' => ['label' => 'Nama Merchant QRIS', 'default' => 'CATLAB', 'type' => 'text', 'group' => 'Pembayaran'],
        ];
    }

    public function index(): View
    {
        $values = [];
        foreach ($this->definitions() as $key => $def) {
            $values[$key] = Setting::get($key, $def['default']);
        }

        return view('admin.settings.index', [
            'definitions' => $this->definitions(),
            'values' => $values,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $defs = $this->definitions();
        $rules = [];

        foreach ($defs as $key => $def) {
            if ($def['type'] === 'image') {
                $rules[$key] = ['nullable', 'image', 'max:8192'];
            } elseif ($def['type'] === 'number') {
                $rules[$key] = ['nullable', 'integer', 'min:0'];
            } elseif ($def['type'] === 'toggle') {
                $rules[$key] = ['nullable', 'boolean'];
            } else {
                $rules[$key] = ['nullable', 'string', 'max:1000'];
            }
        }

        $validated = $request->validate($rules);

        foreach ($defs as $key => $def) {
            if ($def['type'] === 'toggle') {
                Setting::set($key, $request->boolean($key) ? '1' : '0');
            } elseif ($def['type'] === 'image' && $request->hasFile($key)) {
                // Hapus file lama jika ada
                $oldPath = Setting::get($key);
                if ($oldPath) {
                    Storage::disk('public')->delete($oldPath);
                }

                // Simpan file baru
                $path = $request->file($key)->store('settings', 'public');
                Setting::set($key, $path);
            } elseif ($def['type'] !== 'image') {
                Setting::set($key, $validated[$key] ?? $def['default']);
            }
        }

        return redirect()->route('admin.settings.index')->with('success', 'Pengaturan berhasil disimpan.');
    }

    public function removeImage(string $key): RedirectResponse
    {
        $defs = $this->definitions();
        if (isset($defs[$key]) && $defs[$key]['type'] === 'image') {
            $oldPath = Setting::get($key);
            if ($oldPath) {
                Storage::disk('public')->delete($oldPath);
            }
            Setting::set($key, null);
            return back()->with('success', "Gambar {$defs[$key]['label']} berhasil dihapus.");
        }
        return back();
    }
}

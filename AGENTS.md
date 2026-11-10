# AGENTS.md — CATLAB v2

Panduan ini ditulis untuk AI agent (dan developer) yang bekerja di repo ini. Baca dulu sebelum mengubah kode.

## 1. Ringkasan Proyek

**CATLAB** adalah platform web latihan & tryout **CAT CPNS** (Computer Assisted Test). Peserta mengerjakan tes pilihan ganda dengan sistem penilaian riil (TWK/TIU/TKP), melihat pembahasan lengkap, dan membeli paket kuota. Admin mengelola bank soal, kategori, paket, user, transaksi, dan hasil tes.

- **Stack:** Laravel 11 (PHP 8.2+), MySQL, Blade + Tailwind CSS + Alpine.js, Vite.
- **Auth:** Laravel Breeze (Blade stack, dikustomisasi — bukan komponen React/Vue).
- **Bahasa UI & komentar:** Bahasa Indonesia. Pertahankan konsistensi ini.
- **Frontend interaktif:** Alpine.js (`x-data`, `x-show`, dsb.) — tidak ada framework SPA.

## 2. Perintah Penting

```bash
# Backend
php artisan migrate --seed        # setup DB + data contoh
php artisan storage:link          # symlink storage untuk upload logo/gambar
php artisan serve                 # jalankan server (http://127.0.0.1:8000)
php artisan serve:public          # server + Cloudflare Tunnel → link publik (untuk testing atasan)

# Frontend (Vite)
npm install
npm run dev                       # dev server dengan HMR
npm run build                     # build produksi ke public/build

# Kualitas kode & test
./vendor/bin/pint                 # formatter (Laravel Pint) — WAJIB sebelum commit
php artisan test                  # jalankan PHPUnit
php artisan test --filter=NamaTest
```

> **Penting:** `public/build` **ikut di-commit** (khusus agar Git Deploy Hostinger langsung punya aset tanpa Node.js). Setelah mengubah CSS/JS, jalankan `npm run build` lalu commit folder `public/build`.

## 3. Akun Default (hasil seeder)

| Role | Email | Password | URL |
|---|---|---|---|
| Admin | `admin@catlab.test` | `password` | `/admin` |
| User | `user@catlab.test` | `password` | `/app/dashboard` |

User baru via `/register` otomatis dapat **5 kuota gratis** (nilai dari `setting('free_quota')`).

## 4. Arsitektur & Struktur Direktori

```
app/
├── Http/
│   ├── Controllers/
│   │   ├── HomeController.php        # Landing page publik
│   │   ├── ProfileController.php     # Profil bawaan Breeze
│   │   ├── Admin/                    # Panel admin (prefix /admin)
│   │   ├── Auth/                     # Breeze auth
│   │   └── User/                     # Area peserta (prefix /app)
│   ├── Middleware/
│   │   ├── EnsureUserIsAdmin.php     # alias: 'admin'
│   │   └── EnsureUserIsActive.php    # alias: 'active'
│   └── Requests/                     # Form Request validasi (per area)
├── Models/                          # Eloquent models (lihat §6)
├── Policies/
│   ├── TestPolicy.php               # user hanya akses tes miliknya
│   └── TransactionPolicy.php
├── Providers/AppServiceProvider.php # kosong (dipakai bila perlu binding)
├── Services/
│   ├── TestService.php              # ⭐ inti mesin tes (buat sesi, jawab, nilai)
│   └── TransactionService.php       # ⭐ inti pembelian paket & kuota
├── Support/helpers.php              # fungsi global `setting()` & `rupiah()`
└── View/Components/                 # AppLayout, GuestLayout

resources/views/
├── components/                      # Blade components (alert, modal, dll.)
│   └── layouts/                     # admin / user / auth / public / base
├── public/                          # home & about (landing page)
├── admin/                           # panel admin (per resource)
└── user/                            # dashboard, tests, packages, transactions, profile

routes/
├── web.php                          # semua rute (public, /app, /admin)
└── auth.php                         # rute Breeze

config/catlab.php                    # konfigurasi domain (kuota, pembayaran, durasi)
database/migrations/                 # skema (lihat §6)
database/seeders/DatabaseSeeder.php  # data contoh lengkap
```

## 5. Rute & Otorisasi

Semua rute ada di `routes/web.php`, dibagi tiga grup:

1. **Publik** — `/`, `/tentang-kami`. Nama: `home`, `about`.
2. **Area User** — prefix `/app`, name prefix `user.`, middleware `['auth', 'active']`.
3. **Area Admin** — prefix `/admin`, name prefix `admin.`, middleware `['auth', 'admin']`.

**Aturan akses (jangan dilanggar):**
- Otentikasi + status aktif via middleware `auth` + `active`. Jika akun dinonaktifkan (`is_active = false`), user di-logout paksa.
- Akses admin via middleware `admin` (`EnsureUserIsAdmin`).
- Otorisasi per-record pakai **Policy** (`authorize('view', $test)`), bukan cek manual. `TestPolicy` memastikan user hanya bisa melihat/mengubah tes miliknya sendiri; admin bisa lihat semua.

**Saat menambah rute baru:** letakkan di grup yang tepat, gunakan name prefix yang konsisten (`user.*` / `admin.*`), dan tambahkan otorisasi yang sesuai.

## 6. Model Domain & Skema

Relasi inti:

```
User ──< Test ──< TestQuestion ──< TestAnswer
 │      │           └── belongsTo Question
 │      └── belongsTo ExamSet (paket soal tetap)
 ├──< Transaction ──> Package
 ├──< UserPackage ──> Package
 └──< (memiliki kuota: free_quota/free_quota_used, paid_quota/paid_quota_used)

Category (parent-child, self-referencing)
 └──< Question ──< QuestionOption
ExamSet ──< ExamSetQuestion ──> Question  (pivot: paket soal tetap)
```

**Model & perannya:**

| Model | Peran | Catatan kunci |
|---|---|---|
| `User` | Akun + kuota | `isAdmin()`, `freeQuotaLeft()`, `paidQuotaLeft()`, `totalQuotaLeft()`. Role: `admin` / `user`. |
| `Category` | Kategori soal (parent-child) | `parent_id` null = kategori utama. `scoring_type`: `correct` / `weighted`. Scope `parents()`, `active()`. |
| `Question` | Soal | `scoring_type`: `correct` (PG, 1 kunci) atau `weighted` (TKP, tiap opsi punya bobot). `isWeighted()`. |
| `QuestionOption` | Opsi A–E | `is_correct` (untuk `correct`), `weight` 1–5 (untuk `weighted`). |
| `ExamSet` | Paket soal tetap | Berisi kumpulan soal terpilih (`questions()` via pivot). `slug` auto-generate. |
| `Package` | Paket jual | `price`, `quota`, `valid_days`, `category_ids` (batasi kategori), `features`. |
| `Transaction` | Transaksi pembelian | Status: `pending`, `success`, `failed`, `expired`. `invoice_number` auto. |
| `UserPackage` | Paket yang dimiliki user | Kuota & masa berlaku per pembelian. |
| `Test` | Sesi tes | Status: `in_progress`, `completed`, `expired`, `abandoned`. Simpan skor total + per-subtes. |
| `TestQuestion` | Soal dalam sesi tes | Menyimpan `order` dan salinan `category_id`. |
| `TestAnswer` | Jawaban user | Menyimpan `selected_label`, `score`, `is_correct`. |
| `Setting` | Key-value settings | Diakses via helper `setting('key', $default)`. |

**Konvensi model:** semua model punya `$fillable`, method `casts()`, dan konstanta `const` untuk status/role (mis. `Test::STATUS_IN_PROGRESS`, `User::ROLE_ADMIN`) — **gunakan konstanta ini, jangan hardcode string**.

## 7. Logika Inti (WAJIB DIPAHAMI)

### 7a. Mesin Tes — `app/Services/TestService.php`

- **`startTest(User, examSetId)`** — Membuat sesi tes baru. Membungkus seluruh operasi dalam `DB::transaction` + `lockForUpdate()` untuk mencegah race condition (double-decrement kuota saat refresh/multi-tab).
  - Jika user punya sesi `in_progress`, **kembalikan sesi itu** (tidak buat baru).
  - Sumber kuota: **gratis dulu**, baru kuota paket berbayar (`resolveQuota()`).
  - Ambil soal dari `ExamSet`, filter hanya soal aktif & kategori aktif, batasi sesuai kategori paket.
- **`saveAnswer(Test, testQuestionId, optionId)`** — Simpan/ubah jawaban. Tidak pernah mengirim kunci jawaban ke frontend. Validasi opsi benar-benar milik soal.
- **`finishTest(Test, auto)`** — Hitung skor. **Idempotent**: aman dipanggil berkali-kali (cek status dulu, hindari double scoring).
  - **PG (`correct`):** benar **+5**, salah **−1**, kosong **0**.
  - **Berbobot (`weighted`/TKP):** skor = nilai `weight` opsi terpilih (1–5). Dianggap "benar" bila `weight > 0`.
  - Skor dipecah per subtes (TWK/TIU/TKP) berdasarkan nama kategori (`categoryGroupCode()` mencari substring "TWK"/"TIU"/"TKP").
  - Status jadi `completed`, atau `expired` bila `auto = true`.

### 7b. Pembelian & Kuota — `app/Services/TransactionService.php`

- **`create(User, Package, paymentMethod)`** — Buat transaksi `pending` dengan `expires_at`.
- **`markAsPaid(Transaction)`** — **Idempotent**: jika sudah `success`, kembalikan apa adanya (cegah kuota dobel). Membuat `UserPackage` baru + increment `paid_quota` user. Menggunakan `lockForUpdate()`.
- **`markAsFailed(Transaction, notes)`** — Tidak boleh menggagalkan transaksi yang sudah `success`.

### 7c. Helper Global — `app/Support/helpers.php`

- `setting($key, $default)` — Ambil nilai dari tabel `settings`, fallback ke default. **Di-cache dalam request** (tapi tidak lintas request).
- `rupiah($value)` — Format "Rp1.000".
- Terdaftar di `composer.json` → `autoload.files`. Jalankan `composer dump-autoload` bila mengubahnya.

## 8. Aturan Integritas Data & Keamanan (JANGAN DILANGGAR)

1. **Anti-cheat:** Kunci jawaban & bobot **tidak boleh** dikirim ke frontend saat tes berlangsung. Hanya kirim setelah tes selesai (halaman hasil).
2. **Idempotensi operasi kuota:** Semua perubahan kuota (mulai tes, pembayaran) **harus** dibungkus `DB::transaction` + `lockForUpdate()`. Ini mencegah eksploitasi double-submit/refresh.
3. **Otorisasi via Policy:** Jangan pernah percaya `id` dari request tanpa authorize. Gunakan `$this->authorize('view', $model)`.
4. **Validasi via Form Request:** Semua input divalidasi di `app/Http/Requests/` (`Admin\`, `User\`, `Auth\`). Jangan validasi inline kecuali kasus khusus (mis. AJAX save answer).
5. **Kuota tidak boleh negatif:** Gunakan helper `freeQuotaLeft()`/`paidQuotaLeft()` yang sudah di-`max(0, ...)`.

## 9. Konvensi Kode

- **Formatter:** Laravel Pint. Jalankan `./vendor/bin/pint` sebelum commit. Gaya: 4 spasi, PSR-12.
- **Controller:** Controller tetap tipis. Logika bisnis kompleks (kuota, scoring, pembayaran) masuk ke `Services/`.
- **Views:** Gunakan Blade components yang ada (`<x-alert>`, `<x-modal>`, `<x-status-badge>`, `<x-stat-card>`, dsb.) alih-alih menulis markup berulang. Layout per area: `<x-layouts.admin>`, `<x-layouts.user>`, `<x-layouts.public>`, `<x-layouts.auth>`.
- **Flash message:** Redirect dengan `->with('success'|'error'|'info', $pesan)`.
- **Penamaan:** Nama fungsi/variabel deskriptif dalam bahasa Inggris; komentar & teks UI dalam bahasa Indonesia.
- **Status/role:** Selalu pakai konstanta model (mis. `Transaction::STATUS_PENDING`).

## 10. Fitur Khusus yang Mudah Salah

- **Import soal CSV (`Admin\QuestionController`):** 2 tahap. Upload → parse → tampilkan preview (disimpan di Cache 15 menit dengan token) → konfirmasi simpan. Format kolom: `question_text, explanation, category, subcategory, scoring_type, option_a..e, correct_answer, weight_a..e`. Kategori baru otomatis dibuat bila belum ada. Gunakan `exportTemplate()` untuk contoh format.
- **Bulk delete soal:** `questions/bulk-destroy` (POST dengan `question_ids[]`).
- **Exam Set:** paket soal tetap (bukan acak). Soal dipilih manual oleh admin + urutan dijaga via `ExamSetQuestion.order`.
- **Timer tes:** server-synced (`Test::remainingSeconds()`). Bila habis saat halaman dibuka, tes auto-submit (`finishTest($test, auto: true)`).
- **Simulasi pembayaran:** tombol "bayar" di sisi user langsung menandai transaksi success (ini platform simulasi, bukan payment gateway riil).

## 11. Catatan Repo

- File legacy (`compile_home.php`, `index.html` root, layout Breeze lama) sudah dihapus. Halaman riil ada di `resources/views`.
- `public/build` ikut Git (aset siap pakai untuk Hostinger tanpa Node.js). Jalankan `npm run build` lalu commit setelah mengubah CSS/JS.
- Template env: `.env.example` (lokal), `.env.production.example` (Hostinger), `.env.tunnel.example` (Cloudflare Tunnel). Panduan deploy ada di `DEPLOY.md` & `DEPLOY-TUNNEL.md`.
- Database default di `.env.example` = `sqlite`, tapi `.env` lokal memakai `mysql` (database `catlab`). Konfirmasi `.env` sebelum migrasi.
- **Tidak ada** `AGENTS.md`/`CLAUDE.md` lain sebelumnya; file ini adalah sumber tunggal panduan agent.

## 12. Checklist Sebelum Menyelesaikan Tugas

- [ ] `./vendor/bin/pint` dijalankan (tidak ada error format).
- [ ] `php artisan test` lulus (atau jelaskan bila ada test yang gagal & mengapa).
- [ ] `npm run build` + commit `public/build` bila mengubah CSS/JS.
- [ ] Rute baru punya middleware & otorisasi yang benar.
- [ ] Operasi kuota/pembayaran tetap idempotent & memakai locking.
- [ ] Kunci jawaban tidak bocor ke frontend saat tes berlangsung.
- [ ] Teks UI & komentar konsisten berbahasa Indonesia.

## 13. Testing Publik Lokal via Cloudflare Tunnel (`serve:public`)

Untuk menampilkan aplikasi lokal ke internet (agar atasan/tester bisa coba tanpa deploy):

```bash
php artisan serve:public
```

Command ini otomatis menjalankan **server Laravel** + **Cloudflare Tunnel** sekaligus dan mencetak URL publik `https://*.trycloudflare.com`.

**Cara kerja:**
- Mendeteksi `cloudflared` di PATH; bila tidak ada, **mengunduh otomatis** ke `tools/cloudflared.exe` (folder `tools/` sudah di-`.gitignore`, jangan di-commit).
- Server berjalan di `APP_URL` default (127.0.0.1:8001). Bila perlu ganti: `--host=... --port=...`.
- Tunnel menghubungkan server lokal ke URL publik acak tiap sesi (URL berubah setiap kali command dijalankan ulang).
- Tekan **Ctrl+C** untuk menghentikan kedua proses.

**Opsi:**
- `--no-serve` — hanya jalankan tunnel (berguna jika `php artisan serve` sudah jalan di terminal lain).
- `--port=8000` — ganti port server.

**Catatan:**
- Tunnel ini pakai **free quick tunnel** (tanpa akun Cloudflare): tidak ada uptime guarantee, subject to ToS. Cukup untuk demo/review, **bukan** untuk produksi.
- URL berakhir `*.trycloudflare.com` dan **berubah setiap kali command dijalankan ulang** — ini batasan Cloudflare, tidak bisa diganti tanpa punya domain sendiri.
- URL butuh ~10 detik setelah command jalan sebelum benar-benar reachable.
- URL terakhir disimpan di `storage/app/public-tunnel-url.txt` (dihapus otomatis saat command berhenti).
- Bila ingin install `cloudflared` permanen ke sistem (tidak perlu unduh per-project): `winget install --id Cloudflare.cloudflared`.

**Bila ingin URL dengan domain sendiri** (mis. `https://demo.domainanda.com`):
1. Beli domain (`.my.id` paling murah ~Rp 20rb/tahun).
2. Daftar Cloudflare (gratis) & pindahkan DNS domain ke Cloudflare.
3. Login `cloudflared tunnel login` → buat named tunnel → arahkan subdomain ke tunnel.
   Dokumentasi resmi: https://developers.cloudflare.com/cloudflare-one/connections/connect-apps

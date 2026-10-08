# Spec: Paket Soal (Exam Set) Gratis & Terkunci

Tanggal: 2026-10-01
Status: Menunggu review

## 1. Latar Belakang & Tujuan

Saat ini di dashboard user, tombol "Mulai Ujian" membuka halaman yang langsung memulai tes. Yang diinginkan:

- Dashboard menampilkan **daftar paket soal 1–10**.
- **Paket soal 1 & 2 = GRATIS** (dapat dikerjakan berkali-kali, memotong kuota gratis).
- **Paket soal 3–10 = TERKUNCI**, terbuka setelah user membeli paket jual (Starter/Pro/Unlimited) yang menghubungkan ke paket soal tersebut.
- **Admin** dapat mengatur dari panel: mana paket soal gratis/berbayar, dan paket jual mana yang membuka paket soal mana.

## 2. Kondisi Saat Ini (hasil eksplorasi kode)

- `ExamSet` = paket soal (kumpulan soal tetap). Saat ini cuma ada 1 ("Paket Soal 1").
- `Package` = paket jual (Starter/Pro/Unlimited) dengan `price`, `quota`, `valid_days`, `category_ids`.
- `UserPackage` = paket yang sudah dibeli user (per transaksi), punya `quota` & `expires_at`.
- `Test` = sesi tes, punya `exam_set_id`. Dibuat oleh `TestService::startTest()`.
- Kuota: `User::free_quota/free_quota_used` dan `paid_quota/paid_quota_used`.
- `TestService::startTest(user, examSetId)`:
  - Cegah tes baru jika masih ada yang `in_progress`.
  - `resolveQuota()`: pakai kuota gratis dulu, lalu kuota paket aktif.
  - Ambil soal dari ExamSet, filter sesuai `category_ids` paket.
- Rute: `GET/POST /app/tes/mulai` (`user.tests.create` / `user.tests.store`).
- Dashboard: `DashboardController::index` → `user.dashboard`.

## 3. Keputusan Desain (dari klarifikasi user)

1. Unlock paket soal 3–10 **lewat Paket jual** (relasi Package ↔ ExamSet).
2. Paket jual **Starter/Pro/Unlimited yang ada diganti** menjadi "pembuka paket soal" (kuota tetap ada sebagai batas jumlah pengerjaan).
3. Seeder membuat **10 ExamSet** (3–10 boleh kosong dulu).
4. **Admin bisa atur** gratis/locked + relasi paket (UI baru di panel admin).
5. Paket gratis 1–2: **berkali-kali**, memotong kuota gratis.

## 4. Perubahan Skema Database

### 4a. Tabel `exam_sets` — tambah kolom
- `is_free` (boolean, default false) — true = gratis untuk semua user.
- `order` sudah ada.

### 4b. Tabel pivot baru `exam_set_package`
Menghubungkan paket jual ↔ paket soal yang dibukanya.
- `package_id` (FK → packages, cascade delete)
- `exam_set_id` (FK → exam_sets, cascade delete)
- unique(package_id, exam_set_id)

Konsekuensi: user yang punya `UserPackage` aktif untuk sebuah `Package` → boleh mengerjakan semua `ExamSet` yang terhubung ke paket itu.

## 5. Logika Akses (inti)

Sebuah `ExamSet` dianggap **bisa diakses** user jika:
- `exam_set.is_free === true`, **ATAU**
- user punya `UserPackage` **aktif** (belum expired, `is_active`) yang `package_id`-nya terhubung ke exam set ini.

Kuota tetap berlaku:
- Exam set gratis → potong **kuota gratis** (free).
- Exam set berbayar → potong **kuota berbayar** (paid) dari UserPackage terkait.
- Jika user tidak punya kuota yang sesuai → tampilkan ajakan beli / info kuota habis.

## 6. Perubahan Kode

### Backend
1. **Migrasi**: `add_is_free_to_exam_sets`, `create_exam_set_package_table`.
2. **Model `ExamSet`**: cast `is_free`; relasi `packages()` (belongsToMany); scope `free()`; helper `isAccessibleBy(User)`.
3. **Model `Package`**: relasi `examSets()` (belongsToMany).
4. **Model `User`**: helper `accessibleExamSets()` — daftar exam set yang bisa diakses user.
5. **`TestService::startTest`**: validasi tambahan — tolak jika exam set tidak bisa diakses user (bukan gratis & tidak punya paket). Pertahankan idempotensi kuota.
6. **`DashboardController::index`**: kirim daftar exam set + status akses (locked/unlocked) ke view.
7. **Controller/Route baru** (opsional): halaman "Pilih Paket Soal" `GET /app/paket-soal` yang menampilkan grid 1–10; tombol dashboard mengarah ke sini.

### Admin
8. **`Admin\ExamSetController`**: form tambah/edit dapat toggle `is_free` + pilih paket jual yang membukanya (multi-select).
9. **`Admin\PackageController`**: form tambah/edit dapat pilih paket soal yang dibuka (multi-select). (Dua arah relasi — pilih salah satu UI utama, lainnya opsional.)
10. **`ExamSetRequest` / `PackageRequest`**: validasi `is_free`, `exam_set_ids[]`/`package_ids[]`.

### Frontend (Blade)
11. **`user/dashboard.blade.php`**: tombol "Mulai Ujian" → arahkan ke daftar paket soal.
12. **View baru `user/tests/packages.blade.php`** (atau route `user.paket-soal`): grid kartu 1–10, menunjukkan:
    - Gratis → badge "GRATIS" + tombol "Mulai".
    - Terkunci → ikon gembok + tombol "Buka dengan Paket" → arah ke `user.packages.index`.
    - Terbuka (via paket) → tombol "Mulai".
13. **Seeder**: buat 10 ExamSet (1–2 `is_free=true`; 3–10 `is_free=false`), relasi contoh ke paket.

## 7. Yang TIDAK Diubah
- Mesin penilaian (`finishTest`) — tidak disentuh.
- Alur transaksi/pembayaran — tetap.
- Struktur tabel lain — hanya tambah kolom & tabel pivot.

## 8. Verifikasi
- `php artisan migrate` + `db:seed` jalan tanpa error.
- Dashboard user menampilkan 10 paket soal: 1–2 terbuka, 3–10 terkunci.
- Klik paket gratis → tes mulai, kuota gratis berkurang 1.
- Tanpa paket berbayar → paket 3–10 tetap terkunci.
- Setelah "beli" paket yang membuka 3–5 (simulasi) → 3–5 terbuka.
- Admin bisa set `is_free` & relasi paket→paket soal.
- Pint + `npm run build` + render HTTP 200.

## 9. Keputusan Final (hasil klarifikasi)

1. **Halaman daftar paket soal**: **halaman baru** di `/app/paket-soal`. Tombol "Mulai Ujian" di dashboard mengarah ke sana.
2. **Paket jual**:
   - **Gratis**: paket soal 1 & 2 (`is_free = true`).
   - **Starter**: membuka paket soal **3–10**.
   - **Pro & Unlimited**: juga membuka **3–10** (sama seperti Starter untuk sekarang). Pembedanya nanti berupa **fitur tambahan** (mis. video pembahasan, dll) — belum diimplementasikan di iterasi ini, hanya disiapkan relasinya.
3. **Urutan pengerjaan**: **bebas** — user boleh pilih paket soal mana saja selama terbuka (tidak wajib berurutan).

### Catatan implementasi atas keputusan ini
- Relasi `Package ↔ ExamSet` sudah fleksibel: Starter/Pro/Unlimited semuanya dihubungkan ke ExamSet 3–10 pada seeder.
- Fitur tambahan Pro/Unlimited (video pembahasan dsb) **di luar scope** iterasi ini. Hanya pastikan skema (relasi & `features` yang sudah ada di Package) tidak menghalangi penambahan nanti.

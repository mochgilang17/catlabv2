<img width="2000" height="2000" alt="Desain tanpa judul (2)" src="https://github.com/user-attachments/assets/29519e3c-5d9b-46d8-a89a-235a6e5b9f19" />
# CATLAB — Platform Latihan & Tryout CAT CPNS

Platform latihan dan simulasi ujian Computer Assisted Test (CAT) CPNS berbasis web modern, minimalis, dan profesional dengan sistem penilaian riil (TWK, TIU, TKP), manajemen kuota, dan pembahasan lengkap.

---

## Akun Bawaan (Default Login)

Hasil seeder otomatis menyediakan 2 akun:

| Role | Email | Password | Akses URL |
|---|---|---|---|
| **Administrator** | `admin@catlab.test` | `password` | `/admin` |
| **User (Peserta)** | `user@catlab.test` | `password` | `/app/dashboard` |

> User baru yang melakukan registrasi mandiri via `/register` otomatis mendapatkan **5x kesempatan tes gratis**.

---

## Fitur Utama

### 1. Area Publik & Landing Page
* Hero section dengan kustomisasi via admin (Background, Foto Headline, Gambar Mockup).
* Logo platform dinamis (bisa upload logo kustom via admin).
* Showcase fitur utama CAT CPNS.
* Daftar kategori soal (TWK, TIU, TKP) beserta subkategorinya.
* Pilihan paket tryout.
* Autentikasi: Login, Register, Lupa Password.

### 2. Area User (`/app`)
* **Dashboard:**
  * Informasi sisa kuota (gratis & berbayar).
  * Status paket aktif & masa berlaku.
  * Ringkasan nilai tes terakhir per subtes (TWK, TIU, TKP).
  * Nilai tertinggi yang pernah diraih.
  * Riwayat 5 tes terakhir.
  * Tombol cepat "Mulai Tes" atau "Beli Paket" jika kuota habis.
* **Mulai Tes:**
  * Validasi sisa kuota di backend.
  * Pemilihan kategori soal fleksibel (semua kategori atau spesifik).
  * Slider penentuan jumlah soal (5 - 110 soal).
  * Sesi tes in-progress dijaga agar refresh tidak menghanguskan kuota berulang.
* **Pengerjaan Tes (CAT Engine):**
  * Tampilan pengerjaan steril (kunci jawaban & bobot tidak dikirim ke frontend).
  * Timer hitung mundur server-synced dengan auto-submit saat waktu habis.
  * Navigasi nomor soal interaktif (indikator: sudah dijawab, sedang dibuka, belum dijawab).
  * Simpan jawaban real-time via AJAX tanpa reload halaman.
  * Tombol Sebelumnya, Berikutnya, Hapus Jawaban, dan Selesaikan Tes.
  * Modal konfirmasi sebelum submit dengan rekap jumlah soal yang belum diisi.
* **Hasil Tes & Pembahasan:**
  * Skor total + skor terpisah: **TWK**, **TIU**, dan **TKP**.
  * Statistik akurasi (jumlah benar, salah, tidak dijawab).
  * Catatan durasi pengerjaan riil.
  * Daftar seluruh soal lengkap dengan:
    * Jawaban yang dipilih user.
    * Kunci jawaban benar.
    * Bobot nilai (khusus soal TKP skala 1-5).
    * Pembahasan/penjelasan mendalam tiap soal.
* **Riwayat Tes:** Arsip seluruh tes yang pernah dikerjakan + paginasi + link detail.
* **Beli Paket & Transaksi:**
  * Katalog paket tryout aktif.
  * Checkout dengan pilihan metode pembayaran (Transfer Bank, QRIS, E-Wallet, Virtual Account).
  * Halaman invoice transaksi.
  * Simulasi pembayaran instan (kuota otomatis bertambah ke akun saat status berubah menjadi Berhasil).
  * Opsi pembatalan transaksi pending.
* **Profil:** Ubah data diri (nama, email, WhatsApp) dan ganti password.

### 3. Area Admin (`/admin`)
* **Dashboard Statistik:**
  * Total user & user aktif.
  * Total bank soal & total paket.
  * Total tes yang telah diselesaikan.
  * Total transaksi berhasil & total pendapatan (Rp).
  * Grafik tren pengerjaan tes 7 hari terakhir.
  * Daftar tes & transaksi terbaru.
* **Manajemen Soal (Bank Soal):**
  * Tambah, edit, hapus, dan filter soal berdasarkan kategori & status.
  * Dukungan 2 skema penilaian:
    1. **Pilihan Ganda Biasa (TWK/TIU):** 1 kunci jawaban benar (5 poin).
    2. **Berbobot (TKP):** setiap opsi A-E memiliki nilai bobot mandiri (1-5).
  * Form pembuatan opsi interaktif (tambah/hapus opsi, penentuan kunci/bobot, preview label A-E).
  * Input pembahasan soal.
* **Manajemen Kategori:**
  * Struktur parent-child dinamis (kategori utama & subkategori).
  * Admin bebas menambah kategori baru tanpa hardcode (contoh: TWK -> Nasionalisme, Integritas; TIU -> Verbal, Figural; TKP -> Pelayanan Publik).
  * Toggle aktif/nonaktif kategori.
* **Manajemen Paket:**
  * CRUD paket: nama, harga, jumlah kuota tes, masa berlaku (hari), batasan kategori yang boleh diakses.
  * Toggle aktif/nonaktif paket.
* **Manajemen User:**
  * Daftar seluruh pengguna terdaftar.
  * Detail akun user: riwayat tes, riwayat pembelian paket, sisa kuota.
  * Tambah kuota berbayar secara manual.
  * Blokir / nonaktifkan akun user.
* **Manajemen Transaksi:**
  * Daftar transaksi seluruh user dengan filter status (`pending`, `success`, `failed`, `expired`).
  * Konfirmasi pembayaran manual (otomatis menambah kuota ke user terkait).
  * Pembatalan / tandai transaksi gagal.
* **Hasil Tes:** Pemantauan seluruh tryout yang dikerjakan peserta beserta lembar jawabannya.
* **Pengaturan Platform:**
  * Upload Logo kustom.
  * Upload Background Hero Landing Page.
  * Upload Foto Headline Hero.
  * Upload Gambar Mockup/Screenshot Simulasi Tes.
  * Ubah nama platform, tagline, deskripsi, kuota gratis awal, default durasi tes, dan durasi kedaluwarsa pembayaran.

---

## Teknologi yang Digunakan

* **Backend:** Laravel 11 (PHP 8.2+)
* **Database:** MySQL 5.7+
* **Frontend:** Blade Templating + Tailwind CSS + Alpine.js
* **Build Tool:** Vite
* **Auth:** Laravel Breeze (Blade stack, customized)

---

## Panduan Menjalankan Proyek

### 1. Prasyarat
* PHP >= 8.2
* Composer
* MySQL Server (misal via Laragon/XAMPP)
* Node.js & NPM

### 2. Instalasi & Setup Database
1. Pastikan file `.env` sudah sesuai (DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD).
2. Jalankan migrasi dan seeder:
   ```bash
   php artisan migrate --seed
   ```
3. Hubungkan penyimpanan berkas publik:
   ```bash
   php artisan storage:link
   ```
4. Build aset CSS/JS:
   ```bash
   npm run build
   ```

### 3. Menjalankan Server
```bash
php artisan serve
```
Akses di browser melalui: `http://localhost:8000` atau `http://127.0.0.1:8000`.

---

## Aturan Keamanan & Integritas Data

1. **Anti-Cheat Soal:** Kunci jawaban dan bobot nilai di-filter di level backend saat sesi tes berlangsung, sehingga pengguna tidak dapat mengintip jawaban via Inspect Element / Network Tab.
2. **Idempotent Test Creation:** Database transaction dengan `lockForUpdate` mencegah eksploitasi pengurangan kuota ganda akibat multi-tab / double submit / refresh halaman.
3. **Role Authorization:** Akses panel `/admin` diamankan middleware `admin` dan kebijakan otorisasi `TestPolicy` memastikan user tidak dapat melihat atau mengubah hasil ujian pengguna lain.



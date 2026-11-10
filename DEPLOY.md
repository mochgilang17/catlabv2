# DEPLOY.md — Panduan Deploy CATLAB ke Hostinger (Shared Hosting)

Panduan ini untuk **Hostinger Shared / Web Hosting** dengan fitur **Git Deploy** di hPanel.
Setelah setup selesai, update ke depan cukup: **push ke GitHub → klik Deploy di hPanel**. Tidak ada upload manual.

> Repo ini sudah disiapkan untuk skenario ini:
> - `.htaccess` di root → mengarahkan semua request ke folder `public/` dan menutup akses file sensitif.
> - `public/index.php` → deteksi otomatis (aman di lokal & di Hostinger).
> - `.env.production.example` → template konfigurasi produksi.
> - `public/build` → aset CSS/JS sudah dibuild dan **ikut Git**, jadi server tidak perlu Node.js.

---

## Daftar Isi
1. [Persiapan](#1-persiapan)
2. [Set Versi PHP ke 8.2+](#2-set-versi-php-ke-82)
3. [Buat Database MySQL](#3-buat-database-mysql)
4. [Setup Git Deploy](#4-setup-git-deploy)
5. [Buat File .env](#5-buat-file-env)
6. [Install Composer & Jalankan Artisan](#6-install-composer--jalankan-artisan)
7. [Storage Link & Build Aset](#7-storage-link--build-aset)
8. [Verifikasi](#8-verifikasi)
9. [Alur Update Selanjutnya](#9-alur-update-selanjutnya)
10. [Troubleshooting](#10-troubleshooting)
11. [Share Lokal ke Publik (Opsional — untuk Demo Atasan)](#11-share-lokal-ke-publik-opsional--untuk-demo-atasan)

---

## 1. Persiapan

Yang kamu butuhkan:
- Akun Hostinger aktif + akses ke **hPanel** (`hpanel.hostinger.com`).
- Kode sudah ada di **GitHub** (repo privat pun boleh).
- Akses **SSH** ke Hostinger (untuk menjalankan Composer & Artisan).

### Cek apakah SSH tersedia
Hostinger shared hosting menyediakan SSH, tapi harus diaktifkan dulu:
1. hPanel → **Advanced** → **SSH Access**.
2. Aktifkan SSH, catat **host**, **port**, **username**.
3. Test dari terminal komputermu:
   ```bash
   ssh u123456789@domainmu.com -p 65002
   ```
   (username & port sesuai yang tertera di hPanel — bukan contoh ini.)

> **Kalau SSH tidak tersedia / tidak mau ribet:** tetap bisa, tapi `composer install` dan `php artisan` harus dijalankan via **Terminal hPanel** (biasanya ada di hPanel → Advanced → Terminal) atau lewat Cron Job sekali pakai. SSH lebih mudah — usahakan aktifkan.

### Repo sudah siap di GitHub?
```bash
git remote -v                 # pastikan sudah ada origin
git push origin main          # pastikan kode terbaru sudah di-push
```

---

## 2. Set Versi PHP ke 8.2+

Laravel 11 butuh PHP **8.2+**.

1. hPanel → **Advanced** → **PHP Configuration**.
2. Pilih versi **PHP 8.2** atau **8.3**.
3. Pastikan ekstensi ini ceklis/aktif (biasanya default aktif):
   - `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `json`, `mbstring`,
     `openssl`, `pcre`, `pdo_mysql`, `tokenizer`, `xml`, `zip`.
4. Simpan.

> **Opsional (disarankan) untuk produksi:** di PHP Configuration, aktifkan **OPcache** agar lebih cepat.

---

## 3. Buat Database MySQL

1. hPanel → **Databases** → **MySQL Databases**.
2. Buat database baru, contoh nama: `catlab`. Hostinger akan memberi prefix, misal `u123456_catlab`.
3. Buat user database + password yang kuat. Catat:
   - **DB Name**: `u123456_catlab`
   - **DB User**: `u123456_catlab`
   - **DB Password**: (password yang kamu buat)
   - **Host**: `localhost`

Data ini dipakai di langkah 5.

---

## 4. Setup Git Deploy

1. hPanel → **Advanced** → **GIT** (atau **Git Deploy**).
2. Klik **Create new repository** / **Add repository**.
3. Isi:
   - **Repository**: URL repo GitHub-mu (mis. `https://github.com/username/catlabv2.git`).
   - **Branch**: `main`.
   - **Install path / Deploy to**: **`public_html`** (kosongkan subfolder, deploy ke root public_html).
     - ⚠️ Jika `public_html` sudah ada isi, hapus dulu file default Hostinger (`default.php`, `index.html`, dsb.) via File Manager agar tidak menimpa/bercampur.
   - **Private repo?** Masukkan Personal Access Token GitHub atau kunci deploy (SSH) sesuai instruksi hPanel.
4. Simpan → Klik **Deploy**.
5. Cek via File Manager: file repo (app/, config/, public/, .htaccess, dll.) sekarang ada di `public_html`.

> Deploy pertama ini menarik kode, tapi **belum** menjalankan Composer. Itu langkah 6.

---

## 5. Buat File .env

`.env` **tidak** ikut Git (memang sengaja — berisi rahasia). Buat manual sekali di server.

### Via SSH
```bash
ssh u123456789@domainmu.com -p 65002
cd ~/public_html
cp .env.production.example .env
nano .env          # edit dengan editor nano, atau gunakan File Manager hPanel
```

### Via File Manager hPanel
1. hPanel → **Files** → **File Manager** → masuk `public_html`.
2. Copy `.env.production.example` → rename jadi `.env`.
3. Klik kanan `.env` → **Edit** → isi nilai-nilai bertanda `<< ISI >>`:
   - `APP_URL=https://domainmu.com`
   - `DB_DATABASE=u123456_catlab`
   - `DB_USERNAME=u123456_catlab`
   - `DB_PASSWORD=passworddatabase`
   - `MAIL_USERNAME` + `MAIL_PASSWORD` (lihat peringatan di bawah)

> ⚠️ **WAJIB dibaca:** aplikasi ini mewajibkan verifikasi email
> (`EMAIL_VERIFICATION_ENABLED=true`). Kalau `MAIL_MAILER` masih `log` atau
> kredensial SMTP kosong, user baru **tidak akan pernah** menerima tautan
> verifikasi dan **tidak bisa masuk** ke `/app`.
>
> Pilihan:
> - **Disarankan:** isi SMTP Gmail (`MAIL_HOST=smtp.gmail.com`, `MAIL_PORT=587`,
>   `MAIL_ENCRYPTION=tls`, `MAIL_USERNAME` = alamat Gmail, `MAIL_PASSWORD` =
>   App Password 16 karakter dari https://myaccount.google.com/apppasswords).
> - **Sementara:** set `EMAIL_VERIFICATION_ENABLED=false` agar user langsung aktif,
>   lalu ubah ke `true` setelah SMTP siap.
>
> Setelah mengisi, tes pengiriman dari server:
> ```bash
> php scripts/test-mail.php alamat-tujuan@gmail.com
> ```

### Generate APP_KEY
Jalankan di SSH:
```bash
cd ~/public_html
php artisan key:generate
```
> `APP_KEY` **wajib** ada sebelum aplikasi bisa jalan. Kalau tanpa SSH, buat key via Terminal hPanel dengan perintah yang sama.

---

## 6. Install Composer & Jalankan Artisan

Masih di SSH, di dalam `public_html`:

```bash
cd ~/public_html

# 1) Install dependensi tanpa paket dev (lebih ringan & aman untuk produksi)
composer install --no-dev --optimize-autoloader

# 2) Migrasi database + isi data awal (admin & user contoh)
php artisan migrate --force

# 3) (Opsional) isi data contoh bila belum ada
php artisan db:seed --force
```

**Kalau `composer` tidak ada di PATH**, cari versinya:
```bash
ls ~/../usr/bin/composer* 2>/dev/null
# atau
php -r "copy('https://getcomposer.org/installer','composer-setup.php');"
php composer-setup.php --install-dir=~/bin --filename=composer
```

> **Catatan composer install di Hostinger kadang terputus** karena limit memory. Bila gagal:
> ```bash
> COMPOSER_MEMORY_LIMIT=-1 composer install --no-dev --optimize-autoloader
> ```

> **Kalau paket Hostinger-mu tidak punya SSH/Terminal:**
> 1. Di lokal jalankan `composer install --no-dev --optimize-autoloader`, lalu zip folder `vendor/` dan upload ke `public_html/vendor/` lewat File Manager.
> 2. Import database lewat **phpMyAdmin** (hPanel → Databases → phpMyAdmin): buat database, lalu import file `.sql` hasil `php artisan migrate --seed` dari lokal.
> 3. Untuk `public/storage`, upload isi `storage/app/public/` ke folder `public/storage/` (atau minta support mengaktifkan `storage:link`).
> 4. Setelah semua siap, buka domainnya — aplikasi langsung jalan tanpa perlu perintah artisan.

---

## 7. Storage Link & Build Aset

### Storage symlink (WAJIB — untuk upload logo/gambar)
```bash
cd ~/public_html
php artisan storage:link
```
Ini membuat `public/storage` → `storage/app/public`.

> **Kalau `storage:link` gagal** (beberapa shared hosting memblokir symlink), buat symlink manual:
> ```bash
> ln -s ~/public_html/storage/app/public ~/public_html/public/storage
> ```
> Bila masih gagal juga, hubungi support Hostinger untuk mengaktifkan fungsi symlink.

### Build aset frontend (CSS/JS)
Repo **sudah menyertakan** `public/build` dan ikut Git, jadi di server **tidak perlu Node.js**.

Kalau nanti kamu mengubah CSS/JS, build ulang **di lokal** lalu commit:
```bash
npm ci && npm run build
git add public/build
git commit -m "build: perbarui aset"
git push origin main
```
Setelah itu klik **Deploy** di hPanel.
> Jangan lupa commit `public/build` — kalau tidak, tampilan di server akan polos (tanpa CSS).

### Optimasi cache (jalankan setelah semua beres)
```bash
cd ~/public_html
php artisan config:cache
php artisan route:cache
php artisan view:cache
```
> Setiap kali kamu mengubah `.env`, jalankan `php artisan config:clear` lalu `config:cache` lagi.

---

## 8. Verifikasi

Buka `https://domainmu.com` dan cek berurutan:

| # | Cek | Hasil yang benar |
|---|---|---|
| 1 | Halaman landing | Hero, kategori TWK/TIU/TKP, paket muncul |
| 2 | `/login` → login admin (`admin@catlab.test` / `password`) | Masuk ke `/admin` |
| 3 | Login user (`user@catlab.test` / `password`) | Masuk ke `/app/dashboard` |
| 4 | Admin → Pengaturan → upload logo/gambar | Gambar tersimpan & tampil (bukti `storage:link` jalan) |
| 5 | Admin → Bank Soal → Import CSV | Baris terbaca (bukti DB & cache jalan) |
| 6 | User → Mulai Tes → kerjakan 1 tes → Selesai | Hasil & pembahasan muncul (bukti mesin tes jalan) |
| 7 | Cek HTTPS | Tidak ada peringatan "not secure" |

> ⚠️ **Ganti password default** `admin@catlab.test` & `user@catlab.test` setelah login, atau hapus user contoh di produksi (`php artisan db:seed` tidak perlu dijalankan ulang bila sudah ada data asli).

---

## 9. Alur Update Selanjutnya

Setelah setup awal beres, update jadi mudah:

1. **Di komputermu:**
   ```bash
   # ...ubah kode...
   git add . && git commit -m "update fitur X"
   git push origin main
   ```

2. **Di hPanel:** Advanced → GIT → klik **Deploy** (branch `main`).
   - (Beberapa paket Hostinger mendukung **auto-deploy** via webhook — aktifkan bila ada.)

3. **Setelah deploy, di SSH:**
   ```bash
   cd ~/public_html
   php artisan migrate --force        # hanya jika ada migrasi baru
   php artisan config:cache && php artisan route:cache && php artisan view:cache
   ```
   - Kalau ada perubahan **CSS/JS** → `npm ci && npm run build`, commit `public/build`, lalu push & Deploy.
   - Kalau ada perubahan **composer.json** → `composer install --no-dev --optimize-autoloader`.

> Tips: simpan langkah-langkah SSH ini sebagai 1 skrip `deploy.sh` di server agar tinggal `bash deploy.sh`.

---

## 11. Share Lokal ke Publik (Opsional — untuk Demo Atasan)

Saat development, kalau perlu menunjukkan aplikasi lokal ke atasan/tester tanpa deploy, gunakan command khusus yang sudah ada di repo:

```bash
# Di komputer lokal (Windows)
php artisan serve:public
```

Perintah ini akan:
1. Menjalankan server Laravel di `http://127.0.0.1:8001`.
2. Membuka **Cloudflare Tunnel** dan mencetak URL publik, contoh:
   ```
   URL PUBLIK: https://abcdef123.trycloudflare.com
   ```
3. URL tersebut bisa langsung dibagikan untuk testing.

**Deteksi otomatis cloudflared:**
- Jika `cloudflared` sudah ada di PATH, langsung dipakai.
- Jika belum ada, command akan **mengunduh otomatis** ke `tools/cloudflared.exe` (folder `tools/` di-`.gitignore`).
- Bila ingin install permanen via winget: `winget install --id Cloudflare.cloudflared`.

**Catatan:**
- Quick tunnel ini gratis tanpa akun Cloudflare, tapi URL-nya selalu berakhir `*.trycloudflare.com` dan **berubah setiap kali command dijalankan** — batasan Cloudflare, tidak bisa diganti tanpa domain sendiri.
- URL terakhir disimpan di `storage/app/public-tunnel-url.txt` untuk memudahkan copy-paste.
- Tekan **Ctrl+C** untuk menghentikan server dan tunnel bersamaan.

**Bila ingin URL dengan domain sendiri** (mis. `https://demo.domainanda.com`):
1. Beli domain & daftarkan DNS-nya ke Cloudflare (gratis).
2. Login `cloudflared tunnel login` dan buat named tunnel.
3. Hubungi saya untuk menambahkan opsi `--domain` di command `serve:public`.

---

## 10. Troubleshooting

| Gejala | Kemungkinan Penyebab | Solusi |
|---|---|---|
| **403 Forbidden** di root | `.htaccess` root tidak ikut ter-deploy | Pastikan `.htaccess` ada di `public_html` (bukan hanya di `public/`) |
| **500 Internal Server Error** | `APP_KEY` kosong atau `.env` salah | `php artisan key:generate`; cek `DB_*` di `.env` |
| Halaman putih / error 500 tanpa detail | `APP_DEBUG=false` menyembunyikan error | Sementara set `APP_DEBUG=true`, lihat error, lalu kembalikan ke `false` |
| **"Class not found"** | `vendor/` tidak ter-install | Jalankan `composer install --no-dev --optimize-autoloader` |
| Aset CSS/JS tidak muncul (halaman polos) | `public/build` tidak ikut ter-deploy | Pastikan `public/build` ter-commit, build ulang di lokal, lalu Deploy |
| User baru tidak bisa masuk / tidak dapat email | SMTP belum diisi padahal verifikasi email wajib | Isi `MAIL_*` Gmail App Password, atau set `EMAIL_VERIFICATION_ENABLED=false` sementara |
| Gambar upload tidak tampil | symlink storage belum dibuat | `php artisan storage:link` atau buat symlink manual (langkah 7) |
| **404 di semua halaman selain home** | mod_rewrite / `.htaccess` tidak aktif | Pastikan `.htaccess` ada; hubungi support bila mod_rewrite mati |
| Perubahan `.env` tidak berefek | config ter-cache | `php artisan config:clear && php artisan config:cache` |
| Deploy gagal "permission denied" | Install path salah | Pastikan deploy path = `public_html` |
| Composer kehabisan memory | Limit memory shared hosting | `COMPOSER_MEMORY_LIMIT=-1 composer install ...` |

---

## Ringkasan Perintah Cepat (copy-paste setelah deploy)

```bash
cd ~/public_html
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan storage:link
php artisan config:cache && php artisan route:cache && php artisan view:cache
# bila ada perubahan aset:
# npm ci && npm run build
```

> **Struktur di Hostinger (akhir):**
> ```
> public_html/
> ├── .env                  ← dibuat manual (TIDAK dari Git)
> ├── .htaccess             ← dari repo (root, rewrite ke public/)
> ├── app/ config/ routes/ database/ storage/ vendor/ ...
> └── public/               ← document root sebenarnya
>     ├── index.php         ← front controller (path-adaptive)
>     ├── .htaccess
>     ├── build/            ← hasil npm run build (IKUT Git)
>     └── storage/          ← symlink ke ../storage/app/public
> ```

## Login Google & Gambar Soal (rilis 2026-11-10)

Setelah `git pull`:

```bash
composer install --no-dev --optimize-autoloader   # laravel/socialite baru
php artisan migrate --force                        # google_id + image_path
php artisan storage:link                           # gambar soal ada di storage/app/public
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

Isi di `.env`:

```dotenv
# SMTP Hostinger (wajib bila EMAIL_VERIFICATION_ENABLED=true)
MAIL_HOST=smtp.hostinger.com
MAIL_PORT=465
MAIL_ENCRYPTION=ssl
MAIL_USERNAME=info@domainmu.com
MAIL_PASSWORD=password-email-hostinger
MAIL_FROM_ADDRESS=info@domainmu.com

# Google OAuth (Google Cloud Console → APIs & Services → Credentials)
GOOGLE_CLIENT_ID=xxx.apps.googleusercontent.com
GOOGLE_CLIENT_SECRET=xxx
GOOGLE_REDIRECT_URI="${APP_URL}/auth/google/callback"
```

Di Google Cloud Console, tambahkan **Authorized redirect URI**: `https://domainmu.com/auth/google/callback`
(plus `http://localhost:8000/auth/google/callback` untuk uji lokal).

Gambar soal & opsi jawaban: unggah dari admin **Bank Soal → Tambah Soal / Edit** (JPG/PNG/WEBP, maks 5 MB).
File tersimpan di `storage/app/public/questions/` dan tampil di halaman tes, hasil, serta detail hasil admin.

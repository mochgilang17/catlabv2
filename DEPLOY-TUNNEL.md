# DEPLOY-TUNNEL.md — Hosting CATLAB dengan Cloudflare Tunnel (PC ini jadi server)

> **STATUS SETUP SAAT INI (sudah dilakukan otomatis):**
> - Domain: `catlab.com`  •  Hostname aplikasi: `catlab.catlab.com`
> - Tunnel: `catlab`  •  ID: `07400581-23d2-442c-95b2-8aa281959ded`
> - Credentials: `C:\Users\Gilang\.cloudflared\07400581-...-8aa281959ded.json`
> - Config: `C:\Users\Gilang\.cloudflared\config.yml` (service → `http://127.0.0.1:8000`)
> - DNS: `CNAME catlab.catlab.com → <id>.cfargotunnel.com` (sudah ada, proxied)
> - `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://catlab.catlab.com`,
>   `SESSION_SECURE_COOKIE=true` (backup lokal lama di `.env.local.backup`)
> - `bootstrap/app.php`: `trustProxies('*')` aktif
>
> **YANG MASIH PERLU DILAKUKAN MANUAL:** zona `catlab.com` berstatus **pending**.
> Ganti nameserver di registrar domain menjadi:
> `arnold.ns.cloudflare.com` dan `sandy.ns.cloudflare.com`
> (nameserver lama: `elmo` / `marjory` — berasal dari pendaftaran zona Cloudflare lain).
> Setelah NS propagasi & zona jadi **active**, `https://catlab.catlab.com` langsung hidup.

Panduan ini **berbeda** dari `DEPLOY.md` (yang untuk Hostinger). Di sini aplikasi tetap
berjalan di **PC/Laragon kamu**, lalu Cloudflare Tunnel yang "menjembatani" ke internet.

```
Pengunjung  ---HTTPS--->  Cloudflare Edge  ---tunnel terenkripsi--->  cloudflared (PC)
                                                                          |
                                                                   127.0.0.1:8000 (Laravel)
```

**Kelebihan:** gratis, tanpa IP publik, tanpa buka port router, HTTPS otomatis, tahan DDoS dasar.
**Kekurangan:** web hanya online selama PC menyala & tunnel jalan. Cocok untuk demo, internal,
atau produksi kecil — bukan untuk trafik besar (bergantung koneksi rumah/kantor).

---

## Daftar Isi
1. [Prasyarat](#1-prasyarat)
2. [Install cloudflared](#2-install-cloudflared)
3. [Login & buat tunnel](#3-login--buat-tunnel)
4. [Arahkan domain ke tunnel](#4-arahkan-domain-ke-tunnel)
5. [Siapkan aplikasi Laravel](#5-siapkan-aplikasi-laravel)
6. [Jalankan](#6-jalankan)
7. [Jalankan otomatis saat Windows menyala (opsional)](#7-jalankan-otomatis-saat-windows-menyala-opsional)
8. [Troubleshooting](#8-troubleshooting)

---

## 1. Prasyarat
- Domain yang **nameserver-nya sudah di Cloudflare** (paket Free cukup).
  Belum? Tambahkan domain di dashboard Cloudflare lalu ganti NS di registrar.
- PHP 8.2 + Composer di PATH (sudah ada via Laragon).
- Aset Vite sudah di-build: `npm run build` (folder `public/build` harus ada).

## 2. Install cloudflared
Pilih salah satu:
```powershell
winget install --id Cloudflare.cloudflared
```
Atau unduh `cloudflared-windows-amd64.exe` dari
https://github.com/cloudflare/cloudflared/releases, rename jadi `cloudflared.exe`,
taruh di `C:\Program Files (x86)\cloudflared\` lalu tambahkan folder itu ke PATH.

Verifikasi: `cloudflared --version`

## 3. Login & buat tunnel
```powershell
cloudflared tunnel login
# -> browser terbuka, pilih domain yang mau dipakai, klik Authorize

cloudflared tunnel create catlab
# -> mencetak Tunnel ID (UUID) dan membuat credentials .json di %USERPROFILE%\.cloudflared\
```
Catat **Tunnel ID** dari output di atas.

## 4. Arahkan domain ke tunnel
Buat DNS route (mis. `catlab.namadomainmu.com`):
```powershell
cloudflared tunnel route dns catlab catlab.namadomainmu.com
```
Ini otomatis membuat CNAME di Cloudflare. (Bisa juga lewat dashboard > DNS.)

Lalu buat file **`%USERPROFILE%\.cloudflared\config.yml`**:
```yaml
tunnel: <TUNNEL_ID_DARI_LANGKAH_3>
credentials-file: C:\Users\<USER>\.cloudflared\<TUNNEL_ID>.json

ingress:
  - hostname: catlab.namadomainmu.com
    service: http://127.0.0.1:8000
  - service: http_status:404
```
> `127.0.0.1` (bukan `localhost`) lebih andal di Windows agar tidak kena IPv6 `::1`.

## 5. Siapkan aplikasi Laravel
Sesuaikan `.env` (bandingkan dengan `.env.tunnel.example`):
```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://catlab.namadomainmu.com
SESSION_SECURE_COOKIE=true
```
Lalu:
```powershell
php artisan optimize:clear
php artisan migrate --force
php artisan storage:link   # jika memakai upload file
```
> `bootstrap/app.php` sudah di-set `trustProxies('*')` supaya Laravel tahu request aslinya
> HTTPS dari tunnel (redirect, asset, cookie, URL jadi benar). Tanpa ini sering muncul
> redirect ke `http://` atau loop login.

## 6. Jalankan
Cara cepat (satu perintah, Laravel + tunnel sekaligus):
```powershell
.\scripts\start-tunnel.ps1
```

Atau manual di dua terminal:
```powershell
# Terminal 1
php artisan serve --host=127.0.0.1 --port=8000
# Terminal 2
cloudflared tunnel run catlab
```
Buka `https://catlab.namadomainmu.com`. Cek health: `https://catlab.namadomainmu.com/up`.

## 7. Jalankan otomatis saat Windows menyala (opsional)
1. Install sebagai service (**jalankan PowerShell sebagai Administrator**):
   ```powershell
   cloudflared service install
   ```
   Service membaca `config.yml` di `%USERPROFILE%\.cloudflared\` — jalankan `install` dengan
   user yang sama yang membuat tunnel, atau salin config + credentials ke `C:\Windows\System32\config\systemprofile\.cloudflared\`.
2. Untuk Laravel tetap hidup: pakai **NSSM** atau Task Scheduler untuk
   `php artisan serve --host=127.0.0.1 --port=8000` (jalankan saat logon, restart jika berhenti).
   Alternatif lebih produksi: jalankan di **Laragon** dan arahkan `service: http://127.0.0.1:<port-laragon>`.

> Untuk produksi yang lebih tahan banting, pertimbangkan `php artisan serve` diganti
> web server (Apache/Nginx via Laragon) dan set `service` tunnel ke portnya.

## 8. Troubleshooting

| Gejala | Penyebab & solusi |
|---|---|
| `502 Bad Gateway` | Laravel mati / port salah. Pastikan `php artisan serve` jalan di `127.0.0.1:8000`, dan `service` di config.yml cocok. |
| Redirect ke `http://` / loop login | `APP_URL` belum `https` atau `trustProxies` belum aktif. Pastikan `.env` `APP_URL=https://...` & `SESSION_SECURE_COOKIE=true`, lalu `php artisan optimize:clear`. |
| Aset/CSS hilang | `public/build` kosong → jalankan `npm run build`. Jika pernah `npm run dev`, hentikan dev server (manifest dev bikin 404 di publik). |
| `Error 1033` (Cloudflare) | Tunnel belum connect. Cek `cloudflared tunnel run catlab` jalan tanpa error. |
| Perubahan `.env` tak berefek | Ada config cache. Jalankan `php artisan optimize:clear`. |
| Halaman error detail terlihat publik | `APP_DEBUG` masih `true`. Set `false` sebelum online. |

---

## Catatan keamanan
- `APP_DEBUG=false` **wajib** saat publik.
- Ganti password admin default & batasi akses bila perlu (Cloudflare Access / WAF / rate limit via dashboard).
- Kredensial tunnel (`.json`) bersifat rahasia — jangan commit ke git.
- `trustProxies('*')` aman **hanya** karena satu-satunya jalur masuk adalah tunnel Cloudflare.
  Jika nanti port juga diakses langsung, batasi trusted proxy ke IP Cloudflare.

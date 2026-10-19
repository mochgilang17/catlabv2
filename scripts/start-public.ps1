# start-public.ps1 — jalankan Laravel + Quick Tunnel (URL publik cepat, tanpa domain)
# Pemakaian: .\scripts\start-public.ps1
$ErrorActionPreference = "Stop"
$root = Split-Path -Parent $PSScriptRoot
Set-Location $root

$cf = "C:\Program Files (x86)\cloudflared\cloudflared.exe"

# 1) Pastikan Laravel jalan di 127.0.0.1:8000
$listening = Get-NetTCPConnection -LocalPort 8000 -State Listen -ErrorAction SilentlyContinue
if (-not $listening) {
    Write-Host "==> Menjalankan Laravel di http://127.0.0.1:8000 ..." -ForegroundColor Cyan
    Start-Process -FilePath "php" -ArgumentList "artisan","serve","--host=127.0.0.1","--port=8000" -WorkingDirectory $root -WindowStyle Hidden
    Start-Sleep -Seconds 3
} else {
    Write-Host "==> Laravel sudah berjalan di port 8000." -ForegroundColor Green
}

# 2) Jalankan quick tunnel. WAJIB --config NUL agar tidak membaca config.yml
#    (config.yml punya catch-all http_status:404 yang membuat semua request 404).
$log = "C:\Users\Gilang\AppData\Local\Temp\opencode\public_tunnel.log"
Remove-Item $log -Force -ErrorAction SilentlyContinue
Write-Host "==> Membuka Quick Tunnel..." -ForegroundColor Cyan
Start-Process -FilePath $cf -ArgumentList "tunnel","--url","http://127.0.0.1:8000","--no-autoupdate","--config","NUL" -RedirectStandardError $log -WindowStyle Hidden

# 3) Tunggu URL muncul
$url = $null
for ($i = 0; $i -lt 30; $i++) {
    Start-Sleep -Seconds 2
    if (Test-Path $log) {
        $url = (Select-String -Path $log -Pattern "https://[a-z0-9-]+\.trycloudflare\.com" -AllMatches |
                ForEach-Object { $_.Matches.Value } | Select-Object -First 1)
        if ($url) { break }
    }
}

if ($url) {
    Write-Host ""
    Write-Host "  ===================================================" -ForegroundColor Green
    Write-Host "   AKSES PUBLIK AKTIF: $url" -ForegroundColor Green
    Write-Host "  ===================================================" -ForegroundColor Green
} else {
    Write-Host "URL belum terdeteksi. Cek log: $log" -ForegroundColor Yellow
}

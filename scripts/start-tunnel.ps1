# ===========================================================================
# start-tunnel.ps1 — jalankan Laravel (via artisan serve) + Cloudflare Tunnel
# ---------------------------------------------------------------------------
# Pemakaian (dari root project, PowerShell):
#   .\scripts\start-tunnel.ps1
#   .\scripts\start-tunnel.ps1 -Port 8000 -ConfigName catlab
#
# Prasyarat (sekali saja, lihat DEPLOY-TUNNEL.md):
#   - cloudflared terpasang & sudah `cloudflared tunnel login`
#   - tunnel sudah dibuat & config.yml berisi hostname + service
# ===========================================================================
param(
    [int]$Port = 8000,
    [string]$ConfigName = "catlab"
)

$ErrorActionPreference = "Stop"
$root = Split-Path -Parent $PSScriptRoot
Set-Location $root

$cloudflared = (Get-Command cloudflared -ErrorAction SilentlyContinue).Source
if (-not $cloudflared) {
    $candidate = "C:\Program Files (x86)\cloudflared\cloudflared.exe"
    if (Test-Path $candidate) { $cloudflared = $candidate }
}
if (-not $cloudflared) {
    Write-Error "cloudflared tidak ditemukan. Install dulu: winget install --id Cloudflare.cloudflared"
}

Write-Host "==> Membersihkan config cache..." -ForegroundColor Cyan
php artisan optimize:clear | Out-Null

Write-Host "==> Menjalankan Laravel di http://127.0.0.1:$Port ..." -ForegroundColor Cyan
$phpJob = Start-Process -FilePath "php" `
    -ArgumentList "artisan", "serve", "--host=127.0.0.1", "--port=$Port" `
    -WorkingDirectory $root -PassThru

Start-Sleep -Seconds 2

try {
    Write-Host "==> Menjalankan Cloudflare Tunnel ($ConfigName)..." -ForegroundColor Cyan
    Write-Host "    (hentikan dengan Ctrl+C, Laravel akan ikut dimatikan)" -ForegroundColor DarkGray
    & $cloudflared tunnel --config "$env:USERPROFILE\.cloudflared\config.yml" run $ConfigName
}
finally {
    if ($phpJob -and -not $phpJob.HasExited) {
        Stop-Process -Id $phpJob.Id -Force -ErrorAction SilentlyContinue
        Write-Host "==> Laravel dihentikan." -ForegroundColor Yellow
    }
}

# stop-public.ps1 — matikan Laravel (artisan serve) + semua tunnel cloudflared
# Pemakaian:
#   .\scripts\stop-public.ps1            -> matikan quick tunnel + Laravel (URL trycloudflare)
#   .\scripts\stop-public.ps1 -All       -> matikan SEMUA cloudflared (termasuk tunnel permanen catlab)
#   .\scripts\stop-public.ps1 -OnlyQuick -> matikan hanya quick tunnel (URL trycloudflare)
param(
    [switch]$All,
    [switch]$OnlyQuick
)

$ErrorActionPreference = "SilentlyContinue"

function Stop-Cf($proc) {
    if ($proc) { Write-Host "  - Stop cloudflared PID $($proc.ProcessId)" -ForegroundColor Yellow; Stop-Process -Id $proc.ProcessId -Force }
}

$cfs = Get-CimInstance Win32_Process | Where-Object { $_.Name -eq "cloudflared.exe" }

if (-not $OnlyQuick -and -not $All) {
    Write-Host "==> Mematikan tautan publik..." -ForegroundColor Cyan
} else {
    Write-Host "==> Mematikan tunnel..." -ForegroundColor Cyan
}

foreach ($c in $cfs) {
    $isQuick = $c.CommandLine -match "--url"
    $isAcfg  = $c.CommandLine -match "config.yml"

    if ($All) { Stop-Cf $c }
    elseif ($OnlyQuick -and $isQuick) { Stop-Cf $c }
    elseif (-not $OnlyQuick -and -not $All -and $isQuick) { Stop-Cf $c }
}

# Laravel: matikan proses artisan serve + proses anak yang memegang port 8000
if (-not $OnlyQuick) {
    $phpServers = Get-CimInstance Win32_Process | Where-Object { $_.Name -eq "php.exe" -and $_.CommandLine -match "artisan serve" }
    foreach ($p in $phpServers) {
        Write-Host "  - Stop Laravel PID $($p.ProcessId)" -ForegroundColor Yellow
        Stop-Process -Id $p.ProcessId -Force
    }
    # proses anak (php -S) yang memegang port
    $port824 = (Get-NetTCPConnection -LocalPort 8000 -State Listen).OwningProcess | Select-Object -Unique
    foreach ($pid8 in $port824) {
        $proc = Get-Process -Id $pid8 -ErrorAction SilentlyContinue
        if ($proc -and $proc.ProcessName -eq "php") {
            Write-Host "  - Stop php -S PID $pid8 (port 8000)" -ForegroundColor Yellow
            Stop-Process -Id $pid8 -Force
        }
    }
}

Start-Sleep -Seconds 2
Write-Host ""
Write-Host "=== Sisa proses ===" -ForegroundColor Cyan
$left = Get-CimInstance Win32_Process | Where-Object { $_.Name -eq "cloudflared.exe" -or ($_.Name -eq "php.exe" -and $_.CommandLine -match "artisan serve") }
if ($left) { $left | Select-Object ProcessId, Name | Format-Table -AutoSize } else { Write-Host "Bersih - tidak ada yang berjalan." -ForegroundColor Green }
$still = Get-NetTCPConnection -LocalPort 8000 -State Listen -ErrorAction SilentlyContinue
if ($still) {
    Write-Host "Port 8000: MASIH DIPAKAI (PID $($still.OwningProcess))" -ForegroundColor Yellow
} else {
    Write-Host "Port 8000: kosong (Laravel mati)" -ForegroundColor Green
}

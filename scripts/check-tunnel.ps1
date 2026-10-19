# check-tunnel.ps1 — cek cepat status tunnel & domain CATLAB
$ErrorActionPreference = "SilentlyContinue"
$cf = "C:\Program Files (x86)\cloudflared\cloudflared.exe"
$domain = "catlab.catlab.com"

Write-Host "=== Proses lokal ===" -ForegroundColor Cyan
Get-CimInstance Win32_Process | Where-Object {
    ($_.CommandLine -match "artisan serve" -or $_.CommandLine -match "cloudflared.*run catlab") -and $_.Name -ne "powershell.exe"
} | Select-Object ProcessId, Name | Format-Table -AutoSize

Write-Host "=== Laravel lokal (/up) ===" -ForegroundColor Cyan
try { $r = Invoke-WebRequest "http://127.0.0.1:8000/up" -UseBasicParsing -TimeoutSec 10; "OK $($r.StatusCode)" } catch { "GAGAL: $($_.Exception.Message)" }

Write-Host "=== Koneksi tunnel ===" -ForegroundColor Cyan
& $cf tunnel info catlab 2>&1 | Select-Object -Last 5

Write-Host "=== Nameserver registrar (aktif) vs diharapkan ===" -ForegroundColor Cyan
"Aktif   : " + ((Resolve-DnsName catlab.com -Type NS -Server 8.8.8.8 2>$null | Where-Object { $_.NameHost }).NameHost -join ", ")
"Diharap : arnold.ns.cloudflare.com, sandy.ns.cloudflare.com"

Write-Host "=== Resolve $domain ===" -ForegroundColor Cyan
try { Resolve-DnsName $domain -Server 1.1.1.1 -ErrorAction Stop | Select-Object Type, IPAddress, NameHost | Format-Table -AutoSize } catch { "Belum ada (zona masih pending / NS belum pindah)" }

Write-Host "=== Akses publik ===" -ForegroundColor Cyan
try { $r = Invoke-WebRequest "https://$domain/up" -UseBasicParsing -TimeoutSec 20; "OK $($r.StatusCode)" } catch { "GAGAL: $($_.Exception.Message)" }

# set-mail-credentials.ps1
# Mengisi MAIL_USERNAME & MAIL_PASSWORD di .env secara interaktif
# (password diketik tersembunyi, tidak tampil di layar dan tidak masuk riwayat).
#
# Pemakaian:
#   .\scripts\set-mail-credentials.ps1

$ErrorActionPreference = "Stop"
$root = Split-Path -Parent $PSScriptRoot
$envFile = Join-Path $root ".env"

if (-not (Test-Path $envFile)) {
    Write-Error ".env tidak ditemukan di $root"
}

Write-Host "=== Pengaturan SMTP Gmail ===" -ForegroundColor Cyan
Write-Host "Buat App Password di: https://myaccount.google.com/apppasswords"
Write-Host ""

$email = Read-Host "Alamat Gmail pengirim"
if ([string]::IsNullOrWhiteSpace($email) -or $email -notmatch "@") {
    Write-Error "Alamat email tidak valid."
}

$secure = Read-Host "App Password (16 karakter, input tersembunyi)" -AsSecureString
$bstr = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($secure)
try {
    $password = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($bstr)
} finally {
    [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($bstr)
}

# App Password sering ditampilkan dengan spasi: "abcd efgh ijkl mnop"
$password = ($password -replace "\s", "")
if ($password.Length -ne 16) {
    Write-Host "PERINGATAN: panjang App Password $($password.Length) karakter (biasanya 16). Lanjutkan tetap? (y/n)" -ForegroundColor Yellow
    if ((Read-Host) -ne "y") { exit 1 }
}

# Backup (nama ini sudah masuk .gitignore)
Copy-Item $envFile (Join-Path $root ".env.backup") -Force

$lines = Get-Content $envFile
$foundUser = $false
$foundPass = $false

for ($i = 0; $i -lt $lines.Count; $i++) {
    if ($lines[$i] -match "^MAIL_USERNAME=") { $lines[$i] = "MAIL_USERNAME=$email"; $foundUser = $true }
    elseif ($lines[$i] -match "^MAIL_PASSWORD=") { $lines[$i] = "MAIL_PASSWORD=$password"; $foundPass = $true }
}

if (-not $foundUser) { $lines += "MAIL_USERNAME=$email" }
if (-not $foundPass) { $lines += "MAIL_PASSWORD=$password" }

Set-Content -Path $envFile -Value $lines -Encoding UTF8

Write-Host ""
Write-Host "OK: MAIL_USERNAME & MAIL_PASSWORD sudah diisi di .env" -ForegroundColor Green
Write-Host "(backup sebelumnya: .env.backup)" -ForegroundColor DarkGray

# Bersihkan cache konfigurasi agar .env baru terbaca
Push-Location $root
try {
    & php artisan config:clear | Out-Null
    Write-Host "OK: config cache dibersihkan" -ForegroundColor Green
} finally {
    Pop-Location
}

Write-Host ""
Write-Host "Tes kirim email dengan:" -ForegroundColor Cyan
Write-Host "  php scripts/test-mail.php $email"

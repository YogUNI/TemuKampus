# scripts/sync.ps1 - jalankan setelah git pull / ganti branch.
# Aman: TIDAK menghapus data database lokal.
$ErrorActionPreference = "Stop"

# 1) Cek versi PHP (celah kritis PHP Okt 2026: wajib 8.5.12+)
$phpVersion = [version](php -r "echo PHP_VERSION;")
$minimum    = [version]"8.5.12"
Write-Host "PHP terdeteksi: $phpVersion"
if ($phpVersion -lt $minimum) {
    Write-Host "PERINGATAN: PHP $phpVersion di bawah $minimum (rentan celah kritis). Perbarui PHP di Laragon." -ForegroundColor Yellow
    exit 1
}

Write-Host "==> composer install"; composer install --no-interaction
Write-Host "==> npm install";      npm install
Write-Host "==> migrate";          php artisan migrate --ansi
Write-Host "==> storage:link";     php artisan storage:link 2>$null
Write-Host "==> optimize:clear";   php artisan optimize:clear --ansi

Write-Host ""
Write-Host "Selesai. Jika ada error skema, jalankan scripts\fresh.ps1 (menghapus data lokal)." -ForegroundColor Green

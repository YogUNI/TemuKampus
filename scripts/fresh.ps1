# scripts/fresh.ps1 - bangun ulang database LOKAL dari nol lalu isi seeder.
# PERINGATAN: menghapus semua data di database lokal.
$ErrorActionPreference = "Stop"

if (-not (Test-Path ".env")) { Write-Host ".env tidak ditemukan." -ForegroundColor Red; exit 1 }
$envLine = Select-String -Path ".env" -Pattern "^APP_ENV=" | Select-Object -First 1
if ($null -eq $envLine -or $envLine.Line.Trim() -ne "APP_ENV=local") {
    Write-Host "Ditolak: APP_ENV bukan 'local'. Skrip ini hanya untuk laptop developer." -ForegroundColor Red
    exit 1
}

$answer = Read-Host "Ini MENGHAPUS semua data database lokal. Lanjut? (ketik ya)"
if ($answer -ne "ya") { Write-Host "Dibatalkan."; exit 0 }

php artisan migrate:fresh --seed --ansi
php artisan storage:link 2>$null
php artisan optimize:clear --ansi
Write-Host "Database lokal sudah dibangun ulang." -ForegroundColor Green

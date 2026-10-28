<#
.SYNOPSIS
  Mengunduh PHP resmi dari windows.php.net, memverifikasi SHA256, mengekstrak ke folder PHP Laragon,
  dan menyiapkan php.ini. TIDAK mengganti versi PHP aktif di Laragon.

.DESCRIPTION
  Aman dipakai oleh manusia maupun agent AI (dengan persetujuan manusia).
  - Hanya mengunduh dari https://windows.php.net (resmi).
  - Menolak versi di bawah 8.5.12 (celah kritis PHP Oktober 2026).
  - Wajib verifikasi SHA256 (otomatis dari sha256sum.txt bila tersedia, atau lewat -ExpectedSha256).
  - Tidak menyentuh PATH, registry, atau file konfigurasi Laragon lain.
  - Setelah selesai, pilih versi baru secara manual: Menu Laragon > PHP > Version.

.PARAMETER Version
  Versi PHP, mis. 8.5.12 (minimal 8.5.12).
.PARAMETER Build
  TS (Thread Safe, untuk Apache; default Laragon) atau NTS (untuk Nginx).
.PARAMETER LaragonPath
  Lokasi Laragon. Default C:\laragon.
.PARAMETER ExpectedSha256
  Hash SHA256 resmi dari halaman windows.php.net/download (dipakai bila sha256sum.txt tidak bisa diambil).
.PARAMETER DryRun
  Hanya menampilkan apa yang akan dilakukan.
.PARAMETER FixIni
  Folder versi sudah ada: jangan unduh/ekstrak, hanya siapkan ulang php.ini.
  Dipakai setelah Laragon mengganti versi PHP (Laragon menyalin php.ini lama ke folder versi baru).

.EXAMPLE
  scripts\install-php-laragon.ps1 -Version 8.5.12 -Build TS -DryRun
  scripts\install-php-laragon.ps1 -Version 8.5.12 -Build TS
  scripts\install-php-laragon.ps1 -Version 8.5.12 -Build TS -FixIni
#>
param(
  [Parameter(Mandatory = $true)][string]$Version,
  [ValidateSet("TS", "NTS")][string]$Build = "TS",
  [string]$LaragonPath = "C:\laragon",
  [string]$ExpectedSha256 = "",
  [switch]$DryRun,
  [switch]$FixIni
)

$ErrorActionPreference = "Stop"
try { [Net.ServicePointManager]::SecurityProtocol = [Net.SecurityProtocolType]::Tls12 } catch { }

function Info($m) { Write-Host "==> $m" -ForegroundColor Cyan }
function Warn($m) { Write-Host "PERINGATAN: $m" -ForegroundColor Yellow }
function Fail($m) { Write-Host "GAGAL: $m" -ForegroundColor Red; exit 1 }

# Menyiapkan php.ini (idempotent; aman dijalankan berulang)
function Set-PhpIni([string]$ini) {
  $dev = Join-Path (Split-Path -Parent $ini) "php.ini-development"
  if (-not (Test-Path $ini)) {
    if (Test-Path $dev) { Copy-Item $dev $ini; Info "php.ini dibuat dari php.ini-development." }
    else { Warn "php.ini-development tidak ada dan php.ini tidak ada; penyiapan ini dilewati."; return }
  }
  $text = Get-Content $ini -Raw

  # 1) Ekstensi. Hanya blok setelah penanda: blok contoh ("; For example:") juga memuat ";extension=mysqli"
  #    sehingga meng-uncomment seluruh berkas membuat mysqli termuat dua kali.
  $exts = @("curl", "fileinfo", "gd", "intl", "mbstring", "openssl", "pdo_mysql", "mysqli", "zip", "exif", "sodium")
  $marker = "; Notes for Windows environments :"
  $idx = $text.IndexOf($marker)
  if ($idx -ge 0) { $head = $text.Substring(0, $idx); $tail = $text.Substring($idx) } else { $head = ""; $tail = $text }
  foreach ($e in $exts) {
    $tail = [regex]::Replace($tail, "(?m)^\s*;\s*extension=$e\s*$", "extension=$e")
    if (-not [regex]::IsMatch($tail, "(?m)^\s*extension=$e\s*$")) {
      Warn "Baris ekstensi '$e' tidak ditemukan di blok; ditambahkan."
      $tail = $tail + "`r`nextension=$e`r`n"
    }
  }
  $text = $head + $tail

  # 2) extension_dir: biarkan bila sudah aktif (Laragon menulis path absolut yang benar)
  if (-not [regex]::IsMatch($text, "(?m)^\s*extension_dir\s*=")) {
    $text = [regex]::Replace($text, '(?m)^\s*;\s*extension_dir\s*=\s*"ext"\s*$', 'extension_dir = "ext"')
  }

  # 3) Pengaturan wajib proyek
  $settings = [ordered]@{
    "date.timezone"                  = "Asia/Jakarta"
    "memory_limit"                   = "512M"
    "upload_max_filesize"            = "5M"
    "post_max_size"                  = "8M"
    "session.upload_progress.enabled" = "0"
    "expose_php"                     = "Off"
  }
  foreach ($k in $settings.Keys) {
    $pattern = "(?m)^\s*;?\s*" + [regex]::Escape($k) + "\s*=.*$"
    if ([regex]::IsMatch($text, $pattern)) { $text = [regex]::Replace($text, $pattern, "$k = $($settings[$k])", 1) }
    else { $text = $text + "`r`n$k = $($settings[$k])`r`n" }
  }

  Set-Content -Path $ini -Value $text -Encoding ASCII
  Info "php.ini disiapkan: ekstensi + timezone + batas upload + hardening."
}

# 1) Validasi versi
$minimum = [version]"8.5.12"
try { $v = [version]$Version } catch { Fail "Format versi tidak valid: $Version (contoh: 8.5.12)" }
if ($v -lt $minimum) { Fail "Versi $Version di bawah $minimum (rentan celah kritis PHP Okt 2026)." }

# 2) Validasi Laragon
$phpRoot = Join-Path $LaragonPath "bin\php"
if (-not (Test-Path $phpRoot)) { Fail "Folder $phpRoot tidak ditemukan. Cek -LaragonPath." }

# 3) Nama folder tujuan (konvensi Laragon; sufiks build seperti "-1" dibuang dari nama folder)
if ($Build -eq "TS") { $folder = "php-$Version-Win32-vs17-x64" } else { $folder = "php-$Version-nts-Win32-vs17-x64" }
$target = Join-Path $phpRoot $folder

# 3a) Mode perbaikan: hanya menyiapkan ulang php.ini (dipakai setelah Laragon ganti versi PHP)
if ($FixIni) {
  if (-not (Test-Path $target)) { Fail "Folder tidak ada: $target. Jalankan tanpa -FixIni untuk memasang PHP $Version." }
  Info "Mode -FixIni: menyiapkan ulang php.ini di $target (tanpa unduh/ekstrak)."
  if ($DryRun) { Info "DRY RUN: tidak ada yang diubah."; exit 0 }
  Set-PhpIni (Join-Path $target "php.ini")
  Write-Host ""
  Write-Host "SELESAI (-FixIni). Langkah manual berikutnya:" -ForegroundColor Green
  Write-Host "  1. Laragon: Stop All lalu Start All (agar Apache memakai php.ini terbaru)"
  Write-Host "  2. php -v ; php -m  (pastikan curl, fileinfo, gd, intl, mbstring, openssl, pdo_mysql, zip, sodium tampil)"
  exit 0
}

if (Test-Path $target) { Fail "Folder sudah ada: $target. Pilih versi tersebut di Menu Laragon > PHP > Version, atau jalankan dengan -FixIni untuk memperbaiki php.ini-nya." }

$bases = @("https://windows.php.net/downloads/releases/", "https://windows.php.net/downloads/releases/archives/")

# 3b) Temukan nama berkas resmi + hash dari sha256sum.txt
#     (nama zip memuat sufiks build, mis. php-8.5.12-1-Win32-vs17-x64.zip)
$zipPattern = if ($Build -eq "TS") { "php-$([regex]::Escape($Version))(-[0-9]+)?-Win32-vs17-x64\.zip" } else { "php-$([regex]::Escape($Version))(-[0-9]+)?-nts-Win32-vs17-x64\.zip" }
$zipName = $null
$shaFromFile = ""
$usedBase = $null
foreach ($b in $bases) {
  try {
    Info "Membaca daftar hash resmi: $($b)sha256sum.txt"
    $sumText = (Invoke-WebRequest -Uri ($b + "sha256sum.txt") -UseBasicParsing).Content
    foreach ($line in ($sumText -split "`n")) {
      if ($line -match "^\s*([0-9a-fA-F]{64})\s+\*?($zipPattern)\s*$") {
        $shaFromFile = $Matches[1].ToLower()
        $zipName = $Matches[2]
        $usedBase = $b
        break
      }
    }
    if ($zipName) { break }
  } catch { Warn "sha256sum.txt tidak bisa diambil dari $b : $($_.Exception.Message)" }
}
if (-not $zipName) {
  $zipName = "$folder.zip"
  Warn "Nama berkas resmi tidak ditemukan di sha256sum.txt; mencoba $zipName"
}
Info "Rencana: unduh $zipName -> verifikasi SHA256 -> ekstrak ke $target"
if ($DryRun) {
  Info "DRY RUN: tidak ada yang diunduh atau diubah."
  if ($shaFromFile) { Info "Hash resmi dari sha256sum.txt: $shaFromFile" } else { Warn "Hash resmi belum diketahui; siapkan -ExpectedSha256." }
  exit 0
}

# 4) Unduh
$tmp = Join-Path $env:TEMP $zipName
$downloadBases = @()
if ($usedBase) { $downloadBases += $usedBase }
$downloadBases += @($bases | Where-Object { $_ -ne $usedBase })
$usedBase = $null
foreach ($b in $downloadBases) {
  try {
    Info "Mengunduh $b$zipName"
    Invoke-WebRequest -Uri ($b + $zipName) -OutFile $tmp -UseBasicParsing
    $usedBase = $b
    break
  } catch {
    Warn "Tidak berhasil dari $b : $($_.Exception.Message)"
  }
}
if (-not $usedBase) { Fail "Berkas $zipName tidak ditemukan di windows.php.net. Cek nomor versi dan build (TS/NTS) di halaman download." }

# 5) Verifikasi SHA256 (wajib)
$expected = $ExpectedSha256.Trim().ToLower()
if (-not $expected) { $expected = $shaFromFile }
if (-not $expected) {
  try {
    $sumText = (Invoke-WebRequest -Uri ($usedBase + "sha256sum.txt") -UseBasicParsing).Content
    foreach ($line in ($sumText -split "`n")) {
      if ($line -match "^\s*([0-9a-fA-F]{64})\s+\*?$([regex]::Escape($zipName))\s*$") { $expected = $Matches[1].ToLower() }
    }
  } catch { Warn "sha256sum.txt tidak bisa diambil." }
}
if (-not $expected) {
  Remove-Item $tmp -Force -ErrorAction SilentlyContinue
  Fail "Hash resmi tidak ditemukan otomatis. Ambil SHA256 untuk $zipName dari halaman windows.php.net/download, lalu jalankan ulang dengan -ExpectedSha256 <hash>."
}
$actual = (Get-FileHash -Path $tmp -Algorithm SHA256).Hash.ToLower()
if ($actual -ne $expected) {
  Remove-Item $tmp -Force -ErrorAction SilentlyContinue
  Fail "SHA256 TIDAK COCOK. Diharapkan $expected, didapat $actual. Berkas dihapus; jangan dipakai."
}
Info "SHA256 cocok: $actual"

# 6) Ekstrak
Info "Mengekstrak ke $target"
New-Item -ItemType Directory -Path $target | Out-Null
Expand-Archive -Path $tmp -DestinationPath $target -Force
Remove-Item $tmp -Force -ErrorAction SilentlyContinue

# 7) php.ini
Set-PhpIni (Join-Path $target "php.ini")

Write-Host ""
Write-Host "SELESAI. Langkah manual berikutnya:" -ForegroundColor Green
Write-Host "  1. Laragon: Menu > PHP > Version > pilih $folder"
Write-Host "  2. Reload/Restart Apache (atau Stop All lalu Start All)"
Write-Host "  3. Buka Terminal Laragon: php -v  (harus $Version)"
Write-Host "  4. php -m  (pastikan curl, gd, intl, mbstring, openssl, pdo_mysql, zip, fileinfo, sodium tampil)"
Write-Host "  Bila Apache gagal start: lihat log Apache dan kembali ke versi PHP sebelumnya."

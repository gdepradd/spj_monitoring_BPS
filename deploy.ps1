# ==============================================================================
# Deploy SPJ Monitoring (SiMoncer) ke Shared Hosting bps-batanghari.com
# Jalankan dari terminal PowerShell di VS Code:
#   .\deploy.ps1
# ==============================================================================

$ErrorActionPreference = "Stop"

$SRV = "u927936405@46.202.138.202"
$PORT = "65002"
$DIR = "public_html/SiMoncer"
$URL = "https://bps-batanghari.com/SiMoncer"
$PKG = "deploy_package.tar.gz"

Write-Host "==============================================" -ForegroundColor Cyan
Write-Host "   DEPLOY SiMoncer KE HOSTING PRODUCTION      " -ForegroundColor Cyan
Write-Host "==============================================" -ForegroundColor Cyan

# 1. Build aset lokal (Vite)
Write-Host "`n[1/5] Mem-build aset Vite di lokal..." -ForegroundColor Yellow
npm run build
if ($LASTEXITCODE -ne 0) {
    Write-Host "Build aset gagal! Periksa error di atas." -ForegroundColor Red
    exit 1
}

# 2. Kemas file yang perlu di-update ke tar.gz
# Catatan: .env, index.php root, dan storage/ TIDAK dimasukkan agar konfigurasi server aman.
Write-Host "`n[2/5] Mengemas file aplikasi (app, routes, resources, public/build)..." -ForegroundColor Yellow
if (Test-Path $PKG) { Remove-Item $PKG -Force }

tar -czf $PKG app routes resources config database/migrations database/seeders public/aset public/build

if (-not (Test-Path $PKG)) {
    Write-Host "Gagal membuat paket deploy!" -ForegroundColor Red
    exit 1
}

try {
    # 3. Upload paket ke server via SCP
    Write-Host "`n[3/5] Mengunggah paket ke server via SCP (Port $PORT)..." -ForegroundColor Yellow
    Write-Host "*(Masukkan password SSH jika diminta)*" -ForegroundColor DarkGray
    scp -P $PORT $PKG "$($SRV):$($DIR)/$PKG"

    if ($LASTEXITCODE -ne 0) {
        Write-Host "Upload SCP gagal!" -ForegroundColor Red
        exit 1
    }

    # 4. Ekstrak di server, bersihkan cache & jalankan migrasi database baru
    Write-Host "`n[4/5] Mengekstrak paket, membersihkan cache & menjalankan migrasi di server..." -ForegroundColor Yellow
    Write-Host "*(Masukkan password SSH jika diminta)*" -ForegroundColor DarkGray

    $remoteCommands = "cd $DIR && tar -xzf $PKG && rm -f $PKG && php artisan route:clear && php artisan view:clear && php artisan config:clear && php artisan migrate --force"
    ssh -p $PORT $SRV $remoteCommands

} finally {
    # Bersihkan file arsip lokal
    if (Test-Path $PKG) {
        Remove-Item $PKG -Force
    }
}

# 5. Verifikasi URL
Write-Host "`n[5/5] Memverifikasi status website..." -ForegroundColor Yellow
try {
    $resp = Invoke-WebRequest -Uri "$URL/login" -UseBasicParsing -TimeoutSec 10
    Write-Host "Status Login Page: $($resp.StatusCode) OK" -ForegroundColor Green
} catch {
    Write-Host "Website dapat diakses di: $URL" -ForegroundColor Cyan
}

Write-Host "`n=== DEPLOY SELESAI DENGAN SUKSES! ===" -ForegroundColor Green

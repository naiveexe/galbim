@echo off
REM Setup Galbim Downloader - jalankan dengan double-click (Laragon harus sudah Start All)
cd /d C:\laragon\www
if exist galbim\artisan (
  echo Project galbim sudah ada, langsung salin file...
) else (
  echo [1/5] Install Laravel ke C:\laragon\www\galbim ...
  call composer create-project laravel/laravel galbim
  if errorlevel 1 ( echo Gagal install Laravel. Pastikan Laragon jalan dan internet nyala. & pause & exit /b 1 )
)
echo [2/5] Menyalin kode Galbim Downloader ...
xcopy /E /Y /I "%~dp0routes" "galbim\routes" >nul
xcopy /E /Y /I "%~dp0app" "galbim\app" >nul
xcopy /E /Y /I "%~dp0config" "galbim\config" >nul
xcopy /E /Y /I "%~dp0resources" "galbim\resources" >nul
xcopy /E /Y /I "%~dp0public" "galbim\public" >nul
xcopy /E /Y /I "%~dp0scripts" "galbim\scripts" >nul
cd galbim
if not exist database\database.sqlite type nul > database\database.sqlite
call php artisan migrate --force >nul
call php artisan config:clear >nul
echo [3/5] Download yt-dlp ke folder bin ...
if not exist bin mkdir bin
if not exist bin\yt-dlp.exe curl -L -o bin\yt-dlp.exe https://github.com/yt-dlp/yt-dlp/releases/latest/download/yt-dlp.exe
echo [4/5] Cek ffmpeg (untuk MP3 dan gabung video) ...
where ffmpeg >nul 2>nul
if errorlevel 1 (
  echo   ffmpeg belum ada. Menginstall lewat winget...
  winget install --id Gyan.FFmpeg -e --accept-source-agreements --accept-package-agreements
  echo   Setelah ffmpeg terinstall, TUTUP dan buka lagi Laragon supaya terbaca.
) else ( echo   ffmpeg sudah ada. )
echo   Fitur Word/Excel/PPT ke PDF memakai Microsoft Office yang terinstall di laptop ini.
echo [5/5] Selesai!
echo Buka: http://galbim.test  (klik Reload di Laragon dulu)
echo atau jalankan di folder galbim: php artisan serve  lalu buka http://127.0.0.1:8000
pause

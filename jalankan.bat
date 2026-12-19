@echo off
setlocal
cd /d "%~dp0"

set "PHP=D:\tools\php83\php.exe"
set "URL=http://localhost:8000"
set "ADMIN=%URL%/admin"

if not exist "%PHP%" (
  echo.
  echo PHP tidak ditemukan di "%PHP%".
  echo Pasang PHP 8.3 atau sesuaikan path PHP di file jalankan.bat.
  echo.
  pause
  exit /b 1
)

echo Memeriksa MySQL...
"%PHP%" -r "require 'vendor/autoload.php'; $app = require 'bootstrap/app.php'; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); try { Illuminate\Support\Facades\DB::connection()->getPdo(); } catch (Throwable $e) { fwrite(STDERR, 'GAGAL'); exit(1); }" >nul 2>nul
if errorlevel 1 (
  echo.
  echo MySQL belum menyala atau database belum siap.
  echo Nyalakan MySQL di XAMPP/Laragon, pastikan database octa_cms sudah dibuat,
  echo lalu jalankan lagi jalankan.bat.
  echo.
  pause
  exit /b 1
)

REM Folder sementara untuk berkas unggahan (harus bisa ditulis).
REM Tanpa ini, Windows kadang memakai C:\WINDOWS yang tidak bisa ditulis,
REM sehingga semua unggahan gambar gagal ("Berkas gagal diunggah").
set "TMPAPP=%~dp0storage\app\php-tmp"
if not exist "%TMPAPP%" mkdir "%TMPAPP%"
set "TEMP=%TMPAPP%"
set "TMP=%TMPAPP%"

pushd "%~dp0public"
start "Octa CMS - Server" "%PHP%" -d upload_tmp_dir="%TMPAPP%" -d sys_temp_dir="%TMPAPP%" -d upload_max_filesize=64M -d post_max_size=80M -d max_execution_time=180 -d memory_limit=512M -S localhost:8000 "..\vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php"
popd
timeout /t 2 /nobreak >nul
start "" "%ADMIN%"

echo.
echo Server Octa CMS berjalan di %URL%
echo Admin dibuka di browser: %ADMIN%
echo Tutup jendela "Octa CMS - Server" untuk menghentikan server.
echo.
pause
endlocal

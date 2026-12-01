@echo off
setlocal
set "PHP_EXE=C:\xampp\php\php.exe"
set "MYSQL_BIN=C:\xampp\mysql\bin"
set "APP_URL=http://127.0.0.1:8000/php_app/index.php"

if not exist "%PHP_EXE%" (
  where php >nul 2>nul
  if errorlevel 1 (
    echo PHP tidak ditemukan. Instal XAMPP atau tambahkan PHP ke PATH.
    pause
    exit /b 1
  )
  set "PHP_EXE=php"
)

if not exist "%MYSQL_BIN%\mysqladmin.exe" (
  echo MySQL XAMPP tidak ditemukan. Instal XAMPP untuk menjalankan aplikasi PHP.
  pause
  exit /b 1
)

if not exist "%~dp0php_app\config.php" (
  echo Membuat konfigurasi PHP lokal dari template...
  copy /y "%~dp0php_app\config.example.php" "%~dp0php_app\config.php" >nul
  if errorlevel 1 (
    echo Gagal membuat php_app\config.php dari template.
    pause
    exit /b 1
  )
)

"%MYSQL_BIN%\mysqladmin.exe" -h 127.0.0.1 -u root ping >nul 2>nul
if errorlevel 1 (
  echo Menyalakan MariaDB XAMPP...
  start "PromosiKita MariaDB" /min "%MYSQL_BIN%\mysqld.exe" --defaults-file="%MYSQL_BIN%\my.ini" --console
  call :wait_for_database
  if errorlevel 1 (
    echo MariaDB belum siap. Periksa log C:\xampp\mysql\data\mysql_error.log.
    pause
    exit /b 1
  )
)

call :prepare_database
if errorlevel 1 (
  echo Persiapan database gagal. Periksa file SQL dan log MariaDB.
  pause
  exit /b 1
)

pushd "%~dp0"
echo PromosiKita berjalan di %APP_URL%
echo Tekan Ctrl+C untuk menghentikan server.
start "" "%APP_URL%"
"%PHP_EXE%" -S 127.0.0.1:8000
popd
exit /b

:wait_for_database
for /l %%i in (1,1,30) do (
  "%MYSQL_BIN%\mysqladmin.exe" -h 127.0.0.1 -u root ping >nul 2>nul
  if not errorlevel 1 exit /b 0
  timeout /t 1 /nobreak >nul
)
exit /b 1

:prepare_database
"%MYSQL_BIN%\mysql.exe" -h 127.0.0.1 -u root -N -e "SELECT 1 FROM information_schema.tables WHERE table_schema='promosikita' AND table_name='users';" | findstr /x /c:"1" >nul
if not errorlevel 1 exit /b 0
echo Mengimpor database PromosiKita...
"%MYSQL_BIN%\mysql.exe" -h 127.0.0.1 -u root < "%~dp0database\promosikita_xampp.sql"
exit /b %errorlevel%
@echo off
cd /d "%~dp0"
set MYSQL=C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin
"%MYSQL%\mysqladmin.exe" --no-defaults --host=127.0.0.1 --user=root ping >nul 2>&1 && goto web
start "MySQL MealMate" /min "%MYSQL%\mysqld.exe" --no-defaults --datadir=C:\laragon\data\mysql-8.4 --bind-address=127.0.0.1 --mysqlx=OFF --skip-log-bin --innodb-flush-log-at-trx-commit=2 --console
echo Menunggu database siap...
:tunggu
timeout /t 2 >nul
"%MYSQL%\mysqladmin.exe" --no-defaults --host=127.0.0.1 --user=root ping >nul 2>&1 || goto tunggu
:web
start "" http://127.0.0.1:8000
"C:\laragon\bin\php\php-8.3.38-Win32-vs16-x64\php.exe" artisan serve

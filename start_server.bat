@echo off
cd /d "%~dp0"
echo Starting Student Fee Management System on http://127.0.0.1:8080 ...
echo Keep this window open while using the application. Press Ctrl+C to stop.
start "" cmd /c "timeout /t 1 /nobreak >nul && start http://127.0.0.1:8080/index.html"
C:\xampp\php\php.exe -S 127.0.0.1:8080 -t "%~dp0"
pause

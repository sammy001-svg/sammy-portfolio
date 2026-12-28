@echo off
rem Runs the website on this computer. Start MySQL in the XAMPP control panel first.
cd /d "%~dp0"
start "" http://localhost:8090/
C:\xampp\php\php.exe -S localhost:8090 -t public_html

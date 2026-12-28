@echo off
rem Moves everything in the public_html folder up into this folder. Never replaces a file. Safe to run again.
setlocal
cd /d "%~dp0"
set STATE=ok
if not exist "public_html\" set STATE=nothing
if "%STATE%"=="ok" for /f "delims=" %%F in ('dir /b /a "public_html"') do if exist "%%F" echo "%%F" is already in the main folder.& set STATE=clash
if "%STATE%"=="ok" for /f "delims=" %%F in ('dir /b /a "public_html"') do move "public_html\%%F" "." >nul || set STATE=locked
rem This only removes the folder when it is empty.
if "%STATE%"=="ok" rmdir "public_html"
echo.
if "%STATE%"=="ok" echo Done. The website files are now in: "%cd%"
if "%STATE%"=="nothing" echo There is nothing to move. The public_html folder is already gone.
if "%STATE%"=="clash" echo Nothing was moved, so that no file is replaced.
if "%STATE%"=="locked" echo Some files are in use. Close VS Code and the website window, then run this again.
echo.
pause

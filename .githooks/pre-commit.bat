@echo off
REM Pre-commit Hook for Code Quality (Windows)
REM Runs phpcs on staged PHP files
REM Fails commit if violations found

setlocal enabledelayedexpansion

set PHPCS=.\vendor\bin\phpcs.bat
set PHPCBF=.\vendor\bin\phpcbf.bat

echo.
echo ======================================
echo Running code quality checks...
echo ======================================
echo.

REM Get staged PHP files using git diff
for /f "delims=" %%F in ('git diff --cached --name-only --diff-filter=ACM ^| findstr "\.php$"') do (
    set "STAGED_FILES=!STAGED_FILES! %%F"
)

if "!STAGED_FILES!"=="" (
    echo [OK] No PHP files to check
    exit /b 0
)

echo Checking files:
echo !STAGED_FILES!
echo.

REM Run phpcs on staged files
%PHPCS% --standard=phpcs.xml !STAGED_FILES!

if %ERRORLEVEL% equ 0 (
    echo.
    echo [OK] All checks passed!
    exit /b 0
) else (
    echo.
    echo [ERROR] Code quality violations detected!
    echo.
    echo Fix violations with:
    echo   composer run lint-fix
    echo.
    echo Or run phpcbf directly:
    echo   %PHPCBF% --standard=phpcs.xml ^<file^>
    echo.
    exit /b 1
)

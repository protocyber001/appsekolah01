@echo off
REM Code Quality Helper Script for Windows Developers
REM Runs all linting, formatting, and analysis checks

setlocal enabledelayedexpansion

echo.
echo ===============================================================
echo   CODE QUALITY CHECK - Sistem Manajemen Sekolah
echo ===============================================================
echo.

REM 1. PHP CodeSniffer (phpcs)
echo 📋 Running PHP CodeSniffer (phpcs)...
echo ---------------------------------------------------------------
call composer run lint
if %ERRORLEVEL% NEQ 0 (
    echo ❌ phpcs: Violations found. Run 'composer run lint-fix' to auto-fix.
    exit /b 1
)
echo ✅ phpcs: No violations found
echo.

REM 2. PHPStan
echo 🔍 Running PHPStan (static analysis)...
echo ---------------------------------------------------------------
call composer run analyze
if %ERRORLEVEL% NEQ 0 (
    echo ❌ phpstan: Issues found. Check output above.
    exit /b 1
)
echo ✅ phpstan: No issues found
echo.

REM 3. PHP-CS-Fixer (dry-run)
echo ✨ Checking PHP-CS-Fixer formatting (dry-run)...
echo ---------------------------------------------------------------
call composer run format-check
if %ERRORLEVEL% NEQ 0 (
    echo ⚠️ php-cs-fixer: Found formatting issues.
    echo    Run 'composer run format' to auto-fix.
    exit /b 1
)
echo ✅ php-cs-fixer: Code is properly formatted
echo.

REM Summary
echo ===============================================================
echo ✅ ALL CHECKS PASSED - Code quality is good!
echo ===============================================================
echo.
echo You can safely commit your changes now.

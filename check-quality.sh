#!/bin/bash
# Code Quality Helper Script for Developers
# Runs all linting, formatting, and analysis checks

set -e

echo "═══════════════════════════════════════════════════════════════"
echo "  CODE QUALITY CHECK — Sistem Manajemen Sekolah"
echo "═══════════════════════════════════════════════════════════════"
echo ""

# 1. PHP CodeSniffer (phpcs)
echo "📋 Running PHP CodeSniffer (phpcs)..."
echo "─────────────────────────────────────────────────────────────"
if composer run lint; then
    echo "✅ phpcs: No violations found"
else
    echo "❌ phpcs: Violations found. Run 'composer run lint-fix' to auto-fix."
    exit 1
fi
echo ""

# 2. PHPStan
echo "🔍 Running PHPStan (static analysis)..."
echo "─────────────────────────────────────────────────────────────"
if composer run analyze; then
    echo "✅ phpstan: No issues found"
else
    echo "❌ phpstan: Issues found. Check output above."
    exit 1
fi
echo ""

# 3. PHP-CS-Fixer (dry-run)
echo "✨ Checking PHP-CS-Fixer formatting (dry-run)..."
echo "─────────────────────────────────────────────────────────────"
if composer run format-check; then
    echo "✅ php-cs-fixer: Code is properly formatted"
else
    echo "⚠️ php-cs-fixer: Found formatting issues."
    echo "   Run 'composer run format' to auto-fix."
    exit 1
fi
echo ""

# Summary
echo "═══════════════════════════════════════════════════════════════"
echo "✅ ALL CHECKS PASSED — Code quality is good!"
echo "═══════════════════════════════════════════════════════════════"
echo ""
echo "You can safely commit your changes now."

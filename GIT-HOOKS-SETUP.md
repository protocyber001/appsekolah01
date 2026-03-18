# Git Hooks Setup - Pre-commit Code Quality

## Overview

Pre-commit hooks otomatis menjalankan **code quality checks** sebelum commit. Jika ada violation, commit ditolak sampai kode diperbaiki.

## Setup

Hooks sudah dikonfigurasi di folder `.githooks/`. Git akan otomatis menjalankan hook saat `git commit`.

### Verify Setup

```bash
git config core.hooksPath
# Output: .githooks
```

## Hook: pre-commit

**File**: `.githooks/pre-commit` (Linux/Mac) atau `.githooks/pre-commit.bat` (Windows)

**Trigger**: Saat `git commit`

**Action**:
1. Ambil semua file PHP yang di-stage
2. Jalankan `phpcs --standard=phpcs.xml` pada files tersebut
3. Jika ada violation → **commit ditolak**
4. Jika lolos → **commit diizinkan**

### Contoh Eksekusi

```bash
# Try commit with bad code
$ git add app/Controllers/BadController.php
$ git commit -m "feat: add bad controller"

# Hook runs...
Running code quality checks...
Checking files:
app/Controllers/BadController.php

[ERROR] Code quality violations detected!

Fix violations with:
  composer run lint-fix

Or run phpcbf directly:
  ./vendor/bin/phpcbf --standard=phpcs.xml app/Controllers/BadController.php

# Commit REJECTED - file not committed
```

### Bypass Hook (Emergency Only)

Jika perlu bypass hook (tidak disarankan):

```bash
git commit --no-verify -m "Emergency commit"
```

## Quick Fix Workflow

1. **Code causes violation**:
```bash
$ git commit -m "..."
# [ERROR] Code quality violations detected!
```

2. **Fix automatically**:
```bash
composer run lint-fix
# atau
./vendor/bin/phpcbf --standard=phpcs.xml app/Controllers/BadController.php
```

3. **Re-stage dan commit**:
```bash
git add app/Controllers/BadController.php
git commit -m "..."
# [OK] All checks passed!
```

## Available Commands

```bash
# Run lint check manually
composer run lint

# Auto-fix violations
composer run lint-fix

# Run static analysis
composer run analyze

# Format code (php-cs-fixer)
composer run format

# Check formatting without fix
composer run format-check
```

## Files

| File | Purpose |
|------|---------|
| `.githooks/pre-commit` | Bash version (Linux/Mac) |
| `.githooks/pre-commit.bat` | Batch version (Windows) |

## Troubleshooting

### "pre-commit: command not found"
Git hooks harus executable. Jalankan:
```bash
chmod +x .githooks/pre-commit  # Linux/Mac
```

### "phpcs not found"
Ensure Composer dependencies installed:
```bash
composer install
```

### Hook tidak jalan
Verify hooks path:
```bash
git config core.hooksPath
# Should output: .githooks
```

## Team Notes

- Hooks **wajib** untuk menjaga code quality
- Jangan bypass dengan `--no-verify` tanpa approval from tech lead
- Semua violation harus diperbaiki sebelum push ke main branch

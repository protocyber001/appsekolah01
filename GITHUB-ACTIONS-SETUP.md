# GitHub Actions CI/CD - Code Quality

## Overview

GitHub Actions otomatis menjalankan **code quality checks** pada setiap:
- Push ke `main` atau `develop` branch
- Pull request ke `main` atau `develop`

## Workflow

**File**: `.github/workflows/code-quality.yml`

### Trigger Conditions

Workflow berjalan saat:

```yaml
push:
  branches: [main, develop]
  paths:
    - '**.php'                    # Any PHP file changes
    - 'phpcs.xml'                 # Config changes
    - '.php-cs-fixer.php'         # Config changes
    - 'phpstan.neon'              # Config changes
    - '.github/workflows/**'       # Workflow itself

pull_request:
  branches: [main, develop]       # PR to main/develop
```

### Checks Performed

| Step | Tool | Purpose | Fail Condition |
|------|------|---------|----------------|
| 1 | `phpcs` | PSR-12 compliance | Any violation |
| 2 | `phpstan` | Type safety (level 5) | Any type error |
| 3 | `php-cs-fixer` | Code formatting | Any formatting diff |

### Success Criteria

All 3 checks MUST pass:
- ✅ No PSR-12 violations
- ✅ No type errors detected
- ✅ Code matches fixer rules

## Example: Pull Request

```
👤 Developer opens PR to main

📋 GitHub Actions workflow starts:
  1. Checkout code
  2. Setup PHP 8.3
  3. Install Composer dependencies
  4. Run phpcs → ✓ PASS
  5. Run phpstan → ✓ PASS
  6. Run php-cs-fixer → ✓ PASS

✅ PR can be merged
```

## Example: Failed Check

```
👤 Developer pushes bad code to develop

📋 GitHub Actions workflow starts:
  1. Checkout code
  2. Setup PHP 8.3
  3. Install Composer dependencies
  4. Run phpcs → ❌ VIOLATIONS FOUND

⛔ Workflow FAILS
   - Badge shows red on PR
   - Merge blocked until fixed
   - Developer must fix violations locally
```

## Fix Failed Checks

When CI/CD fails on PR:

### 1. Pull latest from remote
```bash
git pull origin develop
```

### 2. Fix violations locally
```bash
# Auto-fix PSR-12 and formatting
composer run lint-fix

# Verify type safety
composer run analyze

# Manual check
composer run lint
```

### 3. Commit and push
```bash
git add .
git commit -m "fix: resolve code quality violations"
git push origin feature/my-feature
```

### 4. GitHub Actions re-runs automatically
Once pushed, workflow runs again on PR. If all checks pass → ✅ Ready to merge.

## Local vs CI/CD

| Scenario | Execution | When |
|----------|-----------|------|
| Pre-commit hook (local) | `.githooks/pre-commit` | Before `git commit` |
| Local manual check | `composer run lint` | On-demand |
| GitHub Actions (CI/CD) | `.github/workflows/code-quality.yml` | On push/PR |

## Skipping Workflow (NOT RECOMMENDED)

If absolutely necessary, commit messages with `[skip ci]` pattern will skip CI/CD:

```bash
git commit -m "docs: update README [skip ci]"
```

⚠️ **ONLY for documentation changes, not code changes!**

## Monitoring

Check workflow status:

1. GitHub repo → **Actions** tab
2. Find workflow by branch name
3. Click to see detailed logs

## Troubleshooting

### Workflow not triggering

**Check file paths** — workflow only runs if changes match paths:
```yaml
paths:
  - '**.php'
```

If you changed only `.txt` or `.md`, workflow won't trigger.

### Workflow times out

Default timeout: **6 hours**. If exceeded:
- Check for infinite loops
- Optimize Composer install
- Check `phpstan` configuration (level 5 is intensive)

### Composer lock file conflicts

If `composer.lock` causes issues:
```bash
composer install
git add composer.lock
git commit -m "deps: update composer.lock"
git push
```

## Team Workflow

1. **Developer** pushes feature branch
2. **Developer** opens PR to `main`
3. **GitHub Actions** runs automatically
4. **Status check** appears on PR:
   - ✅ All checks passed → Can merge
   - ❌ Checks failed → Fix locally, push again
5. **Reviewer** approves + merges when checks pass
6. **CI/CD runs again** on merge to main (optional extra verification)

## References

- Workflow file: [.github/workflows/code-quality.yml](.github/workflows/code-quality.yml)
- Git Hooks: [GIT-HOOKS-SETUP.md](GIT-HOOKS-SETUP.md)
- Coding Standards: [CODING-STANDARDS.md](CODING-STANDARDS.md)

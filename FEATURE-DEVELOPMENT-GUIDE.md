# Feature Development Guide

## Table of Contents

1. [Development Workflow](#development-workflow)
2. [Module Structure](#module-structure)
3. [Creating a New Feature](#creating-a-new-feature)
4. [Code Quality Standards](#code-quality-standards)
5. [Testing & Verification](#testing--verification)
6. [Deployment Checklist](#deployment-checklist)
7. [Common Patterns](#common-patterns)

---

## Development Workflow

### 1. Create Feature Branch

```bash
git checkout -b feature/my-feature-name
```

**Branch naming conventions:**
- Feature: `feature/user-auth`
- Bug fix: `bugfix/login-error`
- Hotfix: `hotfix/critical-bug`
- Docs: `docs/update-readme`

### 2. Implement Feature

Follow project structure and coding standards (see below).

### 3. Code Quality Checks

Before committing, run local checks:

```bash
# Check for violations
composer run lint

# Auto-fix violations
composer run lint-fix

# Type safety check
composer run analyze

# Format code
composer run format
```

**Pre-commit hook** will automatically run `phpcs` on staged files. If violations found, commit rejected.

### 4. Commit Changes

```bash
git add app/Controllers/MyController.php app/Views/my-feature/
git commit -m "feat: add new feature description"
```

**Commit message format:**
```
<type>: <short description>

<detailed explanation if needed>
```

**Types:**
- `feat`: New feature
- `fix`: Bug fix
- `docs`: Documentation changes
- `style`: Code style (formatting, semicolons)
- `refactor`: Code refactoring
- `perf`: Performance improvement
- `test`: Adding tests
- `chore`: Build, dependencies, tools

### 5. Push and Create Pull Request

```bash
git push origin feature/my-feature-name
```

Go to GitHub → Create PR to `main` or `develop`

### 6. GitHub Actions Runs Automatically

CI/CD pipeline checks:
- ✓ phpcs (PSR-12)
- ✓ phpstan (Type safety)
- ✓ php-cs-fixer (Formatting)

If any check fails → Fix locally → Push again → CI/CD re-runs

### 7. Code Review & Merge

Reviewer approves → Click "Merge" → Delete feature branch

---

## Module Structure

Standard directory structure for a new module:

```
app/
├── Controllers/
│   └── MyModuleController.php      ← Controller
├── Models/
│   └── MyModuleModel.php           ← Database Model
├── Views/
│   └── my-module/
│       ├── index.php               ← List view
│       ├── create.php              ← Create form
│       ├── edit.php                ← Edit form
│       ├── show.php                ← Detail view
│       └── form.php                ← Reusable form partial

public/
└── assets/
    └── js/
        └── modules/
            └── my-module.js        ← Module JavaScript
```

---

## Creating a New Feature

### Step 1: Database Schema (if needed)

Create migration file in `database/migrations/`:

```php
<?php
// database/migrations/001_create_my_table.php

class Migration001 {
    public function up(\PDO $pdo) {
        $pdo->exec("
            CREATE TABLE my_table (
                id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
                name VARCHAR(255) NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                deleted_at DATETIME NULL DEFAULT NULL,
                deleted_by INT UNSIGNED NULL DEFAULT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    }

    public function down(\PDO $pdo) {
        $pdo->exec("DROP TABLE IF EXISTS my_table");
    }
}
```

Run migration:
```bash
php public/migrate.php
```

### Step 2: Create Model

```php
<?php
// app/Models/MyModuleModel.php

namespace App\Models;

class MyModuleModel extends Model {
    protected string $table = 'my_table';
    protected array $fillable = ['name', 'description'];

    public function getAll(): array {
        $stmt = $this->pdo->prepare("
            SELECT * FROM {$this->table}
            WHERE deleted_at IS NULL
            ORDER BY created_at DESC
        ");
        $stmt->execute();
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function findById(int $id): ?array {
        $stmt = $this->pdo->prepare("
            SELECT * FROM {$this->table}
            WHERE id = :id AND deleted_at IS NULL
        ");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch(\PDO::FETCH_ASSOC) ?: null;
    }

    public function create(array $data): int {
        $stmt = $this->pdo->prepare("
            INSERT INTO {$this->table} (name, description)
            VALUES (:name, :description)
        ");
        $stmt->execute([
            ':name'        => $data['name'],
            ':description' => $data['description'] ?? null,
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function update(int $id, array $data): bool {
        $stmt = $this->pdo->prepare("
            UPDATE {$this->table}
            SET name = :name, description = :description, updated_at = NOW()
            WHERE id = :id AND deleted_at IS NULL
        ");
        return $stmt->execute([
            ':id'          => $id,
            ':name'        => $data['name'],
            ':description' => $data['description'] ?? null,
        ]);
    }

    public function delete(int $id, int $userId): bool {
        // Soft delete
        $stmt = $this->pdo->prepare("
            UPDATE {$this->table}
            SET deleted_at = NOW(), deleted_by = :user_id
            WHERE id = :id
        ");
        return $stmt->execute([':id' => $id, ':user_id' => $userId]);
    }

    public function restore(int $id): bool {
        $stmt = $this->pdo->prepare("
            UPDATE {$this->table}
            SET deleted_at = NULL, deleted_by = NULL
            WHERE id = :id
        ");
        return $stmt->execute([':id' => $id]);
    }
}
```

### Step 3: Create Controller

```php
<?php
// app/Controllers/MyModuleController.php

namespace App\Controllers;

use App\Models\MyModuleModel;

class MyModuleController extends Controller {
    private MyModuleModel $model;

    public function __construct() {
        $this->model = new MyModuleModel();
        // Optional: Add middleware
        $this->middleware('auth');
    }

    public function index() {
        $data = [
            'title'    => 'My Module',
            'modules'  => $this->model->getAll(),
            'scripts'  => ['my-module'], // Load JS module
        ];
        return $this->view('my-module/index', $data);
    }

    public function show($id) {
        $module = $this->model->findById($id);
        if (!$module) {
            return $this->json(['success' => false, 'message' => 'Not found'], 404);
        }
        return $this->json(['success' => true, 'data' => $module]);
    }

    public function create() {
        return $this->view('my-module/create', ['title' => 'Create Module']);
    }

    public function store() {
        $validated = $this->validate([
            'name'        => 'required|string|max:255',
            'description' => 'string|max:1000',
        ]);

        if (!$validated) {
            return $this->json(['success' => false, 'errors' => $this->errors], 422);
        }

        $id = $this->model->create([
            'name'        => $_POST['name'],
            'description' => $_POST['description'] ?? null,
        ]);

        return $this->json([
            'success' => true,
            'message' => 'Created successfully',
            'data'    => ['id' => $id],
        ]);
    }

    public function edit($id) {
        $module = $this->model->findById($id);
        if (!$module) {
            return $this->view('errors/404');
        }
        return $this->view('my-module/edit', [
            'title'  => 'Edit Module',
            'module' => $module,
        ]);
    }

    public function update($id) {
        $module = $this->model->findById($id);
        if (!$module) {
            return $this->json(['success' => false, 'message' => 'Not found'], 404);
        }

        $validated = $this->validate([
            'name'        => 'required|string|max:255',
            'description' => 'string|max:1000',
        ]);

        if (!$validated) {
            return $this->json(['success' => false, 'errors' => $this->errors], 422);
        }

        $this->model->update($id, [
            'name'        => $_POST['name'],
            'description' => $_POST['description'] ?? null,
        ]);

        return $this->json([
            'success' => true,
            'message' => 'Updated successfully',
        ]);
    }

    public function delete($id) {
        $module = $this->model->findById($id);
        if (!$module) {
            return $this->json(['success' => false, 'message' => 'Not found'], 404);
        }

        $this->model->delete($id, $_SESSION['user']['id']);

        return $this->json([
            'success' => true,
            'message' => 'Deleted successfully',
        ]);
    }
}
```

### Step 4: Create Views

```php
<?php
// app/Views/my-module/index.php
?>
<div class="container mt-4">
    <div class="row mb-3">
        <div class="col">
            <h2><?= htmlspecialchars($title) ?></h2>
        </div>
        <div class="col-auto">
            <a href="<?= url('/my-module/create') ?>" class="btn btn-primary">
                + Add New
            </a>
        </div>
    </div>

    <table class="table table-striped">
        <thead>
            <tr>
                <th>Name</th>
                <th>Description</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($modules as $module): ?>
                <tr>
                    <td><?= htmlspecialchars($module['name']) ?></td>
                    <td><?= htmlspecialchars($module['description'] ?? '') ?></td>
                    <td>
                        <a href="<?= url('/my-module/' . $module['id'] . '/edit') ?>"
                           class="btn btn-sm btn-warning">Edit</a>
                        <button class="btn btn-sm btn-danger btn-delete"
                                data-id="<?= (int)$module['id'] ?>"
                                data-name="<?= htmlspecialchars($module['name']) ?>">
                            Delete
                        </button>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
```

### Step 5: Create JavaScript Module

```js
// public/assets/js/modules/my-module.js

const MyModuleModule = {
    init() {
        this.bindEvents();
    },

    bindEvents() {
        document.addEventListener('click', (e) => {
            if (e.target.classList.contains('btn-delete')) {
                this.handleDelete(e.target);
            }
        });
    },

    async handleDelete(btn) {
        const id = btn.dataset.id;
        const name = btn.dataset.name;

        if (!confirm(`Delete "${name}"?`)) return;

        try {
            const res = await Api.post(`/api/my-module/${id}/delete`);
            if (res.success) {
                UI.toast('Deleted successfully', 'success');
                setTimeout(() => location.reload(), 1000);
            } else {
                UI.toast(res.message, 'error');
            }
        } catch (err) {
            UI.toast('Error deleting', 'error');
            console.error(err);
        }
    },
};

// Auto-initialize when DOM ready
document.addEventListener('DOMContentLoaded', () => MyModuleModule.init());
```

### Step 6: Add Routes

Routes are typically handled in `app/Router.php`:

```php
$router->get('/my-module', 'MyModuleController@index');
$router->get('/my-module/create', 'MyModuleController@create');
$router->post('/api/my-module/store', 'MyModuleController@store');
$router->get('/my-module/:id/edit', 'MyModuleController@edit');
$router->post('/api/my-module/:id/update', 'MyModuleController@update');
$router->post('/api/my-module/:id/delete', 'MyModuleController@delete');
```

---

## Code Quality Standards

### PSR-12 Compliance

All code must follow PSR-12 coding standard. Check with:

```bash
composer run lint
```

Auto-fix with:

```bash
composer run lint-fix
```

### Naming Conventions

| Item | Convention | Example |
|------|-----------|---------|
| Class | PascalCase | `UserController`, `SiswaModel` |
| Method | camelCase | `getAll()`, `findById()` |
| Variable | camelCase | `$userName`, `$isActive` |
| Constant | UPPER_SNAKE_CASE | `MAX_ATTEMPTS`, `DEFAULT_TIMEOUT` |
| File | PascalCase | `UserController.php` |
| Table | snake_case plural | `users`, `student_data` |
| Column | snake_case | `first_name`, `created_at` |
| CSS class | kebab-case | `.btn-primary`, `.card-header` |

### PHP DocBlocks

Every class, method, and property must have PHPDoc:

```php
/**
 * Get all students with pagination
 *
 * @param int $page Page number (default: 1)
 * @param int $limit Items per page (default: 10)
 * @return array List of students
 */
public function paginate(int $page = 1, int $limit = 10): array {
    // ...
}
```

### Security Requirements

**SQL Injection Prevention:**
```php
// ✓ CORRECT — Prepared statement
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id");
$stmt->execute([':id' => $id]);

// ✗ WRONG — String concatenation
$result = $pdo->query("SELECT * FROM users WHERE id = $id");
```

**XSS Prevention:**
```php
// ✓ CORRECT — Escape output
echo htmlspecialchars($user['name'], ENT_QUOTES, 'UTF-8');

// ✗ WRONG — Direct output
echo $user['name'];
```

**CSRF Prevention:**
```php
// ✓ CORRECT — Verify CSRF token
if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    http_response_code(403);
    exit('CSRF validation failed');
}
```

**Password Hashing:**
```php
// ✓ CORRECT — Use bcrypt
$hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
if (password_verify($input, $hash)) {
    // Password correct
}
```

---

## Testing & Verification

### Manual Testing Checklist

- [ ] Feature works as expected
- [ ] No console errors in browser
- [ ] No database errors in logs
- [ ] All edge cases handled (empty data, invalid input, permissions)
- [ ] Responsive on mobile/tablet
- [ ] Accessibility compliant (keyboard navigation, screen readers)

### Code Quality Verification

```bash
# Run all checks
composer run lint          # PSR-12 check
composer run lint-fix      # Auto-fix violations
composer run analyze       # Type safety
composer run format        # Code formatting
composer run format-check  # Check formatting
```

### Pre-deployment Checklist

- [ ] All composer commands pass
- [ ] All tests pass (if applicable)
- [ ] No console errors/warnings
- [ ] No database deprecation warnings
- [ ] Performance acceptable (no N+1 queries)
- [ ] Security review completed

---

## Deployment Checklist

Before merging to `main`:

### Code Quality
- [ ] Local tests pass: `composer run lint`
- [ ] Type safety passes: `composer run analyze`
- [ ] Formatting correct: `composer run format-check`
- [ ] GitHub Actions CI/CD passes (all green)

### Documentation
- [ ] README updated (if applicable)
- [ ] Code documented with PHPDoc
- [ ] Commit message clear and descriptive

### Database (if applicable)
- [ ] Migration file created and tested
- [ ] Rollback strategy documented
- [ ] Backup taken before deployment

### Security
- [ ] No SQL injection vulnerabilities
- [ ] No XSS vulnerabilities
- [ ] Passwords hashed (if applicable)
- [ ] CSRF tokens validated
- [ ] Input validated and sanitized

### Testing
- [ ] Manual testing completed
- [ ] Edge cases tested
- [ ] Error handling verified
- [ ] Performance acceptable

---

## Common Patterns

### API Response Format

All API endpoints return consistent JSON:

```json
{
  "success": true,
  "data": { ... },
  "message": "Operation successful"
}
```

```php
// Success response
return $this->json([
    'success' => true,
    'data'    => $data,
    'message' => 'Operation successful',
]);

// Error response
return $this->json([
    'success' => false,
    'message' => 'Operation failed',
    'errors'  => ['field' => 'error message'],
], 422);
```

### Form Validation

```php
$validated = $this->validate([
    'email'    => 'required|email|unique:users',
    'password' => 'required|min:8|confirmed',
    'name'     => 'required|string|max:255',
]);

if (!$validated) {
    return $this->json(['success' => false, 'errors' => $this->errors], 422);
}
```

### Modal Confirm Delete

```js
if (!confirm('Are you sure you want to delete?')) return;

const res = await Api.post(`/api/resource/${id}/delete`);
if (res.success) {
    UI.toast('Deleted successfully', 'success');
    setTimeout(() => location.reload(), 1000);
}
```

### Soft Delete Pattern

```php
// Always filter deleted records
"SELECT * FROM users WHERE deleted_at IS NULL"

// Soft delete
$stmt = $pdo->prepare("
    UPDATE users
    SET deleted_at = NOW(), deleted_by = :user_id
    WHERE id = :id
");

// Restore
$stmt = $pdo->prepare("
    UPDATE users
    SET deleted_at = NULL, deleted_by = NULL
    WHERE id = :id
");
```

---

## Quick Commands Reference

```bash
# Development
git checkout -b feature/my-feature          # Create branch
composer run lint                           # Check violations
composer run lint-fix                       # Fix violations
composer run analyze                        # Type checking
git commit -m "feat: description"           # Commit
git push origin feature/my-feature          # Push

# Before merge
git pull origin main                        # Update main
git merge main                              # Merge main into feature
composer run lint                           # Final check
# Create PR on GitHub

# After merge
git checkout main                           # Back to main
git pull origin main                        # Sync with remote
git branch -d feature/my-feature            # Delete local branch
```

---

## Need Help?

- **Coding Standards**: See [CODING-STANDARDS.md](CODING-STANDARDS.md)
- **Git Hooks**: See [GIT-HOOKS-SETUP.md](GIT-HOOKS-SETUP.md)
- **CI/CD**: See [GITHUB-ACTIONS-SETUP.md](GITHUB-ACTIONS-SETUP.md)
- **Project Structure**: See [README.md](README.md)


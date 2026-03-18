# 📋 CODING STANDARDS & CODE QUALITY

Dokumentasi lengkap tentang coding standards, tools linting, dan best practices untuk project **Sistem Manajemen Sekolah**.

---

## 📌 Overview

Proyek ini menggunakan:
- **PHP Pure** (tanpa framework eksternal)
- **Vanilla JavaScript** (ES6+, tanpa jQuery/Vue/React)
- **MVC Architecture** (manual implementation)

Untuk menjaga **code quality**, kami menggunakan 3 tools utama untuk **PHP**:
1. **PHP_CodeSniffer (phpcs)** — Detect coding standard violations
2. **PHPStan** — Static code analysis & type checking
3. **PHP-CS-Fixer** — Auto-fix violations

---

## 🛠️ Installation & Setup

### Prerequisites
- PHP 8.x
- Composer (tested with 2.8.12+)

### Install Code Quality Tools

```bash
# Update dependencies (PHP code quality tools)
composer update

# OR install only dev dependencies
composer install --dev
```

### Verify Installation

```bash
# List available commands
composer run

# Or run individual tools
vendor/bin/phpcs --version
vendor/bin/phpstan --version
vendor/bin/php-cs-fixer --version
```

---

## 📊 Available Commands

### Linting (Detect violations)

```bash
# Run phpcs (PHP_CodeSniffer) - PSR-12 standard
composer run lint

# With detailed output
composer run lint -- -v

# Check specific file
composer run lint -- app/Controllers/YourController.php
```

### Auto-fix violations

```bash
# Use phpcbf to fix violations automatically (from phpcs)
composer run lint-fix

# Dry-run (show what would be fixed without actual changes)
vendor/bin/phpcbf --standard=phpcs.xml --dry-run app/
```

### Code Format (PHP-CS-Fixer)

```bash
# Auto-format code
composer run format

# Dry-run (show what would be formatted)
composer run format-check
```

### Static Analysis (PHPStan)

```bash
# Run PHPStan analysis
composer run analyze

# With verbosity
vendor/bin/phpstan analyse --level=5 app/
```

---

## 🎯 Coding Standards

### 1. **PSR-12 Compliance** (via phpcs)

Project ini mengikuti **PSR-12 Extended Coding Style**:

#### Class Names
```php
// ✓ CORRECT — PascalCase
class UserController extends Controller { }
class SiswaModel extends Model { }

// ✗ WRONG
class user_controller { }
class siswa_model { }
```

#### Method Names
```php
// ✓ CORRECT — camelCase
public function getUserData() { }
public function validateEmail($email) { }

// ✗ WRONG
public function get_user_data() { }
public function ValidateEmail() { }
```

#### Property Names
```php
// ✓ CORRECT — camelCase
private $userData = [];
public $firstName = '';

// ✗ WRONG
private $user_data = [];
public $FirstName = '';
```

#### Constant Names
```php
// ✓ CORRECT — UPPERCASE
const CACHE_TTL = 3600;
define('MAX_UPLOAD_SIZE', 5242880);

// ✗ WRONG
const cache_ttl = 3600;
define('Max_Upload_Size', 5242880);
```

#### Indentation & Spacing
```php
// ✓ CORRECT — 4 spaces, proper spacing
class Example {
    private $data = [];

    public function getData(): array {
        return $this->data;
    }
}

// ✗ WRONG — 2 spaces, inconsistent
class Example{
private $data=[];
public function getData(){return $this->data;}
}
```

### 2. **Line Length**

```php
// ✓ RECOMMENDED — max 100 characters
$result = $this->model->findById($id);

// ⚠️ WARNING — 101-150 characters (allowed, but discouraged)
$user = $this->userModel->findByEmailAndStatus($email, 'active');

// ✗ ERROR — 150+ characters (not allowed)
$this->logger->logActivity($userId, 'login', $ipAddress, $userAgent, 'Successfully logged in from ' . $locationName);
```

### 3. **Documentation (PHPDoc)**

```php
// ✓ CORRECT — Full documentation
/**
 * Get user by ID
 *
 * @param int $id User ID
 * @return User|null User object or null if not found
 * @throws Exception If database error occurs
 */
public function getUserById(int $id): ?User {
    // ...
}

// ✗ WRONG — Missing documentation
public function getUserById($id) {
    // ...
}
```

### 4. **Type Declarations**

```php
// ✓ CORRECT — Type hints in method signatures
public function getStatus(int $id): string { }
private function validateEmail(string $email): bool { }

// ✓ CORRECT — Type hints for properties
private int $userId = 0;
private array $data = [];
private ?string $email = null;

// ⚠️ ACCEPTABLE — Without return type for legacy reasons
public function getData() {
    return $data;
}
```

### 5. **Array Syntax**

```php
// ✓ CORRECT — Short array syntax
$data = [];
$items = [1, 2, 3];
$user = ['name' => 'John', 'email' => 'john@example.com'];

// ✗ WRONG — Long array syntax
$data = array();
$items = array(1, 2, 3);
```

### 6. **Variable Naming from Copilot-Rules.md**

Dari aturan proyek (`.github/copilot-instructions.md`):

| Jenis | Konvensi | Contoh |
|---|---|---|
| Class PHP | PascalCase | `SiswaController`, `UserModel` |
| Method PHP | camelCase | `getAll()`, `findById()` |
| File PHP | PascalCase | `SiswaController.php` |
| CSS class | kebab-case | `.btn-primary`, `.card-siswa` |
| Tabel DB | snake_case plural | `siswa`, `nilai_siswa` |
| Kolom DB | snake_case | `nama_lengkap`, `tanggal_lahir` |
| Route URL | kebab-case | `/data-siswa`, `/input-nilai` |

---

## 🔍 Static Analysis (PHPStan)

PHPStan mendeteksi:

### Type Errors
```php
// ✓ CORRECT
$count = count([1, 2, 3]);  // int

// ✗ WRONG — detected by PHPStan
$result = 5 + "hello";  // String cannot be added to int
```

### Undefined Variables/Methods
```php
// ✓ CORRECT
$data = $this->model->getData();

// ✗ WRONG — detected by PHPStan
echo $undefined_var;  // Undefined variable
$this->model->nonexistentMethod();  // Method doesn't exist
```

### Null Safety
```php
// ✓ CORRECT
$user = $this->getUser(1);
if ($user !== null) {
    echo $user->name;  // Safe access
}

// ✗ WRONG — detected by PHPStan
$user = $this->getUser(1);
echo $user->name;  // Possible null access
```

---

## 🚀 Best Practices

### 1. **Always Run Linters Before Commit**

```bash
# Run all checks before committing
composer run lint
composer run analyze
composer run format-check

# If any issues, auto-fix them
composer run lint-fix
composer run format
```

### 2. **Configuration Files Location**

```
project-root/
├── phpcs.xml              ← PHPCS configuration
├── .php-cs-fixer.php      ← PHP-CS-Fixer configuration
├── phpstan.neon           ← PHPStan configuration
├── .gitignore
├── composer.json
└── ...
```

### 3. **Excluded Paths**

Paths berikut **tidak di-scan** oleh linter:
- `vendor/` — Third-party dependencies
- `storage/` — Generated files, cache
- `public/setup/` — Setup scripts

### 4. **Custom Rules in Configuration**

#### phpcs.xml
- **PSR-12 Standard** — Main coding style
- **Line length**: warn at 100, error at 150 characters
- **Documentation**: PHPDoc required for classes/methods
- **Spacing**: Proper spacing around operators

#### .php-cs-fixer.php
- **Auto-fix rules**: 100+ automatic fixes
- **Includes**: PSR-12, single quotes, short array syntax, type declarations
- **Strict types**: Enforces type safety

#### phpstan.neon
- **Level**: 5 (maximum strictness)
- **Checks**: Type hints, undefined variables, null safety
- **Ignores**: Dynamic properties in Models, session variables in Views

---

## 📝 Workflow Example

### Scenario: Menambah method baru

```php
// 1. Write code
class SiswaModel extends Model {
    // ✗ Without proper style
    public function getallsiswa() {
        // ...
    }
}

// 2. Run linting
composer run lint
// Output:
// ERROR: Method name must be camelCase (getallsiswa → getAllSiswa)

// 3. Auto-fix
composer run lint-fix
composer run format

// 4. Verify fixed
composer run lint
// Output: ✓ No errors

// 5. Run static analysis
composer run analyze
// Output: ✓ All checks passed

// 6. Commit
git add .
git commit -m "feat: add getAllSiswa method to SiswaModel"
```

---

## 🔧 Troubleshooting

### Issue: phpcs not found
```bash
# Solution: Install composer dependencies
composer install --dev
```

### Issue: PHPStan reports false positives
```bash
# Check phpstan.neon for exceptions
# Add to ignoreErrors if needed (use sparingly!)
```

### Issue: Some files cannot be formatted by PHP-CS-Fixer
```bash
# Check file is readable/writable
# Check file is excluded in .php-cs-fixer.php (if intentional)
```

---

## 📚 References

- **PSR-12**: https://www.php-fig.org/psr/psr-12/
- **PHP_CodeSniffer**: https://github.com/squizlabs/PHP_CodeSniffer
- **PHPStan**: https://phpstan.org/
- **PHP-CS-Fixer**: https://cs.symfony.com/
- **Copilot Rules**: `.github/copilot-instructions.md`

---

## 🎓 Team Guidelines

### Before Push to Repository

1. **Run all checks locally:**
   ```bash
   composer run lint
   composer run analyze
   composer run format-check
   ```

2. **Auto-fix issues:**
   ```bash
   composer run lint-fix
   composer run format
   ```

3. **Re-check before commit:**
   ```bash
   composer run lint
   composer run analyze
   ```

4. **Commit message format:**
   ```
   type(scope): short description

   Detailed explanation if needed
   
   - Related issue #123
   ```

### Code Review Checklist

- [ ] Code passes `composer run lint`
- [ ] Code passes `composer run analyze`
- [ ] Code follows naming conventions
- [ ] All methods have PHPDoc
- [ ] Types are declared (where applicable)
- [ ] No hardcoded values (use constants)
- [ ] No TODO/FIXME comments (unless tracked in issue)

---

**Last Updated**: March 18, 2026  
**Maintained By**: Development Team

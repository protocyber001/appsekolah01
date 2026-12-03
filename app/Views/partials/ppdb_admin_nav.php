<?php
/**
 * Partial: PPDB Admin Navigation Bar
 * Include di atas setiap halaman admin PPDB untuk akses cepat tanpa scroll sidebar.
 *
 * Usage: <?php include APP_PATH . '/Views/partials/ppdb_admin_nav.php'; ?>
 *
 * Variabel yang dibaca dari scope pemanggil (semua opsional):
 *   $currentUri  — URI saat ini, fallback ke $_SERVER['REQUEST_URI']
 */

include APP_PATH . '/Views/partials/ppdb_access_state.php';

$_ppdbNavRole = $_ppdbAccessRole;
$_ppdbNavUri = $currentUri ?? parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
$_ppdbNavGuruNonPanitia = $_ppdbAccessIsGuruNonPanitia;

// Helper: apakah URI saat ini cocok (aktif)?
$_ppdbNavActive = function (string $prefix) use ($_ppdbNavUri): bool {
    return str_starts_with($_ppdbNavUri, $prefix);
};

$_ppdbNavItems = [
    [
        'label' => 'Dashboard',
        'icon' => 'fas fa-chart-pie',
        'url' => url('/admin/ppdb/dashboard'),
        'prefix' => '/admin/ppdb/dashboard',
        'roles' => ['admin', 'panitia_ppdb', 'guru'],
    ],
    [
        'label' => 'Data Pendaftar',
        'icon' => 'fas fa-users',
        'url' => url('/admin/ppdb/calon-siswa'),
        'prefix' => '/admin/ppdb/calon-siswa',
        'roles' => ['admin', 'panitia_ppdb', 'guru'],
        'panitia_only' => true,
    ],
    [
        'label' => 'Periode Seleksi',
        'icon' => 'fas fa-calendar-alt',
        'url' => url('/admin/ppdb/seleksi'),
        'prefix' => '/admin/ppdb/seleksi',
        'roles' => ['admin', 'panitia_ppdb'],
    ],
    [
        'label' => 'Input Nilai',
        'icon' => 'fas fa-clipboard-check',
        'url' => url('/admin/ppdb/nilai'),
        'prefix' => '/admin/ppdb/nilai',
        'roles' => ['admin', 'panitia_ppdb', 'guru'],
        'panitia_only' => true,
    ],
    [
        'label' => 'Nilai Prestasi',
        'icon' => 'fas fa-award',
        'url' => url('/admin/ppdb/prestasi'),
        'prefix' => '/admin/ppdb/prestasi',
        'roles' => ['admin', 'panitia_ppdb', 'guru'],
        'panitia_only' => true,
    ],
    [
        'label' => 'Panitia PPDB',
        'icon' => 'fas fa-user-shield',
        'url' => url('/admin/ppdb/panitia'),
        'prefix' => '/admin/ppdb/panitia',
        'roles' => ['admin'],
    ],
    [
        'label' => 'Backup',
        'icon' => 'fas fa-box-archive',
        'url' => url('/admin/ppdb/backup'),
        'prefix' => '/admin/ppdb/backup',
        'roles' => ['admin'],
    ],
];
?>

<nav class="ppdb-admin-nav mb-4">
    <div class="ppdb-admin-nav-inner py-2 px-3 bg-white rounded-3 border shadow-sm">
        <span class="ppdb-admin-nav-title text-muted small fw-semibold text-uppercase">
            <i class="fas fa-school me-1"></i> PPDB:
        </span>

        <div class="ppdb-admin-nav-links">
            <?php foreach ($_ppdbNavItems as $_item):
                if (!in_array($_ppdbNavRole, $_item['roles'])) {
                    continue;
                }
                $_active = $_ppdbNavActive($_item['prefix']);
                $_lockedForGuru = $_ppdbNavGuruNonPanitia && (bool) ($_item['panitia_only'] ?? false);
                $_href = $_lockedForGuru ? '#' : $_item['url'];
                ?>
            <a href="<?= htmlspecialchars($_href); ?>"
               class="btn btn-sm <?= $_lockedForGuru ? 'btn-outline-secondary disabled' : ($_active ? 'btn-primary' : 'btn-outline-secondary'); ?>"
               <?= $_lockedForGuru ? 'aria-disabled="true" tabindex="-1"' : ''; ?>
                  title="<?= $_lockedForGuru ? $_ppdbAccessLockTitle : ''; ?>">
                <i class="<?= $_lockedForGuru ? 'fas fa-lock me-1' : ($_item['icon'] . ' me-1'); ?>"></i>
                <?= htmlspecialchars($_item['label']); ?>
                <?php if ($_lockedForGuru): ?>
                    <span class="badge bg-warning text-dark ms-1">Panitia</span>
                <?php endif; ?>
            </a>
            <?php endforeach; ?>
        </div>

        <?php if ($_ppdbNavGuruNonPanitia): ?>
        <span class="badge bg-warning text-dark ppdb-admin-nav-info">
            <i class="fas fa-info-circle me-1"></i>
            <?= htmlspecialchars($_ppdbAccessInfoText, ENT_QUOTES, 'UTF-8'); ?>
        </span>
        <?php endif; ?>
    </div>
</nav>

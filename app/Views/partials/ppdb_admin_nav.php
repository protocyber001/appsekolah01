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

$_ppdbNavRole = $_SESSION['user']['role'] ?? '';
$_ppdbNavUri  = $currentUri ?? parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);

// Helper: apakah URI saat ini cocok (aktif)?
$_ppdbNavActive = function (string $prefix) use ($_ppdbNavUri): bool {
    return str_starts_with($_ppdbNavUri, $prefix);
};

$_ppdbNavItems = [
    [
        'label'  => 'Dashboard',
        'icon'   => 'fas fa-chart-pie',
        'url'    => url('/admin/ppdb/dashboard'),
        'prefix' => '/admin/ppdb/dashboard',
        'roles'  => ['admin', 'panitia_ppdb', 'guru'],
    ],
    [
        'label'  => 'Data Pendaftar',
        'icon'   => 'fas fa-users',
        'url'    => url('/admin/ppdb/calon-siswa'),
        'prefix' => '/admin/ppdb/calon-siswa',
        'roles'  => ['admin', 'panitia_ppdb'],
    ],
    [
        'label'  => 'Periode Seleksi',
        'icon'   => 'fas fa-calendar-alt',
        'url'    => url('/admin/ppdb/seleksi'),
        'prefix' => '/admin/ppdb/seleksi',
        'roles'  => ['admin', 'panitia_ppdb'],
    ],
    [
        'label'  => 'Panitia PPDB',
        'icon'   => 'fas fa-user-shield',
        'url'    => url('/admin/ppdb/panitia'),
        'prefix' => '/admin/ppdb/panitia',
        'roles'  => ['admin'],
    ],
];
?>

<nav class="ppdb-admin-nav mb-4">
    <div class="d-flex flex-wrap gap-2 align-items-center py-2 px-3 bg-white rounded-3 border shadow-sm">
        <span class="text-muted small fw-semibold me-1 text-uppercase" style="letter-spacing:.05em;">
            <i class="fas fa-school me-1"></i> PPDB:
        </span>
        <?php foreach ($_ppdbNavItems as $_item):
            if (!in_array($_ppdbNavRole, $_item['roles'])) continue;
            $_active = $_ppdbNavActive($_item['prefix']);
        ?>
        <a href="<?= htmlspecialchars($_item['url']) ?>"
           class="btn btn-sm <?= $_active ? 'btn-primary' : 'btn-outline-secondary' ?>">
            <i class="<?= $_item['icon'] ?> me-1"></i>
            <?= htmlspecialchars($_item['label']) ?>
        </a>
        <?php endforeach; ?>
    </div>
</nav>

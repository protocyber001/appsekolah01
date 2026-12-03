<?php
/**
 * View: Admin List Calon Siswa PPDB
 * Path: app/Views/ppdb/admin-list-calon.php
 *
 * Display list of all PPDB applicants with filters
 */
$userRole = $_SESSION['user']['role'] ?? '';
$ppdbRole = $_SESSION['user']['ppdb_role'] ?? '';
$canManageCalon = in_array($userRole, ['admin', 'panitia_ppdb'], true) || $ppdbRole === 'panitia_ppdb';
$isAdminPpdb = (bool) ($isAdminPpdb ?? false);
$hasActiveCopyFilter
    = trim((string) ($status ?? '')) !== ''
    || trim((string) ($search ?? '')) !== ''
    || trim((string) ($berkasFilter ?? '')) !== ''
    || trim((string) ($emailFilter ?? '')) !== ''
    || trim((string) ($loginFilter ?? '')) !== ''
    || (int) ($seleksiId ?? 0) > 0;
?>

<div class="container-fluid mt-4">
    <?php include APP_PATH . '/Views/partials/ppdb_admin_nav.php'; ?>

    <!-- Header -->
    <div class="row mb-4">
        <div class="col-md-8">
            <h2 class="page-title mb-0">
                <i class="fas fa-users"></i> Data Pendaftar PPDB
            </h2>
            <p class="text-muted mt-2">Total: <strong><?= number_format($total); ?></strong> pendaftar</p>
            <?php if ($userRole === 'panitia_ppdb' || $ppdbRole === 'panitia_ppdb'): ?>
                <span class="badge bg-info text-dark">Mode Panitia: dapat Lihat Data dan Edit Data</span>
            <?php elseif ($userRole === 'guru'): ?>
                <span class="badge bg-secondary">Mode Guru: akses baca data pendaftar</span>
            <?php elseif ($userRole === 'admin'): ?>
                <span class="badge bg-primary">Mode Admin: akses penuh data pendaftar</span>
            <?php endif; ?>
        </div>
        <div class="col-md-4 text-md-end">
            <a href="<?= htmlspecialchars(url('/admin/ppdb/calon-siswa') . '?reset=1', ENT_QUOTES, 'UTF-8'); ?>" class="btn btn-sm btn-outline-secondary">
                <i class="fas fa-redo"></i> Reset Filter
            </a>
        </div>
        <?php if (!empty($berkasFilter ?? '')): ?>
        <div class="col-12 mt-2">
            <span class="badge bg-info text-dark">
                Filter Berkas Aktif:
                <?= htmlspecialchars(($berkasFilter ?? '') === 'incomplete' ? 'Berkas Belum Lengkap' : 'Berkas Lengkap & Belum Terverifikasi'); ?>
            </span>
        </div>
        <?php endif; ?>
        <?php if (($emailFilter ?? '') === 'unverified'): ?>
        <div class="col-12 mt-2">
            <span class="badge bg-warning text-dark">Filter Email Aktif: Belum Terverifikasi</span>
        </div>
        <?php endif; ?>
        <?php if (($loginFilter ?? '') === 'never_login'): ?>
        <div class="col-12 mt-2">
            <span class="badge bg-secondary">Filter Login Aktif: Belum Pernah Login</span>
        </div>
        <?php endif; ?>
    </div>

    <!-- Card Filter -->
    <div class="card card-filter ppdb-calon-filter mb-4" id="ppdbCalonFilterCard" data-login-as-base="<?= htmlspecialchars(url('/admin/ppdb/calon-siswa'), ENT_QUOTES, 'UTF-8'); ?>" data-has-active-copy-filter="<?= $hasActiveCopyFilter ? '1' : '0'; ?>">
        <div class="card-body">
            <form method="GET" action="<?= htmlspecialchars(url('/admin/ppdb/calon-siswa'), ENT_QUOTES, 'UTF-8'); ?>" class="row g-3 align-items-end ppdb-calon-filter-form">
                <input type="hidden" name="berkas_filter" value="<?= htmlspecialchars($berkasFilter ?? ''); ?>">
                <!-- Status Filter -->
                <div class="col-12 col-md-6 col-lg-4 ppdb-filter-item ppdb-filter-item--status">
                    <label for="status" class="form-label">Status</label>
                    <select name="status" id="status" class="form-select">
                        <option value="">Semua Status</option>
                        <?php foreach ($statusOptions ?? [] as $key => $label): ?>
                            <option value="<?= htmlspecialchars($key); ?>" <?= $status === $key ? 'selected' : ''; ?>>
                                <?= htmlspecialchars($label); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Periode Seleksi Filter -->
                <div class="col-12 col-md-6 col-lg-4 ppdb-filter-item ppdb-filter-item--seleksi">
                    <label for="seleksi_id" class="form-label">
                        <span class="d-none d-sm-inline">Periode Seleksi</span>
                        <span class="d-sm-none">Periode</span>
                    </label>
                    <select name="seleksi_id" id="seleksi_id" class="form-select">
                        <?php if ($isAdminPpdb): ?>
                            <option value="">Semua Periode</option>
                        <?php endif; ?>
                        <?php foreach ($seleksiList ?? [] as $sel): ?>
                            <option value="<?= (int) $sel['id']; ?>" <?= ($seleksiId ?? 0) === (int) $sel['id'] ? 'selected' : ''; ?>>
                                <?= htmlspecialchars($sel['nama'] ?? ''); ?>
                                (<?= date('d M Y', strtotime($sel['tanggal_mulai'])); ?> – <?= date('d M Y', strtotime($sel['tanggal_selesai'])); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (!$isAdminPpdb): ?>
                        <small class="text-muted">Mode panitia: akses dibatasi periode aktif (dengan masa transisi sampai sebelum periode berikut dimulai).</small>
                    <?php endif; ?>
                </div>

                <!-- Search -->
                <div class="col-12 col-md-12 col-lg-4 ppdb-filter-item ppdb-filter-item--search">
                    <label for="search" class="form-label">
                        <span class="d-none d-sm-inline">Cari (Nama/Email/HP)</span>
                        <span class="d-sm-none">Cari Data</span>
                    </label>
                    <input type="text" name="search" id="search" class="form-control"
                              placeholder="Nama, email, atau HP"
                           value="<?= htmlspecialchars($search ?? ''); ?>">
                </div>

                <!-- Email Filter -->
                <div class="col-12 col-md-6 col-lg-3 ppdb-filter-item ppdb-filter-item--email">
                    <label for="email_filter" class="form-label">Email</label>
                    <select name="email_filter" id="email_filter" class="form-select">
                        <option value="">Semua</option>
                        <option value="unverified" <?= ($emailFilter ?? '') === 'unverified' ? 'selected' : ''; ?>>Belum Terverifikasi</option>
                    </select>
                </div>

                <!-- Login Filter -->
                <div class="col-12 col-md-6 col-lg-3 ppdb-filter-item ppdb-filter-item--login">
                    <label for="login_filter" class="form-label">Login</label>
                    <select name="login_filter" id="login_filter" class="form-select">
                        <option value="">Semua</option>
                        <option value="never_login" <?= ($loginFilter ?? '') === 'never_login' ? 'selected' : ''; ?>>Belum Pernah Login</option>
                    </select>
                </div>

                <!-- Spacer desktop -->
                <div class="d-none d-lg-block col-lg-3 ppdb-calon-filter-spacer ppdb-filter-item ppdb-filter-item--spacer"></div>

                <!-- Action Buttons -->
                <div class="col-12 col-md-6 col-lg-3 ppdb-filter-item ppdb-filter-item--submit">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-search"></i> Terapkan Filter
                    </button>
                </div>

                <div class="col-12 col-md-6 col-lg-3 ppdb-filter-item ppdb-filter-item--reset">
                    <a href="<?= htmlspecialchars(url('/admin/ppdb/calon-siswa') . '?reset=1', ENT_QUOTES, 'UTF-8'); ?>" class="btn btn-outline-secondary w-100">
                        <i class="fas fa-redo"></i> Reset Filter
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Table -->
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 50px;">No</th>
                        <th>Nama Lengkap</th>
                        <th>Email</th>
                        <th>No. HP</th>
                        <th>L/P</th>
                        <th>Usia</th>
                        <th>Periode Seleksi</th>
                        <th>Status</th>
                        <th>Email Terverifikasi</th>
                        <th style="width: 100px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($calon)): ?>
                        <tr>
                            <td colspan="11" class="text-center py-4">
                                <i class="fas fa-inbox fa-2x text-muted mb-2"></i>
                                <p class="text-muted">Tidak ada data pendaftar</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php $no = (($page - 1) * $limit) + 1; ?>
                        <?php foreach ($calon as $c): ?>
                            <tr>
                                <td><?= $no++; ?></td>
                                <td>
                                    <button type="button"
                                            class="btn btn-link p-0 align-baseline text-start text-decoration-none js-copy-value"
                                            data-copy-value="<?= htmlspecialchars($c['nama_lengkap'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                            data-copy-label="Nama lengkap"
                                            title="Klik untuk copy nama lengkap">
                                        <strong><?= htmlspecialchars($c['nama_lengkap'] ?? ''); ?></strong>
                                        <i class="far fa-copy ms-1 text-muted" aria-hidden="true"></i>
                                    </button>
                                    <br>
                                    <small class="text-muted">ID: <?= (int) $c['id']; ?></small>
                                </td>
                                <td>
                                    <a href="#"
                                       class="js-copy-value"
                                       data-copy-value="<?= htmlspecialchars($c['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                       data-copy-label="Email"
                                       title="Klik untuk copy email"
                                       aria-label="Copy email">
                                        <?= htmlspecialchars($c['email'] ?? ''); ?>
                                        <i class="far fa-copy ms-1 text-muted" aria-hidden="true"></i>
                                    </a>
                                </td>
                                <td>
                                    <?php $nomorHp = trim((string) ($c['no_hp'] ?? '')); ?>
                                    <?php if ($nomorHp !== '' && $nomorHp !== '-'): ?>
                                        <button type="button"
                                                class="btn btn-link p-0 align-baseline text-start text-decoration-none js-copy-value"
                                                data-copy-value="<?= htmlspecialchars($nomorHp, ENT_QUOTES, 'UTF-8'); ?>"
                                                data-copy-label="No. HP"
                                                title="Klik untuk copy nomor HP">
                                            <?= htmlspecialchars($nomorHp); ?>
                                            <i class="far fa-copy ms-1 text-muted" aria-hidden="true"></i>
                                        </button>
                                    <?php else: ?>
                                        <?= htmlspecialchars($c['no_hp'] ?? '-'); ?>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <?php
                                    $jk = $c['jenis_kelamin'] ?? '';
                            if ($jk === 'L') {
                                echo '<span class="badge bg-primary"><i class="fas fa-mars"></i> L</span>';
                            } elseif ($jk === 'P') {
                                echo '<span class="badge bg-danger"><i class="fas fa-venus"></i> P</span>';
                            } else {
                                echo '<span class="text-muted">-</span>';
                            }
                            ?>
                                </td>
                                <td class="text-center">
                                    <?php
                            if (!empty($c['tanggal_lahir'])) {
                                $lahir = new DateTime($c['tanggal_lahir']);
                                $sekarang = new DateTime();
                                echo $lahir->diff($sekarang)->y . ' th';
                            } else {
                                echo '-';
                            }
                            ?>
                                </td>
                                <td>
                                    <?php if (!empty($c['seleksi_nama'])): ?>
                                        <a href="<?= url('/admin/ppdb/seleksi/' . (int) $c['seleksi_id'] . '/calon'); ?>"
                                           class="badge bg-info text-decoration-none"
                                           title="Lihat daftar calon gelombang ini">
                                            <?= htmlspecialchars($c['seleksi_nama']); ?>
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted small">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php
                            $statusColor = match($c['status'] ?? '') {
                                'draft' => 'warning',
                                'lengkap' => 'info',
                                'seleksi' => 'primary',
                                'diterima' => 'success',
                                'ditolak' => 'danger',
                                'aktif' => 'success',
                                default => 'secondary'
                            };
                            $statusLabel = $statusOptions[$c['status'] ?? ''] ?? ucfirst($c['status'] ?? '');
                            ?>
                                    <span class="badge bg-<?= $statusColor; ?>">
                                        <?= htmlspecialchars($statusLabel); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if (!empty($c['email_verified_at'])): ?>
                                        <span class="badge bg-success">
                                            <i class="fas fa-check-circle"></i> Ya
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-warning">
                                            <i class="fas fa-clock"></i> Belum
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm" role="group">
                                        <?php if ($canManageCalon): ?>
                                            <a href="/admin/ppdb/calon-siswa/<?= (int) $c['id']; ?>" 
                                               class="btn btn-outline-primary" title="Lihat Detail">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="/admin/ppdb/calon-siswa/<?= (int) $c['id']; ?>/edit" 
                                               class="btn btn-outline-warning" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                        <?php endif; ?>
                                        <?php if (($_SESSION['user']['role'] ?? '') === 'admin'): ?>
                                        <button type="button"
                                                class="btn btn-outline-info btn-login-as"
                                                title="Login Sebagai Calon Ini"
                                                data-id="<?= (int) $c['id']; ?>"
                                                data-nama="<?= htmlspecialchars($c['nama_lengkap'] ?? '', ENT_QUOTES); ?>">
                                            <i class="fas fa-sign-in-alt"></i>
                                        </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Pagination -->
    <?php
    if (($totalPages ?? 0) > 1):
        ?>
    <nav aria-label="Page navigation" class="mt-4">
        <?php
            $paginBase = http_build_query(array_filter([
                'status' => $status,
                'seleksi_id' => $seleksiId ?? '',
                'search' => $search,
                'berkas_filter' => $berkasFilter ?? '',
                'email_filter' => $emailFilter ?? '',
                'login_filter' => $loginFilter ?? '',
            ]));
        $paginUrl = fn (int $p) => '/admin/ppdb/calon-siswa?page=' . $p . ($paginBase ? '&' . $paginBase : '');
        ?>
        <ul class="pagination justify-content-center">
            <!-- Previous -->
            <li class="page-item <?= $page <= 1 ? 'disabled' : ''; ?>">
                <a class="page-link" href="<?= $paginUrl(max(1, $page - 1)); ?>">
                    <i class="fas fa-chevron-left"></i> Sebelumnya
                </a>
            </li>

            <!-- Page Numbers -->
            <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                <li class="page-item <?= $i === $page ? 'active' : ''; ?>">
                    <a class="page-link" href="<?= $paginUrl($i); ?>"><?= $i; ?></a>
                </li>
            <?php endfor; ?>

            <!-- Next -->
            <li class="page-item <?= $page >= $totalPages ? 'disabled' : ''; ?>">
                <a class="page-link" href="<?= $paginUrl(min($totalPages, $page + 1)); ?>">
                    Selanjutnya <i class="fas fa-chevron-right"></i>
                </a>
            </li>
        </ul>
    </nav>
    <?php endif; ?>
</div>

<!-- Hidden form untuk Login As (POST dengan CSRF) -->
<form id="formLoginAs" method="POST" action="" class="d-none">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES); ?>">
</form>

<!-- Modal Konfirmasi Login As -->
<div class="modal fade" id="modalLoginAs" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title"><i class="fas fa-sign-in-alt me-2"></i>Login Sebagai Calon Siswa</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Anda akan masuk sebagai:</p>
                <p class="fw-bold fs-5" id="modalCalonNama"></p>
                <div class="alert alert-warning mb-0">
                    <i class="fas fa-exclamation-triangle me-1"></i>
                    Sesi admin Anda akan tersimpan. Kembali ke admin dengan logout dari akun calon.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-info" id="btnConfirmLoginAs">
                    <i class="fas fa-sign-in-alt me-1"></i> Login Sekarang
                </button>
            </div>
        </div>
    </div>
</div>

<?php
/**
 * View: Admin List Calon Siswa PPDB
 * Path: app/Views/ppdb/admin-list-calon.php
 * 
 * Display list of all PPDB applicants with filters
 */
?>

<div class="container-fluid mt-4">
    <?php include APP_PATH . '/Views/partials/ppdb_admin_nav.php'; ?>

    <!-- Header -->
    <div class="row mb-4">
        <div class="col-md-8">
            <h2 class="page-title mb-0">
                <i class="fas fa-users"></i> Data Pendaftar PPDB
            </h2>
            <p class="text-muted mt-2">Total: <strong><?= number_format($total) ?></strong> pendaftar</p>
        </div>
        <div class="col-md-4 text-md-end">
            <a href="/admin/ppdb/calon-siswa" class="btn btn-sm btn-outline-secondary">
                <i class="fas fa-redo"></i> Reset Filter
            </a>
        </div>
    </div>

    <!-- Card Filter -->
    <div class="card card-filter mb-4">
        <div class="card-body">
            <form method="GET" action="/admin/ppdb/calon-siswa" class="row g-3">
                <!-- Status Filter -->
                <div class="col-md-2">
                    <label for="status" class="form-label">Status</label>
                    <select name="status" id="status" class="form-select">
                        <option value="">Semua Status</option>
                        <?php foreach ($statusOptions ?? [] as $key => $label): ?>
                            <option value="<?= htmlspecialchars($key) ?>" <?= $status === $key ? 'selected' : '' ?>>
                                <?= htmlspecialchars($label) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Tahun Ajaran Filter -->
                <div class="col-md-2">
                    <label for="tahun_ajaran_id" class="form-label">Tahun Ajaran</label>
                    <select name="tahun_ajaran_id" id="tahun_ajaran_id" class="form-select">
                        <option value="">Semua Tahun</option>
                        <?php foreach ($tahunAjaranList ?? [] as $ta): ?>
                            <option value="<?= (int)$ta['id'] ?>" <?= $tahunAjaranId === (int)$ta['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($ta['tahun'] ?? '') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Periode Seleksi Filter -->
                <div class="col-md-3">
                    <label for="seleksi_id" class="form-label">Periode Seleksi</label>
                    <select name="seleksi_id" id="seleksi_id" class="form-select">
                        <option value="">Semua Periode</option>
                        <?php foreach ($seleksiList ?? [] as $sel): ?>
                            <option value="<?= (int)$sel['id'] ?>" <?= ($seleksiId ?? 0) === (int)$sel['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($sel['nama'] ?? '') ?>
                                (<?= date('d M Y', strtotime($sel['tanggal_mulai'])) ?> – <?= date('d M Y', strtotime($sel['tanggal_selesai'])) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Search -->
                <div class="col-md-3">
                    <label for="search" class="form-label">Cari (Nama/Email/HP)</label>
                    <input type="text" name="search" id="search" class="form-control" 
                           placeholder="Masukkan nama, email, atau nomor HP..." 
                           value="<?= htmlspecialchars($search ?? '') ?>">
                </div>

                <!-- Button -->
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-search"></i> Cari
                    </button>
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
                                <td><?= $no++ ?></td>
                                <td>
                                    <strong><?= htmlspecialchars($c['nama_lengkap'] ?? '') ?></strong>
                                    <br>
                                    <small class="text-muted">ID: <?= (int)$c['id'] ?></small>
                                </td>
                                <td>
                                    <a href="mailto:<?= htmlspecialchars($c['email'] ?? '') ?>">
                                        <?= htmlspecialchars($c['email'] ?? '') ?>
                                    </a>
                                </td>
                                <td><?= htmlspecialchars($c['no_hp'] ?? '-') ?></td>
                                <td class="text-center">
                                    <?php
                                    $jk = $c['jenis_kelamin'] ?? '';
                                    if ($jk === 'L') echo '<span class="badge bg-primary"><i class="fas fa-mars"></i> L</span>';
                                    elseif ($jk === 'P') echo '<span class="badge bg-danger"><i class="fas fa-venus"></i> P</span>';
                                    else echo '<span class="text-muted">-</span>';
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
                                        <a href="<?= url('/admin/ppdb/seleksi/' . (int)$c['seleksi_id'] . '/calon') ?>"
                                           class="badge bg-info text-decoration-none"
                                           title="Lihat daftar calon gelombang ini">
                                            <?= htmlspecialchars($c['seleksi_nama']) ?>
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
                                    <span class="badge bg-<?= $statusColor ?>">
                                        <?= htmlspecialchars($statusLabel) ?>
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
                                        <a href="/admin/ppdb/calon-siswa/<?= (int)$c['id'] ?>" 
                                           class="btn btn-outline-primary" title="Lihat Detail">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="/admin/ppdb/calon-siswa/<?= (int)$c['id'] ?>/edit" 
                                           class="btn btn-outline-warning" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <?php if (($_SESSION['user']['role'] ?? '') === 'admin'): ?>
                                        <button type="button"
                                                class="btn btn-outline-info btn-login-as"
                                                title="Login Sebagai Calon Ini"
                                                data-id="<?= (int)$c['id'] ?>"
                                                data-nama="<?= htmlspecialchars($c['nama_lengkap'] ?? '', ENT_QUOTES) ?>">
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
            'status'         => $status,
            'tahun_ajaran_id'=> $tahunAjaranId ?: '',
            'seleksi_id'     => $seleksiId ?? '',
            'search'         => $search,
        ]));
        $paginUrl = fn(int $p) => '/admin/ppdb/calon-siswa?page=' . $p . ($paginBase ? '&' . $paginBase : '');
        ?>
        <ul class="pagination justify-content-center">
            <!-- Previous -->
            <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                <a class="page-link" href="<?= $paginUrl(max(1, $page - 1)) ?>">
                    <i class="fas fa-chevron-left"></i> Sebelumnya
                </a>
            </li>

            <!-- Page Numbers -->
            <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                    <a class="page-link" href="<?= $paginUrl($i) ?>"><?= $i ?></a>
                </li>
            <?php endfor; ?>

            <!-- Next -->
            <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                <a class="page-link" href="<?= $paginUrl(min($totalPages, $page + 1)) ?>">
                    Selanjutnya <i class="fas fa-chevron-right"></i>
                </a>
            </li>
        </ul>
    </nav>
    <?php endif; ?>
</div>

<!-- Hidden form untuk Login As (POST dengan CSRF) -->
<form id="formLoginAs" method="POST" action="" style="display:none;">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES) ?>">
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

<style>
.card-filter {
    border: 1px solid #e0e0e0;
    background-color: #fafafa;
}
.card-filter .form-label {
    font-weight: 600;
    font-size: 0.875rem;
    margin-bottom: 0.5rem;
}
.page-title {
    font-size: 1.75rem;
    font-weight: 600;
    color: #1a1a1a;
}
.table-hover tbody tr:hover {
    background-color: #f5f5f5;
}
</style>

<script>
(function () {
    let targetCalonId = null;

    document.querySelectorAll('.btn-login-as').forEach(function (btn) {
        btn.addEventListener('click', function () {
            targetCalonId = this.dataset.id;
            document.getElementById('modalCalonNama').textContent = this.dataset.nama;
            new bootstrap.Modal(document.getElementById('modalLoginAs')).show();
        });
    });

    document.getElementById('btnConfirmLoginAs').addEventListener('click', function () {
        if (!targetCalonId) return;
        const form = document.getElementById('formLoginAs');
        form.action = '/admin/ppdb/calon-siswa/' + targetCalonId + '/login-as';
        form.submit();
    });
})();
</script>

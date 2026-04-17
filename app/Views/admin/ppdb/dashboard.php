<?php
/**
 * View: Dashboard Analytics PPDB
 * Path: app/Views/admin/ppdb/dashboard.php
 * 
 * Menampilkan statistik dan analitik PPDB:
 * - Jumlah pengunjung unik
 * - Jumlah pendaftar unik (breakdown gender)
 * - Jumlah pendaftar verified email (breakdown gender)
 * - Jumlah pendaftar login (breakdown gender)
 * - Jumlah pendaftar berkas belum lengkap (breakdown gender)
 * - Jumlah pendaftar berkas lengkap (breakdown gender)
 */
?>

<div class="container-fluid mt-4">
    <?php include APP_PATH . '/Views/partials/ppdb_admin_nav.php'; ?>
    <!-- Header -->
    <div class="row mb-4">
        <div class="col-md-8">
            <h2 class="h3 fw-bold">
                <i class="fas fa-chart-pie text-primary me-2"></i>
                Dashboard Analytics PPDB
            </h2>
            <p class="text-muted small">
                Periode PPDB: <strong><?= htmlspecialchars($seleksi['nama'] ?? '-') ?></strong>
                (<?= htmlspecialchars($seleksi['tanggal_mulai'] ?? '-') ?> s/d <?= htmlspecialchars($seleksi['tanggal_selesai'] ?? '-') ?>)
                — Tahun Ajaran Tujuan: <strong><?= htmlspecialchars($tahunAjaran['tahun'] ?? '-') ?></strong>
            </p>
        </div>
        <div class="col-md-4">
            <form method="GET" action="<?= htmlspecialchars(url('/admin/ppdb/dashboard')) ?>" class="mt-2 mt-md-0">
                <label for="seleksi_id" class="form-label small text-muted mb-1">Periode PPDB</label>
                <select id="seleksi_id" name="seleksi_id" class="form-select form-select-sm" onchange="this.form.submit()">
                    <?php foreach (($seleksiList ?? []) as $s): ?>
                        <option value="<?= (int)$s['id'] ?>" <?= ((int)($seleksi['id'] ?? 0) === (int)$s['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars((string)($s['nama'] ?? ('Periode #' . (int)$s['id']))) ?>
                            — <?= htmlspecialchars((string)($s['tanggal_mulai'] ?? '-')) ?> s/d <?= htmlspecialchars((string)($s['tanggal_selesai'] ?? '-')) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>
    </div>

    <!-- Pengunjung Unik -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card card-stats h-100">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col">
                            <span class="text-muted small fw-bold text-uppercase">Pengunjung Unik</span>
                            <span class="h2 fw-bold d-block mt-2">
                                <?= number_format($analytics['unique_visitors'] ?? 0) ?>
                            </span>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-users fa-2x text-info opacity-50"></i>
                        </div>
                    </div>
                </div>
                <div class="card-footer py-3 bg-light">
                    <small class="text-muted">Total pengunjung platform PPDB</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Row 1: Statistik Dasar -->
    <?php
        $totalPendaftar = (int)($analytics['unique_registrants']['total'] ?? 0);
        $totalVerified = (int)($analytics['verified']['total'] ?? 0);
        $totalWithLogin = (int)($analytics['with_login']['total'] ?? 0);
        $totalUnverified = max(0, $totalPendaftar - $totalVerified);
        $totalNeverLogin = max(0, $totalPendaftar - $totalWithLogin);
    ?>
    <div class="row mb-4">
        <!-- Pendaftar Unik -->
        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-header bg-primary text-white py-3">
                    <h6 class="mb-0">Pendaftar Unik</h6>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <div class="d-flex justify-content-between mb-2">
                            <span class="fw-bold">Total Pendaftar</span>
                            <span class="text-primary fw-bold">
                                <?= number_format($analytics['unique_registrants']['total'] ?? 0) ?>
                            </span>
                        </div>
                        <div class="progress" style="height: 5px;">
                            <div class="progress-bar bg-primary" style="width: 100%;"></div>
                        </div>
                    </div>
                    <hr />
                    <div class="row text-center small">
                        <div class="col-6">
                            <div class="mb-2">
                                <i class="fas fa-male text-info"></i>
                                <div class="fw-bold text-dark">
                                    <?= number_format($analytics['unique_registrants']['laki'] ?? 0) ?>
                                </div>
                                <small class="text-muted">Laki-laki</small>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="mb-2">
                                <i class="fas fa-female text-danger"></i>
                                <div class="fw-bold text-dark">
                                    <?= number_format($analytics['unique_registrants']['perempuan'] ?? 0) ?>
                                </div>
                                <small class="text-muted">Perempuan</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Email Verified -->
        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-header bg-success text-white py-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <h6 class="mb-0">Email Terverifikasi</h6>
                        <?php if ($totalUnverified > 0): ?>
                        <a href="<?= htmlspecialchars(url('/admin/ppdb/calon-siswa') . '?seleksi_id=' . (int)($seleksi['id'] ?? 0) . '&email_filter=unverified') ?>"
                           class="btn btn-light btn-sm py-0 px-2"
                           title="Lihat daftar pendaftar yang emailnya belum terverifikasi">
                            <i class="fas fa-list-ul me-1"></i>List
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <div class="d-flex justify-content-between mb-2">
                            <span class="fw-bold">Total Verified</span>
                            <span class="text-success fw-bold">
                                <?= number_format($analytics['verified']['total'] ?? 0) ?>
                            </span>
                        </div>
                        <div class="progress" style="height: 5px;">
                            <div class="progress-bar bg-success" style="width: <?= ($analytics['unique_registrants']['total'] > 0) ? (($analytics['verified']['total'] / $analytics['unique_registrants']['total']) * 100) : 0 ?>%;"></div>
                        </div>
                    </div>
                    <hr />
                    <div class="row text-center small">
                        <div class="col-6">
                            <div class="mb-2">
                                <i class="fas fa-male text-info"></i>
                                <div class="fw-bold text-dark">
                                    <?= number_format($analytics['verified']['laki'] ?? 0) ?>
                                </div>
                                <small class="text-muted">Laki-laki</small>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="mb-2">
                                <i class="fas fa-female text-danger"></i>
                                <div class="fw-bold text-dark">
                                    <?= number_format($analytics['verified']['perempuan'] ?? 0) ?>
                                </div>
                                <small class="text-muted">Perempuan</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Pernah Login -->
        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-header bg-warning text-white py-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <h6 class="mb-0">Pernah Login</h6>
                        <?php if ($totalNeverLogin > 0): ?>
                        <a href="<?= htmlspecialchars(url('/admin/ppdb/calon-siswa') . '?seleksi_id=' . (int)($seleksi['id'] ?? 0) . '&login_filter=never_login') ?>"
                           class="btn btn-light btn-sm py-0 px-2"
                           title="Lihat daftar pendaftar yang belum pernah login">
                            <i class="fas fa-list-ul me-1"></i>List
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <div class="d-flex justify-content-between mb-2">
                            <span class="fw-bold">Total Login</span>
                            <span class="text-warning fw-bold">
                                <?= number_format($analytics['with_login']['total'] ?? 0) ?>
                            </span>
                        </div>
                        <div class="progress" style="height: 5px;">
                            <div class="progress-bar bg-warning" style="width: <?= ($analytics['unique_registrants']['total'] > 0) ? (($analytics['with_login']['total'] / $analytics['unique_registrants']['total']) * 100) : 0 ?>%;"></div>
                        </div>
                    </div>
                    <hr />
                    <div class="row text-center small">
                        <div class="col-6">
                            <div class="mb-2">
                                <i class="fas fa-male text-info"></i>
                                <div class="fw-bold text-dark">
                                    <?= number_format($analytics['with_login']['laki'] ?? 0) ?>
                                </div>
                                <small class="text-muted">Laki-laki</small>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="mb-2">
                                <i class="fas fa-female text-danger"></i>
                                <div class="fw-bold text-dark">
                                    <?= number_format($analytics['with_login']['perempuan'] ?? 0) ?>
                                </div>
                                <small class="text-muted">Perempuan</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Row 2: Status Berkas -->
    <div class="row mb-4">
        <!-- Berkas Belum Lengkap -->
        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-header bg-danger text-white py-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <h6 class="mb-0">Berkas Belum Lengkap</h6>
                        <?php if ((int)($analytics['incomplete_berkas']['total'] ?? 0) > 0): ?>
                                <a href="<?= htmlspecialchars(url('/admin/ppdb/calon-siswa') . '?seleksi_id=' . (int)($seleksi['id'] ?? 0) . '&berkas_filter=incomplete') ?>"
                           class="btn btn-light btn-sm py-0 px-2"
                           title="Lihat daftar pendaftar berkas belum lengkap">
                            <i class="fas fa-list-ul me-1"></i>List
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <div class="d-flex justify-content-between mb-2">
                            <span class="fw-bold">Total Incompleted</span>
                            <span class="text-danger fw-bold">
                                <?= number_format($analytics['incomplete_berkas']['total'] ?? 0) ?>
                            </span>
                        </div>
                        <div class="progress" style="height: 5px;">
                            <div class="progress-bar bg-danger" style="width: <?= ($analytics['unique_registrants']['total'] > 0) ? (($analytics['incomplete_berkas']['total'] / $analytics['unique_registrants']['total']) * 100) : 0 ?>%;"></div>
                        </div>
                    </div>
                    <hr />
                    <div class="row text-center small">
                        <div class="col-6">
                            <div class="mb-2">
                                <i class="fas fa-male text-info"></i>
                                <div class="fw-bold text-dark">
                                    <?= number_format($analytics['incomplete_berkas']['laki'] ?? 0) ?>
                                </div>
                                <small class="text-muted">Laki-laki</small>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="mb-2">
                                <i class="fas fa-female text-danger"></i>
                                <div class="fw-bold text-dark">
                                    <?= number_format($analytics['incomplete_berkas']['perempuan'] ?? 0) ?>
                                </div>
                                <small class="text-muted">Perempuan</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Berkas Lengkap Belum Terverifikasi -->
        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-header bg-warning text-white py-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <h6 class="mb-0">Berkas Lengkap & Belum Terverifikasi</h6>
                        <?php if ((int)($analytics['uploaded_not_verified']['total'] ?? 0) > 0): ?>
                                <a href="<?= htmlspecialchars(url('/admin/ppdb/calon-siswa') . '?seleksi_id=' . (int)($seleksi['id'] ?? 0) . '&berkas_filter=uploaded_not_verified') ?>"
                           class="btn btn-light btn-sm py-0 px-2"
                           title="Lihat daftar pendaftar berkas lengkap namun belum terverifikasi">
                            <i class="fas fa-list-ul me-1"></i>List
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <div class="d-flex justify-content-between mb-2">
                            <span class="fw-bold">Total Pending</span>
                            <span class="text-warning fw-bold">
                                <?= number_format($analytics['uploaded_not_verified']['total'] ?? 0) ?>
                            </span>
                        </div>
                        <div class="progress" style="height: 5px;">
                            <div class="progress-bar bg-warning" style="width: <?= ($analytics['unique_registrants']['total'] > 0) ? (($analytics['uploaded_not_verified']['total'] / $analytics['unique_registrants']['total']) * 100) : 0 ?>%;"></div>
                        </div>
                    </div>
                    <hr />
                    <div class="row text-center small">
                        <div class="col-6">
                            <div class="mb-2">
                                <i class="fas fa-male text-info"></i>
                                <div class="fw-bold text-dark">
                                    <?= number_format($analytics['uploaded_not_verified']['laki'] ?? 0) ?>
                                </div>
                                <small class="text-muted">Laki-laki</small>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="mb-2">
                                <i class="fas fa-female text-danger"></i>
                                <div class="fw-bold text-dark">
                                    <?= number_format($analytics['uploaded_not_verified']['perempuan'] ?? 0) ?>
                                </div>
                                <small class="text-muted">Perempuan</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Berkas Lengkap & Terverifikasi -->
        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-header bg-success text-white py-3">
                    <h6 class="mb-0">Berkas Lengkap & Terverifikasi</h6>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <div class="d-flex justify-content-between mb-2">
                            <span class="fw-bold">Total Completed</span>
                            <span class="text-success fw-bold">
                                <?= number_format($analytics['complete_berkas']['total'] ?? 0) ?>
                            </span>
                        </div>
                        <div class="progress" style="height: 5px;">
                            <div class="progress-bar bg-success" style="width: <?= ($analytics['unique_registrants']['total'] > 0) ? (($analytics['complete_berkas']['total'] / $analytics['unique_registrants']['total']) * 100) : 0 ?>%;"></div>
                        </div>
                    </div>
                    <hr />
                    <div class="row text-center small">
                        <div class="col-6">
                            <div class="mb-2">
                                <i class="fas fa-male text-info"></i>
                                <div class="fw-bold text-dark">
                                    <?= number_format($analytics['complete_berkas']['laki'] ?? 0) ?>
                                </div>
                                <small class="text-muted">Laki-laki</small>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="mb-2">
                                <i class="fas fa-female text-danger"></i>
                                <div class="fw-bold text-dark">
                                    <?= number_format($analytics['complete_berkas']['perempuan'] ?? 0) ?>
                                </div>
                                <small class="text-muted">Perempuan</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Summary Table -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-light py-3">
                    <h6 class="mb-0">Ringkasan Statistik</h6>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover table-sm mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Metrik</th>
                                <th class="text-center">Total</th>
                                <th class="text-center">Laki-laki</th>
                                <th class="text-center">Perempuan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><strong>Pendaftar Unik</strong></td>
                                <td class="text-center fw-bold text-primary">
                                    <?= number_format($analytics['unique_registrants']['total'] ?? 0) ?>
                                </td>
                                <td class="text-center">
                                    <?= number_format($analytics['unique_registrants']['laki'] ?? 0) ?>
                                </td>
                                <td class="text-center">
                                    <?= number_format($analytics['unique_registrants']['perempuan'] ?? 0) ?>
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Email Terverifikasi</strong></td>
                                <td class="text-center fw-bold text-success">
                                    <?= number_format($analytics['verified']['total'] ?? 0) ?>
                                </td>
                                <td class="text-center">
                                    <?= number_format($analytics['verified']['laki'] ?? 0) ?>
                                </td>
                                <td class="text-center">
                                    <?= number_format($analytics['verified']['perempuan'] ?? 0) ?>
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Pernah Login</strong></td>
                                <td class="text-center fw-bold text-warning">
                                    <?= number_format($analytics['with_login']['total'] ?? 0) ?>
                                </td>
                                <td class="text-center">
                                    <?= number_format($analytics['with_login']['laki'] ?? 0) ?>
                                </td>
                                <td class="text-center">
                                    <?= number_format($analytics['with_login']['perempuan'] ?? 0) ?>
                                </td>
                            </tr>
                            <tr class="table-secondary">
                                <td><strong>Masih Draft</strong></td>
                                <td class="text-center fw-bold">
                                                <a href="<?= htmlspecialchars(url('/admin/ppdb/calon-siswa') . '?seleksi_id=' . (int)($seleksi['id'] ?? 0) . '&status=draft') ?>"
                                       class="text-decoration-none fw-bold"
                                       title="Lihat daftar pendaftar dengan status draft">
                                        <?= number_format((int)($analytics['draft']['total'] ?? 0)) ?>
                                    </a>
                                </td>
                                <td class="text-center">
                                    <?= number_format((int)($analytics['draft']['laki'] ?? 0)) ?>
                                </td>
                                <td class="text-center">
                                    <?= number_format((int)($analytics['draft']['perempuan'] ?? 0)) ?>
                                </td>
                            </tr>
                            <tr class="table-danger">
                                <td><strong>Berkas Belum Lengkap</strong></td>
                                <td class="text-center fw-bold">
                                                <a href="<?= htmlspecialchars(url('/admin/ppdb/calon-siswa') . '?seleksi_id=' . (int)($seleksi['id'] ?? 0) . '&berkas_filter=incomplete') ?>"
                                       class="text-decoration-none fw-bold"
                                       title="Lihat daftar pendaftar berkas belum lengkap">
                                        <?= number_format($analytics['incomplete_berkas']['total'] ?? 0) ?>
                                    </a>
                                </td>
                                <td class="text-center">
                                    <?= number_format($analytics['incomplete_berkas']['laki'] ?? 0) ?>
                                </td>
                                <td class="text-center">
                                    <?= number_format($analytics['incomplete_berkas']['perempuan'] ?? 0) ?>
                                </td>
                            </tr>
                            <tr class="table-warning">
                                <td><strong>Berkas Lengkap & Belum Terverifikasi</strong></td>
                                <td class="text-center fw-bold">
                                                <a href="<?= htmlspecialchars(url('/admin/ppdb/calon-siswa') . '?seleksi_id=' . (int)($seleksi['id'] ?? 0) . '&berkas_filter=uploaded_not_verified') ?>"
                                       class="text-decoration-none fw-bold"
                                       title="Lihat daftar pendaftar berkas lengkap namun belum terverifikasi">
                                        <?= number_format($analytics['uploaded_not_verified']['total'] ?? 0) ?>
                                    </a>
                                </td>
                                <td class="text-center">
                                    <?= number_format($analytics['uploaded_not_verified']['laki'] ?? 0) ?>
                                </td>
                                <td class="text-center">
                                    <?= number_format($analytics['uploaded_not_verified']['perempuan'] ?? 0) ?>
                                </td>
                            </tr>
                            <tr class="table-success">
                                <td><strong>Berkas Lengkap & Terverifikasi</strong></td>
                                <td class="text-center fw-bold">
                                    <?= number_format($analytics['complete_berkas']['total'] ?? 0) ?>
                                </td>
                                <td class="text-center">
                                    <?= number_format($analytics['complete_berkas']['laki'] ?? 0) ?>
                                </td>
                                <td class="text-center">
                                    <?= number_format($analytics['complete_berkas']['perempuan'] ?? 0) ?>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Berkas Terverifikasi: Lusa, Kemarin, Hari Ini -->
    <?php
        $bbd = $dailyTrends['berkas_by_day'] ?? ['dates' => [], 'rows' => [], 'totals' => []];
        $bbdDates   = $bbd['dates']  ?? [];
        $bbdRows    = $bbd['rows']   ?? [];
        $bbdTotals  = $bbd['totals'] ?? [];
    ?>
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-light py-3 d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="mb-0">
                            <i class="fas fa-file-check text-success me-2"></i>
                            Berkas Terverifikasi — Lusa, Kemarin, Hari Ini
                        </h6>
                        <small class="text-muted d-block mt-1">
                            Jumlah berkas per jenis yang diverifikasi dalam 3 hari terakhir
                        </small>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover table-sm mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Jenis Berkas</th>
                                <th class="text-center">
                                    Lusa<br>
                                    <small class="text-muted fw-normal"><?= htmlspecialchars($bbdDates['lusa'] ?? '') ?></small>
                                </th>
                                <th class="text-center">
                                    Kemarin<br>
                                    <small class="text-muted fw-normal"><?= htmlspecialchars($bbdDates['kemarin'] ?? '') ?></small>
                                </th>
                                <th class="text-center">
                                    Hari Ini<br>
                                    <small class="text-muted fw-normal"><?= htmlspecialchars($bbdDates['hari_ini'] ?? '') ?></small>
                                </th>
                                <th class="text-center">Total 3 Hari</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($bbdRows as $r): ?>
                            <tr>
                                <td><?= htmlspecialchars($r['label']) ?></td>
                                <td class="text-center <?= $r['lusa'] > 0 ? 'fw-bold text-success' : 'text-muted' ?>">
                                    <?= $r['lusa'] > 0 ? number_format($r['lusa']) : '<span class="opacity-50">—</span>' ?>
                                </td>
                                <td class="text-center <?= $r['kemarin'] > 0 ? 'fw-bold text-success' : 'text-muted' ?>">
                                    <?= $r['kemarin'] > 0 ? number_format($r['kemarin']) : '<span class="opacity-50">—</span>' ?>
                                </td>
                                <td class="text-center <?= $r['hari_ini'] > 0 ? 'fw-bold text-primary' : 'text-muted' ?>">
                                    <?= $r['hari_ini'] > 0 ? number_format($r['hari_ini']) : '<span class="opacity-50">—</span>' ?>
                                </td>
                                <td class="text-center fw-bold">
                                    <?= number_format($r['lusa'] + $r['kemarin'] + $r['hari_ini']) ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="table-secondary">
                            <tr class="fw-bold">
                                <td>Total Semua Jenis</td>
                                <td class="text-center"><?= number_format($bbdTotals['lusa'] ?? 0) ?></td>
                                <td class="text-center"><?= number_format($bbdTotals['kemarin'] ?? 0) ?></td>
                                <td class="text-center text-primary"><?= number_format($bbdTotals['hari_ini'] ?? 0) ?></td>
                                <td class="text-center">
                                    <?= number_format(($bbdTotals['lusa'] ?? 0) + ($bbdTotals['kemarin'] ?? 0) + ($bbdTotals['hari_ini'] ?? 0)) ?>
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Akumulasi Berkas Terverifikasi Mulai Awal Periode -->
    <?php
        $accum = $dailyTrends['accumulation'] ?? ['rows' => [], 'totals' => []];
        $accumRows = $accum['rows'] ?? [];
        $accumTotals = $accum['totals'] ?? [];
    ?>
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-light py-3 d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="mb-0">
                            <i class="fas fa-layer-group text-info me-2"></i>
                            Akumulasi Berkas Terverifikasi (Sejak Awal Periode)
                        </h6>
                        <small class="text-muted d-block mt-1">
                            Total berkas yang diupload dan diverifikasi sejak awal periode pendaftaran tahun ajaran ini
                        </small>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover table-sm mb-0 align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Jenis Berkas</th>
                                <th class="text-center">Total Diupload</th>
                                <th class="text-center">Terverifikasi</th>
                                <th class="text-center">Persentase</th>
                                <th class="text-center" style="width: 200px;">Progress</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($accumRows as $r): ?>
                            <tr>
                                <td>
                                    <?php if ($r['percent'] < 100 && $r['total_berkas'] > 0): ?>
                                                     <a href="<?= htmlspecialchars(url('/admin/ppdb/calon-siswa') . '?seleksi_id=' . (int)($seleksi['id'] ?? 0) . '&jenis_berkas_pending=' . urlencode($r['jenis'])) ?>" 
                                           class="btn btn-sm btn-outline-warning text-decoration-none">
                                            <i class="fas fa-search me-1"></i><?= htmlspecialchars($r['label']) ?>
                                        </a>
                                    <?php else: ?>
                                        <strong><?= htmlspecialchars($r['label']) ?></strong>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <?= $r['total_berkas'] > 0 ? number_format($r['total_berkas']) : '<span class="text-muted">—</span>' ?>
                                </td>
                                <td class="text-center <?= $r['verified_count'] > 0 ? 'fw-bold text-success' : 'text-muted' ?>">
                                    <?= $r['verified_count'] > 0 ? number_format($r['verified_count']) : '<span class="opacity-50">—</span>' ?>
                                </td>
                                <td class="text-center">
                                    <?php if ($r['total_berkas'] > 0): ?>
                                        <span class="fw-semibold <?= $r['percent'] >= 75 ? 'text-success' : ($r['percent'] >= 50 ? 'text-warning' : 'text-danger') ?>">
                                            <?= number_format($r['percent'], 1) ?>%
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="progress" style="height: 18px;">
                                        <div class="progress-bar <?= $r['percent'] >= 75 ? 'bg-success' : ($r['percent'] >= 50 ? 'bg-warning' : 'bg-danger') ?>" 
                                             style="width: <?= $r['percent'] ?>%; position: relative;">
                                            <?php if ($r['percent'] >= 15): ?>
                                                <span class="small text-white fw-bold" style="position: absolute; left: 5px; top: 50%; transform: translateY(-50%); white-space: nowrap;">
                                                    <?= number_format($r['percent'], 0) ?>%
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="table-secondary">
                            <tr class="fw-bold">
                                <td>Total Semua Jenis</td>
                                <td class="text-center">
                                    <?= $accumTotals['total_berkas'] > 0 ? number_format($accumTotals['total_berkas']) : '<span class="text-muted">—</span>' ?>
                                </td>
                                <td class="text-center text-success">
                                    <?= $accumTotals['verified_count'] > 0 ? number_format($accumTotals['verified_count']) : '<span class="text-muted">—</span>' ?>
                                </td>
                                <td class="text-center">
                                    <span class="fw-semibold <?= $accumTotals['percent'] >= 75 ? 'text-success' : ($accumTotals['percent'] >= 50 ? 'text-warning' : 'text-danger') ?>">
                                        <?= number_format($accumTotals['percent'], 1) ?>%
                                    </span>
                                </td>
                                <td>
                                    <div class="progress" style="height: 22px;">
                                        <div class="progress-bar bg-info" style="width: <?= $accumTotals['percent'] ?>%; position: relative;">
                                            <span class="small text-white fw-bold" style="position: absolute; left: 5px; top: 50%; transform: translateY(-50%); white-space: nowrap;">
                                                <?= number_format($accumTotals['percent'], 1) ?>%
                                            </span>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Statistik Pendaftar yang Mengupload Berkas Prestasi -->
    <?php
        $prestasi = $dailyTrends['prestasi_stats'] ?? ['rows' => [], 'totals' => []];
        $prestasiRows = $prestasi['rows'] ?? [];
        $prestasiTotals = $prestasi['totals'] ?? [];
    ?>
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-light py-3 d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="mb-0">
                            <i class="fas fa-award text-warning me-2"></i>
                            Pendaftar yang Mengupload Berkas Prestasi
                        </h6>
                        <small class="text-muted d-block mt-1">
                            Jumlah calon siswa yang mengupload bukti prestasi, per kategori dan status verifikasi
                        </small>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover table-sm mb-0 align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Kategori Prestasi</th>
                                <th class="text-center">
                                    <i class="fas fa-clock text-warning me-1"></i>Menunggu
                                </th>
                                <th class="text-center">
                                    <i class="fas fa-check-circle text-success me-1"></i>Terverifikasi
                                </th>
                                <th class="text-center">
                                    <i class="fas fa-times-circle text-danger me-1"></i>Ditolak
                                </th>
                                <th class="text-center">Total Calon</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($prestasiRows as $p): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($p['label']) ?></strong></td>
                                <td class="text-center">
                                    <?php if ($p['pending'] > 0): ?>
                                        <span class="badge bg-warning text-dark fw-semibold">
                                            <?= number_format($p['pending']) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted opacity-50">—</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <?php if ($p['verified'] > 0): ?>
                                        <span class="badge bg-success fw-semibold">
                                            <?= number_format($p['verified']) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted opacity-50">—</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <?php if ($p['rejected'] > 0): ?>
                                        <span class="badge bg-danger fw-semibold">
                                            <?= number_format($p['rejected']) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted opacity-50">—</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center fw-bold">
                                    <?= $p['total'] > 0 ? number_format($p['total']) : '<span class="text-muted">—</span>' ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="table-secondary">
                            <tr class="fw-bold">
                                <td>Total Semua Kategori</td>
                                <td class="text-center">
                                    <?php if ($prestasiTotals['pending'] > 0): ?>
                                        <span class="badge bg-warning text-dark" style="font-size: 0.95em;">
                                            <?= number_format($prestasiTotals['pending']) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted">—</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <?php if ($prestasiTotals['verified'] > 0): ?>
                                        <span class="badge bg-success" style="font-size: 0.95em;">
                                            <?= number_format($prestasiTotals['verified']) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted">—</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <?php if ($prestasiTotals['rejected'] > 0): ?>
                                        <span class="badge bg-danger" style="font-size: 0.95em;">
                                            <?= number_format($prestasiTotals['rejected']) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted">—</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <?= $prestasiTotals['total'] > 0 ? number_format($prestasiTotals['total']) : '<span class="text-muted">—</span>' ?>
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Daily Trends Section -->
    <div class="row mb-4 mt-5">
        <div class="col-12">
            <h4 class="h5 fw-bold mb-3">
                <i class="fas fa-chart-line text-info me-2"></i>
                Trend Harian Sepanjang Masa Pendaftaran
            </h4>
        </div>
    </div>
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-light py-3">
                    <h6 class="mb-0">Pertumbuhan Kumulatif Pendaftar</h6>
                </div>
                <div class="card-body" style="position: relative; height: 350px;">
                    <canvas id="chartCumulativeTrend"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Chart 2: Daily Registrants (Full-width for prominence) -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-light py-3 d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="mb-0">Pendaftar Baru per Hari</h6>
                        <small class="text-muted d-block mt-1">Jumlah pendaftar baru yang terdaftar setiap hari (non-kumulatif)</small>
                    </div>
                    <div class="btn-group" role="group">
                        <button type="button" class="btn btn-sm btn-outline-primary active" id="btnChartModel1">
                            <i class="fas fa-bars me-1"></i>Model 1 (Gender)
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-primary" id="btnChartModel2">
                            <i class="fas fa-chart-line me-1"></i>Model 2 (Total)
                        </button>
                    </div>
                </div>
                <div class="card-body" style="position: relative; height: 450px; padding: 20px;">
                    <!-- Model 1: Stacked Bar (Gender Breakdown) -->
                    <div id="containerChartModel1" style="position: relative; height: 100%;">
                        <canvas id="chartDailyRegistrants"></canvas>
                    </div>
                    <!-- Model 2: Line Chart (Total Trend) -->
                    <div id="containerChartModel2" style="display: none; position: relative; height: 100%;">
                        <canvas id="chartDailyRegistrantsTotal"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Chart 3: Daily Berkas Status -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-light py-3">
                    <h6 class="mb-0">Status Berkas per Hari</h6>
                    <small class="text-muted d-block mt-1">Perbandingan berkas lengkap dan belum lengkap yang diverifikasi setiap hari</small>
                </div>
                <div class="card-body" style="position: relative; height: 300px;">
                    <canvas id="chartDailyBerkas"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Chart 4: Daily Berkas Sudah Disetujui (Bar + Curve) -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-light py-3">
                    <h6 class="mb-0">Berkas Sudah Disetujui per Hari</h6>
                    <small class="text-muted d-block mt-1">Perbandingan berkas yang sudah disetujui berdasarkan jenis kelamin calon siswa</small>
                </div>
                <div class="card-body" style="position: relative; height: 450px; padding: 20px;">
                    <canvas id="chartDailyBerkasApproved"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- Distribusi Pendaftar Menurut Provinsi (Lahir & Domisili)   -->
    <!-- ============================================================ -->
    <div class="row mb-4 mt-5">
        <div class="col-12">
            <h4 class="h5 fw-bold mb-3">
                <i class="fas fa-map-marked-alt text-danger me-2"></i>
                Distribusi Pendaftar Menurut Provinsi
            </h4>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- Model 1: Provinsi Tempat Lahir                             -->
    <!-- ============================================================ -->
    <?php
        $distribusiProvinsi = $distribusiProvinsi ?? [];
        $dpLabels    = array_column($distribusiProvinsi, 'provinsi');
        $dpTotal     = array_map('intval', array_column($distribusiProvinsi, 'total'));
        $dpLaki      = array_map('intval', array_column($distribusiProvinsi, 'laki'));
        $dpPerempuan = array_map('intval', array_column($distribusiProvinsi, 'perempuan'));
        $dpGrandTotal = array_sum($dpTotal);
    ?>

    <div class="row mb-5">
        <div class="col-12">
            <h5 class="h6 fw-bold text-secondary mb-3">
                <i class="fas fa-birthday-cake text-info me-2"></i>
                Menurut Provinsi Tempat Lahir
            </h5>
        </div>
    </div>

    <div class="row mb-4">
        <!-- Tabel Tempat Lahir -->
        <div class="col-lg-5 mb-3 mb-lg-0">
            <div class="card h-100">
                <div class="card-header bg-light py-3">
                    <h6 class="mb-0"><i class="fas fa-table text-muted me-2"></i>Rincian per Provinsi (Lahir)</h6>
                </div>
                <div class="card-body p-0" style="max-height:420px; overflow-y:auto;">
                    <table class="table table-hover table-sm mb-0">
                        <thead class="table-light sticky-top">
                            <tr>
                                <th class="ps-3" style="width:32px">#</th>
                                <th>Provinsi</th>
                                <th class="text-center text-primary" title="Laki-laki">L</th>
                                <th class="text-center text-danger" title="Perempuan">P</th>
                                <th class="text-center fw-bold">Total</th>
                                <th class="text-center" style="min-width:100px">Proporsi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($distribusiProvinsi as $i => $dp): ?>
                            <?php $pct = $dpGrandTotal > 0 ? round($dp['total'] / $dpGrandTotal * 100, 1) : 0; ?>
                            <tr>
                                <td class="ps-3 text-muted small"><?= $i + 1 ?></td>
                                <td class="fw-semibold"><?= htmlspecialchars($dp['provinsi']) ?></td>
                                <td class="text-center text-primary"><?= (int)$dp['laki'] ?></td>
                                <td class="text-center text-danger"><?= (int)$dp['perempuan'] ?></td>
                                <td class="text-center fw-bold"><?= (int)$dp['total'] ?></td>
                                <td class="text-center">
                                    <div class="d-flex align-items-center gap-1">
                                        <div class="progress flex-grow-1" style="height:6px;">
                                            <div class="progress-bar bg-info" style="width:<?= $pct ?>%"></div>
                                        </div>
                                        <span class="small text-muted" style="min-width:36px"><?= $pct ?>%</span>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($distribusiProvinsi)): ?>
                            <tr><td colspan="6" class="text-center text-muted py-4">Belum ada data provinsi</td></tr>
                            <?php endif; ?>
                        </tbody>
                        <tfoot class="table-secondary">
                            <tr class="fw-bold">
                                <td colspan="2" class="ps-3">TOTAL</td>
                                <td class="text-center text-primary"><?= array_sum($dpLaki) ?></td>
                                <td class="text-center text-danger"><?= array_sum($dpPerempuan) ?></td>
                                <td class="text-center"><?= $dpGrandTotal ?></td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        <!-- Bar Chart Tempat Lahir -->
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header bg-light py-3">
                    <h6 class="mb-0"><i class="fas fa-chart-bar text-muted me-2"></i>Grafik Pendaftar per Provinsi Lahir (Top 15)</h6>
                </div>
                <div class="card-body" style="position:relative; height:420px;">
                    <canvas id="chartProvinsiLahir"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- Model 1b: Kabupaten/Kota Tempat Lahir                      -->
    <!-- ============================================================ -->
    <?php
        $distribusiKabupatenLahir = $distribusiKabupatenLahir ?? [];
        $dklLabels    = array_column($distribusiKabupatenLahir, 'kabupaten');
        $dklProvinsi  = array_column($distribusiKabupatenLahir, 'provinsi');
        $dklTotal     = array_map('intval', array_column($distribusiKabupatenLahir, 'total'));
        $dklLaki      = array_map('intval', array_column($distribusiKabupatenLahir, 'laki'));
        $dklPerempuan = array_map('intval', array_column($distribusiKabupatenLahir, 'perempuan'));
        $dklGrandTotal = array_sum($dklTotal);
    ?>

    <div class="row mb-5 mt-3">
        <div class="col-12">
            <h5 class="h6 fw-bold text-secondary mb-3">
                <i class="fas fa-city text-warning me-2"></i>
                Menurut Kabupaten/Kota Tempat Lahir
            </h5>
        </div>
    </div>

    <div class="row mb-4">
        <!-- Tabel Kabupaten Lahir -->
        <div class="col-lg-5 mb-3 mb-lg-0">
            <div class="card h-100">
                <div class="card-header bg-light py-3">
                    <h6 class="mb-0"><i class="fas fa-table text-muted me-2"></i>Rincian per Kabupaten/Kota (Lahir)</h6>
                </div>
                <div class="card-body p-0" style="max-height:420px; overflow-y:auto;">
                    <table class="table table-hover table-sm mb-0">
                        <thead class="table-light sticky-top">
                            <tr>
                                <th class="ps-3" style="width:32px">#</th>
                                <th>Kabupaten/Kota</th>
                                <th class="text-muted small" style="max-width:110px">Provinsi</th>
                                <th class="text-center text-primary" title="Laki-laki">L</th>
                                <th class="text-center text-danger" title="Perempuan">P</th>
                                <th class="text-center fw-bold">Total</th>
                                <th class="text-center" style="min-width:90px">Proporsi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($distribusiKabupatenLahir as $i => $dkl): ?>
                            <?php $pct = $dklGrandTotal > 0 ? round($dkl['total'] / $dklGrandTotal * 100, 1) : 0; ?>
                            <tr>
                                <td class="ps-3 text-muted small"><?= $i + 1 ?></td>
                                <td class="fw-semibold"><?= htmlspecialchars($dkl['kabupaten']) ?></td>
                                <td class="text-muted small"><?= htmlspecialchars($dkl['provinsi'] ?? '') ?></td>
                                <td class="text-center text-primary"><?= (int)$dkl['laki'] ?></td>
                                <td class="text-center text-danger"><?= (int)$dkl['perempuan'] ?></td>
                                <td class="text-center fw-bold"><?= (int)$dkl['total'] ?></td>
                                <td class="text-center">
                                    <div class="d-flex align-items-center gap-1">
                                        <div class="progress flex-grow-1" style="height:6px;">
                                            <div class="progress-bar bg-warning" style="width:<?= $pct ?>%"></div>
                                        </div>
                                        <span class="small text-muted" style="min-width:36px"><?= $pct ?>%</span>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($distribusiKabupatenLahir)): ?>
                            <tr><td colspan="7" class="text-center text-muted py-4">Belum ada data kabupaten lahir</td></tr>
                            <?php endif; ?>
                        </tbody>
                        <tfoot class="table-secondary">
                            <tr class="fw-bold">
                                <td colspan="3" class="ps-3">TOTAL</td>
                                <td class="text-center text-primary"><?= array_sum($dklLaki) ?></td>
                                <td class="text-center text-danger"><?= array_sum($dklPerempuan) ?></td>
                                <td class="text-center"><?= $dklGrandTotal ?></td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        <!-- Bar Chart Kabupaten Lahir -->
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header bg-light py-3">
                    <h6 class="mb-0"><i class="fas fa-chart-bar text-muted me-2"></i>Grafik Pendaftar per Kabupaten/Kota Lahir (Top 20)</h6>
                </div>
                <div class="card-body" style="position:relative; height:420px;">
                    <canvas id="chartKabupatenLahir"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- Model 2: Kecamatan Domisili                                -->
    <!-- ============================================================ -->
    <?php
        // Variabel dpd* tetap digunakan oleh Bubble Map di bawah
        $distribusiProvinsiDomisili = $distribusiProvinsiDomisili ?? [];
        $dpdLabels    = array_column($distribusiProvinsiDomisili, 'provinsi');
        $dpdTotal     = array_map('intval', array_column($distribusiProvinsiDomisili, 'total'));
        $dpdLaki      = array_map('intval', array_column($distribusiProvinsiDomisili, 'laki'));
        $dpdPerempuan = array_map('intval', array_column($distribusiProvinsiDomisili, 'perempuan'));
        $dpdGrandTotal = array_sum($dpdTotal);

        // Variabel baru: distribusi per kecamatan domisili
        $distribusiKecamatanDomisili = $distribusiKecamatanDomisili ?? [];
        $dkkLabels    = array_column($distribusiKecamatanDomisili, 'kecamatan');
        $dkkKota      = array_column($distribusiKecamatanDomisili, 'kota');
        $dkkTotal     = array_map('intval', array_column($distribusiKecamatanDomisili, 'total'));
        $dkkLaki      = array_map('intval', array_column($distribusiKecamatanDomisili, 'laki'));
        $dkkPerempuan = array_map('intval', array_column($distribusiKecamatanDomisili, 'perempuan'));
        $dkkGrandTotal = array_sum($dkkTotal);
    ?>

    <div class="row mb-5">
        <div class="col-12">
            <h5 class="h6 fw-bold text-secondary mb-3">
                <i class="fas fa-home text-success me-2"></i>
                Menurut Kecamatan Domisili
            </h5>
        </div>
    </div>

    <div class="row mb-4">
        <!-- Tabel Kecamatan Domisili -->
        <div class="col-lg-5 mb-3 mb-lg-0">
            <div class="card h-100">
                <div class="card-header bg-light py-3">
                    <h6 class="mb-0"><i class="fas fa-table text-muted me-2"></i>Rincian per Kecamatan (Domisili)</h6>
                </div>
                <div class="card-body p-0" style="max-height:420px; overflow-y:auto;">
                    <table class="table table-hover table-sm mb-0">
                        <thead class="table-light sticky-top">
                            <tr>
                                <th class="ps-3" style="width:32px">#</th>
                                <th>Kecamatan</th>
                                <th class="text-muted small" style="max-width:110px">Kabupaten/Kota</th>
                                <th class="text-center text-primary" title="Laki-laki">L</th>
                                <th class="text-center text-danger" title="Perempuan">P</th>
                                <th class="text-center fw-bold">Total</th>
                                <th class="text-center" style="min-width:90px">Proporsi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($distribusiKecamatanDomisili as $i => $dk): ?>
                            <?php $pct = $dkkGrandTotal > 0 ? round($dk['total'] / $dkkGrandTotal * 100, 1) : 0; ?>
                            <tr>
                                <td class="ps-3 text-muted small"><?= $i + 1 ?></td>
                                <td class="fw-semibold"><?= htmlspecialchars($dk['kecamatan']) ?></td>
                                <td class="text-muted small"><?= htmlspecialchars($dk['kota'] ?? '') ?></td>
                                <td class="text-center text-primary"><?= (int)$dk['laki'] ?></td>
                                <td class="text-center text-danger"><?= (int)$dk['perempuan'] ?></td>
                                <td class="text-center fw-bold"><?= (int)$dk['total'] ?></td>
                                <td class="text-center">
                                    <div class="d-flex align-items-center gap-1">
                                        <div class="progress flex-grow-1" style="height:6px;">
                                            <div class="progress-bar bg-success" style="width:<?= $pct ?>%"></div>
                                        </div>
                                        <span class="small text-muted" style="min-width:36px"><?= $pct ?>%</span>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($distribusiKecamatanDomisili)): ?>
                            <tr><td colspan="7" class="text-center text-muted py-4">Belum ada data kecamatan domisili</td></tr>
                            <?php endif; ?>
                        </tbody>
                        <tfoot class="table-secondary">
                            <tr class="fw-bold">
                                <td colspan="3" class="ps-3">TOTAL</td>
                                <td class="text-center text-primary"><?= array_sum($dkkLaki) ?></td>
                                <td class="text-center text-danger"><?= array_sum($dkkPerempuan) ?></td>
                                <td class="text-center"><?= $dkkGrandTotal ?></td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        <!-- Bar Chart Kecamatan Domisili -->
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header bg-light py-3">
                    <h6 class="mb-0"><i class="fas fa-chart-bar text-muted me-2"></i>Grafik Pendaftar per Kecamatan Domisili (Top 20)</h6>
                </div>
                <div class="card-body" style="position:relative; height:420px;">
                    <canvas id="chartKecamatanDomisili"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- Bubble Map: Distribusi Propinsi (Lahir vs Domisili)        -->
    <!-- ============================================================ -->
    <div class="row mb-5 mt-5">
        <div class="col-12">
            <h4 class="h5 fw-bold mb-3">
                <i class="fas fa-map-pin text-info me-2"></i>
                Bubble Map — Perbandingan Tempat Lahir vs Domisili
            </h4>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-light py-3">
                    <h6 class="mb-0">
                        <i class="fas fa-map text-danger me-2"></i>Peta Distribusi Provinsi
                        <span class="float-end text-muted small">Ukuran bubble = jumlah pendaftar</span>
                    </h6>
                    <small class="text-muted d-block mt-2">
                        Visualisasi interaktif distribusi pendaftar di peta Indonesia untuk Tempat Lahir (biru) dan Domisili (merah).
                        Bubble yang lebih besar menunjukkan jumlah pendaftar lebih banyak. Klik bubble untuk detail.
                    </small>
                </div>
                <div class="card-body p-0" style="position:relative; height:600px;">
                    <div id="mapBubbleProvinsi" style="width:100%; height:100%;"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Last Updated -->
    <div class="row text-center text-muted small mt-4">
        <div class="col">
            <p class="mb-0">Data diperbarui secara real-time dari database</p>
            <p class="mb-0"><em>Update terakhir: <?= date('d M Y H:i:s') ?></em></p>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
<!-- Leaflet Map Library -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.min.css" />
<script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.min.js"></script>

<script>
    // Chart 1: Cumulative Trend
    const cumulativeCtx = document.getElementById('chartCumulativeTrend').getContext('2d');
    new Chart(cumulativeCtx, {
        type: 'line',
        data: {
            labels: <?= json_encode($dailyTrends['cumulative']['dates'] ?? []) ?>,
            datasets: [
                {
                    label: 'Total Pendaftar',
                    data: <?= json_encode($dailyTrends['cumulative']['registrants'] ?? []) ?>,
                    borderColor: '#3498db',
                    backgroundColor: 'rgba(52, 152, 219, 0.1)',
                    fill: true,
                    tension: 0.3,
                    pointRadius: 4,
                    pointBackgroundColor: '#3498db'
                },
                {
                    label: 'Email Verified',
                    data: <?= json_encode($dailyTrends['cumulative']['verified'] ?? []) ?>,
                    borderColor: '#27ae60',
                    backgroundColor: 'rgba(39, 174, 96, 0.1)',
                    fill: true,
                    tension: 0.3,
                    pointRadius: 4,
                    pointBackgroundColor: '#27ae60'
                },
                {
                    label: 'Upload Berkas',
                    data: <?= json_encode($dailyTrends['cumulative']['with_login'] ?? []) ?>,
                    borderColor: '#f39c12',
                    backgroundColor: 'rgba(243, 156, 18, 0.1)',
                    fill: true,
                    tension: 0.3,
                    pointRadius: 4,
                    pointBackgroundColor: '#f39c12'
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top'
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return Math.floor(value);
                        }
                    }
                }
            }
        }
    });

    // Chart 2: Daily Registrants (with gender breakdown)
    const dailyRegCtx = document.getElementById('chartDailyRegistrants').getContext('2d');
    let chartDailyRegistrants = new Chart(dailyRegCtx, {
        type: 'bar',
        data: {
            labels: <?= json_encode($dailyTrends['daily_registrants']['dates'] ?? []) ?>,
            datasets: [
                {
                    label: 'Laki-laki',
                    data: <?= json_encode($dailyTrends['daily_registrants']['laki'] ?? []) ?>,
                    backgroundColor: '#3498db',
                    borderColor: '#2980b9',
                    borderWidth: 1
                },
                {
                    label: 'Perempuan',
                    data: <?= json_encode($dailyTrends['daily_registrants']['perempuan'] ?? []) ?>,
                    backgroundColor: '#e74c3c',
                    borderColor: '#c0392b',
                    borderWidth: 1
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: true,
                    position: 'top'
                }
            },
            scales: {
                x: {
                    ticks: {
                        padding: 15,
                        maxRotation: 45,
                        minRotation: 45
                    }
                },
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return Math.floor(value);
                        }
                    }
                }
            }
        }
    });

    // Chart 2 Model 2: Daily Registrants (Line Chart - All 3 Curves)
    const dailyRegTotalCtx = document.getElementById('chartDailyRegistrantsTotal').getContext('2d');
    let chartDailyRegistrantsTotal = new Chart(dailyRegTotalCtx, {
        type: 'line',
        data: {
            labels: <?= json_encode($dailyTrends['daily_registrants']['dates'] ?? []) ?>,
            datasets: [
                {
                    label: 'Laki-laki',
                    data: <?= json_encode($dailyTrends['daily_registrants']['laki'] ?? []) ?>,
                    borderColor: '#3498db',
                    backgroundColor: 'rgba(52, 152, 219, 0.05)',
                    fill: false,
                    tension: 0.3,
                    pointRadius: 4,
                    pointBackgroundColor: '#3498db',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointHoverRadius: 6
                },
                {
                    label: 'Perempuan',
                    data: <?= json_encode($dailyTrends['daily_registrants']['perempuan'] ?? []) ?>,
                    borderColor: '#e74c3c',
                    backgroundColor: 'rgba(231, 76, 60, 0.05)',
                    fill: false,
                    tension: 0.3,
                    pointRadius: 4,
                    pointBackgroundColor: '#e74c3c',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointHoverRadius: 6
                },
                {
                    label: 'Total Pendaftar Baru',
                    data: <?php 
                        $dates = $dailyTrends['daily_registrants']['dates'] ?? [];
                        $lakis = $dailyTrends['daily_registrants']['laki'] ?? [];
                        $perempuans = $dailyTrends['daily_registrants']['perempuan'] ?? [];
                        $totals = [];
                        for ($i = 0; $i < count($lakis); $i++) {
                            $totals[] = ($lakis[$i] ?? 0) + ($perempuans[$i] ?? 0);
                        }
                        echo json_encode($totals);
                    ?>,
                    borderColor: '#9b59b6',
                    backgroundColor: 'rgba(155, 89, 182, 0.1)',
                    fill: true,
                    tension: 0.3,
                    pointRadius: 5,
                    pointBackgroundColor: '#9b59b6',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointHoverRadius: 7,
                    borderWidth: 3
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: true,
                    position: 'top'
                }
            },
            scales: {
                x: {
                    ticks: {
                        padding: 15,
                        maxRotation: 45,
                        minRotation: 45
                    }
                },
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return Math.floor(value);
                        }
                    }
                }
            }
        }
    });

    // Toggle Chart Models
    let currentModel = 1;
    const btnModel1 = document.getElementById('btnChartModel1');
    const btnModel2 = document.getElementById('btnChartModel2');
    const containerModel1 = document.getElementById('containerChartModel1');
    const containerModel2 = document.getElementById('containerChartModel2');

    btnModel1.addEventListener('click', function() {
        if (currentModel === 2) {
            containerModel1.style.display = 'block';
            containerModel2.style.display = 'none';
            btnModel1.classList.add('active');
            btnModel2.classList.remove('active');
            chartDailyRegistrants.resize();
            currentModel = 1;
        }
    });

    btnModel2.addEventListener('click', function() {
        if (currentModel === 1) {
            containerModel1.style.display = 'none';
            containerModel2.style.display = 'block';
            btnModel1.classList.remove('active');
            btnModel2.classList.add('active');
            chartDailyRegistrantsTotal.resize();
            currentModel = 2;
        }
    });

    // Chart 3: Daily Berkas Status
    const dailyBerkasCtx = document.getElementById('chartDailyBerkas').getContext('2d');
    new Chart(dailyBerkasCtx, {
        type: 'bar',
        data: {
            labels: <?= json_encode($dailyTrends['berkas']['dates'] ?? []) ?>,
            datasets: [
                {
                    label: 'Berkas Lengkap',
                    data: <?= json_encode($dailyTrends['berkas']['complete'] ?? []) ?>,
                    backgroundColor: '#27ae60'
                },
                {
                    label: 'Berkas Belum Lengkap',
                    data: <?= json_encode($dailyTrends['berkas']['incomplete'] ?? []) ?>,
                    backgroundColor: '#e74c3c'
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                x: {
                    stacked: true
                },
                y: {
                    stacked: true,
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return Math.floor(value);
                        }
                    }
                }
            }
        }
    });

    // Chart 4: Daily Berkas Sudah Disetujui (Bar + Curve)
    const dailyBerkasApprovedCtx = document.getElementById('chartDailyBerkasApproved').getContext('2d');
    new Chart(dailyBerkasApprovedCtx, {
        type: 'bar',
        data: {
            labels: <?= json_encode($dailyTrends['berkas_approved']['dates'] ?? []) ?>,
            datasets: [
                {
                    label: 'Laki-laki',
                    data: <?= json_encode($dailyTrends['berkas_approved']['laki'] ?? []) ?>,
                    backgroundColor: '#3498db',
                    borderColor: '#2980b9',
                    borderWidth: 1,
                    type: 'bar',
                    yAxisID: 'y'
                },
                {
                    label: 'Perempuan',
                    data: <?= json_encode($dailyTrends['berkas_approved']['perempuan'] ?? []) ?>,
                    backgroundColor: '#e74c3c',
                    borderColor: '#c0392b',
                    borderWidth: 1,
                    type: 'bar',
                    yAxisID: 'y'
                },
                {
                    label: 'Total Berkas Disetujui',
                    data: <?php 
                        $lakis = $dailyTrends['berkas_approved']['laki'] ?? [];
                        $perempuans = $dailyTrends['berkas_approved']['perempuan'] ?? [];
                        $totals = [];
                        for ($i = 0; $i < count($lakis); $i++) {
                            $totals[] = ($lakis[$i] ?? 0) + ($perempuans[$i] ?? 0);
                        }
                        echo json_encode($totals);
                    ?>,
                    borderColor: '#9b59b6',
                    backgroundColor: 'rgba(155, 89, 182, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.3,
                    type: 'line',
                    yAxisID: 'y1',
                    pointRadius: 5,
                    pointBackgroundColor: '#9b59b6',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointHoverRadius: 7
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                mode: 'index',
                intersect: false
            },
            plugins: {
                legend: {
                    display: true,
                    position: 'top'
                }
            },
            scales: {
                y: {
                    type: 'linear',
                    position: 'left',
                    beginAtZero: true,
                    title: {
                        display: true,
                        text: 'Jumlah Berkas (Bar)',
                        font: { size: 12, weight: 'bold' }
                    },
                    ticks: {
                        callback: function(value) {
                            return Math.floor(value);
                        }
                    }
                },
                y1: {
                    type: 'linear',
                    position: 'right',
                    beginAtZero: true,
                    title: {
                        display: true,
                        text: 'Total (Kurva)',
                        font: { size: 12, weight: 'bold' }
                    },
                    ticks: {
                        callback: function(value) {
                            return Math.floor(value);
                        }
                    },
                    grid: {
                        drawOnChartArea: false
                    }
                },
                x: {
                    ticks: {
                        padding: 15,
                        maxRotation: 45,
                        minRotation: 45
                    }
                }
            }
        }
    });

    // ===== DISTRIBUSI PROVINSI - LAHIR =====
    (function () {
        const dpLabels    = <?= json_encode($dpLabels    ?? []) ?>;
        const dpTotal     = <?= json_encode($dpTotal     ?? []) ?>;
        const dpLaki      = <?= json_encode($dpLaki      ?? []) ?>;
        const dpPerempuan = <?= json_encode($dpPerempuan ?? []) ?>;

        const chartCtx = document.getElementById('chartProvinsiLahir');
        if (chartCtx && dpLabels.length > 0) {
            const n = Math.min(15, dpLabels.length);
            const labels = dpLabels.slice(0, n).map(l => l.length > 20 ? l.substring(0, 18) + '…' : l);
            new Chart(chartCtx, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [
                        {
                            label: 'Laki-laki',
                            data: dpLaki.slice(0, n),
                            backgroundColor: 'rgba(52, 152, 219, 0.82)',
                            borderColor: '#2980b9',
                            borderWidth: 1,
                        },
                        {
                            label: 'Perempuan',
                            data: dpPerempuan.slice(0, n),
                            backgroundColor: 'rgba(231, 76, 60, 0.82)',
                            borderColor: '#c0392b',
                            borderWidth: 1,
                        }
                    ]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom' },
                        tooltip: {
                            callbacks: {
                                afterBody: function (items) {
                                    const idx = items[0].dataIndex;
                                    return ['Total: ' + dpTotal[idx]];
                                }
                            }
                        }
                    },
                    scales: {
                        x: { stacked: true, title: { display: true, text: 'Jumlah Pendaftar' }, ticks: { precision: 0 } },
                        y: { stacked: true }
                    }
                }
            });
        }
    })();

    // ===== DISTRIBUSI KABUPATEN - LAHIR =====
    (function () {
        const dklLabels    = <?= json_encode($dklLabels    ?? []) ?>;
        const dklProvinsi  = <?= json_encode($dklProvinsi  ?? []) ?>;
        const dklTotal     = <?= json_encode($dklTotal     ?? []) ?>;
        const dklLaki      = <?= json_encode($dklLaki      ?? []) ?>;
        const dklPerempuan = <?= json_encode($dklPerempuan ?? []) ?>;

        const chartCtx = document.getElementById('chartKabupatenLahir');
        if (chartCtx && dklLabels.length > 0) {
            const n = Math.min(20, dklLabels.length);
            const labels = dklLabels.slice(0, n).map((l, i) => {
                const prov = dklProvinsi[i] ? ' (' + dklProvinsi[i].replace(/^Provinsi\s+/i, '').substring(0, 12) + ')' : '';
                const full = l + prov;
                return full.length > 30 ? full.substring(0, 28) + '…' : full;
            });
            new Chart(chartCtx, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [
                        {
                            label: 'Laki-laki',
                            data: dklLaki.slice(0, n),
                            backgroundColor: 'rgba(52, 152, 219, 0.82)',
                            borderColor: '#2980b9',
                            borderWidth: 1,
                        },
                        {
                            label: 'Perempuan',
                            data: dklPerempuan.slice(0, n),
                            backgroundColor: 'rgba(231, 76, 60, 0.82)',
                            borderColor: '#c0392b',
                            borderWidth: 1,
                        }
                    ]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom' },
                        tooltip: {
                            callbacks: {
                                afterBody: function (items) {
                                    const idx = items[0].dataIndex;
                                    return [
                                        'Provinsi: ' + (dklProvinsi[idx] || '-'),
                                        'Total: ' + dklTotal[idx]
                                    ];
                                }
                            }
                        }
                    },
                    scales: {
                        x: { stacked: true, title: { display: true, text: 'Jumlah Pendaftar' }, ticks: { precision: 0 } },
                        y: { stacked: true }
                    }
                }
            });
        }
    })();

    // ===== DISTRIBUSI KECAMATAN - DOMISILI =====
    (function () {
        const dkkLabels    = <?= json_encode($dkkLabels    ?? []) ?>;
        const dkkKota      = <?= json_encode($dkkKota      ?? []) ?>;
        const dkkTotal     = <?= json_encode($dkkTotal     ?? []) ?>;
        const dkkLaki      = <?= json_encode($dkkLaki      ?? []) ?>;
        const dkkPerempuan = <?= json_encode($dkkPerempuan ?? []) ?>;

        const chartCtx = document.getElementById('chartKecamatanDomisili');
        if (chartCtx && dkkLabels.length > 0) {
            const n = Math.min(20, dkkLabels.length);
            const labels = dkkLabels.slice(0, n).map((l, i) => {
                const kota = dkkKota[i] ? ' (' + dkkKota[i].replace(/^Kabupaten\s+/i, 'Kab. ').replace(/^Kota\s+/i, 'Kota ') + ')' : '';
                const full = l + kota;
                return full.length > 28 ? full.substring(0, 26) + '…' : full;
            });
            new Chart(chartCtx, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [
                        {
                            label: 'Laki-laki',
                            data: dkkLaki.slice(0, n),
                            backgroundColor: 'rgba(52, 152, 219, 0.82)',
                            borderColor: '#2980b9',
                            borderWidth: 1,
                        },
                        {
                            label: 'Perempuan',
                            data: dkkPerempuan.slice(0, n),
                            backgroundColor: 'rgba(231, 76, 60, 0.82)',
                            borderColor: '#c0392b',
                            borderWidth: 1,
                        }
                    ]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom' },
                        tooltip: {
                            callbacks: {
                                afterBody: function (items) {
                                    const idx = items[0].dataIndex;
                                    return [
                                        'Kabupaten/Kota: ' + (dkkKota[idx] || '-'),
                                        'Total: ' + dkkTotal[idx]
                                    ];
                                }
                            }
                        }
                    },
                    scales: {
                        x: { stacked: true, title: { display: true, text: 'Jumlah Pendaftar' }, ticks: { precision: 0 } },
                        y: { stacked: true }
                    }
                }
            });
        }
    })();

    // ===== PETA INTERAKTIF: Distribusi Provinsi (Leaflet Map) =====
    (function () {
        const dpLabels    = <?= json_encode($dpLabels    ?? []) ?>;
        const dpTotal     = <?= json_encode($dpTotal     ?? []) ?>;
        const dpdLabels   = <?= json_encode($dpdLabels   ?? []) ?>;
        const dpdTotal    = <?= json_encode($dpdTotal    ?? []) ?>;
        const domisiliPoints = <?= json_encode(array_map(function($p) {
            return [
                'id'                  => (int)$p['id'],
                'nama_lengkap'        => htmlspecialchars($p['nama_lengkap'],        ENT_QUOTES, 'UTF-8'),
                'lat'                 => (float)$p['lat_domisili'],
                'lon'                 => (float)$p['lon_domisili'],
                'desa_domisili'       => htmlspecialchars($p['desa_domisili']       ?? '', ENT_QUOTES, 'UTF-8'),
                'kecamatan_domisili'  => htmlspecialchars($p['kecamatan_domisili']  ?? '', ENT_QUOTES, 'UTF-8'),
                'kota_domisili'       => htmlspecialchars($p['kota_domisili']       ?? '', ENT_QUOTES, 'UTF-8'),
                'provinsi_domisili'   => htmlspecialchars($p['provinsi_domisili']   ?? '', ENT_QUOTES, 'UTF-8'),
            ];
        }, $domisiliPoints ?? [])) ?>;
        const sekolahLat  = <?= (float)($sekolahLat  ?? 0) ?>;
        const sekolahLon  = <?= (float)($sekolahLon  ?? 0) ?>;
        const sekolahNama = <?= json_encode(htmlspecialchars($sekolahNama ?? 'Sekolah', ENT_QUOTES, 'UTF-8')) ?>;

        // Koordinat geografis pusat kota/provinsi di Indonesia
        const provinceCoordinates = {
            'Aceh': [-5.55, 95.32], 'Sumatera Utara': [1.36, 99.07], 'Sumatera Barat': [-0.87, 100.40],
            'Riau': [0.52, 101.45], 'Jambi': [-1.59, 103.64], 'Sumatera Selatan': [-2.94, 104.74],
            'Kepulauan Riau': [0.77, 104.60], 'Bengkulu': [-3.66, 102.19], 'Lampung': [-4.54, 105.27],
            'DKI Jakarta': [-6.17, 106.82], 'Jawa Barat': [-6.91, 107.61], 'Jawa Tengah': [-7.29, 110.36],
            'DI Yogyakarta': [-7.79, 110.37], 'Jawa Timur': [-7.55, 112.75], 'Banten': [-6.40, 106.03],
            'Bali': [-8.65, 115.21], 'Nusa Tenggara Barat': [-8.65, 117.28], 'Nusa Tenggara Timur': [-8.68, 121.08],
            'Kalimantan Barat': [0.03, 109.34], 'Kalimantan Tengah': [-1.97, 113.82], 'Kalimantan Selatan': [-3.74, 114.59],
            'Kalimantan Timur': [0.50, 116.76], 'Sulawesi Utara': [1.53, 125.00], 'Sulawesi Tengah': [-1.43, 120.26],
            'Sulawesi Tenggara': [-4.04, 122.20], 'Sulawesi Selatan': [-5.15, 119.43], 'Maluku': [-3.20, 130.14],
            'Maluku Utara': [1.64, 128.77], 'Papua Barat': [-1.32, 131.26], 'Papua': [-4.27, 135.12],
            'Papua Pegunungan': [-3.67, 138.87], 'Papua Tengah': [-4.90, 133.43], 'Papua Selatan': [-7.71, 134.71],
            'Kota Bandung': [-6.92, 107.61], 'Kota Surabaya': [-7.25, 112.75], 'Kota Medan': [3.20, 98.67],
            'Kota Makassar': [-5.37, 119.43], 'Kota Palembang': [-2.92, 104.75], 'Kota Semarang': [-6.97, 110.42],
            'Kota Denpasar': [-8.67, 115.21], 'Kota Pontianak': [0.03, 109.34], 'Kota Banjarmasin': [-3.32, 114.59],
            'Kota Manado': [1.49, 124.84], 'Kota Pekanbaru': [0.51, 101.43], 'Kota Batam': [1.13, 104.70],
            'Kota Yogyakarta': [-7.80, 110.37], 'Kota Surakarta': [-7.56, 110.82], 'Kota Malang': [-7.98, 112.63],
            'Kota Tangerang': [-6.18, 106.63], 'Kota Bekasi': [-6.24, 107.00], 'Kota Bogor': [-6.59, 106.79],
            'Kota Depok': [-6.40, 106.82], 'Kota Cirebon': [-6.70, 108.55], 'Kabupaten Kediri': [-7.26, 111.87],
            'Kabupaten Kudus': [-6.90, 110.82], 'Kabupaten Pati': [-6.76, 111.13], 'Kabupaten Jepara': [-6.89, 110.65],
            'Kabupaten Blitar': [-8.09, 112.19], 'Kabupaten Probolinggo': [-7.75, 113.22]
        };

        // Initialize Leaflet Map
        const map = L.map('mapBubbleProvinsi').setView([-2.35, 113.92], 5); // Center on Indonesia

        // Add tile layer (OpenStreetMap)
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap contributors',
            maxZoom: 19,
            minZoom: 4
        }).addTo(map);

        // Add country/island boundaries (simple GeoJSON)
        const addSimpleBoundaries = () => {
            // This adds subtle background shading for Indonesia
            const indonesiaBounds = [
                [6, 95], [6, 141], [-11, 141], [-11, 95], [6, 95]
            ];
            L.polyline(indonesiaBounds, {
                color: '#ddd',
                weight: 1,
                opacity: 0.5,
                dashArray: '5, 5'
            }).addTo(map);
        };
        addSimpleBoundaries();

        // Max value for scaling bubble size
        const allValues = [...dpTotal, ...dpdTotal].filter(v => v > 0);
        const maxValue = Math.max(...allValues, 1);

        // Helper function to scale bubble radius
        const scaleBubbleRadius = (value) => {
            return 8 + (value / maxValue) * 50;
        };

        // Helper function to get color for category
        const getColor = (category) => {
            return category === 'lahir' ? '#3498db' : '#e74c3c';
        };

        const getCategory = (category) => {
            return category === 'lahir' ? 'Tempat Lahir' : 'Domisili';
        };

        // ── Titik Sekolah ──────────────────────────────────────────────────
        if (sekolahLat !== 0 && sekolahLon !== 0) {
            // Marker sekolah (bintang/ikon tanda lokasi)
            const sekolahIcon = L.divIcon({
                className: '',
                html: `<div style="
                    width: 28px; height: 28px;
                    background: #f39c12;
                    border: 3px solid #e67e22;
                    border-radius: 50% 50% 50% 0;
                    transform: rotate(-45deg);
                    box-shadow: 0 2px 6px rgba(0,0,0,0.4);
                "><div style="
                    position:absolute; top:50%; left:50%;
                    transform: translate(-50%,-50%) rotate(45deg);
                    font-size:13px; line-height:1;
                ">🏫</div></div>`,
                iconSize: [28, 28],
                iconAnchor: [14, 28],
                popupAnchor: [0, -30]
            });

            L.marker([sekolahLat, sekolahLon], { icon: sekolahIcon })
                .bindPopup(`<div style="font-size:13px; min-width:180px;">
                    <strong style="color:#e67e22;">🏫 Lokasi Sekolah</strong><br>
                    <strong>${sekolahNama}</strong><br>
                    <span style="color:#7f8c8d;font-size:11px;">lat: ${sekolahLat}, lon: ${sekolahLon}</span>
                </div>`)
                .bindTooltip(`📍 ${sekolahNama}`, { permanent: false, direction: 'top' })
                .addTo(map);

            // Lingkaran radius 10 km di sekitar sekolah
            L.circle([sekolahLat, sekolahLon], {
                radius: 10000,
                color: '#e67e22',
                weight: 2,
                opacity: 0.7,
                fill: true,
                fillColor: '#f39c12',
                fillOpacity: 0.08,
                dashArray: '6, 4'
            }).bindTooltip('Radius 10 km dari Sekolah', { sticky: true })
              .addTo(map);

            // Lingkaran radius 15 km di sekitar sekolah
            L.circle([sekolahLat, sekolahLon], {
                radius: 15000,
                color: '#27ae60',
                weight: 2,
                opacity: 0.7,
                fill: true,
                fillColor: '#2ecc71',
                fillOpacity: 0.05,
                dashArray: '8, 5'
            }).bindTooltip('Radius 15 km dari Sekolah', { sticky: true })
              .addTo(map);

            // Lingkaran radius 20 km di sekitar sekolah
            L.circle([sekolahLat, sekolahLon], {
                radius: 20000,
                color: '#2980b9',
                weight: 2,
                opacity: 0.6,
                fill: true,
                fillColor: '#3498db',
                fillOpacity: 0.04,
                dashArray: '10, 6'
            }).bindTooltip('Radius 20 km dari Sekolah', { sticky: true })
              .addTo(map);

            // Atur view peta ke area sekolah jika data domisili tidak ada
            if (dpdLabels.length === 0 && dpLabels.length === 0) {
                map.setView([sekolahLat, sekolahLon], 10);
            }
        }

        // Add Tempat Lahir bubbles (Blue)
        dpLabels.forEach((provinsi, idx) => {
            const coords = provinceCoordinates[provinsi];
            if (!coords) return; // Skip if no coordinates

            const total = dpTotal[idx];
            const radius = scaleBubbleRadius(total);

            const circle = L.circleMarker([coords[0], coords[1]], {
                radius: radius,
                fillColor: '#3498db',
                color: '#2980b9',
                weight: 2,
                opacity: 0.8,
                fillOpacity: 0.6,
                className: 'bubble-marker'
            }).addTo(map);

            // Popup on click
            circle.bindPopup(`
                <div style="font-size: 12px; min-width: 180px;">
                    <strong style="color: #2980b9;">🔵 Tempat Lahir</strong><br>
                    <strong>${provinsi}</strong><br>
                    <span style="color: #3498db;">Jumlah Pendaftar: <strong>${total}</strong></span><br>
                    <span style="color: #7f8c8d; font-size: 10px;">Klik untuk detail</span>
                </div>
            `);

            // Tooltip on hover
            circle.bindTooltip(`${provinsi}: ${total} pendaftar`, { className: 'bubble-tooltip' });
        });

        // Add Domisili bubbles (Red) — per-provinsi (fallback untuk yang tidak punya koordinat tepat)
        dpdLabels.forEach((provinsi, idx) => {
            const coords = provinceCoordinates[provinsi];
            if (!coords) return; // Skip if no coordinates

            const total = dpdTotal[idx];
            const radius = scaleBubbleRadius(total);

            // Offset slightly to avoid overlap with Tempat Lahir
            const offsetCoords = [coords[0] + 0.3, coords[1] + 0.3];

            const circle = L.circleMarker(offsetCoords, {
                radius: radius,
                fillColor: '#e74c3c',
                color: '#c0392b',
                weight: 2,
                opacity: 0.5,
                fillOpacity: 0.35,
                className: 'bubble-marker',
                dashArray: '4, 3'
            }).addTo(map);

            // Popup on click
            circle.bindPopup(`
                <div style="font-size: 12px; min-width: 180px;">
                    <strong style="color: #c0392b;">🔴 Domisili (Provinsi)</strong><br>
                    <strong>${provinsi}</strong><br>
                    <span style="color: #e74c3c;">Jumlah Pendaftar: <strong>${total}</strong></span><br>
                    <span style="color: #7f8c8d; font-size: 10px;">Pusat provinsi — estimasi</span>
                </div>
            `);

            // Tooltip on hover
            circle.bindTooltip(`${provinsi}: ${total} pendaftar (estimasi)`, { className: 'bubble-tooltip' });
        });

        // ── Titik Domisili Individual (koordinat tepat per pendaftar) ───────
        domisiliPoints.forEach(p => {
            L.circleMarker([p.lat, p.lon], {
                radius: 6,
                fillColor: '#c0392b',
                color: '#7b241c',
                weight: 1,
                opacity: 0.9,
                fillOpacity: 0.8,
                className: 'domisili-point-marker'
            }).bindPopup(`
                <div>
                    <div class="popup-header">
                        <strong style="color:#c0392b;">📍 Domisili</strong>
                        <a href="<?= htmlspecialchars(url('/admin/ppdb/calon-siswa')) ?>/${p.id}" 
                           class="popup-detail-btn" 
                           title="Lihat Detail Pendaftar">
                            <i class="fas fa-eye"></i>
                        </a>
                    </div>
                    <div style="font-size:12px;">
                        <div style="margin-bottom: 4px;"><strong>${p.nama_lengkap}</strong></div>
                        <div style="color:#555; font-size:11px; margin-bottom: 3px;">${p.desa_domisili ? p.desa_domisili + ', ' : ''}${p.kecamatan_domisili}</div>
                        <div style="color:#7f8c8d; font-size:10px;">${p.kota_domisili}, ${p.provinsi_domisili}</div>
                    </div>
                </div>
            `).bindTooltip(p.nama_lengkap, { className: 'bubble-tooltip' })
              .addTo(map);
        });

        // Add legend
        const legend = L.control({ position: 'bottomright' });
        legend.onAdd = function (map) {
            const div = L.DomUtil.create('div', 'info legend');
            div.style.backgroundColor = 'white';
            div.style.padding = '10px';
            div.style.borderRadius = '5px';
            div.style.boxShadow = '0 0 15px rgba(0,0,0,0.2)';
            div.style.fontSize = '12px';
            div.style.lineHeight = '1.6';

            const showSchool = sekolahLat !== 0 && sekolahLon !== 0;
            div.innerHTML = `
                <div style="font-weight: bold; margin-bottom: 8px;">Legenda</div>
                ${showSchool ? `
                <div style="margin-bottom: 6px;">
                    <span style="display:inline-block;width:14px;height:14px;background:#f39c12;border:2px solid #e67e22;border-radius:50% 50% 50% 0;transform:rotate(-45deg);margin-right:8px;vertical-align:middle;"></span>
                    <span>Sekolah + Radius 10 km</span>
                </div>` : ''}
                <div style="margin-bottom: 6px;">
                    <span style="display: inline-block; width: 12px; height: 12px; background-color: #3498db; border: 2px solid #2980b9; border-radius: 50%; margin-right: 6px; vertical-align: middle;"></span>
                    <span>Tempat Lahir — per provinsi (biru)</span>
                </div>
                <div style="margin-bottom: 6px;">
                    <span style="display: inline-block; width: 12px; height: 12px; background-color: rgba(231,76,60,0.4); border: 2px dashed #c0392b; border-radius: 50%; margin-right: 6px; vertical-align: middle;"></span>
                    <span>Domisili — per provinsi, estimasi (merah pudar)</span>
                </div>
                <div style="margin-bottom: 6px;">
                    <span style="display: inline-block; width: 10px; height: 10px; background-color: #c0392b; border: 1.5px solid #7b241c; border-radius: 50%; margin-right: 8px; vertical-align: middle;"></span>
                    <span>Domisili — koordinat tepat per pendaftar</span>
                </div>
                <div style="margin-top: 8px; padding-top: 8px; border-top: 1px solid #eee; font-size: 11px; color: #7f8c8d;">
                    Ukuran bubble menunjukkan jumlah pendaftar per provinsi
                </div>
            `;

            return div;
        };
        legend.addTo(map);

        // Add scale control
        L.control.scale().addTo(map);
    })();

</script>

<style>
.card-stats {
    position: relative;
    border-left: 3px solid #3498db;
}

.card-stats .card-header {
    background: transparent;
    border-bottom: 1px solid rgba(0, 0, 0, 0.1);
}

.card-stats .card-body {
    padding: 1.5rem;
}

.progress {
    background-color: #f5f5f5;
}

/* Leaflet Map Styling */
.bubble-marker {
    cursor: pointer;
    transition: all 0.2s ease;
}

.bubble-marker:hover {
    opacity: 1 !important;
    weight: 3 !important;
    fill-opacity: 0.8 !important;
}

.bubble-tooltip {
    background-color: rgba(0, 0, 0, 0.85) !important;
    color: white !important;
    border-radius: 4px !important;
    padding: 6px 8px !important;
    font-size: 12px !important;
    font-weight: 500 !important;
    border: none !important;
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.3) !important;
}

.leaflet-popup {
    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
}

.leaflet-popup-content {
    margin: 5px;
}

.leaflet-popup-content-wrapper {
    border-radius: 6px;
    box-shadow: 0 3px 12px rgba(0, 0, 0, 0.2);
}

.leaflet-popup-content-wrapper .popup-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 8px;
    padding-bottom: 8px;
    border-bottom: 1px solid #e0e0e0;
}

.leaflet-popup-content-wrapper .popup-detail-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 32px;
    height: 32px;
    background-color: #2980b9;
    color: white;
    border: none;
    border-radius: 4px;
    cursor: pointer;
    text-decoration: none;
    font-size: 14px;
    transition: all 0.2s ease;
    flex-shrink: 0;
}

.leaflet-popup-content-wrapper .popup-detail-btn:hover {
    background-color: #1a5490;
    transform: scale(1.1);
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.2);
}

.info.legend {
    background-color: white !important;
    border-radius: 5px !important;
}

/* Map container adjustments */
#mapBubbleProvinsi {
    border-radius: 4px;
    background-color: #f0f0f0;
}

#mapBubbleProvinsi .leaflet-container {
    font-family: inherit;
}
</style>

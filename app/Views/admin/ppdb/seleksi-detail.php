<?php
/**
 * View: Detail Seleksi PPDB (Admin)
 * Path: app/Views/admin/ppdb/seleksi-detail.php
 */
?>

<div class="container-fluid mt-4">
    <?php include APP_PATH . '/Views/partials/ppdb_admin_nav.php'; ?>
    <!-- Header -->
    <div class="row mb-4">
        <div class="col-md-8">
            <h3 class="page-title">
                <i class="fas fa-chart-pie"></i>
                Detail Periode Seleksi
            </h3>
            <p class="text-muted">
                <?= htmlspecialchars($seleksi['tahun_ajaran']) ?> - 
                <?= htmlspecialchars($seleksi['nama'] ?? 'Reguler') ?>
            </p>
        </div>
        <div class="col-md-4 text-end">
            <a href="<?= url('/admin/ppdb/seleksi') ?>" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Kembali
            </a>
        </div>
    </div>

    <!-- Info Periode -->
    <div class="row mb-4">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Informasi Periode</h5>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-sm-5">
                            <label class="form-label text-muted small fw-bold">Tahun Ajaran</label>
                            <p><?= htmlspecialchars($seleksi['tahun_ajaran']) ?></p>
                        </div>
                        <div class="col-sm-7">
                            <label class="form-label text-muted small fw-bold">Nama Periode</label>
                            <p><?= htmlspecialchars($seleksi['nama'] ?? 'Reguler') ?></p>
                        </div>
                    </div>
                    <hr />
                    <div class="row mb-3">
                        <div class="col-sm-6">
                            <label class="form-label text-muted small fw-bold">Tanggal Mulai</label>
                            <p><?= date('d/m/Y H:i', strtotime($seleksi['tanggal_mulai'])) ?></p>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label text-muted small fw-bold">Tanggal Selesai</label>
                            <p><?= date('d/m/Y H:i', strtotime($seleksi['tanggal_selesai'])) ?></p>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-sm-12">
                            <label class="form-label text-muted small fw-bold">Tanggal Pengumuman</label>
                            <p><?= date('d/m/Y H:i', strtotime($seleksi['tanggal_pengumuman'])) ?></p>
                        </div>
                    </div>
                    <?php if (!empty($seleksi['keterangan'])): ?>
                    <hr />
                    <div>
                        <label class="form-label text-muted small fw-bold">Keterangan</label>
                        <p><?= nl2br(htmlspecialchars($seleksi['keterangan'])) ?></p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Status -->
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Status</h5>
                </div>
                <div class="card-body">
                    <?php
                    $now = new DateTime();
                    $start = new DateTime($seleksi['tanggal_mulai']);
                    $end = new DateTime($seleksi['tanggal_selesai']);
                    $announce = new DateTime($seleksi['tanggal_pengumuman']);
                    
                    if ($now < $start) {
                        $currentStatus = 'Belum Dimulai';
                        $currentBadge = 'secondary';
                        $canProcess = false;
                    } elseif ($now < $end) {
                        $currentStatus = 'Pendaftaran Aktif';
                        $currentBadge = 'primary';
                        $canProcess = false;
                    } elseif ($now < $announce) {
                        $currentStatus = 'Processing Seleksi';
                        $currentBadge = 'warning';
                        $canProcess = true;
                    } else {
                        $currentStatus = 'Sudah Diumumkan';
                        $currentBadge = 'success';
                        $canProcess = false;
                    }
                    ?>
                    <div class="mb-4 text-center">
                        <p class="small text-muted">Status Saat Ini</p>
                        <span class="badge bg-<?= $currentBadge ?> p-3" style="font-size: 16px;">
                            <?= $currentStatus ?>
                        </span>
                    </div>

                    <hr />

                    <!-- Timeline -->
                    <div class="small">
                        <div class="mb-3">
                            <i class="fas fa-check-circle text-success"></i>
                            <strong>Mulai:</strong>
                            <span class="float-end"><?= date('d/m', strtotime($seleksi['tanggal_mulai'])) ?></span>
                        </div>
                        <div class="mb-3">
                            <i class="fas fa-check-circle text-success"></i>
                            <strong>Selesai:</strong>
                            <span class="float-end"><?= date('d/m', strtotime($seleksi['tanggal_selesai'])) ?></span>
                        </div>
                        <div class="mb-3">
                            <i class="fas fa-<?= $now >= $announce ? 'check-circle text-success' : 'clock text-warning' ?>"></i>
                            <strong>Pengumuman:</strong>
                            <span class="float-end"><?= date('d/m', strtotime($seleksi['tanggal_pengumuman'])) ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Statistics -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h4 class="card-title text-primary mb-0"><?= (int)$statistik['total_calon'] ?></h4>
                    <p class="text-muted small mb-0">Total Pendaftar</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h4 class="card-title text-success mb-0"><?= (int)$statistik['diterima'] ?></h4>
                    <p class="text-muted small mb-0">Diterima</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h4 class="card-title text-danger mb-0"><?= (int)$statistik['ditolak'] ?></h4>
                    <p class="text-muted small mb-0">Ditolak</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h4 class="card-title text-warning mb-0"><?= (int)$statistik['cadangan'] ?></h4>
                    <p class="text-muted small mb-0">Cadangan</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Actions -->
    <div class="row mb-4">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Tindakan</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <!-- View Calon -->
                        <div class="col-md-3 mb-3">
                            <div class="card card-action h-100">
                                <div class="card-body text-center">
                                    <i class="fas fa-users fa-3x text-info mb-3"></i>
                                    <h6 class="card-title">Lihat Calon Siswa</h6>
                                    <p class="small text-muted">Kelola data calon siswa</p>
                                    <a href="<?= url('/admin/ppdb/seleksi/' . (int)$seleksi['id'] . '/calon') ?>" 
                                       class="btn btn-sm btn-info mt-2">
                                        Lihat Tabel
                                    </a>
                                </div>
                            </div>
                        </div>

                        <!-- Process Selection -->
                        <div class="col-md-3 mb-3">
                            <div class="card card-action h-100">
                                <div class="card-body text-center">
                                    <i class="fas fa-tasks fa-3x text-warning mb-3"></i>
                                    <h6 class="card-title">Proses Seleksi</h6>
                                    <p class="small text-muted">Jalankan pemeringkatan otomatis</p>
                                    <?php if ($canProcess): ?>
                                    <a href="<?= url('/admin/ppdb/seleksi/' . (int)$seleksi['id'] . '/proses') ?>" 
                                       class="btn btn-sm btn-warning mt-2">
                                        Mulai Proses
                                    </a>
                                    <?php else: ?>
                                    <button class="btn btn-sm btn-secondary mt-2" disabled title="Hanya tersedia setelah pendaftaran selesai">
                                        Terkunci
                                    </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- View Results -->
                        <div class="col-md-3 mb-3">
                            <div class="card card-action h-100">
                                <div class="card-body text-center">
                                    <i class="fas fa-chart-line fa-3x text-primary mb-3"></i>
                                    <h6 class="card-title">Lihat Hasil</h6>
                                    <p class="small text-muted">Ranking dan keputusan seleksi</p>
                                    <a href="<?= url('/admin/ppdb/seleksi/' . (int)$seleksi['id'] . '/hasil') ?>" 
                                       class="btn btn-sm btn-primary mt-2">
                                        Lihat Hasil
                                    </a>
                                </div>
                            </div>
                        </div>

                        <!-- Announce Results -->
                        <div class="col-md-3 mb-3">
                            <div class="card card-action h-100">
                                <div class="card-body text-center">
                                    <i class="fas fa-bullhorn fa-3x text-success mb-3"></i>
                                    <h6 class="card-title">Umumkan Hasil</h6>
                                    <p class="small text-muted">Publikasikan ke calon siswa</p>
                                    <?php if ($now >= $announce): ?>
                                    <button type="button" class="btn btn-sm btn-success mt-2" id="btnAnnounce"
                                            <?= isset($seleksi['announced_at']) ? 'disabled title="Sudah diumumkan"' : '' ?>>
                                        <?= isset($seleksi['announced_at']) ? 'Sudah Diumumkan' : 'Umumkan Sekarang' ?>
                                    </button>
                                    <?php else: ?>
                                    <button class="btn btn-sm btn-secondary mt-2" disabled title="Hanya setelah tanggal pengumuman">
                                        Terkunci
                                    </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Edit Period -->
                        <div class="col-md-3 mb-3">
                            <div class="card card-action h-100">
                                <div class="card-body text-center">
                                    <i class="fas fa-edit fa-3x text-secondary mb-3"></i>
                                    <h6 class="card-title">Edit Periode</h6>
                                    <p class="small text-muted">Ubah data periode seleksi</p>
                                    <a href="<?= url('/admin/ppdb/seleksi/' . (int)$seleksi['id'] . '/edit') ?>" 
                                       class="btn btn-sm btn-secondary mt-2">
                                        Edit
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.card-action {
    transition: all 0.3s ease;
    border: 2px solid transparent;
}

.card-action:hover:not(:disabled) {
    border-color: #007bff;
    box-shadow: 0 0.5rem 1rem rgba(0, 123, 255, 0.15);
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const btnAnnounce = document.getElementById('btnAnnounce');
    
    if (btnAnnounce && !btnAnnounce.disabled) {
        btnAnnounce.addEventListener('click', async function() {
            if (confirm('Umumkan hasil seleksi ke semua calon siswa? Ini tidak bisa dibatalkan.')) {
                const announceBtn = this;
                announceBtn.disabled = true;
                announceBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Melapor...';
                
                try {
                    const response = await Api.post(
                        '<?= url('/admin/ppdb/seleksi/' . (int)$seleksi['id'] . '/announce') ?>',
                        {}
                    );
                    
                    if (response.success) {
                        UI.toast('Hasil berhasil diumumkan!', 'success');
                        setTimeout(() => location.reload(), 1500);
                    } else {
                        UI.toast(response.message || 'Gagal mengumumkan', 'error');
                        announceBtn.disabled = false;
                    }
                } catch (error) {
                    console.error('Error:', error);
                    UI.toast('Terjadi kesalahan', 'error');
                    announceBtn.disabled = false;
                }
            }
        });
    }
});
</script>

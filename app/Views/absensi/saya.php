<?php require_once __DIR__ . '/../layouts/header.php'; ?>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>📅 Absensi Saya</h2>
        <a href="/dashboard" class="btn btn-secondary">← Kembali ke Dashboard</a>
    </div>

    <?php if (isset($_SESSION['flash_error'])) : ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <?= htmlspecialchars($_SESSION['flash_error'], ENT_QUOTES); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['flash_error']); ?>
    <?php endif; ?>

    <div class="row mb-4">
        <div class="col-md-12">
            <div class="card shadow-sm">
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h5><?= htmlspecialchars($nama_lengkap ?? $_SESSION['user']['nama_lengkap'] ?? 'Siswa', ENT_QUOTES); ?></h5>
                            <?php if ($tahunAjaran) : ?>
                                <p class="text-muted mb-0">
                                    Tahun Ajaran: <strong><?= htmlspecialchars($tahunAjaran['tahun'], ENT_QUOTES); ?></strong> 
                                    - Semester <?= htmlspecialchars($tahunAjaran['semester'], ENT_QUOTES); ?>
                                </p>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-6 text-end">
                            <div class="d-inline-block text-center">
                                <h2 class="mb-0">
                                    <span class="badge <?= $persenKehadiran >= 75 ? 'bg-success' : ($persenKehadiran >= 50 ? 'bg-warning' : 'bg-danger'); ?>">
                                        <?= $persenKehadiran; ?>%
                                    </span>
                                </h2>
                                <small class="text-muted">Persentase Kehadiran</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php if ($persenKehadiran < 75) : ?>
        <div class="alert alert-warning">
            ⚠️ <strong>Peringatan:</strong> Persentase kehadiran Anda di bawah standar minimal (75%).
            Harap tingkatkan kehadiran untuk memenuhi syarat kelulusan.
        </div>
    <?php endif; ?>

    <div class="row mb-4">
        <div class="col-md-3 mb-3">
            <div class="card shadow-sm border-success">
                <div class="card-body text-center">
                    <div class="display-4 text-success">✅</div>
                    <h3 class="mt-2"><?= (int) $statistik['hadir']; ?></h3>
                    <p class="text-muted mb-0">Hadir</p>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card shadow-sm border-warning">
                <div class="card-body text-center">
                    <div class="display-4 text-warning">🤒</div>
                    <h3 class="mt-2"><?= (int) $statistik['sakit']; ?></h3>
                    <p class="text-muted mb-0">Sakit</p>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card shadow-sm border-info">
                <div class="card-body text-center">
                    <div class="display-4 text-info">📋</div>
                    <h3 class="mt-2"><?= (int) $statistik['izin']; ?></h3>
                    <p class="text-muted mb-0">Izin</p>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card shadow-sm border-danger">
                <div class="card-body text-center">
                    <div class="display-4 text-danger">❌</div>
                    <h3 class="mt-2"><?= (int) $statistik['alpa']; ?></h3>
                    <p class="text-muted mb-0">Alpa</p>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow">
        <div class="card-header bg-white">
            <h5 class="mb-0">Statistik Kehadiran Semester Ini</h5>
        </div>
        <div class="card-body">
            <?php if ((int) $statistik['total_hari'] === 0) : ?>
                <div class="alert alert-info mb-0">
                    🔭 Belum ada data absensi tercatat untuk semester ini.
                </div>
            <?php else : ?>
                <div class="mb-4">
                    <label class="form-label"><strong>Progress Kehadiran</strong></label>
                    <div class="progress" style="height: 30px;">
                        <div class="progress-bar <?= $persenKehadiran >= 75 ? 'bg-success' : ($persenKehadiran >= 50 ? 'bg-warning' : 'bg-danger'); ?>" 
                             role="progressbar" 
                             style="width: <?= $persenKehadiran; ?>%"
                             aria-valuenow="<?= $persenKehadiran; ?>" 
                             aria-valuemin="0" 
                             aria-valuemax="100">
                            <?= $persenKehadiran; ?>%
                        </div>
                    </div>
                    <small class="text-muted">
                        Hadir <?= (int) $statistik['hadir']; ?> dari <?= (int) $statistik['total_hari']; ?> hari
                    </small>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <h6 class="text-muted mb-3">Rincian Kehadiran</h6>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered">
                            <tbody>
                                <tr>
                                    <td><span class="badge bg-success">Hadir</span></td>
                                    <td class="text-end"><strong><?= (int) $statistik['hadir']; ?> hari</strong></td>
                                </tr>
                                <tr>
                                    <td><span class="badge bg-warning">Sakit</span></td>
                                    <td class="text-end"><strong><?= (int) $statistik['sakit']; ?> hari</strong></td>
                                </tr>
                                <tr>
                                    <td><span class="badge bg-info">Izin</span></td>
                                    <td class="text-end"><strong><?= (int) $statistik['izin']; ?> hari</strong></td>
                                </tr>
                                <tr>
                                    <td><span class="badge bg-danger">Alpa</span></td>
                                    <td class="text-end"><strong><?= (int) $statistik['alpa']; ?> hari</strong></td>
                                </tr>
                                <tr class="table-secondary">
                                    <td><strong>Total</strong></td>
                                    <td class="text-end"><strong><?= (int) $statistik['total_hari']; ?> hari</strong></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <h6 class="text-muted mb-3">Informasi</h6>
                        <div class="alert alert-secondary">
                            <ul class="mb-0">
                                <li>Standar kehadiran minimal: <strong>75%</strong></li>
                                <li>Kehadiran Anda saat ini: 
                                    <strong class="<?= $persenKehadiran >= 75 ? 'text-success' : 'text-danger'; ?>">
                                        <?= $persenKehadiran; ?>%
                                    </strong>
                                </li>
                                <?php if ($persenKehadiran < 75) : ?>
                                    <li class="text-danger">
                                        <strong>⚠️ Anda perlu meningkatkan kehadiran!</strong>
                                    </li>
                                <?php else : ?>
                                    <li class="text-success">
                                        <strong>✅ Kehadiran Anda sudah memenuhi standar</strong>
                                    </li>
                                <?php endif; ?>
                            </ul>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="row mt-4">
        <div class="col-md-12">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h6 class="text-muted">💡 Tips</h6>
                    <ul class="mb-0">
                        <li>Jaga kehadiran Anda minimal 75% untuk memenuhi syarat kelulusan</li>
                        <li>Jika sakit, segera sampaikan ke guru dengan surat keterangan dokter</li>
                        <li>Izin harus disampaikan sebelum hari pelaksanaan</li>
                        <li>Ketidakhadiran tanpa keterangan akan dicatat sebagai Alpa</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>


<?php
/**
 * View: Pengumuman Hasil Seleksi PPDB
 * Path: app/Views/ppdb/pengumuman.php
 */
?>

<div class="container mt-5">
    <div class="row mb-4">
        <div class="col-md-12">
            <div class="card card-header-warning">
                <div class="card-body text-center">
                    <h2 class="card-title mb-2">Pengumuman Hasil Seleksi PPDB</h2>
                    <p class="text-muted small mb-0">
                        Tahun Ajaran: <?= htmlspecialchars($tahunAjaran ?? '-'); ?>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Belum Ada Pengumuman -->
    <?php if ($statePengumuman === 'belum'): ?>
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="alert alert-warning text-center">
                <i class="fas fa-clock fa-2x mb-3"></i>
                <h5>Pengumuman Belum Diumumkan</h5>
                <p class="mb-0">
                    Pengumuman hasil seleksi akan diumumkan pada tanggal 
                    <strong><?= htmlspecialchars($tanggalPengumuman ?? '-'); ?></strong>
                </p>
            </div>
        </div>
    </div>

    <!-- Ada Pengumuman - Login untuk Melihat -->
    <?php elseif ($statePengumuman === 'login_required'): ?>
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="alert alert-info text-center">
                <i class="fas fa-sign-in-alt fa-2x mb-3"></i>
                <h5>Hasil Seleksi Sudah Diumumkan</h5>
                <p class="mb-3">
                    Silakan login untuk melihat hasil seleksi Anda
                </p>
                <a href="<?= url('/ppdb/login'); ?>" class="btn btn-primary">
                    <i class="fas fa-sign-in-alt"></i> Login Sekarang
                </a>
            </div>
        </div>
    </div>

    <!-- Sudah Login - Tampilkan Hasil -->
    <?php else: ?>
    <div class="row">
        <!-- Hasil Seleksi -->
        <div class="col-md-8">
            <div class="card mb-4">
                <div class="card-header bg-white border-bottom">
                    <h5 class="mb-0">Hasil Seleksi Anda</h5>
                </div>
                <div class="card-body">
                    <?php if ($hasilSeleksi === null): ?>
                    <div class="alert alert-warning">
                        <i class="fas fa-info-circle"></i>
                        Data hasil seleksi Anda tidak ditemukan. Silakan hubungi admin jika ada masalah.
                    </div>
                    <?php else: ?>
                    
                    <!-- Status Badge -->
                    <div class="mb-4 text-center">
                        <?php
                        $targetSeleksiName = $offerTargetSeleksiName ?? '';
                        $isPending = $offerIsPending ?? false;
                        if ($hasilSeleksi['status_seleksi'] === 'cadangan' && $targetSeleksiName !== '' && $isPending) {
                            $statusBadge = ['warning', 'Ditawari untuk menjadi Calon Peserta Test ' . $targetSeleksiName, 'fas fa-envelope-open-text'];
                        } elseif ($hasilSeleksi['status_seleksi'] === 'cadangan' && $targetSeleksiName !== '') {
                            $statusBadge = ['info', 'Calon Peserta Test ' . $targetSeleksiName, 'fas fa-user-check'];
                        } else {
                            $statusBadge = match($hasilSeleksi['status_seleksi']) {
                                'diterima' => ['success', 'DITERIMA', 'fas fa-check-circle'],
                                'ditolak' => ['danger',  'DITOLAK',  'fas fa-times-circle'],
                                'cadangan' => ['warning', 'CADANGAN', 'fas fa-hourglass-half'],
                                default => ['secondary', $hasilSeleksi['status_seleksi'], 'fas fa-circle']
                            };
                        }
                        ?>
                        <div class="badge badge-<?= $statusBadge[0]; ?> badge-lg p-3 mb-3">
                            <i class="<?= $statusBadge[2]; ?> me-2"></i>
                            <span style="font-size: 18px; font-weight: bold; white-space: normal;">
                                <?= $statusBadge[1]; ?>
                            </span>
                        </div>
                        <?php if ($isPending && $targetSeleksiName !== ''): ?>
                        <div class="mt-1">
                            <small class="text-muted">
                                Jika ingin menerima tawaran ini silahkan
                                <a href="<?= htmlspecialchars(url('/ppdb/email-temp'), ENT_QUOTES); ?>">
                                    <i class="fas fa-inbox me-1"></i>Buka Inbox
                                </a>
                            </small>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- Info Detail -->
                    <div class="row mb-4">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold text-muted">Nama Lengkap</label>
                            <p class="h6"><?= htmlspecialchars($calonSiswa['nama_lengkap'] ?? '-'); ?></p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold text-muted">Email</label>
                            <p class="h6"><?= htmlspecialchars($calonSiswa['email'] ?? '-'); ?></p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold text-muted">Nilai Tes</label>
                            <p class="h6">
                                <?php if (($hasilSeleksi['nilai_akhir'] ?? null) !== null): ?>
                                    <strong><?= number_format((float) $hasilSeleksi['nilai_akhir'], 2); ?></strong>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold text-muted">Ranking</label>
                            <p class="h6">
                                <?php if ($hasilSeleksi['urutan_rangking'] !== null): ?>
                                    <strong><?= (int) $hasilSeleksi['urutan_rangking']; ?></strong>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </p>
                        </div>
                    </div>

                    <!-- Catatan -->
                    <?php if (!empty($hasilSeleksi['catatan'])): ?>
                    <div class="alert alert-info mt-4">
                        <h6 class="mb-2"><i class="fas fa-sticky-note"></i> Catatan</h6>
                        <p class="mb-0"><?= nl2br(htmlspecialchars($hasilSeleksi['catatan'])); ?></p>
                    </div>
                    <?php endif; ?>

                    <?php endif; ?>
                </div>
            </div>

            <!-- Langkah Selanjutnya -->
            <?php if ($hasilSeleksi !== null && ($hasilSeleksi['status_seleksi'] ?? '') === 'diterima'): ?>
            <div class="card">
                <div class="card-header bg-white border-bottom">
                    <h5 class="mb-0">Langkah Selanjutnya</h5>
                </div>
                <div class="card-body">
                    <div class="timeline-vertical">
                        <!-- Step 1: Verifikasi Data -->
                        <div class="timeline-item">
                            <div class="timeline-point timeline-point-success">
                                <i class="fas fa-check"></i>
                            </div>
                            <div class="timeline-content">
                                <h6 class="mb-1">Verifikasi Data Pribadi</h6>
                                <p class="text-muted small mb-0">Pastikan semua data Anda sudah benar</p>
                            </div>
                        </div>

                        <!-- Step 2: Pembayaran -->
                        <div class="timeline-item">
                            <div class="timeline-point timeline-point-<?= $pembayaranStatus === 'verified' ? 'success' : 'warning'; ?>">
                                <i class="fas fa-<?= $pembayaranStatus === 'verified' ? 'check' : 'money-bill'; ?>"></i>
                            </div>
                            <div class="timeline-content">
                                <h6 class="mb-1">Pembayaran Biaya Pendaftaran</h6>
                                <p class="text-muted small mb-2">
                                    Nominal: <strong><?= number_format($nominalPembayaran ?? 0, 0, ',', '.'); ?></strong>
                                </p>
                                <?php if ($pembayaranStatus === 'verified'): ?>
                                <span class="badge bg-success">Sudah Dibayar</span>
                                <?php elseif ($pembayaranStatus === 'pending'): ?>
                                <a href="<?= url('/ppdb/pembayaran'); ?>" class="btn btn-sm btn-primary">
                                    <i class="fas fa-credit-card"></i> Lanjut Pembayaran
                                </a>
                                <?php else: ?>
                                <span class="text-danger small">Status belum jelas</span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Step 3: Registrasi Ulang -->
                        <div class="timeline-item">
                            <div class="timeline-point timeline-point-danger">
                                <i class="fas fa-pencil-alt"></i>
                            </div>
                            <div class="timeline-content">
                                <h6 class="mb-1">Registrasi Ulang</h6>
                                <p class="text-muted small mb-2">
                                    Finalisasi pendaftaran dan penerimaan sebagai siswa baru
                                </p>
                                <?php if ($pembayaranStatus === 'verified'): ?>
                                <a href="<?= url('/ppdb/registrasi-ulang'); ?>" class="btn btn-sm btn-success">
                                    <i class="fas fa-check-circle"></i> Registrasi Ulang
                                </a>
                                <?php else: ?>
                                <button class="btn btn-sm btn-secondary" disabled title="Selesaikan pembayaran terlebih dahulu">
                                    <i class="fas fa-lock"></i> Terkunci
                                </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Sidebar Info -->
        <div class="col-md-4">
            <!-- Petunjuk -->
            <div class="card card-info mb-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">Informasi Penting</h5>
                </div>
                <div class="card-body">
                    <ul class="list-unstyled small">
                        <li class="mb-2">
                            <i class="fas fa-info-circle text-info"></i>
                            Silakan periksa email Anda untuk pengumuman lebih lengkap
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-info-circle text-info"></i>
                            Hubungi admin jika ada pertanyaan atau kendala
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-info-circle text-info"></i>
                            Batas waktu registrasi ulang akan diberitahu melalui email
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Kontak -->
            <div class="card card-contact">
                <div class="card-header">
                    <h5 class="card-title mb-0">Hubungi Kami</h5>
                </div>
                <div class="card-body">
                    <p class="small">
                        Untuk bantuan atau pertanyaan mengenai hasil seleksi, silakan hubungi:
                    </p>
                    <ul class="list-unstyled small">
                        <li class="mb-2">
                            <i class="fas fa-phone"></i> 
                            <strong><?= htmlspecialchars($hcPhone ?? '(Hubungi Admin)'); ?></strong>
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-envelope"></i>
                            <strong><?= htmlspecialchars($hcEmail ?? 'admin@sekolah.id'); ?></strong>
                        </li>
                        <li>
                            <i class="fas fa-map-marker-alt"></i>
                            <strong><?= htmlspecialchars($hcAddress ?? 'Kantor Sekolah'); ?></strong>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<style>
.badge-lg {
    display: inline-block;
}

.timeline-vertical {
    position: relative;
    padding-left: 30px;
}

.timeline-item {
    position: relative;
    padding-bottom: 20px;
    margin-bottom: 20px;
}

.timeline-item:not(:last-child)::before {
    content: '';
    position: absolute;
    left: -22px;
    top: 30px;
    width: 2px;
    height: calc(100% + 10px);
    background-color: #e0e0e0;
}

.timeline-point {
    position: absolute;
    left: -30px;
    top: 0;
    width: 24px;
    height: 24px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 12px;
    color: white;
}

.timeline-point-success {
    background-color: #28a745;
}

.timeline-point-warning {
    background-color: #ffc107;
    color: #333;
}

.timeline-point-danger {
    background-color: #dc3545;
}

.timeline-content {
    margin-top: -5px;
}

.badge-success {
    background-color: #28a745 !important;
}

.badge-danger {
    background-color: #dc3545 !important;
}

.badge-warning {
    background-color: #ffc107 !important;
    color: #333 !important;
}
</style>

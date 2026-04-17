<?php
/**
 * View: Dashboard Calon Siswa
 * Path: app/Views/ppdb/dashboard.php
 *
 * Data from controller:
 * - $calon: array - data calon siswa (dengan relasi tahun ajaran)
 * - $berkas: array - daftar berkas calon
 * - $berkasLengkap: bool - apakah berkas sudah lengkap
 * - $hasilSeleksi: array|null - hasil seleksi (jika ada)
 * - $pembayaran: array|null - info pembayaran (jika ada)
 * - $seleksi: array|null - periode seleksi aktif
 */
?>

<?php if (!empty($_SESSION['impersonating_as_calon'])): ?>
<div class="alert alert-warning alert-dismissible mb-0 rounded-0 border-0 border-bottom border-warning" style="position:sticky;top:0;z-index:1050;">
    <div class="container-fluid d-flex align-items-center justify-content-between">
        <span>
            <i class="fas fa-user-secret me-2"></i>
            Anda sedang melihat sebagai <strong><?= htmlspecialchars($_SESSION['user']['nama_lengkap'] ?? '') ?></strong>
            (Login As Admin)
        </span>
        <form method="POST" action="<?= url('/admin/ppdb/exit-impersonate') ?>">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES) ?>">
            <button type="submit" class="btn btn-sm btn-warning">
                <i class="fas fa-arrow-left me-1"></i> Kembali ke Admin
            </button>
        </form>
    </div>
</div>
<?php endif; ?>

<div id="ppdb-app"
     class="container-fluid mt-4"
     data-upload-url="<?= htmlspecialchars(url('/ppdb/berkas/upload'), ENT_QUOTES) ?>">
    <!-- Header Section -->
    <div class="row mb-4">
        <div class="col-md-8">
            <h2>
                <i class="fas fa-user-circle"></i> Dashboard PPDB
            </h2>
            <p class="text-muted">
                Halo, <strong><?= htmlspecialchars($calon['nama_lengkap'] ?? '') ?></strong>!
            </p>
        </div>
        <div class="col-md-4 text-end">
            <a href="<?= htmlspecialchars(url('/ppdb/email-temp'), ENT_QUOTES, 'UTF-8') ?>" class="btn btn-sm btn-outline-primary me-2">
                <i class="fas fa-envelope"></i> Inbox Email Saya
            </a>
            <form method="GET" action="<?= url('/ppdb/logout') ?>" style="display: inline;">
                <button type="submit" class="btn btn-sm btn-outline-danger">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </button>
            </form>
        </div>
    </div>

    <!-- Progress Bar -->
    <div class="row mb-4">
        <div class="col-md-12">
            <div class="card card-progress">
                <div class="card-body">
                    <h6 class="mb-3">Status Pendaftaran</h6>
                    <div class="progress" style="height: 25px;">
                        <?php
                        $statusPercentages = [
                            'draft' => 0,
                            'lengkap' => 25,
                            'seleksi' => 50,
                            'diterima' => 75,
                            'aktif' => 100,
                            'ditolak' => 100,
                        ];
                        $currentPercent = $statusPercentages[$calon['status']] ?? 0;
                        ?>
                        <div 
                            class="progress-bar progress-bar-striped" 
                            role="progressbar" 
                            style="width: <?= $currentPercent ?>%"
                        >
                            <?= $currentPercent ?>%
                        </div>
                    </div>
                    <p class="small text-muted mt-2 mb-0">
                        Status saat ini: 
                        <strong class="text-uppercase"><?= htmlspecialchars($calon['status'] ?? '') ?></strong>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Left Column -->
        <div class="col-md-8">
            <!-- 1. Data Calon -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-info-circle"></i> Data Pribadi</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <p class="small text-muted">Nama Lengkap</p>
                            <p class="fw-bold"><?= htmlspecialchars($calon['nama_lengkap']) ?></p>
                        </div>
                        <div class="col-md-6">
                            <p class="small text-muted">Email</p>
                            <p class="fw-bold"><?= htmlspecialchars($calon['email']) ?></p>
                        </div>
                        <div class="col-md-6">
                            <p class="small text-muted">No. HP</p>
                            <p class="fw-bold"><?= htmlspecialchars($calon['no_hp']) ?></p>
                        </div>
                        <div class="col-md-6">
                            <p class="small text-muted">Tanggal Lahir</p>
                            <p class="fw-bold"><?= date('d-m-Y', strtotime($calon['tanggal_lahir'] ?? '')) ?></p>
                        </div>
                        <div class="col-md-6">
                            <p class="small text-muted">Tempat Lahir</p>
                            <p class="fw-bold"><?= htmlspecialchars($calon['tempat_lahir'] ?? '-') ?></p>
                            <?php
                                $lahirParts = array_filter([
                                    $calon['desa_lahir']      ?? '',
                                    $calon['kecamatan_lahir'] ?? '',
                                    $calon['kota_lahir']      ?? '',
                                    $calon['provinsi_lahir']  ?? '',
                                ]);
                                if (!empty($lahirParts)):
                            ?>
                            <p class="small text-muted mb-0"><i class="fas fa-map-pin me-1"></i><?= htmlspecialchars(implode(', ', $lahirParts)) ?></p>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-6">
                            <p class="small text-muted">Jenis Kelamin</p>
                            <p class="fw-bold"><?= $calon['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan' ?></p>
                        </div>
                        <div class="col-md-6">
                            <p class="small text-muted">Agama</p>
                            <p class="fw-bold"><?= htmlspecialchars($calon['agama'] ?? '-') ?></p>
                        </div>
                        <div class="col-12 mt-2">
                            <hr class="my-2">
                            <p class="small text-muted fw-bold mb-2"><i class="fas fa-map-marker-alt"></i> Domisili</p>
                        </div>
                        <div class="col-md-6">
                            <p class="small text-muted">Provinsi</p>
                            <p class="fw-bold"><?= $calon['provinsi_domisili'] ? htmlspecialchars($calon['provinsi_domisili']) : '<span class="text-muted fst-italic">Belum diisi</span>' ?></p>
                        </div>
                        <div class="col-md-6">
                            <p class="small text-muted">Kabupaten/Kota</p>
                            <p class="fw-bold"><?= $calon['kota_domisili'] ? htmlspecialchars($calon['kota_domisili']) : '<span class="text-muted fst-italic">Belum diisi</span>' ?></p>
                        </div>
                        <div class="col-md-6">
                            <p class="small text-muted">Kecamatan</p>
                            <p class="fw-bold"><?= $calon['kecamatan_domisili'] ? htmlspecialchars($calon['kecamatan_domisili']) : '<span class="text-muted fst-italic">Belum diisi</span>' ?></p>
                        </div>
                        <div class="col-md-6">
                            <p class="small text-muted">Desa/Kelurahan</p>
                            <p class="fw-bold"><?= $calon['desa_domisili'] ? htmlspecialchars($calon['desa_domisili']) : '<span class="text-muted fst-italic">Belum diisi</span>' ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <?php
                $fieldLabels = [
                    'kewarganegaraan' => 'Kewarganegaraan',
                    'alamat' => 'Alamat Lengkap (DUSUN RT/RW)',
                    'no_kk' => 'No. KK',
                    // domisili fields ditangani sebagai cascading selects — jangan render sebagai text input
                ];

                $allProfileFields = [
                    'tempat_lahir', 'provinsi_lahir', 'kota_lahir', 'kecamatan_lahir', 'desa_lahir',
                    'kewarganegaraan', 'alamat', 'no_kk',
                    'provinsi_domisili', 'kota_domisili', 'kecamatan_domisili', 'desa_domisili',
                ];

                $birthFields = ['tempat_lahir', 'provinsi_lahir', 'kota_lahir', 'kecamatan_lahir', 'desa_lahir'];
                $showBirthCompletion = true; // selalu tampilkan

                $domisiliFields = ['provinsi_domisili', 'kota_domisili', 'kecamatan_domisili', 'desa_domisili'];
                $showDomisiliCompletion = true; // selalu tampilkan

                $hasAnyMissing = !empty($missingProfileFields ?? []);
                $isLocked = $isPersonalDataLocked ?? false;
            ?>
            <?php if ($isLocked): ?>
            <div class="card mb-4 border-secondary">
                <div class="card-header bg-secondary-subtle">
                    <h5 class="mb-0"><i class="fas fa-lock me-2"></i>Data Pribadi Terkunci</h5>
                </div>
                <div class="card-body">
                    <div class="alert alert-secondary mb-0">
                        <i class="fas fa-info-circle me-2"></i>
                        Data pribadi Anda sudah lengkap dan telah dikunci sejak tanggal pengumuman.
                        Hubungi panitia PPDB jika perlu melakukan perubahan.
                    </div>
                </div>
            </div>
            <?php else: ?>
            <div class="card mb-4 border-<?= $hasAnyMissing ? 'warning' : 'primary' ?>">
                <div class="card-header bg-<?= $hasAnyMissing ? 'warning-subtle' : 'primary-subtle' ?>">
                    <h5 class="mb-0"><i class="fas fa-user-edit"></i> <?= $hasAnyMissing ? 'Lengkapi Data Pribadi' : 'Edit Data Pribadi' ?></h5>
                </div>
                <div class="card-body">
                    <?php if ($hasAnyMissing): ?>
                    <div class="alert alert-warning mb-3">
                        Beberapa data Anda masih <strong>Belum diisi</strong>. Lengkapi data berikut agar proses seleksi berjalan lancar.
                    </div>
                    <?php endif; ?>

                    <form id="formCompletePersonalData" method="POST" action="<?= htmlspecialchars(url('/ppdb/dashboard/personal-data'), ENT_QUOTES, 'UTF-8') ?>" class="row g-3">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

                        <?php if ($showBirthCompletion): ?>
                            <div class="col-12">
                                <hr class="my-1">
                                <p class="small text-muted fw-bold mb-2"><i class="fas fa-map-pin me-1"></i>Tempat Lahir</p>
                            </div>

                            <div id="lahirDataDashboard"
                                 data-provinsi="<?= htmlspecialchars((string)($calon['provinsi_lahir'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                 data-kota="<?= htmlspecialchars((string)($calon['kota_lahir'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                 data-kecamatan="<?= htmlspecialchars((string)($calon['kecamatan_lahir'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                 data-desa="<?= htmlspecialchars((string)($calon['desa_lahir'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                 style="display:none"></div>

                            <div class="col-md-6">
                                <label for="provinsi_lahir" class="form-label">Provinsi Lahir <span class="text-danger">*</span></label>
                                <select id="provinsi_lahir" name="provinsi_lahir" class="form-select" required>
                                    <option value="">-- Pilih Provinsi --</option>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label for="kota_lahir" class="form-label">Kabupaten/Kota Lahir <span class="text-danger">*</span></label>
                                <select id="kota_lahir" name="kota_lahir" class="form-select" required>
                                    <option value="">-- Pilih Kabupaten/Kota --</option>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label for="kecamatan_lahir" class="form-label">Kecamatan Lahir <span class="text-danger">*</span></label>
                                <select id="kecamatan_lahir" name="kecamatan_lahir" class="form-select" required>
                                    <option value="">-- Pilih Kecamatan --</option>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label for="desa_lahir" class="form-label">Desa/Kelurahan Lahir <span class="text-danger">*</span></label>
                                <select id="desa_lahir" name="desa_lahir" class="form-select" required>
                                    <option value="">-- Pilih Desa/Kelurahan --</option>
                                </select>
                            </div>

                            <input type="hidden" id="tempat_lahir" name="tempat_lahir" value="<?= htmlspecialchars((string)($calon['tempat_lahir'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">

                            <div class="col-12">
                                <div class="form-text">
                                    Kolom <strong>Tempat Lahir</strong> akan otomatis mengikuti pilihan Desa/Kelurahan Lahir.
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if ($showDomisiliCompletion): ?>
                            <div class="col-12">
                                <hr class="my-1">
                                <p class="small text-muted fw-bold mb-2"><i class="fas fa-home me-1"></i>Alamat Domisili</p>
                            </div>

                            <div id="domisiliDataDashboard"
                                 data-provinsi="<?= htmlspecialchars((string)($calon['provinsi_domisili'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                 data-kota="<?= htmlspecialchars((string)($calon['kota_domisili'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                 data-kecamatan="<?= htmlspecialchars((string)($calon['kecamatan_domisili'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                 data-desa="<?= htmlspecialchars((string)($calon['desa_domisili'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                 style="display:none"></div>

                            <div class="col-md-6">
                                <label for="provinsi_domisili" class="form-label">Provinsi Domisili <span class="text-danger">*</span></label>
                                <select id="provinsi_domisili" name="provinsi_domisili" class="form-select" required>
                                    <option value="">-- Pilih Provinsi --</option>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label for="kota_domisili" class="form-label">Kabupaten/Kota Domisili <span class="text-danger">*</span></label>
                                <select id="kota_domisili" name="kota_domisili" class="form-select" required>
                                    <option value="">-- Pilih Kabupaten/Kota --</option>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label for="kecamatan_domisili" class="form-label">Kecamatan Domisili <span class="text-danger">*</span></label>
                                <select id="kecamatan_domisili" name="kecamatan_domisili" class="form-select" required>
                                    <option value="">-- Pilih Kecamatan --</option>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label for="desa_domisili" class="form-label">Desa/Kelurahan Domisili <span class="text-danger">*</span></label>
                                <select id="desa_domisili" name="desa_domisili" class="form-select" required>
                                    <option value="">-- Pilih Desa/Kelurahan --</option>
                                </select>
                            </div>
                        <?php endif; ?>

                        <?php foreach ($fieldLabels as $field => $label): ?>
                            <div class="col-md-6">
                                <label for="field-<?= htmlspecialchars($field, ENT_QUOTES, 'UTF-8') ?>" class="form-label">
                                    <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?> <span class="text-danger">*</span>
                                </label>
                                <input
                                    id="field-<?= htmlspecialchars($field, ENT_QUOTES, 'UTF-8') ?>"
                                    type="text"
                                    class="form-control"
                                    name="<?= htmlspecialchars($field, ENT_QUOTES, 'UTF-8') ?>"
                                    maxlength="255"
                                    value="<?= htmlspecialchars((string)($calon[$field] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                    <?= $field === 'no_kk' ? 'inputmode="numeric" pattern="[0-9]{16}"' : '' ?>
                                    required
                                >
                                <?php if ($field === 'no_kk'): ?>
                                    <div class="form-text">Masukkan 16 digit angka.</div>
                                <?php endif; ?>
                                <?php if ($field === 'alamat'): ?>
                                    <div class="form-text">DUSUN RT/RW</div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>

                        <div class="col-12">
                            <button type="submit" class="btn btn-<?= $hasAnyMissing ? 'warning' : 'primary' ?>">
                                <i class="fas fa-save"></i> <?= $hasAnyMissing ? 'Simpan Data Pelengkap' : 'Simpan Perubahan' ?>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            <?php endif; ?>

            <!-- 2. Link ke Dokumen Persyaratan -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-file-upload"></i> Dokumen Persyaratan
                        <?php if ($berkasLengkap): ?>
                        <span class="badge bg-success ms-2">LENGKAP</span>
                        <?php endif; ?>
                    </h5>
                </div>
                <div class="card-body">
                    <p class="text-muted mb-3">
                        Upload dan kelola dokumen persyaratan serta bukti prestasi Anda.
                    </p>
                    <a href="<?= htmlspecialchars(url('/ppdb/dokumen'), ENT_QUOTES) ?>" class="btn btn-primary">
                        <i class="fas fa-folder-open"></i> Kelola Dokumen
                    </a>
                </div>
            </div>


            <!-- 4. Hasil Seleksi -->
            <?php if ($hasilSeleksi): ?>
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-clipboard-list"></i> Hasil Seleksi
                        <?php
                        $badgeClass = match ($hasilSeleksi['status_seleksi']) {
                            'diterima' => 'bg-success',
                            'ditolak' => 'bg-danger',
                            default => 'bg-warning',
                        };
                        ?>
                        <span class="badge <?= $badgeClass ?> ms-2">
                            <?= ucfirst(htmlspecialchars($hasilSeleksi['status_seleksi'])) ?>
                        </span>
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <p class="small text-muted">Nilai Akhir</p>
                            <p class="h5 fw-bold"><?= number_format($hasilSeleksi['nilai_akhir'] ?? 0, 2) ?></p>
                        </div>
                        <div class="col-md-6">
                            <p class="small text-muted">Urutan Ranking</p>
                            <p class="h5 fw-bold"># <?= $hasilSeleksi['urutan_rangking'] ?? '-' ?></p>
                        </div>
                    </div>
                    <?php if ($hasilSeleksi['status_seleksi'] === 'diterima'): ?>
                    <div class="alert alert-success mt-3">
                        <i class="fas fa-check-circle"></i>
                        Selamat! Anda diterima. Silakan lanjutkan ke tahap pembayaran dan registrasi ulang.
                    </div>
                    <?php elseif ($hasilSeleksi['status_seleksi'] === 'ditolak'): ?>
                    <div class="alert alert-danger mt-3">
                        <i class="fas fa-times-circle"></i>
                        Maaf, Anda belum berhasil dalam proses seleksi. Silakan coba di tahun depan.
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- 4. Info Pembayaran -->
            <?php if ($hasilSeleksi && $hasilSeleksi['status_seleksi'] === 'diterima'): ?>
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-credit-card"></i> Pembayaran Pendaftaran</h5>
                </div>
                <div class="card-body">
                    <?php if ($pembayaran): ?>
                    <div class="alert alert-<?= $pembayaran['status'] === 'verified' ? 'success' : 'warning' ?>">
                        <p class="small mb-0">
                            Status: <strong><?= ucfirst(htmlspecialchars($pembayaran['status'])) ?></strong>
                        </p>
                        <p class="small mb-0">
                            Nominal: Rp <?= number_format($pembayaran['nominal'] ?? 0, 0, ',', '.') ?>
                        </p>
                    </div>
                    <?php else: ?>
                    <p class="text-muted">
                        Anda harus melakukan pembayaran uang pendaftaran sebelum melanjutkan ke registrasi ulang.
                    </p>
                    <a href="<?= url('/ppdb/pembayaran') ?>" class="btn btn-primary">
                        <i class="fas fa-money-bill-wave"></i> Lakukan Pembayaran
                    </a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Right Column (Sidebar) -->
        <div class="col-md-4">
            <!-- Info Box -->
            <div class="card card-info mb-4">
                <div class="card-body">
                    <h6><i class="fas fa-calendar"></i> Tahun Ajaran</h6>
                    <p class="h5 fw-bold" style="line-height: 1.2;">
                        <?= htmlspecialchars($calon['tahun']) ?><br>
                        <small class="text-muted fw-normal">Semester <?= htmlspecialchars($calon['semester'] ?? '') ?></small>
                    </p>
                </div>
            </div>

            <!-- Timeline -->
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0"><i class="fas fa-clock"></i> Timeline PPDB</h6>
                </div>
                <div class="card-body">
                    <?php if ($seleksi): ?>
                    <div class="timeline">
                        <div class="timeline-item <?= strtotime('now') >= strtotime($seleksi['tanggal_mulai']) ? 'completed' : '' ?>">
                            <div class="timeline-marker"></div>
                            <div class="timeline-content">
                                <p class="small text-muted mb-1">Pendaftaran Dibuka</p>
                                <p class="small fw-bold">
                                    <?= date('d-m-Y', strtotime($seleksi['tanggal_mulai'])) ?>
                                </p>
                            </div>
                        </div>

                        <div class="timeline-item <?= strtotime('now') >= strtotime($seleksi['tanggal_selesai']) ? 'completed' : '' ?>">
                            <div class="timeline-marker"></div>
                            <div class="timeline-content">
                                <p class="small text-muted mb-1">Pendaftaran Ditutup</p>
                                <p class="small fw-bold">
                                    <?= date('d-m-Y', strtotime($seleksi['tanggal_selesai'])) ?>
                                </p>
                            </div>
                        </div>

                        <div class="timeline-item <?= strtotime('now') >= strtotime($seleksi['tanggal_pengumuman']) ? 'completed' : '' ?>">
                            <div class="timeline-marker"></div>
                            <div class="timeline-content">
                                <p class="small text-muted mb-1">Pengumuman Hasil</p>
                                <p class="small fw-bold">
                                    <?= date('d-m-Y H:i', strtotime($seleksi['tanggal_pengumuman'])) ?>
                                </p>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- CSS untuk Timeline -->
<style>
.timeline {
    position: relative;
    padding-left: 30px;
}

.timeline-item {
    position: relative;
    padding-bottom: 30px;
}

.timeline-item::before {
    content: '';
    position: absolute;
    left: -30px;
    top: 5px;
    bottom: -30px;
    width: 2px;
    background-color: #dee2e6;
}

.timeline-item:last-child::before {
    display: none;
}

.timeline-marker {
    position: absolute;
    left: -36px;
    top: 0;
    width: 12px;
    height: 12px;
    border-radius: 50%;
    background-color: #dee2e6;
    border: 2px solid white;
}

.timeline-item.completed .timeline-marker {
    background-color: #28a745;
}
</style>


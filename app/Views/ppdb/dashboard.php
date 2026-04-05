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

            <!-- 2. Upload Berkas -->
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
                    <?php if (count($berkas) === 0): ?>
                    <p class="text-muted mb-3">Belum ada berkas yang diupload. Silakan upload dokumen persyaratan di bawah.</p>
                    <?php else: ?>
                    <div class="table-responsive mb-3">
                        <table class="table table-sm table-hover">
                            <thead>
                                <tr>
                                    <th>Jenis Berkas</th>
                                    <th>Status</th>
                                    <th>Tanggal Upload</th>
                                    <th>Tanggal Disahkan</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($berkas as $b): ?>
                                <tr>
                                    <td><?= htmlspecialchars($b['jenis_berkas']) ?></td>
                                    <td>
                                        <?php
                                        $badgeClass = match ($b['status']) {
                                            'verified' => 'bg-success',
                                            'rejected' => 'bg-danger',
                                            default => 'bg-warning',
                                        };
                                        ?>
                                        <span class="badge <?= $badgeClass ?>">
                                            <?= ucfirst(htmlspecialchars($b['status'])) ?>
                                        </span>
                                    </td>
                                    <td><?= date('d-m-Y H:i', strtotime($b['uploaded_at'])) ?></td>
                                    <td>
                                        <?php if (!empty($b['verified_at'])): ?>
                                            <small><?= date('d-m-Y', strtotime($b['verified_at'])) ?></small><br>
                                            <small class="text-muted"><?= date('H:i', strtotime($b['verified_at'])) ?></small>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <button type="button"
                                                class="btn btn-sm btn-outline-primary btn-lihat-berkas"
                                                data-url="<?= htmlspecialchars(url('/ppdb/berkas/' . $b['id']), ENT_QUOTES) ?>"
                                                data-nama="<?php
                                                    $labelBerkas = [
                                                        'ijazah'         => 'Ijazah',
                                                        'akta_kelahiran' => 'Akta Kelahiran',
                                                        'pas_foto'       => 'Pas Foto',
                                                        'rapor'          => 'Rapor',
                                                        'kk'             => 'Kartu Keluarga',
                                                        'ktp_ortu'       => 'KTP Orang Tua',
                                                    ];
                                                    echo htmlspecialchars($labelBerkas[$b['jenis_berkas']] ?? ucwords(str_replace('_', ' ', $b['jenis_berkas'])), ENT_QUOTES);
                                                ?>"
                                                data-mime="<?= htmlspecialchars($b['mime_type'] ?? '', ENT_QUOTES) ?>">
                                            <i class="fas fa-eye"></i> Lihat
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>

                    <!-- Upload Form -->
                    <div class="alert alert-info mb-3">
                        <p class="small mb-0">
                            <strong>Dokumen yang wajib diunggah:</strong>
                            Ijazah, Akta Kelahiran, Rapor, Kartu Keluarga, KTP Orang Tua
                        </p>
                    </div>
                    <form id="formUploadBerkas" enctype="multipart/form-data" class="row g-2 align-items-end">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>" />
                        <div class="col-md-6">
                            <label class="form-label">Jenis Berkas <span class="text-danger">*</span></label>
                            <select name="jenis_berkas" class="form-select" required>
                                <option value="">-- Pilih Jenis Berkas --</option>
                                <?php
                                $optionsJenis = [
                                    'ijazah'         => 'Ijazah',
                                    'akta_kelahiran' => 'Akta Kelahiran',
                                    'rapor'          => 'Rapor',
                                    'kk'             => 'Kartu Keluarga',
                                    'ktp_ortu'       => 'KTP Orang Tua',
                                    'pas_foto'       => 'Pas Foto (PNG, min 4000×6000 px)',
                                ];
                                foreach ($optionsJenis as $val => $label):
                                    $isVerified = in_array($val, $verifiedJenis ?? []);
                                ?>
                                    <option value="<?= htmlspecialchars($val, ENT_QUOTES) ?>"<?= $isVerified ? ' disabled' : '' ?>>
                                        <?= htmlspecialchars($label, ENT_QUOTES) ?><?= $isVerified ? ' ✓ (Terverifikasi)' : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" id="labelFileBerkas">File (PDF/JPG/PNG, max 5MB)</label>
                            <input type="file" name="file" id="inputFileBerkas" class="form-control" accept=".pdf,.jpg,.jpeg,.png" required />
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-upload"></i> Upload
                            </button>
                        </div>
                        <!-- Preview area -->
                        <div class="col-12" id="previewBerkasWrap" style="display:none;">
                            <div class="border rounded p-2 bg-light d-flex align-items-start gap-3" style="min-height:80px;">
                                <!-- Image preview -->
                                <img id="previewBerkasImg"
                                     src="" alt="Preview"
                                     style="max-height:160px;max-width:220px;object-fit:contain;display:none;border-radius:4px;border:1px solid #dee2e6;">
                                <!-- PDF preview -->
                                <div id="previewBerkasPdf" style="display:none;">
                                    <i class="fas fa-file-pdf fa-3x text-danger"></i>
                                </div>
                                <!-- Info -->
                                <div id="previewBerkasInfo" class="small text-muted"></div>
                                <!-- Clear button -->
                                <button type="button" id="btnClearBerkas"
                                        class="btn btn-sm btn-outline-secondary ms-auto"
                                        title="Hapus pilihan">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- 3. Hasil Seleksi -->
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

<script>
(function () {
    const inputFile   = document.getElementById('inputFileBerkas');
    const wrap        = document.getElementById('previewBerkasWrap');
    const imgEl       = document.getElementById('previewBerkasImg');
    const pdfEl       = document.getElementById('previewBerkasPdf');
    const infoEl      = document.getElementById('previewBerkasInfo');
    const clearBtn    = document.getElementById('btnClearBerkas');

    if (!inputFile) return;

    function formatBytes(bytes) {
        if (bytes < 1024) return bytes + ' B';
        if (bytes < 1048576) return (bytes / 1024).toFixed(1) + ' KB';
        return (bytes / 1048576).toFixed(2) + ' MB';
    }

    function clearPreview() {
        wrap.style.display  = 'none';
        imgEl.style.display = 'none';
        imgEl.src           = '';
        pdfEl.style.display = 'none';
        infoEl.textContent  = '';
        inputFile.value     = '';
    }

    inputFile.addEventListener('change', function () {
        const file = this.files[0];
        if (!file) { clearPreview(); return; }

        const isImage = file.type.startsWith('image/');
        const isPdf   = file.type === 'application/pdf';

        wrap.style.display  = 'block';
        imgEl.style.display = 'none';
        pdfEl.style.display = 'none';

        if (isImage) {
            const reader = new FileReader();
            reader.onload = function (e) {
                imgEl.src           = e.target.result;
                imgEl.style.display = 'block';
            };
            reader.readAsDataURL(file);
        } else if (isPdf) {
            pdfEl.style.display = 'block';
        }

        infoEl.innerHTML = '<strong>' + file.name + '</strong><br>' + formatBytes(file.size);
    });

    clearBtn.addEventListener('click', clearPreview);

    // Reset preview after successful upload
    const form = document.getElementById('formUploadBerkas');
    if (form) {
        form.addEventListener('reset', clearPreview);
    }

    // Pas Foto: ubah accept filter & label saat jenis_berkas berubah
    const selectJenis  = form ? form.querySelector('select[name="jenis_berkas"]') : null;
    const labelFile    = document.getElementById('labelFileBerkas');

    if (selectJenis && inputFile && labelFile) {
        selectJenis.addEventListener('change', function () {
            if (this.value === 'pas_foto') {
                inputFile.accept = '.png';
                labelFile.innerHTML = 'File <strong class="text-danger">PNG saja</strong>, min 4000&times;6000px, max 10MB';
                inputFile.setAttribute('data-maxsize', 10 * 1024 * 1024);
            } else {
                inputFile.accept = '.pdf,.jpg,.jpeg,.png';
                labelFile.innerHTML = 'File (PDF/JPG/PNG, max 5MB)';
                inputFile.setAttribute('data-maxsize', 5 * 1024 * 1024);
            }
            clearPreview();
        });
    }
})();
</script>

<!-- Modal Lihat Berkas -->
<div class="modal fade" id="modalLihatBerkas" tabindex="-1" aria-labelledby="modalLihatBerkasLabel" aria-hidden="true">
    <div class="modal-dialog modal-fullscreen">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h6 class="modal-title mb-0" id="modalLihatBerkasLabel">
                    <i class="fas fa-file me-2"></i><span id="judulBerkas"></span>
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-0" style="overflow:hidden;">
                <embed id="embedBerkas" src="" type="application/pdf"
                       style="width:100%;height:100%;border:none;display:none;">
                <div id="imgWrapBerkas" style="display:none;height:100%;overflow:auto;text-align:center;padding:1rem;">
                    <img id="imgBerkas" src="" alt="Berkas" style="max-width:100%;object-fit:contain;">
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    document.querySelectorAll('.btn-lihat-berkas').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const url   = this.dataset.url;
            const nama  = this.dataset.nama || 'Berkas';
            const mime  = this.dataset.mime || '';
            const isPdf = mime === 'application/pdf' || url.endsWith('.pdf');

            document.getElementById('judulBerkas').textContent = nama;

            const embed   = document.getElementById('embedBerkas');
            const imgWrap = document.getElementById('imgWrapBerkas');
            const img     = document.getElementById('imgBerkas');

            // Reset
            embed.removeAttribute('src');
            embed.style.display   = 'none';
            imgWrap.style.display = 'none';
            img.src               = '';

            if (isPdf) {
                embed.src           = url;
                embed.style.display = 'block';
            } else {
                img.src               = url;
                imgWrap.style.display = 'block';
            }

            new bootstrap.Modal(document.getElementById('modalLihatBerkas')).show();
        });
    });

    // Bersihkan sumber saat modal ditutup agar browser berhenti load
    document.getElementById('modalLihatBerkas').addEventListener('hidden.bs.modal', function () {
        const embed = document.getElementById('embedBerkas');
        embed.removeAttribute('src');
        embed.style.display = 'none';
        document.getElementById('imgBerkas').src = '';
    });
})();
</script>

<?php
/**
 * View: Panel Nilai Khusus Bukti Prestasi PPDB
 */
$masterByJenis = [];
foreach (($masterPrestasi ?? []) as $m) {
    $jenis = (string) ($m['jenis_prestasi'] ?? '');
    if ($jenis === '') {
        continue;
    }
    if (!isset($masterByJenis[$jenis])) {
        $masterByJenis[$jenis] = [];
    }
    $masterByJenis[$jenis][] = [
        'tingkat' => (string) ($m['tingkat'] ?? ''),
        'poin_base' => (int) ($m['poin_base'] ?? 0),
    ];
}

$tingkatOptions = ['kabupaten', 'provinsi', 'nasional', 'internasional'];
$peringkatOptions = [
    '1st' => 'Juara 1',
    '2nd' => 'Juara 2',
    '3rd' => 'Juara 3',
    'peserta' => 'Peserta',
];

$jenisBuktiLabels = [
    'prestasi_olimpiade' => 'Mengikuti Olimpiade',
    'prestasi_lomba_kabupaten' => 'Lomba Tingkat Kabupaten',
    'prestasi_lomba_provinsi' => 'Lomba Tingkat Provinsi',
    'prestasi_lomba_nasional' => 'Lomba Tingkat Nasional',
    'prestasi_pelatihan' => 'Sertifikat Pelatihan',
    'prestasi_kursus_bahasa' => 'Sertifikat Kursus Bahasa',
];
?>

<div class="container-fluid mt-4">
    <?php include APP_PATH . '/Views/partials/ppdb_admin_nav.php'; ?>

    <div class="row mb-4">
        <div class="col-md-8">
            <h2 class="page-title mb-0"><i class="fas fa-award"></i> Panel Nilai Khusus Bukti Prestasi</h2>
            <p class="text-muted mt-2 mb-0">
                Periode: <strong><?= htmlspecialchars($seleksi['nama'] ?? '-'); ?></strong>
            </p>
        </div>
    </div>

    <div class="card card-filter mb-4">
        <div class="card-body">
            <form method="GET" action="<?= htmlspecialchars(url('/admin/ppdb/prestasi')); ?>" class="row g-3">
                <input type="hidden" name="seleksi_id" value="<?= (int) ($seleksi['id'] ?? 0); ?>">
                <div class="col-md-10">
                    <label for="search" class="form-label">Cari Calon (Nama/Email)</label>
                    <input type="search"
                           class="form-control"
                           id="search"
                           name="search"
                           value="<?= htmlspecialchars($search ?? ''); ?>"
                           placeholder="Masukkan nama atau email calon">
                </div>
                <div class="col-md-2 d-flex align-items-end gap-2">
                    <button type="submit" class="btn btn-primary w-100"><i class="fas fa-search"></i> Cari</button>
                    <?php if (trim((string) ($search ?? '')) !== ''): ?>
                        <a href="<?= htmlspecialchars(url('/admin/ppdb/prestasi') . '?seleksi_id=' . (int) ($seleksi['id'] ?? 0)); ?>" class="btn btn-outline-secondary w-100">Reset</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <div class="alert alert-info mb-3">
        Nilai dari panel ini langsung dipakai untuk mengisi <strong>Poin Prestasi</strong> dan <strong>Nilai Prestasi</strong> di halaman Input Nilai PPDB.
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover table-sm mb-0 align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Calon</th>
                        <th>Jenis Bukti</th>
                        <th>Status Berkas</th>
                        <th>File</th>
                        <th style="min-width:460px;">Form Nilai Khusus</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($rows)): ?>
                    <tr>
                        <td colspan="5" class="text-center py-4 text-muted">Belum ada bukti prestasi yang diunggah.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($row['nama_lengkap'] ?? '-'); ?></strong>
                                <div class="small text-muted"><?= htmlspecialchars($row['email'] ?? '-'); ?></div>
                            </td>
                            <td>
                                <?= htmlspecialchars($jenisBuktiLabels[$row['jenis_berkas'] ?? ''] ?? ($row['jenis_berkas'] ?? '-')); ?>
                                <div class="small text-muted">Upload: <?= htmlspecialchars(date('d-m-Y H:i', strtotime((string) ($row['uploaded_at'] ?? 'now')))); ?></div>
                            </td>
                            <td>
                                <?php
                                $badge = match ($row['status_berkas'] ?? '') {
                                    'verified' => 'bg-success',
                                    'rejected' => 'bg-danger',
                                    default => 'bg-warning text-dark',
                                };
                        ?>
                                <span class="badge <?= $badge; ?>"><?= htmlspecialchars((string) ($row['status_berkas'] ?? 'pending')); ?></span>
                            </td>
                            <td>
                                <button type="button"
                                        class="btn btn-sm btn-outline-primary btn-lihat-bukti"
                                        data-url="<?= htmlspecialchars(url('/ppdb/berkas/' . (int) ($row['berkas_id'] ?? 0)), ENT_QUOTES); ?>"
                                        data-nama="<?= htmlspecialchars($jenisBuktiLabels[$row['jenis_berkas'] ?? ''] ?? ($row['jenis_berkas'] ?? '-'), ENT_QUOTES); ?>"
                                        data-mime="<?= htmlspecialchars($row['mime_type'] ?? '', ENT_QUOTES); ?>"
                                        title="Lihat bukti prestasi">
                                    <i class="fas fa-eye"></i> Lihat Bukti
                                </button>
                            </td>
                            <td>
                                <form method="POST" action="<?= htmlspecialchars(url('/admin/ppdb/prestasi/nilai')); ?>" class="row g-2">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? ''); ?>">
                                    <input type="hidden" name="berkas_id" value="<?= (int) ($row['berkas_id'] ?? 0); ?>">
                                    <input type="hidden" name="seleksi_id" value="<?= (int) ($seleksi['id'] ?? 0); ?>">
                                    <input type="hidden" name="search" value="<?= htmlspecialchars($search ?? ''); ?>">

                                    <div class="col-md-4">
                                        <select name="jenis_prestasi" class="form-select form-select-sm" required>
                                            <option value="">Jenis Prestasi</option>
                                            <?php foreach (array_keys($masterByJenis) as $jenis): ?>
                                                <option value="<?= htmlspecialchars($jenis); ?>" <?= (($row['jenis_prestasi'] ?? '') === $jenis) ? 'selected' : ''; ?>>
                                                    <?= htmlspecialchars($jenis); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <select name="tingkat" class="form-select form-select-sm" required>
                                            <option value="">Tingkat</option>
                                            <?php foreach ($tingkatOptions as $tk): ?>
                                                <option value="<?= htmlspecialchars($tk); ?>" <?= (($row['tingkat'] ?? '') === $tk) ? 'selected' : ''; ?>>
                                                    <?= htmlspecialchars(ucfirst($tk)); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <select name="peringkat" class="form-select form-select-sm" required>
                                            <option value="">Peringkat</option>
                                            <?php foreach ($peringkatOptions as $key => $label): ?>
                                                <option value="<?= htmlspecialchars($key); ?>" <?= (($row['peringkat'] ?? '') === $key) ? 'selected' : ''; ?>>
                                                    <?= htmlspecialchars($label); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-2">
                                        <input type="number"
                                               name="poin_prestasi"
                                               class="form-control form-control-sm"
                                               min="0"
                                               max="100"
                                               step="1"
                                               value="<?= htmlspecialchars((string) ($row['poin_prestasi'] ?? 0)); ?>"
                                               placeholder="Poin"
                                               required>
                                    </div>
                                    <div class="col-md-4">
                                        <input type="date"
                                               name="tanggal_pencapaian"
                                               class="form-control form-control-sm"
                                               value="<?= htmlspecialchars(substr((string) ($row['tanggal_pencapaian'] ?? ''), 0, 10)); ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <input type="text"
                                               name="catatan_verifikasi"
                                               class="form-control form-control-sm"
                                               maxlength="255"
                                               value="<?= htmlspecialchars((string) ($row['catatan_verifikasi'] ?? '')); ?>"
                                               placeholder="Catatan verifikasi (opsional)">
                                    </div>
                                    <div class="col-md-2 d-grid">
                                        <button type="submit" class="btn btn-sm btn-primary">
                                            <i class="fas fa-save"></i> Simpan
                                        </button>
                                    </div>

                                    <?php if ((int) ($row['verified'] ?? 0) === 1): ?>
                                        <div class="col-12 small text-success">
                                            Terverifikasi oleh <?= htmlspecialchars((string) ($row['verified_by_nama'] ?? 'System')); ?>
                                            pada <?= htmlspecialchars((string) ($row['verified_at'] ?? '-')); ?>
                                        </div>
                                    <?php endif; ?>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal: Lihat Bukti Prestasi -->
<div class="modal fade" id="modalLihatBukti" tabindex="-1" aria-labelledby="modalLihatBuktiLabel" aria-hidden="true">
    <div class="modal-dialog modal-fullscreen">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h6 class="modal-title mb-0" id="modalLihatBuktiLabel">
                    <i class="fas fa-file me-2"></i><span id="judulBukti"></span>
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-0" style="overflow:hidden;">
                <embed id="embedBukti" src="" type="application/pdf"
                       style="width:100%;height:100%;border:none;display:none;">
                <div id="imgWrapBukti" style="display:none;height:100%;overflow:auto;text-align:center;padding:1rem;">
                    <img id="imgBukti" src="" alt="Bukti" style="max-width:100%;object-fit:contain;">
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    document.querySelectorAll('.btn-lihat-bukti').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const url   = this.dataset.url;
            const nama  = this.dataset.nama || 'Bukti';
            const mime  = this.dataset.mime || '';
            const isPdf = mime === 'application/pdf' || url.endsWith('.pdf');

            document.getElementById('judulBukti').textContent = nama;

            const embed   = document.getElementById('embedBukti');
            const imgWrap = document.getElementById('imgWrapBukti');
            const img     = document.getElementById('imgBukti');

            embed.removeAttribute('src'); embed.style.display = 'none';
            imgWrap.style.display = 'none'; img.src = '';

            if (isPdf) {
                embed.src           = url;
                embed.style.display = 'block';
            } else {
                img.src               = url;
                imgWrap.style.display = 'block';
            }

            new bootstrap.Modal(document.getElementById('modalLihatBukti')).show();
        });
    });

    document.getElementById('modalLihatBukti').addEventListener('hidden.bs.modal', function () {
        const embed = document.getElementById('embedBukti');
        embed.removeAttribute('src');
        embed.style.display = 'none';
        document.getElementById('imgBukti').src = '';
    });
})();
</script>

<?php
/**
 * View: Dokumen Persyaratan Calon Siswa
 * Path: app/Views/ppdb/dokumen.php
 *
 * Data from controller:
 * - $calon: array - data calon siswa
 * - $berkas: array - daftar semua berkas calon
 * - $berkasLengkap: bool - apakah berkas wajib sudah lengkap
 * - $verifiedJenis: array - jenis berkas yang sudah terverifikasi
 * - $berkasPrestasi: array - daftar berkas prestasi calon
 * - $jenisBerkasPrestasi: array - konstanta jenis berkas prestasi
 */
?>

<div id="ppdb-app"
     class="container-fluid mt-4"
     data-upload-url="<?= htmlspecialchars(url('/ppdb/berkas/upload'), ENT_QUOTES) ?>">

    <!-- Header Section -->
    <div class="row mb-4">
        <div class="col-md-8">
            <h2>
                <i class="fas fa-folder-open"></i> Dokumen Persyaratan
            </h2>
            <p class="text-muted">
                Upload dokumen persyaratan dan bukti prestasi untuk melengkapi pendaftaran PPDB.
            </p>
        </div>
        <div class="col-md-4 text-end">
            <a href="<?= htmlspecialchars(url('/ppdb/dashboard'), ENT_QUOTES) ?>" class="btn btn-sm btn-outline-secondary">
                <i class="fas fa-arrow-left"></i> Kembali ke Dashboard
            </a>
        </div>
    </div>

    <!-- Upload Berkas -->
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
                                                'prestasi_olimpiade'       => 'Bukti Mengikuti Olimpiade',
                                                'prestasi_lomba_kabupaten' => 'Bukti Lomba Kabupaten',
                                                'prestasi_lomba_provinsi'  => 'Bukti Lomba Provinsi',
                                                'prestasi_lomba_nasional'  => 'Bukti Lomba Nasional',
                                                'prestasi_pelatihan'       => 'Bukti Pelatihan',
                                                'prestasi_kursus_bahasa'   => 'Bukti Kursus Bahasa',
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
                        <img id="previewBerkasImg"
                             src="" alt="Preview"
                             style="max-height:160px;max-width:220px;object-fit:contain;display:none;border-radius:4px;border:1px solid #dee2e6;">
                        <div id="previewBerkasPdf" style="display:none;">
                            <i class="fas fa-file-pdf fa-3x text-danger"></i>
                        </div>
                        <div id="previewBerkasInfo" class="small text-muted"></div>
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

    <!-- Upload Bukti Prestasi -->
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0"><i class="fas fa-award"></i> Bukti Prestasi (Opsional, Bernilai Tambahan)</h5>
        </div>
        <div class="card-body">
            <p class="text-muted mb-3">
                Unggah bukti prestasi seperti olimpiade, lomba tingkat kabupaten/provinsi/nasional, pelatihan, atau kursus bahasa.
                Berkas ini akan dinilai oleh guru/panitia PPDB.
            </p>

            <?php if (empty($berkasPrestasi ?? [])): ?>
                <p class="text-muted mb-3">Belum ada bukti prestasi yang diunggah.</p>
            <?php else: ?>
                <div class="table-responsive mb-3">
                    <table class="table table-sm table-hover">
                        <thead>
                            <tr>
                                <th>Jenis Bukti</th>
                                <th>Status</th>
                                <th>Tanggal Upload</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach (($berkasPrestasi ?? []) as $bp): ?>
                            <tr>
                                <td>
                                    <?php
                                    $labelPrestasi = [
                                        'prestasi_olimpiade'        => 'Mengikuti Olimpiade',
                                        'prestasi_lomba_kabupaten'  => 'Lomba Tingkat Kabupaten',
                                        'prestasi_lomba_provinsi'   => 'Lomba Tingkat Provinsi',
                                        'prestasi_lomba_nasional'   => 'Lomba Tingkat Nasional',
                                        'prestasi_pelatihan'        => 'Sertifikat Pelatihan',
                                        'prestasi_kursus_bahasa'    => 'Sertifikat Kursus Bahasa',
                                    ];
                                    echo htmlspecialchars($labelPrestasi[$bp['jenis_berkas']] ?? ($bp['jenis_berkas'] ?? '-'));
                                    ?>
                                </td>
                                <td>
                                    <?php
                                    $badgeClassPrestasi = match ($bp['status']) {
                                        'verified' => 'bg-success',
                                        'rejected' => 'bg-danger',
                                        default => 'bg-warning',
                                    };
                                    ?>
                                    <span class="badge <?= $badgeClassPrestasi ?>"><?= ucfirst(htmlspecialchars((string)$bp['status'])) ?></span>
                                </td>
                                <td><?= date('d-m-Y H:i', strtotime($bp['uploaded_at'])) ?></td>
                                <td>
                                    <button type="button"
                                            class="btn btn-sm btn-outline-primary btn-lihat-berkas"
                                            data-url="<?= htmlspecialchars(url('/ppdb/berkas/' . $bp['id']), ENT_QUOTES) ?>"
                                            data-nama="<?= htmlspecialchars($labelPrestasi[$bp['jenis_berkas']] ?? ($bp['jenis_berkas'] ?? '-'), ENT_QUOTES) ?>"
                                            data-mime="<?= htmlspecialchars($bp['mime_type'] ?? '', ENT_QUOTES) ?>">
                                        <i class="fas fa-eye"></i> Lihat
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <form id="formUploadBerkasPrestasi" enctype="multipart/form-data" class="row g-2 align-items-end">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>" />
                <div class="col-md-6">
                    <label class="form-label">Jenis Bukti Prestasi</label>
                    <select name="jenis_berkas" class="form-select" required>
                        <option value="">-- Pilih Bukti Prestasi --</option>
                        <option value="prestasi_olimpiade">Mengikuti Olimpiade</option>
                        <option value="prestasi_lomba_kabupaten">Lomba Tingkat Kabupaten</option>
                        <option value="prestasi_lomba_provinsi">Lomba Tingkat Provinsi</option>
                        <option value="prestasi_lomba_nasional">Lomba Tingkat Nasional</option>
                        <option value="prestasi_pelatihan">Sertifikat Pelatihan</option>
                        <option value="prestasi_kursus_bahasa">Sertifikat Kursus Bahasa</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">File Bukti (PDF/JPG/PNG, max 5MB)</label>
                    <input type="file" name="file" class="form-control" accept=".pdf,.jpg,.jpeg,.png" required />
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-upload"></i> Upload
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>

<!-- File Preview Script (untuk formUploadBerkas) -->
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

    const form = document.getElementById('formUploadBerkas');
    if (form) {
        form.addEventListener('reset', clearPreview);
    }

    // Pas Foto: ubah accept filter & label saat jenis_berkas berubah
    const selectJenis = form ? form.querySelector('select[name="jenis_berkas"]') : null;
    const labelFile   = document.getElementById('labelFileBerkas');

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

    document.getElementById('modalLihatBerkas').addEventListener('hidden.bs.modal', function () {
        const embed = document.getElementById('embedBerkas');
        embed.removeAttribute('src');
        embed.style.display = 'none';
        document.getElementById('imgBerkas').src = '';
    });
})();
</script>

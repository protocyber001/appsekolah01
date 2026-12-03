<?php

/**
 * View: Cetak Kartu QR Siswa
 * Route: GET /absensi/kartu-qr?kelas_id={id}&tahun_ajaran_id={id}
 */
?>

<!-- Filter (disembunyikan saat print) -->
<div class="no-print">
    <div class="page-header">
        <div class="page-header-content">
            <h1 class="page-title"><i class="fas fa-id-card"></i> Cetak Kartu QR Siswa</h1>
            <p class="page-subtitle">Pilih kelas lalu cetak kartu QR untuk dibagikan ke siswa</p>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="<?= url('/absensi/kartu-qr'); ?>" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label for="tahun_ajaran_id" class="form-label fw-semibold">Tahun Ajaran</label>
                    <select class="form-select" id="tahun_ajaran_id" name="tahun_ajaran_id">
                        <?php foreach ($tahunAjaranList as $ta) :
                            ?>
                        <option value="<?= (int) $ta['id']; ?>"
                            <?= (int) $ta['id'] === $selectedTa ? 'selected' : ''; ?>>
                            <?= htmlspecialchars($ta['tahun'] . ' — Sem. ' . $ta['semester'], ENT_QUOTES, 'UTF-8'); ?>
                            <?= $ta['is_active'] ? ' (Aktif)' : ''; ?>
                        </option>
                            <?php
                        endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="kelas_id" class="form-label fw-semibold">Kelas</label>
                    <select class="form-select" id="kelas_id" name="kelas_id">
                        <option value="">— Pilih Kelas —</option>
                        <?php foreach ($kelasList as $k) :
                            ?>
                        <option value="<?= (int) $k['id']; ?>"
                            <?= (int) $k['id'] === $selectedKelas ? 'selected' : ''; ?>>
                            <?= htmlspecialchars($k['nama_kelas'], ENT_QUOTES, 'UTF-8'); ?>
                            (<?= (int) $k['jumlah_siswa']; ?> siswa)
                        </option>
                            <?php
                        endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> Tampilkan
                    </button>
                    <?php if (!empty($siswaList)) :
                        ?>
                    <button type="button" class="btn btn-success" onclick="window.print()">
                        <i class="fas fa-print"></i> Cetak / Simpan PDF
                    </button>
                        <?php
                    endif; ?>
                    <a href="/pengaturan#qr-settings-app" class="btn btn-outline-secondary">
                        <i class="fas fa-cog"></i> Pengaturan QR
                    </a>
                </div>
            </form>
        </div>
    </div>

    <?php if ($selectedKelas > 0 && empty($siswaList)) :
        ?>
    <div class="alert alert-info">
        <i class="fas fa-info-circle"></i> Tidak ada siswa ditemukan di kelas ini untuk tahun ajaran yang dipilih.
    </div>
        <?php elseif ($selectedKelas === 0) :
            ?>
    <div class="alert alert-secondary">
        <i class="fas fa-hand-point-up"></i> Pilih tahun ajaran dan kelas untuk menampilkan kartu QR siswa.
    </div>
        <?php
        endif; ?>

    <?php if (!empty($siswaList)) :
        ?>
    <div class="d-flex align-items-center justify-content-between mb-3">
        <h6 class="mb-0 fw-semibold">
            <i class="fas fa-users"></i>
            <?= htmlspecialchars($kelasInfo['nama_kelas'] ?? '', ENT_QUOTES, 'UTF-8'); ?> —
            <?= count($siswaList); ?> siswa
        </h6>
        <span class="text-muted small">QR code di-render otomatis. Gunakan Ctrl+P atau tombol Cetak.</span>
    </div>
        <?php
    endif; ?>
</div><!-- /no-print -->

<?php if (!empty($siswaList)) :
    ?>

<!-- ── Judul cetak (muncul saat print saja) ──────────────────────────────── -->
<div class="print-only print-title">
    <strong><?= htmlspecialchars($namaSekolah, ENT_QUOTES, 'UTF-8'); ?></strong><br>
    Kartu Absensi QR — <?= htmlspecialchars($kelasInfo['nama_kelas'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
</div>

<!-- ── Grid Kartu QR ─────────────────────────────────────────────────────── -->
<div id="kartu-qr-grid">
    <?php foreach ($siswaList as $siswa) :
        ?>
    <div class="kartu-qr-item" data-qr-token="<?= htmlspecialchars($siswa['qr_token'], ENT_QUOTES, 'UTF-8'); ?>">

        <!-- Foto -->
        <div class="kartu-foto">
            <?php if (!empty($siswa['foto'])) :
                ?>
            <img src="<?= htmlspecialchars(url($siswa['foto']), ENT_QUOTES, 'UTF-8'); ?>"
                 alt="Foto" class="kartu-foto-img">
                <?php else :
                    ?>
            <div class="kartu-foto-placeholder">
                <i class="fas fa-user-circle"></i>
            </div>
                <?php
                endif; ?>
        </div>

        <!-- Info siswa -->
        <div class="kartu-info">
            <div class="kartu-nama"><?= htmlspecialchars($siswa['nama_lengkap'], ENT_QUOTES, 'UTF-8'); ?></div>
            <div class="kartu-detail">
                <?php if (!empty($siswa['nis'])) :
                    ?>
                NIS: <?= htmlspecialchars($siswa['nis'], ENT_QUOTES, 'UTF-8'); ?><br>
                    <?php
                endif; ?>
                <?php if (!empty($siswa['nisn'])) :
                    ?>
                NISN: <?= htmlspecialchars($siswa['nisn'], ENT_QUOTES, 'UTF-8'); ?>
                    <?php
                endif; ?>
            </div>
            <div class="kartu-kelas">
                <?= htmlspecialchars($siswa['nama_kelas'], ENT_QUOTES, 'UTF-8'); ?>
            </div>
            <div class="kartu-sekolah">
                <?= htmlspecialchars($namaSekolah, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        </div>

        <!-- QR Code (rendered by kartuQr.js) -->
        <div class="kartu-qr-code">
            <div class="qr-render-target"></div>
        </div>

    </div>
        <?php
    endforeach; ?>
</div><!-- /#kartu-qr-grid -->

    <?php
endif; ?>

<style>
/* ── Screen styles ── */
#kartu-qr-grid {
    display: flex;
    flex-wrap: wrap;
    gap: 16px;
    margin-top: 8px;
}
.kartu-qr-item {
    width: 320px;
    min-height: 140px;
    border: 2px solid #dee2e6;
    border-radius: 10px;
    padding: 12px;
    display: flex;
    gap: 10px;
    align-items: flex-start;
    background: #fff;
    box-shadow: 0 2px 6px rgba(0,0,0,.08);
    position: relative;
}
.kartu-foto { flex-shrink: 0; }
.kartu-foto-img {
    width: 60px; height: 60px;
    border-radius: 6px;
    object-fit: cover;
    border: 1px solid #dee2e6;
}
.kartu-foto-placeholder {
    width: 60px; height: 60px;
    background: #f0f0f0;
    border-radius: 6px;
    display: flex; align-items: center; justify-content: center;
    color: #aaa; font-size: 2rem;
}
.kartu-info { flex: 1; min-width: 0; }
.kartu-nama { font-weight: 700; font-size: .9rem; line-height: 1.2; margin-bottom: 4px; }
.kartu-detail { font-size: .75rem; color: #666; margin-bottom: 3px; }
.kartu-kelas { font-size: .78rem; font-weight: 600; color: #0d6efd; }
.kartu-sekolah { font-size: .7rem; color: #888; margin-top: 2px; }
.kartu-qr-code {
    flex-shrink: 0;
    display: flex; align-items: center; justify-content: center;
}
.kartu-qr-code canvas, .kartu-qr-code img { display: block; }
.print-only { display: none; }

/* ── Print styles ── */
@media print {
    .no-print           { display: none !important; }
    .print-only         { display: block; }
    .print-title        {
        text-align: center; font-size: 13pt;
        margin-bottom: 12pt; border-bottom: 1pt solid #000;
        padding-bottom: 6pt;
    }

    #kartu-qr-grid      {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 8pt;
        margin: 0;
    }
    .kartu-qr-item      {
        border: 1pt solid #000;
        border-radius: 4pt;
        padding: 8pt;
        width: auto;
        box-shadow: none;
        page-break-inside: avoid;
        break-inside: avoid;
    }
    .kartu-foto-img     { width: 50pt; height: 50pt; }
    .kartu-foto-placeholder { width: 50pt; height: 50pt; font-size: 24pt; }
    .kartu-nama         { font-size: 9pt; }
    .kartu-detail       { font-size: 7.5pt; }
    .kartu-kelas        { font-size: 8pt; }
    .kartu-sekolah      { font-size: 7pt; }
    .kartu-qr-code canvas { width: 80pt !important; height: 80pt !important; }

    @page { size: A4 portrait; margin: 12mm 10mm; }
}
</style>

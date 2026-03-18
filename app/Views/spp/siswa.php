<?php

/**
 * View: Pembayaran SPP Siswa/Ortu — Personal Dashboard
*/

// Helper format rupiah
$formatRupiah = function ($nilai) {

    return 'Rp ' . number_format((float)$nilai, 0, ',', '.');
};
// Helper format tanggal
$formatTanggal = function ($date) {

    if (!$date) {
        return '—';
    }
    $bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $d = new DateTime($date);
    return $d->format('d') . ' ' . $bulan[(int)$d->format('m')] . ' ' . $d->format('Y');
};
$isTerlambat = function ($tanggalJatuhTempo, $statusBayar) {

    if ($statusBayar === 'sudah_bayar') {
        return false;
    }
    if (!$tanggalJatuhTempo) {
        return false;
    }
    return strtotime($tanggalJatuhTempo) < time();
};
?>

<div class="container-fluid py-4">
    <!-- Breadcrumb -->
    <nav class="breadcrumb mb-4" aria-label="breadcrumb">
        <a class="breadcrumb-item" href="<?= url('/dashboard') ?>">Dashboard</a>
        <span class="breadcrumb-item active">Pembayaran SPP</span>
    </nav>

    <!-- Header -->
    <div class="mb-4">
        <h2 class="mb-1">💳 Pembayaran SPP Saya</h2>
        <p class="text-muted">Tahun Ajaran: <?= htmlspecialchars($tahunAjaranAktif['tahun'] ?? '—', ENT_QUOTES, 'UTF-8') ?> — Semester <?= htmlspecialchars($tahunAjaranAktif['semester'] ?? '—', ENT_QUOTES, 'UTF-8') ?></p>
    </div>

    <!-- ALERT: WARNING TERLAMBAT -->
    <?php if ($statistik['terlambat'] > 0) :
        ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <strong>⚠️ PERHATIAN!</strong>
            <p class="mb-0">Anda memiliki <strong><?= $statistik['terlambat'] ?> bulan</strong> pembayaran SPP yang <strong>TERLAMBAT</strong>. Harap segera melakukan pembayaran untuk menghindari denda.</p>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php
    endif; ?>

    <!-- ALERT: WARNING MENUNGGAK -->
    <?php if ($statistik['belumBayar'] >= 3) :
        ?>
        <div class="alert alert-warning alert-dismissible fade show" role="alert">
            <strong>⚠️ PENTING!</strong>
            <p class="mb-0">Anda memiliki <strong><?= $statistik['belumBayar'] ?> bulan</strong> pembayaran SPP yang belum diselesaikan. Segera hubungi bendahara sekolah untuk info lebih lanjut.</p>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php
    endif; ?>

    <!-- STATISTIK CARDS -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="badge bg-success p-3">✅</div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <h6 class="card-title mb-1">Sudah Bayar</h6>
                            <p class="card-text h5 mb-0"><?= $statistik['sudahBayar'] ?> Bulan</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="badge bg-warning p-3">⏳</div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <h6 class="card-title mb-1">Belum Bayar</h6>
                            <p class="card-text h5 mb-0"><?= $statistik['belumBayar'] ?> Bulan</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="badge bg-danger p-3">🚨</div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <h6 class="card-title mb-1">Terlambat</h6>
                            <p class="card-text h5 mb-0"><?= $statistik['terlambat'] ?> Bulan</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="badge bg-info p-3">💰</div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <h6 class="card-title mb-1">Sisa Utang</h6>
                            <p class="card-text small mb-0"><?= $formatRupiah($statistik['totalTagihan'] - $statistik['totalBayar']) ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- TAGIHAN BERIKUTNYA (HIGHLIGHT) -->
    <?php if ($tagihanBerikutnya) :
        ?>
        <div class="card border-warning mb-4 shadow-sm">
            <div class="card-header bg-warning text-dark">
                <h6 class="mb-0">📌 Tagihan Berikutnya</h6>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <p class="mb-2">
                            <strong>Bulan:</strong> 
                            <?= htmlspecialchars($tagihanBerikutnya['nama_bulan'] ?? $tagihanBerikutnya['bulan'], ENT_QUOTES, 'UTF-8') ?>
                            <?= htmlspecialchars($tagihanBerikutnya['tahun'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                        </p>
                        <p class="mb-0">
                            <strong>Jumlah:</strong> 
                            <span class="h5 text-danger"><?= $formatRupiah($tagihanBerikutnya['jumlah']) ?></span>
                        </p>
                    </div>
                    <div class="col-md-6">
                        <p class="mb-2">
                            <strong>Jatuh Tempo:</strong> 
                            <?= $formatTanggal($tagihanBerikutnya['tanggal_jatuh_tempo']) ?>
                        </p>
                        <p class="mb-0">
                            <span class="badge bg-danger">Belum Dibayar</span>
                        </p>
                    </div>
                </div>
            </div>
        </div>
        <?php
    else :
        ?>
        <div class="alert alert-success mb-4">
            <strong>✅ Selamat!</strong> Tidak ada tagihan yang belum dibayarkan.
        </div>
        <?php
    endif; ?>

    <!-- RIWAYAT PEMBAYARAN (TABEL) -->
    <div class="card shadow-sm">
        <div class="card-header bg-light">
            <h6 class="mb-0">📋 Riwayat Pembayaran</h6>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Bulan</th>
                        <th>Jumlah</th>
                        <th>Jatuh Tempo</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($spp)) :
                        ?>
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">
                                Tidak ada data pembayaran SPP.
                            </td>
                        </tr>
                        <?php
                    else :
                        ?>
                        <?php foreach ($spp as $item) :
                            ?>
                            <tr class="<?= $isTerlambat($item['tanggal_jatuh_tempo'], $item['status_bayar']) ? 'table-danger' : '' ?>">
                                <td>
                                    <strong>
                                        <?= htmlspecialchars($item['nama_bulan'] ?? $item['bulan'], ENT_QUOTES, 'UTF-8') ?>
                                        <?= htmlspecialchars($item['tahun'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                    </strong>
                                </td>
                                <td>
                                    <?= $formatRupiah($item['jumlah']) ?>
                                </td>
                                <td>
                                    <?= $formatTanggal($item['tanggal_jatuh_tempo']) ?>
                                    <?php if ($isTerlambat($item['tanggal_jatuh_tempo'], $item['status_bayar'])) :
                                        ?>
                                        <br><span class="badge bg-danger">Terlambat</span>
                                        <?php
                                    endif; ?>
                                </td>
                                <td>
                                    <?php if ($item['status_bayar'] === 'sudah_bayar') :
                                        ?>
                                        <span class="badge bg-success">✅ Sudah Bayar</span>
                                        <?php if (!empty($item['tanggal_bayar'])) :
                                            ?>
                                            <br><small class="text-muted"><?= $formatTanggal($item['tanggal_bayar']) ?></small>
                                            <?php
                                        endif; ?>
                                        <?php
                                    else :
                                        ?>
                                        <span class="badge bg-warning">⏳ Menunggu Pembayaran</span>
                                        <?php
                                    endif; ?>
                                </td>
                                <td>
                                    <?php if ($item['status_bayar'] === 'sudah_bayar' && !empty($item['id'])) :
                                        ?>
                                        <a href="<?= url('/spp/' . (int)$item['id'] . '/bukti') ?>" 
                                           class="btn btn-sm btn-outline-primary"
                                           title="Lihat Bukti Pembayaran">
                                            📄 Bukti
                                        </a>
                                        <?php
                                    endif; ?>
                                </td>
                            </tr>
                            <?php
                        endforeach; ?>
                        <?php
                    endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- INFO FOOTER -->
    <div class="mt-4 p-3 bg-light rounded">
        <h6 class="mb-3">ℹ️ Informasi Penting</h6>
        <ul class="mb-0 small">
            <li>Pembayaran SPP dilakukan melalui bendahara sekolah atau melalui sistem online.</li>
            <li>Jika sudah membayar, tunggu 1-2 hari kerja untuk status terupdate.</li>
            <li>Hubungi bendahara sekolah jika ada pertanyaan tentang pembayaran.</li>
            <li>Jangan lupa untuk menyimpan bukti pembayaran.</li>
        </ul>
    </div>
</div>

<style>
    .card {
        border: none;
        border-top: 3px solid #007bff;
    }

    .card-header {
        border-bottom: 1px solid #dee2e6;
        font-weight: 600;
    }

    .table-danger {
        background-color: #f8d7da !important;
    }

    .badge {
        font-size: 0.85rem;
        padding: 0.4rem 0.6rem;
    }

    .btn-sm {
        font-size: 0.85rem;
    }

    .alert {
        border-left: 4px solid currentColor;
    }
</style>

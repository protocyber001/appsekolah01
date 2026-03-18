<?php require_once ROOT_PATH . '/app/Views/layouts/header.php'; ?>

<div class="container-fluid">
    <!-- Header -->
    <div class="page-header d-flex justify-content-between align-items-center">
        <div>
            <h1>💰 Input Pembayaran SPP</h1>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="<?= url('/spp') ?>">SPP</a></li>
                    <li class="breadcrumb-item active">Input Pembayaran</li>
                </ol>
            </nav>
        </div>
        <a href="<?= url('/spp') ?>" class="btn btn-outline-secondary">← Kembali</a>
    </div>

    <!-- Info Card -->
    <div class="card mb-4 bg-light">
        <div class="card-body">
            <div class="row">
                <div class="col-md-4">
                    <strong>Nama Siswa:</strong><br>
                    <?= htmlspecialchars($siswa['nama_lengkap'] ?? '-') ?>
                </div>
                <div class="col-md-4">
                    <strong>NISN:</strong><br>
                    <?= htmlspecialchars($siswa['nisn'] ?? '-') ?>
                </div>
                <div class="col-md-4">
                    <strong>Bulan/Tahun:</strong><br>
                    <?php
                        $bulanNama = date('F', mktime(0, 0, 0, $spp['bulan'], 1));
                        echo htmlspecialchars($bulanNama) . ' ' . $spp['tahun'];
                    ?>
                </div>
            </div>
            <hr>
            <div class="row">
                <div class="col-md-4">
                    <strong>Nominal SPP:</strong><br>
                    <span class="badge bg-primary">Rp <?= number_format($spp['nominal'], 0, ',', '.') ?></span>
                </div>
                <div class="col-md-4">
                    <strong>Status Saat Ini:</strong><br>
                    <?php
                        $statusClass = match ($spp['status']) {
                            'lunas' => 'bg-success',
                            'terlambat' => 'bg-danger',
                            default => 'bg-warning'
                        };
                        $statusText = match ($spp['status']) {
                            'lunas' => 'Lunas',
                            'terlambat' => 'Terlambat',
                            default => 'Belum Bayar'
                        };
                        ?>
                    <span class="badge <?= $statusClass ?>"><?= $statusText ?></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Form Pembayaran -->
    <div class="card">
        <div class="card-body">
            <h5 class="card-title mb-4">Form Pembayaran</h5>

            <!-- Warning peringatan terlambat -->
            <div class="alert alert-warning d-none" id="alert-terlambat" role="alert">
                ⚠️ Pembayaran setelah tanggal 10 akan dicatat sebagai <strong>TERLAMBAT</strong>
            </div>

            <form id="form-spp" 
                  data-action="<?= url("/spp/{$spp['id']}/bayar") ?>"
                  data-method="POST"
                  enctype="multipart/form-data">
                
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label for="tanggal-bayar" class="form-label">Tanggal Bayar <span class="text-danger">*</span></label>
                        <input type="date" class="form-control" id="tanggal-bayar" name="tanggal_bayar" 
                               value="<?= date('Y-m-d') ?>" required>
                        <small class="form-text text-muted">Pembayaran <= 10 = Lunas, > 10 = Terlambat</small>
                    </div>

                    <div class="col-md-6">
                        <label for="metode-bayar" class="form-label">Metode Bayar <span class="text-danger">*</span></label>
                        <div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="metode_bayar" id="metode-tunai" value="tunai" checked>
                                <label class="form-check-label" for="metode-tunai">
                                    💵 Tunai
                                </label>
                            </div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="metode_bayar" id="metode-transfer" value="transfer">
                                <label class="form-check-label" for="metode-transfer">
                                    🏦 Transfer
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Bukti Upload (tampil jika Transfer) -->
                <div class="row g-3 mb-4 d-none" id="bukti-upload-section">
                    <div class="col-md-12">
                        <label for="bukti-bayar" class="form-label">Bukti Transfer <span class="text-danger">*</span></label>
                        <input type="file" class="form-control" id="bukti-bayar" name="bukti_bayar" 
                               accept=".jpg,.jpeg,.png,.pdf">
                        <small class="form-text text-muted">Format: JPG, PNG, PDF (max 2MB)</small>
                    </div>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-md-12">
                        <label for="keterangan" class="form-label">Keterangan (Opsional)</label>
                        <textarea class="form-control" id="keterangan" name="keterangan" rows="3" 
                                  placeholder="Catatan pembayaran..."></textarea>
                    </div>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-success" id="btn-simpan-bayar">
                        💾 Simpan Pembayaran
                    </button>
                    <a href="<?= url('/spp') ?>" class="btn btn-outline-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
</div>

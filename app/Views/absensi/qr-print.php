<?php require_once ROOT_PATH . '/app/Views/layouts/header.php'; ?>

<div class="container-fluid" style="padding: 2rem;">
    
    <!-- Print Header -->
    <div style="text-align: center; margin-bottom: 2rem; display: none;" id="print-header">
        <h2><?= htmlspecialchars($kelas['nama_kelas']) ?></h2>
        <p>QR Code Check-in Absensi</p>
        <p>Tanggal: <?= date('d F Y', strtotime($tanggal)) ?></p>
    </div>

    <!-- Print Button -->
    <div style="text-align: center; margin-bottom: 2rem;" id="action-buttons">
        <button onclick="window.print()" class="btn btn-primary">
            🖨️ Print QR Codes
        </button>
        <a href="<?= url('/absensi') ?>" class="btn btn-secondary">
            ← Kembali
        </a>
    </div>

    <!-- QR Grid for Print (A4) -->
    <div id="qr-print-area" style="background: white; padding: 2rem;">
        
        <div style="text-align: center; margin-bottom: 2rem;">
            <h3><?= htmlspecialchars($kelas['nama_kelas']) ?></h3>
            <p>QR Code Check-in Absensi</p>
            <p>Tanggal: <?= date('d F Y', strtotime($tanggal)) ?></p>
        </div>

        <!-- Grid of QR Codes (6 per row for A4) -->
        <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 2rem; padding: 1rem;">
            <?php foreach ($siswa_list as $index => $siswa) : ?>
                <div style="text-align: center; page-break-inside: avoid;">
                    <img src="<?= htmlspecialchars($siswa['qr_url']) ?>" 
                         alt="QR <?= htmlspecialchars($siswa['nama']) ?>"
                         style="width: 150px; height: 150px; margin-bottom: 0.5rem;">
                    <div style="font-size: 0.9rem;">
                        <strong><?= htmlspecialchars($siswa['nama']) ?></strong><br>
                        <small><?= htmlspecialchars($siswa['nisn']) ?></small>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div style="text-align: center; margin-top: 2rem; font-size: 0.9rem; color: #666;">
            <p>Total: <?= $total ?> siswa</p>
        </div>

    </div>

</div>

<style media="print">
    body {
        margin: 0;
        padding: 0;
    }

    #action-buttons {
        display: none !important;
    }

    #print-header {
        display: block !important;
    }

    #qr-print-area {
        margin: 0;
        padding: 0;
    }

    .page-break {
        page-break-after: always;
    }

    * {
        margin: 0;
        padding: 0;
    }
</style>

<?php require_once ROOT_PATH . '/app/Views/layouts/footer.php'; ?>

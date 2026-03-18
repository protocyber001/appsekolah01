<?php require_once ROOT_PATH . '/app/Views/layouts/header.php'; ?>

<div class="container" style="max-width: 800px; margin: 40px auto;">
    <!-- Bukti Pembayaran -->
    <div id="bukti-print" style="padding: 40px; border: 1px solid #ddd; background: white;">
        <!-- Header -->
        <div style="text-align: center; margin-bottom: 30px; border-bottom: 2px solid #333; padding-bottom: 20px;">
            <h2 style="margin: 0; color: #333;">Bukti Pembayaran SPP</h2>
            <p style="margin: 5px 0; color: #666;">
                No. Bukti: <strong>SPP-<?= $spp['tahun'] ?>-<?= str_pad($spp['bulan'], 2, '0', STR_PAD_LEFT) ?>-<?= $spp['id'] ?></strong>
            </p>
            <p style="margin: 5px 0; color: #999; font-size: 12px;">
                Cetak: <?= date('d-m-Y H:i:s') ?>
            </p>
        </div>

        <!-- Info Siswa -->
        <div style="margin-bottom: 30px;">
            <table style="width: 100%; border-collapse: collapse;">
                <tr>
                    <td style="padding: 10px 0;"><strong>Nama Siswa</strong></td>
                    <td style="padding: 10px 0;">: <?= htmlspecialchars($siswa['nama_lengkap'] ?? '-') ?></td>
                </tr>
                <tr>
                    <td style="padding: 10px 0;"><strong>NISN</strong></td>
                    <td style="padding: 10px 0;">: <?= htmlspecialchars($siswa['nisn'] ?? '-') ?></td>
                </tr>
                <tr>
                    <td style="padding: 10px 0;"><strong>NIS</strong></td>
                    <td style="padding: 10px 0;">: <?= htmlspecialchars($siswa['nis'] ?? '-') ?></td>
                </tr>
            </table>
        </div>

        <!-- Detail Pembayaran -->
        <div style="margin-bottom: 30px; border-top: 1px solid #ddd; border-bottom: 1px solid #ddd; padding: 20px 0;">
            <table style="width: 100%; border-collapse: collapse;">
                <tr style="background: #f5f5f5;">
                    <td style="padding: 10px; border: 1px solid #ddd;"><strong>Bulan/Tahun</strong></td>
                    <td style="padding: 10px; border: 1px solid #ddd;">
                        <?php
                            $bulanNama = date('F', mktime(0, 0, 0, $spp['bulan'], 1));
                            echo htmlspecialchars($bulanNama) . ' ' . $spp['tahun'];
                        ?>
                    </td>
                </tr>
                <tr>
                    <td style="padding: 10px; border: 1px solid #ddd;"><strong>Nominal SPP</strong></td>
                    <td style="padding: 10px; border: 1px solid #ddd;">Rp <?= number_format($spp['nominal'], 0, ',', '.') ?></td>
                </tr>
                <tr style="background: #f5f5f5;">
                    <td style="padding: 10px; border: 1px solid #ddd;"><strong>Tanggal Bayar</strong></td>
                    <td style="padding: 10px; border: 1px solid #ddd;">
                        <?php if ($spp['tanggal_bayar']) : ?>
                            <?= date('d-m-Y', strtotime($spp['tanggal_bayar'])) ?>
                        <?php else : ?>
                            -
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <td style="padding: 10px; border: 1px solid #ddd;"><strong>Metode Bayar</strong></td>
                    <td style="padding: 10px; border: 1px solid #ddd;">
                        <?php
                            $metode = match ($spp['metode_bayar'] ?? '') {
                                'tunai' => '💵 Tunai (Cash)',
                                'transfer' => '🏦 Transfer Bank',
                                default => '-'
                            };
                            echo $metode;
                            ?>
                    </td>
                </tr>
                <tr style="background: #f5f5f5;">
                    <td style="padding: 10px; border: 1px solid #ddd;"><strong>Status</strong></td>
                    <td style="padding: 10px; border: 1px solid #ddd;">
                        <?php
                            $status = match ($spp['status'] ?? '') {
                                'lunas' => '✅ LUNAS',
                                'terlambat' => '⚠️ TERLAMBAT',
                                default => '❌ BELUM BAYAR'
                            };
                            echo $status;
                            ?>
                    </td>
                </tr>
            </table>
        </div>

        <!-- Keterangan -->
        <?php if (!empty($spp['keterangan'])) : ?>
        <div style="margin-bottom: 30px;">
            <strong>Keterangan:</strong><br>
            <p style="margin: 10px 0; color: #666; font-size: 14px;">
                <?= nl2br(htmlspecialchars($spp['keterangan'])) ?>
            </p>
        </div>
        <?php endif; ?>

        <!-- Footer -->
        <div style="margin-top: 40px; padding-top: 20px; border-top: 1px solid #ddd; text-align: center; color: #999; font-size: 12px;">
            <p>Bukti ini sah dan dapat digunakan sebagai tanda bukti pembayaran SPP</p>
            <p style="margin: 5px 0;">Sistem Manajemen Sekolah</p>
        </div>
    </div>

    <!-- Action Buttons -->
    <div style="margin-top: 30px; text-align: center;">
        <button type="button" class="btn btn-primary" id="btn-print" onclick="window.print()">
            🖨️ Cetak Bukti
        </button>
        <a href="<?= url('/spp') ?>" class="btn btn-outline-secondary">
            ← Kembali
        </a>
    </div>
</div>

<style>
@media print {
    #btn-print,
    .btn,
    .navbar,
    .page-header,
    #sidebar,
    .app-footer {
        display: none !important;
    }
    
    body {
        margin: 0;
        padding: 0;
    }
    
    #bukti-print {
        border: none !important;
        box-shadow: none !important;
    }
}
</style>

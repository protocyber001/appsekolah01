<?php

/**
 * spp/payment-pending.php — Pending Payment Page
 * Variables: $orderId, $message
 */
?>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <!-- Pending Card -->
            <div class="card border-warning">
                <div class="card-body text-center py-5">
                    <!-- Pending Icon -->
                    <div style="font-size: 60px; margin-bottom: 20px;">
                        ⏳
                    </div>

                    <h3 class="text-warning mb-3">Pembayaran Sedang Diproses</h3>
                    
                    <p class="text-muted mb-4">
                        Pembayaran Anda sedang menunggu konfirmasi dari bank atau payment provider.
                    </p>

                    <!-- Order ID -->
                    <div class="alert alert-light border p-3 mb-4">
                        <p class="small text-muted mb-2">Nomor Pesanan</p>
                        <p style="font-family: monospace; color: #ffc107; font-weight: bold;">
                            <?= htmlspecialchars($orderId, ENT_QUOTES); ?>
                        </p>
                    </div>

                    <!-- Info Section -->
                    <div class="alert alert-light border-left border-info">
                        <h6 class="text-left mb-3">ℹ️ Status Pembayaran</h6>
                        <p class="text-left small mb-0">
                            Sistem kami akan secara otomatis memperbarui status pembayaran ketika konfirmasi 
                            dari bank diterima. Biasanya memakan waktu beberapa menit hingga beberapa jam.
                        </p>
                    </div>

                    <!-- What to do -->
                    <div class="alert alert-light border-left border-success">
                        <h6 class="text-left mb-3">Apa yang harus dilakukan?</h6>
                        <ol class="text-left small mb-0">
                            <li>Tunggu konfirmasi dari bank (biasanya hingga 2-4 jam)</li>
                            <li>Cek email untuk notifikasi pembayaran</li>
                            <li>Periksa kembali status SPP Anda nanti</li>
                            <li>Jangan menutup halaman ini sampai selesai</li>
                        </ol>
                    </div>

                    <!-- Action Buttons -->
                    <div class="d-grid gap-2 mt-4">
                        <a href="/spp/saya" class="btn btn-primary btn-lg">
                            📊 Kembali ke SPP Saya
                        </a>
                        <a href="/spp" class="btn btn-outline-secondary">
                            📋 Lihat Daftar SPP
                        </a>
                    </div>

                    <!-- Support Section -->
                    <div class="alert alert-info mt-4">
                        <p class="small mb-2">
                            <strong>Butuh bantuan?</strong>
                        </p>
                        <p class="small mb-0">
                            <a href="/hubungi-admin">Hubungi Admin</a> jika status tidak berubah setelah 24 jam
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .card {
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    }
    .btn-lg {
        padding: 12px 20px;
        font-size: 15px;
    }
</style>

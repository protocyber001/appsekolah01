<?php

/**
 * spp/payment-error.php — Error Page
 * Variables: $orderId, $message, $paymentId
 */

?>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <!-- Error Card -->
            <div class="card border-danger">
                <div class="card-body text-center py-5">
                    <!-- Error Icon -->
                    <div style="font-size: 60px; margin-bottom: 20px;">
                        ❌
                    </div>

                    <h3 class="text-danger mb-3">Pembayaran Gagal</h3>
                    
                    <p class="text-muted mb-4">
                        <?= htmlspecialchars($message ?? 'Pembayaran Anda tidak dapat diproses.', ENT_QUOTES) ?>
                    </p>

                    <!-- Order ID (if available) -->
                    <?php if (!empty($orderId)) :
                        ?>
                    <div class="alert alert-light border p-3 mb-4">
                        <p class="small text-muted mb-2">Nomor Pesanan</p>
                        <p style="font-family: monospace; color: #dc3545; font-weight: bold;">
                            <?= htmlspecialchars($orderId, ENT_QUOTES) ?>
                        </p>
                    </div>
                        <?php
                    endif; ?>

                    <!-- Troubleshooting Tips -->
                    <div class="alert alert-light border-left border-warning">
                        <h6 class="text-left mb-3">💡 Kemungkinan Penyebab:</h6>
                        <ul class="text-left small mb-0">
                            <li>Saldo kartu/rekening tidak mencukupi</li>
                            <li>Batas transaksi harian sudah terlampaui</li>
                            <li>Data yang dimasukkan tidak sesuai</li>
                            <li>Koneksi internet terputus</li>
                        </ul>
                    </div>

                    <!-- Action Buttons -->
                    <div class="d-grid gap-2 mt-4">
                        <?php if (!empty($paymentId)) :
                            ?>
                        <a href="/spp/<?= htmlspecialchars($paymentId, ENT_QUOTES) ?>/bayar-online" class="btn btn-primary btn-lg">
                            🔄 Coba Lagi
                        </a>
                            <?php
                        else :
                            ?>
                        <a href="/spp/saya" class="btn btn-primary btn-lg">
                            🔄 Kembali ke SPP Saya
                        </a>
                            <?php
                        endif; ?>
                        <a href="/spp" class="btn btn-outline-secondary">
                            📋 Lihat Daftar SPP
                        </a>
                    </div>

                    <!-- Contact Support -->
                    <div class="alert alert-info mt-4">
                        <p class="small mb-0">
                            Jika masalah berlanjut, silakan 
                            <a href="/hubungi-admin">hubungi Admin</a>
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

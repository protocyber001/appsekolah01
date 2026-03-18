<?php

/**
 * spp/payment-success.php — Success Page setelah pembayaran
 * Variables: $orderId, $status
 */

?>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <!-- Success Card -->
            <div class="card border-success">
                <div class="card-body text-center py-5">
                    <!-- Success Icon -->
                    <div style="font-size: 60px; margin-bottom: 20px;">
                        ✅
                    </div>

                    <h3 class="text-success mb-3">Pembayaran Berhasil!</h3>
                    
                    <p class="text-muted mb-4">
                        Pembayaran SPP Anda telah diterima dan diproses.
                    </p>

                    <!-- Order Details -->
                    <div class="alert alert-light border p-3 mb-4">
                        <p class="small text-muted mb-2">Nomor Pesanan</p>
                        <p style="font-family: monospace; color: #007bff; font-weight: bold;">
                            <?= htmlspecialchars($orderId, ENT_QUOTES) ?>
                        </p>
                    </div>

                    <!-- Status Info -->
                    <?php if ($status && isset($status['status'])) :
                        ?>
                    <div class="alert alert-info">
                        <p class="small mb-0">
                            <strong>Status:</strong> 
                            <?php
                                $statusMap = [
                                    'lunas' => '✅ Lunas',
                                    'settlement' => '✅ Lunas',
                                    'capture' => '✅ Lunas',
                                    'pending' => '⏳ Menunggu Konfirmasi',
                                    'unknown' => '❓ Sedang Diproses'
                                ];
                                $displayStatus = $statusMap[$status['status']] ?? 'Sedang Diproses';
                                echo htmlspecialchars($displayStatus, ENT_QUOTES);
                                ?>
                        </p>
                    </div>
                        <?php
                    endif; ?>

                    <!-- Next Steps -->
                    <div class="alert alert-light border-left border-success">
                        <h6 class="text-left mb-3">Langkah Selanjutnya:</h6>
                        <ol class="text-left small">
                            <li>Kuitansi pembayaran akan dikirim ke email Anda</li>
                            <li>Anda dapat mencetak kuitansi kapan saja dari menu SPP</li>
                            <li>Status SPP akan diperbarui dalam beberapa menit</li>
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
                </div>
            </div>

            <!-- Support Info -->
            <div class="alert alert-info mt-3 text-center">
                <small>
                    Ada pertanyaan? 
                    <a href="/hubungi-admin">Hubungi Admin</a>
                </small>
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

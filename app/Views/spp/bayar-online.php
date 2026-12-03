<?php

/**
 * spp/bayar-online.php — Payment Page dengan Midtrans Snap
 * Variables: $payment, $snapToken, $orderId, $clientKey, $bulanNama
 */
?>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <!-- Header Card -->
            <div class="card border-primary mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">🔒 Pembayaran SPP Online</h5>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <p class="text-muted mb-1">Nama Siswa</p>
                            <h6><?= htmlspecialchars($payment['nama_lengkap'], ENT_QUOTES); ?></h6>
                        </div>
                        <div class="col-md-6">
                            <p class="text-muted mb-1">Kelas</p>
                            <h6><?= htmlspecialchars($payment['nama_kelas'], ENT_QUOTES); ?></h6>
                        </div>
                    </div>

                    <hr>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <p class="text-muted mb-1">Bulan & Tahun</p>
                            <h6><?= htmlspecialchars($bulanNama, ENT_QUOTES); ?> <?= htmlspecialchars($payment['tahun'], ENT_QUOTES); ?></h6>
                        </div>
                        <div class="col-md-6">
                            <p class="text-muted mb-1">Nomor Pesanan</p>
                            <h6 style="font-family: monospace; color: #007bff;"><?= htmlspecialchars($orderId, ENT_QUOTES); ?></h6>
                        </div>
                    </div>

                    <hr>

                    <!-- Amount Box -->
                    <div class="alert alert-info d-flex justify-content-between align-items-center p-4">
                        <span class="h6 mb-0">Total Pembayaran</span>
                        <span class="h4 mb-0" style="color: #28a745; font-weight: bold;">
                            Rp <?= number_format($payment['nominal'], 0, ',', '.'); ?>
                        </span>
                    </div>

                    <!-- Payment Methods Info -->
                    <div class="alert alert-light border">
                        <p class="small text-muted mb-2"><strong>Metode Pembayaran:</strong></p>
                        <p class="small">
                            💳 Kartu Kredit/Debit · 🏦 Transfer Bank · 📱 E-Wallet (GoPay, OVO, DANA) · 🎫 QRIS
                        </p>
                    </div>

                    <!-- Snap Button -->
                    <div class="d-grid gap-2 mt-4">
                        <button 
                            id="pay-button" 
                            class="btn btn-primary btn-lg"
                            onclick="paymentFormHandler(event)"
                            style="height: 50px; font-size: 16px; font-weight: bold;">
                            💳 Lanjutkan ke Pembayaran
                        </button>
                    </div>

                    <!-- Security Info -->
                    <div class="alert alert-light border-left border-success mt-3">
                        <p class="small mb-0">
                            🔐 <strong>Pembayaran aman & terenkripsi oleh Midtrans</strong>
                        </p>
                        <p class="small text-muted mt-1 mb-0">
                            Transaksi Anda dilindungi oleh standar keamanan internasional
                        </p>
                    </div>
                </div>
            </div>

            <!-- Info Section -->
            <div class="card border-secondary">
                <div class="card-header bg-light">
                    <h6 class="mb-0">ℹ️ Informasi Penting</h6>
                </div>
                <div class="card-body">
                    <ul class="small mb-0">
                        <li>Pembayaran dapat dilakukan melalui berbagai metode</li>
                        <li>Kuitansi otomatis akan dikirim ke email Anda setelah pembayaran berhasil</li>
                        <li>Status pembayaran dapat diperiksa kembali di menu SPP Saya</li>
                        <li>Hubungi Admin jika mengalami masalah pembayaran</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Midtrans Snap JS -->
<script src="https://app.sandbox.midtrans.com/snap/snap.js"></script>
<script type="text/javascript">
    // Set client key
    Snap.setClientKey('<?= htmlspecialchars($clientKey, ENT_QUOTES); ?>');

    function paymentFormHandler(e) {
        e.preventDefault();
        
        // Show loading
        const btn = document.getElementById('pay-button');
        const originalText = btn.innerHTML;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Memproses...';
        btn.disabled = true;

        // Call Snap
        Snap.pay('<?= htmlspecialchars($snapToken, ENT_QUOTES); ?>', {
            onSuccess: function(result) {
                console.log('Payment Success:', result);
                // Redirect to success page
                window.location.href = '/spp/payment-success?order_id=<?= htmlspecialchars($orderId, ENT_QUOTES); ?>';
            },
            onPending: function(result) {
                console.log('Payment Pending:', result);
                // Redirect to pending page
                window.location.href = '/spp/payment-pending?order_id=<?= htmlspecialchars($orderId, ENT_QUOTES); ?>';
            },
            onError: function(result) {
                console.log('Payment Error:', result);
                // Reset button
                btn.innerHTML = originalText;
                btn.disabled = false;
                
                // Show error alert
                if (window.UI && window.UI.toast) {
                    window.UI.toast('Pembayaran gagal. Silakan coba lagi.', 'error');
                } else {
                    alert('Pembayaran gagal. Silakan coba lagi.');
                }
            },
            onClose: function() {
                console.log('Payment Dialog Closed');
                // Reset button
                btn.innerHTML = originalText;
                btn.disabled = false;
            }
        });
    }
</script>

<style>
    .card {
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    .card-header {
        border-bottom: 2px solid #f0f0f0;
    }
    .btn-primary {
        background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
        border: none;
    }
    .btn-primary:hover {
        background: linear-gradient(135deg, #0056b3 0%, #004085 100%);
    }
</style>

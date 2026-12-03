<?php
/**
 * View: Pembayaran Pendaftaran PPDB
 * Path: app/Views/ppdb/pembayaran.php
 */
?>

<div class="container mt-5">
    <div class="row">
        <div class="col-md-8">
            <!-- Header -->
            <div class="card card-header-info mb-4">
                <div class="card-body text-center">
                    <h2 class="card-title mb-0">Pembayaran Biaya Pendaftaran</h2>
                    <p class="text-white small mb-0 mt-2">Tahun Ajaran <?= htmlspecialchars($tahunAjaran); ?></p>
                </div>
            </div>

            <!-- Status Alert -->
            <?php if ($pembayaranStatus === 'verified'): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fas fa-check-circle"></i>
                <strong>Pembayaran Berhasil!</strong> Biaya pendaftaran Anda telah dikonfirmasi.
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php elseif ($pembayaranStatus === 'expired'): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="fas fa-exclamation-circle"></i>
                <strong>Pembayaran Kadaluarsa!</strong> Silakan lakukan pembayaran ulang.
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <!-- Payment Info -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">Rincian Pembayaran</h5>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-sm-6">
                            <label class="form-label text-muted fw-bold small">Nama Lengkap</label>
                            <p><?= htmlspecialchars($calonSiswa['nama_lengkap']); ?></p>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label text-muted fw-bold small">Email</label>
                            <p><?= htmlspecialchars($calonSiswa['email']); ?></p>
                        </div>
                    </div>
                    <hr />
                    <div class="row mb-3">
                        <div class="col-sm-6">
                            <label class="form-label text-muted fw-bold small">Jenis Pembayaran</label>
                            <p>
                                <span class="badge bg-primary">
                                    Biaya Pendaftaran
                                </span>
                            </p>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label text-muted fw-bold small">Nomor Referensi</label>
                            <p class="font-monospace"><?= htmlspecialchars($pembayaran['nomor_referensi'] ?? '-'); ?></p>
                        </div>
                    </div>
                    <hr />

                    <!-- Amount -->
                    <div class="bg-light p-3 rounded mb-3">
                        <p class="text-muted small mb-1">Nominal Pembayaran</p>
                        <h3 class="mb-0 text-primary">
                            Rp <?= number_format($nominalPembayaran, 0, ',', '.'); ?>
                        </h3>
                    </div>

                    <!-- Payment Status -->
                    <div class="alert alert-info small mb-0">
                        <i class="fas fa-info-circle"></i>
                        <strong>Status Pembayaran:</strong> <span class="fw-bold"><?= ucfirst($pembayaranStatus); ?></span>
                    </div>
                </div>
            </div>

            <!-- Payment Method Selection -->
            <?php if ($pembayaranStatus !== 'verified'): ?>
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">Pilih Metode Pembayaran</h5>
                </div>
                <div class="card-body">
                    <div class="row" id="paymentMethods">
                        <!-- Bank Transfer -->
                        <div class="col-md-6 mb-3">
                            <div class="card payment-method-card" data-method="transfer">
                                <div class="card-body text-center p-4">
                                    <i class="fas fa-university fa-2x text-primary mb-3"></i>
                                    <h6 class="card-title">Transfer Bank</h6>
                                    <p class="text-muted small">Kerjasama dengan BCA, BNI, Mandiri, dll</p>
                                    <button type="button" class="btn btn-sm btn-outline-primary btn-select-method" 
                                            data-method="transfer">
                                        Pilih
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- E-wallet -->
                        <div class="col-md-6 mb-3">
                            <div class="card payment-method-card" data-method="ewallet">
                                <div class="card-body text-center p-4">
                                    <i class="fas fa-mobile-alt fa-2x text-success mb-3"></i>
                                    <h6 class="card-title">E-Wallet</h6>
                                    <p class="text-muted small">GoPay, OVO, DANA, LinkAja</p>
                                    <button type="button" class="btn btn-sm btn-outline-success btn-select-method" 
                                            data-method="ewallet">
                                        Pilih
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Debit/Credit Card -->
                        <div class="col-md-6 mb-3">
                            <div class="card payment-method-card" data-method="card">
                                <div class="card-body text-center p-4">
                                    <i class="fas fa-credit-card fa-2x text-warning mb-3"></i>
                                    <h6 class="card-title">Kartu Kredit</h6>
                                    <p class="text-muted small">Visa, Mastercard, dan lainnya</p>
                                    <button type="button" class="btn btn-sm btn-outline-warning btn-select-method" 
                                            data-method="card">
                                        Pilih
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Virtual Account -->
                        <div class="col-md-6 mb-3">
                            <div class="card payment-method-card" data-method="va">
                                <div class="card-body text-center p-4">
                                    <i class="fas fa-barcode fa-2x text-info mb-3"></i>
                                    <h6 class="card-title">Virtual Account</h6>
                                    <p class="text-muted small">ATM / E-banking Bank</p>
                                    <button type="button" class="btn btn-sm btn-outline-info btn-select-method" 
                                            data-method="va">
                                        Pilih
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Instructions Card -->
            <div class="card" id="instructionsCard" style="display: none;">
                <div class="card-header">
                    <h5 class="card-title mb-0">Instruksi Pembayaran</h5>
                </div>
                <div class="card-body" id="instructionsContent">
                    <!-- Will be filled by JavaScript -->
                </div>
            </div>

            <!-- Payment Button -->
            <div class="card" id="paymentButtonCard" style="display: none;">
                <div class="card-body text-center">
                    <button type="button" class="btn btn-primary btn-lg w-100" id="btnProceedPayment">
                        <i class="fas fa-credit-card"></i> Lanjut Pembayaran
                    </button>
                    <p class="text-muted small mt-3 mb-0">
                        Anda akan dialihkan ke sistem pembayaran aman kami
                    </p>
                </div>
            </div>
            <?php else: ?>
            <!-- Payment Verified -->
            <div class="card mb-4">
                <div class="card-header bg-success text-white">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-check-circle"></i> Pembayaran Terverifikasi
                    </h5>
                </div>
                <div class="card-body text-center py-5">
                    <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                    <h5 class="mb-3">Terima kasih telah melakukan pembayaran</h5>
                    <p class="text-muted mb-4">
                        Biaya pendaftaran Anda telah dikonfirmasi dan berhasil diproses.
                    </p>
                    <p class="small text-muted mb-4">
                        Tanggal Pembayaran: <strong><?= date('d/m/Y H:i', strtotime($pembayaran['verified_at'] ?? 'now')); ?></strong>
                    </p>
                    <a href="<?= url('/ppdb/pengumuman'); ?>" class="btn btn-success btn-lg">
                        <i class="fas fa-arrow-right"></i> Lanjut ke Pengumuman
                    </a>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Sidebar -->
        <div class="col-md-4">
            <!-- Info Card -->
            <div class="card card-warning mb-3">
                <div class="card-header">
                    <h5 class="card-title mb-0">Informasi Penting</h5>
                </div>
                <div class="card-body small">
                    <ul class="list-unstyled">
                        <li class="mb-2">
                            <i class="fas fa-check-circle text-success"></i>
                            Pembayaran aman dan terenkripsi
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-check-circle text-success"></i>
                            Konfirmasi instan atau 1x24 jam
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-check-circle text-success"></i>
                            Receipt otomatis via email
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-check-circle text-success"></i>
                            Uang kembali jika pembayaran gagal
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Help Card -->
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Butuh Bantuan?</h5>
                </div>
                <div class="card-body small">
                    <p class="mb-2">
                        Jika ada kesulitan pembayaran, hubungi:
                    </p>
                    <div class="d-grid gap-2">
                        <a href="tel:+62812xxxx" class="btn btn-sm btn-outline-primary">
                            <i class="fas fa-phone"></i> Hubungi Admin
                        </a>
                        <a href="mailto:admin@sekolah.id" class="btn btn-sm btn-outline-info">
                            <i class="fas fa-envelope"></i> Email Support
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Payment Instructions Template -->
<div id="instructionsTemplate" style="display: none;">
    <div id="instructions-transfer" class="instructions-content">
        <h6 class="mb-3">Langkah Pembayaran via Transfer Bank</h6>
        <ol class="ps-3 mb-0">
            <li class="mb-2">Buka aplikasi banking Anda</li>
            <li class="mb-2">Masuk ke menu "Transfer" atau "Pembayaran"</li>
            <li class="mb-2">Pilih bank tujuan sesuai instruksi</li>
            <li class="mb-2">Masukkan nomor virtual account yang diberikan</li>
            <li class="mb-2">Masukkan nominal: <strong>Rp <?= number_format($nominalPembayaran, 0, ',', '.'); ?></strong></li>
            <li class="mb-2">Verifikasi dan lanjutkan transaksi</li>
            <li>Pembayaran akan dikonfirmasi otomatis dalam 1x24 jam</li>
        </ol>
    </div>

    <div id="instructions-ewallet" class="instructions-content">
        <h6 class="mb-3">Langkah Pembayaran via E-Wallet</h6>
        <ol class="ps-3 mb-0">
            <li class="mb-2">Buka aplikasi e-wallet (GoPay, OVO, DANA)</li>
            <li class="mb-2">Pilih menu "Pembayaran" atau "Pay"</li>
            <li class="mb-2">Masukkan nominal: <strong>Rp <?= number_format($nominalPembayaran, 0, ',', '.'); ?></strong></li>
            <li class="mb-2">Kirim ke nomor yang kami berikan</li>
            <li class="mb-2">Tunggu notifikasi konfirmasi</li>
            <li>Pembayaran akan dikonfirmasi otomatis dalam 1 jam</li>
        </ol>
    </div>

    <div id="instructions-card" class="instructions-content">
        <h6 class="mb-3">Langkah Pembayaran via Kartu Kredit</h6>
        <ol class="ps-3 mb-0">
            <li class="mb-2">Klik tombol "Lanjut Pembayaran"</li>
            <li class="mb-2">Anda akan dialihkan ke gateway pembayaran aman</li>
            <li class="mb-2">Masukkan data kartu kredit Anda</li>
            <li class="mb-2">Verifikasi dengan OTP yang dikirim ke ponsel</li>
            <li class="mb-2">Tunggu konfirmasi pembayaran</li>
            <li>Receipt akan dikirim ke email Anda</li>
        </ol>
    </div>

    <div id="instructions-va" class="instructions-content">
        <h6 class="mb-3">Langkah Pembayaran via Virtual Account</h6>
        <ol class="ps-3 mb-0">
            <li class="mb-2">Nomor Virtual Account akan ditampilkan</li>
            <li class="mb-2">Lakukan transfer melalui ATM atau e-banking</li>
            <li class="mb-2">Gunakan nominal: <strong>Rp <?= number_format($nominalPembayaran, 0, ',', '.'); ?></strong></li>
            <li class="mb-2">Virtual Account berlaku hingga 1x24 jam</li>
            <li class="mb-2">Pembayaran dikonfirmasi otomatis setelah transfer</li>
            <li>Jika tidak terkonfirmasi, hubungi admin</li>
        </ol>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const paymentMethodCards = document.querySelectorAll('.btn-select-method');
    const instructionsCard = document.getElementById('instructionsCard');
    const instructionsContent = document.getElementById('instructionsContent');
    const paymentButtonCard = document.getElementById('paymentButtonCard');
    const btnProceedPayment = document.getElementById('btnProceedPayment');
    let selectedMethod = null;
    
    // Select payment method
    paymentMethodCards.forEach(btn => {
        btn.addEventListener('click', function() {
            selectedMethod = this.dataset.method;
            
            // Update UI
            document.querySelectorAll('.payment-method-card').forEach(card => {
                card.classList.remove('border-primary');
                card.style.borderWidth = '1px';
            });
            
            this.closest('.payment-method-card').classList.add('border-primary');
            this.closest('.payment-method-card').style.borderWidth = '2px';
            
            // Show instructions
            const instructionsDiv = document.getElementById('instructions-' + selectedMethod);
            if (instructionsDiv) {
                instructionsContent.innerHTML = instructionsDiv.innerHTML;
                instructionsCard.style.display = 'block';
            }
            
            // Show payment button
            paymentButtonCard.style.display = 'block';
        });
    });
    
    // Proceed payment
    btnProceedPayment.addEventListener('click', async function() {
        if (!selectedMethod) {
            UI.toast('Pilih metode pembayaran terlebih dahulu', 'warning');
            return;
        }
        
        this.disabled = true;
        this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Meproses...';
        
        try {
            const response = await Api.post(
                '<?= url('/ppdb/pembayaran/process'); ?>',
                {
                    metode: selectedMethod
                }
            );
            
            if (response.success) {
                // Redirect to payment gateway
                if (response.data.redirect_url) {
                    window.location.href = response.data.redirect_url;
                } else {
                    UI.toast('Pembayaran berhasil diproses', 'success');
                    setTimeout(() => location.reload(), 1500);
                }
            } else {
                UI.toast(response.message || 'Gagal memproses pembayaran', 'error');
                this.disabled = false;
                this.innerHTML = '<i class="fas fa-credit-card"></i> Lanjut Pembayaran';
            }
        } catch (error) {
            console.error('Error:', error);
            UI.toast('Terjadi kesalahan: ' + error.message, 'error');
            this.disabled = false;
            this.innerHTML = '<i class="fas fa-credit-card"></i> Lanjut Pembayaran';
        }
    });
});
</script>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <h4 class="alert-heading">⚠️ Error Validasi</h4>
                <p class="mb-0">
                    <?= htmlspecialchars($message ?? 'Terjadi kesalahan validasi.', ENT_QUOTES) ?>
                </p>
            </div>

            <div class="card">
                <div class="card-body text-center">
                    <p class="text-muted mb-3">
                        Silakan kembali dan lengkapi filter yang diperlukan.
                    </p>
                    <a href="<?= htmlspecialchars($backUrl ?? url('/laporan'), ENT_QUOTES) ?>" 
                       class="btn btn-primary">
                        ← Kembali ke Laporan
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

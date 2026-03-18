<?php

/**
 * app/Views/gudang/show.php — Detail Data Terhapus
 */

?>

<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col-md-8">
            <h1 class="h3 mb-0">🗑️ Detail Data Terhapus</h1>
        </div>
        <div class="col-md-4 text-end">
            <a href="<?= url('/gudang/' . $tabel) ?>" class="btn btn-secondary btn-sm">
                ← Kembali ke <?= htmlspecialchars(ucfirst($tabel)) ?>
            </a>
        </div>
    </div>

    <!-- Info Penghapusan -->
    <div class="card mb-4 border-danger">
        <div class="card-header bg-danger bg-opacity-10">
            <h6 class="mb-0 text-danger">⚠️ Informasi Penghapusan</h6>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-3">
                    <label class="form-label text-muted">Tabel</label>
                    <p class="h6"><?= htmlspecialchars(ucfirst($tabel)) ?></p>
                </div>
                <div class="col-md-3">
                    <label class="form-label text-muted">ID Record</label>
                    <p class="h6"><?= $item['id'] ?></p>
                </div>
                <div class="col-md-3">
                    <label class="form-label text-muted">Dihapus Tanggal</label>
                    <p class="h6"><?= date('d/m/Y H:i:s', strtotime($item['deleted_at'])) ?></p>
                </div>
                <div class="col-md-3">
                    <label class="form-label text-muted">Dihapus Oleh</label>
                    <p class="h6"><?= htmlspecialchars($deleted_by_name) ?></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Data Content -->
    <div class="card mb-4">
        <div class="card-header bg-light">
            <h6 class="mb-0">📋 Data Record</h6>
        </div>
        <div class="card-body">
            <div class="row">
                <?php foreach ($item as $key => $value) :
                    ?>
                    <?php
                    // Skip internal fields
                    if (in_array($key, ['deleted_at', 'deleted_by'])) {
                        continue;
                    }

                    // Format value
                    $displayValue = $value;
                    if (is_null($value)) {
                        $displayValue = '<em class="text-muted">NULL</em>';
                    } elseif (strlen($value) > 100) {
                        $displayValue = '<small>' . htmlspecialchars(substr($value, 0, 100)) . '...</small>';
                    } else {
                        $displayValue = htmlspecialchars($value);
                    }
                    ?>
                    <div class="col-md-6 mb-3">
                        <label class="form-label text-muted"><strong><?= htmlspecialchars($key) ?></strong></label>
                        <p><code><?= $displayValue ?></code></p>
                    </div>
                    <?php
                endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Actions -->
    <div class="row">
        <div class="col-md-6">
            <div class="card border-success">
                <div class="card-header bg-success bg-opacity-10">
                    <h6 class="mb-0 text-success">✅ Restore Data</h6>
                </div>
                <div class="card-body">
                    <p class="text-muted">Kembalikan data ini ke status aktif. Data akan muncul kembali di tampilan normal.</p>
                    <form method="POST" action="<?= url('/gudang/' . $tabel . '/' . $item['id'] . '/restore') ?>" 
                          onsubmit="return confirm('Restore data ini kembali ke status aktif?');">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                        <button type="submit" class="btn btn-success w-100">
                            <i class="bi bi-arrow-repeat"></i> Restore Data
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card border-danger">
                <div class="card-header bg-danger bg-opacity-10">
                    <h6 class="mb-0 text-danger">🗑️ Purge (Hapus Permanen)</h6>
                </div>
                <div class="card-body">
                    <p class="text-muted"><strong>⚠️ PERINGATAN:</strong> Aksi ini akan menghapus data secara permanen. Data tidak bisa dikembalikan!</p>
                    <form method="POST" action="<?= url('/gudang/' . $tabel . '/' . $item['id'] . '/purge') ?>" 
                          onsubmit="return confirm('⚠️ Hapus data PERMANEN?\\n\\nAksi ini tidak bisa dikembalikan!\\n\\nYakin lanjutkan?');">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                        <button type="submit" class="btn btn-danger w-100">
                            <i class="bi bi-trash"></i> Purge (Hard Delete)
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

</div>

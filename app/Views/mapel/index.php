<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * View: mapel/index.php — Halaman Daftar Mata Pelajaran
 * ═══════════════════════════════════════════════════════════════════════════
 * Hanya admin yang boleh akses.
 * Fitur: search, toggle aktif, edit, hapus (soft delete).
 * ═══════════════════════════════════════════════════════════════════════════
*/

require_once __DIR__ . '/../layouts/header.php';
?>

<div class="page-header">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h1 class="page-title">📚 <?= htmlspecialchars($title) ?></h1>
            <p class="text-muted">Kelola data mata pelajaran</p>
        </div>
        
        <div class="ms-auto">
            <a href="<?= url('/mapel/tambah') ?>" class="btn btn-primary">
                ➕ Tambah Mata Pelajaran
            </a>
        </div>
    </div>
</div>

<!-- Data container for JS -->
<div id="mapel-app" 
     data-role="<?= htmlspecialchars($user['role'] ?? '') ?>"
     data-csrf="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
</div>

<!-- Filter & Search -->
<div class="card mb-4">
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-6">
                <label for="search-mapel" class="form-label">🔍 Cari Mata Pelajaran</label>
                <input type="text" 
                       class="form-control" 
                       id="search-mapel" 
                       placeholder="Cari berdasarkan kode atau nama...">
            </div>
        </div>
    </div>
</div>

<!-- Tabel Data -->
<div class="card">
    <div class="card-body">
        <div id="mapel-app" 
             data-role="<?= $_SESSION['user']['role'] ?? '' ?>"
             data-csrf="<?= $_SESSION['csrf_token'] ?? '' ?>">
            
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>No</th>
                            <th>Kode</th>
                            <th>Nama Mata Pelajaran</th>
                            <th>Pengampu</th>
                            <th>Deskripsi</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="mapel-tbody">
                        <!-- Akan diisi via JavaScript -->
                        <tr>
                            <td colspan="7" class="text-center text-muted">
                                <div class="py-4">
                                    <div class="spinner-border spinner-border-sm mb-2" role="status">
                                        <span class="visually-hidden">Loading...</span>
                                    </div>
                                    <div>Memuat data...</div>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Konfirmasi Hapus -->
<div id="modal-hapus" class="modal-overlay">
    <div class="modal-box">
        <div class="modal-header">
            <h3 class="modal-title">🗑️ Pindah ke Gudang?</h3>
            <button type="button" class="modal-close" data-action="close">&times;</button>
        </div>
        <div class="modal-body">
            <p class="modal-message">
                Mata pelajaran <strong id="delete-mapel-nama"></strong> akan dipindahkan ke Gudang.
            </p>
            <div class="alert alert-warning" style="font-size: 0.9rem;">
                ⚠️ <strong>Peringatan:</strong> Pastikan mata pelajaran ini tidak digunakan di jadwal manapun.
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-outline" data-action="close">Batal</button>
            <button type="button" class="btn btn-warning" id="confirm-delete-btn">Pindah ke Gudang</button>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>


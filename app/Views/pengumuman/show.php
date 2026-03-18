<?php

/**
 * ───────────────────────────────────────────────────────────────────────────
 * View: pengumuman/show.php – Detail Pengumuman
 * ───────────────────────────────────────────────────────────────────────────
*/

require_once ROOT_PATH . '/app/Views/layouts/header.php';
$activePage = 'pengumuman';
$p = $pengumuman;
$user = $_SESSION['user'];
$isAdmin = ($user['role'] === 'admin');
$isPembuat = ($p['created_by'] == $user['id']);
?>

<div class="container mt-4">
    <!-- Header -->
    <div class="row mb-4">
        <div class="col-12">
            <a href="<?= url('/pengumuman') ?>" class="btn btn-sm btn-secondary mb-3">
                ← Kembali
            </a>
        </div>
    </div>

    <!-- Detail Card -->
    <div class="card">
        <!-- Card Header -->
        <div class="card-header bg-light">
            <div class="row align-items-center">
                <div class="col">
                    <h2 class="card-title mb-0">
                        <?php if ($p['is_pinned']) :
                            ?>
                            <span class="pengumuman-icon">📢</span>
                            <?php
                        endif; ?>
                        <?= htmlspecialchars($p['judul']) ?>
                    </h2>
                </div>
                <div class="col-auto">
                    <?php
                    // Status badge
                    $now = new DateTime();
                    $publishDate = new DateTime($p['tanggal_publish']);
                    $expiredDate = $p['tanggal_expired'] ? new DateTime($p['tanggal_expired']) : null;
                    if ($now < $publishDate) {
                        echo '<span class="badge bg-secondary">📋 Draft</span>';
                    } elseif ($expiredDate && $now > $expiredDate) {
                        echo '<span class="badge bg-danger">❌ Expired</span>';
                    } else {
                        echo '<span class="badge bg-success">✅ Aktif</span>';
                    }
                    ?>
                </div>
            </div>

            <!-- Meta Info -->
            <div class="row small text-muted mt-2">
                <div class="col-auto">
                    👤 <strong><?= htmlspecialchars($p['nama_pembuat']) ?></strong>
                </div>
                <div class="col-auto">
                    📅 Publish: <strong><?= date('d/m/Y H:i', strtotime($p['tanggal_publish'])) ?></strong>
                </div>
                <?php if ($p['tanggal_expired']) :
                    ?>
                    <div class="col-auto">
                        ⏰ Expired: <strong><?= date('d/m/Y H:i', strtotime($p['tanggal_expired'])) ?></strong>
                    </div>
                    <?php
                endif; ?>
                <div class="col-auto">
                    🎯 Target: <strong><?= [
                        'semua' => 'Semua',
                        'siswa' => 'Siswa',
                        'guru' => 'Guru',
                        'ortu' => 'Orang Tua',
                        'kelas' => 'Kelas: ' . $p['nama_kelas']
                    ][$p['target']] ?? $p['target'] ?></strong>
                </div>
            </div>
        </div>

        <!-- Card Body -->
        <div class="card-body">
            <!-- Konten -->
            <div class="pengumuman-konten">
                <?= nl2br(htmlspecialchars($p['konten'])) ?>
            </div>

            <!-- Lampiran -->
            <?php if (!empty($p['lampiran'])) :
                ?>
                <div class="mt-4 pt-4 border-top">
                    <h6 class="mb-3">📎 Lampiran</h6>
                    <a href="<?= url('/uploads/lampiran/' . htmlspecialchars($p['lampiran'])) ?>" 
                       class="btn btn-sm btn-info" 
                       target="_blank" 
                       download>
                        📥 Download <?= htmlspecialchars($p['lampiran']) ?>
                    </a>
                </div>
                <?php
            endif; ?>
        </div>

        <!-- Card Footer - Tombol Aksi (hanya untuk pembuat/admin) -->
        <?php if ($isAdmin || $isPembuat) :
            ?>
            <div class="card-footer bg-light">
                <a href="<?= url('/pengumuman/' . $p['id'] . '/edit') ?>" 
                   class="btn btn-sm btn-warning">
                    ✏️ Edit
                </a>
                <button class="btn btn-sm btn-danger btn-delete" 
                        data-id="<?= $p['id'] ?>"
                        data-judul="<?= htmlspecialchars($p['judul']) ?>">
                    🗑️ Hapus
                </button>
            </div>
            <?php
        endif; ?>
    </div>

    <!-- Pindah ke atas untuk button kembali -->
    <div class="mt-4">
        <a href="<?= url('/pengumuman') ?>" class="btn btn-secondary">
            ← Kembali ke Daftar
        </a>
    </div>
</div>

<!-- Modal Konfirmasi Hapus -->
<div class="modal fade" id="modalHapus" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Pindah ke Gudang?</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Pengumuman <strong id="judulPengumuman"></strong> akan dipindahkan ke gudang.</p>
                <p class="text-muted small">Data dapat dikembalikan kapan saja oleh admin.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-danger" id="btnKonfirmasiHapus">Pindah ke Gudang</button>
            </div>
        </div>
    </div>
</div>

<?php

/**
 * ───────────────────────────────────────────────────────────────────────────
 * View: pengumuman/portal.php – Portal Pengumuman (Siswa/Ortu)
 * ───────────────────────────────────────────────────────────────────────────
*/

require_once ROOT_PATH . '/app/Views/layouts/header.php';
$activePage = 'pengumuman';
?>

<div class="container mt-4">
    <!-- Header -->
    <div class="row mb-4">
        <div class="col-12">
            <h1 class="page-title">📢 Pengumuman Terbaru</h1>
        </div>
    </div>

    <!-- Pengumuman Penting (Pinned) -->
    <?php if (!empty($pinned)) :
        ?>
        <div class="row mb-4">
            <div class="col-12">
                <h5 class="mb-3">📌 Pengumuman Penting</h5>
                <?php foreach ($pinned as $p) :
                    ?>
                    <div class="card mb-3 border-warning">
                        <div class="card-body">
                            <h6 class="card-title">
                                📌 <?= htmlspecialchars($p['judul']) ?>
                            </h6>
                            <p class="card-text text-muted small mb-2">
                                <?= date('d/m/Y H:i', strtotime($p['tanggal_publish'])) ?> 
                                • oleh <?= htmlspecialchars($p['nama_pembuat']) ?>
                            </p>
                            <p class="card-text">
                                <?= substr(htmlspecialchars($p['konten']), 0, 150) ?>...
                            </p>
                            <a href="<?= url('/pengumuman/' . $p['id']) ?>" class="btn btn-sm btn-outline-primary">
                                Baca Selengkapnya →
                            </a>
                        </div>
                    </div>
                    <?php
                endforeach; ?>
            </div>
        </div>
        <?php
    endif; ?>

    <!-- Daftar Pengumuman -->
    <div class="row">
        <div class="col-12">
            <h5 class="mb-3">📋 Semua Pengumuman</h5>

            <?php if (empty($pengumuman)) :
                ?>
                <div class="alert alert-info" role="alert">
                    Belum ada pengumuman untuk Anda.
                </div>
                <?php
            else :
                ?>
                <div class="list-group">
                    <?php foreach ($pengumuman as $p) :
                        ?>
                        <a href="<?= url('/pengumuman/' . $p['id']) ?>" 
                           class="list-group-item list-group-item-action <?= !$p['is_read'] ? 'bg-light' : '' ?>">
                            <div class="row align-items-center">
                                <div class="col">
                                    <h6 class="mb-1">
                                        <?php if (!$p['is_read']) :
                                            ?>
                                            🔵 
                                            <?php
                                        endif; ?>
                                        <?= htmlspecialchars($p['judul']) ?>
                                    </h6>
                                    <p class="text-muted small mb-0">
                                        <?= date('d/m/Y H:i', strtotime($p['tanggal_publish'])) ?> 
                                        • <?= htmlspecialchars($p['nama_pembuat']) ?>
                                    </p>
                                </div>
                                <div class="col-auto">
                                    <?php if (!$p['is_read']) :
                                        ?>
                                        <span class="badge bg-primary">Baru</span>
                                        <?php
                                    endif; ?>
                                </div>
                            </div>
                        </a>
                        <?php
                    endforeach; ?>
                </div>
                <?php
            endif; ?>
        </div>
    </div>
</div>

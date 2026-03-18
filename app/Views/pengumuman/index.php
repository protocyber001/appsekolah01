<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * View: Pengumuman Index — Daftar Pengumuman/Berita Sekolah
 * ═══════════════════════════════════════════════════════════════════════════
 * ATURAN:
 * - TIDAK ada <script> inline
 * - TIDAK ada onclick= di HTML
 * - Data ke JS HANYA via data-* attribute
 * - Semua output: htmlspecialchars($var, ENT_QUOTES, 'UTF-8')
 * ═══════════════════════════════════════════════════════════════════════════
*/

require_once ROOT_PATH . '/app/Views/layouts/header.php';
// Prepare variables
$userRole = $authUser['role'] ?? null;
$userId = $authUser['id'] ?? null;
$isAdminOrGuru = in_array($userRole, ['admin', 'guru']);
$offset = ($page - 1) * 10;
// Count by status jika ada data
$countDraft = 0;
$countPublish = 0;
$countArchive = 0;
foreach ($pengumuman as $item) {
    if ($item['status'] === 'draft') {
        $countDraft++;
    } elseif ($item['status'] === 'publish') {
        $countPublish++;
    } elseif ($item['status'] === 'archive') {
        $countArchive++;
    }
}
?>

<!-- Main Container dengan data attributes untuk JS -->
<div id="pengumuman-app"
     class="container-lg mt-4"
     data-role="<?= htmlspecialchars($userRole, ENT_QUOTES, 'UTF-8') ?>"
     data-user-id="<?= (int)$userId ?>"
     data-action-store="<?= url('/api/pengumuman') ?>"
     data-action-status="<?= url('/api/pengumuman') ?>"
     data-action-delete="<?= url('/api/pengumuman') ?>">
    
    <!-- PAGE HEADER -->
    <div class="page-header mb-4">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h1 class="page-title">📢 Pengumuman</h1>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="<?= url('/dashboard') ?>">Dashboard</a></li>
                        <li class="breadcrumb-item active">Pengumuman</li>
                    </ol>
                </nav>
            </div>
            
            <!-- Tombol Tambah (hanya admin/guru) -->
            <?php if ($isAdminOrGuru) :
                ?>
                <a href="<?= url('/pengumuman/tambah') ?>" class="btn btn-primary">
                    + Tambah Pengumuman
                </a>
                <?php
            endif; ?>
        </div>
    </div>
    
    <!-- STATISTIK CEPAT (hanya admin/guru) -->
    <?php if ($isAdminOrGuru) :
        ?>
        <div class="stats-grid mb-4">
            <div class="stat-card">
                <div class="stat-icon">📋</div>
                <div class="stat-content">
                    <div class="stat-label">Draft</div>
                    <div class="stat-value"><?= $countDraft ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">🟢</div>
                <div class="stat-content">
                    <div class="stat-label">Publish</div>
                    <div class="stat-value"><?= $countPublish ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">📦</div>
                <div class="stat-content">
                    <div class="stat-label">Arsip</div>
                    <div class="stat-value"><?= $countArchive ?></div>
                </div>
            </div>
        </div>
        <?php
    endif; ?>
    
    <!-- FILTER BAR (hanya admin/guru) -->
    <?php if ($isAdminOrGuru) :
        ?>
        <div class="filter-section mb-4">
            <form method="GET" action="<?= url('/pengumuman') ?>" class="filter-form">
                <div class="filter-row">
                    <!-- Dropdown Status -->
                    <div class="filter-item">
                        <label for="filter-status">Status:</label>
                        <select id="filter-status" name="status" class="form-select">
                            <option value="">Semua</option>
                            <option value="draft" <?= ($filter['status'] ?? '') === 'draft' ? 'selected' : '' ?>>Draft</option>
                            <option value="publish" <?= ($filter['status'] ?? '') === 'publish' ? 'selected' : '' ?>>Publish</option>
                            <option value="archive" <?= ($filter['status'] ?? '') === 'archive' ? 'selected' : '' ?>>Arsip</option>
                        </select>
                    </div>
                    
                    <!-- Dropdown Target Role -->
                    <div class="filter-item">
                        <label for="filter-target">Target:</label>
                        <select id="filter-target" name="target_role" class="form-select">
                            <option value="">Semua</option>
                            <option value="siswa" <?= ($filter['target_role'] ?? '') === 'siswa' ? 'selected' : '' ?>>Siswa</option>
                            <option value="guru" <?= ($filter['target_role'] ?? '') === 'guru' ? 'selected' : '' ?>>Guru</option>
                            <option value="ortu" <?= ($filter['target_role'] ?? '') === 'ortu' ? 'selected' : '' ?>>Orang Tua</option>
                        </select>
                    </div>
                    
                    <!-- Search Input -->
                    <div class="filter-item flex-grow-1">
                        <label for="filter-search">Cari:</label>
                        <input type="text" id="filter-search" name="search" class="form-control" 
                               placeholder="Cari judul atau isi..." 
                               value="<?= htmlspecialchars($filter['search'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    
                    <!-- Tombol Filter & Reset -->
                    <div class="filter-actions">
                        <button type="submit" class="btn btn-sm btn-primary">
                            🔍 Filter
                        </button>
                        <a href="<?= url('/pengumuman') ?>" class="btn btn-sm btn-secondary">
                            ✖ Reset
                        </a>
                    </div>
                </div>
            </form>
        </div>
        <?php
    endif; ?>
    
    <!-- TABEL DAFTAR PENGUMUMAN -->
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead class="table-light">
                <tr>
                    <th style="width: 5%;">No</th>
                    <th style="width: 25%;">Judul</th>
                    <th style="width: 12%;">Target</th>
                    <th style="width: 10%;">Prioritas</th>
                    <th style="width: 10%;">Status</th>
                    <th style="width: 12%;">Tgl Publish</th>
                    <th style="width: 12%;">Oleh</th>
                    <th style="width: 14%;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($pengumuman)) :
                    ?>
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">
                            Tidak ada pengumuman ditemukan.
                        </td>
                    </tr>
                    <?php
                else :
                    ?>
                    <?php foreach ($pengumuman as $index => $item) :
                        ?>
                        <?php
                        // Hitung nomor urut
                        $no = $offset + $index + 1;
// Potong judul jika terlalu panjang
                        $judul = $item['judul'] ?? '';
                        $judulDisplay = strlen($judul) > 60 ? substr($judul, 0, 60) . '...' : $judul;
// Cek akses edit (admin atau pemilik)
                        $canEdit = ($userRole === 'admin') || ((int)$item['dibuat_oleh'] === (int)$userId);
                        $canDelete = ($userRole === 'admin') || ((int)$item['dibuat_oleh'] === (int)$userId);
                        $canChangeStatus = ($userRole === 'admin');
// Format tanggal
                        $tglPublish = $item['tanggal_publish'];
                        $tglPublishDisplay = !empty($tglPublish) ? date('d/m/Y', strtotime($tglPublish)) : '—';
                        ?>
                        <tr>
                            <td><?= $no ?></td>
                            <td>
                                <div class="judul-cell">
                                    <strong><?= htmlspecialchars($judulDisplay, ENT_QUOTES, 'UTF-8') ?></strong>
                                    <?php if (!empty($item['ringkasan'])) :
                                        ?>
                                        <div class="ringkasan-text">
                                            <?= htmlspecialchars(substr($item['ringkasan'], 0, 100), ENT_QUOTES, 'UTF-8') ?>
                                        </div>
                                        <?php
                                    endif; ?>
                                </div>
                            </td>
                            <td>
                                <?php
                                $targetRole = $item['target_role'] ?? 'semua';
                                $badgeClass = match ($targetRole) {
                                    'siswa' => 'badge-success',
                                    'guru' => 'badge-warning',
                                    'ortu' => 'badge-info',
                                    default => 'badge-primary'
                                };
    $targetDisplay = match ($targetRole) {
        'siswa' => 'Siswa',
                                    'guru' => 'Guru',
                                    'ortu' => 'Orang Tua',
                                    default => 'Semua'
    };
    ?>
                                <span class="badge <?= $badgeClass ?>">
                                    <?= htmlspecialchars($targetDisplay, ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </td>
                            <td>
                                <?php
                                $prioritas = $item['prioritas'] ?? 'normal';
                                $prioritasBadgeClass = match ($prioritas) {
                                    'penting' => 'badge-warning',
                                    'urgent' => 'badge-danger',
                                    default => 'badge-secondary'
                                };
    $prioritasDisplay = match ($prioritas) {
        'penting' => 'Penting',
                                    'urgent' => 'Urgent',
                                    default => 'Normal'
    };
    ?>
                                <span class="badge <?= $prioritasBadgeClass ?>">
                                    <?= htmlspecialchars($prioritasDisplay, ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </td>
                            <td>
                                <?php
                                $status = $item['status'] ?? 'draft';
                                $statusBadgeClass = match ($status) {
                                    'publish' => 'badge-success',
                                    'archive' => 'badge-warning',
                                    default => 'badge-secondary'
                                };
    $statusDisplay = match ($status) {
        'publish' => 'Publish',
                                    'archive' => 'Arsip',
                                    default => 'Draft'
    };
    ?>
                                <span class="badge <?= $statusBadgeClass ?>">
                                    <?= htmlspecialchars($statusDisplay, ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </td>
                            <td><?= htmlspecialchars($tglPublishDisplay, ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <?= htmlspecialchars($item['nama_pembuat'] ?? 'Unknown', ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <!-- Detail (semua role) -->
                                    <a href="<?= url('/pengumuman/detail/' . (int)$item['id']) ?>" 
                                       class="btn btn-sm btn-info" title="Lihat Detail">
                                        👁️
                                    </a>
                                    
                                    <!-- Edit (hanya admin atau pemilik) -->
                                    <?php if ($canEdit) :
                                        ?>
                                        <a href="<?= url('/pengumuman/edit/' . (int)$item['id']) ?>" 
                                           class="btn btn-sm btn-warning" title="Edit">
                                            ✏️
                                        </a>
                                        <?php
                                    endif; ?>
                                    
                                    <!-- Ubah Status (hanya admin) -->
                                    <?php if ($canChangeStatus) :
                                        ?>
                                        <select class="btn btn-sm btn-outline-secondary select-status" 
                                                data-id="<?= (int)$item['id'] ?>"
                                                title="Ubah Status">
                                            <option value="">Status...</option>
                                            <option value="draft" <?= $status === 'draft' ? 'selected' : '' ?>>Draft</option>
                                            <option value="publish" <?= $status === 'publish' ? 'selected' : '' ?>>Publish</option>
                                            <option value="archive" <?= $status === 'archive' ? 'selected' : '' ?>>Arsip</option>
                                        </select>
                                        <?php
                                    endif; ?>
                                    
                                    <!-- Hapus (admin atau pemilik) -->
                                    <?php if ($canDelete) :
                                        ?>
                                        <button class="btn btn-sm btn-danger btn-hapus" 
                                                data-id="<?= (int)$item['id'] ?>"
                                                data-nama="<?= htmlspecialchars($item['judul'], ENT_QUOTES, 'UTF-8') ?>"
                                                title="Pindah ke Gudang">
                                            🗑️
                                        </button>
                                        <?php
                                    endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php
                    endforeach; ?>
                    <?php
                endif; ?>
            </tbody>
        </table>
    </div>
    
    <!-- PAGINATION -->
    <?php if ($totalPage > 1) :
        ?>
        <nav aria-label="pagination" class="d-flex justify-content-center mt-4">
            <ul class="pagination">
                <!-- Previous -->
                <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                    <a class="page-link" 
                       href="<?= $page > 1 ? url('/pengumuman?page=' . ($page - 1) . '&status=' . htmlspecialchars($filter['status'] ?? '', ENT_QUOTES) . '&target_role=' . htmlspecialchars($filter['target_role'] ?? '', ENT_QUOTES) . '&search=' . htmlspecialchars($filter['search'] ?? '', ENT_QUOTES)) : '#' ?>">
                        ← Sebelumnya
                    </a>
                </li>
                
                <!-- Page Numbers -->
                <?php
                $startPage = max(1, $page - 2);
                $endPage = min($totalPage, $page + 2);

                if ($startPage > 1) :
                    ?>
                    <li class="page-item">
                        <a class="page-link" href="<?= url('/pengumuman?page=1' . '&status=' . htmlspecialchars($filter['status'] ?? '', ENT_QUOTES) . '&target_role=' . htmlspecialchars($filter['target_role'] ?? '', ENT_QUOTES) . '&search=' . htmlspecialchars($filter['search'] ?? '', ENT_QUOTES)) ?>">
                            1
                        </a>
                    </li>
                    <?php if ($startPage > 2) :
                        ?>
                        <li class="page-item disabled"><span class="page-link">...</span></li>
                        <?php
                    endif;
                endif;

                for ($i = $startPage; $i <= $endPage; $i++) :
                    $isActive = ($i === $page);
                    ?>
                    <li class="page-item <?= $isActive ? 'active' : '' ?>">
                        <a class="page-link" href="<?= url('/pengumuman?page=' . $i . '&status=' . htmlspecialchars($filter['status'] ?? '', ENT_QUOTES) . '&target_role=' . htmlspecialchars($filter['target_role'] ?? '', ENT_QUOTES) . '&search=' . htmlspecialchars($filter['search'] ?? '', ENT_QUOTES)) ?>">
                            <?= $i ?>
                        </a>
                    </li>
                    <?php
                endfor;

                if ($endPage < $totalPage) :
                    ?>
                    <?php if ($endPage < $totalPage - 1) :
                        ?>
                        <li class="page-item disabled"><span class="page-link">...</span></li>
                        <?php
                    endif; ?>
                    <li class="page-item">
                        <a class="page-link" href="<?= url('/pengumuman?page=' . $totalPage . '&status=' . htmlspecialchars($filter['status'] ?? '', ENT_QUOTES) . '&target_role=' . htmlspecialchars($filter['target_role'] ?? '', ENT_QUOTES) . '&search=' . htmlspecialchars($filter['search'] ?? '', ENT_QUOTES)) ?>">
                            <?= $totalPage ?>
                        </a>
                    </li>
                    <?php
                endif; ?>
                
                <!-- Next -->
                <li class="page-item <?= $page >= $totalPage ? 'disabled' : '' ?>">
                    <a class="page-link" 
                       href="<?= $page < $totalPage ? url('/pengumuman?page=' . ($page + 1) . '&status=' . htmlspecialchars($filter['status'] ?? '', ENT_QUOTES) . '&target_role=' . htmlspecialchars($filter['target_role'] ?? '', ENT_QUOTES) . '&search=' . htmlspecialchars($filter['search'] ?? '', ENT_QUOTES)) : '#' ?>">
                        Selanjutnya →
                    </a>
                </li>
            </ul>
        </nav>
        <?php
    endif; ?>
    
</div>

<!-- MODAL KONFIRMASI HAPUS -->
<div id="modal-hapus" class="modal" style="display: none;">
    <div class="modal-overlay"></div>
    <div class="modal-content">
        <div class="modal-header">
            <h4 class="modal-title">🗑️ Pindah ke Gudang?</h4>
            <button class="modal-close" id="btn-batal-hapus" type="button">×</button>
        </div>
        <div class="modal-body">
            <p>Pengumuman <strong id="modal-nama-pengumuman"></strong> akan dipindahkan ke Gudang.</p>
            <p>Data dapat dikembalikan kapan saja oleh Admin.</p>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" id="btn-cancel-hapus" type="button">Batal</button>
            <button class="btn btn-danger" id="btn-confirm-hapus" type="button" data-confirm-id="">
                Pindah ke Gudang
            </button>
        </div>
    </div>
</div>

<?php require_once ROOT_PATH . '/app/Views/layouts/footer.php'; ?>

<style>
    /* Styles untuk halaman pengumuman */
    .page-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        border-bottom: 2px solid #f0f0f0;
        padding-bottom: 1.5rem;
    }
    
    .page-title {
        margin: 0;
        font-size: 1.8rem;
        color: #333;
    }
    
    .breadcrumb {
        margin: 0.5rem 0 0 0;
    }
    
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1rem;
    }
    
    .stat-card {
        display: flex;
        align-items: center;
        padding: 1rem;
        background: white;
        border: 1px solid #e0e0e0;
        border-radius: 0.5rem;
        gap: 1rem;
    }
    
    .stat-icon {
        font-size: 1.5rem;
    }
    
    .stat-content {
        flex: 1;
    }
    
    .stat-label {
        font-size: 0.875rem;
        color: #666;
    }
    
    .stat-value {
        font-size: 1.5rem;
        font-weight: bold;
        color: #333;
    }
    
    .filter-section {
        background: white;
        padding: 1.5rem;
        border: 1px solid #e0e0e0;
        border-radius: 0.5rem;
    }
    
    .filter-form {
        display: flex;
        flex-wrap: wrap;
        gap: 1rem;
    }
    
    .filter-row {
        display: flex;
        gap: 1rem;
        width: 100%;
        flex-wrap: wrap;
        align-items: flex-end;
    }
    
    .filter-item {
        display: flex;
        flex-direction: column;
        gap: 0.5rem;
        min-width: 150px;
    }
    
    .filter-item.flex-grow-1 {
        flex: 1;
        min-width: 250px;
    }
    
    .filter-item label {
        font-weight: 500;
        font-size: 0.875rem;
        color: #555;
    }
    
    .filter-actions {
        display: flex;
        gap: 0.5rem;
    }
    
    .judul-cell {
        display: flex;
        flex-direction: column;
        gap: 0.25rem;
    }
    
    .ringkasan-text {
        font-size: 0.8rem;
        color: #999;
        margin-top: 0.25rem;
    }
    
    .action-buttons {
        display: flex;
        gap: 0.5rem;
        flex-wrap: wrap;
    }
    
    .select-status {
        padding: 0.25rem 0.5rem;
        font-size: 0.875rem;
    }
    
    .modal {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        z-index: 1000;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    .modal-overlay {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.5);
    }
    
    .modal-content {
        position: relative;
        background: white;
        border-radius: 0.5rem;
        min-width: 400px;
        max-width: 600px;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
        z-index: 1001;
    }
    
    .modal-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 1.5rem;
        border-bottom: 1px solid #e0e0e0;
    }
    
    .modal-title {
        margin: 0;
        font-size: 1.2rem;
    }
    
    .modal-close {
        background: none;
        border: none;
        font-size: 1.5rem;
        cursor: pointer;
        color: #999;
    }
    
    .modal-body {
        padding: 1.5rem;
    }
    
    .modal-footer {
        display: flex;
        justify-content: flex-end;
        gap: 0.5rem;
        padding: 1rem 1.5rem;
        border-top: 1px solid #e0e0e0;
    }
    
    @media (max-width: 768px) {
        .filter-row {
            flex-direction: column;
        }
        
        .filter-item,
        .filter-item.flex-grow-1 {
            min-width: 100%;
        }
        
        .filter-actions {
            width: 100%;
        }
        
        .action-buttons {
            flex-direction: column;
        }
        
        .action-buttons .btn {
            width: 100%;
        }
        
        .modal-content {
            min-width: 90%;
            max-width: 95%;
        }
    }
</style>

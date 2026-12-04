<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * View: Pengumuman Detail — Detail Satu Pengumuman
 * ═══════════════════════════════════════════════════════════════════════════
 * ATURAN:
 * - Tidak ada <script> inline
 * - Tidak ada onclick= attribute
 * - Semua output: htmlspecialchars($var, ENT_QUOTES, 'UTF-8')
 * ═══════════════════════════════════════════════════════════════════════════
 */

require_once ROOT_PATH . '/app/Views/layouts/header.php';
// Prepare variables
$authUser = $authUser ?? [];
$userRole = $authUser['role'] ?? null;
$userId = $authUser['id'] ?? null;
// Check access: admin or owner only for edit/delete
$isAdminOrOwner = ($userRole === 'admin') || ((int) ($pengumuman['dibuat_oleh'] ?? 0) === (int) $userId);
// Extract data
$id = (int) ($pengumuman['id'] ?? 0);
$judul = $pengumuman['judul'] ?? '';
$isi = $pengumuman['isi'] ?? '';
$ringkasan = $pengumuman['ringkasan'] ?? '';
$status = $pengumuman['status'] ?? 'draft';
$prioritas = $pengumuman['prioritas'] ?? 'normal';
$targetRole = $pengumuman['target_role'] ?? 'semua';
$targetKelasId = $pengumuman['target_kelas_id'] ?? null;
$namaKelas = $pengumuman['nama_kelas'] ?? null;
$tanggalPublish = $pengumuman['tanggal_publish'] ?? null;
$tanggalKadaluarsa = $pengumuman['tanggal_kadaluarsa'] ?? null;
$createdAt = $pengumuman['created_at'] ?? null;
$fileLampiran = $pengumuman['file_lampiran'] ?? null;
$fileAudio = $pengumuman['file_audio'] ?? null;
$fileVideo = $pengumuman['file_video'] ?? null;
$namaPembuat = $pengumuman['nama_pembuat'] ?? 'Unknown';
// Format dates
$tglPublishDisplay = $tanggalPublish ? date('d F Y', strtotime($tanggalPublish)) : 'Belum dipublikasikan';
$tglKadaluarsaDisplay = $tanggalKadaluarsa ? date('d F Y', strtotime($tanggalKadaluarsa)) : 'Tidak ada batas waktu';
$createdAtDisplay = $createdAt ? date('d F Y H:i', strtotime($createdAt)) : 'Unknown';
// Badge classes
$prioritasBadgeClass = match ($prioritas) {
    'urgent' => 'badge-danger',
    'penting' => 'badge-warning',
    default => 'badge-secondary'
};
$prioritasDisplay = match ($prioritas) {
    'urgent' => 'Urgent',
    'penting' => 'Penting',
    default => 'Normal'
};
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
// Target display
$targetDisplay = match ($targetRole) {
    'siswa' => 'Siswa',
    'guru' => 'Guru',
    'ortu' => 'Orang Tua',
    default => 'Semua'
};
?>

<!-- PAGE HEADER -->
<div class="container-lg mt-4 mb-4">
    <div class="page-header mb-4">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h1 class="page-title">📢 Detail Pengumuman</h1>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="/dashboard">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="/pengumuman">Pengumuman</a></li>
                        <li class="breadcrumb-item active">Detail</li>
                    </ol>
                </nav>
            </div>
            <a href="/pengumuman" class="btn btn-secondary">← Kembali</a>
        </div>
    </div>
    
    <!-- CARD DETAIL PENGUMUMAN -->
    <div class="detail-container">
        <div class="card">
            <!-- CARD HEADER dengan badges -->
            <div class="card-header-detail">
                <div class="badges-container">
                    <span class="badge <?= $prioritasBadgeClass; ?>">
                        ⚡ <?= htmlspecialchars($prioritasDisplay, ENT_QUOTES, 'UTF-8'); ?>
                    </span>
                    <span class="badge <?= $statusBadgeClass; ?>">
                        🏷️ <?= htmlspecialchars($statusDisplay, ENT_QUOTES, 'UTF-8'); ?>
                    </span>
                </div>
            </div>
            
            <!-- CARD BODY -->
            <div class="card-body-detail">
                
                <!-- Judul -->
                <h1 class="pengumuman-judul">
                    <?= htmlspecialchars($judul, ENT_QUOTES, 'UTF-8'); ?>
                </h1>
                
                <!-- Meta Information -->
                <div class="meta-info">
                    <div class="meta-item">
                        <span class="meta-icon">📅</span>
                        <span class="meta-label">Dipublikasikan:</span>
                        <span class="meta-value">
                            <?= htmlspecialchars($tglPublishDisplay, ENT_QUOTES, 'UTF-8'); ?>
                        </span>
                    </div>
                    
                    <div class="meta-item">
                        <span class="meta-icon">⏰</span>
                        <span class="meta-label">Berlaku hingga:</span>
                        <span class="meta-value">
                            <?= htmlspecialchars($tglKadaluarsaDisplay, ENT_QUOTES, 'UTF-8'); ?>
                        </span>
                    </div>
                    
                    <div class="meta-item">
                        <span class="meta-icon">👤</span>
                        <span class="meta-label">Oleh:</span>
                        <span class="meta-value">
                            <?= htmlspecialchars($namaPembuat, ENT_QUOTES, 'UTF-8'); ?>
                        </span>
                    </div>
                    
                    <div class="meta-item">
                        <span class="meta-icon">🎯</span>
                        <span class="meta-label">Target:</span>
                        <span class="meta-value">
                            <?= htmlspecialchars($targetDisplay, ENT_QUOTES, 'UTF-8'); ?>
                            <?php if (!empty($namaKelas) && $targetRole !== 'semua') :
                                ?>
                                — Kelas: <?= htmlspecialchars($namaKelas, ENT_QUOTES, 'UTF-8'); ?>
                                <?php elseif ($targetRole === 'semua') :
                                    ?>
                                — Semua Kelas
                                <?php
                                endif; ?>
                        </span>
                    </div>
                    
                    <div class="meta-item">
                        <span class="meta-icon">🕐</span>
                        <span class="meta-label">Dibuat:</span>
                        <span class="meta-value">
                            <?= htmlspecialchars($createdAtDisplay, ENT_QUOTES, 'UTF-8'); ?>
                        </span>
                    </div>
                </div>
                
                <!-- Divider -->
                <hr class="divider">
                
                <!-- Ringkasan (jika ada) -->
                <?php if (!empty($ringkasan)) :
                    ?>
                    <div class="ringkasan-section">
                        <p class="ringkasan-text">
                            <em><?= htmlspecialchars($ringkasan, ENT_QUOTES, 'UTF-8'); ?></em>
                        </p>
                    </div>
                    <hr class="divider">
                    <?php
                endif; ?>
                
                <!-- Isi Pengumuman -->
                <div class="isi-pengumuman">
                    <?= nl2br(htmlspecialchars($isi, ENT_QUOTES, 'UTF-8')); ?>
                </div>
                
                <!-- File Lampiran -->
                <?php if (!empty($fileLampiran)) :
                    ?>
                    <hr class="divider">
                    <div class="lampiran-section">
                        <div class="lampiran-label">📎 File Lampiran:</div>
                        <a href="/storage/pengumuman/{htmlspecialchars($fileLampiran, ENT_QUOTES, 'UTF-8')}"
                           class="lampiran-link"
                           target="_blank"
                           rel="noopener noreferrer"
                           download>
                            <?= htmlspecialchars(basename($fileLampiran), ENT_QUOTES, 'UTF-8'); ?>
                        </a>
                    </div>
                    <?php
                endif; ?>
                
                <!-- Media Audio/Video: streaming terproteksi, tanpa tautan unduh -->
                <?php if (!empty($fileAudio) || !empty($fileVideo)) :
                    ?>
                    <hr class="divider">
                    <div class="media-pengumuman">
                        <?php if (!empty($fileAudio)) :
                            ?>
                            <div class="media-block mb-3">
                                <div class="lampiran-label">&#128266; Audio:</div>
                                <audio controls preload="metadata" style="width: 100%;"
                                       controlslist="nodownload noplaybackrate noremoteplayback"
                                       disablepictureinpicture
                                       oncontextmenu="return false"
                                       src="/pengumuman/media/<?= (int) $id; ?>/audio"></audio>
                            </div>
                            <?php
                        endif; ?>
                        <?php if (!empty($fileVideo)) :
                            ?>
                            <div class="media-block">
                                <div class="lampiran-label">&#127916; Video:</div>
                                <video controls preload="metadata" style="width: 100%; max-width: 720px;"
                                       controlslist="nodownload noplaybackrate noremoteplayback"
                                       disablepictureinpicture
                                       oncontextmenu="return false"
                                       src="/pengumuman/media/<?= (int) $id; ?>/video"></video>
                            </div>
                            <?php
                        endif; ?>
                        <small class="text-muted d-block mt-2">
                            Media hanya bisa diputar oleh penerima pengumuman &mdash; tidak tersedia tautan unduh.
                        </small>
                    </div>
                    <?php
                endif; ?>
                
            </div>
            
            <!-- CARD FOOTER dengan aksi (hanya admin atau pembuat) -->
            <?php if ($isAdminOrOwner) :
                ?>
                <div class="card-footer-detail">
                    <div class="action-buttons-detail">
                        <a href="/pengumuman/edit/{$id}" 
                           class="btn btn-primary">
                            ✏️ Edit Pengumuman
                        </a>
                        <button class="btn btn-danger btn-hapus" 
                                data-id="<?= $id; ?>"
                                data-nama="<?= htmlspecialchars($judul, ENT_QUOTES, 'UTF-8'); ?>"
                                title="Pindah ke Gudang">
                            🗑️ Pindah ke Gudang
                        </button>
                    </div>
                </div>
                <?php
            endif; ?>
            
        </div>
    </div>
    
</div>

<!-- MODAL KONFIRMASI HAPUS -->
<div id="modal-hapus" class="modal" style="display: none;">
    <div class="modal-overlay"></div>
    <div class="modal-content">
        <div class="modal-header">
            <h4 class="modal-title">🗑️ Pindah ke Gudang?</h4>
            <button class="modal-close" id="btn-batal-hapus" type="button">Ã—</button>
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
    /* Detail Page Styles */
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
    
    .detail-container {
        max-width: 900px;
        margin: 0 auto;
    }
    
    .card {
        border: 1px solid #e0e0e0;
        border-radius: 0.5rem;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        overflow: hidden;
    }
    
    .card-header-detail {
        padding: 1.5rem 2rem;
        background-color: #f9f9f9;
        border-bottom: 1px solid #e0e0e0;
        display: flex;
        justify-content: flex-end;
        gap: 0.5rem;
    }
    
    .badges-container {
        display: flex;
        gap: 0.5rem;
        flex-wrap: wrap;
    }
    
    .badge {
        padding: 0.5rem 1rem;
        border-radius: 0.25rem;
        font-size: 0.875rem;
        font-weight: 500;
    }
    
    .badge-success {
        background-color: #d4edda;
        color: #155724;
    }
    
    .badge-warning {
        background-color: #fff3cd;
        color: #856404;
    }
    
    .badge-danger {
        background-color: #f8d7da;
        color: #721c24;
    }
    
    .badge-secondary {
        background-color: #e2e3e5;
        color: #383d41;
    }
    
    .badge-info {
        background-color: #d1ecf1;
        color: #0c5460;
    }
    
    .card-body-detail {
        padding: 2rem;
    }
    
    .pengumuman-judul {
        font-size: 2rem;
        font-weight: bold;
        color: #222;
        margin: 0 0 1.5rem 0;
        line-height: 1.3;
    }
    
    .meta-info {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 1rem;
        margin-bottom: 1.5rem;
        background-color: #f9f9f9;
        padding: 1rem;
        border-radius: 0.375rem;
    }
    
    .meta-item {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.95rem;
    }
    
    .meta-icon {
        font-size: 1.2rem;
        min-width: 1.5rem;
    }
    
    .meta-label {
        font-weight: 500;
        color: #666;
        min-width: 80px;
    }
    
    .meta-value {
        color: #333;
        flex: 1;
    }
    
    .divider {
        border: none;
        border-top: 1px solid #e0e0e0;
        margin: 1.5rem 0;
    }
    
    .ringkasan-section {
        background-color: #e7f3ff;
        padding: 1rem;
        border-left: 4px solid #2196F3;
        border-radius: 0.375rem;
        margin-bottom: 1.5rem;
    }
    
    .ringkasan-text {
        margin: 0;
        color: #1565c0;
        font-size: 0.95rem;
        line-height: 1.5;
    }
    
    .isi-pengumuman {
        font-size: 1rem;
        line-height: 1.6;
        color: #333;
        word-wrap: break-word;
        overflow-wrap: break-word;
    }
    
    .isi-pengumuman br {
        line-height: 1.2;
    }
    
    .lampiran-section {
        background-color: #f0f0f0;
        padding: 1rem;
        border-radius: 0.375rem;
        display: flex;
        align-items: center;
        gap: 1rem;
    }
    
    .lampiran-label {
        font-weight: 500;
        color: #555;
        min-width: fit-content;
    }
    
    .lampiran-link {
        color: #007bff;
        text-decoration: none;
        font-weight: 500;
        padding: 0.5rem 1rem;
        border: 1px solid #007bff;
        border-radius: 0.375rem;
        transition: all 0.15s ease-in-out;
        display: inline-block;
        word-break: break-word;
    }
    
    .lampiran-link:hover {
        background-color: #007bff;
        color: white;
    }
    
    .card-footer-detail {
        padding: 1.5rem 2rem;
        background-color: #f9f9f9;
        border-top: 1px solid #e0e0e0;
    }
    
    .action-buttons-detail {
        display: flex;
        gap: 1rem;
        flex-wrap: wrap;
    }
    
    .btn {
        padding: 0.75rem 1.5rem;
        border: none;
        border-radius: 0.375rem;
        font-size: 1rem;
        font-weight: 500;
        cursor: pointer;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: all 0.15s ease-in-out;
    }
    
    .btn-primary {
        background-color: #007bff;
        color: white;
    }
    
    .btn-primary:hover {
        background-color: #0056b3;
    }
    
    .btn-secondary {
        background-color: #6c757d;
        color: white;
    }
    
    .btn-secondary:hover {
        background-color: #545b62;
    }
    
    .btn-danger {
        background-color: #dc3545;
        color: white;
    }
    
    .btn-danger:hover {
        background-color: #c82333;
    }
    
    /* Modal Styles */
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
    
    .modal-body p {
        margin: 0.5rem 0;
    }
    
    .modal-footer {
        display: flex;
        justify-content: flex-end;
        gap: 0.5rem;
        padding: 1rem 1.5rem;
        border-top: 1px solid #e0e0e0;
    }
    
    @media (max-width: 768px) {
        .page-header {
            flex-direction: column;
            gap: 1rem;
            align-items: flex-start;
        }
        
        .pengumuman-judul {
            font-size: 1.5rem;
        }
        
        .meta-info {
            grid-template-columns: 1fr;
        }
        
        .card-body-detail {
            padding: 1.5rem;
        }
        
        .card-footer-detail {
            padding: 1rem 1.5rem;
        }
        
        .action-buttons-detail {
            flex-direction: column;
        }
        
        .action-buttons-detail .btn {
            width: 100%;
        }
        
        .modal-content {
            min-width: 90%;
            max-width: 95%;
        }
        
        .lampiran-section {
            flex-direction: column;
            align-items: flex-start;
        }
    }
</style>

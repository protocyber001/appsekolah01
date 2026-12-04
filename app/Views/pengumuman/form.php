<?php

/**
 * ───────────────────────────────────────────────────────────────────────────
 * View: Pengumuman Form – Tambah/Edit Pengumuman
 * ───────────────────────────────────────────────────────────────────────────
 * Mode: create (POST /api/pengumuman) atau edit (POST /api/pengumuman/{id})
 *
 * ATURAN:
 * - Tidak ada <script> inline
 * - Tidak ada onclick= attribute
 * - Data ke JS HANYA via data-* attribute
 * - Semua output: htmlspecialchars($var, ENT_QUOTES, 'UTF-8')
 * - CSRF token WAJIB di form
 * ───────────────────────────────────────────────────────────────────────────
 */

require_once ROOT_PATH . '/app/Views/layouts/header.php';
// Prepare variables
$isEditMode = ($mode ?? 'create') === 'edit';
$pageTitle = $isEditMode ? 'Edit Pengumuman' : 'Tambah Pengumuman Baru';
$formAction = $isEditMode ? url('/api/pengumuman/' . (int) ($pengumuman['id'] ?? 0)) : url('/api/pengumuman');
// Default values
$judul = $pengumuman['judul'] ?? '';
$isi = $pengumuman['isi'] ?? '';
$ringkasan = $pengumuman['ringkasan'] ?? '';
$targetRole = $pengumuman['target_role'] ?? 'semua';
$targetKelasId = $pengumuman['target_kelas_id'] ?? null;
$status = $pengumuman['status'] ?? 'draft';
$prioritas = $pengumuman['prioritas'] ?? 'normal';
$tanggalPublish = $pengumuman['tanggal_publish'] ?? '';
$tanggalKadaluarsa = $pengumuman['tanggal_kadaluarsa'] ?? '';
$fileLampiran = $pengumuman['file_lampiran'] ?? null;
$fileAudio = $pengumuman['file_audio'] ?? null;
$fileVideo = $pengumuman['file_video'] ?? null;
// CSRF token
$csrfToken = $_SESSION['csrf_token'] ?? '';
?>

<!-- PAGE HEADER -->
<div class="container-lg mt-4">
    <div class="page-header mb-4">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h1 class="page-title"><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?></h1>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="/dashboard">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="/pengumuman">Pengumuman</a></li>
                        <li class="breadcrumb-item active">
                            <?= htmlspecialchars($isEditMode ? 'Edit' : 'Tambah', ENT_QUOTES, 'UTF-8'); ?>
                        </li>
                    </ol>
                </nav>
            </div>
            <a href="/pengumuman" class="btn btn-secondary">← Kembali</a>
        </div>
    </div>
    
    <!-- FORM PENGUMUMAN -->
    <div class="form-container">
        <form id="form-pengumuman"
              data-action="<?= htmlspecialchars($formAction, ENT_QUOTES, 'UTF-8'); ?>"
              data-mode="<?= $isEditMode ? 'edit' : 'create'; ?>"
              enctype="multipart/form-data"
              class="card">
            
            <div class="card-body">
                
                <!-- CSRF Token (WAJIB) -->
                <input type="hidden" name="csrf_token"
                       value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                
                <!-- Judul Pengumuman -->
                <div class="form-group mb-3">
                    <label for="input-judul" class="form-label">
                        📝 Judul Pengumuman <span class="text-danger">*</span>
                    </label>
                    <input type="text" id="input-judul" name="judul" class="form-control"
                           placeholder="Masukkan judul pengumuman..."
                           maxlength="255" required
                           value="<?= htmlspecialchars($judul, ENT_QUOTES, 'UTF-8'); ?>">
                    <small class="form-text text-muted">Maksimal 255 karakter</small>
                </div>
                
                <!-- Isi / Konten -->
                <div class="form-group mb-3">
                    <label for="input-isi" class="form-label">
                        📄 Isi Pengumuman <span class="text-danger">*</span>
                    </label>
                    <textarea id="input-isi" name="isi" class="form-control"
                              rows="12" placeholder="Tulis isi pengumuman di sini..."
                              required><?= htmlspecialchars($isi, ENT_QUOTES, 'UTF-8'); ?></textarea>
                    <small class="form-text text-muted">Berikan informasi yang jelas dan lengkap</small>
                </div>
                
                <!-- Ringkasan (Auto-generate jika kosong) -->
                <div class="form-group mb-3">
                    <label for="input-ringkasan" class="form-label">
                        📌 Ringkasan <span class="text-muted">(opsional)</span>
                    </label>
                    <textarea id="input-ringkasan" name="ringkasan" class="form-control"
                              rows="3" placeholder="Ringkasan singkat (jika kosong, akan di-generate otomatis)..."><?= htmlspecialchars($ringkasan, ENT_QUOTES, 'UTF-8'); ?></textarea>
                    <small class="form-text text-muted">Maksimal 150 karakter untuk preview</small>
                </div>
                
                <!-- Row: Target Penerima & Status -->
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="input-target-role" class="form-label">
                            👥 Target Penerima <span class="text-danger">*</span>
                        </label>
                        <select id="input-target-role" name="target_role" class="form-select" required>
                            <option value="semua" <?= $targetRole === 'semua' ? 'selected' : ''; ?>>Semua</option>
                            <option value="siswa" <?= $targetRole === 'siswa' ? 'selected' : ''; ?>>Siswa</option>
                            <option value="guru" <?= $targetRole === 'guru' ? 'selected' : ''; ?>>Guru</option>
                            <option value="ortu" <?= $targetRole === 'ortu' ? 'selected' : ''; ?>>Orang Tua</option>
                        </select>
                        <small class="form-text text-muted">Pilih siapa yang akan menerima pengumuman ini</small>
                    </div>
                    
                    <div class="col-md-6">
                        <label for="input-status" class="form-label">
                            🏷️ Status <span class="text-danger">*</span>
                        </label>
                        <select id="input-status" name="status" class="form-select" required>
                            <option value="draft" <?= $status === 'draft' ? 'selected' : ''; ?>>Draft (Belum Publish)</option>
                            <option value="publish" <?= $status === 'publish' ? 'selected' : ''; ?>>Publish (Aktif)</option>
                            <option value="archive" <?= $status === 'archive' ? 'selected' : ''; ?>>Arsip</option>
                        </select>
                        <small class="form-text text-muted">Draft: tidak terlihat, Publish: aktif segera</small>
                    </div>
                </div>
                
                <!-- Target Kelas (conditionally shown) -->
                <div class="form-group mb-3" id="target-kelas-group" style="display: none;">
                    <label for="input-target-kelas" class="form-label">
                        🎓 Target Kelas <span class="text-muted">(opsional)</span>
                    </label>
                    <select id="input-target-kelas" name="target_kelas_id" class="form-select">
                        <option value="">— Semua Kelas —</option>
                        <?php foreach ($kelasList as $kelas) :
                            ?>
                            <option value="<?= (int) $kelas['id']; ?>"
                                    <?= ((int) $targetKelasId === (int) $kelas['id']) ? 'selected' : ''; ?>>
                                <?= htmlspecialchars($kelas['nama_kelas'] ?? $kelas['kelas'], ENT_QUOTES, 'UTF-8'); ?>
                            </option>
                            <?php
                        endforeach; ?>
                    </select>
                    <small class="form-text text-muted">Kosongkan untuk semua kelas di target role ini</small>
                </div>
                
                <!-- Row: Prioritas & Tanggal Publish -->
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="input-prioritas" class="form-label">
                            ⚡ Prioritas <span class="text-muted">(opsional)</span>
                        </label>
                        <select id="input-prioritas" name="prioritas" class="form-select">
                            <option value="normal" <?= $prioritas === 'normal' ? 'selected' : ''; ?>>Normal</option>
                            <option value="penting" <?= $prioritas === 'penting' ? 'selected' : ''; ?>>Penting</option>
                            <option value="urgent" <?= $prioritas === 'urgent' ? 'selected' : ''; ?>>Urgent</option>
                        </select>
                        <small class="form-text text-muted">Tandakan jika pengumuman ini penting/mendesak</small>
                    </div>
                    
                    <div class="col-md-6">
                        <label for="input-tanggal-publish" class="form-label">
                            📅 Tanggal Publish <span class="text-muted">(opsional)</span>
                        </label>
                        <input type="date" id="input-tanggal-publish" name="tanggal_publish"
                               class="form-control"
                               value="<?= !empty($tanggalPublish) ? htmlspecialchars(substr($tanggalPublish, 0, 10), ENT_QUOTES, 'UTF-8') : ''; ?>">
                        <small class="form-text text-muted">Jika kosong, publish hari ini</small>
                    </div>
                </div>
                
                <!-- Tanggal Kadaluarsa -->
                <div class="form-group mb-3">
                    <label for="input-tanggal-kadaluarsa" class="form-label">
                        ⏱️ Tanggal Kadaluarsa <span class="text-muted">(opsional)</span>
                    </label>
                    <input type="date" id="input-tanggal-kadaluarsa" name="tanggal_kadaluarsa"
                           class="form-control"
                           value="<?= !empty($tanggalKadaluarsa) ? htmlspecialchars(substr($tanggalKadaluarsa, 0, 10), ENT_QUOTES, 'UTF-8') : ''; ?>">
                    <small class="form-text text-muted">Setelah tanggal ini, pengumuman akan otomatis diarsip. Kosongkan jika tidak ada batas waktu</small>
                </div>
                
                <!-- File Lampiran -->
                <div class="form-group mb-3">
                    <label for="input-file-lampiran" class="form-label">
                        📎 File Lampiran <span class="text-muted">(opsional)</span>
                    </label>
                    
                    <!-- Tampilkan file yang sudah ada jika edit mode -->
                    <?php if ($isEditMode && !empty($fileLampiran)) :
                        ?>
                        <div class="alert alert-info mb-3">
                            📄 <strong>File saat ini:</strong>
                            <a href="/storage/pengumuman/{htmlspecialchars($fileLampiran, ENT_QUOTES, 'UTF-8')}"
                               target="_blank" rel="noopener noreferrer">
                                <?= htmlspecialchars($fileLampiran, ENT_QUOTES, 'UTF-8'); ?>
                            </a>
                        </div>
                        
                        <div class="form-check mb-3">
                            <input type="checkbox" id="hapus-lampiran" name="hapus_lampiran"
                                   value="1" class="form-check-input">
                            <label class="form-check-label" for="hapus-lampiran">
                                Hapus file lampiran saat ini
                            </label>
                        </div>
                        <?php
                    endif; ?>
                    
                    <input type="file" id="input-file-lampiran" name="file_lampiran"
                           class="form-control"
                           accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png">
                    <small class="form-text text-muted">
                        Format: PDF, DOC, DOCX, XLS, XLSX, JPG, JPEG, PNG | Maksimal: 5MB
                        <?php if ($isEditMode && !empty($fileLampiran)) :
                            ?>
                            <br>Upload file baru untuk mengganti file saat ini
                            <?php
                        endif; ?>
                    </small>
                </div>
                
                <!-- Audio Pengumuman -->
                <div class="form-group mb-3">
                    <label for="input-file-audio" class="form-label">
                        🔊 Audio Pengumuman <span class="text-muted">(opsional)</span>
                    </label>
                    
                    <?php if ($isEditMode && !empty($fileAudio)) :
                        ?>
                        <div class="alert alert-info mb-3">
                            🎵 <strong>Audio saat ini:</strong> tersimpan aman &mdash; hanya bisa diputar,
                            tidak tersedia tautan unduh.
                        </div>
                        
                        <div class="form-check mb-3">
                            <input type="checkbox" id="hapus-audio" name="hapus_audio"
                                   value="1" class="form-check-input">
                            <label class="form-check-label" for="hapus-audio">
                                Hapus audio saat ini
                            </label>
                        </div>
                        <?php
                    endif; ?>
                    
                    <input type="file" id="input-file-audio" name="file_audio"
                           class="form-control"
                           accept=".mp3,.wav,.ogg,.m4a,.aac">
                    <small class="form-text text-muted">
                        Format: MP3, WAV, OGG, M4A, AAC | Maksimal: 20MB
                        <?php if ($isEditMode && !empty($fileAudio)) :
                            ?>
                            <br>Upload audio baru untuk mengganti audio saat ini
                            <?php
                        endif; ?>
                    </small>
                </div>
                
                <!-- Video Pengumuman -->
                <div class="form-group mb-3">
                    <label for="input-file-video" class="form-label">
                        🎬 Video Pengumuman <span class="text-muted">(opsional)</span>
                    </label>
                    
                    <?php if ($isEditMode && !empty($fileVideo)) :
                        ?>
                        <div class="alert alert-info mb-3">
                            📺 <strong>Video saat ini:</strong> tersimpan aman &mdash; hanya bisa diputar,
                            tidak tersedia tautan unduh.
                        </div>
                        
                        <div class="form-check mb-3">
                            <input type="checkbox" id="hapus-video" name="hapus_video"
                                   value="1" class="form-check-input">
                            <label class="form-check-label" for="hapus-video">
                                Hapus video saat ini
                            </label>
                        </div>
                        <?php
                    endif; ?>
                    
                    <input type="file" id="input-file-video" name="file_video"
                           class="form-control"
                           accept=".mp4,.webm,.ogv">
                    <small class="form-text text-muted">
                        Format: MP4, WEBM, OGV | Maksimal: 100MB
                        <?php if ($isEditMode && !empty($fileVideo)) :
                            ?>
                            <br>Upload video baru untuk mengganti video saat ini
                            <?php
                        endif; ?>
                        <br>Video hanya bisa diputar oleh penerima pengumuman &mdash; tidak bisa diunduh.
                    </small>
                </div>
                
            </div>
            
            <!-- FORM FOOTER dengan buttons -->
            <div class="card-footer">
                <div class="form-buttons">
                    <button type="submit" class="btn btn-primary btn-lg">
                        💾 <?= $isEditMode ? 'Perbarui Pengumuman' : 'Simpan Pengumuman'; ?>
                    </button>
                    <a href="/pengumuman" class="btn btn-secondary btn-lg">
                        ← Batal
                    </a>
                </div>
            </div>
            
        </form>
    </div>
    
</div>

<?php require_once ROOT_PATH . '/app/Views/layouts/footer.php'; ?>

<style>
    /* Form Styles */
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
    
    .form-container {
        max-width: 900px;
        margin: 0 auto;
    }
    
    .card {
        border: 1px solid #e0e0e0;
        border-radius: 0.5rem;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
    }
    
    .card-body {
        padding: 2rem;
    }
    
    .card-footer {
        padding: 1.5rem 2rem;
        background-color: #f9f9f9;
        border-top: 1px solid #e0e0e0;
        border-radius: 0 0 0.5rem 0.5rem;
    }
    
    .form-group {
        margin-bottom: 1.5rem;
    }
    
    .form-label {
        font-weight: 500;
        color: #333;
        margin-bottom: 0.5rem;
        display: block;
    }
    
    .form-control,
    .form-select {
        border: 1px solid #d0d0d0;
        border-radius: 0.375rem;
        padding: 0.75rem;
        font-size: 1rem;
        transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
    }
    
    .form-control:focus,
    .form-select:focus {
        border-color: #007bff;
        outline: none;
        box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
    }
    
    textarea.form-control {
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        resize: vertical;
        min-height: 120px;
    }
    
    .form-text {
        display: block;
        margin-top: 0.25rem;
        font-size: 0.875rem;
        color: #6c757d;
    }
    
    .text-danger {
        color: #dc3545;
    }
    
    .text-muted {
        color: #6c757d;
    }
    
    .alert {
        padding: 0.75rem 1rem;
        border-radius: 0.375rem;
        border: 1px solid #d0d0d0;
    }
    
    .alert-info {
        background-color: #d1ecf1;
        border-color: #bee5eb;
        color: #0c5460;
    }
    
    .alert-info a {
        color: #0c5460;
        font-weight: 500;
        text-decoration: underline;
    }
    
    .form-check {
        display: flex;
        gap: 0.5rem;
    }
    
    .form-check-input {
        margin-top: 0.3rem;
        cursor: pointer;
    }
    
    .form-check-label {
        cursor: pointer;
        user-select: none;
    }
    
    .form-buttons {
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
    
    .btn-lg {
        padding: 0.875rem 1.75rem;
        font-size: 1.1rem;
    }
    
    .row {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 1rem;
    }
    
    .col-md-6 {
        grid-column: span 1;
    }
    
    @media (max-width: 768px) {
        .page-header {
            flex-direction: column;
            gap: 1rem;
            align-items: flex-start;
        }
        
        .card-body {
            padding: 1.5rem;
        }
        
        .card-footer {
            padding: 1rem 1.5rem;
        }
        
        .form-buttons {
            flex-direction: column;
        }
        
        .form-buttons .btn {
            width: 100%;
        }
        
        .row {
            grid-template-columns: 1fr;
        }
    }
</style>

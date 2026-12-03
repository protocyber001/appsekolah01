<?php

/**
 * Forum Topic Form View
 * Path: app/Views/forum/form-forum.php
 * Create or edit forum topic
 */
$forum = $forum ?? null;
$isEdit = !empty($forum);

?>

<div class="container-fluid mt-4">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header bg-success text-white">
                    <h4 class="mb-0">
                        <i class="fas fa-edit"></i> 
                        <?= $isEdit ? 'Edit Forum' : 'Buat Forum Baru'; ?>
                    </h4>
                </div>

                <div class="card-body">
                    <form id="forum-form" method="POST" action="<?= htmlspecialchars($form_action); ?>">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? ''); ?>">

                        <!-- Kelas Selection -->
                        <div class="mb-3">
                            <label for="kelas_id" class="form-label">
                                <i class="fas fa-graduation-cap"></i> Kelas
                                <span class="text-danger">*</span>
                            </label>
                            <select 
                                id="kelas_id" 
                                name="kelas_id" 
                                class="form-select" 
                                required>
                                <option value="">-- Pilih Kelas --</option>
                                <?php foreach ($kelas_list as $k) : ?>
                                    <option value="<?= $k['id']; ?>" 
                                        <?= ($isEdit && $forum['kelas_id'] === $k['id']) ? 'selected' : ''; ?>>
                                        <?= htmlspecialchars($k['nama_kelas']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <small class="form-text text-muted">Pilih kelas yang akan memiliki forum ini</small>
                        </div>

                        <!-- Title -->
                        <div class="mb-3">
                            <label for="judul" class="form-label">
                                <i class="fas fa-heading"></i> Judul Forum
                                <span class="text-danger">*</span>
                            </label>
                            <input 
                                type="text" 
                                id="judul" 
                                name="judul" 
                                class="form-control" 
                                placeholder="Contoh: Diskusi Semester Gasal 2024"
                                value="<?= $isEdit ? htmlspecialchars($forum['judul']) : ''; ?>"
                                maxlength="255"
                                required>
                            <small class="form-text text-muted">
                                <span id="char-count">0</span>/255 karakter
                            </small>
                        </div>

                        <!-- Description -->
                        <div class="mb-3">
                            <label for="deskripsi" class="form-label">
                                <i class="fas fa-align-left"></i> Deskripsi (Opsional)
                            </label>
                            
                            <!-- Markdown Toolbar -->
                            <div class="btn-group mb-2" role="group" style="display: block; width: 100%; margin-bottom: 8px;">
                                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="ForumFormModule.insertMarkdown('deskripsi', '**', '**')" title="Bold" style="margin-right: 2px;">
                                    <i class="fas fa-bold"></i> Bold
                                </button>
                                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="ForumFormModule.insertMarkdown('deskripsi', '*', '*')" title="Italic" style="margin-right: 2px;">
                                    <i class="fas fa-italic"></i> Italic
                                </button>
                                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="ForumFormModule.insertMarkdown('deskripsi', '[', '](url)')" title="Link" style="margin-right: 2px;">
                                    <i class="fas fa-link"></i> Link
                                </button>
                                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="ForumFormModule.insertMarkdown('deskripsi', '- ', '')" title="List" style="margin-right: 2px;">
                                    <i class="fas fa-list"></i> List
                                </button>
                                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="ForumFormModule.insertMarkdown('deskripsi', '`', '`')" title="Code" style="margin-right: 2px;">
                                    <i class="fas fa-code"></i> Code
                                </button>
                            </div>
                            
                            <textarea 
                                id="deskripsi" 
                                name="deskripsi" 
                                class="form-control" 
                                rows="5"
                                placeholder="Jelaskan topik forum dan dapatkan partisipasi aktif dari siswa... (Gunakan **bold**, *italic*, [link](url))"
                                maxlength="5000"><?= $isEdit ? htmlspecialchars($forum['deskripsi']) : ''; ?></textarea>
                            <small class="form-text text-muted">
                                <span id="desc-count">0</span>/5000 karakter — Gunakan <strong>Markdown</strong> untuk format teks
                            </small>
                        </div>

                        <!-- Status (Edit Mode Only) -->
                        <?php if ($isEdit) : ?>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="status" class="form-label">
                                        <i class="fas fa-lock"></i> Status Forum
                                    </label>
                                    <select id="status" name="status" class="form-select">
                                        <option value="open" <?= $forum['status'] === 'open' ? 'selected' : ''; ?>>
                                            <i class="fas fa-unlock"></i> Terbuka
                                        </option>
                                        <option value="closed" <?= $forum['status'] === 'closed' ? 'selected' : ''; ?>>
                                            <i class="fas fa-lock"></i> Ditutup
                                        </option>
                                    </select>
                                    <small class="form-text text-muted">Jika ditutup, siswa tidak bisa menambah komentar</small>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">
                                        <i class="fas fa-thumbtack"></i> Pilihan
                                    </label>
                                    <div class="form-check">
                                        <input 
                                            type="checkbox" 
                                            id="is_pinned" 
                                            name="is_pinned" 
                                            class="form-check-input"
                                            value="1"
                                            <?= $forum['is_pinned'] ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="is_pinned">
                                            Sematkan di atas (prioritas tinggi)
                                        </label>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- Format Guide -->
                        <div class="alert alert-info">
                            <h6 class="alert-heading">
                                <i class="fas fa-lightbulb"></i> Tips Membuat Forum Efektif
                            </h6>
                            <ul class="mb-0 small">
                                <li><strong>Judul yang jelas:</strong> Hindari judul yang ambigu atau terlalu singkat</li>
                                <li><strong>Deskripsi dengan tujuan:</strong> Jelaskan apa yang ingin didiskusikan dan hasil yang diharapkan</li>
                                <li><strong>Batas waktu (opsional):</strong> Ceritakan kepada siswa kapan diskusi ditutup</li>
                                <li><strong>Contoh respons:</strong> Berikan contoh komentar yang baik untuk panduan siswa</li>
                                <li><strong>Moderasi aktif:</strong> Monitor komentar dan respon dengan konstruktif</li>
                            </ul>
                        </div>

                        <!-- Buttons -->
                        <div class="d-flex gap-2 justify-content-end">
                            <a href="<?= url('/forum'); ?>" class="btn btn-secondary">
                                <i class="fas fa-times"></i> Batal
                            </a>
                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-check"></i> 
                                <?= $isEdit ? 'Perbarui' : 'Buat'; ?> Forum
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Example Forums (for reference) -->
            <div class="card mt-4">
                <div class="card-header bg-light">
                    <h6 class="mb-0">
                        <i class="fas fa-examples"></i> Contoh Forum yang Efektif
                    </h6>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <strong>❌ Kurang Baik:</strong>
                        <p class="text-muted small mb-0">"Diskusi pembahasan bab 5"</p>
                    </div>
                    <div class="mb-0">
                        <strong>✅ Lebih Baik:</strong>
                        <p class="text-muted small mb-0">
                            "Analisis Dampak Industrialisasi terhadap Lingkungan - Berikan contoh konkret dari industri di wilayah Anda"
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const ForumFormModule = {
    init() {
        const judulInput = document.getElementById('judul');
        const deskripsiInput = document.getElementById('deskripsi');
        const form = document.getElementById('forum-form');

        // Character count for title
        judulInput?.addEventListener('input', (e) => {
            document.getElementById('char-count').textContent = e.target.value.length;
        });

        // Character count for description
        deskripsiInput?.addEventListener('input', (e) => {
            document.getElementById('desc-count').textContent = e.target.value.length;
        });

        // Form submission
        form?.addEventListener('submit', (e) => this.submitForm(e));

        // Initial character counts
        document.getElementById('char-count').textContent = judulInput?.value.length || 0;
        document.getElementById('desc-count').textContent = deskripsiInput?.value.length || 0;
    },

    submitForm(e) {
        e.preventDefault();

        const formData = new FormData(document.getElementById('forum-form'));
        const action = document.getElementById('forum-form').action;

        Api.postForm(action, formData)
            .then(res => {
                if (res.success) {
                    UI.toast(res.message, 'success');
                    if (res.redirect) {
                        window.location.href = res.redirect;
                    } else {
                        window.location.href = App.BASE_URL + '/forum';
                    }
                } else {
                    if (res.errors) {
                        let errMsg = res.message + '\n\n';
                        for (const field in res.errors) {
                            errMsg += `${field}: ${res.errors[field]}\n`;
                        }
                        UI.toast(errMsg, 'danger');
                    } else {
                        UI.toast('Error: ' + (res.message || 'Terjadi kesalahan'), 'danger');
                    }
                }
            })
            .catch(err => {
                UI.toast('Terjadi kesalahan: ' + err.message, 'danger');
                console.error('Error:', err);
            });
    },

    /**
     * Insert Markdown syntax into textarea
     */
    insertMarkdown(textareaId, before, after) {
        const textarea = document.getElementById(textareaId);
        if (!textarea) return;

        const start = textarea.selectionStart;
        const end = textarea.selectionEnd;
        const text = textarea.value;
        const selectedText = text.substring(start, end) || 'text';
        
        const newText = text.substring(0, start) + before + selectedText + after + text.substring(end);
        
        textarea.value = newText;
        textarea.focus();
        
        // Move cursor to end of inserted text
        const newPosition = start + before.length + selectedText.length;
        textarea.setSelectionRange(newPosition, newPosition);
        
        // Trigger change event for character counter
        textarea.dispatchEvent(new Event('input', { bubbles: true }));
    }
};

document.addEventListener('DOMContentLoaded', () => ForumFormModule.init());
</script>

<style>
    .form-label {
        font-weight: 600;
        color: #333;
    }

    .text-danger {
        color: #dc3545;
    }

    #forum-form textarea.form-control:focus {
        border-color: #28a745;
    }

    #forum-form input.form-control:focus,
    #forum-form select.form-select:focus {
        border-color: #28a745;
        box-shadow: 0 0 0 0.2rem rgba(40, 167, 69, 0.25);
    }
</style>

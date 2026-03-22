<?php

/**
 * Forum Detail View with Comments
 * Path: app/Views/forum/detail-forum.php
 * Shows forum topic and all comments
 */

$currentUser = $GLOBALS['authUser'] ?? [];

?>

<div class="container-fluid mt-4">
    <div class="row">
        <div class="col-md-8">
            <!-- Forum Topic -->
            <div class="card mb-4">
                <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
                    <div>
                        <h4 class="mb-0"><?= htmlspecialchars($forum['judul']) ?></h4>
                        <small class="text-white-50">
                            Dibuat oleh <strong><?= htmlspecialchars($forum['creator_nama'] ?? 'Unknown') ?></strong>
                            • <?= date('d M Y H:i', strtotime($forum['created_at'])) ?>
                        </small>
                    </div>
                    <?php if ($user_role === 'guru' || ($user_role === 'siswa' && $currentUser['id'] === $forum['created_by'])) : ?>
                        <button class="btn btn-sm btn-light" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-ellipsis-v"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="#" onclick="editForum(<?= $forum['id'] ?>)">Edit</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="#" onclick="deleteForum(<?= $forum['id'] ?>)">Hapus</a></li>
                        </ul>
                    <?php endif; ?>
                </div>

                <div class="card-body">
                    <div class="mb-3">
                        <?php if ($forum['is_pinned']) : ?>
                            <span class="badge bg-warning text-dark me-2">
                                <i class="fas fa-thumbtack"></i> Dipin
                            </span>
                        <?php endif; ?>
                        <?php if ($forum['status'] === 'closed') : ?>
                            <span class="badge bg-danger">
                                <i class="fas fa-lock"></i> Ditutup
                            </span>
                        <?php endif; ?>
                    </div>

                    <?php if ($forum['deskripsi']) : ?>
                        <div class="mb-4">
                            <h6 class="text-muted">Deskripsi</h6>
                            <p><?= nl2br(htmlspecialchars($forum['deskripsi'])) ?></p>
                        </div>
                    <?php endif; ?>

                    <div class="text-muted small">
                        <span><i class="fas fa-comments"></i> <?= $forum['comment_count'] ?> komentar</span>
                        <span class="ms-3"><i class="fas fa-eye"></i> Terakhir diupdate: <?= date('d M Y H:i', strtotime($forum['updated_at'])) ?></span>
                    </div>
                </div>
            </div>

            <!-- Comments Section -->
            <div class="card">
                <div class="card-header bg-light">
                    <h5 class="mb-0">
                        <i class="fas fa-comments"></i> 
                        Komentar 
                        <span class="badge bg-secondary"><?= count($comments) ?></span>
                    </h5>
                </div>

                <div class="card-body">
                    <!-- Add Comment Form -->
                    <?php if ($forum['status'] === 'open') : ?>
                        <form id="add-comment-form" class="mb-4">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
                            <div class="form-group">
                                <label for="comment-input" class="form-label">
                                    <i class="fas fa-pen"></i> Tambah Komentar
                                </label>
                                <textarea 
                                    id="comment-input" 
                                    name="konten" 
                                    class="form-control" 
                                    rows="3" 
                                    placeholder="Tulis komentar Anda di sini..."
                                    required></textarea>
                                <small class="form-text text-muted">Maksimal 5000 karakter</small>
                            </div>
                            <button type="submit" class="btn btn-success btn-sm">
                                <i class="fas fa-paper-plane"></i> Kirim
                            </button>
                        </form>
                    <?php else : ?>
                        <div class="alert alert-warning">
                            <i class="fas fa-lock"></i> Forum ini sudah ditutup. Anda tidak bisa menambah komentar.
                        </div>
                    <?php endif; ?>

                    <!-- Comments List -->
                    <?php if (empty($comments)) : ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i> Belum ada komentar. Jadilah yang pertama!
                        </div>
                    <?php else : ?>
                        <div id="comments-container" class="comments-list">
                            <?php foreach ($comments as $comment) : ?>
                                <div class="comment-item mb-3 pb-3 border-bottom" data-comment-id="<?= $comment['id'] ?>">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div class="flex-grow-1">
                                            <div class="d-flex align-items-center mb-2">
                                                <strong><?= htmlspecialchars($comment['user_nama'] ?? 'Unknown') ?></strong>
                                                <small class="text-muted ms-2">
                                                    <?= date('d M Y H:i', strtotime($comment['created_at'])) ?>
                                                </small>
                                            </div>
                                            <p class="mb-2"><?= nl2br(htmlspecialchars($comment['konten'])) ?></p>
                                        </div>
                                        <?php if ($currentUser['id'] === $comment['user_id'] || $user_role === 'admin') : ?>
                                            <button class="btn btn-sm btn-link dropdown-toggle" data-bs-toggle="dropdown">
                                                <i class="fas fa-ellipsis-v"></i>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end small">
                                                <li><a class="dropdown-item" href="#" onclick="editComment(<?= $comment['id'] ?>)">Edit</a></li>
                                                <li><a class="dropdown-item text-danger" href="#" onclick="deleteComment(<?= $comment['id'] ?>)">Hapus</a></li>
                                            </ul>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Sidebar -->
        <div class="col-md-4">
            <div class="card mb-4">
                <div class="card-header bg-light">
                    <h6 class="mb-0"><i class="fas fa-info-circle"></i> Info Forum</h6>
                </div>
                <div class="card-body small">
                    <p class="mb-2">
                        <strong>Kelas:</strong> <?= htmlspecialchars($forum['nama_kelas']) ?>
                    </p>
                    <p class="mb-2">
                        <strong>Pengajar:</strong> <?= htmlspecialchars($forum['guru_nama']) ?>
                    </p>
                    <p class="mb-2">
                        <strong>Status:</strong>
                        <?php if ($forum['status'] === 'open') : ?>
                            <span class="badge bg-success">Terbuka</span>
                        <?php else : ?>
                            <span class="badge bg-danger">Ditutup</span>
                        <?php endif; ?>
                    </p>
                    <p class="mb-0">
                        <strong>Jumlah Komentar:</strong> <?= $forum['comment_count'] ?>
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .comment-item {
        transition: background-color 0.2s ease;
    }

    .comment-item:hover {
        background-color: #f8f9fa;
    }

    .comments-list {
        max-height: 600px;
        overflow-y: auto;
    }
</style>

<script>
const ForumDetailModule = {
    forumId: <?= $forum['id'] ?>,
    addCommentForm: null,

    init() {
        this.addCommentForm = document.getElementById('add-comment-form');
        if (this.addCommentForm) {
            this.addCommentForm.addEventListener('submit', (e) => this.submitComment(e));
        }
    },

    submitComment(e) {
        e.preventDefault();
        
        const konten = document.getElementById('comment-input').value.trim();
        if (!konten) {
            alert('Komentar tidak boleh kosong');
            return;
        }

        const formData = new FormData(this.addCommentForm);
        
        fetch(`<?= url('/forum/' . $forum['id'] . '/komentar') ?>`, {
            method: 'POST',
            body: formData
        })
        .then(r => r.json())
        .then(res => {
            if (res.success) {
                this.addCommentForm.reset();
                location.reload();
            } else {
                alert('Error: ' + (res.message || 'Terjadi kesalahan'));
            }
        })
        .catch(err => console.error('Error:', err));
    }
};

// Helper functions
function editForum(forumId) {
    alert('Edit forum belum diimplementasi');
    // TODO: Implement edit modal/form
}

function deleteForum(forumId) {
    if (confirm('Yakin ingin menghapus forum ini?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = `<?= url('/forum') ?>/${forumId}/delete`;
        
        const csrf = document.createElement('input');
        csrf.type = 'hidden';
        csrf.name = 'csrf_token';
        csrf.value = '<?= htmlspecialchars($_SESSION["csrf_token"] ?? "") ?>';
        
        form.appendChild(csrf);
        document.body.appendChild(form);
        form.submit();
    }
}

function editComment(commentId) {
    alert('Edit komentar belum diimplementasi');
    // TODO: Implement edit modal
}

function deleteComment(commentId) {
    if (confirm('Yakin ingin menghapus komentar ini?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = `<?= url('/forum/komentar') ?>/${commentId}/delete`;
        
        const csrf = document.createElement('input');
        csrf.type = 'hidden';
        csrf.name = 'csrf_token';
        csrf.value = '<?= htmlspecialchars($_SESSION["csrf_token"] ?? "") ?>';
        
        form.appendChild(csrf);
        document.body.appendChild(form);
        form.submit();
    }
}

document.addEventListener('DOMContentLoaded', () => ForumDetailModule.init());
</script>

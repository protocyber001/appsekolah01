<?php

/**
 * Forum Detail View with Comments
 * Path: app/Views/forum/detail-forum.php
 * Shows forum topic and all comments
 */

$currentUser = $authUser ?? [];

// Debug: Check user role and ID for menu visibility
if (php_sapi_name() === 'cli' || !empty($_GET['debug'])) {
    error_log('[DEBUG] currentUser: ' . json_encode($currentUser));
    error_log('[DEBUG] user_role: ' . $user_role);
}

?>

<div class="container-fluid mt-4">
    <div class="row">
        <div class="col-md-8">
            <!-- Forum Topic -->
            <div class="card mb-4">
                <div class="card-header bg-success text-white d-flex justify-content-between align-items-center" style="position: relative;">
                    <div>
                        <h4 class="mb-0"><?= htmlspecialchars($forum['judul']) ?></h4>
                        <small class="text-white-50">
                            Dibuat oleh <strong><?= htmlspecialchars($forum['creator_nama'] ?? 'Unknown') ?></strong>
                            • <?= date('d M Y H:i', strtotime($forum['created_at'])) ?>
                        </small>
                    </div>
                    <?php 
                        $forumShowMenu = (isset($currentUser['id']) && (int)$currentUser['id'] === (int)$forum['created_by']) || strtolower($user_role) === 'admin' || strtolower($user_role) === 'administrator';
                    ?>
                    
                    <?php if ($forumShowMenu) : ?>
                        <div class="dropdown">
                            <button class="btn btn-sm btn-light dropdown-toggle" type="button" id="forumMenuBtn" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="fas fa-ellipsis-v"></i>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="forumMenuBtn">
                                <li><a class="dropdown-item" href="#" onclick="editForum(<?= $forum['id'] ?>); return false;">Edit</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="#" onclick="deleteForum(<?= $forum['id'] ?>); return false;">Hapus</a></li>
                            </ul>
                        </div>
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
                            <p><?= MarkdownHelper::parse($forum['deskripsi']) ?></p>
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
                                
                                <!-- Markdown Toolbar -->
                                <div class="btn-group mb-2" role="group">
                                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="ForumDetailModule.insertMarkdown('comment-input', '**', '**')" title="Bold">
                                        <i class="fas fa-bold"></i>
                                    </button>
                                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="ForumDetailModule.insertMarkdown('comment-input', '*', '*')" title="Italic">
                                        <i class="fas fa-italic"></i>
                                    </button>
                                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="ForumDetailModule.insertMarkdown('comment-input', '[', '](url)')" title="Link">
                                        <i class="fas fa-link"></i>
                                    </button>
                                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="ForumDetailModule.insertMarkdown('comment-input', '- ', '')" title="List">
                                        <i class="fas fa-list"></i>
                                    </button>
                                </div>
                                
                                <textarea 
                                    id="comment-input" 
                                    name="konten" 
                                    class="form-control" 
                                    rows="3" 
                                    placeholder="Tulis komentar Anda di sini... (markdown: **bold**, *italic*, [link](url))"
                                    required></textarea>
                                <small class="form-text text-muted">Maksimal 5000 karakter. Gunakan Markdown: <code>**bold**</code>, <code>*italic*</code>, <code>[link](url)</code></small>
                            </div>
                            <div class="form-group mb-3">
                                <label class="form-label small text-muted">
                                    <i class="fas fa-paperclip"></i> Lampiran (opsional)
                                </label>
                                <input type="file" name="attachment" class="form-control form-control-sm"
                                       accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.gif,.webp">
                                <small class="form-text text-muted">PDF, Word, atau Gambar. Maks 10 MB.</small>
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
                            <?php 
                            // Group comments by parent_id for nested display
                            $grouped = [];
                            foreach ($comments as $comment) {
                                $parentId = $comment['parent_id'] ?? 0;
                                if (!isset($grouped[$parentId])) {
                                    $grouped[$parentId] = [];
                                }
                                $grouped[$parentId][] = $comment;
                            }
                            
                            /**
                             * Recursive function to display comments with unlimited nesting
                             */
                            function displayCommentTree($comment, $grouped, $currentUser, $user_role, $forum, $level = 0, $attachments = []) {
                                $indentClass = $level === 0 ? 'comment-item' : 'comment-reply';
                                $indentStyle = $level > 0 ? " style='margin-left: " . (1 + $level) . "rem; border-left: 2px solid #ddd; padding-left: 1rem;'" : '';
                                ?>
                                <div id="comment-<?= $comment['id'] ?>" class="<?= $indentClass ?> mb-3 pb-3 border-bottom" data-comment-id="<?= $comment['id'] ?>" data-comment-content="<?= htmlspecialchars($comment['konten'], ENT_QUOTES, 'UTF-8') ?>"<?= $indentStyle ?>>
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div class="flex-grow-1">
                                            <div class="d-flex align-items-center mb-2">
                                                <strong><?= htmlspecialchars($comment['user_nama'] ?? 'Unknown') ?></strong>
                                                <small class="text-muted ms-2">
                                                    <?= date('d M Y H:i', strtotime($comment['created_at'])) ?>
                                                </small>
                                            </div>
                                            
                                            <!-- Attachments on this comment -->
                                            <?php if (!empty($attachments[$comment['id']])) : ?>
                                                <div class="mb-2">
                                                    <?php foreach ($attachments[$comment['id']] as $att) : ?>
                                                        <?php
                                                        $isImage = str_starts_with($att['tipe_file'] ?? '', 'image/');
                                                        $downloadUrl = url('/forum/attachment/' . (int)$att['id']);
                                                        ?>
                                                        <?php if ($isImage) : ?>
                                                            <div class="mb-1">
                                                                <a href="<?= $downloadUrl ?>" target="_blank">
                                                                    <img src="<?= $downloadUrl ?>" alt="<?= htmlspecialchars($att['nama_file']) ?>" style="max-width:300px;max-height:200px;border-radius:4px;" class="img-thumbnail">
                                                                </a>
                                                            </div>
                                                        <?php else : ?>
                                                            <a href="<?= $downloadUrl ?>" class="btn btn-outline-secondary btn-sm mb-1" target="_blank">
                                                                <i class="fas fa-paperclip"></i> <?= htmlspecialchars($att['nama_file']) ?>
                                                                <small class="text-muted">(<?= round($att['ukuran_file'] / 1024) ?> KB)</small>
                                                            </a>
                                                        <?php endif; ?>
                                                    <?php endforeach; ?>
                                                </div>
                                            <?php endif; ?>

                                            <!-- Comment Content with Edit History -->
                                            <?php if (!empty($comment['edit_history'])) : ?>
                                                <?php $editHistory = json_decode($comment['edit_history'], true) ?: []; ?>
                                                <?php if (is_array($editHistory) && count($editHistory) > 0) : ?>
                                                    <!-- ORIGINAL: first entry in history = original content -->
                                                    <div style="margin-bottom: 0.75rem;">
                                                        <small class="d-block mb-1">
                                                            <strong style="color: #495057;">── ORIGINAL ──</strong>
                                                        </small>
                                                        <p class="mb-0"><?= MarkdownHelper::parse($editHistory[0]['konten']) ?></p>
                                                    </div>
                                                    
                                                    <!-- Subsequent edits from history (skip first = original) -->
                                                    <?php for ($i = 1; $i < count($editHistory); $i++) : ?>
                                                        <div style="border-top: 1px solid #e9ecef; padding-top: 0.75rem; margin-top: 0.75rem; color: #6c757d;">
                                                            <small class="d-block mb-1">
                                                                <strong style="color: #495057;">── EDIT tanggal <?= date('d/m/Y H:i:s', strtotime($editHistory[$i]['edited_at'])) ?> ──</strong>
                                                            </small>
                                                            <p class="mb-0" style="color: #495057;">
                                                                <?= MarkdownHelper::parse($editHistory[$i]['konten']) ?>
                                                            </p>
                                                        </div>
                                                    <?php endfor; ?>
                                                    
                                                    <!-- Latest version = current konten -->
                                                    <div style="border-top: 1px solid #e9ecef; padding-top: 0.75rem; margin-top: 0.75rem; color: #6c757d;">
                                                        <small class="d-block mb-1">
                                                            <strong style="color: #495057;">── EDIT tanggal <?= date('d/m/Y H:i:s', strtotime($comment['updated_at'])) ?> ──</strong>
                                                        </small>
                                                        <p class="mb-0" style="color: #495057;">
                                                            <?= MarkdownHelper::parse($comment['konten']) ?>
                                                        </p>
                                                    </div>
                                                <?php endif; ?>
                                            <?php else : ?>
                                                <!-- No edits, show content normally -->
                                                <p class="mb-2"><?= MarkdownHelper::parse($comment['konten']) ?></p>
                                            <?php endif; ?>
                                            
                                            <?php if ($forum['status'] === 'open') : ?>
                                                <button class="btn btn-sm btn-outline-secondary mt-2" onclick="toggleReplyForm(<?= $comment['id'] ?>)">
                                                    <i class="fas fa-reply"></i> Balas
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <?php 
                                            $isOwner = isset($currentUser['id']) && (int)$currentUser['id'] === (int)$comment['user_id'];
                                            $isForumCreator = (int)$currentUser['id'] === (int)$forum['created_by'];
                                            $isAdmin = in_array(strtolower($user_role), ['admin', 'administrator']);
                                            $showMenu = $isOwner || $isForumCreator || $isAdmin;
                                            
                                            // Check if comment has replies (from grouped array)
                                            $hasReplies = isset($grouped[$comment['id']]) && count($grouped[$comment['id']]) > 0;
                                            
                                            // Can delete if: (owner && no replies) OR forum creator OR admin
                                            $canDelete = ($isOwner && !$hasReplies) || $isForumCreator || $isAdmin;
                                            $canEdit = $isOwner || $isForumCreator || $isAdmin;
                                        ?>
                                        
                                        <?php if ($showMenu) : ?>
                                            <div class="dropdown" style="display: inline-block;position: relative;">
                                                <button class="btn btn-sm btn-link dropdown-toggle" type="button" id="commentMenu<?= $comment['id'] ?>" data-bs-toggle="dropdown" aria-expanded="false">
                                                    <i class="fas fa-ellipsis-v"></i>
                                                </button>
                                                <ul class="dropdown-menu dropdown-menu-end small" aria-labelledby="commentMenu<?= $comment['id'] ?>">
                                                    <?php if ($canEdit) : ?>
                                                        <li><a class="dropdown-item" href="#" onclick="editComment(<?= $comment['id'] ?>); return false;">Edit</a></li>
                                                    <?php endif; ?>
                                                    <?php if ($canDelete) : ?>
                                                        <li><a class="dropdown-item text-danger" href="#" onclick="deleteComment(<?= $comment['id'] ?>); return false;">Hapus</a></li>
                                                    <?php elseif ($hasReplies && $isOwner) : ?>
                                                        <li><span class="dropdown-item text-muted small" title="Tidak bisa hapus karena ada balasan">Hapus (ada balasan)</span></li>
                                                    <?php endif; ?>
                                                </ul>
                                            </div>
                                        <?php endif; ?>
                                    </div><!-- end d-flex -->

                                    <!-- Reply Form (below comment, outside d-flex) -->
                                    <?php if ($forum['status'] === 'open') : ?>
                                        <div id="replyForm<?= $comment['id'] ?>" class="reply-form" style="display: none; margin-top: 1rem; margin-left: 2rem; padding: 1rem; background: #f8f9fa; border-radius: 4px;">
                                            <form onsubmit="submitReply(event, <?= $comment['id'] ?>)">
                                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
                                                
                                                <!-- Markdown Toolbar for Reply -->
                                                <div class="btn-group mb-2" role="group" style="display: block; width: 100%;">
                                                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="ForumDetailModule.insertMarkdown('replyTextarea<?= $comment['id'] ?>', '**', '**')" title="Bold" style="margin-right: 2px;">
                                                        <i class="fas fa-bold"></i>
                                                    </button>
                                                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="ForumDetailModule.insertMarkdown('replyTextarea<?= $comment['id'] ?>', '*', '*')" title="Italic" style="margin-right: 2px;">
                                                        <i class="fas fa-italic"></i>
                                                    </button>
                                                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="ForumDetailModule.insertMarkdown('replyTextarea<?= $comment['id'] ?>', '[', '](url)')" title="Link" style="margin-right: 2px;">
                                                        <i class="fas fa-link"></i>
                                                    </button>
                                                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="ForumDetailModule.insertMarkdown('replyTextarea<?= $comment['id'] ?>', '- ', '')" title="List">
                                                        <i class="fas fa-list"></i>
                                                    </button>
                                                </div>
                                                
                                                <textarea id="replyTextarea<?= $comment['id'] ?>" name="konten" class="form-control form-control-sm" placeholder="Tulis balasan... (markdown: **bold**, *italic*, [link](url))" rows="3" required></textarea>
                                                <div class="mt-2">
                                                    <label class="form-label small text-muted">
                                                        <i class="fas fa-paperclip"></i> Lampiran (opsional)
                                                    </label>
                                                    <input type="file" name="attachment" class="form-control form-control-sm"
                                                           accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.gif,.webp">
                                                    <small class="form-text text-muted">PDF, Word, atau Gambar. Maks 10 MB.</small>
                                                </div>
                                                <div style="margin-top: 0.5rem;">
                                                    <button type="submit" class="btn btn-primary btn-sm">Kirim</button>
                                                    <button type="button" class="btn btn-light btn-sm" onclick="toggleReplyForm(<?= $comment['id'] ?>)">Batal</button>
                                                </div>
                                            </form>
                                        </div>
                                    <?php endif; ?>

                                    <!-- Display child comments recursively -->
                                    <?php if (isset($grouped[$comment['id']])) : ?>
                                        <div style="margin-top: 1rem;">
                                            <?php foreach ($grouped[$comment['id']] as $child) : ?>
                                                <?php displayCommentTree($child, $grouped, $currentUser, $user_role, $forum, $level + 1, $attachments); ?>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <?php
                            }
                            
                            // Display all top-level comments
                            foreach ($grouped[0] ?? [] as $topLevelComment) : ?>
                                <?php displayCommentTree($topLevelComment, $grouped, $currentUser, $user_role, $forum, 0, $attachments ?? []); ?>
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
        
        // Initialize Bootstrap dropdowns manually
        this.initializeDropdowns();
    },

    /**
     * Initialize all Bootstrap dropdowns on the page
     */
    initializeDropdowns() {
        // Get all dropdown toggles
        const dropdownToggleList = [].slice.call(document.querySelectorAll('[data-bs-toggle="dropdown"]'));
        
        // Initialize each dropdown
        dropdownToggleList.forEach(dropdownToggleEl => {
            new bootstrap.Dropdown(dropdownToggleEl);
        });
    },

    /**
     * Insert Markdown syntax into textarea
     * @param {string} textareaId - ID of textarea element
     * @param {string} before - Text to insert before selection
     * @param {string} after - Text to insert after selection
     */
    insertMarkdown(textareaId, before = '', after = '') {
        const textarea = document.getElementById(textareaId);
        if (!textarea) return;

        const start = textarea.selectionStart;
        const end = textarea.selectionEnd;
        const selectedText = textarea.value.substring(start, end) || 'text';
        const beforeText = textarea.value.substring(0, start);
        const afterText = textarea.value.substring(end);

        // Insert markdown
        textarea.value = beforeText + before + selectedText + after + afterText;

        // Set cursor position
        const newCursorPos = start + before.length + selectedText.length;
        textarea.focus();
        textarea.setSelectionRange(newCursorPos, newCursorPos);

        // Trigger input event for live preview if needed
        textarea.dispatchEvent(new Event('input', { bubbles: true }));
    },

    submitComment(e) {
        e.preventDefault();
        
        const konten = document.getElementById('comment-input').value.trim();
        if (!konten) {
            alert('Komentar tidak boleh kosong');
            return;
        }

        const formData = new FormData(this.addCommentForm);
        
        fetch('<?= url('/forum/' . (int)$forum['id'] . '/komentar') ?>', {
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
    window.location.href = `<?= url('/forum') ?>/${forumId}/edit`;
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
    // Get comment element and data
    const commentEl = document.querySelector(`[data-comment-id="${commentId}"]`);
    if (!commentEl) {
        alert('Komentar tidak ditemukan');
        return;
    }
    
    const konten = commentEl.dataset.commentContent || '';
    const modal = document.getElementById('editCommentModal');
    
    document.getElementById('editCommentId').value = commentId;
    document.getElementById('editCommentText').value = konten;
    
    // Show modal
    const editModal = new bootstrap.Modal(modal);
    editModal.show();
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

function toggleReplyForm(commentId) {
    const form = document.getElementById('replyForm' + commentId);
    if (!form) return;
    form.style.display = form.style.display === 'none' ? 'block' : 'none';
    if (form.style.display === 'block') {
        const ta = document.getElementById('replyTextarea' + commentId);
        if (ta) ta.focus();
    }
}

function submitReply(event, commentId) {
    event.preventDefault();
    const form = event.target;
    const konten = form.querySelector('textarea[name="konten"]').value.trim();
    if (!konten) {
        alert('Balasan tidak boleh kosong');
        return;
    }
    const formData = new FormData(form);
    formData.set('parent_id', commentId);
    const submitBtn = form.querySelector('button[type="submit"]');
    if (submitBtn) submitBtn.disabled = true;
    fetch('<?= url('/forum/' . (int)$forum['id'] . '/komentar') ?>', {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(res => {
        if (res.success) {
            location.reload();
        } else {
            alert('Error: ' + (res.message || 'Terjadi kesalahan'));
            if (submitBtn) submitBtn.disabled = false;
        }
    })
    .catch(err => {
        console.error('Error:', err);
        alert('Connection error');
        if (submitBtn) submitBtn.disabled = false;
    });
}
</script>

<!-- Edit Comment Modal -->
<div class="modal fade" id="editCommentModal" tabindex="-1" aria-labelledby="editCommentLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editCommentLabel">Edit Komentar</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="editCommentForm" method="POST">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
                <input type="hidden" id="editCommentId" name="id">
                
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="editCommentText" class="form-label">Konten Komentar</label>
                        
                        <!-- Markdown Toolbar -->
                        <div class="btn-group mb-2" role="group" style="display: block; width: 100%;">
                            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="ForumDetailModule.insertMarkdown('editCommentText', '**', '**')" title="Bold" style="margin-right: 2px;">
                                <i class="fas fa-bold"></i> Bold
                            </button>
                            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="ForumDetailModule.insertMarkdown('editCommentText', '*', '*')" title="Italic" style="margin-right: 2px;">
                                <i class="fas fa-italic"></i> Italic
                            </button>
                            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="ForumDetailModule.insertMarkdown('editCommentText', '[', '](url)')" title="Link" style="margin-right: 2px;">
                                <i class="fas fa-link"></i> Link
                            </button>
                            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="ForumDetailModule.insertMarkdown('editCommentText', '- ', '')" title="List" style="margin-right: 2px;">
                                <i class="fas fa-list"></i> List
                            </button>
                            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="ForumDetailModule.insertMarkdown('editCommentText', '`', '`')" title="Code" style="margin-right: 2px;">
                                <i class="fas fa-code"></i> Code
                            </button>
                        </div>
                        
                        <textarea 
                            id="editCommentText" 
                            name="konten" 
                            class="form-control" 
                            rows="4"
                            placeholder="Tulis komentar Anda..."
                            required></textarea>
                        <small class="form-text text-muted">
                            Gunakan <strong>Markdown</strong>: **bold**, *italic*, [link](url), dst.
                        </small>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-primary" onclick="submitEditComment()">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function submitEditComment() {
    const form = document.getElementById('editCommentForm');
    const commentId = document.getElementById('editCommentId').value;
    const konten = document.getElementById('editCommentText').value.trim();
    
    if (!konten) {
        alert('Komentar tidak boleh kosong');
        return;
    }
    
    const formData = new FormData();
    formData.append('csrf_token', form.querySelector('input[name="csrf_token"]').value);
    formData.append('konten', konten);
    
    // Submit via POST to update
    fetch(`<?= url('/forum/komentar') ?>/${commentId}/edit`, {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            alert('Komentar berhasil diperbarui');
            location.reload();
        } else {
            alert('Error: ' + (data.message || 'Terjadi kesalahan'));
        }
    })
    .catch(err => {
        console.error('Error:', err);
        alert('Connection error: ' + err.message);
    });
}
</script>

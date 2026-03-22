<?php

/**
 * Forum Diskusi List View
 * Path: app/Views/forum/list-forum.php
 * Shows all discussion forums for current user's class
 */

?>

<div class="container-fluid mt-4">
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header bg-success text-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h4 class="mb-0"><i class="fas fa-comments"></i> <?= htmlspecialchars($title) ?></h4>
                            <?php if ($kelas) : ?>
                                <small class="text-white-50">Kelas: <strong><?= htmlspecialchars($kelas['nama_kelas']) ?></strong></small>
                            <?php endif; ?>
                        </div>
                        <?php if ($user_role === 'guru') : ?>
                            <a href="<?= url('/forum/new') ?>" class="btn btn-light btn-sm">
                                <i class="fas fa-plus"></i> Topik Baru
                            </a>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="card-body">
                    <!-- Search Box -->
                    <div class="mb-3">
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-search"></i></span>
                            <input type="text" class="form-control" id="search-forum" placeholder="Cari forum diskusi...">
                        </div>
                    </div>

                    <?php if (empty($forums)) : ?>
                        <div class="alert alert-info" role="alert">
                            <i class="fas fa-info-circle"></i> 
                            <?php if ($user_role === 'guru') : ?>
                                Belum ada forum diskusi. 
                                <a href="<?= url('/forum/new') ?>">Buat forum sekarang</a>
                            <?php else : ?>
                                Belum ada forum diskusi di kelas Anda.
                            <?php endif; ?>
                        </div>
                    <?php else : ?>
                        <div class="list-group" id="forum-list">
                            <?php foreach ($forums as $forum) : ?>
                                <a href="<?= url('/forum/' . $forum['id']) ?>" class="list-group-item forum-item" data-forum-id="<?= $forum['id'] ?>">
                                    <div class="d-flex w-100 justify-content-between align-items-start">
                                        <div class="flex-grow-1">
                                            <div>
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
                                            <h5 class="mb-1 mt-2">
                                                <?= htmlspecialchars($forum['judul']) ?>
                                            </h5>
                                            <p class="mb-1 text-muted small">
                                                <i class="fas fa-user"></i> 
                                                <?= htmlspecialchars($forum['guru_nama'] ?? $forum['creator_nama'] ?? 'Unknown') ?>
                                            </p>
                                            <?php if ($forum['deskripsi']) : ?>
                                                <p class="mb-2 text-truncate" style="max-width: 60%;">
                                                    <?= htmlspecialchars(substr($forum['deskripsi'], 0, 150)) ?>
                                                    <?php if (strlen($forum['deskripsi']) > 150) echo '...'; ?>
                                                </p>
                                            <?php endif; ?>
                                            <small class="text-muted">
                                                <i class="fas fa-comments"></i> 
                                                <span class="comment-count"><?= $forum['comment_count'] ?? 0 ?></span>
                                                komentar 
                                                •
                                                <i class="fas fa-clock"></i>
                                                <?= date('d M Y H:i', strtotime($forum['last_comment_at'] ?? $forum['updated_at'])) ?>
                                            </small>
                                        </div>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .forum-item {
        border-left: 4px solid #198754 !important;
        transition: all 0.2s ease;
    }

    .forum-item:hover {
        background-color: #f8f9fa;
        border-left-color: #157347 !important;
    }

    .forum-item.unread {
        background-color: #e8f5e9;
        border-left-color: #28a745 !important;
        font-weight: 500;
    }
</style>

<script>
const ForumListModule = {
    init() {
        document.getElementById('search-forum')?.addEventListener('keyup', (e) => this.search(e));
    },

    search(e) {
        const keyword = e.target.value.trim().toLowerCase();
        const items = document.querySelectorAll('.forum-item');

        items.forEach(item => {
            const title = item.querySelector('h5')?.textContent.toLowerCase() || '';
            const creator = item.querySelector('.text-muted small')?.textContent.toLowerCase() || '';
            const description = item.textContent.toLowerCase();

            if (title.includes(keyword) || creator.includes(keyword) || description.includes(keyword)) {
                item.style.display = '';
            } else {
                item.style.display = 'none';
            }
        });
    }
};

document.addEventListener('DOMContentLoaded', () => ForumListModule.init());
</script>

<?php
/**
 * Email Inbox View
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<div class="container-fluid mt-4">
    <div class="row">
        <!-- Sidebar -->
        <div class="col-md-3 mb-4">
            <div class="card">
                <div class="card-body">
                    <button class="btn btn-primary btn-block mb-3" id="btnComposeEmail">
                        <i class="fas fa-pen"></i> Tulis Email
                    </button>
                    
                    <div class="list-group list-group-flush">
                        <a href="<?= url('/email/inbox') ?>" class="list-group-item list-group-item-action <?= empty($status) ? 'active' : '' ?>">
                            <i class="fas fa-inbox"></i> Inbox
                            <?php if ($unreadCount > 0): ?>
                                <span class="badge badge-danger float-right"><?= $unreadCount ?></span>
                            <?php endif; ?>
                        </a>
                        <a href="<?= url('/email/sent') ?>" class="list-group-item list-group-item-action">
                            <i class="fas fa-paper-plane"></i> Terkirim
                        </a>
                        <a href="<?= url('/email/inbox?status=starred') ?>" class="list-group-item list-group-item-action <?= $status === 'starred' ? 'active' : '' ?>">
                            <i class="fas fa-star"></i> Dibintangi
                        </a>
                        <a href="<?= url('/email/inbox?status=archived') ?>" class="list-group-item list-group-item-action <?= $status === 'archived' ? 'active' : '' ?>">
                            <i class="fas fa-archive"></i> Diarsipkan
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="col-md-9">
            <!-- Search & Filter -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="get" class="form-inline">
                        <input 
                            type="text" 
                            name="search" 
                            class="form-control mr-2" 
                            placeholder="Cari email..."
                            value="<?= htmlspecialchars($search) ?>"
                            style="flex: 1;"
                        >
                        <button type="submit" class="btn btn-outline-primary">
                            <i class="fas fa-search"></i>
                        </button>
                    </form>
                </div>
            </div>

            <!-- Email List -->
            <div class="card">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <tbody>
                            <?php if (empty($emails)): ?>
                                <tr>
                                    <td class="text-center text-muted py-5">
                                        <i class="fas fa-inbox fa-3x mb-3"></i>
                                        <p>Tidak ada email</p>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($emails as $email): ?>
                                    <tr class="email-row <?= $email['is_read'] ? '' : 'font-weight-bold' ?>" 
                                        data-email-id="<?= $email['id'] ?>">
                                        <td style="width: 40px;">
                                            <input type="checkbox" class="email-checkbox">
                                        </td>
                                        <td style="width: 40px;">
                                            <button class="btn btn-sm btn-link btn-star" data-email-id="<?= $email['id'] ?>">
                                                <i class="far fa-star <?= $email['is_starred'] ? 'fas text-warning' : '' ?>"></i>
                                            </button>
                                        </td>
                                        <td>
                                            <a href="<?= url('/email/view/' . $email['id']) ?>" class="text-dark text-decoration-none">
                                                <strong><?= htmlspecialchars($email['from_name']) ?></strong>
                                                <div class="text-muted small">
                                                    <?= htmlspecialchars($email['subject']) ?>
                                                    <span class="text-secondary">- <?= htmlspecialchars($email['preview']) ?></span>
                                                </div>
                                            </a>
                                        </td>
                                        <td style="width: 150px;" class="text-right text-muted small">
                                            <span data-time="<?= $email['sent_at'] ?>">
                                                <?= date('d M Y', strtotime($email['sent_at'])) ?>
                                            </span>
                                        </td>
                                        <td style="width: 50px;">
                                            <div class="btn-group" role="group">
                                                <button type="button" class="btn btn-sm btn-outline-danger btn-delete" 
                                                        data-email-id="<?= $email['id'] ?>"
                                                        title="Hapus">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <nav aria-label="Page navigation" class="mt-4">
                    <ul class="pagination justify-content-center">
                        <?php if ($currentPage > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="<?= url('/email/inbox?page=1') ?>">First</a>
                            </li>
                            <li class="page-item">
                                <a class="page-link" href="<?= url("/email/inbox?page=" . ($currentPage - 1)) ?>">Prev</a>
                            </li>
                        <?php endif; ?>

                        <?php 
                        $start = max(1, $currentPage - 2);
                        $end = min($totalPages, $currentPage + 2);
                        
                        for ($i = $start; $i <= $end; $i++): 
                        ?>
                            <li class="page-item <?= $i == $currentPage ? 'active' : '' ?>">
                                <a class="page-link" href="<?= url("/email/inbox?page={$i}") ?>"><?= $i ?></a>
                            </li>
                        <?php endfor; ?>

                        <?php if ($currentPage < $totalPages): ?>
                            <li class="page-item">
                                <a class="page-link" href="<?= url("/email/inbox?page=" . ($currentPage + 1)) ?>">Next</a>
                            </li>
                            <li class="page-item">
                                <a class="page-link" href="<?= url("/email/inbox?page={$totalPages}") ?>">Last</a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </nav>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Compose Email Modal -->
<div class="modal fade" id="composeModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Tulis Email</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <form id="composeForm">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Kepada</label>
                        <input type="hidden" name="to_user_id" id="recipientUserId">
                        <input type="text" class="form-control" id="recipientField" placeholder="Ketik nama">
                        <small class="form-text text-muted" id="recipientList"></small>
                    </div>

                    <div class="form-group">
                        <label>Subject</label>
                        <input type="text" name="subject" class="form-control" placeholder="Subjek email" required>
                    </div>

                    <div class="form-group">
                        <label>Isi Email</label>
                        <textarea name="body" class="form-control" rows="8" placeholder="Tulis email Anda di sini..." required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-paper-plane"></i> Kirim
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="<?= url('/assets/js/modules/email.js') ?>"></script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>

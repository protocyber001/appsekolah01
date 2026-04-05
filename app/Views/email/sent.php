<?php
/**
 * Email Sent View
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
                        <a href="<?= url('/email/inbox') ?>" class="list-group-item list-group-item-action">
                            <i class="fas fa-inbox"></i> Inbox
                        </a>
                        <a href="<?= url('/email/sent') ?>" class="list-group-item list-group-item-action active">
                            <i class="fas fa-paper-plane"></i> Terkirim
                        </a>
                        <a href="<?= url('/email/inbox?status=starred') ?>" class="list-group-item list-group-item-action">
                            <i class="fas fa-star"></i> Dibintangi
                        </a>
                        <a href="<?= url('/email/inbox?status=archived') ?>" class="list-group-item list-group-item-action">
                            <i class="fas fa-archive"></i> Diarsipkan
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="col-md-9">
            <!-- Search -->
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
                                        <i class="fas fa-paper-plane fa-3x mb-3"></i>
                                        <p>Tidak ada email terkirim</p>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($emails as $email): ?>
                                    <tr class="email-row" data-email-id="<?= $email['id'] ?>">
                                        <td style="width: 40px;">
                                            <input type="checkbox" class="email-checkbox">
                                        </td>
                                        <td>
                                            <a href="<?= url('/email/view/' . $email['id']) ?>" class="text-dark text-decoration-none">
                                                <strong><?= htmlspecialchars($email['to_name']) ?></strong>
                                                <div class="text-muted small">
                                                    <?= htmlspecialchars($email['subject']) ?>
                                                    <span class="text-secondary">- <?= htmlspecialchars($email['preview']) ?></span>
                                                </div>
                                            </a>
                                        </td>
                                        <td style="width: 150px;" class="text-right text-muted small">
                                            <?= date('d M Y', strtotime($email['sent_at'])) ?>
                                        </td>
                                        <td style="width: 50px;">
                                            <button type="button" class="btn btn-sm btn-outline-danger btn-delete" 
                                                    data-email-id="<?= $email['id'] ?>"
                                                    title="Hapus">
                                                <i class="fas fa-trash"></i>
                                            </button>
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
                                <a class="page-link" href="<?= url('/email/sent?page=1') ?>">First</a>
                            </li>
                        <?php endif; ?>

                        <?php 
                        $start = max(1, $currentPage - 2);
                        $end = min($totalPages, $currentPage + 2);
                        
                        for ($i = $start; $i <= $end; $i++): 
                        ?>
                            <li class="page-item <?= $i == $currentPage ? 'active' : '' ?>">
                                <a class="page-link" href="<?= url("/email/sent?page={$i}") ?>"><?= $i ?></a>
                            </li>
                        <?php endfor; ?>

                        <?php if ($currentPage < $totalPages): ?>
                            <li class="page-item">
                                <a class="page-link" href="<?= url("/email/sent?page=" . ($currentPage + 1)) ?>">Next</a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </nav>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="<?= url('/assets/js/modules/email.js') ?>"></script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>

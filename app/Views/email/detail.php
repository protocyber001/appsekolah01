<?php
/**
 * Email Detail View
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<div class="container mt-4">
    <div class="row">
        <div class="col-md-8 offset-md-2">
            <div class="card">
                <div class="card-header bg-light">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="mb-0"><?= htmlspecialchars($email['subject']); ?></h5>
                            <small class="text-muted">
                                <?php if ($isRecipient): ?>
                                    Dari: <strong><?= htmlspecialchars($email['from_name']); ?></strong>
                                <?php else: ?>
                                    Kepada: <strong><?= htmlspecialchars($email['to_name']); ?></strong>
                                <?php endif; ?>
                            </small>
                        </div>
                        <div>
                            <button class="btn btn-sm btn-outline-secondary btn-star" data-email-id="<?= $email['id']; ?>">
                                <i class="far fa-star"></i>
                            </button>
                            <button class="btn btn-sm btn-outline-danger btn-delete" data-email-id="<?= $email['id']; ?>">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="card-body">
                    <div class="mb-3">
                        <small class="text-muted">
                            <?= date('d F Y H:i', strtotime($email['sent_at'])); ?>
                        </small>
                    </div>

                    <div class="email-body">
                        <?= $email['body']; ?>
                    </div>

                    <?php if ($email['attachment_path']): ?>
                        <hr>
                        <div class="mt-3">
                            <h6>Lampiran</h6>
                            <a href="<?= htmlspecialchars($email['attachment_path']); ?>" class="btn btn-sm btn-outline-primary">
                                <i class="fas fa-download"></i> Download
                            </a>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="card-footer bg-light">
                    <a href="<?= $isRecipient ? url('/email/inbox') : url('/email/sent'); ?>" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left"></i> Kembali
                    </a>
                    
                    <?php if ($isRecipient): ?>
                        <button class="btn btn-primary" id="btnReply">
                            <i class="fas fa-reply"></i> Balas
                        </button>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Reply Form (hidden by default) -->
            <?php if ($isRecipient): ?>
                <div class="card mt-4" id="replySection" style="display: none;">
                    <div class="card-body">
                        <h5 class="card-title">Balas Email</h5>
                        <form id="replyForm">
                            <input type="hidden" name="to_user_id" value="<?= $email['from_user_id']; ?>">
                            
                            <div class="form-group">
                                <label>Subject</label>
                                <input type="text" name="subject" class="form-control" 
                                       value="Re: <?= htmlspecialchars($email['subject']); ?>" required>
                            </div>

                            <div class="form-group">
                                <label>Isi Balasan</label>
                                <textarea name="body" class="form-control" rows="6" required></textarea>
                            </div>

                            <div>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-paper-plane"></i> Kirim Balasan
                                </button>
                                <button type="button" class="btn btn-secondary" onclick="document.getElementById('replySection').style.display='none'">
                                    Batal
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
document.getElementById('btnReply')?.addEventListener('click', function() {
    document.getElementById('replySection').style.display = 'block';
});
</script>

<script src="<?= url('/assets/js/modules/email.js'); ?>"></script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>

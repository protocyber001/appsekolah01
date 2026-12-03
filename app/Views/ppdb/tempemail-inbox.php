<?php
/**
 * View: Inbox Email PPDB (TempEmail integration)
 */
?>

<div class="container-fluid mt-4">
    <div class="row mb-3">
        <div class="col-md-8">
            <h2 class="mb-0"><i class="fas fa-envelope-open-text me-2"></i>Inbox Email PPDB</h2>
            <p class="text-muted mb-0">
                Menampilkan email untuk akun: <strong><?= htmlspecialchars((string) ($recipientEmail ?? ''), ENT_QUOTES, 'UTF-8'); ?></strong>
            </p>
        </div>
        <div class="col-md-4 text-md-end mt-3 mt-md-0">
            <a href="<?= htmlspecialchars(url('/ppdb/dashboard'), ENT_QUOTES, 'UTF-8'); ?>" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-1"></i>Kembali ke Dashboard
            </a>
            <a href="https://192.168.0.100:8901/" target="_blank" rel="noopener" class="btn btn-outline-primary">
                <i class="fas fa-up-right-from-square me-1"></i>Buka Server Email 8901
            </a>
        </div>
    </div>

    <?php if (!empty($inboxError)): ?>
        <div class="alert alert-danger" role="alert">
            <i class="fas fa-triangle-exclamation me-2"></i>
            <?= htmlspecialchars((string) $inboxError, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php endif; ?>

    <div class="alert alert-info" role="alert">
        <div><strong>Integrasi aktif:</strong> Data diambil dari server email eksternal lalu difilter berdasarkan email akun Anda.</div>
        <div>Endpoint: <code><?= htmlspecialchars((string) ($inboxApiBaseUrl ?? ''), ENT_QUOTES, 'UTF-8'); ?>/inbox</code></div>
        <div>Halaman API dibaca: <strong><?= (int) ($pagesFetched ?? 0); ?></strong> dari <strong><?= (int) ($totalPages ?? 0); ?></strong></div>
    </div>

    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped table-hover mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 64px;">#</th>
                            <th>Subjek</th>
                            <th>Dari</th>
                            <th>Kepada</th>
                            <th>Waktu</th>
                            <th style="width: 120px;">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($messages)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">
                                    Belum ada email untuk akun Anda pada server email.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php $idx = 1; ?>
                            <?php foreach ($messages as $message): ?>
                                <?php
                                    $msgId = (string) ($message['id'] ?? '');
                                $subject = (string) ($message['subject'] ?? '-');
                                $fromEmail = (string) ($message['from_email'] ?? '-');
                                $toEmail = (string) ($message['to_email'] ?? '-');
                                $createdAt = (string) ($message['created_at'] ?? '-');
                                $isRead = (int) ($message['is_read'] ?? 0) === 1;
                                ?>
                                <tr class="inbox-row" role="button"
                                    data-msg-id="<?= htmlspecialchars($msgId, ENT_QUOTES, 'UTF-8'); ?>"
                                    data-subject="<?= htmlspecialchars($subject, ENT_QUOTES, 'UTF-8'); ?>"
                                    data-from="<?= htmlspecialchars($fromEmail, ENT_QUOTES, 'UTF-8'); ?>"
                                    data-date="<?= htmlspecialchars($createdAt, ENT_QUOTES, 'UTF-8'); ?>"
                                    title="Klik untuk membuka email">
                                    <td><?= $idx++; ?></td>
                                    <td>
                                        <div class="js-email-subject <?= $isRead ? '' : 'fw-bold'; ?>">
                                            <?= htmlspecialchars($subject, ENT_QUOTES, 'UTF-8'); ?>
                                        </div>
                                    </td>
                                    <td><?= htmlspecialchars($fromEmail, ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?= htmlspecialchars($toEmail, ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?= htmlspecialchars($createdAt, ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td>
                                        <?php if ($isRead): ?>
                                            <span class="badge bg-success js-read-badge">Sudah Dibaca</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning text-dark js-read-badge">Belum Dibaca</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Data pesan untuk JS (sudah difilter server-side ke email milik calon ini) -->
<script type="application/json" id="inboxMessages"><?= json_encode($messages ?? [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE); ?></script>

<!-- Modal baca email -->
<div class="modal fade" id="modalReadEmail" tabindex="-1" aria-labelledby="modalReadEmailLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title mb-0" id="modalReadEmailLabel">
                        <i class="fas fa-envelope-open me-2"></i><span id="emailModalSubject">Email</span>
                    </h5>
                    <small class="text-muted">
                        Dari: <span id="emailModalFrom"></span> &middot; <span id="emailModalDate"></span>
                    </small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-0">
                <!-- Loading state -->
                <div id="emailModalLoading" class="text-center py-5">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Memuat...</span>
                    </div>
                    <div class="mt-2 text-muted">Memuat isi email...</div>
                </div>
                <!-- Error state -->
                <div id="emailModalError" class="alert alert-danger m-3 d-none" role="alert"></div>
                <!-- Content: HTML view -->
                <iframe id="emailModalIframe"
                    sandbox="allow-same-origin allow-popups allow-top-navigation-by-user-activation"
                    class="d-none border-0 w-100"
                    style="min-height: 400px;"
                    title="Isi email"></iframe>
                <!-- Content: plain text fallback -->
                <pre id="emailModalText"
                    class="d-none m-3 p-3 bg-light rounded small"
                    style="white-space: pre-wrap; word-break: break-word;"></pre>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    // Baca data pesan dari JSON block — tidak ada extra API call
    var rawData = document.getElementById('inboxMessages');
    var allMessages = rawData ? JSON.parse(rawData.textContent) : [];
    var msgMap = {};
    allMessages.forEach(function (m) { msgMap[String(m.id)] = m; });

    let _bsModal = null;
    function getModal() {
        if (!_bsModal) _bsModal = new bootstrap.Modal(document.getElementById('modalReadEmail'));
        return _bsModal;
    }

    const elSubject = document.getElementById('emailModalSubject');
    const elFrom    = document.getElementById('emailModalFrom');
    const elDate    = document.getElementById('emailModalDate');
    const elLoading = document.getElementById('emailModalLoading');
    const elError   = document.getElementById('emailModalError');
    const elIframe  = document.getElementById('emailModalIframe');
    const elText    = document.getElementById('emailModalText');

    function setModalState(state) {
        elLoading.classList.toggle('d-none', state !== 'loading');
        elError.classList.toggle('d-none', state !== 'error');
        elIframe.classList.toggle('d-none', state !== 'html');
        elText.classList.toggle('d-none', state !== 'text');
    }

    document.querySelectorAll('.inbox-row').forEach(function (row) {
        row.style.cursor = 'pointer';
        row.addEventListener('click', function () {
            const msgId   = row.dataset.msgId;
            const subject = row.dataset.subject || '(Tidak ada subjek)';
            const from    = row.dataset.from || '-';
            const date    = row.dataset.date || '-';

            elSubject.textContent = subject;
            elFrom.textContent    = from;
            elDate.textContent    = date;

            setModalState('loading');
            elError.textContent = '';
            elIframe.srcdoc = '';
            elText.textContent = '';
            getModal().show();

            const msg = msgMap[String(msgId)];
            if (!msg) {
                elError.textContent = 'Pesan tidak ditemukan dalam data inbox.';
                setModalState('error');
                return;
            }

            // Update status baca di UI (client-side)
            const badge = row.querySelector('.js-read-badge');
            const subjectEl = row.querySelector('.js-email-subject');
            if (badge && badge.classList.contains('bg-warning')) {
                badge.classList.replace('bg-warning', 'bg-success');
                badge.classList.remove('text-dark');
                badge.textContent = 'Sudah Dibaca';
            }
            if (subjectEl) subjectEl.classList.remove('fw-bold');

            // 8901 menggunakan field html_body dan body
            const htmlBody = (msg.html_body || '').trim();
            const textBody = (msg.body || '').trim();

            if (htmlBody !== '') {
                // Inject <base target="_top"> agar semua link di email dibuka di window parent
                const baseTag = '<base target="_top">';
                const injected = htmlBody.includes('<head>')
                    ? htmlBody.replace('<head>', '<head>' + baseTag)
                    : baseTag + htmlBody;
                elIframe.srcdoc = injected;
                elIframe.onload = function () {
                    try {
                        const h = elIframe.contentDocument.body.scrollHeight;
                        if (h > 0) elIframe.style.minHeight = (h + 32) + 'px';
                    } catch (_) {}
                };
                setModalState('html');
            } else if (textBody !== '') {
                elText.textContent = textBody;
                setModalState('text');
            } else {
                elText.textContent = '(Email ini tidak memiliki konten yang dapat ditampilkan.)';
                setModalState('text');
            }
        });
    });
}());
</script>

<?php

/**
 * E-Learning Submission Edit
 * Views: /app/Views/e-learning/submission-edit.php
 * Allow student to edit/resubmit work
 */

?>


<div class="container-fluid mt-4">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0">
                        <i class="fas fa-edit"></i> 
                        Edit Pengumpulan: <?= htmlspecialchars(substr($materi['judul'], 0, 40)) ?>
                    </h4>
                </div>

                <div class="card-body">
                    <!-- Status Alert -->
                    <div class="alert alert-info mb-4">
                        <strong>Status Saat Ini:</strong> 
                        <span class="badge bg-<?=
                            $submission['status'] === 'revise_requested' ? 'warning' : 'secondary'
                        ?>">
                            <?= ucfirst($submission['status']) ?>
                        </span>
                    </div>

                    <?php if ($submission['status'] === 'revise_requested' && $submission['feedback']) :
                        ?>
                        <div class="alert alert-warning mb-4">
                            <h6><i class="fas fa-comment"></i> Catatan dari Guru</h6>
                            <p class="mb-0">
                                <?= nl2br(htmlspecialchars($submission['feedback'])) ?>
                            </p>
                        </div>
                        <?php
                    endif; ?>

                    <!-- Edit Form -->
                      <form action="<?= url('/submission/' . (int)$submission['id'] . '/resubmit') ?>" 
                          method="POST" enctype="multipart/form-data" id="edit-form">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

                        <div class="mb-3">
                            <label class="form-label"><strong>Tipe Materi:</strong></label>
                            <p class="form-control-plaintext">
                                <span class="badge bg-secondary"><?= ucfirst($materi['tipe']) ?></span>
                            </p>
                        </div>

                        <!-- Content by Type -->
                        <?php if (in_array($materi['tipe'], ['dokumen', 'tugas'])) :
                            ?>
                            <div class="mb-4">
                                <?php if ($submission['file_path']) :
                                    ?>
                                    <div class="alert alert-info mb-3">
                                        <strong>File Saat Ini:</strong><br>
                                        <small><?= htmlspecialchars(basename($submission['file_path'])) ?></small>
                                    </div>
                                    <?php
                                endif; ?>

                                <label for="file" class="form-label">
                                    <strong>Upload File Baru</strong>
                                    <?php if (!$submission['file_path']) :
                                        ?> 
                                        <span class="text-danger">*</span>
                                        <?php
                                    endif; ?>
                                </label>
                                <input type="file" class="form-control" id="file" name="file" 
                                       accept=".pdf,.doc,.docx"
                                       <?= !$submission['file_path'] ? 'required' : '' ?>>
                                <small class="form-text text-muted d-block mt-1">
                                    <?php if ($submission['file_path']) :
                                        ?>
                                        Kosongkan jika tidak ingin mengganti file. Format: PDF atau Word | Maks: 50MB
                                        <?php
                                    else :
                                        ?>
                                        Format: PDF atau Word | Maks: 50MB
                                        <?php
                                    endif; ?>
                                </small>
                            </div>
                            <?php
                        elseif ($materi['tipe'] === 'kuis') :
                            ?>
                            <div class="mb-4">
                                <label for="answers" class="form-label"><strong>Jawaban Kuis</strong></label>
                                <div id="quiz-container" class="mb-3">
                                    <!-- Quiz questions loaded dynamically -->
                                </div>
                            </div>
                            <?php
                        elseif ($materi['tipe'] === 'video') :
                            ?>
                            <div class="mb-4">
                                <label for="catatan" class="form-label">
                                    <strong>Catatan Video</strong> 
                                    <span class="text-danger">*</span>
                                </label>
                                <textarea class="form-control" id="catatan" name="catatan" rows="4"
                                          placeholder="Tuliskan catatan atau ringkasan dari video yang telah Anda tonton..."
                                          required><?= htmlspecialchars($submission['jawaban_text'] ?? '') ?></textarea>
                            </div>
                            <?php
                        endif; ?>

                        <!-- Deadline Warning -->
                        <?php if ($materi['deadline'] && strtotime($materi['deadline']) < time()) :
                            ?>
                            <div class="alert alert-danger mb-4">
                                <i class="fas fa-exclamation-triangle"></i>
                                <strong>Perhatian:</strong> Waktu pengumpulan sudah berakhir!
                            </div>
                            <?php
                        endif; ?>

                        <!-- Buttons -->
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary flex-grow-1" id="btn-submit">
                                <i class="fas fa-check"></i> Simpan & Kumpulkan Ulang
                            </button>
                            <a href="<?= url('/submission/' . (int)$submission['id']) ?>" 
                               class="btn btn-secondary">
                                <i class="fas fa-times"></i> Batal
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('edit-form').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const btn = document.getElementById('btn-submit');
    const originalText = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Mengirim...';

    const formData = new FormData(this);

    fetch(this.action, {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            window.location.href = data.redirect || '<?= url('/e-learning') ?>';
        } else {
            alert(data.message || 'Terjadi kesalahan');
            btn.disabled = false;
            btn.innerHTML = originalText;
        }
    })
    .catch(err => {
        alert('Terjadi kesalahan: ' + err.message);
        btn.disabled = false;
        btn.innerHTML = originalText;
    });
});
</script>

<?= view('layouts/footer') ?>

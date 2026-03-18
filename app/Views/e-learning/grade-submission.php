<?php

/**
 * E-Learning Grade Submission Form
 * Views: /app/Views/e-learning/grade-submission.php
 * Guru view: Form to grade student submission
 */

?>


<div class="container-fluid mt-4">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <!-- Submission Info -->
            <div class="card mb-3">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-user"></i> <?= htmlspecialchars($submission['siswa_nama']) ?>
                    </h5>
                </div>
                <div class="card-body py-2">
                    <small class="text-muted">
                        <strong>Tugas:</strong> <?= htmlspecialchars($materi['judul']) ?><br>
                        <strong>Status:</strong> 
                        <span class="badge bg-info">
                            <?php
                                $status_map = [
                                    'draft' => '📝 Draft',
                                    'submitted' => '📤 Submitted',
                                    'graded' => '✅ Dinilai',
                                    'revise_requested' => '🔄 Revisi Diminta'
                                ];
                                echo $status_map[$submission['status']] ?? $submission['status'];
                                ?>
                        </span><br>
                        <strong>Submitted:</strong> 
                        <?= $submission['submitted_at'] ? date('d M Y H:i', strtotime($submission['submitted_at'])) : 'Draft' ?>
                    </small>
                </div>
            </div>

            <!-- Submission Content -->
            <div class="card mb-3">
                <div class="card-header bg-secondary text-white">
                    <h5 class="mb-0"><i class="fas fa-file"></i> Konten Pengumpulan</h5>
                </div>
                <div class="card-body">
                    <?php if ($materi['tipe'] === 'dokumen' || $materi['tipe'] === 'tugas') :
                        ?>
                        <?php if ($submission['file_path']) :
                            ?>
                            <p class="mb-2">
                                <strong>File Submitted:</strong>
                            </p>
                            <a href="<?= url('/storage/' . htmlspecialchars($submission['file_path'])) ?>" 
                               class="btn btn-primary" target="_blank">
                                <i class="fas fa-download"></i> Download Pengumpulan
                            </a>
                            <?php
                        else :
                            ?>
                            <div class="alert alert-warning">Belum ada file yang di-upload</div>
                            <?php
                        endif; ?>
                        <?php
                    elseif ($materi['tipe'] === 'kuis') :
                        ?>
                        <p><strong>Jawaban Kuis:</strong></p>
                        <?php
                            $answers = !empty($submission['jawaban_text']) ? json_decode($submission['jawaban_text'], true) : null;
                        if ($answers && is_array($answers) && count($answers) > 0) :
                            ?>
                            <div class="bg-light p-3 rounded">
                            <?php foreach ($answers as $q => $a) :
                                ?>
                                    <div class="mb-3 pb-2 border-bottom">
                                        <small>
                                            <strong><?= htmlspecialchars($q ?? 'Soal') ?>:</strong><br>
                                            <?php if (is_array($a)) :
                                                ?>
                                                <div class="ms-3">
                                                    <strong>Pertanyaan:</strong> <?= htmlspecialchars($a['question'] ?? '') ?><br>
                                                    <strong>Jawaban Siswa:</strong> Opsi <?= intval($a['answer'] ?? 0) + 1 ?>
                                                    <?php if (isset($a['is_correct'])) :
                                                        ?>
                                                        <span class="badge bg-<?= $a['is_correct'] ? 'success' : 'danger' ?>">
                                                            <?= $a['is_correct'] ? '✓ Benar' : '✗ Salah' ?>
                                                        </span>
                                                        <?php
                                                    endif; ?>
                                                    <br><strong>Jawaban Benar:</strong> Opsi <?= intval($a['jawaban_benar'] ?? 0) + 1 ?>
                                                </div>
                                                <?php
                                            else :
                                                ?>
                                                <?= htmlspecialchars($a) ?>
                                                <?php
                                            endif; ?>
                                        </small>
                                    </div>
                                <?php
                            endforeach; ?>
                            </div>
                            <?php
                        else :
                            ?>
                            <div class="alert alert-warning">Belum ada jawaban</div>
                            <?php
                        endif; ?>
                        <?php
                    elseif ($materi['tipe'] === 'video') :
                        ?>
                        <p><strong>Catatan Siswa:</strong></p>
                        <div class="bg-light p-3 rounded">
                            <?php if ($submission['jawaban_text']) :
                                ?>
                                <?= nl2br(htmlspecialchars($submission['jawaban_text'])) ?>
                                <?php
                            else :
                                ?>
                                <em class="text-muted">Siswa tidak memberikan catatan</em>
                                <?php
                            endif; ?>
                        </div>
                        <?php
                    endif; ?>
                </div>
            </div>

            <!-- Grading Form -->
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="fas fa-star"></i> Penilaian</h5>
                </div>

                <div class="card-body">
                    <form action="<?= url("/submission/{$submission['id']}/grade") ?>" 
                          method="POST" id="grade-form">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

                        <!-- Score -->
                        <div class="mb-4">
                            <label for="skor" class="form-label">
                                <strong>Nilai</strong> 
                                <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <input type="number" class="form-control form-control-lg" id="skor" name="skor" 
                                       min="0" max="100" value="<?= $submission['skor'] ?? '' ?>" 
                                       placeholder="0-100" required>
                                <span class="input-group-text">/100</span>
                            </div>
                            <div class="form-text">
                                Masukkan nilai antara 0-100
                            </div>
                        </div>

                        <!-- Score Preview -->
                        <div class="mb-4">
                            <div class="row">
                                <div class="col-md-4 text-center">
                                    <h6 class="text-muted mb-2">Nilai Numerik</h6>
                                    <h4 id="score-numeric">-</h4>
                                </div>
                                <div class="col-md-4 text-center">
                                    <h6 class="text-muted mb-2">Grade Huruf</h6>
                                    <h4 id="score-letter" class="text-primary">-</h4>
                                </div>
                                <div class="col-md-4 text-center">
                                    <h6 class="text-muted mb-2">Status</h6>
                                    <h4 id="score-status" class="text-warning">-</h4>
                                </div>
                            </div>
                        </div>

                        <!-- Feedback -->
                        <div class="mb-4">
                            <label for="feedback" class="form-label">
                                <strong>Catatan / Feedback</strong> 
                                <span class="text-danger">*</span>
                            </label>
                            <textarea class="form-control" id="feedback" name="feedback" rows="5"
                                      placeholder="Berikan feedback konstruktif untuk siswa..."
                                      required><?= htmlspecialchars($submission['feedback'] ?? '') ?></textarea>
                            <small class="form-text text-muted d-block mt-2">
                                Berikan feedback yang membangun untuk meningkatkan pemahaman siswa
                            </small>
                        </div>

                        <!-- Previous Feedback (if revision requested) -->
                        <?php if ($submission['status'] === 'revise_requested' && $submission['feedback']) :
                            ?>
                            <div class="alert alert-warning mb-4">
                                <h6>Catatan Sebelumnya (Permintaan Revisi):</h6>
                                <p class="mb-0">
                                    <?= nl2br(htmlspecialchars($submission['feedback'])) ?>
                                </p>
                            </div>
                            <?php
                        endif; ?>

                        <!-- Action Buttons -->
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-success btn-lg flex-grow-1" id="btn-submit">
                                <i class="fas fa-check-circle"></i> Simpan Nilai
                            </button>
                            <button type="button" class="btn btn-warning btn-lg" id="btn-revise">
                                <i class="fas fa-redo"></i> Minta Revisi
                            </button>
                            <a href="<?= url("/e-learning/{$materi['id']}/submissions") ?>" 
                               class="btn btn-secondary btn-lg">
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
const skorInput = document.getElementById('skor');
const feedbackInput = document.getElementById('feedback');

// Update score display
skorInput.addEventListener('input', function() {
    const skor = parseInt(this.value) || 0;
    
    // Update numeric display
    document.getElementById('score-numeric').textContent = skor + '/100';
    
    // Calculate letter grade and status
    let letter = 'N/A';
    let status = 'Nilai Belum Diisi';
    let statusClass = 'text-secondary';
    
    if (skor >= 85) {
        letter = 'A';
        status = 'Sangat Baik';
        statusClass = 'text-success';
    } else if (skor >= 70) {
        letter = 'B';
        status = 'Baik';
        statusClass = 'text-info';
    } else if (skor >= 60) {
        letter = 'C';
        status = 'Cukup';
        statusClass = 'text-warning';
    } else if (skor >= 45) {
        letter = 'D';
        status = 'Kurang';
        statusClass = 'text-danger';
    } else if (skor > 0) {
        letter = 'E';
        status = 'Sangat Kurang';
        statusClass = 'text-danger';
    }
    
    document.getElementById('score-letter').textContent = letter;
    document.getElementById('score-letter').className = `text-primary`;
    document.getElementById('score-status').textContent = status;
    document.getElementById('score-status').className = statusClass;
});

// Handle grade form submission
document.getElementById('grade-form').addEventListener('submit', function(e) {
    e.preventDefault();
    
    if (!feedbackInput.value.trim()) {
        alert('Feedback tidak boleh kosong');
        return;
    }
    
    const btn = document.getElementById('btn-submit');
    const originalText = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menyimpan...';
    
    fetch(this.action, {
        method: 'POST',
        body: new FormData(this)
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

// Handle revision request
document.getElementById('btn-revise').addEventListener('click', function() {
    if (!feedbackInput.value.trim()) {
        alert('Catatan revisi tidak boleh kosong');
        return;
    }
    
    if (!confirm('Minta siswa untuk merevisi pengumpulan ini?')) {
        return;
    }
    
    const form = new FormData();
    form.append('csrf_token', '<?= $_SESSION['csrf_token'] ?>');
    form.append('feedback', feedbackInput.value);
    
    this.disabled = true;
    this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Mengirim...';
    const btn = this;
    
    fetch('<?= url("/submission/{$submission['id']}/revise-request") ?>', {
        method: 'POST',
        body: form
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            window.location.href = data.redirect || '<?= url('/e-learning') ?>';
        } else {
            alert(data.message || 'Terjadi kesalahan');
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-redo"></i> Minta Revisi';
        }
    });
});

// Initialize score display
skorInput.dispatchEvent(new Event('input'));
</script>

<?= view('layouts/footer') ?>

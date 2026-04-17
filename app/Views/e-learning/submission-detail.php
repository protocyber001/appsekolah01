<?php
/**
 * E-Learning Submission Detail
 * Views: /app/Views/e-learning/submission-detail.php
 * Display submission details for student and teacher
 */
?>


<div class="container-fluid mt-4">
    <div class="row justify-content-center">
        <div class="col-md-9">
            <!-- Header -->
            <div class="card mb-3">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0">
                        <i class="fas fa-file-check"></i> 
                        <?= htmlspecialchars($submission['materi_judul']) ?>
                    </h4>
                </div>
                <div class="card-body py-2">
                    <div class="row">
                        <div class="col-md-6">
                            <small><strong>Siswa:</strong> <?= htmlspecialchars($submission['siswa_nama']) ?></small>
                        </div>
                        <div class="col-md-6 text-end">
                            <small>
                                <strong>Status:</strong> 
                                <span class="badge bg-<?= 
                                    $submission['status'] === 'graded' ? 'success' : 
                                    ($submission['status'] === 'revise_requested' ? 'warning' : 'info') 
                                ?>">
                                    <?php
                                        $status_map = [
                                            'draft' => '📝 Draft',
                                            'submitted' => '📤 Submitted',
                                            'graded' => '✅ Dinilai',
                                            'revise_requested' => '🔄 Revisi'
                                        ];
                                        echo $status_map[$submission['status']] ?? $submission['status'];
                                    ?>
                                </span>
                            </small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Submission Info -->
            <div class="card mb-3">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-info-circle"></i> Informasi Pengumpulan</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <p class="mb-1">
                                <strong>Dikumpulkan pada:</strong><br>
                                <small class="text-muted">
                                    <?= $submission['submitted_at'] ? date('d M Y H:i:s', strtotime($submission['submitted_at'])) : 'Draft (belum submitted)' ?>
                                </small>
                            </p>
                        </div>
                        <div class="col-md-6">
                            <p class="mb-1">
                                <strong>Deadline:</strong><br>
                                <small class="text-muted">
                                    <?= $submission['deadline'] ? date('d M Y H:i:s', strtotime($submission['deadline'])) : 'Tanpa deadline' ?>
                                </small>
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Submission Content -->
            <div class="card mb-3">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-file-upload"></i> Konten Pengumpulan</h5>
                </div>
                <div class="card-body">
                    <?php if ($submission['tipe'] === 'dokumen' || $submission['tipe'] === 'tugas'): ?>
                        <?php if ($submission['file_path']): ?>
                            <p class="mb-2"><strong>File yang di-upload:</strong></p>
                                     <a href="<?= url('/submission/' . (int)$submission['id'] . '/download') ?>" 
                               class="btn btn-primary" target="_blank">
                                <i class="fas fa-download"></i> Download
                            </a>
                        <?php else: ?>
                            <div class="alert alert-warning">Belum ada file yang di-upload</div>
                        <?php endif; ?>
                    <?php elseif ($submission['tipe'] === 'kuis'): ?>
                        <p><strong>Jawaban Kuis:</strong></p>
                        <?php 
                            $answers = json_decode($submission['jawaban_text'], true);
                            if ($answers && is_array($answers) && count($answers) > 0):
                        ?>
                            <div class="bg-light p-3 rounded">
                                <?php foreach ($answers as $q => $a): ?>
                                    <div class="mb-3 pb-2 border-bottom">
                                        <small>
                                            <strong><?= htmlspecialchars($q ?? 'Soal') ?>:</strong><br>
                                            <?php if (is_array($a)): ?>
                                                <div class="ms-3">
                                                    <strong>Pertanyaan:</strong> <?= htmlspecialchars($a['question'] ?? '') ?><br>
                                                    <strong>Jawaban Siswa:</strong> Opsi <?= intval($a['answer'] ?? 0) + 1 ?>
                                                    <?php if (isset($a['is_correct'])): ?>
                                                        <span class="badge bg-<?= $a['is_correct'] ? 'success' : 'danger' ?>">
                                                            <?= $a['is_correct'] ? '✓ Benar' : '✗ Salah' ?>
                                                        </span>
                                                    <?php endif; ?>
                                                </div>
                                            <?php else: ?>
                                                <?= htmlspecialchars($a) ?>
                                            <?php endif; ?>
                                        </small>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-warning">Belum ada jawaban</div>
                        <?php endif; ?>
                    <?php elseif ($submission['tipe'] === 'video'): ?>
                        <p><strong>Catatan Siswa:</strong></p>
                        <div class="bg-light p-3 rounded">
                            <?php if ($submission['jawaban_text']): ?>
                                <?= nl2br(htmlspecialchars($submission['jawaban_text'])) ?>
                            <?php else: ?>
                                <em class="text-muted">Siswa tidak memberikan catatan</em>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Grading (if applicable) -->
            <?php if ($submission['status'] === 'graded' || $submission['status'] === 'revise_requested'): ?>
                <div class="card mb-3">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0"><i class="fas fa-star"></i> Nilai</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4 text-center">
                                <h6 class="text-muted mb-2">Nilai</h6>
                                <h3 class="text-primary"><?= $submission['skor'] ?? '-' ?>/100</h3>
                            </div>
                            <div class="col-md-4 text-center">
                                <h6 class="text-muted mb-2">Dinilai oleh</h6>
                                <p class="mb-0">
                                    <small><?= htmlspecialchars($submission['grader_nama'] ?? 'System') ?></small>
                                </p>
                            </div>
                            <div class="col-md-4 text-center">
                                <h6 class="text-muted mb-2">Tanggal Penilaian</h6>
                                <small class="text-muted">
                                    <?= $submission['graded_at'] ? date('d M Y H:i', strtotime($submission['graded_at'])) : '-' ?>
                                </small>
                            </div>
                        </div>

                        <?php if ($submission['feedback']): ?>
                            <hr>
                            <h6><i class="fas fa-comment"></i> Catatan Guru</h6>
                            <div class="bg-light p-3 rounded">
                                <?= nl2br(htmlspecialchars($submission['feedback'])) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Revision Request -->
            <?php if ($submission['status'] === 'revise_requested'): ?>
                <div class="alert alert-warning">
                    <h6><i class="fas fa-exclamation-triangle"></i> Permintaan Revisi</h6>
                    <p class="mb-0">
                        Guru meminta Anda untuk merevisi pengumpulan ini. 
                        Silakan baca catatan guru di atas dan kumpulkan ulang.
                    </p>
                </div>
            <?php endif; ?>

            <!-- Action Buttons -->
            <div class="d-flex gap-2 mb-4">
                <?php if ($can_edit): ?>
                          <a href="<?= url('/submission/' . (int)$submission['id'] . '/edit') ?>" 
                       class="btn btn-warning">
                        <i class="fas fa-edit"></i> Edit Pengumpulan
                    </a>
                <?php endif; ?>

                <?php if ($can_grade): ?>
                          <a href="<?= url('/submission/' . (int)$submission['id'] . '/grade') ?>" 
                       class="btn btn-primary">
                        <i class="fas fa-star"></i> Beri Nilai
                    </a>
                <?php endif; ?>

                <a href="<?= url('/e-learning/' . (int)$submission['materi_id']) ?>" 
                   class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Kembali
                </a>
            </div>
        </div>
    </div>
</div>

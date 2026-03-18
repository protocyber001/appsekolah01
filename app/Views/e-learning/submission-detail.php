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
                                    $submission['status'] === 'graded' ? 'success' : ($submission['status'] === 'revise_requested' ? 'warning' : 'info')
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
                    <?php if ($submission['tipe'] === 'dokumen' || $submission['tipe'] === 'tugas') :
                        ?>
                        <?php if ($submission['file_path']) :
                            ?>
                            <p class="mb-2"><strong>File yang di-upload:</strong></p>
                            <a href="<?= url('/storage/' . htmlspecialchars($submission['file_path'])) ?>" 
                               class="btn btn-primary" target="_blank">
                                <i class="fas fa-download"></i> Download
                            </a>
                            <?php
                        else :
                            ?>
                            <div class="alert alert-warning">Belum ada file yang di-upload</div>
                            <?php
                        endif; ?>
                        <?php
                    elseif ($submission['tipe'] === 'kuis') :
                        ?>
                        <?php
                            $answers = !empty($submission['jawaban_text']) ? json_decode($submission['jawaban_text'], true) : null;
                        $questions = !empty($submission['materi_konten']) ? json_decode($submission['materi_konten'], true) : null;
                        $totalQuestions = is_array($questions) ? count($questions) : 0;
                        $correctCount = 0;
                        if ($answers && is_array($answers)) {
                            foreach ($answers as $a) {
                                if (is_array($a) && !empty($a['is_correct'])) {
                                                    $correctCount++;
                                }
                            }
                        }
                        ?>

                        <!-- Score Summary -->
                        <?php if ($submission['skor'] !== null) :
                            ?>
                        <div class="text-center mb-4 p-4 rounded-3" style="background: linear-gradient(135deg, <?= $submission['skor'] >= 70 ? '#d4edda, #c3e6cb' : ($submission['skor'] >= 50 ? '#fff3cd, #ffeaa7' : '#f8d7da, #f5c6cb') ?>);">
                            <div class="mb-2">
                                <i class="fas fa-<?= $submission['skor'] >= 70 ? 'trophy text-success' : ($submission['skor'] >= 50 ? 'star-half-alt text-warning' : 'times-circle text-danger') ?>" style="font-size: 3rem;"></i>
                            </div>
                            <h2 class="mb-1 fw-bold text-<?= $submission['skor'] >= 70 ? 'success' : ($submission['skor'] >= 50 ? 'warning' : 'danger') ?>">
                                <?= $submission['skor'] ?>/100
                            </h2>
                            <p class="mb-0 text-muted">
                                Benar: <strong><?= $correctCount ?></strong> dari <strong><?= $totalQuestions ?></strong> soal
                            </p>
                            <p class="mb-0 mt-1">
                                <?php if ($submission['skor'] >= 85) :
                                    ?>
                                    <span class="badge bg-success fs-6">Sangat Baik 🎉</span>
                                    <?php
                                elseif ($submission['skor'] >= 70) :
                                    ?>
                                    <span class="badge bg-info fs-6">Baik 👍</span>
                                    <?php
                                elseif ($submission['skor'] >= 50) :
                                    ?>
                                    <span class="badge bg-warning text-dark fs-6">Cukup</span>
                                    <?php
                                else :
                                    ?>
                                    <span class="badge bg-danger fs-6">Perlu Belajar Lagi</span>
                                    <?php
                                endif; ?>
                            </p>
                        </div>
                            <?php
                        endif; ?>

                        <!-- Detail Soal & Jawaban -->
                        <h6 class="mb-3"><i class="fas fa-list-ol"></i> Detail Soal & Jawaban</h6>
                        
                        <?php if ($questions && is_array($questions) && $answers && is_array($answers)) :
                            ?>
                            <?php foreach ($questions as $qIdx => $question) :
                                $studentAnswer = $answers["q{$qIdx}"] ?? null;
                                $selectedOption = is_array($studentAnswer) ? ($studentAnswer['answer'] ?? -1) : -1;
                                $correctOption = $question['jawaban_benar'] ?? -1;
                                $isCorrect = is_array($studentAnswer) && !empty($studentAnswer['is_correct']);
                                ?>
                                <div class="card mb-3 border-<?= $isCorrect ? 'success' : 'danger' ?>">
                                    <div class="card-header py-2 bg-<?= $isCorrect ? 'success' : 'danger' ?> bg-opacity-10">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <strong>Soal <?= $qIdx + 1 ?></strong>
                                            <span class="badge bg-<?= $isCorrect ? 'success' : 'danger' ?>">
                                                <?= $isCorrect ? '✓ Benar' : '✗ Salah' ?>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="card-body py-2">
                                        <p class="fw-semibold mb-3"><?= htmlspecialchars($question['pertanyaan'] ?? '') ?></p>
                                        
                                        <?php if (isset($question['pilihan']) && is_array($question['pilihan'])) :
                                            ?>
                                            <?php foreach ($question['pilihan'] as $pIdx => $pilihan) :
                                                $isSelected = ($pIdx === (int)$selectedOption);
                                                $isCorrectOption = ($pIdx === (int)$correctOption);
// Determine styling
                                                $optionClass = '';
                                                $icon = '';
                                                if ($isSelected && $isCorrectOption) {
                                                    $optionClass = 'bg-success bg-opacity-10 border-success';
                                                    $icon = '<i class="fas fa-check-circle text-success"></i>';
                                                } elseif ($isSelected && !$isCorrectOption) {
                                                    $optionClass = 'bg-danger bg-opacity-10 border-danger';
                                                    $icon = '<i class="fas fa-times-circle text-danger"></i>';
                                                } elseif ($isCorrectOption) {
                                                    $optionClass = 'bg-success bg-opacity-10 border-success';
                                                    $icon = '<i class="fas fa-check-circle text-success"></i>';
                                                }
                                                ?>
                                                <div class="d-flex align-items-center p-2 mb-1 rounded border <?= $optionClass ?>" style="<?= ($isSelected || $isCorrectOption) ? 'border-width: 2px;' : '' ?>">
                                                    <span class="me-2">
                                                        <?php if ($icon) :
                                                            ?>
                                                            <?= $icon ?>
                                                            <?php
                                                        else :
                                                            ?>
                                                            <i class="far fa-circle text-muted"></i>
                                                            <?php
                                                        endif; ?>
                                                    </span>
                                                    <span class="<?= $isSelected ? 'fw-semibold' : '' ?>">
                                                        <?= chr(65 + $pIdx) ?>. <?= htmlspecialchars($pilihan) ?>
                                                    </span>
                                                    <?php if ($isSelected && !$isCorrectOption) :
                                                        ?>
                                                        <small class="ms-auto text-danger">Jawaban Anda</small>
                                                        <?php
                                                    elseif ($isCorrectOption) :
                                                        ?>
                                                        <small class="ms-auto text-success">Jawaban Benar</small>
                                                        <?php
                                                    endif; ?>
                                                </div>
                                                <?php
                                            endforeach; ?>
                                            <?php
                                        endif; ?>
                                    </div>
                                </div>
                                <?php
                            endforeach; ?>
                            <?php
                        elseif ($answers && is_array($answers)) :
                            ?>
                            <!-- Fallback: show basic answers if quiz questions not available -->
                            <div class="bg-light p-3 rounded">
                                <?php foreach ($answers as $q => $a) :
                                    ?>
                                    <div class="mb-3 pb-2 border-bottom">
                                        <strong><?= htmlspecialchars($a['question'] ?? $q) ?></strong><br>
                                        <?php if (is_array($a)) :
                                            ?>
                                            <span>Jawaban: Opsi <?= intval($a['answer'] ?? 0) + 1 ?></span>
                                            <?php if (isset($a['is_correct'])) :
                                                ?>
                                                <span class="badge bg-<?= $a['is_correct'] ? 'success' : 'danger' ?> ms-1">
                                                    <?= $a['is_correct'] ? '✓ Benar' : '✗ Salah' ?>
                                                </span>
                                                <?php
                                            endif; ?>
                                            <?php
                                        endif; ?>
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
                    elseif ($submission['tipe'] === 'video') :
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

            <!-- Grading (if applicable) — skip for quiz type since score is shown above -->
            <?php if (($submission['status'] === 'graded' || $submission['status'] === 'revise_requested') && $submission['tipe'] !== 'kuis') :
                ?>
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
                                    <small><?= htmlspecialchars($submission['graded_by_nama'] ?? $submission['grader_nama'] ?? 'System') ?></small>
                                </p>
                            </div>
                            <div class="col-md-4 text-center">
                                <h6 class="text-muted mb-2">Tanggal Penilaian</h6>
                                <small class="text-muted">
                                    <?= $submission['graded_at'] ? date('d M Y H:i', strtotime($submission['graded_at'])) : '-' ?>
                                </small>
                            </div>
                        </div>

                        <?php if ($submission['feedback']) :
                            ?>
                            <hr>
                            <h6><i class="fas fa-comment"></i> Catatan Guru</h6>
                            <div class="bg-light p-3 rounded">
                                <?= nl2br(htmlspecialchars($submission['feedback'])) ?>
                            </div>
                            <?php
                        endif; ?>
                    </div>
                </div>
                <?php
            endif; ?>

            <!-- Feedback for quiz type (if any) -->
            <?php if ($submission['tipe'] === 'kuis' && !empty($submission['feedback'])) :
                ?>
                <div class="card mb-3">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-comment"></i> Catatan Guru</h5>
                    </div>
                    <div class="card-body">
                        <div class="bg-light p-3 rounded">
                            <?= nl2br(htmlspecialchars($submission['feedback'])) ?>
                        </div>
                    </div>
                </div>
                <?php
            endif; ?>

            <!-- Revision Request -->
            <?php if ($submission['status'] === 'revise_requested') :
                ?>
                <div class="alert alert-warning">
                    <h6><i class="fas fa-exclamation-triangle"></i> Permintaan Revisi</h6>
                    <p class="mb-0">
                        Guru meminta Anda untuk merevisi pengumpulan ini. 
                        Silakan baca catatan guru di atas dan kumpulkan ulang.
                    </p>
                </div>
                <?php
            endif; ?>

            <!-- Action Buttons -->
            <div class="d-flex gap-2 mb-4 flex-wrap">
                <?php if ($can_edit) :
                    ?>
                    <a href="<?= url("/submission/{$submission['id']}/edit") ?>" 
                       class="btn btn-warning">
                        <i class="fas fa-edit"></i> Edit Pengumpulan
                    </a>
                    <?php
                endif; ?>

                <?php if ($can_grade) :
                    ?>
                    <a href="<?= url("/submission/{$submission['id']}/grade") ?>" 
                       class="btn btn-primary">
                        <i class="fas fa-star"></i> Beri Nilai
                    </a>
                    <?php
                endif; ?>

                <?php if ($_SESSION['user']['role'] === 'guru') :
                    ?>
                    <button type="button" 
                            class="btn btn-danger" 
                            id="btn-reset-submission"
                            data-submission-id="<?= (int)$submission['id'] ?>"
                            data-submission-siswa="<?= htmlspecialchars($submission['siswa_nama']) ?>"
                            data-submission-materi="<?= htmlspecialchars($submission['materi_judul']) ?>">
                        <i class="fas fa-redo"></i> Reset Pengumpulan
                    </button>
                    <?php
                endif; ?>

                <a href="<?= url("/e-learning/{$submission['materi_id']}") ?>" 
                   class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Kembali ke Materi
                </a>
            </div>

            <!-- Hidden form untuk reset submission (via JS) -->
            <div id="app"
                 data-submission-id="<?= (int)$submission['id'] ?>"
                 data-submission-siswa="<?= htmlspecialchars($submission['siswa_nama']) ?>"
                 data-csrf-token="<?= $_SESSION['csrf_token'] ?>">
            </div>
        </div>
    </div>
</div>

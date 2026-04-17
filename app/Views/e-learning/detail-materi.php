<?php

/**
 * E-Learning Material Detail
 * Views: /app/Views/e-learning/detail-materi.php
 * Shows material content and student submission form
 */

?>


<div class="container-fluid mt-4">
    <div class="row">
        <!-- Main Content -->
        <div class="col-md-8">
            <div class="card mb-3">
                <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                    <h3 class="mb-0"><?= htmlspecialchars($materi['judul']) ?></h3>
                    <!-- Duplicate button for guru only -->
                    <?php if ($user_role === 'guru' && !empty($kelas_sederajat)) :
                        ?>
                        <button type="button" class="btn btn-sm btn-warning" id="btn-duplikasi-materi" 
                                data-materi-id="<?= (int)$materi['id'] ?>"
                                title="Duplikasi ke kelas sederajat">
                            <i class="fas fa-copy"></i> Duplikasi
                        </button>
                        <?php
                    endif; ?>
                </div>

                <div class="card-body">
                    <div class="mb-3">
                        <small class="text-muted d-block mb-2">
                            <i class="fas fa-user"></i> Guru: <?= htmlspecialchars($materi['guru_nama']) ?> |
                            <i class="fas fa-book"></i> <?= htmlspecialchars($materi['nama_mapel']) ?> |
                            <i class="fas fa-chalkboard"></i> Kelas <?= htmlspecialchars($materi['nama_kelas']) ?>
                        </small>
                        <small class="text-muted d-block">
                            <i class="fas fa-calendar"></i> Dibuat: <?= date('d M Y H:i', strtotime($materi['created_at'])) ?>
                        </small>
                        <?php if ($_SESSION['user']['role'] === 'guru' && !empty($materi['scheduled_publish_date'])) :
                            ?>
                            <small class="text-info d-block">
                                📅 Jadwalkan Publikasi: <strong><?= date('d M Y H:i', strtotime($materi['scheduled_publish_date'])) ?></strong>
                            </small>
                            <?php
                        endif; ?>
                    </div>

                    <div class="alert alert-info py-2 px-3">
                        <strong>Tipe Materi:</strong> <span class="badge bg-info"><?= ucfirst($materi['tipe']) ?></span>
                    </div>

                    <!-- Description -->
                    <div class="mb-4">
                        <h5>Deskripsi</h5>
                        <p><?= nl2br(htmlspecialchars($materi['deskripsi'])) ?></p>
                    </div>

                    <!-- Material Content by Type -->
                    <?php if ($materi['tipe'] === 'dokumen') :
                        ?>
                        <div class="mb-4">
                            <h5>Dokumen</h5>
                            <?php if ($materi['file_path']) :
                                ?>
                                          <a href="<?= htmlspecialchars((string)$materi['file_path'], ENT_QUOTES, 'UTF-8') ?>" 
                                   class="btn btn-primary" target="_blank">
                                    <i class="fas fa-download"></i> Unduh Dokumen
                                </a>
                                <?php
                            else :
                                ?>
                                <div class="alert alert-warning">File dokumen belum tersedia</div>
                                <?php
                            endif; ?>
                        </div>
                        <?php
                    elseif ($materi['tipe'] === 'video') :
                        ?>
                        <div class="mb-4">
                            <h5>Video</h5>
                            <?php if ($materi['video_url']) :
                                ?>
                                <div class="ratio ratio-16x9 mb-3">
                                    <iframe src="<?= htmlspecialchars($materi['video_url']) ?>" 
                                            title="Video Materi" allowfullscreen></iframe>
                                </div>
                                <?php if ($materi['durasi_menit']) :
                                    ?>
                                    <p class="text-muted">
                                        <i class="fas fa-clock"></i> 
                                        Durasi: <?= (int)$materi['durasi_menit'] ?> menit
                                    </p>
                                    <?php
                                endif; ?>
                                <?php
                            else :
                                ?>
                                <div class="alert alert-warning">URL video belum tersedia</div>
                                <?php
                            endif; ?>
                        </div>
                        <?php
                    elseif ($materi['tipe'] === 'kuis') :
                        ?>
                        <div class="mb-4">
                            <h5 class="mb-3">📝 Soal Kuis</h5>
                            
                            <?php if (isset($student_submission) && $student_submission && $_SESSION['user']['role'] === 'siswa') :
                                ?>
                                <!-- Quiz Closed - Submission Already Exists -->
                                <div class="alert alert-warning mb-3">
                                    <i class="fas fa-lock"></i>
                                    <strong>Kuis Tertutup</strong>
                                    <p class="mb-0 mt-2">Anda sudah menyelesaikan kuis ini. Soal tidak dapat diubah lagi.</p>
                                </div>
                                <?php
                            else :
                                ?>
                                <!-- Pass quiz data to JavaScript -->
                                <div id="quiz-container" 
                                     class="mb-3"
                                     data-quiz="<?= htmlspecialchars($materi['konten'], ENT_QUOTES, 'UTF-8') ?>"
                                     data-show-answers="<?= ($_SESSION['user']['role'] === 'guru' ? 'true' : 'false') ?>">
                                    <div class="text-center">
                                        <i class="fas fa-spinner fa-spin"></i> Memuat soal...
                                    </div>
                                </div>
                                <?php
                            endif; ?>
                        </div>
                        <?php
                    elseif ($materi['tipe'] === 'tugas') :
                        ?>
                        <div class="mb-4">
                            <h5>Deskripsi Tugas</h5>
                            <?php if ($materi['konten']) :
                                ?>
                                <?= nl2br(htmlspecialchars($materi['konten'])) ?>
                                <?php
                            endif; ?>
                        </div>
                        <?php
                    endif; ?>

                    <!-- Deadline Warning -->
                    <?php if ($materi['deadline']) :
                        ?>
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle"></i>
                            <strong>Deadline:</strong> <?= date('d M Y H:i', strtotime($materi['deadline'])) ?>
                            <?php
                                $remaining = strtotime($materi['deadline']) - time();
                            if ($remaining > 0) :
                                $days = floor($remaining / 86400);
                                $hours = floor(($remaining % 86400) / 3600);
                                echo "(<strong>{$days} hari {$hours} jam lagi</strong>)";
                            else :
                                echo "<span class='text-danger'>(<strong>SUDAH TERLEWAT</strong>)</span>";
                            endif;
                            ?>
                        </div>
                        <?php
                    endif; ?>
                </div>
            </div>
        </div>

        <!-- Sidebar: Submission Form / Status -->
        <div class="col-md-4">
            <div class="card">
                <div class="card-header bg-secondary text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-clipboard-check"></i> Pengumpulan
                    </h5>
                </div>

                <div class="card-body">
                    <?php if ($_SESSION['user']['role'] === 'siswa') :
                        ?>
                        <?php if (isset($student_submission) && $student_submission) :
                            ?>
                            <!-- Submission Exists -->
                            <div class="alert alert-success mb-3">
                                <div class="mb-3">
                                    <strong class="d-block mb-2">
                                        <i class="fas fa-check-circle"></i> Pengumpulan Sudah Diterima
                                    </strong>
                                    <small class="text-muted d-block">
                                        <i class="fas fa-calendar-alt"></i> 
                                        Dikumpulkan: <strong><?= date('d M Y', strtotime($student_submission['submitted_at'] ?? $student_submission['created_at'])) ?></strong>
                                    </small>
                                    <small class="text-muted d-block">
                                        <i class="fas fa-clock"></i> 
                                        Jam: <strong><?= date('H:i', strtotime($student_submission['submitted_at'] ?? $student_submission['created_at'])) ?></strong>
                                    </small>
                                </div>

                                <div class="mb-3 pb-2 border-bottom">
                                    <span class="badge bg-<?=
                                        $student_submission['status'] === 'graded' ? 'success' : ($student_submission['status'] === 'revise_requested' ? 'warning' : 'secondary')
                                    ?>">
                                        <?php if ($student_submission['status'] === 'graded') :
                                            ?>
                                            <i class="fas fa-star"></i> Sudah Dinilai
                                            <?php
                                        elseif ($student_submission['status'] === 'revise_requested') :
                                            ?>
                                            <i class="fas fa-redo"></i> Perlu Revisi
                                            <?php
                                        else :
                                            ?>
                                            <i class="fas fa-hourglass-half"></i> Menunggu Penilaian
                                            <?php
                                        endif; ?>
                                    </span>
                                </div>

                                <?php if ($student_submission['skor'] !== null) :
                                    ?>
                                    <p class="mb-0">
                                        <strong>Nilai:</strong> 
                                        <span class="h5 text-success"><?= $student_submission['skor'] ?>/100</span>
                                    </p>
                                    <?php
                                endif; ?>
                            </div>

                            <?php if ($student_submission['feedback']) :
                                ?>
                                <div class="alert alert-secondary mb-3">
                                    <strong>Catatan Guru</strong>
                                    <p class="mb-0 mt-2">
                                        <?= nl2br(htmlspecialchars($student_submission['feedback'])) ?>
                                    </p>
                                </div>
                                <?php
                            endif; ?>

                            <div class="d-flex gap-2">
                                          <a href="<?= url('/submission/' . (int)$student_submission['id']) ?>" 
                                   class="btn btn-info btn-sm flex-grow-1">
                                    <i class="fas fa-eye"></i> Lihat Detail
                                </a>
                                <?php if ($student_submission['status'] === 'draft' || $student_submission['status'] === 'revise_requested') :
                                    ?>
                                                <a href="<?= url('/submission/' . (int)$student_submission['id'] . '/edit') ?>" 
                                       class="btn btn-warning btn-sm flex-grow-1">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                    <?php
                                endif; ?>
                            </div>
                            <?php
                        else :
                            ?>
                            <!-- No Submission Yet - Only for Siswa -->
                            <?php if ($_SESSION['user']['role'] === 'siswa') :
                                ?>
                                  <form action="<?= url('/e-learning/' . (int)$materi['id'] . '/submit') ?>" 
                                      method="POST" enctype="multipart/form-data" id="submit-form">
                                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

                                    <?php if (in_array($materi['tipe'], ['dokumen', 'tugas'])) :
                                        $tipePengumpulan = $materi['tipe_pengumpulan'] ?? 'file';
                                        ?>
                                        <?php if ($tipePengumpulan === 'text') : ?>
                                        <div class="mb-3">
                                            <label for="jawaban_text" class="form-label">Jawaban Essay <span class="text-danger">*</span></label>
                                            <textarea class="form-control" id="jawaban_text" name="jawaban_text" rows="6"
                                                      placeholder="Tulis jawaban Anda di sini..." required></textarea>
                                            <small class="text-muted d-block mt-1">Tulis jawaban lengkap Anda</small>
                                        </div>
                                        <?php elseif ($tipePengumpulan === 'link') : ?>
                                        <div class="mb-3">
                                            <label for="jawaban_link" class="form-label">Link Online <span class="text-danger">*</span></label>
                                            <input type="url" class="form-control" id="jawaban_link" name="jawaban_link"
                                                   placeholder="https://docs.google.com/..." required>
                                            <small class="text-muted d-block mt-1">
                                                Contoh: Google Docs, Google Slide, Google Drive. Pastikan setting "Anyone with the link can view".
                                            </small>
                                        </div>
                                        <?php else : ?>
                                        <div class="mb-3">
                                            <label for="file" class="form-label">Upload File <span class="text-danger">*</span></label>
                                            <input type="file" class="form-control" id="file" name="file"
                                                   accept=".pdf,.doc,.docx,.ppt,.pptx" required>
                                            <small class="text-muted d-block mt-1">
                                                Format: PDF, Word, PowerPoint | Maks: 50MB
                                            </small>
                                        </div>
                                        <?php endif; ?>
                                        <?php
                                    elseif ($materi['tipe'] === 'kuis') :
                                        ?>
                                        <div class="alert alert-success small mb-3">
                                            <i class="fas fa-info-circle"></i> Selesaikan soal di atas, lalu submit jawaban Anda di sini
                                        </div>
                                        <?php
                                    elseif ($materi['tipe'] === 'video') :
                                        ?>
                                        <div class="mb-3">
                                            <label for="catatan" class="form-label">Catatan (Opsional)</label>
                                            <textarea class="form-control" id="catatan" name="catatan" rows="3"
                                                      placeholder="Tuliskan catatan atau ringkasan video..."></textarea>
                                        </div>
                                        <?php
                                    endif; ?>

                                    <button type="submit" class="btn btn-success w-100" 
                                            <?= ($materi['deadline'] && strtotime($materi['deadline']) < time()) ? 'disabled' : '' ?>>
                                        <i class="fas fa-paper-plane"></i> Kumpulkan
                                    </button>

                                    <?php if ($materi['deadline'] && strtotime($materi['deadline']) < time()) :
                                        ?>
                                        <div class="alert alert-danger mt-2 mb-0 small">
                                            Waktu pengumpulan telah berakhir
                                        </div>
                                        <?php
                                    endif; ?>
                                </form>
                                <?php
                            endif; ?>
                            <?php
                        endif; ?>
                        <?php
                    elseif ($_SESSION['user']['role'] === 'guru') :
                        ?>
                        <!-- Guru View -->
                        <div class="mb-3">
                                     <a href="<?= url('/e-learning/' . (int)$materi['id'] . '/submissions') ?>" 
                               class="btn btn-primary w-100">
                                <i class="fas fa-list"></i> Lihat Pengumpulan
                            </a>
                        </div>

                        <?php if ($user_role === 'guru' && $materi['guru_user_id'] == $_SESSION['user']['id']) :
                            ?>
                            <div class="d-flex gap-2">
                                          <a href="<?= url('/e-learning/' . (int)$materi['id'] . '/edit') ?>" 
                                   class="btn btn-warning btn-sm flex-grow-1">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                                <button class="btn btn-danger btn-sm" id="btn-delete-materi">
                                    <i class="fas fa-trash"></i> Hapus
                                </button>
                            </div>
                            <?php
                        endif; ?>
                        <?php
                    endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- All JavaScript moved to public/assets/js/modules/e-learning.js -->

<!-- Data container for JS module -->
<div id="app" 
     data-csrf-token="<?= $_SESSION['csrf_token'] ?? '' ?>"
     data-materi-id="<?= (int)$materi['id'] ?>"
     data-materi-judul="<?= htmlspecialchars($materi['judul'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
     data-materi-tipe="<?= htmlspecialchars($materi['tipe'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
     data-tipe-pengumpulan="<?= htmlspecialchars($materi['tipe_pengumpulan'] ?? 'file', ENT_QUOTES, 'UTF-8') ?>"
     data-kelas-sederajat='<?= htmlspecialchars(json_encode($kelas_sederajat ?? []), ENT_QUOTES, 'UTF-8') ?>'>
</div>

<?php

/**
 * E-Learning Submissions List
 * Views: /app/Views/e-learning/submissions-list.php
 * Guru view: List student submissions for grading
 */

?>


<div class="container-fluid mt-4">
    <div class="row">
        <div class="col-md-12">
            <!-- Material Info -->
            <div class="card mb-3">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-book"></i> <?= htmlspecialchars($materi['judul']) ?>
                    </h5>
                </div>
                <div class="card-body py-2">
                    <small class="text-muted">
                        <?= htmlspecialchars($materi['nama_mapel'] ?? '') ?> | 
                        Kelas <?= htmlspecialchars($materi['nama_kelas'] ?? '-') ?> | 
                        Tipe: <span class="badge bg-secondary"><?= ucfirst($materi['tipe']) ?></span>
                    </small>
                </div>
            </div>

            <!-- Submissions Table -->
            <div class="card">
                <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="fas fa-list"></i> Daftar Pengumpulan</h5>
                    <span class="badge bg-light text-dark">
                        Total: <?= count($submissions) ?> | 
                        <span class="badge bg-warning">Pending: <?= $pending_count ?></span>
                    </span>
                </div>

                <div class="card-body">
                    <?php if (empty($submissions)) :
                        ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i> 
                            Belum ada siswa yang mengumpulkan tugas ini.
                        </div>
                        <?php
                    else :
                        ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>#</th>
                                        <th>Nama Siswa</th>
                                        <th>Status</th>
                                        <th>Nilai</th>
                                        <th>Submitted</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $no = 1; foreach ($submissions as $sub) :
                                        ?>
                                        <tr class="<?= $sub['status'] === 'submitted' ? 'table-warning' : '' ?>">
                                            <td><?= $no++ ?></td>
                                            <td>
                                                <strong><?= htmlspecialchars($sub['siswa_nama']) ?></strong>
                                                <br>
                                                <small class="text-muted">NIS: <?= htmlspecialchars($sub['nisn']) ?></small>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?=
                                                    $sub['status'] === 'graded' ? 'success' : ($sub['status'] === 'revise_requested' ? 'warning' : ($sub['status'] === 'submitted' ? 'info' : 'secondary'))
                                                ?>">
                                                    <?php
                                                        $status_text = [
                                                            'draft' => '📝 Draft',
                                                            'submitted' => '📤 Submitted',
                                                            'graded' => '✅ Dinilai',
                                                            'revise_requested' => '🔄 Revisi'
                                                        ];
                                                        echo $status_text[$sub['status']] ?? $sub['status'];
                                                        ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ($sub['skor'] !== null) :
                                                    ?>
                                                    <span class="h6 mb-0"><?= $sub['skor'] ?>/100</span>
                                                    <?php
                                                else :
                                                    ?>
                                                    <span class="text-muted">-</span>
                                                    <?php
                                                endif; ?>
                                            </td>
                                            <td>
                                                <small class="text-muted">
                                                    <?php if ($sub['submitted_at']) :
                                                        ?>
                                                        <?= date('d M Y H:i', strtotime($sub['submitted_at'])) ?>
                                                        <?php
                                                    elseif ($sub['status'] === 'draft') :
                                                        ?>
                                                        <em>Belum Disubmit</em>
                                                        <?php
                                                    else :
                                                        ?>
                                                        -
                                                        <?php
                                                    endif; ?>
                                                </small>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                                     <a href="<?= url('/submission/' . (int)$sub['id']) ?>" 
                                                       class="btn btn-info" title="Lihat">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    <?php if ($sub['status'] === 'submitted') :
                                                        ?>
                                                                          <a href="<?= url('/submission/' . (int)$sub['id'] . '/grade') ?>" 
                                                           class="btn btn-warning" title="Beri Nilai">
                                                            <i class="fas fa-star"></i>
                                                        </a>
                                                        <?php
                                                    endif; ?>
                                                    
                                                    <!-- Reset button for guru -->
                                                    <button type="button" 
                                                            class="btn btn-danger btn-reset-submission"
                                                            data-submission-id="<?= (int)$sub['id'] ?>"
                                                            data-submission-siswa="<?= htmlspecialchars($sub['siswa_nama']) ?>"
                                                            data-submission-materi="<?= htmlspecialchars($materi['judul']) ?>"
                                                            title="Reset Pengumpulan">
                                                        <i class="fas fa-redo"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php
                                    endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Summary Stats -->
                        <hr>
                        <div class="row text-center">
                            <div class="col-md-3">
                                <h6 class="text-muted">Total Pengumpulan</h6>
                                <h4><?= count($submissions) ?></h4>
                            </div>
                            <div class="col-md-3">
                                <h6 class="text-muted">Sudah Dinilai</h6>
                                <h4 class="text-success">
                                    <?= count(array_filter($submissions, fn($s) => $s['status'] === 'graded')) ?>
                                </h4>
                            </div>
                            <div class="col-md-3">
                                <h6 class="text-muted">Menunggu Nilai</h6>
                                <h4 class="text-warning"><?= $pending_count ?></h4>
                            </div>
                            <div class="col-md-3">
                                <h6 class="text-muted">Nilai Rata-rata</h6>
                                <h4>
                                    <?php
                                        $graded = array_filter($submissions, fn($s) => $s['skor'] !== null);
                                    $avg = count($graded) > 0 ? round(array_sum(array_column($graded, 'skor')) / count($graded), 2) : 0;
                                    echo $avg;
                                    ?>
                                </h4>
                            </div>
                        </div>
                        <?php
                    endif; ?>
                </div>
            </div>

            <div class="mt-3">
                <a href="<?= url('/e-learning/' . (int)$materi['id']) ?>" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Kembali ke Materi
                </a>
            </div>
        </div>
    </div>
</div>

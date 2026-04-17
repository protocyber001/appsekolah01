<?php

/**
 * E-Learning Student Grades
 * Views: /app/Views/e-learning/student-grades.php
 * Display student's grades across all subjects and materials
 */

?>


<div class="container-fluid mt-4">
    <div class="row">
        <div class="col-md-12">
            <!-- Summary Cards -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <h6 class="text-muted mb-2">Total Matapelajaran</h6>
                            <h3 class="text-primary"><?= count($gradebook) ?></h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <h6 class="text-muted mb-2">Total Pengumpulan</h6>
                            <h3 class="text-info"><?= count($submissions) ?></h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <h6 class="text-muted mb-2">Sudah Dinilai</h6>
                            <h3 class="text-success">
                                <?= count(array_filter($submissions, fn($s) => $s['skor'] !== null)) ?>
                            </h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <h6 class="text-muted mb-2">Rata-rata Nilai</h6>
                            <h3 class="text-warning">
                                <?php
                                    $graded = array_filter($submissions, fn($s) => $s['skor'] !== null);
                                $avg = count($graded) > 0 ? round(array_sum(array_column($graded, 'skor')) / count($graded), 2) : 0;
                                echo $avg;
                                ?>
                            </h3>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Gradebook by Subject -->
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="fas fa-book"></i> Nilai per Matapelajaran</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($gradebook)) :
                        ?>
                        <div class="alert alert-info">
                            Belum ada nilai untuk matapelajaran apapun.
                        </div>
                        <?php
                    else :
                        ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>Matapelajaran</th>
                                        <th>Rata-rata Tugas</th>
                                        <th>Rata-rata Kuis</th>
                                        <th>Rata-rata Video</th>
                                        <th>Nilai Akhir</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($gradebook as $grade) :
                                        ?>
                                        <tr>
                                            <td>
                                                <strong><?= htmlspecialchars($grade['mapel_nama']) ?></strong>
                                            </td>
                                            <td>
                                                <?php if ($grade['rata_rata_tugas'] !== null) :
                                                    ?>
                                                    <span class="badge bg-info">
                                                        <?= round($grade['rata_rata_tugas'], 2) ?>
                                                    </span>
                                                    <?php
                                                else :
                                                    ?>
                                                    <span class="text-muted">-</span>
                                                    <?php
                                                endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($grade['rata_rata_kuis'] !== null) :
                                                    ?>
                                                    <span class="badge bg-success">
                                                        <?= round($grade['rata_rata_kuis'], 2) ?>
                                                    </span>
                                                    <?php
                                                else :
                                                    ?>
                                                    <span class="text-muted">-</span>
                                                    <?php
                                                endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($grade['rata_rata_video'] !== null) :
                                                    ?>
                                                    <span class="badge bg-warning text-dark">
                                                        <?= round($grade['rata_rata_video'], 2) ?>
                                                    </span>
                                                    <?php
                                                else :
                                                    ?>
                                                    <span class="text-muted">-</span>
                                                    <?php
                                                endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($grade['nilai_akhir'] !== null) :
                                                    ?>
                                                    <h6 class="mb-0">
                                                        <strong class="text-primary">
                                                            <?= round($grade['nilai_akhir'], 2) ?>
                                                        </strong>
                                                    </h6>
                                                    <?php
                                                else :
                                                    ?>
                                                    <span class="text-muted">-</span>
                                                    <?php
                                                endif; ?>
                                            </td>
                                        </tr>
                                        <?php
                                    endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php
                    endif; ?>
                </div>
            </div>

            <!-- Recent Submissions -->
            <div class="card">
                <div class="card-header bg-secondary text-white">
                    <h5 class="mb-0"><i class="fas fa-history"></i> Pengumpulan Terbaru</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($submissions)) :
                        ?>
                        <div class="alert alert-info">
                            Anda belum mengumpulkan apapun.
                        </div>
                        <?php
                    else :
                        ?>
                        <div class="list-group">
                            <?php
                                // Sort by submitted_at descending
                                usort($submissions, function ($a, $b) {

                                    $aTime = strtotime($a['submitted_at'] ?? $a['created_at'] ?? '0');
                                    $bTime = strtotime($b['submitted_at'] ?? $b['created_at'] ?? '0');
                                    return $bTime <=> $aTime;
                                });
                            ?>
                            <?php foreach (array_slice($submissions, 0, 20) as $sub) :
                                ?>
                                          <a href="<?= url('/submission/' . (int)$sub['id']) ?>" 
                                   class="list-group-item list-group-item-action">
                                    <div class="d-flex w-100 justify-content-between">
                                        <h6 class="mb-1">
                                            <?= htmlspecialchars($sub['materi_judul']) ?>
                                        </h6>
                                        <small>
                                            <span class="badge bg-<?=
                                                $sub['status'] === 'graded' ? 'success' : ($sub['status'] === 'revise_requested' ? 'warning' : ($sub['status'] === 'submitted' ? 'info' : 'secondary'))
                                            ?>">
                                                <?= ucfirst($sub['status']) ?>
                                            </span>
                                        </small>
                                    </div>
                                    <p class="mb-1 small">
                                        <strong><?= htmlspecialchars($sub['mapel_nama']) ?></strong> | 
                                        <?= htmlspecialchars($sub['guru_nama']) ?>
                                    </p>
                                    <small class="text-muted">
                                        <?php if ($sub['submitted_at']) :
                                            ?>
                                            Submitted: <?= date('d M Y H:i', strtotime($sub['submitted_at'])) ?>
                                            <?php
                                        else :
                                            ?>
                                            Draft: <?= date('d M Y H:i', strtotime($sub['created_at'])) ?>
                                            <?php
                                        endif; ?>
                                        
                                        <?php if ($sub['skor'] !== null) :
                                            ?>
                                            | <strong class="text-primary">Nilai: <?= $sub['skor'] ?></strong>
                                            <?php
                                        endif; ?>
                                    </small>
                                </a>
                                <?php
                            endforeach; ?>
                        </div>

                        <?php if (count($submissions) > 20) :
                            ?>
                            <div class="mt-3 text-center">
                                <small class="text-muted">
                                    Menampilkan 20 dari <?= count($submissions) ?> pengumpulan
                                </small>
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

<?= view('layouts/footer') ?>

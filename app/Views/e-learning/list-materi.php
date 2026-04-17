<?php

/**
 * E-Learning Material List
 * Views: /app/Views/e-learning/list-materi.php
 * Role: Guru (own materials) & Siswa (materials for their class)
 */

?>


<div class="container-fluid mt-4">
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <h4 class="mb-0"><i class="fas fa-book"></i> <?= htmlspecialchars($title) ?></h4>
                        <?php if ($user_role === 'guru') :
                            ?>
                            <a href="<?= url('/e-learning/create') ?>" class="btn btn-success btn-sm">
                                <i class="fas fa-plus"></i> Materi Baru
                            </a>
                            <?php
                        endif; ?>
                    </div>
                </div>

                <div class="card-body">
                    <?php if (empty($materi)) :
                        ?>
                        <div class="alert alert-info" role="alert">
                            <i class="fas fa-info-circle"></i> 
                            <?php if ($user_role === 'guru') :
                                ?>
                                Anda belum membuat materi apapun. 
                                <a href="<?= url('/e-learning/create') ?>">Buat materi sekarang</a>
                                <?php
                            else :
                                ?>
                                Belum ada materi untuk kelas Anda.
                                <?php
                            endif; ?>
                        </div>
                        <?php
                    else :
                        ?>
                        <div class="row" id="materi-container">
                            <?php foreach ($materi as $materi_item) :
                                ?>
                                <div class="col-md-6 col-lg-4 mb-3">
                                    <div class="card h-100 material-card" data-materi-id="<?= $materi_item['id'] ?>">
                                        <div class="card-header bg-light">
                                            <div class="d-flex justify-content-between align-items-start">
                                                <div>
                                                    <h5 class="card-title mb-1">
                                                        <?= htmlspecialchars(substr($materi_item['judul'], 0, 50)) ?>
                                                        <?php if (strlen($materi_item['judul']) > 50) :
                                                            ?>...<?php
                                                        endif; ?>
                                                    </h5>
                                                    <small class="text-muted">
                                                        <i class="fas fa-user"></i> <?= htmlspecialchars($materi_item['guru_nama']) ?>
                                                    </small>
                                                </div>
                                                <span class="badge bg-info">
                                                    <?php
                                                        $tipe_icons = [
                                                            'dokumen' => '📄',
                                                            'video' => '🎬',
                                                            'kuis' => '✅',
                                                            'tugas' => '📝'
                                                        ];
                                                        echo $tipe_icons[$materi_item['tipe']] ?? '📌';
                                                        ?>
                                                    <?= ucfirst($materi_item['tipe']) ?>
                                                </span>
                                            </div>
                                        </div>

                                        <div class="card-body">
                                            <p class="card-text text-muted small">
                                                <strong><?= htmlspecialchars($materi_item['nama_mapel'] ?? '') ?></strong>
                                                <br>Kelas <?= htmlspecialchars($materi_item['nama_kelas'] ?? '-') ?>
                                            </p>

                                            <p class="card-text" style="min-height: 50px;">
                                                <?= htmlspecialchars(substr($materi_item['deskripsi'], 0, 80)) ?>
                                                <?php if (strlen($materi_item['deskripsi']) > 80) :
                                                    ?>...<?php
                                                endif; ?>
                                            </p>

                                            <?php if ($materi_item['deadline']) :
                                                ?>
                                                <div class="alert alert-warning py-2 px-3 mb-2 small">
                                                    <i class="fas fa-calendar"></i>
                                                    Deadline: 
                                                    <strong><?= date('d M Y H:i', strtotime($materi_item['deadline'])) ?></strong>
                                                    <?php
                                                        $remaining = strtotime($materi_item['deadline']) - time();
                                                    if ($remaining > 0) :
                                                        $days = floor($remaining / 86400);
                                                        echo " ({$days} hari)";
                                                    else :
                                                        echo " <span class='text-danger'>(Sudah terlewat)</span>";
                                                    endif;
                                                    ?>
                                                </div>
                                                <?php
                                            endif; ?>

                                            <?php if ($user_role === 'siswa' && isset($materi_item['submission'])) :
                                                ?>
                                                <div class="badge bg-success">
                                                    Status: <?= ucfirst($materi_item['submission']['status']) ?>
                                                </div>
                                                <?php
                                            endif; ?>
                                        </div>

                                        <div class="card-footer bg-light">
                                            <div class="d-flex gap-2 flex-wrap">
                                                                <a href="<?= url('/e-learning/' . (int)$materi_item['id']) ?>" 
                                                   class="btn btn-primary btn-sm flex-grow-1">
                                                    <i class="fas fa-eye"></i> Lihat
                                                </a>

                                                <?php if ($user_role === 'guru') :
                                                    ?>
                                                                     <a href="<?= url('/e-learning/' . (int)$materi_item['id'] . '/edit') ?>" 
                                                       class="btn btn-warning btn-sm">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <button class="btn btn-info btn-sm btn-duplikat" 
                                                            data-materi-id="<?= $materi_item['id'] ?>"
                                                            data-materi-title="<?= htmlspecialchars($materi_item['judul']) ?>"
                                                            title="Duplikasi ke kelas lain">
                                                        <i class="fas fa-copy"></i>
                                                    </button>
                                                    <button class="btn btn-danger btn-sm btn-hapus-materi"
                                                            data-materi-id="<?= $materi_item['id'] ?>"
                                                            data-materi-nama="<?= htmlspecialchars($materi_item['judul'], ENT_QUOTES) ?>">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                    <?php
                                                endif; ?>

                                                <?php if ($user_role === 'guru') :
                                                    ?>
                                                                     <a href="<?= url('/e-learning/' . (int)$materi_item['id'] . '/submissions') ?>" 
                                                       class="btn btn-info btn-sm">
                                                        <i class="fas fa-list"></i> 
                                                        (<?= $materi_item['submission_count'] ?? 0 ?>)
                                                    </a>
                                                    <?php
                                                endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <?php
                            endforeach; ?>
                        </div>
                        <?php
                    endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Duplikasi Materi ke Kelas Lain -->
<div class="modal fade" id="modalDuplikatMateri" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title">
                    <i class="fas fa-copy"></i> Duplikasi Materi
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted">
                    Materi akan diduplikasi ke kelas yang dipilih dengan semua konten yang sama.
                </p>
                
                <div class="mb-3">
                    <label for="duplikat-kelas-id" class="form-label">Pilih Kelas Tujuan <span class="text-danger">*</span></label>
                    <select class="form-select" id="duplikat-kelas-id" required>
                        <option value="">-- Pilih Kelas --</option>
                        <?php foreach ($kelas_list ?? [] as $kelas) :
                            ?>
                            <option value="<?= $kelas['id'] ?>">
                                <?= htmlspecialchars($kelas['nama_kelas']) ?> (Tingkat <?= htmlspecialchars($kelas['tingkat']) ?>)
                            </option>
                            <?php
                        endforeach; ?>
                    </select>
                    <small class="form-text text-muted d-block mt-2">
                        Hanya kelas yang Anda ajar yang ditampilkan di sini.
                    </small>
                </div>

                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="duplikat-include-deadline" checked>
                    <label class="form-check-label" for="duplikat-include-deadline">
                        Salin deadline asli
                    </label>
                    <small class="form-text text-muted d-block">
                        Uncheck jika ingin deadline berbeda untuk kelas tujuan
                    </small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-info" id="btn-duplikat-confirm">
                    <i class="fas fa-check"></i> Duplikasi
                </button>
            </div>
        </div>
    </div>
</div>

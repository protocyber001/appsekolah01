<?php

/**
 * ───────────────────────────────────────────────────────────────────────────
 * View: mapel/edit.php – Form Edit Mata Pelajaran
 * ───────────────────────────────────────────────────────────────────────────
 * Hanya admin yang boleh akses.
 * Tampilkan warning jika mapel digunakan di jadwal.
 * ───────────────────────────────────────────────────────────────────────────
*/

require_once __DIR__ . '/../layouts/header.php';
$isUsed = ($usageCount ?? 0) > 0;
?>

<div class="page-header">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div class="flex-grow-1">
            <h1 class="page-title mb-2">✏️ <?= htmlspecialchars($title) ?></h1>
        </div>
        <a href="<?= url('/mapel') ?>" class="btn btn-outline-secondary ms-2">
            ← Kembali
        </a>
    </div>
</div>

<div class="row">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-body">
                <!-- Warnings -->
                <?php if ($isUsed) :
                    ?>
                <div class="alert alert-info d-flex align-items-start" role="alert">
                    <i class="bi bi-info-circle-fill me-2 mt-1"></i>
                    <div>
                        <strong>Informasi:</strong> Mata pelajaran ini digunakan di 
                        <strong><?= $usageCount ?> jadwal</strong>. 
                        Perubahan data akan mempengaruhi jadwal yang ada.
                    </div>
                </div>
                    <?php
                endif; ?>
                
                <form data-action="<?= url('/mapel/' . $mapel['id'] . '/edit') ?>" 
                      id="form-mapel">
                    
                    <!-- CSRF Token -->
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                    
                    <div class="row g-3">
                        <!-- Kode Mapel -->
                        <div class="col-lg-4">
                            <label for="kode" class="form-label">
                                Kode Mata Pelajaran <span class="text-danger">*</span>
                            </label>
                            <input type="text" 
                                   class="form-control text-uppercase" 
                                   id="kode" 
                                   name="kode" 
                                   value="<?= htmlspecialchars($mapel['kode']) ?>"
                                   maxlength="10"
                                   required>
                            <small class="form-text text-muted">
                                Maksimal 10 karakter. Contoh: MTK, IND, IPA
                            </small>
                        </div>

                        <!-- Nama Mapel -->
                        <div class="col-lg-8">
                            <label for="nama" class="form-label">
                                Nama Mata Pelajaran <span class="text-danger">*</span>
                            </label>
                            <input type="text" 
                                   class="form-control" 
                                   id="nama" 
                                   name="nama" 
                                   value="<?= htmlspecialchars($mapel['nama']) ?>"
                                   maxlength="100"
                                   required>
                        </div>

                        <!-- Deskripsi -->
                        <div class="col-12">
                            <label for="deskripsi" class="form-label">
                                Deskripsi
                            </label>
                            <textarea class="form-control" 
                                      id="deskripsi" 
                                      name="deskripsi" 
                                      rows="3"
                                      maxlength="500"><?= htmlspecialchars($mapel['deskripsi'] ?? '') ?></textarea>
                            <small class="form-text text-muted">Maksimal 500 karakter</small>
                        </div>

                        <!-- Status Aktif -->
                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input class="form-check-input" 
                                       type="checkbox" 
                                       id="is_active" 
                                       name="is_active"
                                       <?= $mapel['is_active'] ? 'checked' : '' ?>>
                                <label class="form-check-label" for="is_active">
                                    Aktif (mata pelajaran dapat digunakan di jadwal)
                                </label>
                            </div>
                            <?php if ($isUsed && $mapel['is_active']) :
                                ?>
                            <small class="form-text text-warning">
                                ⚠️ Menonaktifkan mata pelajaran ini akan menyembunyikannya dari dropdown jadwal baru, 
                                tetapi tidak akan menghapus jadwal yang sudah ada.
                            </small>
                                <?php
                            endif; ?>
                        </div>
                        
                        <!-- Guru Pengampu -->
                        <div class="col-12">
                            <label class="form-label fw-semibold">
                                👨‍🏫 Guru Pengampu
                            </label>
                            <div class="border rounded p-3">
                                <?php if (empty($allGuru)) :
                                    ?>
                                    <small class="text-muted">
                                        Belum ada guru terdaftar
                                    </small>
                                    <?php
                                else :
                                    ?>
                                    <?php foreach ($allGuru as $g) :
                                        ?>
                                    <div class="form-check mb-2">
                                        <input class="form-check-input"
                                               type="checkbox"
                                               name="guru_ids[]"
                                               value="<?= (int)$g['id'] ?>"
                                               id="guru_<?= (int)$g['id'] ?>"
                                               <?= in_array($g['id'], $pengampuIds ?? []) ? 'checked' : '' ?>>
                                        <label class="form-check-label d-flex align-items-center gap-2"
                                               for="guru_<?= (int)$g['id'] ?>">
                                            <span><?= htmlspecialchars($g['nama_lengkap']) ?></span>
                                            <?php if (!empty($g['mapel_lain'])) :
                                                ?>
                                            <div class="d-flex gap-1 flex-wrap">
                                                <?php foreach ($g['mapel_lain'] as $m) :
                                                    ?>
                                                <span class="badge bg-light text-dark border"
                                                      title="<?= htmlspecialchars($m['nama']) ?>">
                                                    <?= htmlspecialchars($m['kode']) ?>
                                                </span>
                                                    <?php
                                                endforeach; ?>
                                            </div>
                                                <?php
                                            else :
                                                ?>
                                            <small class="text-muted">belum mengampu mapel</small>
                                                <?php
                                            endif; ?>
                                        </label>
                                    </div>
                                        <?php
                                    endforeach; ?>
                                    <?php
                                endif; ?>
                            </div>
                            <small class="text-muted">
                                Opsional –” bisa diatur nanti via Data Guru
                            </small>
                        </div>
                    </div>

                    <!-- Tombol Aksi -->
                    <div class="mt-4 pt-3 border-top d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            💾 Simpan Perubahan
                        </button>
                        <a href="<?= url('/mapel') ?>" class="btn btn-outline-secondary">
                            Batal
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Info Panel -->
    <div class="col-lg-4">
        <div class="card bg-light">
            <div class="card-body">
                <h6 class="card-title">ℹ️ Informasi</h6>
                <ul class="small mb-0">
                    <li class="mb-2">
                        <strong>Kode:</strong> <?= htmlspecialchars($mapel['kode']) ?>
                    </li>
                    <li class="mb-2">
                        <strong>Status:</strong> 
                        <?php if ($mapel['is_active']) :
                            ?>
                            <span class="badge bg-success">Aktif</span>
                            <?php
                        else :
                            ?>
                            <span class="badge bg-secondary">Nonaktif</span>
                            <?php
                        endif; ?>
                    </li>
                    <?php if ($isUsed) :
                        ?>
                    <li class="mb-2">
                        <strong>Digunakan di:</strong> 
                        <span class="badge bg-info"><?= $usageCount ?> jadwal</span>
                    </li>
                        <?php
                    endif; ?>
                    <li class="mb-2">
                        <strong>Dibuat:</strong> 
                        <?= date('d/m/Y H:i', strtotime($mapel['created_at'])) ?>
                    </li>
                    <?php if (!empty($mapel['updated_at'])) :
                        ?>
                    <li>
                        <strong>Update Terakhir:</strong> 
                        <?= date('d/m/Y H:i', strtotime($mapel['updated_at'])) ?>
                    </li>
                        <?php
                    endif; ?>
                </ul>
            </div>
        </div>
        
        <?php if ($isUsed) :
            ?>
        <div class="card bg-warning bg-opacity-10 border-warning mt-3">
            <div class="card-body">
                <h6 class="card-title text-warning">⚠️ Peringatan</h6>
                <p class="small mb-0">
                    Mata pelajaran ini sedang digunakan di <?= $usageCount ?> jadwal. 
                    Hapus tidak diizinkan. Anda hanya dapat menonaktifkannya.
                </p>
            </div>
        </div>
            <?php
        endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>


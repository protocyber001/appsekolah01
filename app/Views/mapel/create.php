<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * View: mapel/create.php — Form Tambah Mata Pelajaran
 * ═══════════════════════════════════════════════════════════════════════════
 * Hanya admin yang boleh akses.
 * Kode otomatis uppercase, status default aktif.
 * ═══════════════════════════════════════════════════════════════════════════
*/

require_once __DIR__ . '/../layouts/header.php';
?>

<div class="page-header">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div class="flex-grow-1">
            <h1 class="page-title mb-2">📚 <?= htmlspecialchars($title) ?></h1>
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
                <form data-action="<?= url('/mapel/tambah') ?>" 
                      id="form-mapel">
                    
                    <!-- CSRF Token -->
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                    
                    <div class="row g-3">
                        <!-- Kode Mapel -->
                        <div class="col-lg-3">
                            <label for="kode" class="form-label">
                                Kode Mata Pelajaran <span class="text-danger">*</span>
                            </label>
                            <input type="text" 
                                   class="form-control text-uppercase" 
                                   id="kode" 
                                   name="kode" 
                                   maxlength="10"
                                   placeholder="MTK"
                                   required>
                            <small class="form-text text-muted">
                                Maksimal 10 karakter. Contoh: MTK, IND, IPA
                            </small>
                        </div>

                        <!-- Nama Mapel -->
                        <div class="col-lg-9">
                            <label for="nama" class="form-label">
                                Nama Mata Pelajaran <span class="text-danger">*</span>
                            </label>
                            <input type="text" 
                                   class="form-control" 
                                   id="nama" 
                                   name="nama" 
                                   maxlength="100"
                                   placeholder="Matematika"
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
                                      maxlength="500"
                                      placeholder="Deskripsi singkat tentang mata pelajaran (opsional)"></textarea>
                            <small class="form-text text-muted">Maksimal 500 karakter</small>
                        </div>

                        <!-- Status Aktif -->
                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input class="form-check-input" 
                                       type="checkbox" 
                                       id="is_active" 
                                       name="is_active"
                                       checked>
                                <label class="form-check-label" for="is_active">
                                    Aktif (mata pelajaran dapat digunakan di jadwal)
                                </label>
                            </div>
                        </div>

                        <!-- Guru Pengampu -->
                        <div class="col-12">
                            <label class="form-label fw-semibold">
                                👨‍🏫 Guru Pengampu
                            </label>
                            <div class="border rounded p-3">
                                <?php if (empty($guru)) :
                                    ?>
                                    <small class="text-muted">
                                        Belum ada guru terdaftar
                                    </small>
                                    <?php
                                else :
                                    ?>
                                    <?php foreach ($guru as $g) :
                                        ?>
                                    <div class="form-check mb-2">
                                        <input class="form-check-input"
                                               type="checkbox"
                                               name="guru_ids[]"
                                               value="<?= (int)$g['id'] ?>"
                                               id="guru_<?= (int)$g['id'] ?>">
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
                                Opsional — bisa diatur nanti via Data Guru
                            </small>
                        </div>
                    </div>

                    <!-- Tombol Aksi -->
                    <div class="mt-4 pt-3 border-top d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            💾 Simpan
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
                <h6 class="card-title">ℹï¸ Informasi</h6>
                <ul class="small mb-0">
                    <li class="mb-2">
                        <strong>Kode Mata Pelajaran:</strong> Gunakan singkatan yang mudah diingat (maksimal 10 karakter).
                    </li>
                    <li class="mb-2">
                        <strong>Nama:</strong> Nama lengkap mata pelajaran yang akan ditampilkan di jadwal.
                    </li>
                    <li class="mb-2">
                        <strong>Status:</strong> Hanya mata pelajaran yang aktif yang dapat digunakan saat membuat jadwal baru.
                    </li>
                    <li>
                        <strong>Deskripsi:</strong> Informasi tambahan tentang mata pelajaran (opsional).
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>


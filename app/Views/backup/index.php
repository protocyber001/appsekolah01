<?php
/**
 * View: Backup Data Aplikasi (Admin)
 * Path: app/Views/backup/index.php
 */
?>

<div class="container-fluid mt-4">
    <div class="row mb-4">
        <div class="col-12">
            <h3 class="page-title">
                <i class="fas fa-database"></i> Backup Data Aplikasi
            </h3>
            <p class="text-muted small mb-0">
                Dump <code>.sql</code> (struktur + data) tabel aplikasi yang dikelompokkan per modul.
                File disimpan di <code>storage/backup/</code> (di luar folder publik) dan hanya
                dapat diunduh melalui halaman ini. Data siswa mencakup kolom <code>qr_token</code>
                (kartu QR absensi), sehingga QR absensi ikut ter-backup.
            </p>
        </div>
    </div>

    <div class="row">
        <!-- Export Database -->
        <div class="col-lg-7">
            <form method="post" action="<?= url('/backup/database'); ?>">
                <input type="hidden" name="csrf_token"
                       value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? ''); ?>">

                <?php foreach ($groups as $group): ?>
                    <?php $existingCount = 0; ?>
                    <?php foreach (($group['tables'] ?? []) as $t): ?>
                        <?php if (!empty($t['exists'])): ?>
                            <?php $existingCount++; ?>
                        <?php endif; ?>
                    <?php endforeach; ?>

                    <div class="card mb-3">
                        <div class="card-header bg-white d-flex justify-content-between align-items-center">
                            <strong>
                                <i class="fas fa-layer-group me-1"></i>
                                <?= htmlspecialchars($group['label'] ?? ''); ?>
                            </strong>
                            <label class="mb-0 small">
                                <input type="checkbox" class="backup-group-check"
                                       name="groups[]" value="<?= htmlspecialchars($group['key'] ?? ''); ?>"
                                       <?= $existingCount > 0 ? 'checked' : 'disabled'; ?>>
                                Pilih grup
                            </label>
                        </div>
                        <div class="card-body py-2">
                            <div class="table-responsive">
                                <table class="table table-sm table-borderless mb-0 small">
                                    <tbody>
                                        <?php foreach (($group['tables'] ?? []) as $t): ?>
                                            <tr>
                                                <td style="width:45%">
                                                    <?php if (!empty($t['exists'])): ?>
                                                        <code><?= htmlspecialchars($t['name']); ?></code>
                                                    <?php else: ?>
                                                        <code class="text-muted"
                                                              style="text-decoration: line-through;"><?= htmlspecialchars($t['name']); ?></code>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-muted">
                                                    <?php if (!empty($t['exists'])): ?>
                                                        <?= number_format((float) ($t['rows'] ?? 0), 0, ',', '.'); ?> baris
                                                    <?php else: ?>
                                                        (tabel tidak ada di database &mdash; dilewati)
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>

                <div class="card mb-3 border-primary">
                    <div class="card-body">
                        <button type="submit" name="output" value="save" class="btn btn-primary">
                            <i class="fas fa-save me-1"></i> Backup Grup Terpilih (Simpan ke Server)
                        </button>
                        <button type="submit" name="output" value="download" class="btn btn-outline-primary">
                            <i class="fas fa-download me-1"></i> Download Langsung
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Backup File Upload -->
        <div class="col-lg-5">
            <div class="card mb-3">
                <div class="card-header bg-white">
                    <strong><i class="fas fa-file-zipper me-1"></i> Backup File Upload</strong>
                </div>
                <div class="card-body">
                    <p class="small text-muted mb-2">
                        Arsip <code>.zip</code> berisi file fisik yang diupload pengguna
                        (QR code, submission e-learning, media pengumuman, berkas, dsb).
                        Folder <code>backup</code>, <code>logs</code>, <code>phpstan</code> tidak disertakan.
                    </p>
                    <?php if (empty($uploadDirs)): ?>
                        <p class="small text-danger mb-2">Tidak ada folder upload ditemukan di storage/.</p>
                    <?php endif; ?>
                    <form method="post" action="<?= url('/backup/files'); ?>">
                        <input type="hidden" name="csrf_token"
                               value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? ''); ?>">
                        <div class="mb-3" style="max-height:220px;overflow-y:auto;">
                            <?php foreach ($uploadDirs as $dir): ?>
                                <div class="form-check small">
                                    <input class="form-check-input" type="checkbox"
                                           name="dirs[]" id="dir-<?= htmlspecialchars($dir['name']); ?>"
                                           value="<?= htmlspecialchars($dir['name']); ?>" checked>
                                    <label class="form-check-label" for="dir-<?= htmlspecialchars($dir['name']); ?>">
                                        <code>storage/<?= htmlspecialchars($dir['name']); ?>/</code>
                                        <span class="text-muted">
                                            &mdash; <?= number_format((float) ($dir['files'] ?? 0), 0, ',', '.'); ?> file
                                            (<?= htmlspecialchars($dir['size']); ?>)
                                        </span>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <button type="submit" name="output" value="save" class="btn btn-primary"
                                <?= empty($uploadDirs) ? 'disabled' : ''; ?>>
                            <i class="fas fa-save me-1"></i> Zip ke Server
                        </button>
                        <button type="submit" name="output" value="download" class="btn btn-outline-primary"
                                <?= empty($uploadDirs) ? 'disabled' : ''; ?>>
                            <i class="fas fa-download me-1"></i> Download Langsung
                        </button>
                    </form>
                </div>
            </div>

            <div class="card mb-3">
            <div class="card mb-3">
                <div class="card-header bg-white">
                    <strong><i class="fas fa-folder-open me-1"></i> File Backup Aplikasi Tersimpan</strong>
                    <span class="badge bg-secondary ms-1"><?= count($files); ?></span>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($files)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-inbox fa-2x text-muted mb-2"></i>
                            <p class="text-muted mb-0">Belum ada file backup</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover table-sm mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Nama File</th>
                                        <th width="12%">Ukuran</th>
                                        <th width="19%">Dibuat</th>
                                        <th width="16%" class="text-end">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($files as $file): ?>
                                        <tr>
                                            <td class="small text-break"><?= htmlspecialchars($file['name']); ?></td>
                                            <td class="small"><?= htmlspecialchars($file['size']); ?></td>
                                            <td class="small"><?= htmlspecialchars($file['date']); ?></td>
                                            <td class="text-end text-nowrap">
                                                <a href="<?= url('/backup/download/' . rawurlencode($file['name'])); ?>"
                                                   class="btn btn-sm btn-outline-primary" title="Download">
                                                    <i class="fas fa-download"></i>
                                                </a>
                                                <form method="post"
                                                      action="<?= url('/backup/' . rawurlencode($file['name']) . '/hapus'); ?>"
                                                      class="d-inline"
                                                      onsubmit="return confirm('Hapus file backup ini?');">
                                                    <input type="hidden" name="csrf_token"
                                                           value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? ''); ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger"
                                                            title="Hapus">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card">
                <div class="card-body small text-muted">
                    <strong><i class="fas fa-circle-info me-1"></i> Catatan</strong>
                    <ul class="mb-0 mt-2 ps-3">
                        <li>Backup PPDB (pendaftar, seleksi, berkas) ada di menu
                            <em>PPDB &rarr; Manajemen PPDB &rarr; Backup</em>.</li>
                        <li>Restore: impor file <code>.sql</code> via phpMyAdmin/CLI MySQL.
                            Dump berisi <code>DROP TABLE IF EXISTS</code> untuk tabel terkait.</li>
                        <li>Simpan salinan file backup di lokasi terpisah (cloud/eksternal)
                            secara berkala.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

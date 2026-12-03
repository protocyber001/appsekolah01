<?php
/**
 * View: Backup Data PPDB (Admin)
 * Path: app/Views/admin/ppdb/backup.php
 */
?>

<div class="container-fluid mt-4">
    <?php include APP_PATH . '/Views/partials/ppdb_admin_nav.php'; ?>

    <div class="row mb-4">
        <div class="col-12">
            <h3 class="page-title">
                <i class="fas fa-box-archive"></i> Backup Data PPDB
            </h3>
            <p class="text-muted small mb-0">
                File backup disimpan di <code>storage/backup/</code> (di luar folder publik)
                dan hanya dapat diunduh melalui halaman ini.
            </p>
        </div>
    </div>

    <div class="row">
        <!-- Export Database -->
        <div class="col-lg-6">
            <div class="card mb-4">
                <div class="card-header bg-white">
                    <strong><i class="fas fa-database me-1"></i> Export Database PPDB</strong>
                </div>
                <div class="card-body">
                    <p class="small text-muted">
                        Dump <code>.sql</code> berisi struktur dan data tabel PPDB berikut:
                    </p>
                    <p class="small">
                        <?php if (empty($tables)): ?>
                            <span class="text-danger">Tidak ada tabel PPDB ditemukan.</span>
                        <?php else: ?>
                            <?php foreach ($tables as $t): ?>
                                <span class="badge bg-light text-dark border me-1 mb-1"><?= htmlspecialchars($t); ?></span>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </p>
                    <form method="post" action="<?= url('/admin/ppdb/backup/database'); ?>">
                        <input type="hidden" name="csrf_token"
                               value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? ''); ?>">
                        <button type="submit" name="output" value="save" class="btn btn-primary"
                                <?= empty($tables) ? 'disabled' : ''; ?>>
                            <i class="fas fa-save me-1"></i> Simpan ke Server
                        </button>
                        <button type="submit" name="output" value="download" class="btn btn-outline-primary"
                                <?= empty($tables) ? 'disabled' : ''; ?>>
                            <i class="fas fa-download me-1"></i> Download Langsung
                        </button>
                    </form>
                </div>
            </div>

            <!-- Zip Dokumen -->
            <div class="card mb-4">
                <div class="card-header bg-white">
                    <strong><i class="fas fa-file-zipper me-1"></i> Zip Dokumen Pendaftar</strong>
                </div>
                <div class="card-body">
                    <p class="small text-muted">
                        Arsip <code>.zip</code> berisi semua berkas upload calon siswa pada
                        tahun ajaran yang dipilih (sumber: <code>storage/uploads/berkas/</code>).
                        Dokumen dikelompokkan per calon; file fisik yang hilang dilewati.
                    </p>
                    <form method="post" action="<?= url('/admin/ppdb/backup/dokumen'); ?>">
                        <input type="hidden" name="csrf_token"
                               value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? ''); ?>">
                        <div class="mb-3" style="max-width: 340px;">
                            <select name="tahun_ajaran_id" class="form-select" required>
                                <option value="">— Pilih Tahun Ajaran —</option>
                                <?php foreach ($tahunList as $ta): ?>
                                    <option value="<?= (int) $ta['id']; ?>">
                                        T.A. <?= htmlspecialchars(($ta['tahun'] ?? '') . ' - ' . ($ta['semester'] ?? '')); ?>
                                        <?= (int) $ta['id'] === (int) $activeTahunId ? ' (aktif)' : ''; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" name="output" value="save" class="btn btn-primary">
                            <i class="fas fa-save me-1"></i> Simpan ke Server
                        </button>
                        <button type="submit" name="output" value="download" class="btn btn-outline-primary">
                            <i class="fas fa-download me-1"></i> Download Langsung
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Daftar File Backup -->
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header bg-white">
                    <strong><i class="fas fa-folder-open me-1"></i> File Backup Tersimpan</strong>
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
                                        <th width="20%">Dibuat</th>
                                        <th width="14%" class="text-end">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($files as $file): ?>
                                    <tr>
                                        <td>
                                            <i class="fas <?= str_ends_with($file['name'], '.zip')
                                                ? 'fa-file-zipper text-danger'
                                                : 'fa-file-code text-primary'; ?> me-1"></i>
                                            <?= htmlspecialchars($file['name']); ?>
                                        </td>
                                        <td><?= htmlspecialchars($file['size']); ?></td>
                                        <td><?= htmlspecialchars($file['date']); ?></td>
                                        <td class="text-end">
                                            <a href="<?= url('/admin/ppdb/backup/download/' . rawurlencode($file['name'])); ?>"
                                               class="btn btn-sm btn-outline-primary" title="Unduh">
                                                <i class="fas fa-download"></i>
                                            </a>
                                            <form method="post"
                                                  action="<?= url('/admin/ppdb/backup/' . rawurlencode($file['name']) . '/hapus'); ?>"
                                                  class="d-inline"
                                                  onsubmit="return confirm('Hapus file backup ini?')">
                                                <input type="hidden" name="csrf_token"
                                                       value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? ''); ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus">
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
        </div>
    </div>
</div>

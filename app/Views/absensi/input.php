<?php require_once __DIR__ . '/../layouts/header.php'; ?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2>📝 <?= $sudahAbsen ? 'Edit' : 'Input'; ?> Absensi</h2>
        </div>
        <a href="/absensi" class="btn btn-secondary">← Kembali</a>
    </div>

    <?php if (isset($_SESSION['flash_error'])) : ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <?= htmlspecialchars($_SESSION['flash_error'], ENT_QUOTES); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['flash_error']); ?>
    <?php endif; ?>

    <div class="row mb-4">
        <div class="col-md-12">
            <div class="card shadow-sm">
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-3">
                            <strong>Kelas:</strong><br>
                            <?= htmlspecialchars($kelas['nama_kelas'], ENT_QUOTES); ?>
                        </div>
                        <div class="col-md-3">
                            <strong>Tanggal:</strong><br>
                            <?= date('d M Y', strtotime($tanggal)); ?> (<?= htmlspecialchars($hari, ENT_QUOTES); ?>)
                        </div>
                        <div class="col-md-3">
                            <strong>Tahun Ajaran:</strong><br>
                            <?= htmlspecialchars($tahunAjaran['tahun'], ENT_QUOTES); ?> - Semester <?= htmlspecialchars($tahunAjaran['semester'], ENT_QUOTES); ?>
                        </div>
                        <div class="col-md-3">
                            <strong>Total Siswa:</strong><br>
                            <?= count($siswa); ?> orang
                        </div>
                    </div>

                    <div class="absensi-summary-bar d-flex gap-3 justify-content-center p-3 bg-light rounded">
                        <div class="summary-item hadir text-center">
                            <div class="count fs-3 fw-bold text-success"><?= (int) ($statistik['hadir'] ?? 0); ?></div>
                            <div class="label text-muted small">Hadir</div>
                        </div>
                        <div class="summary-item sakit text-center">
                            <div class="count fs-3 fw-bold text-warning"><?= (int) ($statistik['sakit'] ?? 0); ?></div>
                            <div class="label text-muted small">Sakit</div>
                        </div>
                        <div class="summary-item izin text-center">
                            <div class="count fs-3 fw-bold text-info"><?= (int) ($statistik['izin'] ?? 0); ?></div>
                            <div class="label text-muted small">Izin</div>
                        </div>
                        <div class="summary-item alpa text-center">
                            <div class="count fs-3 fw-bold text-danger"><?= (int) ($statistik['alpa'] ?? 0); ?></div>
                            <div class="label text-muted small">Alpa</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php if (empty($siswa)) : ?>
        <div class="alert alert-warning">
            ⚠️ Tidak ada siswa terdaftar di kelas ini untuk tahun ajaran aktif.
        </div>
    <?php else : ?>
        <form id="form-absensi" 
              data-action="<?= url('/absensi/kelas/' . $kelas['id'] . '/simpan'); ?>" 
              data-method="POST">
            
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token']; ?>">
            <input type="hidden" name="tanggal" value="<?= htmlspecialchars($tanggal, ENT_QUOTES); ?>">

            <div class="card shadow">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Daftar Siswa</h5>
                    <div class="btn-group btn-group-sm">
                        <button type="button" class="btn btn-success" id="btn-tandai-hadir">
                            ✅ Tandai Semua Hadir
                        </button>
                        <button type="button" class="btn btn-secondary" id="btn-reset">
                            📄 Reset
                        </button>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>No</th>
                                    <th>Foto</th>
                                    <th>Nama Siswa</th>
                                    <th>NIS</th>
                                    <th>Status</th>
                                    <th>Keterangan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($siswa as $index => $s) : ?>
                                    <tr>
                                        <td><?= $index + 1; ?></td>
                                        <td>
                                            <img src="<?= !empty($s['foto']) ? htmlspecialchars(fotoUrl((string) $s['foto'], 'siswa'), ENT_QUOTES, 'UTF-8') : '#'; ?>" 
                                                 alt="Foto" 
                                                 class="rounded-circle"
                                                 style="width:40px;height:40px;object-fit:cover; <?= empty($s['foto']) ? 'display:none;' : ''; ?>"
                                                 onerror="if(this.nextElementSibling) this.nextElementSibling.style.display='inline-flex'; this.style.display='none';">
                                            <div class="rounded-circle bg-secondary d-inline-flex align-items-center justify-content-center text-white" 
                                                 style="width:40px;height:40px; <?= empty($s['foto']) ? '' : 'display:none;'; ?>">
                                                <?= strtoupper(substr($s['nama_lengkap'], 0, 1)); ?>
                                            </div>
                                        </td>
                                        <td>
                                            <strong><?= htmlspecialchars($s['nama_lengkap'], ENT_QUOTES); ?></strong>
                                            <input type="hidden" name="siswa_id[]" value="<?= (int) $s['siswa_id']; ?>">
                                        </td>
                                        <td><?= htmlspecialchars($s['nis'] ?? '-', ENT_QUOTES); ?></td>
                                        <td>
                                            <div class="btn-group btn-group-sm" role="group">
                                                <input type="radio" 
                                                       class="btn-check" 
                                                       name="status[<?= $index; ?>]" 
                                                       id="hadir_<?= $index; ?>" 
                                                       value="Hadir"
                                                       <?= (!$s['absensi_id'] || $s['status'] === 'Hadir') ? 'checked' : ''; ?>>
                                                <label class="btn btn-outline-success" for="hadir_<?= $index; ?>">Hadir</label>

                                                <input type="radio" 
                                                       class="btn-check" 
                                                       name="status[<?= $index; ?>]" 
                                                       id="sakit_<?= $index; ?>" 
                                                       value="Sakit"
                                                       <?= $s['status'] === 'Sakit' ? 'checked' : ''; ?>>
                                                <label class="btn btn-outline-warning" for="sakit_<?= $index; ?>">Sakit</label>

                                                <input type="radio" 
                                                       class="btn-check" 
                                                       name="status[<?= $index; ?>]" 
                                                       id="izin_<?= $index; ?>" 
                                                       value="Izin"
                                                       <?= $s['status'] === 'Izin' ? 'checked' : ''; ?>>
                                                <label class="btn btn-outline-info" for="izin_<?= $index; ?>">Izin</label>

                                                <input type="radio" 
                                                       class="btn-check" 
                                                       name="status[<?= $index; ?>]" 
                                                       id="alpa_<?= $index; ?>" 
                                                       value="Alpa"
                                                       <?= $s['status'] === 'Alpa' ? 'checked' : ''; ?>>
                                                <label class="btn btn-outline-danger" for="alpa_<?= $index; ?>">Alpa</label>
                                            </div>
                                        </td>
                                        <td>
                                            <input type="text" 
                                                   class="form-control form-control-sm" 
                                                   name="keterangan[<?= $index; ?>]" 
                                                   placeholder="Catatan (opsional)"
                                                   value="<?= htmlspecialchars($s['keterangan'] ?? '', ENT_QUOTES); ?>">
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer bg-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <small class="text-muted">
                            ℹ️ Default semua siswa: <strong>Hadir</strong>. Ubah status hanya untuk yang tidak hadir.
                        </small>
                        <div class="btn-group">
                            <a href="/absensi" class="btn btn-secondary">Batal</a>
                            <button type="submit" class="btn btn-primary" id="btn-submit">
                                💾 <?= $sudahAbsen ? 'Update' : 'Simpan'; ?> Absensi
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>


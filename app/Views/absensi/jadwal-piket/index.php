<?php require_once ROOT_PATH . '/app/Views/layouts/header.php'; ?>

<div id="jadwal-piket-app"
     data-csrf="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES) ?>"
     data-tahun-ajaran-id="<?= (int)$tahunAjaranId ?>">

<div class="container-fluid py-4">

    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <h2>📋 Jadwal Piket Guru</h2>
        <div class="d-flex gap-2">
            <a href="<?= url('/absensi/perangkat-scan') ?>" class="btn btn-outline-secondary">
                <i class="fas fa-mobile-alt"></i> Perangkat Scan
            </a>
            <button class="btn btn-primary" id="btn-tambah">
                <i class="fas fa-plus"></i> Tambah Jadwal
            </button>
        </div>
    </div>

    <!-- Filter tahun ajaran -->
    <div class="card shadow mb-4">
        <div class="card-body py-2">
            <form method="GET" action="<?= url('/absensi/jadwal-piket') ?>"
                  class="d-flex align-items-center gap-3 flex-wrap">
                <label class="fw-semibold mb-0">Tahun Ajaran:</label>
                <select name="tahun_ajaran_id" class="form-select form-select-sm" style="width:auto"
                        onchange="this.form.submit()">
                    <?php foreach ($tahunAjaranList as $ta) : ?>
                        <option value="<?= (int)$ta['id'] ?>"
                            <?= (int)$ta['id'] === $tahunAjaranId ? 'selected' : '' ?>>
                            <?= htmlspecialchars($ta['tahun'] . ' Sem ' . $ta['semester'], ENT_QUOTES) ?>
                            <?= $ta['is_active'] ? '✅' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <span class="text-muted small">
                    Hari ini: <strong><?= JadwalPiketModel::getHariIndonesia() ?></strong>
                </span>
            </form>
        </div>
    </div>

    <!-- Tabel jadwal -->
    <div class="card shadow">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Jadwal Piket</h5>
            <span class="badge bg-light text-dark" id="badge-jumlah"><?= count($jadwal) ?> jadwal</span>
        </div>
        <div class="card-body p-0">
            <?php if (empty($jadwal)) : ?>
                <div class="text-center text-muted py-5">
                    <div style="font-size:3rem">📋</div>
                    <p class="mt-2">Belum ada jadwal piket untuk tahun ajaran ini.<br>
                       Klik <strong>Tambah Jadwal</strong> untuk mulai mengatur.</p>
                </div>
            <?php else : ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" id="tbl-jadwal">
                        <thead class="table-light">
                            <tr>
                                <th style="width:36px">#</th>
                                <th>Hari</th>
                                <th>Guru Piket</th>
                                <th>Sesi</th>
                                <th>Jam</th>
                                <th class="text-center">Status</th>
                                <th>Catatan</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="tbody-jadwal">
                            <?php
                            $hariOrder = ['Senin' => 1,'Selasa' => 2,'Rabu' => 3,'Kamis' => 4,'Jumat' => 5,'Sabtu' => 6];
                            $hariAktif = JadwalPiketModel::getHariIndonesia();
                            foreach ($jadwal as $i => $j) :
                                $isToday = ($j['hari'] === $hariAktif);
                                ?>
                            <tr id="row-<?= (int)$j['id'] ?>" class="<?= $isToday ? 'table-success' : '' ?>">
                                <td><?= $i + 1 ?></td>
                                <td>
                                    <strong><?= htmlspecialchars($j['hari'], ENT_QUOTES) ?></strong>
                                    <?= $isToday ? '<span class="badge bg-success ms-1">Hari ini</span>' : '' ?>
                                </td>
                                <td><?= htmlspecialchars($j['nama_guru'] ?? '—', ENT_QUOTES) ?></td>
                                <td class="text-capitalize"><?= htmlspecialchars($j['sesi'] ?? '—', ENT_QUOTES) ?></td>
                                <td class="font-monospace small">
                                    <?= htmlspecialchars(substr($j['jam_mulai'] ?? '', 0, 5), ENT_QUOTES) ?>
                                    –
                                    <?= htmlspecialchars(substr($j['jam_selesai'] ?? '', 0, 5), ENT_QUOTES) ?>
                                </td>
                                <td class="text-center">
                                    <span class="badge <?= (bool)$j['is_active'] ? 'bg-success' : 'bg-secondary' ?>"
                                          id="stat-<?= (int)$j['id'] ?>">
                                        <?= (bool)$j['is_active'] ? 'Aktif' : 'Nonaktif' ?>
                                    </span>
                                </td>
                                <td class="small text-muted"><?= htmlspecialchars($j['catatan'] ?? '—', ENT_QUOTES) ?></td>
                                <td class="text-center">
                                    <div class="btn-group btn-group-sm">
                                        <button class="btn btn-outline-primary btn-edit"
                                                data-id="<?= (int)$j['id'] ?>"
                                                data-guru-id="<?= (int)$j['guru_id'] ?>"
                                                data-hari="<?= htmlspecialchars($j['hari'], ENT_QUOTES) ?>"
                                                data-sesi="<?= htmlspecialchars($j['sesi'] ?? 'penuh', ENT_QUOTES) ?>"
                                                data-jam-mulai="<?= htmlspecialchars(substr($j['jam_mulai'] ?? '06:30', 0, 5), ENT_QUOTES) ?>"
                                                data-jam-selesai="<?= htmlspecialchars(substr($j['jam_selesai'] ?? '08:00', 0, 5), ENT_QUOTES) ?>"
                                                data-is-active="<?= (int)$j['is_active'] ?>"
                                                data-catatan="<?= htmlspecialchars($j['catatan'] ?? '', ENT_QUOTES) ?>"
                                                title="Edit">
                                            <i class="fas fa-pen"></i>
                                        </button>
                                        <button class="btn btn-outline-danger btn-hapus"
                                                data-id="<?= (int)$j['id'] ?>"
                                                data-nama="<?= htmlspecialchars($j['nama_guru'] . ' / ' . $j['hari'], ENT_QUOTES) ?>"
                                                title="Hapus">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

</div><!-- .container-fluid -->
</div><!-- #jadwal-piket-app -->

<!-- ═══════════════════ MODAL: Tambah / Edit ═════════════════════════════════ -->
<div class="modal fade" id="modal-form" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="modal-title">📋 Tambah Jadwal Piket</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="edit-id" value="">

                <div class="mb-3">
                    <label class="form-label fw-semibold">Guru <span class="text-danger">*</span></label>
                    <select class="form-select" id="sel-guru">
                        <option value="">— Pilih Guru —</option>
                        <?php foreach ($guruList as $g) : ?>
                            <option value="<?= (int)$g['id'] ?>">
                                <?= htmlspecialchars($g['nama_lengkap_gelar'] ?? $g['nama_lengkap'], ENT_QUOTES) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="row g-3">
                    <div class="col-6">
                        <label class="form-label fw-semibold">Hari <span class="text-danger">*</span></label>
                        <select class="form-select" id="sel-hari">
                            <option value="">— Hari —</option>
                            <?php foreach (['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'] as $h) : ?>
                                <option value="<?= $h ?>"><?= $h ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold">Sesi</label>
                        <select class="form-select" id="sel-sesi">
                            <option value="penuh">Penuh (pagi–selesai)</option>
                            <option value="pagi">Pagi</option>
                            <option value="siang">Siang</option>
                        </select>
                    </div>
                </div>

                <div class="row g-3 mt-0">
                    <div class="col-6">
                        <label class="form-label fw-semibold">Jam Mulai</label>
                        <input type="time" class="form-control" id="inp-jam-mulai" value="06:30">
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold">Jam Selesai</label>
                        <input type="time" class="form-control" id="inp-jam-selesai" value="08:00">
                    </div>
                </div>

                <div class="mb-3 mt-3">
                    <label class="form-label fw-semibold">Status</label>
                    <select class="form-select" id="sel-active">
                        <option value="1">✅ Aktif</option>
                        <option value="0">⏸ Nonaktif</option>
                    </select>
                </div>

                <div class="mb-0">
                    <label class="form-label fw-semibold">Catatan (opsional)</label>
                    <input type="text" class="form-control" id="inp-catatan" maxlength="255"
                           placeholder="Keterangan tambahan">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary" id="btn-simpan">
                    <span id="spin-simpan" class="spinner-border spinner-border-sm d-none me-1"></span>
                    Simpan
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ═══════════════════ MODAL: Konfirmasi Hapus ══════════════════════════════ -->
<div class="modal fade" id="modal-hapus" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">🗑️ Hapus Jadwal?</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                Hapus jadwal piket <strong id="hapus-nama"></strong>?
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-danger" id="btn-konfirmasi-hapus">
                    <span id="spin-hapus" class="spinner-border spinner-border-sm d-none me-1"></span>
                    Ya, Hapus
                </button>
            </div>
        </div>
    </div>
</div>

<?php require_once ROOT_PATH . '/app/Views/layouts/footer.php'; ?>

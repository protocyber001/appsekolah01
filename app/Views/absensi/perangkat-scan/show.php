<?php
$extraScripts = ['https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js'];
require_once ROOT_PATH . '/app/Views/layouts/header.php';
?>

<div id="perangkat-show-app"
     data-id="<?= (int) $perangkat['id']; ?>"
     data-csrf="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES); ?>"
     data-pairing-url="<?= htmlspecialchars($pairingUrl ?? '', ENT_QUOTES); ?>"
     data-paired="<?= $isPaired ? '1' : '0'; ?>"
     data-nama="<?= htmlspecialchars($perangkat['nama_perangkat'], ENT_QUOTES); ?>"
     data-expires="<?= htmlspecialchars($perangkat['pairing_expires_at'] ?? '', ENT_QUOTES); ?>">

<div class="container-fluid py-4" style="max-width:860px">

    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <h2>📱 <?= htmlspecialchars($perangkat['nama_perangkat'], ENT_QUOTES); ?></h2>
        <a href="<?= url('/absensi/perangkat-scan'); ?>" class="btn btn-outline-secondary">
            ← Kembali ke Daftar
        </a>
    </div>

    <div class="row g-4">

        <!-- ── Kolom kiri: Info + aksi ──────────────────────────────────────── -->
        <div class="col-md-5">

            <div class="card shadow mb-4">
                <div class="card-header bg-primary text-white"><h6 class="mb-0">Info Perangkat</h6></div>
                <div class="card-body">
                    <table class="table table-sm table-borderless mb-0">
                        <tr>
                            <td class="text-muted" style="width:38%">Nama</td>
                            <td><strong><?= htmlspecialchars($perangkat['nama_perangkat'], ENT_QUOTES); ?></strong></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Status</td>
                            <td>
                                <span class="badge <?= (bool) $perangkat['is_active'] ? 'bg-success' : 'bg-secondary'; ?>"
                                      id="status-badge">
                                    <?= (bool) $perangkat['is_active'] ? '✅ Aktif' : '⏸ Nonaktif'; ?>
                                </span>
                            </td>
                        </tr>
                        <tr>
                            <td class="text-muted">Terdaftar</td>
                            <td><?= date('d/m/Y H:i', strtotime($perangkat['created_at'])); ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Didaftarkan oleh</td>
                            <td><?= htmlspecialchars($perangkat['registered_by_name'] ?? '—', ENT_QUOTES); ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Pemegang</td>
                            <td>
                                <?php if (!empty($perangkat['pemegang'])) : ?>
                                    <span class="badge bg-light text-dark border">
                                        👤 <?= htmlspecialchars($perangkat['pemegang'], ENT_QUOTES); ?>
                                    </span>
                                <?php else : ?>
                                    <span class="text-muted">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <tr>
                            <td class="text-muted">Proteksi PIN</td>
                            <td>
                                <?= !empty($perangkat['pin_hash'])
                                    ? '<span class="badge bg-success">🔒 Aktif</span>'
                                    : '<span class="badge bg-secondary">Tidak ada</span>'; ?>
                            </td>
                        </tr>
                        <tr>
                            <td class="text-muted">Terakhir dipakai</td>
                            <td>
                                <?= $perangkat['last_used_at'] ? date('d/m/Y H:i', strtotime($perangkat['last_used_at'])) : '—'; ?>
                            </td>
                        </tr>
                        <tr>
                            <td class="text-muted">IP terakhir</td>
                            <td><?= htmlspecialchars($perangkat['last_ip'] ?? '—', ENT_QUOTES); ?></td>
                        </tr>
                        <?php if ($perangkat['catatan']) : ?>
                        <tr>
                            <td class="text-muted">Catatan</td>
                            <td><?= htmlspecialchars($perangkat['catatan'], ENT_QUOTES); ?></td>
                        </tr>
                        <?php endif; ?>
                    </table>
                </div>
            </div>

            <!-- Pemegang & PIN -->
            <div class="card shadow mb-4">
                <div class="card-header bg-dark text-white"><h6 class="mb-0">👤 Pemegang & 🔒 PIN</h6></div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Kategori Perangkat</label>
                        <div class="input-group input-group-sm">
                            <select class="form-select" id="sel-kategori">
                                <option value="piket" <?= ($perangkat['kategori'] ?? 'piket') === 'piket' ? 'selected' : ''; ?>>
                                    🏫 Piket (gerbang)
                                </option>
                                <option value="bk" <?= ($perangkat['kategori'] ?? 'piket') === 'bk' ? 'selected' : ''; ?>>
                                    🏥 BK (siswa terlambat)
                                </option>
                            </select>
                            <button class="btn btn-outline-secondary" id="btn-simpan-kategori">
                                <i class="fas fa-save"></i> Simpan
                            </button>
                        </div>
                        <div class="form-text">Window scan — <strong>Piket</strong>: jam mulai piket s.d.
                           jam pelajaran pertama + N menit; <strong>BK</strong>: jam pelajaran pertama + N menit s.d.
                           jam pelajaran terakhir + N menit.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Pemegang (petugas piket)</label>
                        <div class="input-group input-group-sm">
                            <input type="text" class="form-control" id="inp-pemegang-show"
                                   maxlength="100"
                                   value="<?= htmlspecialchars($perangkat['pemegang'] ?? '', ENT_QUOTES); ?>"
                                   placeholder="cth: Budi Santoso — Piket Gedung Depan">
                            <button class="btn btn-primary" id="btn-simpan-pemegang">
                                <i class="fas fa-save"></i> Simpan
                            </button>
                        </div>
                        <div class="form-text">Nama ini tampil di banner portal scan —
                           pemegang lain yang memegang HP langsung terlihat.</div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-semibold small">
                            PIN Portal (4-8 digit angka)
                            <?= !empty($perangkat['pin_hash'])
                                ? '<span class="badge bg-success ms-1">terpasang</span>'
                                : '<span class="badge bg-secondary ms-1">belum ada</span>'; ?>
                        </label>
                        <div class="input-group input-group-sm">
                            <input type="password" class="form-control" id="inp-pin-show"
                                   inputmode="numeric" maxlength="8"
                                   placeholder="<?= !empty($perangkat['pin_hash']) ? 'PIN baru (kosongkan jika tetap)' : 'cth: 4826'; ?>">
                            <button class="btn btn-success" id="btn-set-pin">
                                <i class="fas fa-lock"></i> Set PIN
                            </button>
                            <?php if (!empty($perangkat['pin_hash'])) : ?>
                            <button class="btn btn-outline-danger" id="btn-hapus-pin">
                                <i class="fas fa-unlock"></i> Hapus
                            </button>
                            <?php endif; ?>
                        </div>
                        <div class="form-text">PIN diminta setiap kali petugas membuka portal scan
                           di HP ini. Kosongkan lalu klik Set PIN untuk mengganti.
                           PIN disimpan sebagai hash, tidak bisa dilihat kembali.</div>
                    </div>
                </div>
            </div>

            <!-- Aksi -->
            <div class="card shadow">
                <div class="card-header"><h6 class="mb-0">Aksi</h6></div>
                <div class="card-body d-grid gap-2">

                    <!-- Toggle aktif/nonaktif -->
                    <button class="btn <?= (bool) $perangkat['is_active'] ? 'btn-warning' : 'btn-success'; ?>"
                            id="btn-toggle">
                        <i class="fas fa-<?= (bool) $perangkat['is_active'] ? 'pause' : 'play'; ?>"></i>
                        <?= (bool) $perangkat['is_active'] ? 'Nonaktifkan Perangkat' : 'Aktifkan Perangkat'; ?>
                    </button>

                    <!-- Buat ulang QR pairing -->
                    <button class="btn btn-outline-primary" id="btn-refresh-pairing">
                        <span id="spin-refresh" class="spinner-border spinner-border-sm d-none me-1"></span>
                        <i class="fas fa-qrcode"></i> Buat QR Pairing Baru
                    </button>

                    <!-- Hapus -->
                    <button class="btn btn-outline-danger" id="btn-hapus">
                        <i class="fas fa-trash"></i> Hapus Perangkat
                    </button>
                </div>
            </div>

        </div><!-- /col kiri -->

        <!-- ── Kolom kanan: QR Pairing ──────────────────────────────────────── -->
        <div class="col-md-7">

            <div class="card shadow" id="card-qr">
                <?php if ($isPaired) : ?>
                    <!-- Sudah terpasang -->
                    <div class="card-header bg-success text-white"><h6 class="mb-0">✅ Perangkat Sudah Terpasang</h6></div>
                    <div class="card-body text-center py-5">
                        <div style="font-size:3rem">📱✅</div>
                        <p class="mt-3 text-muted">HP ini sudah aktif dan siap digunakan sebagai portal scan.</p>
                        <p class="text-muted small">Jika HP berganti atau ingin pasang ke HP baru,
                           klik <strong>Buat QR Pairing Baru</strong>.</p>
                    </div>

                <?php elseif ($pairingUrl) : ?>
                    <!-- Belum dipasang, token masih valid -->
                    <div class="card-header bg-warning text-dark"><h6 class="mb-0">⏳ Menunggu Pairing</h6></div>
                    <div class="card-body text-center">
                        <p class="text-muted small mb-3">
                            Arahkan kamera HP petugas ke QR ini untuk mengaktifkan portal scan.<br>
                            QR berlaku sampai: <strong><?= date('H:i:s', strtotime($perangkat['pairing_expires_at'])); ?></strong>
                            <span id="countdown-badge" class="badge bg-warning text-dark ms-1"></span>
                        </p>
                        <div id="qr-canvas-here" class="d-flex justify-content-center mb-3"></div>
                        <div class="bg-light rounded p-2">
                            <small class="font-monospace text-break" id="qr-url-display">
                                <?= htmlspecialchars($pairingUrl, ENT_QUOTES); ?>
                            </small>
                        </div>
                    </div>

                <?php else : ?>
                    <!-- Token expired -->
                    <div class="card-header bg-danger text-white"><h6 class="mb-0">⚠️ Token Kedaluwarsa</h6></div>
                    <div class="card-body text-center py-5">
                        <div style="font-size:3rem">⏰</div>
                        <p class="mt-3 text-muted">Token pairing sudah habis masa berlakunya.</p>
                        <button class="btn btn-primary" id="btn-refresh-pairing-2">
                            <i class="fas fa-sync"></i> Buat QR Pairing Baru
                        </button>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Statistik pemakaian (fase 2) -->
            <div class="card shadow mt-3">
                <div class="card-header bg-primary text-white">
                    <h6 class="mb-0">&#128202; Statistik Pemakaian</h6>
                </div>
                <div class="card-body">
                    <div class="row text-center g-2 mb-3">
                        <div class="col-3">
                            <div class="border rounded p-2">
                                <div class="fs-5 fw-bold"><?= (int) ($statistik['hari_ini'] ?? 0); ?></div>
                                <small class="text-muted">Hari ini</small>
                            </div>
                        </div>
                        <div class="col-3">
                            <div class="border rounded p-2">
                                <div class="fs-5 fw-bold"><?= (int) ($statistik['minggu'] ?? 0); ?></div>
                                <small class="text-muted">7 hari</small>
                            </div>
                        </div>
                        <div class="col-3">
                            <div class="border rounded p-2">
                                <div class="fs-5 fw-bold"><?= (int) ($statistik['bulan'] ?? 0); ?></div>
                                <small class="text-muted">30 hari</small>
                            </div>
                        </div>
                        <div class="col-3">
                            <div class="border rounded p-2">
                                <div class="fs-5 fw-bold"><?= (int) ($statistik['total'] ?? 0); ?></div>
                                <small class="text-muted">Total</small>
                            </div>
                        </div>
                    </div>
                    <label class="form-label small fw-semibold mb-1">
                        Jam sibuk (30 hari terakhir)
                    </label>
                    <?php $maxJam = max($statPerJam ?: [0]); ?>
                    <div class="d-flex align-items-end gap-1" style="height: 80px;">
                        <?php for ($j = 5; $j <= 20; $j++) :
                            $val = (int) ($statPerJam[$j] ?? 0);
                            $pct = $maxJam > 0 ? (int) round($val / $maxJam * 100) : 0; ?>
                            <div class="flex-fill text-center" title="Jam <?= $j; ?>: <?= $val; ?> scan">
                                <div class="bg-primary rounded-top mx-auto"
                                     style="height: <?= max($pct, 2); ?>px; width: 70%;
                                            opacity: <?= $val > 0 ? '1' : '0.15'; ?>;"></div>
                                <small class="text-muted" style="font-size: 9px;"><?= $j; ?></small>
                            </div>
                        <?php endfor; ?>
                    </div>
                    <hr>
                    <label class="form-label small fw-semibold mb-1">
                        Siswa terbanyak (30 hari terakhir)
                    </label>
                    <?php if (empty($topSiswa)) : ?>
                        <p class="text-muted small mb-0">Belum ada data.</p>
                    <?php else : ?>
                        <ol class="small mb-0 ps-3">
                            <?php foreach ($topSiswa as $ts) : ?>
                                <li>
                                    <?= htmlspecialchars((string) ($ts['nama_lengkap'] ?? '—'), ENT_QUOTES, 'UTF-8'); ?>
                                    <?= !empty($ts['nama_kelas']) ? '<span class="text-muted">('
                                        . htmlspecialchars((string) $ts['nama_kelas'], ENT_QUOTES, 'UTF-8') . ')</span>' : ''; ?>
                                    — <strong><?= (int) $ts['jumlah']; ?>x</strong>
                                </li>
                            <?php endforeach; ?>
                        </ol>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Riwayat siswa discan oleh perangkat ini -->
            <div class="card shadow mt-3">
                <div class="card-header bg-info text-dark">
                    <h6 class="mb-0">📋 Siswa Discan oleh Perangkat Ini
                        <span class="badge bg-dark float-end"><?= count($riwayatScan); ?> terakhir</span>
                    </h6>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($riwayatScan)) : ?>
                        <p class="text-muted text-center my-4">
                            Belum ada siswa yang discan oleh perangkat ini.
                        </p>
                    <?php else : ?>
                        <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
                            <table class="table table-sm table-striped mb-0 small">
                                <thead class="table-light" style="position: sticky; top: 0;">
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Jam</th>
                                        <th>Nama Siswa</th>
                                        <th>NIS/NISN</th>
                                        <th>Kelas</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($riwayatScan as $r) : ?>
                                        <tr>
                                            <td><?= date('d/m/y', strtotime($r['tanggal'])); ?></td>
                                            <td><?= $r['waktu_check_in']
                                                ? date('H:i', strtotime($r['waktu_check_in']))
                                                : '—'; ?></td>
                                            <td>
                                                <?= htmlspecialchars($r['nama_lengkap'] ?? '—'); ?>
                                            </td>
                                            <td class="text-muted">
                                                <?= htmlspecialchars($r['nis'] ?: ($r['nisn'] ?? '—')); ?>
                                            </td>
                                            <td><?= htmlspecialchars($r['nama_kelas'] ?? '—'); ?></td>
                                            <td>
                                                <span class="badge bg-success"><?= htmlspecialchars($r['status']); ?></span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        </div><!-- /col kanan -->

    </div><!-- .row -->

</div><!-- .container-fluid -->
</div><!-- #perangkat-show-app -->

<!-- Modal konfirmasi hapus -->
<div class="modal fade" id="modal-hapus" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">🗑️ Hapus Perangkat?</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Hapus perangkat <strong><?= htmlspecialchars($perangkat['nama_perangkat'], ENT_QUOTES); ?></strong>?</p>
                <p class="text-muted small">HP yang sudah terpasang tidak akan bisa login ke portal scan.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-danger" id="btn-konfirmasi-hapus">Ya, Hapus</button>
            </div>
        </div>
    </div>
</div>

<?php require_once ROOT_PATH . '/app/Views/layouts/footer.php'; ?>

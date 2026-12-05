<?php
$extraScripts = ['https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js'];
require_once ROOT_PATH . '/app/Views/layouts/header.php';
?>

<div id="perangkat-app"
     data-csrf="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES); ?>">

<div class="container-fluid py-4">

    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <h2>📱 Manajemen Perangkat Scan</h2>
        <div class="d-flex gap-2">
            <a href="<?= url('/absensi/jadwal-piket'); ?>" class="btn btn-outline-secondary">
                <i class="fas fa-calendar-week"></i> Jadwal Piket
            </a>
            <button class="btn btn-primary" id="btn-tambah">
                <i class="fas fa-plus"></i> Tambah Perangkat
            </button>
        </div>
    </div>

    <!-- Info box -->
    <div class="alert alert-info mb-4">
        <strong>💡 Cara mendaftarkan HP petugas:</strong>
        <ol class="mb-0 mt-1">
            <li>Klik <strong>Tambah Perangkat</strong> → isi nama → simpan.</li>
            <li>QR pairing muncul (berlaku 10 menit). Tunjukkan ke HP petugas.</li>
            <li>HP scan QR tersebut → perangkat langsung terdaftar & portal scan terbuka.</li>
        </ol>
    </div>

    <!-- Pengaturan Portal Scan -->
    <div class="card shadow mb-4">
        <div class="card-header bg-secondary text-white">
            <h6 class="mb-0">⚙️ Pengaturan Portal Scan</h6>
        </div>
        <div class="card-body py-3">
            <div class="row g-2 align-items-end">
                <div class="col-sm-6 col-md-4">
                    <label for="inp-toleransi" class="form-label small fw-semibold mb-1">
                        Toleransi keterlambatan (menit)
                    </label>
                    <div class="input-group input-group-sm">
                        <input type="number" min="0" max="480" id="inp-toleransi"
                               class="form-control" value="<?= (int) $toleransiMenit; ?>">
                        <button class="btn btn-primary" id="btn-toleransi">Simpan</button>
                    </div>
                </div>
                <div class="col-sm-6 col-md-4">
                    <div class="form-check form-switch ms-1">
                        <input class="form-check-input" type="checkbox" id="inp-notif-aktif"
                               <?= ($notifAktif ?? '1') === '1' ? 'checked' : ''; ?>>
                        <label class="form-check-label small" for="inp-notif-aktif">
                            Notifikasi ortu &amp; wali kelas saat siswa absen
                        </label>
                    </div>
                </div>
                <div class="col-sm-6 col-md-8">
                    <div class="form-text small mb-0">
                        Jendela scan mengikuti jadwal pelajaran hari ini: <strong>🏫 Piket</strong> dibuka sejak jam
                        mulai piket sampai pelajaran pertama + N menit; <strong>🏥 BK</strong> dibuka pelajaran pertama + N
                        menit sampai pelajaran terakhir + N menit. Hari tanpa jadwal pelajaran scan ditolak.
                        Maksimal <strong>1 scan per detik</strong> per perangkat.
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabel perangkat -->
    <div class="card shadow">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0">Daftar Perangkat Terdaftar</h5>
        </div>
        <div class="card-body p-0">
            <?php if (empty($perangkat)) : ?>
                <div class="text-center text-muted py-5">
                    <div style="font-size:3rem">📱</div>
                    <p class="mt-2">Belum ada perangkat terdaftar.<br>
                       Klik <strong>Tambah Perangkat</strong> untuk mendaftarkan HP pertama.</p>
                </div>
            <?php else : ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" id="tbl-perangkat">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Nama Perangkat</th>
                                <th>Status</th>
                                <th>Penggunaan Terakhir</th>
                                <th>Didaftarkan Oleh</th>
                                <th>Pemegang</th>
                                <th>Catatan</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($perangkat as $i => $p) : ?>
                            <tr id="row-<?= (int) $p['id']; ?>">
                                <td><?= $i + 1; ?></td>
                                <td>
                                    <strong><?= htmlspecialchars($p['nama_perangkat'], ENT_QUOTES); ?></strong>
                                    <?php $kat = ($p['kategori'] ?? 'piket') === 'bk' ? 'bk' : 'piket'; ?>
                                    <?php if ($kat === 'bk') : ?>
                                        <br><span class="badge bg-info text-dark">🏥 BK</span>
                                    <?php else : ?>
                                        <br><span class="badge bg-primary">🏫 Piket</span>
                                    <?php endif; ?>
                                    <?php if (!(bool) $p['is_active'] && !empty($p['pairing_token'])) : ?>
                                        <?php if (strtotime($p['pairing_expires_at']) > time()) : ?>
                                            <br><small class="text-warning">⏳ Menunggu pairing</small>
                                        <?php else : ?>
                                            <br><small class="text-danger">⚠️ Token kadaluarsa</small>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge <?= (bool) $p['is_active'] ? 'bg-success' : 'bg-secondary'; ?>"
                                          id="badge-<?= (int) $p['id']; ?>">
                                        <?= (bool) $p['is_active'] ? '✅ Aktif' : '⏸ Nonaktif'; ?>
                                    </span>
                                </td>
                                <td class="text-muted small">
                                    <?= $p['last_used_at'] ? date('d/m/Y H:i', strtotime($p['last_used_at'])) : '—'; ?>
                                </td>
                                <td class="small"><?= htmlspecialchars($p['registered_by_name'] ?? '—', ENT_QUOTES); ?></td>
                                <td class="small">
                                    <?php if (!empty($p['pemegang'])) : ?>
                                        <span class="badge bg-light text-dark border">
                                            👤 <?= htmlspecialchars($p['pemegang'], ENT_QUOTES); ?>
                                        </span>
                                    <?php else : ?>
                                        <span class="text-muted">—</span>
                                    <?php endif; ?>
                                </td>
                                <td class="small text-muted"><?= htmlspecialchars($p['catatan'] ?? '—', ENT_QUOTES); ?></td>
                                <td class="text-center">
                                    <div class="btn-group btn-group-sm">
                                        <a href="<?= url('/absensi/perangkat-scan/' . (int) $p['id']); ?>"
                                           class="btn btn-outline-info" title="Detail & QR Pairing">
                                            <i class="fas fa-qrcode"></i>
                                        </a>
                                        <button class="btn btn-outline-<?= (bool) $p['is_active'] ? 'warning' : 'success'; ?> btn-toggle"
                                                data-id="<?= (int) $p['id']; ?>"
                                                title="<?= (bool) $p['is_active'] ? 'Nonaktifkan' : 'Aktifkan'; ?>">
                                            <i class="fas fa-<?= (bool) $p['is_active'] ? 'pause' : 'play'; ?>"></i>
                                        </button>
                                        <button class="btn btn-outline-danger btn-hapus"
                                                data-id="<?= (int) $p['id']; ?>"
                                                data-nama="<?= htmlspecialchars($p['nama_perangkat'], ENT_QUOTES); ?>"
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
</div><!-- #perangkat-app -->

<!-- ═══════════════════ MODAL: Tambah Perangkat ══════════════════════════════ -->
<div class="modal fade" id="modal-tambah" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">📱 Tambah Perangkat Scan</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Nama Perangkat <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="inp-nama"
                           placeholder="cth: HP Piket Depan, Tablet Lobby"
                           maxlength="100">
                    <div class="form-text">Nama ini akan muncul di log absensi.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Pemegang (opsional)</label>
                    <input type="text" class="form-control" id="inp-pemegang"
                           placeholder="cth: Budi Santoso — Piket Gedung Depan"
                           maxlength="100">
                    <div class="form-text">Nama petugas yang ditetapkan memegang HP ini.
                           Tampil di banner portal scan.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Catatan (opsional)</label>
                    <textarea class="form-control" id="inp-catatan" rows="2"
                              placeholder="Lokasi, nomor seri, dsb." maxlength="255"></textarea>
                </div>
                <div class="alert alert-warning py-2 mb-0">
                    <small>⏳ QR pairing berlaku <strong>10 menit</strong> setelah dibuat.
                           Jika HP belum sempat scan, klik <em>Buat QR Baru</em> di halaman detail.</small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary" id="btn-simpan-tambah">
                    <span id="spin-tambah" class="spinner-border spinner-border-sm d-none me-1"></span>
                    Daftarkan & Tampilkan QR
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ═══════════════════ MODAL: QR Pairing ════════════════════════════════════ -->
<div class="modal fade" id="modal-qr" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content text-center">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title">🎯 Scan QR Ini di HP Petugas</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body pb-2">
                <p class="text-muted small mb-3">
                    Buka kamera HP petugas, arahkan ke QR ini.<br>
                    <strong id="qr-device-name"></strong>
                </p>
                <!-- QR dirender oleh JS via canvas API + qrcodejs -->
                <div id="qr-canvas-container" class="d-flex justify-content-center mb-3"></div>
                <div class="alert alert-warning py-2 mb-2">
                    <i class="fas fa-clock"></i>
                    QR berlaku sampai: <strong id="qr-expires"></strong>
                    <span id="qr-countdown" class="ms-2 badge bg-warning text-dark"></span>
                </div>
                <div class="text-muted small">
                    <i class="fas fa-link"></i>
                    <span id="qr-url-text" class="font-monospace" style="font-size:0.7rem;word-break:break-all"></span>
                </div>
            </div>
            <div class="modal-footer justify-content-center">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                <a href="#" class="btn btn-outline-primary" id="btn-open-detail">
                    <i class="fas fa-external-link-alt"></i> Lihat Detail Perangkat
                </a>
            </div>
        </div>
    </div>
</div>

<!-- ═══════════════════ MODAL: Konfirmasi Hapus ══════════════════════════════ -->
<div class="modal fade" id="modal-hapus" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">🗑️ Hapus Perangkat?</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Hapus perangkat <strong id="hapus-nama"></strong>?</p>
                <p class="text-muted small">HP yang sudah terpasang tidak akan bisa login ke portal scan lagi.</p>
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

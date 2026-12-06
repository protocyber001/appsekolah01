<?php

/**
 * View: jadwal/index.php — Halaman Daftar Jadwal Pelajaran
 * ═══════════════════════════════════════════════════════════════════════════
 * Menampilkan jadwal dalam 2 mode:
 * 1. TABEL   → List semua jadwal dengan filter
 * 2. GRID    → Grid per hari (Senin-Sabtu) × jam
 *
 * Role akses:
 * - Admin: lihat semua jadwal + CRUD
 * - Guru:  lihat jadwal sendiri (read-only)
 * ═══════════════════════════════════════════════════════════════════════════
 */

require_once __DIR__ . '/../layouts/header.php';
$isAdmin = ($_SESSION['user']['role'] ?? '') === 'admin';
$role = ($_SESSION['user']['role'] ?? '');
$hariList = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
// Prepare data untuk JavaScript
$appData = [
    'role' => $_SESSION['user']['role'] ?? 'guest',
    'kelas' => $kelas ?? [],
    'mapel' => $mapel ?? [],
    'tahunAjaran' => $tahunAjaran ?? [],
    'currentFilter' => $filter ?? [],
    'lockedFilter' => $lockedFilter ?? [],
    'jadwal' => $jadwal ?? [],
];
?>

<!-- Data container untuk JavaScript (via dataset) -->
<div id="jadwal-app" 
     data-role="<?= htmlspecialchars($appData['role']); ?>"
     data-kelas='<?= htmlspecialchars(json_encode($appData['kelas']), ENT_QUOTES); ?>'
     data-mapel='<?= htmlspecialchars(json_encode($appData['mapel']), ENT_QUOTES); ?>'
     data-tahun-ajaran='<?= htmlspecialchars(json_encode($appData['tahunAjaran']), ENT_QUOTES); ?>'
     data-current-filter='<?= htmlspecialchars(json_encode($appData['currentFilter']), ENT_QUOTES); ?>'
     data-locked-filter='<?= htmlspecialchars(json_encode($appData['lockedFilter']), ENT_QUOTES); ?>'
     data-jadwal='<?= htmlspecialchars(json_encode($appData['jadwal']), ENT_QUOTES); ?>'>
</div>

<div class="page-header">
    <div class="page-header-left">
        <h1>Jadwal Pelajaran</h1>
        <?php if (!$isAdmin) :
            ?>
            <p>Jadwal mengajar Anda</p>
            <?php else :
                ?>
            <p>Kelola jadwal pelajaran (Tabel & Grid)</p>
            <?php
            endif; ?>
    </div>
    <div class="page-header-right">
        <!-- Toggle View Mode -->
        <div class="btn-group" role="group">
            <button type="button" class="btn btn-outline-secondary" id="btn-view-tabel">
                📋 Tabel
            </button>
            <button type="button" class="btn btn-outline-secondary active" id="btn-view-grid">
                📊 Grid
            </button>
        </div>

        <?php if ($isAdmin) :
            ?>
            <a href="/jadwal/tambah" class="btn btn-primary">
                + Tambah Jadwal
            </a>
            <?php
        endif; ?>
        <?php if ($role === 'guru') : ?>
            <button type="button" class="btn btn-success" id="btn-catat-sesi">
                ▶️ Catat Sesi Mengajar
            </button>
            <button type="button" class="btn btn-outline-danger" id="btn-catat-izin">
                🚫 Jadwal Tidak Dilaksanakan
            </button>
        <?php endif; ?>
    </div>
</div>

<?php if (!empty($statJamKerja)) : ?>
    <?php
    $skj = $statJamKerja;
    $hariUrut = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
    $fmtJam = function (int $menit): string {
        if ($menit <= 0) {
            return '0 jam';
        }
        $j = intdiv($menit, 60);
        $m = $menit % 60;
        return $m > 0 ? "{$j} jam {$m} mnt" : "{$j} jam";
    };
    $scopeLabel = $skj['personal'] ? 'Anda' : 'Semua Guru (agregat)';
    ?>
    <div class="card mb-4 shadow-sm">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center flex-wrap mb-2">
                <h5 class="card-title mb-0">📊 Statistik Jam Kerja Mengajar</h5>
                <small class="text-muted">Cakupan: <?= htmlspecialchars($scopeLabel); ?></small>
            </div>
            <div class="row g-3">
                <!-- Terjadwal per hari + minggu -->
                <div class="col-12 col-lg-5">
                    <div class="p-3 rounded h-100" style="background: #eef5ff; border: 1px solid #cfe0f7;">
                        <div class="fw-bold mb-2" style="color: #0b5ed7;">📅 Terjadwal</div>
                        <table class="table table-sm mb-2" style="font-size: 0.85rem;">
                            <tbody>
                                <?php foreach ($hariUrut as $h) : ?>
                                    <?php if (isset($skj['terjadwal_per_hari'][$h])) : ?>
                                        <tr>
                                            <td class="py-1"><?= $h; ?></td>
                                            <td class="py-1 text-end fw-semibold">
                                                <?= $fmtJam((int) $skj['terjadwal_per_hari'][$h]); ?>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                                <tr class="table-light">
                                    <td class="py-1 fw-bold">Total per minggu</td>
                                    <td class="py-1 text-end fw-bold">
                                        <?= $fmtJam((int) $skj['terjadwal_total_menit']); ?>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <!-- Sudah dilaksanakan -->
                <div class="col-12 col-lg-4">
                    <div class="p-3 rounded h-100" style="background: #eafaf0; border: 1px solid #bfe8cf;">
                        <div class="fw-bold mb-2" style="color: #198754;">✅ Sudah Dilaksanakan</div>
                        <table class="table table-sm mb-0" style="font-size: 0.85rem;">
                            <tbody>
                                <tr><td class="py-1">Hari ini</td>
                                    <td class="py-1 text-end fw-semibold"><?= $fmtJam((int) $skj['dilaksanakan']['hari_ini']); ?></td></tr>
                                <tr><td class="py-1">Minggu ini</td>
                                    <td class="py-1 text-end fw-semibold"><?= $fmtJam((int) $skj['dilaksanakan']['minggu_ini']); ?></td></tr>
                                <tr><td class="py-1">Bulan ini</td>
                                    <td class="py-1 text-end fw-semibold"><?= $fmtJam((int) $skj['dilaksanakan']['bulan_ini']); ?></td></tr>
                                <tr><td class="py-1">Tahun ini</td>
                                    <td class="py-1 text-end fw-semibold"><?= $fmtJam((int) $skj['dilaksanakan']['tahun_ini']); ?></td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <!-- Tidak diambil + pengganti -->
                <div class="col-12 col-lg-3">
                    <div class="p-3 rounded mb-3" style="background: #fdf0f0; border: 1px solid #f2c8c8;">
                        <div class="fw-bold mb-2" style="color: #b02a37;">🚫 Tidak Diambil</div>
                        <div style="font-size: 0.85rem;">
                            <div class="d-flex justify-content-between"><span>🤒 Sakit</span>
                                <strong><?= $fmtJam((int) $skj['izin']['sakit']); ?></strong></div>
                            <div class="d-flex justify-content-between"><span>📄 Izin Resmi</span>
                                <strong><?= $fmtJam((int) $skj['izin']['izin_resmi']); ?></strong></div>
                            <div class="d-flex justify-content-between"><span>🗓️ Izin Pribadi</span>
                                <strong><?= $fmtJam((int) $skj['izin']['izin_pribadi']); ?></strong></div>
                        </div>
                    </div>
                    <div class="p-3 rounded" style="background: #fff8e6; border: 1px solid #f2e2b3;">
                        <div class="fw-bold mb-1" style="color: #997404;">🔁 Menggantikan Guru Lain</div>
                        <div style="font-size: 0.85rem;">(mapel sama)
                            <strong class="d-block fs-5"><?= $fmtJam((int) $skj['pengganti_menit']); ?></strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Filter Controls -->
<div class="card filter-card mb-4">
    <div class="card-body">
        <h5 class="card-title mb-3">🔍 Filter</h5>
        <div class="row g-3 align-items-end" id="filter-controls">
            <!-- Filter Kelas -->
            <div class="col-12 col-md-auto">
                <label for="filter-kelas" class="form-label mb-2">Kelas</label>
                <?php if ($isAdmin) :
                    ?>
                    <select class="form-select" id="filter-kelas" name="kelas_id" style="min-width: 200px;">
                        <option value="">-- Semua Kelas --</option>
                        <?php foreach ($kelas as $k) :
                            ?>
                            <option value="<?= $k['id']; ?>" <?= ($filter['kelas_id'] ?? 0) == $k['id'] ? 'selected' : ''; ?>>
                                <?= htmlspecialchars($k['nama_kelas']); ?>
                            </option>
                            <?php
                        endforeach; ?>
                    </select>
                    <?php else :
                        ?>
                    <input type="text" class="form-control" value="Jadwal Saya" readonly style="min-width: 200px;">
                    <?php
                    endif; ?>
            </div>

            <!-- Filter Hari -->
            <div class="col-12 col-md-auto">
                <label for="filter-hari" class="form-label mb-2">Hari</label>
                <select class="form-select" id="filter-hari" name="hari" style="min-width: 150px;">
                    <option value="">-- Semua Hari --</option>
                    <?php foreach ($hariList as $hari) :
                        ?>
                        <option value="<?= $hari; ?>" <?= ($filter['hari'] ?? '') === $hari ? 'selected' : ''; ?>>
                            <?= $hari; ?>
                        </option>
                        <?php
                    endforeach; ?>
                </select>
            </div>

            <!-- Filter Tahun Ajaran -->
            <div class="col-12 col-md-auto">
                <label for="filter-tahun-ajaran" class="form-label mb-2">Tahun Ajaran</label>
                <select class="form-select" id="filter-tahun-ajaran" name="tahun_ajaran_id" style="min-width: 240px;">
                    <?php foreach ($tahunAjaran as $ta) :
                        ?>
                        <option value="<?= $ta['id']; ?>" <?= ($filter['tahun_ajaran_id'] ?? $tahunAjaranAktif['id'] ?? 0) == $ta['id'] ? 'selected' : ''; ?>>
                            <?= htmlspecialchars($ta['tahun']); ?> - Semester <?= $ta['semester']; ?>
                            <?= $ta['is_active'] ? ' (Aktif)' : ''; ?>
                        </option>
                        <?php
                    endforeach; ?>
                </select>
            </div>

            <!-- Tombol Filter & Reset -->
            <div class="col-12 col-md-auto d-flex gap-2">
                <button type="button" class="btn btn-primary" id="btn-apply-filter">
                    🔎 Filter
                </button>
                <button type="button" class="btn btn-outline-secondary" id="btn-reset-filter">
                    ↺ Reset
                </button>
            </div>
        </div>
    </div>
</div>

<!-- VIEW 1: TABEL MODE (default hidden) -->
<div id="view-tabel" class="hidden">
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Hari</th>
                        <th>Jam</th>
                        <th>Kelas</th>
                        <th>Mapel</th>
                        <th>Guru</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody id="jadwal-tabel-body">
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">
                            Memuat data...
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- VIEW 2: GRID MODE (default visible) -->
<div id="view-grid">
    <div class="card">
        <div class="card-body p-0">
            <div id="jadwal-grid-body">
                <p class="text-center text-muted py-4">Memuat data...</p>
            </div>
        </div>
    </div>
</div>

<!-- MODAL: Tambah/Edit Jadwal -->
<div id="modal-jadwal" class="modal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modal-jadwal-title">➕ Tambah Jadwal</h5>
                <button type="button" class="btn-close" data-action="close"></button>
            </div>
            <form id="form-jadwal" method="POST" action="<?= url('/jadwal'); ?>">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? ''; ?>">
                <input type="hidden" id="jadwal_id" name="jadwal_id" value="">
                
                <div class="modal-body">
                    <!-- Kelas -->
                    <div class="form-group mb-3">
                        <label for="kelas_id" class="form-label">Kelas</label>
                        <select class="form-select" id="kelas_id" name="kelas_id" required>
                            <option value="">-- Pilih Kelas --</option>
                        </select>
                        <span id="error-kelas_id" class="form-error"></span>
                    </div>

                    <!-- Tahun Ajaran -->
                    <div class="form-group mb-3">
                        <label for="tahun_ajaran_id" class="form-label">Tahun Ajaran</label>
                        <select class="form-select" id="tahun_ajaran_id" name="tahun_ajaran_id" required>
                            <option value="">-- Pilih Tahun Ajaran --</option>
                        </select>
                        <span id="error-tahun_ajaran_id" class="form-error"></span>
                    </div>

                    <!-- Hari -->
                    <div class="form-group mb-3">
                        <label for="hari" class="form-label">Hari</label>
                        <select class="form-select" id="hari" name="hari" required>
                            <option value="">-- Pilih Hari --</option>
                            <option value="Senin">Senin</option>
                            <option value="Selasa">Selasa</option>
                            <option value="Rabu">Rabu</option>
                            <option value="Kamis">Kamis</option>
                            <option value="Jumat">Jumat</option>
                            <option value="Sabtu">Sabtu</option>
                        </select>
                        <span id="error-hari" class="form-error"></span>
                    </div>

                    <!-- Jam Mulai -->
                    <div class="form-group mb-3">
                        <label for="jam_mulai" class="form-label">Jam Mulai</label>
                        <input type="time" class="form-control" id="jam_mulai" name="jam_mulai" required>
                        <span id="error-jam_mulai" class="form-error"></span>
                    </div>

                    <!-- Jam Selesai -->
                    <div class="form-group mb-3">
                        <label for="jam_selesai" class="form-label">Jam Selesai</label>
                        <input type="time" class="form-control" id="jam_selesai" name="jam_selesai" required>
                        <span id="error-jam_selesai" class="form-error"></span>
                    </div>

                    <!-- Mapel -->
                    <div class="form-group mb-3">
                        <label for="mapel_id" class="form-label">Mata Pelajaran</label>
                        <select class="form-select" id="mapel_id" name="mapel_id" required>
                            <option value="">-- Pilih Mapel --</option>
                        </select>
                        <span id="error-mapel_id" class="form-error"></span>
                    </div>

                    <!-- Guru -->
                    <div class="form-group mb-3">
                        <label for="guru_id" class="form-label">Guru Pengajar</label>
                        <select class="form-select" id="guru_id" name="guru_id" required>
                            <option value="">-- Pilih Guru --</option>
                        </select>
                        <span id="error-guru_id" class="form-error"></span>
                    </div>

                    <!-- Ruang -->
                    <div class="form-group mb-3">
                        <label for="ruang" class="form-label">Ruang/Kelas</label>
                        <input type="text" class="form-control" id="ruang" name="ruang" placeholder="Contoh: Ruang 101">
                        <span id="error-ruang" class="form-error"></span>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-action="close">Batal</button>
                    <button type="button" id="btn-submit-jadwal" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
    /* Hover kotak jadwal: inner-border putih + bayangan lebih dalam */
    .jadwal-item-google {
        transition: box-shadow 0.15s ease, transform 0.1s ease;
    }
    .jadwal-item-google:hover {
        box-shadow: inset 0 0 0 3px rgba(255, 255, 255, 0.95),
            0 4px 10px rgba(0, 0, 0, 0.28) !important;
    }

    /* Popup detail jadwal */
    #jadwal-detail-overlay {
        position: fixed;
        inset: 0;
        background: rgba(0, 0, 0, 0.55);
        z-index: 10500;
        display: flex;
        align-items: center;
        justify-content: center;
        animation: jadwalDetailFade 0.15s ease-out;
    }
    @keyframes jadwalDetailFade {
        from { opacity: 0; }
        to { opacity: 1; }
    }
    #jadwal-detail-popup {
        background: #fff;
        border-radius: 12px;
        padding: 1.25rem 1.5rem;
        max-width: 360px;
        width: calc(100% - 2rem);
        box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
        animation: jadwalDetailSlide 0.15s ease-out;
    }
    @keyframes jadwalDetailSlide {
        from { transform: translateY(20px); opacity: 0; }
        to { transform: translateY(0); opacity: 1; }
    }
    #jadwal-detail-popup .jd-row {
        display: flex;
        justify-content: space-between;
        gap: 1rem;
        padding: 0.45rem 0;
        border-bottom: 1px dashed #e2e8f0;
        font-size: 0.9rem;
    }
    #jadwal-detail-popup .jd-row:last-of-type { border-bottom: none; }
    #jadwal-detail-popup .jd-label { color: #64748b; white-space: nowrap; }
    #jadwal-detail-popup .jd-value { font-weight: 600; color: #1e293b; text-align: right; }
</style>

<?php $csrfToken = $_SESSION['csrf_token'] ?? ''; ?>

<!-- MODAL: Catat Sesi Mengajar -->
<div id="modal-sesi" class="modal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">▶️ Catat Sesi Mengajar</h5>
                <button type="button" class="btn-close" data-action="close-sesi"></button>
            </div>
            <div class="modal-body">
                <div id="sesi-error" class="alert alert-danger py-2"
                     style="display: none; margin-bottom: 12px;"></div>
                <input type="hidden" id="sesi-csrf" value="<?= htmlspecialchars($csrfToken); ?>">
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label class="form-label">Jadwal *</label>
                        <select id="sesi-jadwal" class="form-select" required></select>
                        <small class="text-muted" id="sesi-jadwal-info"></small>
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label">Tanggal *</label>
                        <input type="date" id="sesi-tanggal" class="form-control"
                               value="<?= date('Y-m-d'); ?>" required>
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label">Jam (otomatis dari jadwal)</label>
                        <div class="d-flex gap-1">
                            <input type="time" id="sesi-jam-mulai" class="form-control">
                            <input type="time" id="sesi-jam-selesai" class="form-control">
                        </div>
                    </div>
                </div>

                <hr>
                <h6>👥 Kehadiran Siswa</h6>
                <div id="sesi-siswa-loading" class="text-muted small">Memuat daftar siswa…</div>
                <div id="sesi-siswa-list" style="max-height: 240px; overflow-y: auto;
                     border: 1px solid #dee2e6; border-radius: 8px; padding: 8px;
                     display: none;"></div>

                <hr>
                <h6>📖 Catatan Materi <small class="text-muted fw-normal">(opsional — boleh dikosongkan)</small></h6>
                <div class="row g-2">
                    <div class="col-6 col-md-3">
                        <input type="text" id="sesi-bab" class="form-control form-control-sm"
                               placeholder="Bab">
                    </div>
                    <div class="col-6 col-md-3">
                        <input type="text" id="sesi-subbab" class="form-control form-control-sm"
                               placeholder="Sub Bab">
                    </div>
                    <div class="col-6 col-md-3">
                        <input type="text" id="sesi-topik" class="form-control form-control-sm"
                               placeholder="Topik">
                    </div>
                    <div class="col-6 col-md-3">
                        <input type="text" id="sesi-ringkasan" class="form-control form-control-sm"
                               placeholder="Ringkasan singkat">
                    </div>
                </div>

                <hr>
                <h6>📷 Foto Ruangan Kelas <small class="text-muted fw-normal">(opsional)</small></h6>
                <div id="sesi-kamera-area">
                    <video id="sesi-kamera-video" autoplay playsinline muted
                           style="width: 100%; max-width: 420px; border-radius: 8px;
                            background: #000; display: none;"></video>
                    <canvas id="sesi-kamera-canvas" style="display: none;"></canvas>
                    <img id="sesi-foto-preview" alt="Preview foto kelas"
                         style="width: 100%; max-width: 420px; border-radius: 8px; display: none;">
                    <div class="mt-2 d-flex gap-2 flex-wrap">
                        <button type="button" class="btn btn-primary btn-sm" id="btn-buka-kamera">
                            📷 Buka Kamera
                        </button>
                        <button type="button" class="btn btn-success btn-sm" id="btn-ambil-foto"
                                style="display: none;">📸 Ambil Foto</button>
                        <button type="button" class="btn btn-secondary btn-sm" id="btn-tutup-kamera"
                                style="display: none;">✕ Tutup Kamera</button>
                    </div>
                    <div id="sesi-kamera-error" class="text-danger small mt-1" style="display: none;"></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-action="close-sesi">Batal</button>
                <button type="button" class="btn btn-success" id="btn-simpan-sesi">💾 Simpan Sesi</button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL: Jadwal Tidak Dilaksanakan (izin) -->
<div id="modal-izin" class="modal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">🚫 Jadwal Tidak Dilaksanakan</h5>
                <button type="button" class="btn-close" data-action="close-izin"></button>
            </div>
            <div class="modal-body">
                <div id="izin-error" class="alert alert-danger py-2"
                     style="display: none; margin-bottom: 12px;"></div>
                <input type="hidden" id="izin-csrf" value="<?= htmlspecialchars($csrfToken); ?>">
                <div class="mb-3">
                    <label class="form-label">Jadwal (opsional — durasi diambil otomatis)</label>
                    <select id="izin-jadwal" class="form-select"></select>
                </div>
                <div class="row g-3">
                    <div class="col-6">
                        <label class="form-label">Tanggal *</label>
                        <input type="date" id="izin-tanggal" class="form-control"
                               value="<?= date('Y-m-d'); ?>" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label">Tipe *</label>
                        <select id="izin-tipe" class="form-select" required>
                            <option value="sakit">🤒 Sakit</option>
                            <option value="izin_resmi">📄 Izin Resmi</option>
                            <option value="izin_pribadi">🗓️ Izin Pribadi</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Keterangan</label>
                        <input type="text" id="izin-keterangan" class="form-control"
                               placeholder="Contoh: rapat dinas, undangan…">
                    </div>
                    <div class="col-6" id="izin-durasi-wrap" style="display: none;">
                        <label class="form-label">Durasi (menit) *</label>
                        <input type="number" id="izin-durasi" class="form-control" min="15"
                               step="15" value="45">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-action="close-izin">Batal</button>
                <button type="button" class="btn btn-danger" id="btn-simpan-izin">💾 Simpan</button>
            </div>
        </div>
    </div>
</div>

<script src="/assets/js/modules/mengajar.js"></script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>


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
    </div>
</div>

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

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>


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
     data-role="<?= htmlspecialchars($appData['role']) ?>"
     data-kelas='<?= htmlspecialchars(json_encode($appData['kelas']), ENT_QUOTES) ?>'
     data-mapel='<?= htmlspecialchars(json_encode($appData['mapel']), ENT_QUOTES) ?>'
     data-tahun-ajaran='<?= htmlspecialchars(json_encode($appData['tahunAjaran']), ENT_QUOTES) ?>'
     data-current-filter='<?= htmlspecialchars(json_encode($appData['currentFilter']), ENT_QUOTES) ?>'
     data-locked-filter='<?= htmlspecialchars(json_encode($appData['lockedFilter']), ENT_QUOTES) ?>'
     data-jadwal='<?= htmlspecialchars(json_encode($appData['jadwal']), ENT_QUOTES) ?>'>
</div>

<div class="page-header">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h1 class="page-title">📅 <?= htmlspecialchars($title) ?></h1>
            <?php if (!$isAdmin) :
                ?>
                <p class="text-muted">Jadwal mengajar Anda</p>
                <?php
            endif; ?>
        </div>
        
        <div class="d-flex align-items-center gap-2">
            <!-- Toggle View Mode -->
            <div class="btn-group" role="group">
                <button type="button" class="btn btn-outline-primary" id="btn-view-tabel">
                    📋 Tabel
                </button>
                <button type="button" class="btn btn-outline-primary active" id="btn-view-grid">
                    📊 Grid
                </button>
            </div>

            <?php if ($isAdmin) :
                ?>
                <button type="button" class="btn btn-primary" id="btn-tambah-jadwal">
                    ➕ Tambah Jadwal
                </button>
                <?php
            endif; ?>
        </div>
    </div>
</div>

<!-- Filter Controls -->
<div class="card mb-4">
    <div class="card-body">
        <h5 class="card-title">🔍 Filter</h5>
        <div class="row g-3" id="filter-controls">
            <!-- Filter Kelas -->
            <div class="col-md-3">
                <label for="filter-kelas" class="form-label">Kelas</label>
                <?php if ($isAdmin) :
                    ?>
                    <select class="form-select" id="filter-kelas" name="kelas_id">
                        <option value="">-- Semua Kelas --</option>
                        <?php foreach ($kelas as $k) :
                            ?>
                            <option value="<?= $k['id'] ?>" <?= ($filter['kelas_id'] ?? 0) == $k['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($k['nama_kelas']) ?>
                            </option>
                            <?php
                        endforeach; ?>
                    </select>
                    <?php
                else :
                    ?>
                    <input type="text" class="form-control" value="Jadwal Saya" readonly>
                    <?php
                endif; ?>
            </div>

            <!-- Filter Hari -->
            <div class="col-md-2">
                <label for="filter-hari" class="form-label">Hari</label>
                <select class="form-select" id="filter-hari" name="hari">
                    <option value="">-- Semua Hari --</option>
                    <?php foreach ($hariList as $hari) :
                        ?>
                        <option value="<?= $hari ?>" <?= ($filter['hari'] ?? '') === $hari ? 'selected' : '' ?>>
                            <?= $hari ?>
                        </option>
                        <?php
                    endforeach; ?>
                </select>
            </div>

            <!-- Filter Tahun Ajaran -->
            <div class="col-md-3">
                <label for="filter-tahun-ajaran" class="form-label">Tahun Ajaran</label>
                <select class="form-select" id="filter-tahun-ajaran" name="tahun_ajaran_id">
                    <?php foreach ($tahunAjaran as $ta) :
                        ?>
                        <option value="<?= $ta['id'] ?>" <?= ($filter['tahun_ajaran_id'] ?? $tahunAjaranAktif['id'] ?? 0) == $ta['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($ta['tahun']) ?> - Semester <?= $ta['semester'] ?>
                            <?= $ta['is_active'] ? ' (Aktif)' : '' ?>
                        </option>
                        <?php
                    endforeach; ?>
                </select>
            </div>

            <!-- Tombol Filter & Reset -->
            <div class="col-md-2 d-flex align-items-end gap-2">
                <button type="button" class="btn btn-primary w-100" id="btn-apply-filter">
                    🔎 Filter
                </button>
                <button type="button" class="btn btn-outline-secondary w-100" id="btn-reset-filter">
                    ↺ Reset
                </button>
            </div>
        </div>
    </div>
</div>

<!-- VIEW 1: TABEL MODE (default hidden) -->
<div id="view-tabel" style="display: none;">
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

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>


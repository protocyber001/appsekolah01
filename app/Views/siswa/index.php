<?php

/**
 * View: Daftar Siswa
 * Data dari Controller: $siswa (array), $kelas (array), $flash (string)
 */
?>

<!-- Flash Message (jika ada) -->
<?php if (!empty($flash)) :
    ?>
    <div class="alert alert-success" data-auto-dismiss="5000">
        <?= htmlspecialchars($flash, ENT_QUOTES, 'UTF-8'); ?>
    </div>
    <?php
endif; ?>

<!-- Container utama dengan data kelas dalam data attribute -->
<div id="siswa-app" 
     data-kelas='<?= htmlspecialchars(json_encode($kelas), ENT_QUOTES, 'UTF-8'); ?>'
     data-tahun-ajaran='<?= htmlspecialchars(json_encode($tahunAjaran), ENT_QUOTES, 'UTF-8'); ?>'
     data-tahun-ajaran-aktif='<?= (int) ($tahunAjaranAktif['id'] ?? 0); ?>'
     data-saved-search='<?= htmlspecialchars($savedFilters['search'] ?? '', ENT_QUOTES, 'UTF-8'); ?>'
     data-saved-kelas-id='<?= (int) ($savedFilters['kelas_id'] ?? 0); ?>'
     data-saved-tahun-ajaran-id='<?= (int) ($savedFilters['tahun_ajaran_id'] ?? 0); ?>'>

    <!-- Page Header -->
    <div class="page-header">
        <div class="page-header-left">
            <h1>Data Siswa</h1>
            <p>Kelola seluruh data siswa sekolah</p>
        </div>
        <div class="page-header-right">
            <a href="/siswa/tambah" class="btn btn-primary">
                + Tambah Siswa
            </a>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="filter-bar">
        <div class="filter-group">
            <input type="text" 
                   id="search-siswa" 
                   class="form-control" 
                   placeholder="Cari nama atau NISN...">
        </div>
        <div class="filter-group">
            <select id="filter-kelas" class="form-control">
                <option value="">— Semua Kelas —</option>
                <?php foreach ($kelas as $k) :
                    ?>
                    <option value="<?= (int) $k['id']; ?>">
                        <?= htmlspecialchars($k['nama_kelas'], ENT_QUOTES, 'UTF-8'); ?>
                    </option>
                    <?php
                endforeach; ?>
            </select>
        </div>
        <div class="filter-group">
            <select id="filter-tahun-ajaran" class="form-control">
                <option value="">— Semua Tahun Ajaran —</option>
                <?php foreach ($tahunAjaran as $ta) :
                    ?>
                    <option value="<?= (int) $ta['id']; ?>" <?= ($tahunAjaranAktif['id'] ?? null) == $ta['id'] ? 'selected' : ''; ?>>
                        <?= htmlspecialchars($ta['tahun'], ENT_QUOTES, 'UTF-8'); ?> - Semester <?= (int) $ta['semester']; ?>
                        <?= $ta['is_active'] ? ' (Aktif)' : ''; ?>
                    </option>
                    <?php
                endforeach; ?>
            </select>
        </div>
        <div class="filter-group">
            <button type="button" id="btn-reset" class="btn btn-outline">
                Reset
            </button>
        </div>
    </div>

    <!-- Bulk Action Section (hidden by default) -->
    <div id="bulk-action-section" style="display: none;" class="bulk-action-section">
        <div class="bulk-action-content">
            <span class="bulk-action-text">
                <span id="bulk-selected-count">0</span> siswa dipilih
            </span>
            <div class="bulk-action-buttons">
                <button type="button" id="btn-bulk-update-tahun-ajaran" class="btn btn-info">
                    📅 Update Tahun Ajaran
                </button>
                <button type="button" id="btn-bulk-update-tahun-ajaran-to-all" class="btn btn-info" style="display: none;">
                    📅 Update Tahun Ajaran ke semua siswa
                </button>
            </div>
        </div>
    </div>

    <!-- Tabel Siswa -->
    <div class="table-responsive">
        <table class="data-table" id="tabel-siswa">
            <thead>
                <tr>
                    <th width="40"><input type="checkbox" id="checkbox-select-all" class="form-check-input"></th>
                    <th width="50">No</th>
                    <th>NISN</th>
                    <th>Nama</th>
                    <th>Kelas</th>
                    <th>JK</th>
                    <th>Tahun Ajaran</th>
                    <th>Status</th>
                    <th width="150">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <!-- Loading skeleton awal -->
                <tr class="loading-row">
                    <td colspan="9" class="text-center">
                        <div class="spinner"></div>
                        <p>Memuat data...</p>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <div id="pagination-siswa" class="pagination"></div>

</div>

<!-- Modal Konfirmasi Hapus (Pindah ke Gudang) -->
<div id="modal-hapus" class="modal-overlay">
    <div class="modal-box">
        <div class="modal-header">
            <h3 class="modal-title">Konfirmasi Hapus</h3>
            <button type="button" class="modal-close" data-action="close">&times;</button>
        </div>
        <div class="modal-body">
            <p class="modal-message">
                Apakah Anda yakin ingin menghapus siswa <strong id="modal-nama-siswa"></strong>?
            </p>
            <p class="text-danger">Data yang dihapus tidak dapat dikembalikan.</p>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-outline" data-action="close">Batal</button>
            <button type="button" class="btn btn-danger" id="btn-confirm-hapus">Hapus</button>
        </div>
    </div>
</div>
<!-- Modal Update Tahun Ajaran -->
<div id="modal-update-tahun-ajaran" class="modal-overlay">
    <div class="modal-box">
        <div class="modal-header">
            <h3 class="modal-title">Update Tahun Ajaran</h3>
            <button type="button" class="modal-close" data-action="close">&times;</button>
        </div>
        <div class="modal-body">
            <p>
                Update tahun ajaran untuk siswa: <strong id="modal-update-tahun-ajaran-nama"></strong>
            </p>
            <div class="form-group">
                <label for="modal-tahun-ajaran-select">Pilih Tahun Ajaran:</label>
                <select id="modal-tahun-ajaran-select" class="form-control">
                    <option value="">— Pilih Tahun Ajaran —</option>
                    <?php foreach ($tahunAjaran as $ta) :
                        ?>
                        <option value="<?= (int) $ta['id']; ?>">
                            <?= htmlspecialchars($ta['tahun'], ENT_QUOTES, 'UTF-8'); ?> - Semester <?= (int) $ta['semester']; ?>
                            <?= $ta['is_active'] ? ' (Aktif)' : ''; ?>
                        </option>
                        <?php
                    endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                    <input type="checkbox" id="modal-naik-kelas">
                    <span><strong>Naik kelas</strong> (tingkat + 1, mis. 7A → 8A)</span>
                </label>
                <small class="text-muted" style="display: block; margin-top: 4px;">
                    Kelas tujuan dicari otomatis dari nama kelas: angka tingkat +1 dengan
                    akhiran sama. Siswa di kelas tertinggi / tanpa kelas cocok akan
                    dilewati dan dilaporkan.
                </small>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-outline" data-action="close">Batal</button>
            <button type="button" class="btn btn-success" id="btn-update-tahun-ajaran-confirm">Update</button>
        </div>
    </div>
</div>

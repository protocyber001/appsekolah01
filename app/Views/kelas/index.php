<?php

/**
 * View: Daftar Kelas
 * Data dari Controller: $kelas (array), $tahun_ajaran_aktif (array|false), $flash (string)
 */

?>

<!-- Flash Message (jika ada) -->
<?php if (!empty($flash)) :
    ?>
    <div class="alert alert-success" data-auto-dismiss="5000">
        <?= htmlspecialchars($flash, ENT_QUOTES, 'UTF-8') ?>
    </div>
    <?php
endif; ?>

<!-- Container utama -->
<div id="kelas-app">

    <!-- Page Header -->
    <div class="page-header">
        <div class="page-header-left">
            <h1>Data Kelas</h1>
            <p>Kelola seluruh data kelas dan rombongan belajar</p>
            
            <!-- Badge: Tahun Ajaran Aktif -->
            <?php if ($tahun_ajaran_aktif) :
                ?>
                <div style="margin-top: 8px;">
                    <span class="badge badge-info">
                        📅 Tahun Ajaran Aktif: <?= htmlspecialchars($tahun_ajaran_aktif['tahun'], ENT_QUOTES, 'UTF-8') ?>
                        (Semester <?= htmlspecialchars($tahun_ajaran_aktif['semester'], ENT_QUOTES, 'UTF-8') ?>)
                    </span>
                </div>
                <?php
            else :
                ?>
                <div style="margin-top: 8px;">
                    <span class="badge badge-warning">⚠️ Tidak Ada Tahun Ajaran Aktif</span>
                </div>
                <?php
            endif; ?>
        </div>
        <div class="page-header-right">
            <a href="<?= url('/kelas/tambah') ?>" class="btn btn-primary">
                + Tambah Kelas
            </a>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="filter-bar">
        <div class="filter-group">
            <input type="text"
                   id="search-kelas"
                   class="form-control"
                   placeholder="Cari nama kelas...">
        </div>
        <div class="filter-group">
            <button type="button" id="btn-reset" class="btn btn-outline">
                Reset
            </button>
        </div>
    </div>

    <!-- Tabel Kelas -->
    <div class="table-responsive">
        <table class="data-table" id="tabel-kelas">
            <thead>
                <tr>
                    <th width="50">No</th>
                    <th>Nama Kelas</th>
                    <th>Tingkat</th>
                    <th>Jurusan</th>
                    <th width="80">Kapasitas</th>
                    <th width="80">Siswa</th>
                    <th width="150">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <!-- Loading skeleton awal -->
                <tr class="loading-row">
                    <td colspan="7" class="text-center">
                        <div class="spinner"></div>
                        <p>Memuat data...</p>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <div id="pagination-kelas" class="pagination"></div>

</div>

<!-- Modal Konfirmasi Hapus (Pindah ke Gudang) -->
<div id="modal-hapus" class="modal-overlay">
    <div class="modal-box">
        <div class="modal-header">
            <h3 class="modal-title">Pindah ke Gudang?</h3>
            <button type="button" class="modal-close" data-action="close">&times;</button>
        </div>
        <div class="modal-body">
            <p class="modal-message">
                Data kelas <strong id="modal-nama-kelas"></strong> akan dipindahkan ke Gudang.
            </p>
            <p class="text-muted">Data tidak akan hilang dan dapat dikembalikan kapan saja oleh Admin.</p>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-outline" data-action="close">Batal</button>
            <button type="button" class="btn btn-warning" id="btn-confirm-hapus">🗑️ Pindah ke Gudang</button>
        </div>
    </div>
</div>

<!-- Modal Konfirmasi Hapus (Pindah ke Gudang) -->
<div id="modal-hapus" class="modal-overlay">
    <div class="modal-box">
        <div class="modal-header">
            <h3 class="modal-title">Pindah ke Gudang?</h3>
            <button type="button" class="modal-close" data-action="close">&times;</button>
        </div>
        <div class="modal-body">
            <p class="modal-message">
                Data kelas <strong id="modal-nama-kelas"></strong> akan dipindahkan ke Gudang.
            </p>
            <p class="text-muted">Data tidak akan hilang dan dapat dikembalikan kapan saja oleh Admin.</p>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-outline" data-action="close">Batal</button>
            <button type="button" class="btn btn-warning" id="btn-confirm-hapus">🗑️ Pindah ke Gudang</button>
        </div>
    </div>
</div>

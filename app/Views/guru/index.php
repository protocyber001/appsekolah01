<?php

/**
 * View: Daftar Guru
 * Data dari Controller: $guru (array), $flash (string)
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
<div id="guru-app">

    <!-- Page Header -->
    <div class="page-header">
        <div class="page-header-left">
            <h1>Data Guru</h1>
            <p>Kelola seluruh data guru dan pengampu mata pelajaran</p>
        </div>
        <div class="page-header-right">
            <a href="<?= url('/guru/tambah') ?>" class="btn btn-primary">
                + Tambah Guru
            </a>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="filter-bar">
        <div class="filter-group">
            <input type="text" 
                   id="search-guru" 
                   class="form-control" 
                   placeholder="Cari nama atau NIP...">
        </div>
        <div class="filter-group">
            <button type="button" id="btn-reset" class="btn btn-outline">
                Reset
            </button>
        </div>
    </div>

    <!-- Tabel Guru -->
    <div class="table-responsive">
        <table class="data-table" id="tabel-guru">
            <thead>
                <tr>
                    <th width="50">No</th>
                    <th width="80">Foto</th>
                    <th>NIP</th>
                    <th>Nama</th>
                    <th>Mapel Diampu</th>
                    <th width="50">JK</th>
                    <th>Wali Kelas Diampu</th>
                    <th width="80">Status</th>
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
    <div id="pagination-guru" class="pagination"></div>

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
                Apakah Anda yakin ingin menghapus guru <strong id="modal-nama-guru"></strong>?
            </p>
            <p class="text-danger">Data yang dihapus tidak dapat dikembalikan.</p>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-outline" data-action="close">Batal</button>
            <button type="button" class="btn btn-danger" id="btn-confirm-hapus">Hapus</button>
        </div>
    </div>
</div>

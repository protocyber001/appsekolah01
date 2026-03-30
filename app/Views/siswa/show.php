<?php

/**
 * View: Detail Siswa (Read-Only)
 * Data dari Controller: $siswa (array dengan data lengkap)
 */

?>

<div class="page-header">
    <div class="page-header-left">
        <h1>Detail Siswa</h1>
        <p>Data: <strong><?= htmlspecialchars($siswa['nama_lengkap'], ENT_QUOTES, 'UTF-8') ?></strong></p>
    </div>
    <div class="page-header-right">
        <a href="/siswa/{$siswa['id']}/edit" class="btn btn-primary">
            ✏️ Edit Data
        </a>
        <a href="/siswa" class="btn btn-outline">&larr; Kembali</a>
    </div>
</div>

<div class="detail-card">
    <div class="form-tabs">
        <div class="tab-nav">
            <button type="button" class="tab-btn active" data-tab="akun">
                📋 Informasi Akun Login
            </button>
            <button type="button" class="tab-btn" data-tab="data-siswa">
                👤 Data Siswa
            </button>
            <button type="button" class="tab-btn" data-tab="orang-tua">
                👨‍👩‍👧 Data Orang Tua
            </button>
            <button type="button" class="tab-btn" data-tab="foto">
                📷 Foto Siswa
            </button>
            <button type="button" class="tab-btn" data-tab="tambahan">
                ℹ️ Informasi Tambahan
            </button>
        </div>

        <!-- Tab 1: Informasi Akun Login -->
        <div class="tab-pane active" data-tab="akun">
            <div class="table-responsive">
                <table class="detail-table">
                    <tr>
                        <th>Nama Lengkap</th>
                        <td><?= htmlspecialchars($siswa['nama_lengkap'], ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                    <tr>
                        <th>Email</th>
                        <td><?= htmlspecialchars($siswa['email'], ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                    <tr>
                        <th>Role</th>
                        <td><span class="badge badge-info">Siswa</span></td>
                    </tr>
                </table>
            </div>
        </div>

        <!-- Tab 2: Data Siswa -->
        <div class="tab-pane" data-tab="data-siswa">
            <div class="table-responsive">
                <table class="detail-table">
                    <tr>
                        <th>NISN</th>
                        <td><?= htmlspecialchars($siswa['nisn'], ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                    <tr>
                        <th>NIS</th>
                        <td><?= htmlspecialchars($siswa['nis'], ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                    <tr>
                        <th>Jenis Kelamin</th>
                        <td><?= htmlspecialchars($siswa['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan', ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                    <tr>
                        <th>Kelas</th>
                        <td>
                            <?php if (!empty($siswa['nama_kelas'])) :
                                ?>
                                <span class="badge badge-primary">
                                    <?= htmlspecialchars($siswa['nama_kelas'], ENT_QUOTES, 'UTF-8') ?>
                                </span>
                                <?php
                            else :
                                ?>
                                <span class="text-muted">Belum ditentukan</span>
                                <?php
                            endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <th>Tempat Lahir</th>
                        <td><?= htmlspecialchars($siswa['tempat_lahir'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                    <tr>
                        <th>Tanggal Lahir</th>
                        <td><?= isset($siswa['tanggal_lahir']) ? date('d M Y', strtotime($siswa['tanggal_lahir'])) : '-' ?></td>
                    </tr>
                    <tr>
                        <th>Agama</th>
                        <td><?= htmlspecialchars($siswa['agama'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                    <tr>
                        <th>No HP Siswa</th>
                        <td><?= htmlspecialchars($siswa['no_hp'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                    <tr>
                        <th>Alamat Lengkap</th>
                        <td><?= nl2br(htmlspecialchars($siswa['alamat'] ?? '-', ENT_QUOTES, 'UTF-8')) ?></td>
                    </tr>
                </table>
            </div>
        </div>

        <!-- Tab 3: Data Orang Tua -->
        <div class="tab-pane" data-tab="orang-tua">
            <div class="table-responsive">
                <table class="detail-table">
                    <tr>
                        <th>Nama Ayah</th>
                        <td><?= htmlspecialchars($siswa['nama_ayah'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                    <tr>
                        <th>Nama Ibu</th>
                        <td><?= htmlspecialchars($siswa['nama_ibu'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                    <tr>
                        <th>Pekerjaan Ayah</th>
                        <td><?= htmlspecialchars($siswa['pekerjaan_ayah'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                    <tr>
                        <th>Pekerjaan Ibu</th>
                        <td><?= htmlspecialchars($siswa['pekerjaan_ibu'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                    <tr>
                        <th>No HP Orang Tua</th>
                        <td><?= htmlspecialchars($siswa['no_hp_ortu'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                </table>
            </div>
        </div>

        <!-- Tab 4: Foto Siswa -->
        <div class="tab-pane" data-tab="foto">
            <div class="detail-foto-display">
                <img src="<?= !empty($siswa['foto']) ? url('/uploads/foto_siswa/' . htmlspecialchars($siswa['foto'], ENT_QUOTES, 'UTF-8')) : '#' ?>" 
                     alt="Foto <?= htmlspecialchars($siswa['nama_lengkap'], ENT_QUOTES, 'UTF-8') ?>" 
                     class="foto-detail" style="max-width: 300px; margin: 0 auto; display: <?= empty($siswa['foto']) ? 'none' : 'block' ?>;"
                     onerror="if(this.nextElementSibling) this.nextElementSibling.style.display='block'; this.style.display='none';">
                <div class="foto-placeholder" style="width: 200px; height: 200px; margin: 0 auto; background-color: #f0f0f0; border-radius: 8px; display: flex; align-items: center; justify-content: center; <?= empty($siswa['foto']) ? '' : 'display:none;' ?>">
                    <span style="font-size: 64px; color: #ddd;">📷</span>
                </div>
                <p style="text-align: center; margin-top: 10px; color: <?= empty($siswa['foto']) ? '#999' : '#666' ?>; font-size: 14px;">
                    <?= !empty($siswa['foto']) ? 'Foto ' . htmlspecialchars($siswa['nama_lengkap'], ENT_QUOTES, 'UTF-8') : 'Foto belum diunggah' ?>
                </p>
            </div>
        </div>

        <!-- Tab 5: Informasi Tambahan -->
        <div class="tab-pane" data-tab="tambahan">
            <div class="table-responsive">
                <table class="detail-table">
                    <tr>
                        <th>Tanggal Masuk</th>
                        <td><?= isset($siswa['tanggal_masuk']) ? date('d M Y', strtotime($siswa['tanggal_masuk'])) : '-' ?></td>
                    </tr>
                    <tr>
                        <th>Status</th>
                        <td>
                            <span class="badge badge-<?= $siswa['status'] === 'aktif' ? 'success' : ($siswa['status'] === 'alumni' ? 'secondary' : 'warning') ?>">
                                <?= ucfirst($siswa['status']) ?>
                            </span>
                        </td>
                    </tr>
                    <tr>
                        <th>Terakhir Update</th>
                        <td><?= isset($siswa['updated_at']) ? date('d M Y H:i', strtotime($siswa['updated_at'])) : '-' ?></td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- JavaScript untuk Tab Navigation -->
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const tabButtons = document.querySelectorAll('.tab-btn');
        const tabPanes = document.querySelectorAll('.tab-pane');

        tabButtons.forEach(button => {
            button.addEventListener('click', function() {
                const targetTab = this.getAttribute('data-tab');

                // Hapus active dari semua tab
                tabButtons.forEach(btn => btn.classList.remove('active'));
                tabPanes.forEach(pane => pane.classList.remove('active'));

                // Tambah active ke yang dipilih
                this.classList.add('active');
                document.querySelector(`.tab-pane[data-tab="${targetTab}"]`).classList.add('active');
            });
        });
    });
</script>

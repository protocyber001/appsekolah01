<?php

/**
 * View: Detail Siswa (Read-Only)
 * Data dari Controller: $siswa (array dengan data lengkap)
 */
?>

<div class="detail-page">
<div class="page-header">
    <div class="page-header-left">
        <h1>Detail Siswa</h1>
        <p>Informasi lengkap siswa <?= htmlspecialchars($siswa['nama_lengkap'], ENT_QUOTES, 'UTF-8'); ?></p>
    </div>
    <div class="page-header-right">
        <a href="<?= url('/siswa/' . (int) $siswa['id'] . '/edit'); ?>" class="btn btn-primary">
            Edit
        </a>
        <a href="<?= url('/siswa'); ?>" class="btn btn-outline">Kembali</a>
    </div>
</div>

<div class="detail-tabs">
        <div class="tab-nav">
            <button type="button" class="tab-btn active" data-tab="akun">
                Informasi Akun
            </button>
            <button type="button" class="tab-btn" data-tab="data-siswa">
                Data Siswa
            </button>
            <button type="button" class="tab-btn" data-tab="orang-tua">
                Data Orang Tua
            </button>
            <button type="button" class="tab-btn" data-tab="foto">
                Foto
            </button>
            <button type="button" class="tab-btn" data-tab="tambahan">
                Informasi Tambahan
            </button>
        </div>

        <!-- Tab 1: Informasi Akun Login -->
        <div class="tab-pane active" data-tab="akun">
            <div class="table-responsive">
                <table class="detail-table">
                    <tr>
                        <th>Nama Lengkap</th>
                        <td><?= htmlspecialchars($siswa['nama_lengkap'], ENT_QUOTES, 'UTF-8'); ?></td>
                    </tr>
                    <tr>
                        <th>Email</th>
                        <td><?= htmlspecialchars($siswa['email'], ENT_QUOTES, 'UTF-8'); ?></td>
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
                        <td><?= htmlspecialchars($siswa['nisn'], ENT_QUOTES, 'UTF-8'); ?></td>
                    </tr>
                    <tr>
                        <th>NIS</th>
                        <td><?= htmlspecialchars($siswa['nis'], ENT_QUOTES, 'UTF-8'); ?></td>
                    </tr>
                    <tr>
                        <th>Jenis Kelamin</th>
                        <td><?= htmlspecialchars($siswa['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan', ENT_QUOTES, 'UTF-8'); ?></td>
                    </tr>
                    <tr>
                        <th>Kelas</th>
                        <td>
                            <?php if (!empty($siswa['nama_kelas'])) :
                                ?>
                                <span class="badge badge-primary">
                                    <?= htmlspecialchars($siswa['nama_kelas'], ENT_QUOTES, 'UTF-8'); ?>
                                </span>
                                <?php else :
                                    ?>
                                <span class="text-muted">Belum ditentukan</span>
                                <?php
                                endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <th>Tempat Lahir</th>
                        <td><?= htmlspecialchars($siswa['tempat_lahir'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                    </tr>
                    <tr>
                        <th>Tanggal Lahir</th>
                        <td><?= isset($siswa['tanggal_lahir']) ? date('d M Y', strtotime($siswa['tanggal_lahir'])) : '-'; ?></td>
                    </tr>
                    <tr>
                        <th>Agama</th>
                        <td><?= htmlspecialchars($siswa['agama'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                    </tr>
                    <tr>
                        <th>No HP Siswa</th>
                        <td><?= htmlspecialchars($siswa['no_hp'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                    </tr>
                    <tr>
                        <th>Alamat Lengkap</th>
                        <td><?= nl2br(htmlspecialchars($siswa['alamat'] ?? '-', ENT_QUOTES, 'UTF-8')); ?></td>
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
                        <td><?= htmlspecialchars($siswa['nama_ayah'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                    </tr>
                    <tr>
                        <th>Nama Ibu</th>
                        <td><?= htmlspecialchars($siswa['nama_ibu'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                    </tr>
                    <tr>
                        <th>Pekerjaan Ayah</th>
                        <td><?= htmlspecialchars($siswa['pekerjaan_ayah'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                    </tr>
                    <tr>
                        <th>Pekerjaan Ibu</th>
                        <td><?= htmlspecialchars($siswa['pekerjaan_ibu'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                    </tr>
                    <tr>
                        <th>No HP Orang Tua</th>
                        <td><?= htmlspecialchars($siswa['no_hp_ortu'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                    </tr>
                </table>
            </div>
        </div>

        <!-- Tab 4: Foto Siswa -->
        <div class="tab-pane" data-tab="foto">
            <div class="detail-photo-block">
                <?php if (!empty($siswa['foto'])) : ?>
                    <img src="<?= htmlspecialchars(fotoUrl((string) $siswa['foto'], 'siswa'), ENT_QUOTES, 'UTF-8'); ?>"
                         alt="Foto <?= htmlspecialchars($siswa['nama_lengkap'], ENT_QUOTES, 'UTF-8'); ?>"
                         class="detail-photo-lg"
                         onerror="this.style.display='none'; document.getElementById('siswa-photo-fallback').style.display='flex';">
                <?php endif; ?>
                <div id="siswa-photo-fallback" class="detail-photo-placeholder" style="<?= !empty($siswa['foto']) ? 'display:none;' : ''; ?>">
                    <span>Foto belum diunggah</span>
                </div>
                <p class="detail-photo-caption">
                    <?= !empty($siswa['foto']) ? 'Foto ' . htmlspecialchars($siswa['nama_lengkap'], ENT_QUOTES, 'UTF-8') : 'Foto belum diunggah'; ?>
                </p>
            </div>
        </div>

        <!-- Tab 5: Informasi Tambahan -->
        <div class="tab-pane" data-tab="tambahan">
            <div class="table-responsive">
                <table class="detail-table">
                    <tr>
                        <th>Tanggal Masuk</th>
                        <td><?= isset($siswa['tanggal_masuk']) ? date('d M Y', strtotime($siswa['tanggal_masuk'])) : '-'; ?></td>
                    </tr>
                    <tr>
                        <th>Status</th>
                        <td>
                            <span class="badge badge-<?= $siswa['status'] === 'aktif' ? 'success' : ($siswa['status'] === 'alumni' ? 'secondary' : 'warning'); ?>">
                                <?= ucfirst($siswa['status']); ?>
                            </span>
                        </td>
                    </tr>
                    <tr>
                        <th>Terakhir Update</th>
                        <td><?= isset($siswa['updated_at']) ? date('d M Y H:i', strtotime($siswa['updated_at'])) : '-'; ?></td>
                    </tr>
                </table>
            </div>
        </div>
</div>
</div>

<!-- JavaScript untuk Tab Navigation -->
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const detailPage = document.querySelector('.detail-page');
        if (!detailPage) return;

        const tabButtons = detailPage.querySelectorAll('.tab-btn');
        const tabPanes = detailPage.querySelectorAll('.tab-pane');

        tabButtons.forEach(button => {
            button.addEventListener('click', function() {
                const targetTab = this.getAttribute('data-tab');

                // Hapus active dari semua tab
                tabButtons.forEach(btn => btn.classList.remove('active'));
                tabPanes.forEach(pane => pane.classList.remove('active'));

                // Tambah active ke yang dipilih
                this.classList.add('active');
                const targetPane = detailPage.querySelector(`.tab-pane[data-tab="${targetTab}"]`);
                if (targetPane) {
                    targetPane.classList.add('active');
                }
            });
        });
    });
</script>

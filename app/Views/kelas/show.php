<?php

/**
 * View: Detail Data Kelas
 * Data dari Controller: $kelas (array), $siswa (array), $jumlah_siswa (int),
 *                       $tahun_ajaran_aktif (array|false)
 */

?>

<div class="page-header">
    <div class="page-header-left">
        <h1>Detail Data Kelas</h1>
        <p>Informasi lengkap kelas <?= htmlspecialchars($kelas['nama_kelas'], ENT_QUOTES, 'UTF-8') ?></p>
        
        <!-- Badge: Tahun Ajaran Aktif -->
        <?php if ($tahun_ajaran_aktif) :
            ?>
            <div style="margin-top: 8px;">
                <span class="badge badge-info">
                    📅 Tahun Ajaran: <?= htmlspecialchars($tahun_ajaran_aktif['tahun'], ENT_QUOTES, 'UTF-8') ?>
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
        <a href="<?= url('/kelas/' . $kelas['id'] . '/edit') ?>" class="btn btn-primary">
            ✏️ Edit
        </a>
        <a href="<?= url('/kelas') ?>" class="btn btn-outline">
            ← Kembali
        </a>
    </div>
</div>

<div class="detail-container">
    <!-- Section: Informasi Kelas -->
    <div class="detail-section">
        <h3 class="detail-section-title">Informasi Kelas</h3>
        <div class="table-responsive">
            <table class="detail-table">
            <tr>
                <th>Nama Kelas</th>
                <td><?= htmlspecialchars($kelas['nama_kelas'], ENT_QUOTES, 'UTF-8') ?></td>
            </tr>
            <tr>
                <th>Tingkat</th>
                <td><?= htmlspecialchars($kelas['tingkat'], ENT_QUOTES, 'UTF-8') ?></td>
            </tr>
            <tr>
                <th>Jurusan</th>
                <td><?= htmlspecialchars($kelas['jurusan'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
            </tr>
            <tr>
                <th>Kapasitas</th>
                <td>
                    <?= (int)$jumlah_siswa ?> / <?= (int)$kelas['kapasitas'] ?> siswa
                    <?php if ($jumlah_siswa >= $kelas['kapasitas']) :
                        ?>
                        <span class="badge badge-danger">Penuh</span>
                        <?php
                    elseif ($jumlah_siswa >= $kelas['kapasitas'] * 0.8) :
                        ?>
                        <span class="badge badge-warning">Hampir Penuh</span>
                        <?php
                    else :
                        ?>
                        <span class="badge badge-success">Tersedia</span>
                        <?php
                    endif; ?>
                </td>
            </tr>
            <tr>
                <th>Wali Kelas</th>
                <td>
                    <?php if ($wali_kelas) : ?>
                        <div style="display: flex; align-items: center; gap: 12px;">
                            <div>
                                <div style="font-weight: 500;">
                                    👨‍🏫 <?= htmlspecialchars($wali_kelas['nama_lengkap'], ENT_QUOTES, 'UTF-8') ?>
                                </div>
                                <?php if (!empty($wali_kelas['email'])) : ?>
                                    <div style="font-size: 0.9em; color: #666;">
                                        📧 <?= htmlspecialchars($wali_kelas['email'], ENT_QUOTES, 'UTF-8') ?>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($wali_kelas['no_hp_guru'])) : ?>
                                    <div style="font-size: 0.9em; color: #666;">
                                        📱 <?= htmlspecialchars($wali_kelas['no_hp_guru'], ENT_QUOTES, 'UTF-8') ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php else : ?>
                        <span style="color: #999;">—  Belum ditentukan</span>
                    <?php endif; ?>
                </td>
            </tr>
        </table>
        </div>
    </div>

    <!-- Section: Informasi Sistem -->
    <div class="detail-section">
        <h3 class="detail-section-title">Informasi Sistem</h3>
        <div class="table-responsive">
            <table class="detail-table">
            <tr>
                <th>Dibuat Pada</th>
                <td><?= date('d F Y, H:i', strtotime($kelas['created_at'])) ?></td>
            </tr>
            <?php if (!empty($kelas['updated_at'])) :
                ?>
            <tr>
                <th>Terakhir Diperbarui</th>
                <td><?= date('d F Y, H:i', strtotime($kelas['updated_at'])) ?></td>
            </tr>
                <?php
            endif; ?>
        </table>        </div>    </div>

    <!-- Section: Daftar Siswa -->
    <div class="detail-section">
        <h3 class="detail-section-title">Daftar Siswa (<?= (int)$jumlah_siswa ?>)</h3>
        <?php if (!empty($siswa)) :
            ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th width="50">No</th>
                            <th>NIS</th>
                            <th>Nama Siswa</th>
                            <th>Jenis Kelamin</th>
                            <th width="80">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($siswa as $i => $s) :
                            ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td><?= htmlspecialchars($s['nis'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($s['nama_lengkap'] ?? $s['nama'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= ($s['jenis_kelamin'] ?? '') === 'L' ? 'Laki-laki' : 'Perempuan' ?></td>
                                <td>
                                    <a href="<?= url('/siswa/' . $s['id']) ?>"
                                       class="btn-icon btn-info"
                                       title="Detail Siswa">
                                        👁️
                                    </a>
                                </td>
                            </tr>
                            <?php
                        endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php
        else :
            ?>
            <p class="text-muted">Belum ada siswa yang terdaftar di kelas ini.</p>
            <?php
        endif; ?>
    </div>
</div>

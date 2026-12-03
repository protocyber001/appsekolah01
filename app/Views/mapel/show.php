<?php

/**
 * View: Detail Mata Pelajaran
 * Data dari Controller: $mapel, $pengampu, $usageCount
 */
$statusBadge = ((int) ($mapel['is_active'] ?? 0) === 1)
    ? '<span class="badge badge-success">Aktif</span>'
    : '<span class="badge badge-secondary">Nonaktif</span>';
?>

<div class="detail-page">
<div class="page-header">
    <div class="page-header-left">
        <h1>Detail Mata Pelajaran</h1>
        <p>Informasi lengkap mata pelajaran <?= htmlspecialchars($mapel['nama'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></p>
    </div>
    <div class="page-header-right">
        <a href="<?= url('/mapel/' . (int) $mapel['id'] . '/edit'); ?>" class="btn btn-primary">
            Edit
        </a>
        <a href="<?= url('/mapel'); ?>" class="btn btn-outline">
            Kembali
        </a>
    </div>
</div>

<div class="detail-container">
    <div class="detail-section">
        <h3 class="detail-section-title">Informasi Mata Pelajaran</h3>
        <div class="table-responsive">
            <table class="detail-table">
                <tr>
                    <th>Kode</th>
                    <td><?= htmlspecialchars($mapel['kode'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                </tr>
                <tr>
                    <th>Nama</th>
                    <td><?= htmlspecialchars($mapel['nama'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                </tr>
                <tr>
                    <th>Status</th>
                    <td><?= $statusBadge; ?></td>
                </tr>
                <tr>
                    <th>Dipakai di Jadwal</th>
                    <td><?= (int) ($usageCount ?? 0); ?> kali</td>
                </tr>
                <tr>
                    <th>Deskripsi</th>
                    <td><?= nl2br(htmlspecialchars($mapel['deskripsi'] ?? '-', ENT_QUOTES, 'UTF-8')); ?></td>
                </tr>
            </table>
        </div>
    </div>

    <div class="detail-section">
        <h3 class="detail-section-title">Guru Pengampu</h3>
        <?php if (!empty($pengampu)) : ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th width="60">No</th>
                            <th>Nama Guru</th>
                            <th width="120">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pengampu as $i => $guru) : ?>
                            <tr>
                                <td><?= (int) $i + 1; ?></td>
                                <td><?= htmlspecialchars(trim((string) ($guru['nama_lengkap_gelar'] ?? $guru['nama_lengkap'] ?? '-')), ENT_QUOTES, 'UTF-8'); ?></td>
                                <td>
                                    <a href="<?= url('/guru/' . (int) $guru['id']); ?>" class="btn btn-sm btn-outline" title="Detail Guru">
                                        Detail
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else : ?>
            <p class="text-muted">Belum ada guru pengampu untuk mata pelajaran ini.</p>
        <?php endif; ?>
    </div>

    <div class="detail-section">
        <h3 class="detail-section-title">Informasi Sistem</h3>
        <div class="table-responsive">
            <table class="detail-table">
                <tr>
                    <th>Dibuat Pada</th>
                    <td>
                        <?= !empty($mapel['created_at']) ? date('d F Y, H:i', strtotime((string) $mapel['created_at'])) : '-'; ?>
                    </td>
                </tr>
                <?php if (!empty($mapel['updated_at'])) : ?>
                    <tr>
                        <th>Terakhir Diperbarui</th>
                        <td><?= date('d F Y, H:i', strtotime((string) $mapel['updated_at'])); ?></td>
                    </tr>
                <?php endif; ?>
            </table>
        </div>
    </div>
</div>
</div>

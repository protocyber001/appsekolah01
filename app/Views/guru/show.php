<?php

/**
 * View: Detail Data Guru
 * Data dari Controller: $guru (array dengan relasi mapel)
*/

$fotoUrl = !empty($guru['foto']) ? fotoUrl((string)$guru['foto'], 'guru') : url('/assets/img/avatar-placeholder.png');
$status = isset($guru['status']) && $guru['status'] !== null ? (string)$guru['status'] : 'aktif';
$statusBadge = match ($status) {
    'aktif' => '<span class="badge badge-success">Aktif</span>',
    'cuti' => '<span class="badge badge-warning">Cuti</span>',
    'pensiun' => '<span class="badge badge-secondary">Pensiun</span>',
    default => '<span class="badge badge-secondary">' . htmlspecialchars($status) . '</span>'
};
?>

<div class="detail-page">
<div class="page-header">
    <div class="page-header-left">
        <h1>Detail Data Guru</h1>
        <p>Informasi lengkap guru <?= htmlspecialchars($guru['nama_lengkap']) ?></p>
    </div>
    <div class="page-header-right">
        <a href="<?= url('/guru/' . (int)$guru['id'] . '/edit') ?>" class="btn btn-primary">
            Edit
        </a>
        <a href="<?= url('/guru') ?>" class="btn btn-outline">
            Kembali
        </a>
    </div>
</div>

<div class="detail-container">
    <!-- Section: Foto dan Info Utama -->
    <div class="detail-section detail-header">
        <div class="detail-foto">
            <img src="<?= $fotoUrl ?>" 
                 alt="<?= htmlspecialchars($guru['nama_lengkap']) ?>"
                 onerror="this.onerror=null;this.src='<?= url('/assets/img/avatar-placeholder.png') ?>'">
        </div>
        <div class="detail-info">
            <h2><?= htmlspecialchars($guru['nama_lengkap']) ?></h2>
            <p class="detail-subtitle">
                NIP: <?= htmlspecialchars($guru['nip']) ?> 
                | <?= $guru['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan' ?>
            </p>
            <div class="detail-badges">
                <?= $statusBadge ?>
                <?php if ($guru['is_active']) :
                    ?>
                    <span class="badge badge-info">Akun Aktif</span>
                    <?php
                else :
                    ?>
                    <span class="badge badge-danger">Akun Nonaktif</span>
                    <?php
                endif; ?>
            </div>
        </div>
    </div>

    <!-- Tab Navigation -->
    <div class="detail-tabs">
        <div class="tab-nav">
            <button type="button" class="tab-btn active" data-tab="akun">
                Informasi Akun
            </button>
            <button type="button" class="tab-btn" data-tab="pribadi">
                Data Pribadi
            </button>
            <button type="button" class="tab-btn" data-tab="mapel">
                Mata Pelajaran
            </button>
            <button type="button" class="tab-btn" data-tab="sistem">
                Informasi Sistem
            </button>
        </div>

        <!-- Tab 1: Informasi Akun -->
        <div class="tab-pane active" data-tab="akun">
            <div class="detail-section">
                <div class="table-responsive">
                    <table class="detail-table">
                    <tr>
                        <th>Email</th>
                        <td><?= htmlspecialchars($guru['email']) ?></td>
                    </tr>
                    <tr>
                        <th>Status Akun</th>
                        <td>
                            <?php if ($guru['is_active']) :
                                ?>
                                <span class="badge badge-success">Aktif</span>
                                <?php
                            else :
                                ?>
                                <span class="badge badge-danger">Nonaktif</span>
                                <?php
                            endif; ?>
                        </td>
                    </tr>
                </table>
                </div>
            </div>
        </div>

        <!-- Tab 2: Data Pribadi -->
        <div class="tab-pane" data-tab="pribadi">
            <div class="detail-section">
                <div class="table-responsive">
                    <table class="detail-table">
                    <tr>
                        <th>NIP</th>
                        <td><?= htmlspecialchars($guru['nip']) ?></td>
                    </tr>
                    <tr>
                        <th>Jenis Kelamin</th>
                        <td><?= $guru['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan' ?></td>
                    </tr>
                    <tr>
                        <th>Tempat Lahir</th>
                        <td><?= htmlspecialchars($guru['tempat_lahir'] ?? '—') ?></td>
                    </tr>
                    <tr>
                        <th>Tanggal Lahir</th>
                        <td><?= htmlspecialchars($guru['tanggal_lahir'] ?? '—') ?></td>
                    </tr>
                    <tr>
                        <th>No HP</th>
                        <td><?= htmlspecialchars($guru['no_hp'] ?? '—') ?></td>
                    </tr>
                    <tr>
                        <th>Alamat</th>
                        <td><?= nl2br(htmlspecialchars($guru['alamat'] ?? '—')) ?></td>
                    </tr>
                    <tr>
                        <th>Status</th>
                        <td><?= $statusBadge ?></td>
                    </tr>
                </table>
                </div>
            </div>
        </div>

        <!-- Tab 3: Mata Pelajaran yang Diampu -->
        <div class="tab-pane" data-tab="mapel">
            <div class="detail-section">
                <?php
                // Pisahkan mapel aktif dan di gudang
                $mapelAktif = array_filter($mapel_guru ?? [], fn($m) => $m['status_mapel'] === 'aktif');
                $mapelGudang = array_filter($mapel_guru ?? [], fn($m) => $m['status_mapel'] === 'gudang');
                ?>
                
                <?php if (!empty($mapelAktif)) :
                    ?>
                    <div class="mapel-section">
                        <h4 class="mapel-section-title">Mapel Aktif:</h4>
                        <div class="mapel-badges">
                            <?php foreach ($mapelAktif as $m) :
                                ?>
                                <span class="badge badge-mapel aktif">
                                    <?= htmlspecialchars($m['kode'] ?? '—') ?> — <?= htmlspecialchars($m['nama'] ?? '—') ?>
                                </span>
                                <?php
                            endforeach; ?>
                        </div>
                    </div>
                    <?php
                endif; ?>
                
                <?php if (!empty($mapelGudang)) :
                    ?>
                    <div class="mapel-section mapel-section-gudang">
                        <h4 class="mapel-section-title">Riwayat (Di Gudang):</h4>
                        <div class="mapel-badges">
                            <?php foreach ($mapelGudang as $m) :
                                ?>
                                <span class="badge badge-mapel gudang" 
                                      title="Mapel ini sedang di Gudang (soft deleted)">
                                    🗑️ <?= htmlspecialchars($m['kode'] ?? '—') ?> — <?= htmlspecialchars($m['nama'] ?? '—') ?>
                                </span>
                                <?php
                            endforeach; ?>
                        </div>
                    </div>
                    <?php
                endif; ?>
                
                <?php if (empty($mapelAktif) && empty($mapelGudang)) :
                    ?>
                    <p class="text-muted">Belum ada mata pelajaran yang diampu.</p>
                    <?php
                endif; ?>
            </div>
        </div>

        <!-- Tab 4: Informasi Sistem -->
        <div class="tab-pane" data-tab="sistem">
            <div class="detail-section">
                <div class="table-responsive">
                    <table class="detail-table">
                    <tr>
                        <th>Terdaftar Sejak</th>
                        <td><?= date('d F Y, H:i', strtotime($guru['created_at'])) ?></td>
                    </tr>
                    <?php if (!empty($guru['updated_at'])) :
                        ?>
                    <tr>
                        <th>Terakhir Diperbarui</th>
                        <td><?= date('d F Y, H:i', strtotime($guru['updated_at'])) ?></td>
                    </tr>
                        <?php
                    endif; ?>
                </table>
                </div>
            </div>
        </div>
    </div>
</div>
</div>

<script>
// Tab functionality for detail view
document.addEventListener('DOMContentLoaded', function() {
    const detailPage = document.querySelector('.detail-page');
    if (!detailPage) return;

    const tabButtons = detailPage.querySelectorAll('.tab-btn');
    const tabPanes = detailPage.querySelectorAll('.tab-pane');

    tabButtons.forEach(button => {
        button.addEventListener('click', () => {
            const targetTab = button.dataset.tab;

            // Remove active class from all buttons and panes
            tabButtons.forEach(btn => btn.classList.remove('active'));
            tabPanes.forEach(pane => pane.classList.remove('active'));

            // Add active class to clicked button and corresponding pane
            button.classList.add('active');
            const targetPane = detailPage.querySelector(`[data-tab="${targetTab}"].tab-pane`);
            if (targetPane) {
                targetPane.classList.add('active');
            }
        });
    });
});
</script>

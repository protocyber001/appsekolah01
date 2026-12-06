<?php

/**
 * ════════════════════════════════════════════════════════════════════════════
 * View: mengajar/show.php — Detail Sesi Mengajar
 * Menampilkan materi, kehadiran siswa, dan foto ruangan kelas.
 * ════════════════════════════════════════════════════════════════════════════
 */

require_once __DIR__ . '/../layouts/header.php';

$sesi = $sesi ?? [];
$siswaList = $siswaList ?? [];
$hariList = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
$ts = strtotime((string) ($sesi['tanggal'] ?? ''));
$hari = $ts ? $hariList[(int) date('w', $ts)] : '-';
$fotoPath = trim((string) ($sesi['foto_path'] ?? ''));
$jumlahTidakIkut = count(array_filter(
    $siswaList,
    static fn ($s): bool => (string) $s['status'] === 'tidak_mengikuti'
));
?>

<div class="page-header">
    <div class="page-header-left">
        <h1>Detail Sesi Mengajar</h1>
        <p>
            <?= htmlspecialchars((string) ($sesi['nama_mapel'] ?? ''), ENT_QUOTES, 'UTF-8'); ?> —
            <?= htmlspecialchars((string) ($sesi['nama_kelas'] ?? ''), ENT_QUOTES, 'UTF-8'); ?> —
            <?= htmlspecialchars($hari . ', ' . (string) ($sesi['tanggal'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>
        </p>
    </div>
    <div class="page-header-right">
        <a class="btn btn-outline-secondary" href="/mengajar">← Kembali</a>
    </div>
</div>

<div class="row">
    <div class="col-12 col-lg-6">
        <div class="card mb-3">
            <div class="card-header">
                <h5 class="card-title mb-0">ℹ️ Informasi Sesi</h5>
            </div>
            <div class="card-body">
                <table class="table table-sm mb-0">
                    <tr>
                        <th style="width: 40%;">Guru</th>
                        <td><?= htmlspecialchars((string) ($sesi['nama_guru'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                    </tr>
                    <?php if (!empty($sesi['nama_guru_asli'])) : ?>
                        <tr>
                            <th>Guru Pengganti Untuk</th>
                            <td><?= htmlspecialchars((string) $sesi['nama_guru_asli'], ENT_QUOTES, 'UTF-8'); ?></td>
                        </tr>
                    <?php endif; ?>
                    <tr>
                        <th>Sumber</th>
                        <td>
                            <?= (string) ($sesi['sumber'] ?? '') === 'pengganti'
                                ? 'Menggantikan guru lain (mapel sama)'
                                : 'Jadwal rutin'; ?>
                        </td>
                    </tr>
                    <tr>
                        <th>Jam</th>
                        <td>
                            <?= htmlspecialchars(substr((string) ($sesi['jam_mulai'] ?? ''), 0, 5) . ' - ' . substr((string) ($sesi['jam_selesai'] ?? ''), 0, 5), ENT_QUOTES, 'UTF-8'); ?>
                            (<?= (int) ($sesi['durasi_menit'] ?? 0); ?> menit)
                        </td>
                    </tr>
                    <tr>
                        <th>Bab</th>
                        <td><?= htmlspecialchars((string) ($sesi['bab'] ?? '-') ?: '-', ENT_QUOTES, 'UTF-8'); ?></td>
                    </tr>
                    <tr>
                        <th>Sub Bab</th>
                        <td><?= htmlspecialchars((string) ($sesi['sub_bab'] ?? '-') ?: '-', ENT_QUOTES, 'UTF-8'); ?></td>
                    </tr>
                    <tr>
                        <th>Topik</th>
                        <td><?= htmlspecialchars((string) ($sesi['topik'] ?? '-') ?: '-', ENT_QUOTES, 'UTF-8'); ?></td>
                    </tr>
                    <tr>
                        <th>Ringkasan</th>
                        <td><?= nl2br(htmlspecialchars((string) ($sesi['ringkasan'] ?? '-') ?: '-', ENT_QUOTES, 'UTF-8')); ?></td>
                    </tr>
                </table>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-6">
        <?php if ($fotoPath !== '') : ?>
            <div class="card mb-3">
                <div class="card-header">
                    <h5 class="card-title mb-0">📷 Foto Ruangan Kelas</h5>
                </div>
                <div class="card-body text-center">
                    <img src="/<?= htmlspecialchars($fotoPath, ENT_QUOTES, 'UTF-8'); ?>"
                         alt="Foto ruangan kelas"
                         class="img-fluid rounded"
                         style="max-height: 400px;">
                </div>
            </div>
        <?php endif; ?>

        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">👥 Kehadiran Siswa</h5>
                <span class="badge bg-danger">Tidak mengikuti: <?= $jumlahTidakIkut; ?></span>
            </div>
            <div class="card-body table-responsive">
                <table class="table table-sm table-striped mb-0">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>NIS</th>
                            <th>Nama Siswa</th>
                            <th>Status</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($siswaList === []) : ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted py-3">
                                    Tidak ada data kehadiran pada sesi ini.
                                </td>
                            </tr>
                        <?php endif; ?>
                        <?php $no = 1; ?>
                        <?php foreach ($siswaList as $s) : ?>
                            <tr>
                                <td><?= $no++; ?></td>
                                <td><?= htmlspecialchars((string) ($s['nis'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?= htmlspecialchars((string) $s['nama_lengkap'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td>
                                    <?php if ((string) $s['status'] === 'tidak_mengikuti') : ?>
                                        <span class="badge bg-danger">Tidak Mengikuti</span>
                                    <?php else : ?>
                                        <span class="badge bg-success">Mengikuti</span>
                                    <?php endif; ?>
                                </td>
                                <td class="small">
                                    <?= htmlspecialchars((string) ($s['keterangan'] ?? '') ?: '-', ENT_QUOTES, 'UTF-8'); ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>

<?php

/**
 * ════════════════════════════════════════════════════════════════════════════
 * View: mengajar/index.php — Riwayat Sesi Mengajar + Export PDF/Excel/DOC
 * Akses: admin & kepala sekolah (semua guru), guru (hanya miliknya)
 * ════════════════════════════════════════════════════════════════════════════
 */

require_once __DIR__ . '/../layouts/header.php';

$filter = $filter ?? [];
$riwayat = $riwayat ?? [];
$guruList = $guruList ?? [];
$canSeeAll = $canSeeAll ?? false;
$hariList = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
$namaHari = static function (string $tgl) use ($hariList): string {
    $ts = strtotime($tgl);

    return $ts ? $hariList[(int) date('w', $ts)] : '-';
};
$totalMenit = 0;
foreach ($riwayat as $r) {
    $totalMenit += (int) $r['durasi_menit'];
}
$qs = static function (array $f): string {
    $parts = [];
    foreach ($f as $k => $v) {
        if ($v !== '' && $v !== 0) {
            $parts[] = urlencode((string) $k) . '=' . urlencode((string) $v);
        }
    }

    return $parts === [] ? '' : '?' . implode('&', $parts);
};
?>

<div class="page-header">
    <div class="page-header-left">
        <h1>Riwayat Sesi Mengajar</h1>
        <p><?= $canSeeAll ? 'Semua guru (admin / kepala sekolah)' : 'Catatan sesi mengajar Anda'; ?></p>
    </div>
    <div class="page-header-right">
        <div class="btn-group" role="group">
            <a class="btn btn-outline-danger" href="/mengajar/export<?= $qs($filter); ?>&format=pdf">📄 PDF</a>
            <a class="btn btn-outline-success" href="/mengajar/export<?= $qs($filter); ?>&format=excel">📊 Excel</a>
            <a class="btn btn-outline-primary" href="/mengajar/export<?= $qs($filter); ?>&format=doc">📝 DOC</a>
        </div>
    </div>
</div>

<!-- Filter -->
<div class="card mb-3">
    <div class="card-body">
        <form method="GET" action="/mengajar" class="row g-2 align-items-end">
            <?php if ($canSeeAll) : ?>
                <div class="col-12 col-md-3">
                    <label class="form-label">Guru</label>
                    <select name="guru_id" class="form-select">
                        <option value="0">Semua Guru</option>
                        <?php foreach ($guruList as $g) : ?>
                            <option value="<?= (int) $g['id']; ?>"
                                <?= ((int) $g['id'] === (int) $filter['guru_id']) ? 'selected' : ''; ?>>
                                <?= htmlspecialchars((string) ($g['nama_lengkap_gelar'] ?? $g['nama_lengkap'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>
            <div class="col-6 col-md-3">
                <label class="form-label">Dari Tanggal</label>
                <input type="date" name="tanggal_mulai" class="form-control"
                       value="<?= htmlspecialchars((string) $filter['tanggal_mulai'], ENT_QUOTES, 'UTF-8'); ?>">
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label">Sampai Tanggal</label>
                <input type="date" name="tanggal_akhir" class="form-control"
                       value="<?= htmlspecialchars((string) $filter['tanggal_akhir'], ENT_QUOTES, 'UTF-8'); ?>">
            </div>
            <div class="col-12 col-md-3">
                <button type="submit" class="btn btn-primary w-100">🔍 Terapkan Filter</button>
            </div>
        </form>
    </div>
</div>

<!-- Ringkasan -->
<div class="row mb-3">
    <div class="col-6 col-md-4">
        <div class="card text-center">
            <div class="card-body py-2">
                <div class="h5 mb-0"><?= count($riwayat); ?></div>
                <small class="text-muted">Total Sesi</small>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4">
        <div class="card text-center">
            <div class="card-body py-2">
                <div class="h5 mb-0"><?= floor($totalMenit / 60); ?> jam <?= $totalMenit % 60; ?> mnt</div>
                <small class="text-muted">Total Durasi</small>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="card text-center">
            <div class="card-body py-2">
                <div class="h5 mb-0">
                    <?= count(array_filter($riwayat, static fn ($r): bool => (string) $r['sumber'] === 'pengganti')); ?>
                </div>
                <small class="text-muted">Sesi Menggantikan</small>
            </div>
        </div>
    </div>
</div>

<!-- Tabel Riwayat -->
<div class="card">
    <div class="card-header">
        <h5 class="card-title mb-0">📋 Daftar Sesi Mengajar</h5>
    </div>
    <div class="card-body table-responsive">
        <table class="table table-striped table-hover align-middle">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Tanggal</th>
                    <th>Hari</th>
                    <th>Jam</th>
                    <th>Kelas</th>
                    <th>Mapel</th>
                    <?php if ($canSeeAll) : ?>
                        <th>Guru</th>
                    <?php endif; ?>
                    <th>Sumber</th>
                    <th>Materi</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($riwayat === []) : ?>
                    <tr>
                        <td colspan="10" class="text-center text-muted py-4">
                            Belum ada sesi mengajar pada filter ini.
                        </td>
                    </tr>
                <?php endif; ?>
                <?php $no = 1; ?>
                <?php foreach ($riwayat as $r) : ?>
                    <?php
                        $materi = implode(' / ', array_filter([
                            (string) ($r['bab'] ?? ''),
                            (string) ($r['sub_bab'] ?? ''),
                            (string) ($r['topik'] ?? ''),
                        ], static fn ($v): bool => $v !== ''));
                    ?>
                    <tr>
                        <td><?= $no++; ?></td>
                        <td><?= htmlspecialchars((string) $r['tanggal'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?= htmlspecialchars($namaHari((string) $r['tanggal']), ENT_QUOTES, 'UTF-8'); ?></td>
                        <td>
                            <?= htmlspecialchars(substr((string) $r['jam_mulai'], 0, 5) . '-' . substr((string) $r['jam_selesai'], 0, 5), ENT_QUOTES, 'UTF-8'); ?>
                        </td>
                        <td><?= htmlspecialchars((string) $r['nama_kelas'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?= htmlspecialchars((string) $r['nama_mapel'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <?php if ($canSeeAll) : ?>
                            <td><?= htmlspecialchars((string) $r['nama_guru'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <?php endif; ?>
                        <td>
                            <?php if ((string) $r['sumber'] === 'pengganti') : ?>
                                <span class="badge bg-warning text-dark">Menggantikan</span>
                            <?php else : ?>
                                <span class="badge bg-secondary">Rutin</span>
                            <?php endif; ?>
                        </td>
                        <td class="small">
                            <?= htmlspecialchars(mb_strimwidth($materi, 0, 40, '…'), ENT_QUOTES, 'UTF-8'); ?>
                        </td>
                        <td>
                            <a class="btn btn-sm btn-outline-primary" href="/mengajar/<?= (int) $r['id']; ?>">👁 Detail</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>

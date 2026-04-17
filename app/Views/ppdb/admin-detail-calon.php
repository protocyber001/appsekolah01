<?php
/**
 * View: Admin Detail Calon Siswa PPDB
 * Path: app/Views/ppdb/admin-detail-calon.php
 */

$statusColor = match($calon['status'] ?? '') {
    'draft'   => 'warning',
    'lengkap' => 'info',
    'seleksi' => 'primary',
    'diterima'=> 'success',
    'ditolak' => 'danger',
    'aktif'   => 'success',
    default   => 'secondary'
};
$statusLabel = $statusOptions[$calon['status'] ?? ''] ?? ucfirst($calon['status'] ?? '-');

$bayarColor = match($calon['status_pembayaran'] ?? '') {
    'lunas'  => 'success',
    'gratis' => 'info',
    default  => 'warning'
};
$bayarLabel = match($calon['status_pembayaran'] ?? '') {
    'lunas'  => 'Lunas',
    'gratis' => 'Gratis',
    default  => 'Belum Bayar'
};

// Helper: tampilkan nilai; tandai merah-orange jika kosong
$ef = static function (mixed $val, ?callable $transform = null): string {
    $raw = $val ?? '';
    if (trim((string)$raw) === '' || $raw === '-') {
        return '<span class="badge" style="background:#d9480f;font-size:0.82em;">' .
               '<i class="fas fa-exclamation-triangle me-1"></i>Belum diisi</span>';
    }
    return $transform
        ? $transform($raw)
        : htmlspecialchars((string)$raw, ENT_QUOTES, 'UTF-8');
};

$canVerify = ($_SESSION['user']['role'] ?? '') === 'admin'
          || ($_SESSION['user']['ppdb_role'] ?? '') === 'panitia_ppdb';

$jenisBerkasPrestasi = [
    'prestasi_olimpiade',
    'prestasi_lomba_kabupaten',
    'prestasi_lomba_provinsi',
    'prestasi_lomba_nasional',
    'prestasi_pelatihan',
    'prestasi_kursus_bahasa'
];

$masterPrestasiRows = $masterPrestasi ?? [];
$masterPrestasiMap = [];
$masterJenis = [];
$masterJenisLabel = [];
foreach ($masterPrestasiRows as $m) {
    $j = (string)($m['jenis_prestasi'] ?? '');
    $t = (string)($m['tingkat'] ?? '');
    $p = (int)($m['poin_base'] ?? 0);
    if ($j === '' || $t === '') {
        continue;
    }
    if (!isset($masterPrestasiMap[$j])) {
        $masterPrestasiMap[$j] = [];
        $masterJenis[] = $j;
        $masterJenisLabel[$j] = ucwords(str_replace('_', ' ', $j));
    }
    $masterPrestasiMap[$j][$t] = $p;
}
?>

<div class="container-fluid mt-4">
    <?php include APP_PATH . '/Views/partials/ppdb_admin_nav.php'; ?>

    <!-- Header -->
    <div class="row mb-4 align-items-center">
        <div class="col-md-8">
            <h2 class="page-title mb-1">
                <i class="fas fa-user-graduate"></i>
                <?= htmlspecialchars($calon['nama_lengkap'] ?? 'N/A') ?>
            </h2>
            <div class="d-flex gap-2 mt-2">
                <span class="badge bg-<?= $statusColor ?> fs-6"><?= htmlspecialchars($statusLabel) ?></span>
                <span class="badge bg-<?= $bayarColor ?> fs-6"><?= htmlspecialchars($bayarLabel) ?></span>
                <?php if (!empty($calon['email_verified_at'])): ?>
                    <span class="badge bg-success fs-6"><i class="fas fa-check-circle"></i> Email Terverifikasi</span>
                <?php else: ?>
                    <span class="badge bg-warning text-dark fs-6"><i class="fas fa-clock"></i> Email Belum Terverifikasi</span>
                <?php endif; ?>
            </div>
        </div>
        <div class="col-md-4 text-md-end">
            <a href="/admin/ppdb/calon-siswa/<?= (int)$calon['id'] ?>/edit" class="btn btn-warning">
                <i class="fas fa-edit"></i> Edit Data
            </a>
            <a href="/admin/ppdb/calon-siswa" class="btn btn-outline-secondary ms-2">
                <i class="fas fa-arrow-left"></i> Kembali
            </a>
        </div>
    </div>

    <div class="row">
        <!-- Kolom kiri: Data Pribadi -->
        <div class="col-lg-6 mb-4">
            <div class="card h-100">
                <div class="card-header bg-light">
                    <h5 class="mb-0"><i class="fas fa-id-card"></i> Data Pribadi</h5>
                </div>
                <div class="card-body">
                    <table class="table table-borderless table-sm mb-0 js-copy-personal-data">
                        <tbody>
                            <tr>
                                <th class="text-muted" style="width:40%">ID Pendaftar</th>
                                <td>#<?= (int)$calon['id'] ?></td>
                            </tr>
                            <tr>
                                <th class="text-muted">Nama Lengkap</th>
                                <td><?= $ef($calon['nama_lengkap'] ?? null) ?></td>
                            </tr>
                            <tr>
                                <th class="text-muted">Email</th>
                                <td>
                                    <?php if (!empty($calon['email'])): ?>
                                        <a href="mailto:<?= htmlspecialchars($calon['email']) ?>"><?= htmlspecialchars($calon['email']) ?></a>
                                    <?php else: ?>
                                        <?= $ef(null) ?>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <tr>
                                <th class="text-muted">No. HP</th>
                                <td><?= $ef($calon['no_hp'] ?? null) ?></td>
                            </tr>
                            <tr>
                                <th class="text-muted">Tanggal Lahir</th>
                                <td><?= $ef($calon['tanggal_lahir'] ?? null, fn($v) => date('d F Y', strtotime($v))) ?></td>
                            </tr>
                            <tr>
                                <th class="text-muted">Tempat Lahir</th>
                                <td>
                                    <?= $ef($calon['tempat_lahir'] ?? null) ?>
                                    <?php
                                        $lahirParts = array_filter([
                                            $calon['desa_lahir']      ?? '',
                                            $calon['kecamatan_lahir'] ?? '',
                                            $calon['kota_lahir']      ?? '',
                                            $calon['provinsi_lahir']  ?? '',
                                        ]);
                                        if (!empty($lahirParts)):
                                    ?>
                                    <div class="text-muted small mt-1">
                                        <i class="fas fa-map-pin me-1"></i>
                                        <?= htmlspecialchars(implode(', ', $lahirParts)) ?>
                                    </div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <tr>
                                <th class="text-muted">Jenis Kelamin</th>
                                <td><?= $ef($calon['jenis_kelamin'] ?? null, fn($v) => $v === 'L' ? 'Laki-laki' : ($v === 'P' ? 'Perempuan' : htmlspecialchars($v))) ?></td>
                            </tr>
                            <tr>
                                <th class="text-muted">Agama</th>
                                <td><?= $ef($calon['agama'] ?? null) ?></td>
                            </tr>
                            <tr>
                                <th class="text-muted">Kewarganegaraan</th>
                                <td><?= $ef($calon['kewarganegaraan'] ?? null) ?></td>
                            </tr>
                            <tr>
                                <th class="text-muted">Alamat</th>
                                <td><?= $ef($calon['alamat'] ?? null) ?></td>
                            </tr>
                            <tr>
                                <th class="text-muted">No. KK</th>
                                <td><?= $ef($calon['no_kk'] ?? null) ?></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Kolom kanan: Data Pendaftaran -->
        <div class="col-lg-6 mb-4">
            <div class="card h-100">
                <div class="card-header bg-light">
                    <h5 class="mb-0"><i class="fas fa-clipboard-list"></i> Data Pendaftaran</h5>
                </div>
                <div class="card-body">
                    <table class="table table-borderless table-sm mb-0">
                        <tbody>
                            <tr>
                                <th class="text-muted" style="width:40%">Tahun Ajaran</th>
                                <td><?= htmlspecialchars($calon['tahun'] ?? '-') ?></td>
                            </tr>
                            <tr>
                                <th class="text-muted">Status Pendaftaran</th>
                                <td><span class="badge bg-<?= $statusColor ?>"><?= htmlspecialchars($statusLabel) ?></span></td>
                            </tr>
                            <tr>
                                <th class="text-muted">Status Pembayaran</th>
                                <td><span class="badge bg-<?= $bayarColor ?>"><?= htmlspecialchars($bayarLabel) ?></span></td>
                            </tr>
                            <tr>
                                <th class="text-muted">Verifikasi Email</th>
                                <td>
                                    <?php if (!empty($calon['email_verified_at'])): ?>
                                        <span class="text-success">
                                            <i class="fas fa-check-circle"></i>
                                            <?= date('d/m/Y H:i', strtotime($calon['email_verified_at'])) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-warning"><i class="fas fa-clock"></i> Belum Diverifikasi</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <tr>
                                <th class="text-muted">Tanggal Daftar</th>
                                <td><?= !empty($calon['created_at']) ? date('d/m/Y H:i', strtotime($calon['created_at'])) : '-' ?></td>
                            </tr>
                            <tr>
                                <th class="text-muted">Terakhir Diperbarui</th>
                                <td><?= !empty($calon['updated_at']) ? date('d/m/Y H:i', strtotime($calon['updated_at'])) : '-' ?></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Domisili -->
    <div class="col-12 mb-4">
        <div class="card">
            <div class="card-header bg-light">
                <h5 class="mb-0"><i class="fas fa-map-marker-alt"></i> Domisili</h5>
            </div>
            <div class="card-body">
                <div class="row row-cols-2 row-cols-md-4 g-3">
                    <div class="col">
                        <div class="text-muted small mb-1">Provinsi</div>
                        <div class="fw-semibold"><?= $ef($calon['provinsi_domisili'] ?? null) ?></div>
                    </div>
                    <div class="col">
                        <div class="text-muted small mb-1">Kabupaten/Kota</div>
                        <div class="fw-semibold"><?= $ef($calon['kota_domisili'] ?? null) ?></div>
                    </div>
                    <div class="col">
                        <div class="text-muted small mb-1">Kecamatan</div>
                        <div class="fw-semibold"><?= $ef($calon['kecamatan_domisili'] ?? null) ?></div>
                    </div>
                    <div class="col">
                        <div class="text-muted small mb-1">Desa/Kelurahan</div>
                        <div class="fw-semibold"><?= $ef($calon['desa_domisili'] ?? null) ?></div>
                    </div>
                </div>
<?php if (!empty($calon['lat_domisili']) && !empty($calon['lon_domisili'])): ?>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<div class="mt-3">
    <div id="domisili-view-map" style="height:280px;border-radius:8px;border:1px solid #dee2e6;"></div>
    <div id="domisili-view-route-info"
         style="display:none;margin-top:6px;padding:6px 10px;background:#eaf4fd;
                border:1px solid #b8d9f0;border-radius:6px;font-size:13px;"></div>
    <div class="text-muted small mt-1">
        <i class="fas fa-lock"></i> Peta hanya tampilan &mdash; untuk edit buka halaman <a href="<?= url('/admin/ppdb/calon-siswa/' . (int)$calon['id'] . '/edit') ?>">Edit</a>
    </div>
</div>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
(function () {
    'use strict';
    var domLat      = <?= (float)$calon['lat_domisili'] ?>;
    var domLon      = <?= (float)$calon['lon_domisili'] ?>;
    var sekolahLat  = <?= (float)($sekolahLat ?? 0) ?>;
    var sekolahLon  = <?= (float)($sekolahLon ?? 0) ?>;
    var sekolahNama = <?= json_encode(htmlspecialchars($sekolahNama ?? 'Sekolah', ENT_QUOTES, 'UTF-8')) ?>;

    var mapEl = document.getElementById('domisili-view-map');
    if (!mapEl) return;

    var map = L.map('domisili-view-map', {
        dragging:        true,
        scrollWheelZoom: true,
        zoomControl:     true
    }).setView([domLat, domLon], 13);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
    }).addTo(map);

    // Marker domisili — tidak bisa digeser
    L.marker([domLat, domLon], { draggable: false })
        .bindPopup('<strong>Domisili</strong><br>' + domLat.toFixed(6) + ', ' + domLon.toFixed(6))
        .addTo(map);

    // Marker sekolah + radius
    if (sekolahLat !== 0 && sekolahLon !== 0) {
        var sekolahIcon = L.divIcon({
            className: '',
            html: '<div style="width:26px;height:26px;background:#f39c12;border:3px solid #e67e22;border-radius:50% 50% 50% 0;transform:rotate(-45deg);box-shadow:0 2px 6px rgba(0,0,0,0.4);"><div style="position:absolute;top:50%;left:50%;transform:translate(-50%,-50%) rotate(45deg);font-size:12px;line-height:1;">&#127eb;</div></div>',
            iconSize: [26, 26],
            iconAnchor: [13, 26],
            popupAnchor: [0, -28]
        });
        L.marker([sekolahLat, sekolahLon], { icon: sekolahIcon, interactive: true, zIndexOffset: 1000 })
            .bindPopup('<div style="font-size:12px;min-width:160px;"><strong style="color:#e67e22;">&#127eb; Lokasi Sekolah</strong><br><strong>' + sekolahNama + '</strong></div>')
            .bindTooltip('&#128205; ' + sekolahNama, { permanent: false, direction: 'top' })
            .addTo(map);
        L.circle([sekolahLat, sekolahLon], {
            radius: 10000,
            color: '#e67e22', weight: 2, opacity: 0.6,
            fill: true, fillColor: '#f39c12', fillOpacity: 0.06,
            dashArray: '6, 4', interactive: false
        }).bindTooltip('Radius 10 km dari Sekolah', { sticky: true }).addTo(map);
        L.circle([sekolahLat, sekolahLon], {
            radius: 15000,
            color: '#27ae60', weight: 2, opacity: 0.6,
            fill: true, fillColor: '#2ecc71', fillOpacity: 0.04,
            dashArray: '8, 5', interactive: false
        }).bindTooltip('Radius 15 km dari Sekolah', { sticky: true }).addTo(map);
        L.circle([sekolahLat, sekolahLon], {
            radius: 20000,
            color: '#2980b9', weight: 2, opacity: 0.5,
            fill: true, fillColor: '#3498db', fillOpacity: 0.03,
            dashArray: '10, 6', interactive: false
        }).bindTooltip('Radius 20 km dari Sekolah', { sticky: true }).addTo(map);

        // Gambar rute otomatis via OSRM
        var routeInfoEl = document.getElementById('domisili-view-route-info');
        var osrmUrl = 'https://router.project-osrm.org/route/v1/driving/'
                + domLon + ',' + domLat + ';'
                + sekolahLon + ',' + sekolahLat
                + '?overview=full&geometries=geojson';
        fetch(osrmUrl)
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (!data.routes || data.routes.length === 0) return;
                var route  = data.routes[0];
                var coords = route.geometry.coordinates.map(function (c) { return [c[1], c[0]]; });
                var distKm = (route.legs[0].distance / 1000).toFixed(1);
                var durMin = Math.ceil(route.legs[0].duration / 60);
                var poly   = L.polyline(coords, { color: '#2980b9', weight: 4, opacity: 0.85 }).addTo(map);
                map.fitBounds(poly.getBounds(), { padding: [50, 50] });
                if (routeInfoEl) {
                    routeInfoEl.innerHTML = '<i class="fas fa-route text-primary me-1"></i>'
                        + '<strong>' + distKm + ' km</strong>'
                        + ' &nbsp;&middot;&nbsp; <i class="fas fa-clock text-muted me-1"></i>'
                        + '<span class="text-muted">~' + durMin + ' menit</span>'
                        + ' &nbsp;<span class="text-muted small">(perkiraan via jalan raya ke ' + sekolahNama + ')</span>';
                    routeInfoEl.style.display = '';
                }
            })
            .catch(function () {});
    }
})();
</script>
<?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Berkas / Dokumen -->
    <div class="card mb-4" id="berkas-section">
        <div class="card-header bg-light d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="fas fa-file-alt"></i> Berkas/Dokumen Persyaratan</h5>
            <span class="badge bg-secondary"><?= count($berkas ?? []) ?> berkas</span>
        </div>
        <div class="card-body">
            <?php if (empty($berkas)): ?>
                <div class="text-center py-4 text-muted">
                    <i class="fas fa-folder-open fa-2x mb-2"></i>
                    <p>Belum ada berkas yang diunggah</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Jenis Berkas</th>
                                <th>Nama File</th>
                                <th>Status</th>
                                <th>Disahkan Oleh</th>
                                <th>Tanggal Disahkan</th>
                                <th>Diunggah</th>
                                <th style="width:130px">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($berkas as $b): ?>
                                <?php
                                $bStatus = $b['status'] ?? 'pending';
                                $berkasStatusColor = match($bStatus) {
                                    'verified' => 'success',
                                    'rejected' => 'danger',
                                    default    => 'warning'
                                };
                                $berkasStatusLabel = match($bStatus) {
                                    'verified' => 'Terverifikasi',
                                    'rejected' => 'Ditolak',
                                    default    => 'Menunggu'
                                };
                                ?>
                                <tr>
                                    <td><?= htmlspecialchars(ucwords(str_replace('_', ' ', $b['jenis_berkas'] ?? '-'))) ?></td>
                                    <td>
                                        <small class="text-muted"><?= htmlspecialchars($b['nama_file_original'] ?? '-') ?></small>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?= $berkasStatusColor ?>">
                                            <?= htmlspecialchars($berkasStatusLabel) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if (!empty($b['verified_by_nama'])): ?>
                                            <small class="fw-semibold"><?= htmlspecialchars($b['verified_by_nama']) ?></small>
                                            <?php if (!empty($b['catatan'])): ?><br>
                                                <small class="text-<?= $bStatus === 'rejected' ? 'danger' : 'muted' ?>">
                                                    <i class="fas fa-comment me-1"></i><?= htmlspecialchars($b['catatan']) ?>
                                                </small>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($b['verified_at'])): ?>
                                            <small><?= date('d/m/Y', strtotime($b['verified_at'])) ?></small><br>
                                            <small class="text-muted"><?= date('H:i', strtotime($b['verified_at'])) ?></small>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <small><?= !empty($b['uploaded_at']) ? date('d/m/Y H:i', strtotime($b['uploaded_at'])) : '-' ?></small>
                                    </td>
                                    <td>
                                        <div class="d-flex gap-1 flex-wrap">
                                            <button type="button"
                                                    class="btn btn-sm btn-outline-primary btn-lihat-berkas"
                                                    data-url="<?= htmlspecialchars(url('/ppdb/berkas/' . (int)$b['id']), ENT_QUOTES) ?>"
                                                    data-nama="<?php
                                                        $labelBerkas = [
                                                            'ijazah'         => 'Ijazah',
                                                            'akta_kelahiran' => 'Akta Kelahiran',
                                                            'pas_foto'       => 'Pas Foto',
                                                            'rapor'          => 'Rapor',
                                                            'kk'             => 'Kartu Keluarga',
                                                            'ktp_ortu'       => 'KTP Orang Tua',
                                                        ];
                                                        echo htmlspecialchars($labelBerkas[$b['jenis_berkas']] ?? ucwords(str_replace('_', ' ', $b['jenis_berkas'])), ENT_QUOTES);
                                                    ?>"
                                                    data-mime="<?= htmlspecialchars($b['mime_type'] ?? '', ENT_QUOTES) ?>"
                                                    data-file-name="<?= htmlspecialchars((string)($b['nama_file_original'] ?? '-'), ENT_QUOTES) ?>"
                                                    title="Lihat file">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <?php if ($canVerify): ?>
                                                <?php 
                                                    $isPrestasi = in_array($b['jenis_berkas'] ?? '', $jenisBerkasPrestasi);
                                                    $canVerifyButton = in_array($bStatus, ['pending', 'rejected']) 
                                                                     || ($isPrestasi && $bStatus === 'verified');
                                                ?>
                                                <?php if ($canVerifyButton): ?>
                                                <?php 
                                                    $isVerifiedPrestasi = $isPrestasi && $bStatus === 'verified';
                                                    $verifyBtnTitle = $isVerifiedPrestasi ? 'Edit Verifikasi' : 'Verifikasi';
                                                    $verifyBtnIcon = $isVerifiedPrestasi ? 'fa-edit' : 'fa-check';
                                                ?>
                                                <button class="btn btn-sm btn-success btn-verify-berkas"
                                                        data-id="<?= (int)$b['id'] ?>"
                                                        data-jenis-berkas="<?= htmlspecialchars((string)($b['jenis_berkas'] ?? ''), ENT_QUOTES) ?>"
                                                        data-url="<?= htmlspecialchars(url('/ppdb/berkas/' . (int)$b['id']), ENT_QUOTES) ?>"
                                                        data-mime="<?= htmlspecialchars($b['mime_type'] ?? '', ENT_QUOTES) ?>"
                                                        data-jenis-label="<?php
                                                            $labelBerkas = [
                                                                'ijazah'         => 'Ijazah',
                                                                'akta_kelahiran' => 'Akta Kelahiran',
                                                                'pas_foto'       => 'Pas Foto',
                                                                'rapor'          => 'Rapor',
                                                                'kk'             => 'Kartu Keluarga',
                                                                'ktp_ortu'       => 'KTP Orang Tua',
                                                                'prestasi_olimpiade'       => 'Bukti Mengikuti Olimpiade',
                                                                'prestasi_lomba_kabupaten' => 'Bukti Lomba Kabupaten',
                                                                'prestasi_lomba_provinsi'  => 'Bukti Lomba Provinsi',
                                                                'prestasi_lomba_nasional'  => 'Bukti Lomba Nasional',
                                                                'prestasi_pelatihan'       => 'Bukti Pelatihan',
                                                                'prestasi_kursus_bahasa'   => 'Bukti Kursus Bahasa',
                                                            ];
                                                            echo htmlspecialchars($labelBerkas[$b['jenis_berkas']] ?? ucwords(str_replace('_', ' ', $b['jenis_berkas'])), ENT_QUOTES);
                                                        ?>"
                                                        data-file-name="<?= htmlspecialchars((string)($b['nama_file_original'] ?? '-'), ENT_QUOTES) ?>"
                                                        title="<?= htmlspecialchars($verifyBtnTitle) ?>">
                                                    <i class="fas <?= $verifyBtnIcon ?>"></i>
                                                </button>
                                                <?php endif; ?>
                                                <?php if (in_array($bStatus, ['pending', 'verified'])): ?>
                                                <button class="btn btn-sm btn-danger btn-reject-berkas"
                                                        data-id="<?= (int)$b['id'] ?>" title="Tolak">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

</div><!-- end container-fluid -->

<style>
.js-copy-personal-data td {
    cursor: copy;
    transition: background-color .15s ease-in-out;
}

.js-copy-personal-data td:hover {
    background-color: #f8f9fa;
}
</style>

<script>
(function () {
    'use strict';

    var table = document.querySelector('.js-copy-personal-data');
    if (!table) return;

    function showCopyFeedback(message, isError) {
        var toast = document.createElement('div');
        toast.textContent = message;
        toast.style.position = 'fixed';
        toast.style.right = '16px';
        toast.style.bottom = '16px';
        toast.style.zIndex = '1060';
        toast.style.padding = '8px 12px';
        toast.style.borderRadius = '6px';
        toast.style.fontSize = '13px';
        toast.style.boxShadow = '0 4px 14px rgba(0,0,0,0.15)';
        toast.style.background = isError ? '#dc3545' : '#198754';
        toast.style.color = '#fff';
        toast.style.opacity = '0';
        toast.style.transition = 'opacity .15s ease-in-out';
        document.body.appendChild(toast);

        requestAnimationFrame(function () { toast.style.opacity = '1'; });
        setTimeout(function () {
            toast.style.opacity = '0';
            setTimeout(function () {
                if (toast.parentNode) toast.parentNode.removeChild(toast);
            }, 160);
        }, 1200);
    }

    function copyText(text) {
        if (navigator.clipboard && navigator.clipboard.writeText) {
            return navigator.clipboard.writeText(text);
        }

        return new Promise(function (resolve, reject) {
            var temp = document.createElement('textarea');
            temp.value = text;
            temp.setAttribute('readonly', 'readonly');
            temp.style.position = 'fixed';
            temp.style.left = '-9999px';
            document.body.appendChild(temp);
            temp.select();
            try {
                var ok = document.execCommand('copy');
                document.body.removeChild(temp);
                ok ? resolve() : reject(new Error('Copy failed'));
            } catch (e) {
                document.body.removeChild(temp);
                reject(e);
            }
        });
    }

    table.addEventListener('click', function (event) {
        var td = event.target.closest('td');
        if (!td || !table.contains(td)) return;

        if (event.target.closest('a')) {
            event.preventDefault();
        }

        var text = (td.innerText || td.textContent || '').replace(/\s+/g, ' ').trim();
        if (!text || text === 'Belum diisi') return;

        copyText(text)
            .then(function () {
                showCopyFeedback('Data berhasil disalin', false);
            })
            .catch(function () {
                showCopyFeedback('Gagal menyalin data', true);
            });
    });
})();
</script>

<!-- Modal Lihat Berkas -->
<div class="modal fade" id="modalLihatBerkas" tabindex="-1" aria-labelledby="modalLihatBerkasLabel" aria-hidden="true">
    <div class="modal-dialog modal-fullscreen">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h6 class="modal-title mb-0" id="modalLihatBerkasLabel">
                    <i class="fas fa-file me-2"></i><span id="judulBerkas"></span>
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-0" style="overflow:hidden;">
                <embed id="embedBerkas" src="" type="application/pdf"
                       style="width:100%;height:100%;border:none;display:none;">
                <div id="imgWrapBerkas" style="display:none;height:100%;overflow:auto;text-align:center;padding:1rem;">
                    <img id="imgBerkas" src="" alt="Berkas" style="max-width:100%;object-fit:contain;">
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    document.querySelectorAll('.btn-lihat-berkas').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const url   = this.dataset.url;
            const nama  = this.dataset.nama || 'Berkas';
            const mime  = this.dataset.mime || '';
            const isPdf = mime === 'application/pdf' || url.endsWith('.pdf');

            document.getElementById('judulBerkas').textContent = nama;

            const embed   = document.getElementById('embedBerkas');
            const imgWrap = document.getElementById('imgWrapBerkas');
            const img     = document.getElementById('imgBerkas');

            embed.removeAttribute('src'); embed.style.display = 'none';
            imgWrap.style.display = 'none'; img.src = '';

            if (isPdf) {
                embed.src           = url;
                embed.style.display = 'block';
            } else {
                img.src               = url;
                imgWrap.style.display = 'block';
            }

            new bootstrap.Modal(document.getElementById('modalLihatBerkas')).show();
        });
    });

    document.getElementById('modalLihatBerkas').addEventListener('hidden.bs.modal', function () {
        const embed = document.getElementById('embedBerkas');
        embed.removeAttribute('src');
        embed.style.display = 'none';
        document.getElementById('imgBerkas').src = '';
    });
})();
</script>

<?php if ($canVerify): ?>
<!-- Modal: Verifikasi Berkas Prestasi + Penilaian -->
<div class="modal fade" id="modalVerifyPrestasi" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered" style="max-width: 92vw;">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-award text-success me-2"></i>Verifikasi Bukti Prestasi</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info py-2">
                    Nilai poin mengikuti data master pada tabel <strong>poin_prestasi_master</strong>.
                </div>
                <div class="border rounded p-2 mb-3 bg-light">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <div class="small"><strong>Jenis Berkas:</strong> <span id="verifyJenisBerkasLabel">-</span></div>
                        <div class="small"><strong>Nama File:</strong> <span id="verifyNamaFileLabel">-</span></div>
                        <button type="button" class="btn btn-sm btn-outline-primary ms-auto" id="btnViewBerkasInVerify">
                            <i class="fas fa-eye"></i> View
                        </button>
                    </div>
                    <div id="verifyInlinePreviewWrap" class="mt-2" style="display:none;">
                        <embed id="verifyInlinePreviewPdf" src="" type="application/pdf"
                               style="width:100%;height:420px;border:1px solid #dee2e6;border-radius:6px;display:none;">
                        <div id="verifyInlinePreviewImgWrap" style="display:none;max-height:420px;overflow:auto;text-align:center;border:1px solid #dee2e6;border-radius:6px;padding:8px;background:#fff;">
                            <img id="verifyInlinePreviewImg" src="" alt="Preview Berkas" style="max-width:100%;object-fit:contain;">
                        </div>
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Jenis Prestasi <span class="text-danger">*</span></label>
                        <select id="verifyJenisPrestasi" class="form-select">
                            <option value="">-- Pilih Jenis --</option>
                            <?php foreach ($masterJenis as $jenis): ?>
                                <option value="<?= htmlspecialchars($jenis, ENT_QUOTES) ?>"><?= htmlspecialchars($masterJenisLabel[$jenis] ?? $jenis) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Tingkat <span class="text-danger">*</span></label>
                        <select id="verifyTingkatPrestasi" class="form-select">
                            <option value="">-- Pilih Tingkat --</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Peringkat <span class="text-danger">*</span></label>
                        <select id="verifyPeringkatPrestasi" class="form-select">
                            <option value="1st">Juara 1</option>
                            <option value="2nd">Juara 2</option>
                            <option value="3rd">Juara 3</option>
                            <option value="peserta">Peserta</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Poin Dasar Master</label>
                        <input type="number" id="verifyPoinBase" class="form-control" readonly>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Poin Prestasi Final</label>
                        <input type="number" id="verifyPoinFinal" class="form-control" readonly>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Tanggal Pencapaian</label>
                        <input type="date" id="verifyTanggalPrestasi" class="form-control" value="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Catatan Verifikasi</label>
                        <input type="text" id="verifyCatatanPrestasi" class="form-control" maxlength="255" placeholder="Opsional">
                    </div>
                </div>
                <div id="verifyPrestasiError" class="text-danger small mt-2" style="display:none;"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="button" id="btnKonfirmasiVerifyPrestasi" class="btn btn-success">
                    <i class="fas fa-check"></i> Verifikasi + Simpan Nilai
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Tolak Berkas -->
<div class="modal fade" id="modalTolakBerkas" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-times-circle text-danger me-2"></i>Tolak Berkas</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <label for="inputAlasanTolak" class="form-label">
                    Alasan Penolakan <span class="text-danger">*</span>
                </label>
                <textarea id="inputAlasanTolak" class="form-control" rows="3"
                          placeholder="Contoh: Foto tidak jelas, dokumen tidak sesuai..."></textarea>
                <div class="invalid-feedback">Alasan penolakan harus diisi</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="button" id="btnKonfirmasiTolak" class="btn btn-danger">
                    <i class="fas fa-times"></i> Tolak Berkas
                </button>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    const CSRF = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
    const masterMap = <?= json_encode($masterPrestasiMap, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    const jenisPrestasiBerkas = new Set([
        'prestasi_olimpiade',
        'prestasi_lomba_kabupaten',
        'prestasi_lomba_provinsi',
        'prestasi_lomba_nasional',
        'prestasi_pelatihan',
        'prestasi_kursus_bahasa'
    ]);
    const peringkatMultiplier = {
        '1st': 1.00,
        '2nd': 0.80,
        '3rd': 0.60,
        'peserta': 0.30
    };
    const defaultPresetByBerkas = {
        prestasi_olimpiade: { jenisCandidates: ['olimpiade_sains', 'kompetisi_akademik'], tingkat: 'nasional', peringkat: '1st' },
        prestasi_lomba_kabupaten: { jenisCandidates: ['kompetisi_akademik', 'lomba_inovasi', 'prestasi_olahraga'], tingkat: 'kabupaten', peringkat: '1st' },
        prestasi_lomba_provinsi: { jenisCandidates: ['kompetisi_akademik', 'lomba_inovasi', 'prestasi_olahraga'], tingkat: 'provinsi', peringkat: '1st' },
        prestasi_lomba_nasional: { jenisCandidates: ['kompetisi_akademik', 'lomba_inovasi', 'prestasi_olahraga'], tingkat: 'nasional', peringkat: '1st' },
        prestasi_pelatihan: { jenisCandidates: ['sertifikat_keahlian', 'penghargaan_sekolah'], tingkat: 'nasional', peringkat: 'peserta' },
        prestasi_kursus_bahasa: { jenisCandidates: ['sertifikat_kursus', 'sertifikat_keahlian'], tingkat: 'nasional', peringkat: 'peserta' }
    };
    let verifyPrestasiId = null;
    let verifyPreviewCtx = { url: '', mime: '', jenisLabel: '-', fileName: '-' };

    async function doPost(url, extra) {
        const fd = new FormData();
        fd.append('csrf_token', CSRF);
        for (const [k, v] of Object.entries(extra)) fd.append(k, v);
        const res = await fetch(url, {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: fd,
        });
        return res.json();
    }

    function notify(type, msg) {
        if (window.UI?.toast) { UI.toast(type, msg); return; }
        alert(msg);
    }

    function renderVerifyInlinePreview() {
        const url = verifyPreviewCtx.url || '';
        const mime = verifyPreviewCtx.mime || '';
        if (!url) return;

        const previewWrap = document.getElementById('verifyInlinePreviewWrap');
        const previewPdf = document.getElementById('verifyInlinePreviewPdf');
        const previewImgWrap = document.getElementById('verifyInlinePreviewImgWrap');
        const previewImg = document.getElementById('verifyInlinePreviewImg');

        const isPdf = mime === 'application/pdf' || /\.pdf($|\?)/i.test(url);
        previewWrap.style.display = '';
        if (isPdf) {
            previewPdf.src = url;
            previewPdf.style.display = 'block';
            previewImgWrap.style.display = 'none';
            previewImg.removeAttribute('src');
        } else {
            previewImg.src = url;
            previewImgWrap.style.display = 'block';
            previewPdf.style.display = 'none';
            previewPdf.removeAttribute('src');
        }
    }

    function refillTingkatOptions(jenis) {
        const select = document.getElementById('verifyTingkatPrestasi');
        select.innerHTML = '<option value="">-- Pilih Tingkat --</option>';
        const levels = masterMap[jenis] ? Object.keys(masterMap[jenis]) : [];
        levels.forEach(function (lv) {
            const opt = document.createElement('option');
            opt.value = lv;
            opt.textContent = lv.charAt(0).toUpperCase() + lv.slice(1);
            select.appendChild(opt);
        });
    }

    function recalcPoin() {
        const jenis = document.getElementById('verifyJenisPrestasi').value;
        const tingkat = document.getElementById('verifyTingkatPrestasi').value;
        const peringkat = document.getElementById('verifyPeringkatPrestasi').value;
        const base = (masterMap[jenis] && typeof masterMap[jenis][tingkat] !== 'undefined')
            ? Number(masterMap[jenis][tingkat])
            : 0;
        const mult = peringkatMultiplier[peringkat] ?? 0;
        const finalPoin = Math.round(base * mult);

        document.getElementById('verifyPoinBase').value = String(base);
        document.getElementById('verifyPoinFinal').value = String(finalPoin);
    }

    function pickFirstMasterJenis() {
        const keys = Object.keys(masterMap || {});
        return keys.length > 0 ? keys[0] : '';
    }

    function chooseJenisFromCandidates(candidates) {
        for (const c of (candidates || [])) {
            if (masterMap[c]) return c;
        }
        return pickFirstMasterJenis();
    }

    function setDefaultPrestasiByBerkas(jenisBerkas) {
        const preset = defaultPresetByBerkas[jenisBerkas] || null;
        const jenis = preset
            ? chooseJenisFromCandidates(preset.jenisCandidates)
            : pickFirstMasterJenis();

        document.getElementById('verifyJenisPrestasi').value = jenis;
        refillTingkatOptions(jenis);

        const tingkatSelect = document.getElementById('verifyTingkatPrestasi');
        const desiredTingkat = preset?.tingkat || '';
        if (desiredTingkat && masterMap[jenis] && typeof masterMap[jenis][desiredTingkat] !== 'undefined') {
            tingkatSelect.value = desiredTingkat;
        } else {
            tingkatSelect.value = tingkatSelect.options.length > 1 ? tingkatSelect.options[1].value : '';
        }

        document.getElementById('verifyPeringkatPrestasi').value = preset?.peringkat || '1st';
        recalcPoin();
    }

    document.getElementById('verifyJenisPrestasi')?.addEventListener('change', function () {
        refillTingkatOptions(this.value);
        recalcPoin();
    });
    document.getElementById('verifyTingkatPrestasi')?.addEventListener('change', recalcPoin);
    document.getElementById('verifyPeringkatPrestasi')?.addEventListener('change', recalcPoin);

    // ── Verifikasi ──────────────────────────────────────────────────────────
    document.querySelectorAll('.btn-verify-berkas').forEach(btn => {
        btn.addEventListener('click', async function () {
            const jenisBerkas = this.dataset.jenisBerkas || '';
            const id   = this.dataset.id;
            const self = this;
            if (jenisPrestasiBerkas.has(jenisBerkas)) {
                verifyPrestasiId = id;
                verifyPreviewCtx = {
                    url: this.dataset.url || '',
                    mime: this.dataset.mime || '',
                    jenisLabel: this.dataset.jenisLabel || jenisBerkas || '-',
                    fileName: this.dataset.fileName || '-',
                };

                document.getElementById('verifyJenisBerkasLabel').textContent = verifyPreviewCtx.jenisLabel;
                document.getElementById('verifyNamaFileLabel').textContent = verifyPreviewCtx.fileName;

                const previewWrap = document.getElementById('verifyInlinePreviewWrap');
                const previewPdf = document.getElementById('verifyInlinePreviewPdf');
                const previewImgWrap = document.getElementById('verifyInlinePreviewImgWrap');
                const previewImg = document.getElementById('verifyInlinePreviewImg');
                previewWrap.style.display = 'none';
                previewPdf.style.display = 'none';
                previewPdf.removeAttribute('src');
                previewImgWrap.style.display = 'none';
                previewImg.removeAttribute('src');

                document.getElementById('verifyPrestasiError').style.display = 'none';
                document.getElementById('verifyCatatanPrestasi').value = '';
                setDefaultPrestasiByBerkas(jenisBerkas);
                new bootstrap.Modal(document.getElementById('modalVerifyPrestasi')).show();
                renderVerifyInlinePreview();
                return;
            }

            if (!confirm('Verifikasi berkas ini sebagai sah?')) return;
            self.disabled = true;
            try {
                const res = await doPost('/admin/ppdb/berkas/' + id + '/verify', {});
                if (res.success) {
                    notify('success', res.message);
                    setTimeout(() => location.reload(), 900);
                } else {
                    notify('error', res.message ?? 'Gagal verifikasi');
                    self.disabled = false;
                }
            } catch (_) {
                notify('error', 'Terjadi kesalahan jaringan');
                self.disabled = false;
            }
        });
    });

    document.getElementById('btnViewBerkasInVerify')?.addEventListener('click', function () {
        renderVerifyInlinePreview();
    });

    document.getElementById('btnKonfirmasiVerifyPrestasi')?.addEventListener('click', async function () {
        const jenis = document.getElementById('verifyJenisPrestasi').value;
        const tingkat = document.getElementById('verifyTingkatPrestasi').value;
        const peringkat = document.getElementById('verifyPeringkatPrestasi').value;
        const poin = Number(document.getElementById('verifyPoinFinal').value || '0');
        const tanggal = document.getElementById('verifyTanggalPrestasi').value;
        const catatan = document.getElementById('verifyCatatanPrestasi').value.trim();
        const err = document.getElementById('verifyPrestasiError');

        if (!verifyPrestasiId) return;
        if (!jenis || !tingkat || !peringkat || poin < 0) {
            err.textContent = 'Jenis, tingkat, peringkat, dan poin prestasi wajib valid.';
            err.style.display = '';
            return;
        }

        this.disabled = true;
        try {
            const res = await doPost('/admin/ppdb/berkas/' + verifyPrestasiId + '/verify', {
                jenis_prestasi: jenis,
                tingkat: tingkat,
                peringkat: peringkat,
                poin_prestasi: String(poin),
                tanggal_pencapaian: tanggal,
                catatan: catatan
            });
            if (res.success) {
                bootstrap.Modal.getInstance(document.getElementById('modalVerifyPrestasi')).hide();
                notify('success', res.message);
                setTimeout(() => location.reload(), 900);
            } else {
                err.textContent = res.message ?? 'Gagal memverifikasi berkas prestasi.';
                err.style.display = '';
                this.disabled = false;
            }
        } catch (_) {
            err.textContent = 'Terjadi kesalahan jaringan.';
            err.style.display = '';
            this.disabled = false;
        }
    });

    // ── Tolak (buka modal) ──────────────────────────────────────────────────
    let rejectId = null;
    document.querySelectorAll('.btn-reject-berkas').forEach(btn => {
        btn.addEventListener('click', function () {
            rejectId = this.dataset.id;
            const ta = document.getElementById('inputAlasanTolak');
            ta.value = '';
            ta.classList.remove('is-invalid');
            new bootstrap.Modal(document.getElementById('modalTolakBerkas')).show();
        });
    });

    document.getElementById('btnKonfirmasiTolak')?.addEventListener('click', async function () {
        const alasan = document.getElementById('inputAlasanTolak').value.trim();
        if (!alasan) {
            document.getElementById('inputAlasanTolak').classList.add('is-invalid');
            return;
        }
        this.disabled = true;
        try {
            const res = await doPost('/admin/ppdb/berkas/' + rejectId + '/reject', { alasan });
            if (res.success) {
                bootstrap.Modal.getInstance(document.getElementById('modalTolakBerkas')).hide();
                notify('success', res.message);
                setTimeout(() => location.reload(), 900);
            } else {
                notify('error', res.message ?? 'Gagal menolak');
                this.disabled = false;
            }
        } catch (_) {
            notify('error', 'Terjadi kesalahan jaringan');
            this.disabled = false;
        }
    });
})();
</script>
<?php endif; ?>

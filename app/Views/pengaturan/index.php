<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * View: Pengaturan Website
 * ═══════════════════════════════════════════════════════════════════════════
 */

require_once ROOT_PATH . '/app/Views/layouts/header.php';
?>

<div class="page-header">
    <div class="page-header-content">
        <h1 class="page-title">
            <i class="fas fa-cog"></i> Pengaturan Website
        </h1>
        <p class="page-subtitle">Kelola identitas, tampilan, dan sistem website sekolah</p>
    </div>
</div>

<!-- Kepala Sekolah (akses riwayat sesi mengajar) -->
<div class="card mb-3">
    <div class="card-header">
        <h5 class="card-title mb-0"><i class="fas fa-user-tie"></i> Kepala Sekolah</h5>
    </div>
    <div class="card-body">
        <form action="/pengaturan/kepala-sekolah" method="POST" class="row g-3 align-items-end">
            <input type="hidden" name="csrf_token"
                   value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
            <div class="col-12 col-md-8">
                <label for="kepala_sekolah_user_id" class="form-label fw-semibold">User Kepala Sekolah</label>
                <select class="form-select" id="kepala_sekolah_user_id" name="kepala_sekolah_user_id">
                    <option value="0">— Tidak ada —</option>
                    <?php foreach (($kandidatKepsek ?? []) as $kand) : ?>
                        <option value="<?= (int) $kand['id']; ?>"
                            <?= ((int) $kand['id'] === (int) ($kepalaSekolahUserId ?? 0)) ? 'selected' : ''; ?>>
                            <?= htmlspecialchars((string) $kand['nama_lengkap'], ENT_QUOTES, 'UTF-8'); ?>
                            (<?= htmlspecialchars((string) $kand['role'], ENT_QUOTES, 'UTF-8'); ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
                <div class="form-text">
                    User yang dipilih dapat melihat riwayat sesi mengajar semua guru
                    (menu Riwayat Mengajar) tanpa menjadi admin.
                </div>
            </div>
            <div class="col-12 col-md-4">
                <button type="submit" class="btn btn-primary">💾 Simpan</button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h5 class="card-title mb-0"><i class="fas fa-school"></i> Informasi Sekolah</h5>
    </div>
    <div class="card-body">
        <form action="/pengaturan/update" method="POST" enctype="multipart/form-data"
              id="app"
              data-current-logo="<?= htmlspecialchars($pengaturan['logo_sekolah'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
              data-current-banner="<?= htmlspecialchars($pengaturan['banner_web'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">

            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">

            <!-- Nama & Alamat -->
            <div class="mb-3">
                <label for="nama_sekolah" class="form-label fw-semibold">Nama Sekolah <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="nama_sekolah" name="nama_sekolah"
                       value="<?= htmlspecialchars($pengaturan['nama_sekolah'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required>
                <div class="form-text">Nama ini tampil di sidebar, judul halaman, dan footer.</div>
            </div>

            <div class="mb-3">
                <label for="alamat_sekolah" class="form-label fw-semibold">Alamat Sekolah <span class="text-danger">*</span></label>
                <textarea class="form-control" id="alamat_sekolah" name="alamat_sekolah" rows="3" required><?= htmlspecialchars($pengaturan['alamat_sekolah'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
            </div>

            <div class="row">
                <div class="col-md-4">
                    <div class="mb-3">
                        <label for="telepon_sekolah" class="form-label fw-semibold">Telepon</label>
                        <input type="tel" class="form-control" id="telepon_sekolah" name="telepon_sekolah"
                               value="<?= htmlspecialchars($pengaturan['telepon_sekolah'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                               placeholder="Contoh: 021-12345678">
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="mb-3">
                        <label for="email_sekolah" class="form-label fw-semibold">Email</label>
                        <input type="email" class="form-control" id="email_sekolah" name="email_sekolah"
                               value="<?= htmlspecialchars($pengaturan['email_sekolah'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                               placeholder="info@sekolah.sch.id">
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="mb-3">
                        <label for="website_sekolah" class="form-label fw-semibold">Website</label>
                        <input type="url" class="form-control" id="website_sekolah" name="website_sekolah"
                               value="<?= htmlspecialchars($pengaturan['website_sekolah'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                               placeholder="https://sekolah.sch.id">
                    </div>
                </div>
            </div>

            <!-- Logo & Banner -->
            <hr class="my-4">
            <h6 class="text-muted mb-3"><i class="fas fa-image"></i> Media & Gambar</h6>

            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="logo_sekolah" class="form-label fw-semibold">Logo Sekolah</label>
                        <input class="form-control" type="file" id="logo_sekolah" name="logo_sekolah"
                               accept="image/png,image/jpeg,image/gif,image/webp,image/svg+xml"
                               data-preview="logo-preview">
                        <div class="form-text">Format: PNG, JPG, GIF, WebP, SVG. Kosongkan jika tidak ingin mengubah.</div>
                        <div id="logo-preview-wrap" class="mt-2 p-2 border rounded bg-light <?= empty($pengaturan['logo_sekolah']) ? 'd-none' : ''; ?>">
                            <p class="text-muted small mb-1">Logo saat ini:</p>
                            <img id="logo-preview"
                                 src="<?= !empty($pengaturan['logo_sekolah']) ? htmlspecialchars(url($pengaturan['logo_sekolah']), ENT_QUOTES) : ''; ?>"
                                 alt="Logo Sekolah" style="max-height:80px;max-width:200px;object-fit:contain;">
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="banner_web" class="form-label fw-semibold">Banner Halaman Depan</label>
                        <input class="form-control" type="file" id="banner_web" name="banner_web"
                               accept="image/jpeg,image/png,image/webp"
                               data-preview="banner-preview">
                        <div class="form-text">Rekomendasi: 1200×400px. Kosongkan jika tidak ingin mengubah.</div>
                        <div id="banner-preview-wrap" class="mt-2 p-2 border rounded bg-light <?= empty($pengaturan['banner_web']) ? 'd-none' : ''; ?>">
                            <p class="text-muted small mb-1">Banner saat ini:</p>
                            <img id="banner-preview"
                                 src="<?= !empty($pengaturan['banner_web']) ? htmlspecialchars(url($pengaturan['banner_web']), ENT_QUOTES) : ''; ?>"
                                 alt="Banner Web" style="max-width:100%;max-height:100px;object-fit:cover;">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Peta Lokasi Interaktif -->
            <hr class="my-4">
            <h6 class="text-muted mb-3"><i class="fas fa-map-marker-alt"></i> Lokasi Sekolah di Peta</h6>

            <?php
            $lat = $pengaturan['latitude_sekolah'] ?? '';
$lng = $pengaturan['longitude_sekolah'] ?? '';
?>
            <input type="hidden" id="latitude_sekolah" name="latitude_sekolah" value="<?= htmlspecialchars($lat, ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" id="longitude_sekolah" name="longitude_sekolah" value="<?= htmlspecialchars($lng, ENT_QUOTES, 'UTF-8'); ?>">

            <div class="mb-2">
                <label class="form-label fw-semibold">Geser marker ke lokasi sekolah</label>
                <div class="input-group mb-2">
                    <input type="text" id="map-search-input" class="form-control"
                           placeholder="Cari alamat atau nama tempat..."
                           autocomplete="off">
                    <button type="button" class="btn btn-outline-secondary" id="map-search-btn">
                        <i class="fas fa-search"></i> Cari
                    </button>
                    <button type="button" class="btn btn-outline-info" id="map-my-location-btn" title="Gunakan lokasi saat ini">
                        <i class="fas fa-crosshairs"></i>
                    </button>
                </div>
                <div id="map-search-dropdown" class="list-group" style="display:none;position:absolute;z-index:9999;max-width:600px;"></div>
            </div>

            <!-- Leaflet CSS (loaded here to avoid modifying header template) -->
            <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">

            <div id="school-map" style="height:380px;border-radius:8px;border:1px solid #dee2e6;"></div>

            <div class="mt-2 d-flex align-items-center gap-3">
                <span class="text-muted small">
                    <i class="fas fa-map-pin"></i>
                    Koordinat: <strong id="map-coords-display"><?= ($lat && $lng) ? $lat . ', ' . $lng : 'Belum diatur'; ?></strong>
                </span>
                <?php if ($lat && $lng): ?>
                <a href="https://www.openstreetmap.org/?mlat=<?= $lat; ?>&mlon=<?= $lng; ?>#map=16/<?= $lat; ?>/<?= $lng; ?>"
                   target="_blank" class="btn btn-sm btn-outline-secondary">
                    <i class="fas fa-external-link-alt"></i> Lihat di OpenStreetMap
                </a>
                <?php endif; ?>
            </div>
            <div class="form-text mt-1">
                Klik pada peta atau geser marker pin untuk menentukan lokasi sekolah. Koordinat tersimpan otomatis.
            </div>

            <!-- ── Pengaturan Sistem ───────────────────────────────────────── -->
            <hr class="my-4">
            <h6 class="text-muted mb-3"><i class="fas fa-sliders"></i> Pengaturan Sistem</h6>

            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="auto_purge_days" class="form-label fw-semibold">Auto Purge Gudang</label>
                        <select class="form-select" id="auto_purge_days" name="auto_purge_days">
                            <?php
                $currentPurge = (int) ($pengaturan['auto_purge_days'] ?? 0);
$options = [
    0 => 'Tidak pernah (manual saja)',
    30 => 'Hapus otomatis setelah 30 hari',
    60 => 'Hapus otomatis setelah 60 hari',
    90 => 'Hapus otomatis setelah 90 hari',
];
foreach ($options as $val => $label) :
    ?>
                                <option value="<?= $val; ?>" <?= $currentPurge === $val ? 'selected' : ''; ?>>
                                    <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?>
                                </option>
                                <?php
endforeach; ?>
                        </select>
                        <div class="form-text">
                            Data di Gudang (Recycle Bin) yang lebih lama dari batas ini akan dihapus permanen secara otomatis.
                            Diperlukan user DB khusus (<code>sekolah_purge</code>) untuk menjalankan purge.
                        </div>
                    </div>
                </div>
            </div>

            <hr class="my-4">
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Simpan Pengaturan
                </button>
                <a href="/dashboard" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Batal
                </a>
            </div>
        </form>
    </div>
</div>

<!-- ── Pengaturan Session Timeout ─────────────────────────────────────────── -->
<div class="card mt-4">
    <div class="card-header bg-info-soft">
        <h5 class="card-title mb-0"><i class="fas fa-clock"></i> Pengaturan Session Timeout</h5>
    </div>
    <div class="card-body">
        <p class="text-muted small mb-3">
            Konfigurasi durasi session active sesuai jenis device. Session akan otomatis logout
            setelah idle time melampaui durasi yang ditentukan.
        </p>

        <form action="/pengaturan/update-session-timeout" method="POST">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">

            <!-- Session Smartphone -->
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <div class="card border-info">
                        <div class="card-body">
                            <h6 class="card-title">
                                <i class="fas fa-mobile-alt text-info"></i> Session Smartphone
                            </h6>
                            <p class="text-muted small mb-3">
                                Durasi session untuk user yang login dari smartphone (iPhone, Android Phone).
                            </p>

                            <div class="mb-3">
                                <label for="session_timeout_smartphone" class="form-label fw-semibold">
                                    Timeout (detik) <span class="text-danger">*</span>
                                </label>
                                <div class="input-group">
                                    <input type="number"
                                           class="form-control"
                                           id="session_timeout_smartphone"
                                           name="session_timeout_smartphone"
                                           value="<?= (int) ($pengaturan['session_timeout_smartphone'] ?? 21600); ?>"
                                           min="1800"
                                           max="86400"
                                           step="60"
                                           required>
                                    <span class="input-group-text">detik</span>
                                </div>

                                <div id="smartphone-display" class="mt-2 text-success fw-semibold">
                                    <!-- Akan di-update via JavaScript -->
                                </div>

                                <div class="form-text">
                                    Min: 30 menit (1800), Max: 24 jam (86400).
                                    Contoh: 21600 = 6 jam.
                                </div>
                            </div>

                            <!-- Preset buttons -->
                            <div class="btn-group w-100 mb-3" role="group">
                                <button type="button" class="btn btn-sm btn-outline-info"
                                        data-set-value="3600" data-label="1 jam">1 jam</button>
                                <button type="button" class="btn btn-sm btn-outline-info"
                                        data-set-value="10800" data-label="3 jam">3 jam</button>
                                <button type="button" class="btn btn-sm btn-outline-info"
                                        data-set-value="21600" data-label="6 jam">6 jam</button>
                                <button type="button" class="btn btn-sm btn-outline-info"
                                        data-set-value="43200" data-label="12 jam">12 jam</button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Session Desktop -->
                <div class="col-md-6">
                    <div class="card border-secondary">
                        <div class="card-body">
                            <h6 class="card-title">
                                <i class="fas fa-laptop text-secondary"></i> Session Desktop/Tablet
                            </h6>
                            <p class="text-muted small mb-3">
                                Durasi session untuk user yang login dari desktop, laptop, atau tablet.
                            </p>

                            <div class="mb-3">
                                <label for="session_timeout_desktop" class="form-label fw-semibold">
                                    Timeout (detik) <span class="text-danger">*</span>
                                </label>
                                <div class="input-group">
                                    <input type="number"
                                           class="form-control"
                                           id="session_timeout_desktop"
                                           name="session_timeout_desktop"
                                           value="<?= (int) ($pengaturan['session_timeout_desktop'] ?? 3600); ?>"
                                           min="1800"
                                           max="86400"
                                           step="60"
                                           required>
                                    <span class="input-group-text">detik</span>
                                </div>

                                <div id="desktop-display" class="mt-2 text-success fw-semibold">
                                    <!-- Akan di-update via JavaScript -->
                                </div>

                                <div class="form-text">
                                    Min: 30 menit (1800), Max: 24 jam (86400).
                                    Contoh: 3600 = 1 jam.
                                </div>
                            </div>

                            <!-- Preset buttons -->
                            <div class="btn-group w-100 mb-3" role="group">
                                <button type="button" class="btn btn-sm btn-outline-secondary"
                                        data-set-value="1800" data-label="30 min">30 min</button>
                                <button type="button" class="btn btn-sm btn-outline-secondary"
                                        data-set-value="3600" data-label="1 jam">1 jam</button>
                                <button type="button" class="btn btn-sm btn-outline-secondary"
                                        data-set-value="7200" data-label="2 jam">2 jam</button>
                                <button type="button" class="btn btn-sm btn-outline-secondary"
                                        data-set-value="14400" data-label="4 jam">4 jam</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-4 d-flex gap-2">
                <button type="submit" class="btn btn-info">
                    <i class="fas fa-save"></i> Simpan Session Timeout
                </button>
                <a href="/dashboard" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Batal
                </a>
            </div>
        </form>
    </div>
</div>

<!-- ── Pengaturan Absensi QR ─────────────────────────────────────────────── -->
<div class="card mt-4"
     id="qr-settings-app"
     data-csrf="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
    <div class="card-header">
        <h5 class="card-title mb-0"><i class="fas fa-qrcode"></i> Pengaturan Absensi QR</h5>
    </div>
    <div class="card-body">
        <p class="text-muted small mb-3">
            Atur format token QR, mode scan, dan masa berlaku kartu siswa.
            Perubahan prefix/panjang token <strong>tidak otomatis</strong> memperbarui token yang sudah ada —
            gunakan tombol <strong>Regenerate</strong> setelah mengubah setting jika diperlukan.
        </p>

        <form action="/pengaturan/update-qr" method="POST" id="form-qr">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">

            <div class="row g-3">
                <div class="col-md-3">
                    <label for="qr_token_prefix" class="form-label fw-semibold">Prefix Token</label>
                    <input type="text" class="form-control text-uppercase font-monospace"
                           id="qr_token_prefix" name="qr_token_prefix"
                           value="<?= htmlspecialchars($pengaturan['qr_token_prefix'] ?? 'SKL', ENT_QUOTES, 'UTF-8'); ?>"
                           maxlength="5" pattern="[A-Za-z]{2,5}" required>
                    <div class="form-text">2–5 huruf kapital, contoh: <code>SKL</code></div>
                </div>
                <div class="col-md-3">
                    <label for="qr_token_length" class="form-label fw-semibold">Panjang Token (random)</label>
                    <input type="number" class="form-control"
                           id="qr_token_length" name="qr_token_length"
                           value="<?= (int) ($pengaturan['qr_token_length'] ?? 32); ?>"
                           min="16" max="128" required>
                    <div class="form-text">16–128 karakter hex. Default: <code>32</code></div>
                </div>
                <div class="col-md-3">
                    <label for="qr_scan_mode" class="form-label fw-semibold">Mode Scan</label>
                    <select class="form-select" id="qr_scan_mode" name="qr_scan_mode">
                        <?php foreach (['petugas' => 'Petugas piket saja', 'mandiri' => 'Siswa mandiri', 'keduanya' => 'Keduanya'] as $v => $l) :
                            ?>
                        <option value="<?= $v; ?>" <?= ($pengaturan['qr_scan_mode'] ?? 'petugas') === $v ? 'selected' : ''; ?>>
                            <?= htmlspecialchars($l, ENT_QUOTES, 'UTF-8'); ?>
                        </option>
                            <?php
                        endforeach; ?>
                    </select>
                    <div class="form-text">Siapa yang boleh membuka portal scan.</div>
                </div>
                <div class="col-md-3">
                    <label for="qr_card_expiry" class="form-label fw-semibold">Masa Berlaku Kartu (hari)</label>
                    <input type="number" class="form-control"
                           id="qr_card_expiry" name="qr_card_expiry"
                           value="<?= (int) ($pengaturan['qr_card_expiry'] ?? 0); ?>"
                           min="0" max="3650">
                    <div class="form-text">0 = tidak pernah kadaluarsa.</div>
                </div>
            </div>

            <hr class="my-4">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Simpan Pengaturan QR
                </button>
                <button type="button" class="btn btn-warning" id="btn-regenerate-tokens">
                    <i class="fas fa-sync-alt"></i> Regenerate Semua Token
                </button>
                <a href="/absensi/kartu-qr" class="btn btn-outline-secondary">
                    <i class="fas fa-id-card"></i> Cetak Kartu QR Siswa
                </a>
                <span class="text-muted small">Regenerate memperbarui QR seluruh siswa aktif — tidak bisa dibatalkan.</span>
            </div>
        </form>

        <div id="regenerate-result" class="mt-3"></div>
    </div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
(function () {
    'use strict';

    var initLat  = <?= (isset($lat) && $lat !== '') ? (float) $lat : 'null'; ?>;
    var initLng  = <?= (isset($lng) && $lng !== '') ? (float) $lng : 'null'; ?>;
    var latInput = document.getElementById('latitude_sekolah');
    var lngInput = document.getElementById('longitude_sekolah');
    var coordsEl = document.getElementById('map-coords-display');
    var mapEl    = document.getElementById('school-map');

    if (!mapEl) return;

    // Default center: East Java / Indonesia if no coordinates saved
    var defaultLat = initLat !== null ? initLat : -7.250445;
    var defaultLng = initLng !== null ? initLng : 112.768845;
    var defaultZoom = initLat !== null ? 16 : 5;

    var map = L.map('school-map').setView([defaultLat, defaultLng], defaultZoom);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
    }).addTo(map);

    var marker = L.marker([defaultLat, defaultLng], { draggable: true }).addTo(map);

    function updateCoords(lat, lng) {
        var rLat = parseFloat(lat.toFixed(7));
        var rLng = parseFloat(lng.toFixed(7));
        latInput.value = rLat;
        lngInput.value = rLng;
        coordsEl.textContent = rLat + ', ' + rLng;
    }

    // If no saved coords, don't show a marker at default center
    if (initLat === null) {
        map.removeLayer(marker);
        marker = null;
    } else {
        updateCoords(initLat, initLng);
    }

    function placeMarker(latlng) {
        if (marker) {
            marker.setLatLng(latlng);
        } else {
            marker = L.marker(latlng, { draggable: true }).addTo(map);
            marker.on('dragend', function (e) {
                var pos = e.target.getLatLng();
                updateCoords(pos.lat, pos.lng);
            });
        }
        map.setView(latlng, Math.max(map.getZoom(), 16));
        updateCoords(latlng.lat, latlng.lng);
    }

    if (marker) {
        marker.on('dragend', function (e) {
            var pos = e.target.getLatLng();
            updateCoords(pos.lat, pos.lng);
        });
    }

    map.on('click', function (e) {
        placeMarker(e.latlng);
    });

    // ── Geocoder Search (Nominatim) ──────────────────────────────────────
    var searchInput    = document.getElementById('map-search-input');
    var searchBtn      = document.getElementById('map-search-btn');
    var searchDropdown = document.getElementById('map-search-dropdown');
    var searchTimer    = null;

    function geocode(query) {
        if (!query || query.length < 3) return;
        var url = 'https://nominatim.openstreetmap.org/search?format=json&limit=5&q=' +
                  encodeURIComponent(query);
        fetch(url, { headers: { 'Accept-Language': 'id,en' } })
            .then(function (r) { return r.json(); })
            .then(function (results) { showDropdown(results); })
            .catch(function () { /* silently fail */ });
    }

    function showDropdown(results) {
        searchDropdown.innerHTML = '';
        if (!results || results.length === 0) {
            searchDropdown.style.display = 'none';
            return;
        }
        results.forEach(function (item) {
            var a = document.createElement('a');
            a.href = '#';
            a.className = 'list-group-item list-group-item-action py-1 px-2 small';
            a.textContent = item.display_name;
            a.addEventListener('click', function (e) {
                e.preventDefault();
                searchDropdown.style.display = 'none';
                searchInput.value = item.display_name.split(',')[0];
                var ll = L.latLng(parseFloat(item.lat), parseFloat(item.lon));
                placeMarker(ll);
            });
            searchDropdown.appendChild(a);
        });
        searchDropdown.style.display = 'block';
    }

    searchInput.addEventListener('input', function () {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(function () { geocode(searchInput.value); }, 500);
    });

    searchInput.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            clearTimeout(searchTimer);
            geocode(searchInput.value);
        }
        if (e.key === 'Escape') {
            searchDropdown.style.display = 'none';
        }
    });

    searchBtn.addEventListener('click', function () {
        clearTimeout(searchTimer);
        geocode(searchInput.value);
    });

    document.addEventListener('click', function (e) {
        if (!searchDropdown.contains(e.target) && e.target !== searchInput && e.target !== searchBtn) {
            searchDropdown.style.display = 'none';
        }
    });

    // ── Geolocation ─────────────────────────────────────────────────────
    var geoBtn = document.getElementById('map-my-location-btn');
    if (geoBtn) {
        geoBtn.addEventListener('click', function () {
            if (!navigator.geolocation) {
                alert('Geolokasi tidak didukung oleh browser ini.');
                return;
            }
            geoBtn.disabled = true;
            geoBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            navigator.geolocation.getCurrentPosition(
                function (pos) {
                    geoBtn.disabled = false;
                    geoBtn.innerHTML = '<i class="fas fa-crosshairs"></i>';
                    var ll = L.latLng(pos.coords.latitude, pos.coords.longitude);
                    placeMarker(ll);
                },
                function () {
                    geoBtn.disabled = false;
                    geoBtn.innerHTML = '<i class="fas fa-crosshairs"></i>';
                    alert('Tidak dapat mengambil lokasi. Pastikan izin lokasi diberikan.');
                }
            );
        });
    }

    // Invalidate map size after tab/card becomes visible (Bootstrap accordion)
    setTimeout(function () { map.invalidateSize(); }, 300);
}());
</script>

<?php require_once ROOT_PATH . '/app/Views/layouts/footer.php'; ?>

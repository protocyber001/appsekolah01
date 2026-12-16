<?php

/**
 * ════════════════════════════════════════════════════════════════════════════
 * View: struktur_organisasi/tampil.php — Bagan Struktur Organisasi Sekolah
 * Hierarki parent-child: jabatan dengan parent sama tampil sejajar (wrap bila
 * layar tidak muat), terhubung garis koordinasi solid dari jabatan induk.
 * ════════════════════════════════════════════════════════════════════════════
 */

require_once __DIR__ . '/../layouts/header.php';

$struktur = $struktur ?? [];
$tingkatLabel = $tingkatLabel ?? [];

// Peta parent → daftar anak (urutan mengikuti tingkat, urutan, id)
// Parent yang sudah terhapus (soft delete) diperlakukan sebagai puncak.
$anakDari = [];
$semuaId = [];
foreach ($struktur as $s) {
    $semuaId[(int) $s['id']] = true;
}
foreach ($struktur as $s) {
    $pid = (int) ($s['parent_id'] ?? 0);
    if ($pid !== 0 && !isset($semuaId[$pid])) {
        $pid = 0;
    }
    $anakDari[$pid][] = $s;
}
$isAdmin = ($_SESSION['user']['role'] ?? '') === 'admin';

// Mode mindmap aktif bila ada kartu dengan posisi manual tersimpan
$pakaiPosisi = false;
foreach ($struktur as $s) {
    if (($s['pos_x'] ?? null) !== null && ($s['pos_x'] ?? '') !== '') {
        $pakaiPosisi = true;
        break;
    }
}
$csrf = htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8');

// Nama pegawai: gelar+nama (user) → nama manual → '-'
$namaPegawai = static function (array $s): string {
    $gelar = trim((string) ($s['nama_gelar'] ?? ''));
    if ($gelar !== '') {
        return $gelar;
    }
    $userNama = trim((string) ($s['user_nama'] ?? ''));
    if ($userNama !== '') {
        return $userNama;
    }

    return trim((string) ($s['nama_pegawai'] ?? '')) ?: '—';
};
$inisial = static function (string $nama): string {
    $parts = preg_split('/\s+/', trim($nama)) ?: [];
    $ini = '';
    foreach (array_slice($parts, 0, 2) as $p) {
        $ini .= mb_strtoupper(mb_substr($p, 0, 1));
    }

    return $ini ?: '?';
};

// Kartu jabatan (dipakai ulang di seluruh tingkat)
$renderKartu = static function (array $s) use ($namaPegawai, $inisial): void {
    $nama = $namaPegawai($s);
    $foto = fotoUrl(trim((string) ($s['foto_pegawai'] ?? '')), 'guru');
    $guruFoto = fotoUrl(trim((string) ($s['guru_foto'] ?? '')), 'guru');
    ?>
    <div class="so-card <?= (int) $s['tingkat'] === 1 ? 'so-puncak' : ''; ?>"
         data-so-id="<?= (int) $s['id']; ?>"
         data-so-parent="<?= (int) ($s['parent_id'] ?? 0); ?>">
        <?php if ($foto !== '') : ?>
            <img class="so-foto" src="<?= htmlspecialchars($foto, ENT_QUOTES, 'UTF-8'); ?>"
                 alt="<?= htmlspecialchars($nama, ENT_QUOTES, 'UTF-8'); ?>" draggable="false">
        <?php elseif ($guruFoto !== '') : ?>
            <img class="so-foto" src="<?= htmlspecialchars($guruFoto, ENT_QUOTES, 'UTF-8'); ?>"
                 alt="<?= htmlspecialchars($nama, ENT_QUOTES, 'UTF-8'); ?>" draggable="false">
        <?php else : ?>
            <div class="so-ava"><?= htmlspecialchars($inisial($nama), ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>
        <div class="so-jabatan">
            <?= htmlspecialchars((string) $s['nama_jabatan'], ENT_QUOTES, 'UTF-8'); ?>
        </div>
        <div class="so-nama"><?= htmlspecialchars($nama, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php if (!empty($s['deskripsi'])) : ?>
            <div class="so-desk">
                <?= htmlspecialchars((string) $s['deskripsi'], ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>
    </div>
    <?php
};

// Render simpul + anak-anaknya (rekursif); garis koordinasi digambar SVG via JS
$renderNode = static function (array $s) use (&$renderNode, $renderKartu, $anakDari): void {
    $renderKartu($s);
    $anak = $anakDari[(int) $s['id']] ?? [];
    if ($anak !== []) {
        echo '<ul class="so-children">';
        foreach ($anak as $a) {
            echo '<li class="so-node">';
            $renderNode($a);
            echo '</li>';
        }
        echo '</ul>';
    }
};
?>

<style>
    .so-bagan { max-width: 1100px; margin: 0 auto; position: relative; }
    .so-lines {
        position: absolute; top: 0; left: 0; width: 100%; height: 100%;
        pointer-events: none; z-index: 0; overflow: visible;
    }
    /* mode kanvas (mindmap): kartu bebas digeser */
    .so-canvas { position: relative; min-height: 420px; }
    .so-node-abs { position: absolute; width: max-content; }
    /* kanvas memenuhi seluruh lebar kartu putih — bukan cuma 1100px tengah */
    .so-bagan.so-mode-flat { max-width: none; }
    /* kartu putih wadah tidak memotong kartu yang digeser keluar areanya */
    .card.so-card-flat { overflow: visible; }
    .so-mode-flat .so-card { touch-action: none; }
    .so-mode-flat .so-foto { -webkit-user-drag: none; }
    .so-mode-drag .so-card { cursor: move; user-select: none; }
    .so-root-row { display: flex; flex-wrap: wrap; justify-content: center; gap: 34px; }
    .so-branch { display: flex; flex-direction: column; align-items: center; }
    .so-children {
        display: flex; flex-wrap: wrap; justify-content: center;
        list-style: none; margin: 0; padding: 26px 0 0; position: relative;
        row-gap: 46px;
    }
    .so-node {
        display: flex; flex-direction: column; align-items: center;
        position: relative; padding: 0 10px; margin: 0;
    }
    .so-card {
        position: relative; z-index: 1;
        background: #fff; border: 1px solid #d7e3f4; border-radius: 12px;
        padding: 14px 18px; min-width: 200px; max-width: 260px; text-align: center;
        box-shadow: 0 2px 6px rgba(30, 70, 140, .08);
    }
    .so-card.so-puncak { border-color: #2c6ecb; border-width: 2px; background: #f2f7ff; }
    .so-foto { width: 72px; height: 72px; border-radius: 50%; object-fit: cover; margin-bottom: 8px; border: 2px solid #cfe0f5; }
    .so-ava {
        width: 72px; height: 72px; border-radius: 50%; margin: 0 auto 8px;
        background: #2c6ecb; color: #fff; font-size: 24px; font-weight: 600;
        display: flex; align-items: center; justify-content: center;
    }
    .so-jabatan { font-weight: 700; color: #1c3d6e; font-size: 15px; }
    .so-nama { font-size: 14px; color: #333; margin-top: 2px; }
    .so-desk { font-size: 12px; color: #7a8ba3; margin-top: 4px; }
    .so-tingkat-title {
        text-align: center; font-size: 12px; letter-spacing: 1px;
        color: #7a8ba3; text-transform: uppercase; margin: 6px 0 10px;
    }
    /* bilah kontrol zoom — tombol cepat ukuran normal & tampilan luas */
    .so-zoom-bar {
        display: flex; gap: 6px; justify-content: flex-end;
        align-items: center; margin-bottom: 8px;
    }
    .so-zoom-label {
        min-width: 44px; text-align: center;
        font-size: 13px; font-weight: 600; color: #44526b;
    }
    @media (max-width: 576px) {
        .so-card { min-width: 150px; max-width: 190px; padding: 10px 12px; }
        .so-foto, .so-ava { width: 56px; height: 56px; font-size: 18px; }
    }
</style>

<div class="page-header">
    <div class="page-header-left">
        <h1>Struktur Organisasi</h1>
        <p>Jabatan &amp; pegawai dalam organisasi sekolah</p>
    </div>
    <div class="page-header-right">
        <?php if ($isAdmin) : ?>
            <a class="btn btn-primary" href="/struktur-organisasi/kelola">⚙️ Kelola Struktur</a>
            <button type="button" class="btn btn-outline-primary" id="btn-susun">🖱️ Mode Susun (Drag)</button>
            <form action="/struktur-organisasi/posisi/reset" method="POST" id="form-reset-posisi" class="d-inline"
                  style="display:none" onsubmit="return confirm('Kembalikan tata letak ke bagan otomatis?');">
                <input type="hidden" name="csrf_token" value="<?= $csrf; ?>">
                <button type="submit" class="btn btn-outline-danger">↺ Reset Tata Letak</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php if ($struktur !== []) : ?>
    <div class="so-zoom-bar">
        <button type="button" class="btn btn-sm btn-outline-secondary" id="so-zoom-out"
                title="Perkecil (50%–150%)">−</button>
        <span class="so-zoom-label" id="so-zoom-label">100%</span>
        <button type="button" class="btn btn-sm btn-outline-secondary" id="so-zoom-in"
                title="Perbesar (50%–150%)">+</button>
        <button type="button" class="btn btn-sm btn-outline-primary" id="so-zoom-normal"
                title="Ukuran normal">🖼️ Normal</button>
        <button type="button" class="btn btn-sm btn-outline-primary" id="so-zoom-luas"
                title="Tampilan lebih luas">🗺️ Luas</button>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-body so-bagan">
        <svg class="so-lines" id="so-lines" aria-hidden="true"></svg>
        <?php if ($struktur === []) : ?>
            <div class="text-center text-muted py-5">
                <div style="font-size: 40px;">🏛️</div>
                Struktur organisasi belum diisi.
                <?php if ($isAdmin) : ?>
                    <div class="mt-2">
                        <a class="btn btn-primary" href="/struktur-organisasi/kelola">Tambah jabatan pertama</a>
                    </div>
                <?php endif; ?>
            </div>
        <?php else : ?>
            <?php if ($pakaiPosisi) : ?>
                <div class="so-canvas" id="so-canvas">
                    <?php foreach ($struktur as $s) : ?>
                        <div class="so-node-abs"
                            <?php if (($s['pos_x'] ?? null) !== null && ($s['pos_x'] ?? '') !== '') : ?>
                                style="left: <?= (int) $s['pos_x']; ?>px; top: <?= (int) $s['pos_y']; ?>px;"
                            <?php endif; ?>>
                            <?php $renderKartu($s); ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else : ?>
                <div class="so-root-row">
                    <?php foreach ($anakDari[0] ?? [] as $root) : ?>
                        <div class="so-branch">
                            <?php $renderNode($root); ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>

<script>
(function () {
    var bagan = document.querySelector('.so-bagan');
    var svg = document.getElementById('so-lines');
    if (!bagan || !svg) {
        return;
    }
    var NS = 'http://www.w3.org/2000/svg';
    var isAdmin = <?= $isAdmin ? 'true' : 'false'; ?>;
    var csrf = '<?= $csrf; ?>';
    var canvas = document.getElementById('so-canvas');

    // ══ ZOOM: atur ukuran seluruh bagan (kartu + garis) ══
    var ZOOM_MIN = 50;
    var ZOOM_MAX = 150;
    var LANGKAH_ZOOM = 10;
    var zoom = parseInt(localStorage.getItem('so_zoom'), 10);
    if (isNaN(zoom)) {
        zoom = 100;
    }
    function skalaZoom() {
        return zoom / 100;
    }
    function pasangZoom() {
        if (!('zoom' in bagan.style)) {
            return;
        }
        bagan.style.zoom = zoom / 100;
        var label = document.getElementById('so-zoom-label');
        if (label) {
            label.textContent = zoom + '%';
        }
    }
    function ubahZoom(nilaiBaru) {
        zoom = Math.min(ZOOM_MAX, Math.max(ZOOM_MIN, nilaiBaru));
        try {
            localStorage.setItem('so_zoom', String(zoom));
        } catch (e) {
            // abaikan — localStorage mungkin diblokir browser
        }
        pasangZoom();
        gambarSesuaiMode();
    }

    function path(d) {
        var el = document.createElementNS(NS, 'path');
        el.setAttribute('d', d);
        el.setAttribute('stroke', '#9db4d0');
        el.setAttribute('stroke-width', '2');
        el.setAttribute('fill', 'none');
        el.setAttribute('stroke-linecap', 'square');
        svg.appendChild(el);
    }

    // ══ MODE KANVAS (MINDMAP): kartu bebas digeser, garis bezier ══
    var simpanTimer = null;
    var antreSimpan = {};

    function posisiKartu(el, bRect) {
        var z = skalaZoom();
        var r = el.getBoundingClientRect();
        return {
            cx: (r.left - bRect.left + r.width / 2) / z,
            cy: (r.top - bRect.top + r.height / 2) / z,
            top: (r.top - bRect.top) / z,
            bottom: (r.bottom - bRect.top) / z,
            left: (r.left - bRect.left) / z,
            right: (r.right - bRect.left) / z
        };
    }

    // garis menempel sisi kartu terdekat (kanan/kiri/atas/bawah) ala mindmap
    function sisiTerdekat(a, c) {
        var dx = c.cx - a.cx;
        var dy = c.cy - a.cy;
        if (Math.abs(dx) >= Math.abs(dy)) {
            return dx >= 0 ? 'kanan' : 'kiri';
        }
        return dy >= 0 ? 'bawah' : 'atas';
    }

    function pathSisi(a, c) {
        var sisi = sisiTerdekat(a, c);
        if (sisi === 'kanan' || sisi === 'kiri') {
            var arah = sisi === 'kanan' ? 1 : -1;
            var sx = sisi === 'kanan' ? a.right : a.left;
            var ex = sisi === 'kanan' ? c.left : c.right;
            var tekuk = Math.min(Math.max(Math.abs(ex - sx) / 2, 26), 90);
            return 'M' + sx + ' ' + a.cy
                + ' C' + (sx + tekuk * arah) + ' ' + a.cy
                + ', ' + (ex - tekuk * arah) + ' ' + c.cy
                + ', ' + ex + ' ' + c.cy;
        }
        var bantuk = Math.min(Math.max(Math.abs(c.cy - a.cy) / 2, 26), 90);
        if (sisi === 'bawah') {
            return 'M' + a.cx + ' ' + a.bottom
                + ' C' + a.cx + ' ' + (a.bottom + bantuk)
                + ', ' + c.cx + ' ' + (c.top - bantuk)
                + ', ' + c.cx + ' ' + c.top;
        }
        return 'M' + a.cx + ' ' + a.top
            + ' C' + a.cx + ' ' + (a.top - bantuk)
            + ', ' + c.cx + ' ' + (c.bottom + bantuk)
            + ', ' + c.cx + ' ' + c.bottom;
    }

    function gambarFlat() {
        while (svg.firstChild) {
            svg.removeChild(svg.firstChild);
        }
        var bRect = bagan.getBoundingClientRect();
        var z = skalaZoom();
        // extent gabungan: area bagan + semua kartu (bisa negatif saat keluar area putih)
        var minX = 0;
        var minY = 0;
        var maxX = bRect.width / z;
        var maxY = bRect.height / z;
        bagan.querySelectorAll('.so-node-abs').forEach(function (w) {
            var r = w.getBoundingClientRect();
            minX = Math.min(minX, (r.left - bRect.left) / z);
            minY = Math.min(minY, (r.top - bRect.top) / z);
            maxX = Math.max(maxX, (r.right - bRect.left) / z);
            maxY = Math.max(maxY, (r.bottom - bRect.top) / z);
        });
        minX -= 10;
        minY -= 10;
        maxX += 10;
        maxY += 10;
        var lebar = maxX - minX;
        var tinggi = maxY - minY;
        // svg digeser & diukur pas extent, viewBox 1:1 agar garis tidak melar/susut
        svg.style.left = minX + 'px';
        svg.style.top = minY + 'px';
        svg.style.width = lebar + 'px';
        svg.style.height = tinggi + 'px';
        svg.setAttribute('viewBox', minX + ' ' + minY + ' ' + lebar + ' ' + tinggi);
        svg.removeAttribute('width');
        svg.removeAttribute('height');

        var kartu = {};
        bagan.querySelectorAll('.so-card[data-so-id]').forEach(function (el) {
            kartu[el.getAttribute('data-so-id')] = el;
        });
        var grup = {};
        Object.keys(kartu).forEach(function (id) {
            var p = kartu[id].getAttribute('data-so-parent');
            if (!p || p === '0') {
                return;
            }
            (grup[p] = grup[p] || []).push(kartu[id]);
        });

        Object.keys(grup).forEach(function (pid) {
            var induk = kartu[pid];
            if (!induk) {
                return;
            }
            var a = posisiKartu(induk, bRect);
            grup[pid].forEach(function (anakEl) {
                var c = posisiKartu(anakEl, bRect);
                path(pathSisi(a, c));
            });
        });

        var maks = 0;
        bagan.querySelectorAll('.so-node-abs').forEach(function (w) {
            maks = Math.max(maks, (w.offsetTop + w.offsetHeight) / z);
        });
        canvas.style.minHeight = (maks + 40) + 'px';
    }

    function posisiAwalKanvas() {
        var i = 0;
        bagan.querySelectorAll('.so-node-abs').forEach(function (w) {
            if (!w.style.left) {
                w.style.left = (30 + (i % 3) * 290) + 'px';
                w.style.top = (30 + Math.floor(i / 3) * 240) + 'px';
                i++;
            }
        });
    }

    function kirimPosisi() {
        var list = Object.values(antreSimpan);
        antreSimpan = {};
        if (!list.length) {
            return;
        }
        fetch('/struktur-organisasi/posisi', {
            method: 'POST',
            headers: { 'X-CSRF-Token': csrf, 'Content-Type': 'application/json' },
            body: JSON.stringify({ posisi: list })
        }).then(function (r) {
            if (!r.ok) {
                throw new Error('HTTP ' + r.status);
            }
            return r.json();
        }).then(function (res) {
            if (!res || !res.success) {
                throw new Error((res && res.message) || 'gagal');
            }
        }).catch(function (err) {
            console.error('[SO] Gagal simpan posisi:', err);
            if (window.UI && UI.toast) {
                UI.toast('Gagal menyimpan posisi kartu — coba muat ulang halaman.', 'error');
            } else {
                alert('Gagal menyimpan posisi kartu. Coba muat ulang halaman.');
            }
        });
    }

    function aktifkanDrag() {
        if (!isAdmin) {
            return;
        }
        bagan.classList.add('so-mode-drag');
        bagan.querySelectorAll('.so-node-abs').forEach(function (w) {
            var card = w.querySelector('.so-card');
            if (!card || card.dataset.dragInit) {
                return;
            }
            card.dataset.dragInit = '1';
            card.addEventListener('dragstart', function (e) {
                e.preventDefault();
            });
            // ── drag mouse (desktop) ──
            card.addEventListener('mousedown', function (e) {
                if (e.button !== 0) {
                    return;
                }
                e.preventDefault();
                var startX = e.clientX;
                var startY = e.clientY;
                var ox = parseFloat(w.style.left) || 0;
                var oy = parseFloat(w.style.top) || 0;
                function geser(ev) {
                    ev.preventDefault();
                    var z = skalaZoom();
                    w.style.left = (ox + (ev.clientX - startX) / z) + 'px';
                    w.style.top = (oy + (ev.clientY - startY) / z) + 'px';
                    gambarFlat();
                }
                function selesai() {
                    document.removeEventListener('mousemove', geser);
                    document.removeEventListener('mouseup', selesai);
                    simpan(w, card);
                }
                document.addEventListener('mousemove', geser);
                document.addEventListener('mouseup', selesai);
            });
            // ── drag sentuhan (HP/tablet) ──
            card.addEventListener('touchstart', function (e) {
                e.preventDefault();
                var t = e.touches[0];
                var startX = t.clientX;
                var startY = t.clientY;
                var ox = parseFloat(w.style.left) || 0;
                var oy = parseFloat(w.style.top) || 0;
                function geserSentuh(ev) {
                    if (!ev.touches.length) {
                        return;
                    }
                    ev.preventDefault();
                    var p = ev.touches[0];
                    var z = skalaZoom();
                    w.style.left = (ox + (p.clientX - startX) / z) + 'px';
                    w.style.top = (oy + (p.clientY - startY) / z) + 'px';
                    gambarFlat();
                }
                function selesai() {
                    card.removeEventListener('touchmove', geserSentuh);
                    card.removeEventListener('touchend', selesai);
                    card.removeEventListener('touchcancel', selesai);
                    simpan(w, card);
                }
                card.addEventListener('touchmove', geserSentuh, { passive: false });
                card.addEventListener('touchend', selesai);
                card.addEventListener('touchcancel', selesai);
            }, { passive: false });
        });
    }

    function simpan(w, card) {
        var id = card.getAttribute('data-so-id');
        antreSimpan[id] = {
            id: parseInt(id, 10),
            x: Math.round(parseFloat(w.style.left) || 0),
            y: Math.round(parseFloat(w.style.top) || 0)
        };
        clearTimeout(simpanTimer);
        simpanTimer = setTimeout(kirimPosisi, 250);
    }

    function mulaiModeKanvas() {
        bagan.classList.add('so-mode-flat');
        var cardEl = bagan.closest('.card');
        if (cardEl) {
            cardEl.classList.add('so-card-flat');
        }
        posisiAwalKanvas();
        aktifkanDrag();
        var btnSusun = document.getElementById('btn-susun');
        if (btnSusun) {
            btnSusun.style.display = 'none';
        }
        var formReset = document.getElementById('form-reset-posisi');
        if (formReset) {
            formReset.style.display = '';
        }
        gambarFlat();
    }

    function konversiKeKanvas() {
        // lebarkan kanvas dulu agar posisi terukur dalam geometri akhir
        bagan.classList.add('so-mode-flat');
        var cardEl = bagan.closest('.card');
        if (cardEl) {
            cardEl.classList.add('so-card-flat');
        }
        var tinggiAwal = bagan.offsetHeight;
        var bRect = bagan.getBoundingClientRect();
        var rootRow = bagan.querySelector('.so-root-row');
        var kartu = Array.prototype.slice.call(
            bagan.querySelectorAll('.so-card[data-so-id]')
        );
        var data = kartu.map(function (el) {
            var r = el.getBoundingClientRect();
            var z = skalaZoom();
            return {
                el: el,
                x: (r.left - bRect.left) / z,
                y: (r.top - bRect.top) / z
            };
        });
        if (rootRow) {
            rootRow.style.display = 'none';
        }
        var cv = document.createElement('div');
        cv.id = 'so-canvas';
        cv.className = 'so-canvas';
        cv.style.minHeight = tinggiAwal + 'px';
        bagan.appendChild(cv);
        data.forEach(function (d) {
            var w = document.createElement('div');
            w.className = 'so-node-abs';
            w.style.left = Math.round(d.x) + 'px';
            w.style.top = Math.round(d.y) + 'px';
            d.el.remove();
            w.appendChild(d.el);
            cv.appendChild(w);
        });
        canvas = cv;
        mulaiModeKanvas();
    }

    var btnSusun = document.getElementById('btn-susun');
    if (btnSusun) {
        btnSusun.addEventListener('click', konversiKeKanvas);
    }

    function gambar() {
        var kartu = {};
        bagan.querySelectorAll('.so-card[data-so-id]').forEach(function (el) {
            kartu[el.getAttribute('data-so-id')] = el;
        });
        var bRect = bagan.getBoundingClientRect();
        var z = skalaZoom();
        // extent gabungan kartu (mode pohon) — svg diukur pas, viewBox 1:1
        var minX = 0;
        var minY = 0;
        var maxX = bRect.width / z;
        var maxY = bRect.height / z;
        bagan.querySelectorAll('.so-card').forEach(function (el) {
            var r = el.getBoundingClientRect();
            minX = Math.min(minX, (r.left - bRect.left) / z);
            minY = Math.min(minY, (r.top - bRect.top) / z);
            maxX = Math.max(maxX, (r.right - bRect.left) / z);
            maxY = Math.max(maxY, (r.bottom - bRect.top) / z);
        });
        minX -= 10;
        minY -= 10;
        maxX += 10;
        maxY += 10;
        var lebar = maxX - minX;
        var tinggi = maxY - minY;
        svg.style.left = minX + 'px';
        svg.style.top = minY + 'px';
        svg.style.width = lebar + 'px';
        svg.style.height = tinggi + 'px';
        svg.setAttribute('viewBox', minX + ' ' + minY + ' ' + lebar + ' ' + tinggi);
        svg.removeAttribute('width');
        svg.removeAttribute('height');
        while (svg.firstChild) {
            svg.removeChild(svg.firstChild);
        }

        var grup = {};
        Object.keys(kartu).forEach(function (id) {
            var p = kartu[id].getAttribute('data-so-parent');
            if (!p || p === '0') {
                return;
            }
            (grup[p] = grup[p] || []).push(kartu[id]);
        });

        Object.keys(grup).forEach(function (pid) {
            var induk = kartu[pid];
            if (!induk) {
                return;
            }
            var px = posisiKartu(induk, bRect).cx;
            var py = posisiKartu(induk, bRect).bottom;

            var anak = grup[pid].map(function (el) {
                var m = posisiKartu(el, bRect);
                m.el = el;
                return m;
            });
            anak.sort(function (a, b) { return a.top - b.top || a.cx - b.cx; });

            if (anak.length === 1 && Math.abs(anak[0].cx - px) < 2) {
                path('M' + px + ' ' + py + ' V' + anak[0].top);
                return;
            }

            // kelompokkan anak per baris (toleransi 4px)
            var baris = [];
            anak.forEach(function (c) {
                var b = baris[baris.length - 1];
                if (b && Math.abs(b[0].top - c.top) < 4) {
                    b.push(c);
                } else {
                    baris.push([c]);
                }
            });

            var railY = baris[0][0].top - 14;
            if (railY < py + 6) {
                railY = py + 6;
            }

            // hitung rute tiap anak dulu, supaya rel (rail) mencakup koridor
            var rute = [];
            var semuaX = [px];
            baris.forEach(function (row, ri) {
                if (ri === 0) {
                    row.forEach(function (c) {
                        rute.push('M' + c.cx + ' ' + railY + ' V' + c.top);
                        semuaX.push(c.cx);
                    });
                    return;
                }
                // area terlarang: gabungan kartu di SEMUA baris di atas
                var atas = [];
                for (var k = 0; k < ri; k++) {
                    baris[k].forEach(function (c) {
                        atas.push([c.left, c.right]);
                    });
                }
                atas.sort(function (a, b) { return a[0] - b[0]; });
                var gabung = [];
                atas.forEach(function (iv) {
                    var last = gabung[gabung.length - 1];
                    if (last && iv[0] <= last[1] + 4) {
                        last[1] = Math.max(last[1], iv[1]);
                    } else {
                        gabung.push([iv[0], iv[1]]);
                    }
                });
                // koridor = celah bebas antar kartu di semua baris atas
                var koridor = [];
                for (var j = 1; j < gabung.length; j++) {
                    var lo = gabung[j - 1][1];
                    var hi = gabung[j][0];
                    if (hi - lo > 10) {
                        koridor.push((lo + hi) / 2);
                    }
                }
                // saluran horizontal antara baris (ri-1) dan baris ri
                var maxBottom = 0;
                baris[ri - 1].forEach(function (c) {
                    maxBottom = Math.max(maxBottom, c.bottom);
                });
                var channelY = (maxBottom + baris[ri][0].top) / 2;

                row.forEach(function (c) {
                    var bebas = gabung.every(function (iv) {
                        return c.cx < iv[0] - 3 || c.cx > iv[1] + 3;
                    });
                    if (bebas) {
                        rute.push('M' + c.cx + ' ' + railY + ' V' + c.top);
                        semuaX.push(c.cx);
                        return;
                    }
                    var kx = null;
                    var terdekat = Infinity;
                    koridor.forEach(function (k) {
                        var d = Math.abs(k - c.cx);
                        if (d < terdekat) {
                            terdekat = d;
                            kx = k;
                        }
                    });
                    if (kx === null) {
                        rute.push('M' + c.cx + ' ' + railY + ' V' + c.top);
                        semuaX.push(c.cx);
                        return;
                    }
                    rute.push('M' + kx + ' ' + railY + ' V' + channelY);
                    rute.push('M' + kx + ' ' + channelY + ' H' + c.cx);
                    rute.push('M' + c.cx + ' ' + channelY + ' V' + c.top);
                    semuaX.push(kx);
                    semuaX.push(c.cx);
                });
            });

            var minX = Math.min.apply(null, semuaX);
            var maxX = Math.max.apply(null, semuaX);
            path('M' + px + ' ' + py + ' V' + railY);
            if (maxX > minX) {
                path('M' + minX + ' ' + railY + ' H' + maxX);
            }
            rute.forEach(function (d) {
                path(d);
            });
        });
    }

    function gambarSesuaiMode() {
        if (canvas) {
            gambarFlat();
        } else {
            gambar();
        }
    }

    // ══ wiring tombol zoom ══
    var zoomBar = document.querySelector('.so-zoom-bar');
    if (zoomBar && !('zoom' in bagan.style)) {
        zoomBar.style.display = 'none';
    }
    var btnZoomIn = document.getElementById('so-zoom-in');
    if (btnZoomIn) {
        btnZoomIn.addEventListener('click', function () {
            ubahZoom(zoom + LANGKAH_ZOOM);
        });
    }
    var btnZoomOut = document.getElementById('so-zoom-out');
    if (btnZoomOut) {
        btnZoomOut.addEventListener('click', function () {
            ubahZoom(zoom - LANGKAH_ZOOM);
        });
    }
    var btnZoomNormal = document.getElementById('so-zoom-normal');
    if (btnZoomNormal) {
        btnZoomNormal.addEventListener('click', function () {
            ubahZoom(100);
        });
    }
    var btnZoomLuas = document.getElementById('so-zoom-luas');
    if (btnZoomLuas) {
        btnZoomLuas.addEventListener('click', function () {
            ubahZoom(70);
        });
    }
    pasangZoom();

    window.addEventListener('resize', gambarSesuaiMode);
    window.addEventListener('load', gambarSesuaiMode);
    if (window.ResizeObserver) {
        new ResizeObserver(gambarSesuaiMode).observe(bagan);
    }
    if (canvas) {
        mulaiModeKanvas();
    } else {
        gambar();
    }
})();
</script>

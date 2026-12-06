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
                 alt="<?= htmlspecialchars($nama, ENT_QUOTES, 'UTF-8'); ?>">
        <?php elseif ($guruFoto !== '') : ?>
            <img class="so-foto" src="<?= htmlspecialchars($guruFoto, ENT_QUOTES, 'UTF-8'); ?>"
                 alt="<?= htmlspecialchars($nama, ENT_QUOTES, 'UTF-8'); ?>">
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
        pointer-events: none; z-index: 0;
    }
    .so-root-row { display: flex; flex-wrap: wrap; justify-content: center; gap: 34px; }
    .so-branch { display: flex; flex-direction: column; align-items: center; }
    .so-children {
        display: flex; flex-wrap: wrap; justify-content: center;
        list-style: none; margin: 0; padding: 26px 0 0; position: relative;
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
        <?php endif; ?>
    </div>
</div>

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
            <div class="so-root-row">
                <?php foreach ($anakDari[0] ?? [] as $root) : ?>
                    <div class="so-branch">
                        <?php $renderNode($root); ?>
                    </div>
                <?php endforeach; ?>
            </div>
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

    function path(d) {
        var el = document.createElementNS(NS, 'path');
        el.setAttribute('d', d);
        el.setAttribute('stroke', '#9db4d0');
        el.setAttribute('stroke-width', '2');
        el.setAttribute('fill', 'none');
        el.setAttribute('stroke-linecap', 'square');
        svg.appendChild(el);
    }

    function gambar() {
        var kartu = {};
        bagan.querySelectorAll('.so-card[data-so-id]').forEach(function (el) {
            kartu[el.getAttribute('data-so-id')] = el;
        });
        var bRect = bagan.getBoundingClientRect();
        svg.setAttribute('viewBox', '0 0 ' + bagan.scrollWidth + ' ' + bagan.scrollHeight);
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
            var iRect = induk.getBoundingClientRect();
            var px = iRect.left - bRect.left + iRect.width / 2;
            var py = iRect.top - bRect.top + iRect.height;
            var anak = grup[pid];
            var tops = anak.map(function (el) {
                return el.getBoundingClientRect().top - bRect.top;
            });
            var xs = anak.map(function (el) {
                var r = el.getBoundingClientRect();
                return r.left - bRect.left + r.width / 2;
            });

            if (anak.length === 1 && Math.abs(xs[0] - px) < 2) {
                path('M' + px + ' ' + py + ' V' + tops[0]);
                return;
            }

            var railY = Math.min.apply(null, tops) - 14;
            if (railY < py + 6) {
                railY = py + 6;
            }
            var minX = Math.min.apply(null, xs.concat([px]));
            var maxX = Math.max.apply(null, xs.concat([px]));

            path('M' + px + ' ' + py + ' V' + railY);
            if (maxX > minX) {
                path('M' + minX + ' ' + railY + ' H' + maxX);
            }
            xs.forEach(function (cx, i) {
                path('M' + cx + ' ' + railY + ' V' + tops[i]);
            });
        });
    }

    window.addEventListener('resize', gambar);
    window.addEventListener('load', gambar);
    if (window.ResizeObserver) {
        new ResizeObserver(gambar).observe(bagan);
    }
    gambar();
})();
</script>

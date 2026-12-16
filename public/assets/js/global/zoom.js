/**
 * ═══════════════════════════════════════════════════════════════════════════
 * Zoom Global — tombol cepat mengatur ukuran seluruh halaman.
 * ═══════════════════════════════════════════════════════════════════════════
 * - Menerapkan CSS `zoom` pada <body> (sidebar, menu, konten, footer ikut).
 * - KOREKSI OTOMATIS: beberapa implementasi zoom tidak me-reflow lebar isi
 *   (ruang kosong di kanan saat zoom-out). Setelah zoom dipasang, lebar
 *   ter-paint body DIUKUR lalu direntangkan bertahap hingga tepat sama
 *   dengan lebar layar — bekerja pada implementasi zoom lama & baru.
 * - Pada implementasi lama, tinggi sidebar (100vh/100dvh) dan klem
 *   max-width konten ikut dikompensasi via class .gz-lama.
 * - Bilah kontrol diberi counter-zoom (1/skala) agar ukurannya tetap stabil.
 * - Rentang 50%–150%, langkah 10%; preset cepat: Normal (100%) & Luas (70%).
 * - Pilihan tersimpan di localStorage (kunci: global_zoom).
 * - Disembunyikan otomatis bila browser tidak mendukung CSS `zoom`.
 */
(function () {
    'use strict';

    if (!document.body || !('zoom' in document.body.style)) {
        return;
    }

    var MIN = 50;
    var MAX = 150;
    var LANGKAH = 10;
    var KEY = 'global_zoom';

    var zoom = parseInt(localStorage.getItem(KEY), 10);
    if (isNaN(zoom)) {
        zoom = 100;
    }

    var css = document.createElement('style');
    css.textContent = [
        /* kompensasi tinggi sidebar — hanya aktif bila satuan vh ikut
           ter-zoom (dideteksi via probe), agar menu selalu tinggi penuh */
        '.gz-vh .sidebar{',
        'height:calc(100vh / var(--gz,1));',
        'height:calc(100dvh / var(--gz,1))}',
        /* klem max-width dilepas saat zoom aktif (app.css mengunci wrapper &
           konten dengan max-width:100vw / calc(100vw - sidebar)) */
        '.gz-zoom-aktif #wrapper{max-width:none}',
        '.gz-zoom-aktif #content.with-sidebar{max-width:none}',
        '.gz-bar{position:fixed;right:16px;bottom:16px;z-index:1030;display:flex;',
        'align-items:center;gap:6px;background:#fff;border:1px solid #d7e3f4;',
        'border-radius:999px;padding:6px 10px;box-shadow:0 4px 14px rgba(20,50,100,.15)}',
        '.gz-bar button{border:1px solid #cfd9e8;background:#f6f9ff;color:#1c3d6e;',
        'border-radius:999px;min-width:30px;height:30px;padding:0 10px;font-size:13px;',
        'font-weight:600;cursor:pointer}',
        '.gz-bar button:hover{background:#e8f0fc}',
        '.gz-label{min-width:42px;text-align:center;font-size:12px;font-weight:700;',
        'color:#44526b}',
        '@media (max-width:576px){.gz-bar{right:10px;bottom:10px;padding:4px 8px}}',
        /* [SEMENTARA] overlay diagnostik \u2014 dihapus setelah masalah zoom selesai */
        '.gz-debug{position:fixed;left:8px;bottom:8px;z-index:9999;background:#111;',
        'color:#7fff7f;font:11px/1.5 monospace;padding:6px 9px;border-radius:6px;',
        'white-space:pre;pointer-events:none}'
    ].join('');
    document.head.appendChild(css);

    var debug = document.createElement('div');
    debug.className = 'gz-debug';
    document.body.appendChild(debug);

    var bar = document.createElement('div');
    bar.className = 'gz-bar';
    bar.innerHTML =
        '<button type="button" data-gz="out" title="Perkecil (50%\u2013150%)">\u2212</button>' +
        '<span class="gz-label" id="gz-label">100%</span>' +
        '<button type="button" data-gz="in" title="Perbesar (50%\u2013150%)">+</button>' +
        '<button type="button" data-gz="normal" title="Ukuran normal">\ud83d\uddbc\ufe0f Normal</button>' +
        '<button type="button" data-gz="luas" title="Tampilan lebih luas">\ud83d\uddfa\ufe0f Luas</button>';
    document.body.appendChild(bar);

    var label = document.getElementById('gz-label');

    function lebarTarget() {
        /* lebar viewport tanpa scrollbar */
        return document.documentElement.clientWidth || window.innerWidth;
    }

    /* deteksi terukur: apakah satuan vh ikut ter-zoom di browser ini?
       probe setinggi 100vh diukur — bila ter-paint lebih pendek dari layar,
       berarti vh terskala dan tinggi sidebar perlu dikompensasi */
    function vhTerskala() {
        var probe = document.createElement('div');
        probe.style.cssText = 'position:absolute;left:0;top:0;height:100vh;'
            + 'width:1px;visibility:hidden;pointer-events:none;';
        document.body.appendChild(probe);
        var tinggi = probe.getBoundingClientRect().height;
        probe.parentNode.removeChild(probe);
        return tinggi < document.documentElement.clientHeight * 0.98;
    }

    function pasang() {
        var skala = zoom / 100;
        document.body.style.zoom = skala;
        document.body.style.width = 'auto';
        /* app.css menclamps body dengan max-width:100vw — saat zoom aktif
           klem ini HARUS dilepas, kalau tidak isi tak bisa memenuhi layar */
        document.body.style.maxWidth = skala !== 1 ? 'none' : '';
        document.body.classList.toggle('gz-zoom-aktif', skala !== 1);
        document.body.classList.remove('gz-lama', 'gz-vh');
        document.body.style.removeProperty('--gz');

        /* koreksi lebar: ukur lebar ter-paint body, direntangkan hingga
           tepat sama dengan lebar layar (linear, konvergen \u2264 3 iterasi) */
        var perluKoreksi = false;
        for (var i = 0; i < 3; i++) {
            var terpampang = document.body.getBoundingClientRect().width;
            if (!isFinite(terpampang) || terpampang <= 0) {
                break;
            }
            var selisih = lebarTarget() - terpampang;
            if (Math.abs(selisih) < 2) {
                break;
            }
            perluKoreksi = true;
            var persen = parseFloat(document.body.style.width) || 100;
            document.body.style.width = (persen * lebarTarget() / terpampang) + '%';
        }

        if (skala !== 1) {
            document.body.style.setProperty('--gz', skala);
            if (vhTerskala()) {
                /* satuan vh ikut ter-zoom: sidebar perlu dikompensasi */
                document.body.classList.add('gz-vh');
            }
        }

        /* counter-zoom: bilah kontrol tetap berukuran normal di layar */
        bar.style.zoom = skala !== 0 ? 1 / skala : 1;
        if (label) {
            label.textContent = zoom + '%';
        }

        /* [SEMENTARA] tampilkan angka diagnostik di layar */
        var wrap = document.getElementById('wrapper');
        var sdb = document.querySelector('.sidebar');
        var info = 'GZ zoom=' + (document.body.style.zoom || '1')
            + ' body=' + Math.round(document.body.getBoundingClientRect().width)
            + ' wrap=' + (wrap ? Math.round(wrap.getBoundingClientRect().width) : '-')
            + ' target=' + lebarTarget()
            + ' w=' + document.body.style.width
            + ' sdb=' + (sdb ? Math.round(sdb.getBoundingClientRect().height) : '-')
            + '/' + document.documentElement.clientHeight
            + ' kelas=[' + document.body.className + ']';
        debug.textContent = info;
        console.log(info);
    }

    function ubah(nilaiBaru) {
        zoom = Math.min(MAX, Math.max(MIN, nilaiBaru));
        try {
            localStorage.setItem(KEY, String(zoom));
        } catch (e) {
            // abaikan \u2014 localStorage mungkin diblokir browser
        }
        pasang();
    }

    /* re-pasang saat ukuran jendela berubah (koreksi lebar ikut menyesuaikan) */
    window.addEventListener('resize', pasang);

    bar.addEventListener('click', function (e) {
        var tombol = e.target.closest('button[data-gz]');
        if (!tombol) {
            return;
        }
        var aksi = tombol.getAttribute('data-gz');
        if (aksi === 'in') {
            ubah(zoom + LANGKAH);
        } else if (aksi === 'out') {
            ubah(zoom - LANGKAH);
        } else if (aksi === 'normal') {
            ubah(100);
        } else if (aksi === 'luas') {
            ubah(70);
        }
    });

    pasang();
})();

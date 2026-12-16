/**
 * ═══════════════════════════════════════════════════════════════════════════
 * Zoom Global — tombol cepat mengatur ukuran seluruh konten halaman.
 * ═══════════════════════════════════════════════════════════════════════════
 * - Menerapkan CSS `zoom` pada <main id="content"> (sidebar & elemen tetap
 *   tidak ikut, agar navigasi tetap stabil).
 * - Rentang 50%–150%, langkah 10%; preset cepat: Normal (100%) & Luas (70%).
 * - Pilihan tersimpan di localStorage (kunci: global_zoom) dan dipakai lagi
 *   otomatis saat halaman dibuka.
 * - Bilah kontrol mengambang di pojok kanan bawah, tidak ikut ter-zoom.
 * - Disembunyikan otomatis bila browser tidak mendukung CSS `zoom`.
 */
(function () {
    'use strict';

    var target = document.getElementById('content');
    if (!target || !('zoom' in target.style)) {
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
        '.gz-bar{position:fixed;right:16px;bottom:16px;z-index:1030;display:flex;',
        'align-items:center;gap:6px;background:#fff;border:1px solid #d7e3f4;',
        'border-radius:999px;padding:6px 10px;box-shadow:0 4px 14px rgba(20,50,100,.15)}',
        '.gz-bar button{border:1px solid #cfd9e8;background:#f6f9ff;color:#1c3d6e;',
        'border-radius:999px;min-width:30px;height:30px;padding:0 10px;font-size:13px;',
        'font-weight:600;cursor:pointer}',
        '.gz-bar button:hover{background:#e8f0fc}',
        '.gz-label{min-width:42px;text-align:center;font-size:12px;font-weight:700;',
        'color:#44526b}',
        '@media (max-width:576px){.gz-bar{right:10px;bottom:10px;padding:4px 8px}}'
    ].join('');
    document.head.appendChild(css);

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

    function pasang() {
        target.style.zoom = zoom / 100;
        if (label) {
            label.textContent = zoom + '%';
        }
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

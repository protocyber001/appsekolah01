<?php

/**
 * Portal Scan QR — Standalone View
 * ─────────────────────────────────────────────────────────────────────────
 * Fullscreen, mobile-first, TIDAK menggunakan header.php / footer.php
 * standar (tidak ada sidebar, tidak perlu login session).
 *
 * Auth dilakukan oleh JS:
 *   1. Baca device_token dari localStorage
 *   2. GET /api/scan-portal/status → validasi
 *   3. Tampilkan kamera jika valid
 * ─────────────────────────────────────────────────────────────────────────
 */
$namaSekolah = htmlspecialchars($settings['nama_sekolah'] ?? 'Portal Scan Absensi', ENT_QUOTES);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="theme-color" content="#1a237e">
    <title>Portal Scan — <?= $namaSekolah; ?></title>
    <link rel="manifest" href="/manifest.json">
    <link rel="icon" href="/assets/img/icon-192.png" type="image/png">

    <style>
        /* ── Reset & Variabel ─────────────────────────────────────────────── */
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --primary:   #1a237e;
            --secondary: #283593;
            --success:   #2e7d32;
            --danger:    #c62828;
            --warning:   #e65100;
            --info:      #0277bd;
            --bg:        #0d1117;
            --surface:   #161b22;
            --border:    #30363d;
            --text:      #e6edf3;
            --muted:     #8b949e;
            --accent:    #4fc3f7;
        }

        html, body {
            height: 100%;
            background: var(--bg);
            color: var(--text);
            font-family: system-ui, -apple-system, 'Segoe UI', sans-serif;
            overflow: hidden;
            -webkit-tap-highlight-color: transparent;
        }

        /* ── Screen: Loading ─────────────────────────────────────────────── */
        #screen-loading {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            height: 100vh;
            gap: 16px;
        }

        .spinner {
            width: 48px; height: 48px;
            border: 4px solid rgba(255,255,255,0.1);
            border-top-color: var(--accent);
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
        }

        @keyframes spin { to { transform: rotate(360deg); } }

        /* ── Screen: Unauthorized ────────────────────────────────────────── */
        #screen-unauthorized {
            display: none;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            height: 100vh;
            padding: 32px 24px;
            text-align: center;
            gap: 12px;
        }

        #screen-unauthorized .icon-lock { font-size: 72px; }

        #screen-unauthorized h1 {
            font-size: 1.4rem;
            font-weight: 700;
            color: #ef5350;
            margin-top: 4px;
        }

        #screen-unauthorized p {
            color: var(--muted);
            font-size: 0.9rem;
            line-height: 1.6;
            max-width: 300px;
        }

        /* ── Screen: Scanner ─────────────────────────────────────────────── */
        #screen-scanner {
            display: none;
            flex-direction: column;
            height: 100vh;
        }

        /* Header */
        .portal-header {
            background: var(--primary);
            padding: 8px 14px;
            display: flex;
            align-items: center;
            gap: 10px;
            flex-shrink: 0;
        }

        .status-dot {
            width: 10px; height: 10px;
            border-radius: 50%;
            background: #4caf50;
            flex-shrink: 0;
            box-shadow: 0 0 0 3px rgba(76,175,80,0.3);
            animation: pulse 2s ease-in-out infinite;
        }

        @keyframes pulse {
            0%, 100% { box-shadow: 0 0 0 3px rgba(76,175,80,0.3); }
            50%       { box-shadow: 0 0 0 6px rgba(76,175,80,0.1); }
        }

        .header-title {
            flex: 1;
            min-width: 0;
        }

        .header-title .school { font-size: 0.82rem; font-weight: 700; color: #fff; }
        .header-title .device { font-size: 0.7rem; color: rgba(255,255,255,0.65); margin-top: 1px; }

        .clock-badge {
            font-size: 1rem;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
            color: #fff;
            background: rgba(255,255,255,0.15);
            padding: 4px 10px;
            border-radius: 8px;
            white-space: nowrap;
        }

        /* Baris info piket */
        .piket-bar {
            background: var(--secondary);
            padding: 5px 14px;
            font-size: 0.76rem;
            color: rgba(255,255,255,0.8);
            display: flex;
            align-items: center;
            gap: 6px;
            flex-shrink: 0;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* Area kamera */
        .camera-area {
            position: relative;
            flex: 1;
            overflow: hidden;
            background: #000;
        }

        #qr-reader {
            width: 100% !important;
            height: 100% !important;
        }

        /* Override html5-qrcode default UI */
        #qr-reader > * { border: none !important; }
        #qr-reader video {
            width: 100% !important;
            height: 100% !important;
            object-fit: cover !important;
            border: none !important;
        }
        #qr-reader__scan_region { background: transparent !important; }
        #qr-reader__dashboard { display: none !important; }

        /* Overlay frame */
        .scan-overlay {
            position: absolute;
            inset: 0;
            pointer-events: none;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .scan-frame {
            width: min(260px, 68vw);
            height: min(260px, 68vw);
            position: relative;
        }

        /* Sudut frame */
        .scan-frame .c { position: absolute; width: 36px; height: 36px; border: 3px solid rgba(255,255,255,0.9); }
        .scan-frame .c-tl { top:0; left:0;  border-right:none; border-bottom:none; border-radius: 4px 0 0 0; }
        .scan-frame .c-tr { top:0; right:0; border-left:none;  border-bottom:none; border-radius: 0 4px 0 0; }
        .scan-frame .c-bl { bottom:0; left:0;  border-right:none; border-top:none; border-radius: 0 0 0 4px; }
        .scan-frame .c-br { bottom:0; right:0; border-left:none;  border-top:none; border-radius: 0 0 4px 0; }

        /* Garis scan animasi */
        .scan-line {
            position: absolute;
            left: 4px; right: 4px;
            height: 2px;
            background: linear-gradient(90deg, transparent 0%, var(--accent) 50%, transparent 100%);
            animation: scanDown 2s ease-in-out infinite;
            border-radius: 2px;
        }

        @keyframes scanDown {
            0%   { top: 4px;  opacity: 0; }
            10%  { opacity: 1; }
            90%  { opacity: 1; }
            100% { top: calc(100% - 6px); opacity: 0; }
        }

        /* Overlay pemrosesan */
        .processing-overlay {
            display: none;
            position: absolute;
            inset: 0;
            background: rgba(0,0,0,0.65);
            align-items: center;
            justify-content: center;
            z-index: 20;
        }
        .processing-overlay.show { display: flex; }

        .proc-spinner {
            width: 44px; height: 44px;
            border: 4px solid rgba(255,255,255,0.2);
            border-top-color: #fff;
            border-radius: 50%;
            animation: spin 0.65s linear infinite;
        }

        /* ── Panel Hasil ─────────────────────────────────────────────────── */
        .result-panel {
            flex-shrink: 0;
            background: var(--surface);
            border-top: 1px solid var(--border);
            max-height: 42vh;
            min-height: 116px;
            overflow-y: auto;
            padding: 10px 14px 12px;
        }

        /* Counter */
        .counter-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 0.76rem;
            color: var(--muted);
            margin-bottom: 8px;
        }

        .counter-num {
            font-size: 1rem;
            font-weight: 700;
            color: var(--accent);
        }

        /* Kartu scan terakhir */
        #last-scan-card {
            display: none;
            align-items: center;
            gap: 12px;
            padding: 10px 12px;
            border-radius: 10px;
            background: rgba(255,255,255,0.04);
            border: 1px solid var(--border);
            margin-bottom: 8px;
            transition: border-color 0.25s, background 0.25s;
        }

        #last-scan-card.hadir    { border-color: #4caf50; background: rgba(76,175,80,0.07); }
        #last-scan-card.duplikat { border-color: #ff9800; background: rgba(255,152,0,0.07); }
        #last-scan-card.error    { border-color: #f44336; background: rgba(244,67,54,0.07); }

        .card-foto {
            width: 52px; height: 52px;
            border-radius: 50%;
            object-fit: cover;
            flex-shrink: 0;
            background: var(--border);
        }

        .card-avatar {
            width: 52px; height: 52px;
            border-radius: 50%;
            background: var(--border);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            flex-shrink: 0;
        }

        .card-info { flex: 1; min-width: 0; }

        .card-name {
            font-size: 0.95rem;
            font-weight: 700;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .card-meta {
            font-size: 0.74rem;
            color: var(--muted);
            margin-top: 2px;
        }

        .card-badge {
            font-size: 0.68rem;
            font-weight: 700;
            padding: 3px 8px;
            border-radius: 10px;
            white-space: nowrap;
            flex-shrink: 0;
        }

        .card-badge.hadir    { background: #4caf50; color: #fff; }
        .card-badge.duplikat { background: #ff9800; color: #fff; }
        .card-badge.error    { background: #f44336; color: #fff; }

        /* Hint awal */
        #scan-hint {
            text-align: center;
            color: var(--muted);
            font-size: 0.82rem;
            padding: 16px 0 8px;
        }

        /* Riwayat */
        #recent-list {
            list-style: none;
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .ri {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 0.76rem;
            padding: 6px 10px;
            border-radius: 8px;
            background: rgba(255,255,255,0.025);
        }

        .ri-dot {
            width: 7px; height: 7px;
            border-radius: 50%;
            flex-shrink: 0;
        }

        .ri-dot.hadir    { background: #4caf50; }
        .ri-dot.duplikat { background: #ff9800; }
        .ri-dot.error    { background: #f44336; }

        .ri-name { flex: 1; font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .ri-time { color: var(--muted); font-variant-numeric: tabular-nums; white-space: nowrap; }

        /* Badge perangkat terdaftar */
        .device-badge {
            background: rgba(46,125,50,0.18);
            border-bottom: 1px solid rgba(76,175,80,0.45);
            padding: 5px 14px;
            font-size: 0.74rem;
            color: #a5d6a7;
            font-weight: 600;
            flex-shrink: 0;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* ── Toast ───────────────────────────────────────────────────────── */
        #toast-box {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            z-index: 999;
            display: flex;
            flex-direction: column;
            gap: 8px;
            pointer-events: none;
            width: min(88vw, 360px);
        }

        .toast {
            padding: 12px 18px;
            border-radius: 12px;
            font-size: 0.88rem;
            font-weight: 700;
            text-align: center;
            animation: tIn 0.2s ease, tOut 0.3s 2.5s ease forwards;
        }

        .toast.hadir    { background: #1b5e20; color: #a5d6a7; border: 1px solid #4caf50; }
        .toast.duplikat { background: #bf360c; color: #ffccbc; border: 1px solid #ff9800; }
        .toast.error    { background: #b71c1c; color: #ffcdd2; border: 1px solid #f44336; }
        .toast.info     { background: #01579b; color: #b3e5fc; border: 1px solid #4fc3f7; }

        @keyframes tIn  { from { opacity:0; transform: scale(0.9); } to { opacity:1; transform: none; } }
        @keyframes tOut { from { opacity:1; } to { opacity:0; } }
    </style>
</head>
<body>

<!-- ══════════════════════ LOADING ══════════════════════════════════════════ -->
<div id="screen-loading">
    <div class="spinner"></div>
    <p style="color:var(--muted); font-size:0.88rem">Memvalidasi perangkat…</p>
</div>

<!-- ══════════════════════ UNAUTHORIZED ════════════════════════════════════ -->
<div id="screen-unauthorized">
    <div class="icon-lock">🔒</div>
    <h1>Perangkat Belum Terdaftar</h1>
    <p id="unauth-msg">Perangkat ini belum diotorisasi.<br>Hubungi admin untuk mendaftarkan HP ini.</p>
</div>

<!-- ══════════════════════ SCANNER ═════════════════════════════════════════ -->
<div id="screen-scanner">

    <!-- Header -->
    <div class="portal-header">
        <div class="status-dot"></div>
        <div class="header-title">
            <div class="school"><?= $namaSekolah; ?></div>
            <div class="device" id="device-label">Portal Scan Absensi</div>
        </div>
        <div class="clock-badge" id="clock">00:00:00</div>
    </div>

    <!-- Baris piket -->
    <div class="piket-bar" id="piket-bar">📋 Memuat info piket…</div>

    <!-- Badge status perangkat terdaftar (diisi oleh JS) -->
    <div id="device-badge" class="device-badge" style="display:none;">
        <span id="device-badge-text">✅ Perangkat Terdaftar</span>
    </div>

    <!-- Mode toggle untuk mobile vs laptop -->
    <div style="display: flex; gap: 0; background: var(--secondary); border-bottom: 1px solid var(--border);">
        <button id="btn-mode-qr" class="mode-btn active" style="flex:1; padding:10px; background:var(--primary); color:#fff; border:none; font-size:0.85rem; font-weight:700; cursor:pointer; border-radius:0;">📱 Scan QR</button>
        <button id="btn-mode-absen" class="mode-btn" style="flex:1; padding:10px; background:var(--secondary); color:#ccc; border:none; font-size:0.85rem; font-weight:700; cursor:pointer; border-radius:0;">🆘 Kartu Hilang</button>
        <button id="btn-mode-manual" class="mode-btn" style="flex:1; padding:10px; background:var(--secondary); color:#ccc; border:none; font-size:0.85rem; font-weight:700; cursor:pointer; border-radius:0;">💻 Input Token</button>
    </div>

    <!-- Area kamera (QR mode) -->
    <div id="container-qr" class="camera-area">
        <div id="qr-reader"></div>

        <!-- Frame overlay -->
        <div class="scan-overlay">
            <div class="scan-frame">
                <div class="c c-tl"></div>
                <div class="c c-tr"></div>
                <div class="c c-bl"></div>
                <div class="c c-br"></div>
                <div class="scan-line"></div>
            </div>
        </div>

        <!-- Overlay saat memproses -->
        <div class="processing-overlay" id="proc-overlay">
            <div class="proc-spinner"></div>
        </div>
    </div><!-- #container-qr -->

    <!-- Area form manual input (Laptop mode) -->
    <div id="container-manual" style="display:none; flex:1; overflow-y:auto; background:var(--bg); padding:20px 16px; flex-direction:column;">
        <div style="flex:1; display:flex; flex-direction:column; align-items:center; justify-content:center; gap:20px;">
            <div style="text-align:center;">
                <div style="font-size:48px; margin-bottom:12px;">💻</div>
                <h2 style="font-size:1.2rem; font-weight:700; color:#fff; margin-bottom:6px;">Input Token Manual</h2>
                <p style="color:var(--muted); font-size:0.9rem;">Untuk perangkat yang tidak memiliki kamera.<br>Copy token dari admin panel.</p>
            </div>
            <form id="form-manual-input" style="width:100%; max-width:320px; display:flex; flex-direction:column; gap:12px;">
                <div style="display:flex; flex-direction:column; gap:6px;">
                    <label for="input-pairing-token" style="color:#fff; font-size:0.85rem; font-weight:600;">Token Pairing</label>
                    <input type="text" id="input-pairing-token" placeholder="Paste token dari admin panel" style="padding:10px 12px; border:1px solid var(--border); border-radius:8px; background:var(--surface); color:#fff; font-size:0.9rem;" autocomplete="off" spellcheck="false">
                    <span style="font-size:0.75rem; color:var(--muted);">Token ini bersifat rahasia dan berlaku 10 menit.</span>
                </div>
                <button type="submit" style="padding:12px; background:var(--primary); color:#fff; border:none; border-radius:8px; font-size:0.95rem; font-weight:700; cursor:pointer;">Daftarkan Perangkat</button>
            </form>
        </div>
    </div><!-- #container-manual -->

    <!-- Area absen manual via nomor induk (kasus kartu QR siswa hilang) -->
    <div id="container-absen-manual" style="display:none; flex:1; overflow-y:auto; background:var(--bg); padding:16px; flex-direction:column;">
        <div style="max-width:420px; margin:0 auto; width:100%; display:flex; flex-direction:column; gap:14px;">
            <div style="background:rgba(230,81,0,0.12); border:1px solid rgba(230,81,0,0.45); border-radius:10px; padding:10px 12px; font-size:0.78rem; color:#ffcc80; line-height:1.5;">
                ⚠️ <b>Untuk siswa yang KEHILANGAN kartu QR.</b><br>
                Masukkan nomor induk (NISN/NIS), verifikasi nama &amp; foto,
                lalu konfirmasi. Setiap absen manual tercatat di audit log
                dan dibatasi maksimal 30x per hari per perangkat.
            </div>
            <form id="form-absen-manual" style="display:flex; flex-direction:column; gap:10px;">
                <label for="input-nomor-induk" style="color:#fff; font-size:0.85rem; font-weight:600;">Nomor Induk Siswa (NISN / NIS)</label>
                <input type="text" id="input-nomor-induk" inputmode="numeric" placeholder="Contoh: 0059123456" style="padding:12px; border:1px solid var(--border); border-radius:8px; background:var(--surface); color:#fff; font-size:1.05rem; letter-spacing:1px;" autocomplete="off" spellcheck="false">
                <button type="submit" id="btn-manual-cek" style="padding:12px; background:var(--info); color:#fff; border:none; border-radius:8px; font-size:0.95rem; font-weight:700; cursor:pointer;">🔍 Cek Siswa</button>
            </form>
            <div id="manual-verify-box" style="display:none; background:var(--surface); border:1px solid var(--border); border-radius:10px; padding:14px;">
                <div style="font-size:0.75rem; color:var(--warning); font-weight:700; margin-bottom:10px;">⚠️ VERIFIKASI IDENTITAS — pastikan siswa di depan Anda benar:</div>
                <div style="display:flex; align-items:center; gap:12px;">
                    <div id="manual-verify-foto"></div>
                    <div style="flex:1; min-width:0;">
                        <div id="manual-verify-nama" style="font-weight:700; font-size:1rem; color:#fff;"></div>
                        <div id="manual-verify-meta" style="font-size:0.78rem; color:var(--muted); margin-top:2px;"></div>
                    </div>
                </div>
                <div style="display:flex; gap:8px; margin-top:14px;">
                    <button type="button" id="btn-manual-confirm" style="flex:1; padding:11px; background:var(--success); color:#fff; border:none; border-radius:8px; font-size:0.9rem; font-weight:700; cursor:pointer;">✅ Absen Sekarang</button>
                    <button type="button" id="btn-manual-batal" style="flex:1; padding:11px; background:transparent; color:var(--muted); border:1px solid var(--border); border-radius:8px; font-size:0.9rem; font-weight:700; cursor:pointer;">❌ Batal</button>
                </div>
            </div>
        </div>
    </div><!-- #container-absen-manual -->
    <div class="result-panel">
        <div class="counter-row">
            <span>Scan hari ini</span>
            <span><span class="counter-num" id="counter">0</span> siswa</span>
        </div>

        <div id="last-scan-card">
            <!-- Diisi oleh JS -->
        </div>

        <div id="scan-hint">📷 Arahkan kamera ke kartu QR siswa</div>

        <ul id="recent-list"></ul>
    </div>

</div><!-- #screen-scanner -->

<!-- ═════════ PIN VERIFY (jika perangkat terproteksi PIN) ═════════ -->
<div id="screen-pin" style="display:none; flex-direction:column; align-items:center; justify-content:center; height:100vh; padding:24px; gap:16px; text-align:center;">
    <div style="font-size:64px;">🔒</div>
    <h2 style="font-size:1.25rem; font-weight:700; color:#fff;">Masukkan PIN Perangkat</h2>
    <p style="color:var(--muted); font-size:0.85rem; max-width:300px;">
        Perangkat ini dilindungi PIN. Masukkan PIN yang diberikan admin
        untuk mengaktifkan portal scan.
    </p>
    <div id="pin-device-label" style="color:var(--accent); font-weight:600; font-size:0.85rem;"></div>
    <form id="form-pin" style="display:flex; flex-direction:column; gap:12px; width:100%; max-width:280px;">
        <input type="password" id="input-pin" inputmode="numeric" maxlength="8"
               placeholder="PIN 4-8 digit" autocomplete="off"
               style="padding:14px; border:1px solid var(--border); border-radius:10px; background:var(--surface); color:#fff; font-size:1.4rem; text-align:center; letter-spacing:8px;">
        <button type="submit" id="btn-pin-submit"
                style="padding:12px; background:var(--primary); color:#fff; border:none; border-radius:8px; font-size:0.95rem; font-weight:700; cursor:pointer;">
            🔓 Buka Portal
        </button>
    </form>
    <div id="pin-error" style="display:none; color:#ff8a80; font-size:0.82rem; font-weight:600;"></div>
</div>

<!-- Toast box -->
<div id="toast-box"></div>

<!-- ══════════════════════ SCRIPTS ══════════════════════════════════════════ -->

<!-- html5-qrcode library -->
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>

<!-- Inject BASE_URL dari PHP -->
<script>const BASE_URL = <?= json_encode(defined('BASE_URL') ? BASE_URL : ''); ?>;</script>

<!-- Module scan portal -->
<script src="<?= url('/assets/js/modules/scanPortal.js'); ?>"></script>

</body>
</html>

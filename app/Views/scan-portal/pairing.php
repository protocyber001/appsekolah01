<?php

/**
 * Portal Scan QR — Halaman Aktivasi Perangkat (Pairing)
 * ─────────────────────────────────────────────────────────────────────────
 * HP membuka URL ini dari QR yang di-generate admin.
 * Jika berhasil: device_token disimpan ke localStorage via JS → redirect.
 * Jika gagal: tampilkan pesan error.
 *
 * Variabel dari controller:
 *   $success       bool
 *   $deviceToken   string|null   — token permanen HP (hanya jika $success)
 *   $namaPerangkat string|null
 *   $error         string|null   — pesan error (jika !$success)
 *   $baseUrl       string
 * ─────────────────────────────────────────────────────────────────────────
 */
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="<?= $success ? '#1b5e20' : '#b71c1c'; ?>">
    <title><?= $success ? 'Perangkat Berhasil Diaktifkan' : 'Aktivasi Gagal'; ?> — Portal Scan</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        :root {
            --bg:      #0d1117;
            --surface: #161b22;
            --border:  #30363d;
            --text:    #e6edf3;
            --muted:   #8b949e;
        }
        html, body {
            min-height: 100vh;
            background: var(--bg);
            color: var(--text);
            font-family: system-ui, -apple-system, 'Segoe UI', sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }
        .card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 32px 24px;
            max-width: 380px;
            width: 100%;
            text-align: center;
        }
        .icon       { font-size: 68px; line-height: 1; margin-bottom: 14px; display: block; }
        h1          { font-size: 1.25rem; font-weight: 700; margin-bottom: 10px; }
        .subtitle   { font-size: 0.88rem; color: var(--muted); line-height: 1.6; }
        .device-box {
            background: rgba(255,255,255,0.06);
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 10px 16px;
            margin: 16px 0;
            font-weight: 700;
            font-size: 1.05rem;
        }
        .btn {
            display: block;
            width: 100%;
            margin-top: 18px;
            padding: 13px;
            border: none;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 700;
            cursor: pointer;
            transition: opacity 0.15s;
        }
        .btn:active    { opacity: 0.8; }
        .btn-success   { background: #2e7d32; color: #fff; }
        .btn-danger    { background: #c62828; color: #fff; }
        .note          { font-size: 0.75rem; color: var(--muted); margin-top: 12px; line-height: 1.5; }
        .progress-bar  {
            height: 4px;
            background: rgba(255,255,255,0.1);
            border-radius: 2px;
            margin-top: 16px;
            overflow: hidden;
        }
        .progress-fill {
            height: 100%;
            background: #4caf50;
            border-radius: 2px;
            animation: fillBar 3s linear forwards;
        }
        @keyframes fillBar { from { width: 0%; } to { width: 100%; } }
    </style>
</head>
<body>
<div class="card">

    <?php if ($success) :
        ?>

        <span class="icon">✅</span>
        <h1>Perangkat Berhasil Diaktifkan!</h1>
        <p class="subtitle">Perangkat ini sekarang terdaftar sebagai:</p>
        <div class="device-box"><?= htmlspecialchars($namaPerangkat ?? '', ENT_QUOTES); ?></div>
        <p class="subtitle">Akan otomatis membuka portal scan dalam beberapa detik…</p>

        <button class="btn btn-success" id="btn-portal">🎯 Buka Portal Scan (3)</button>

        <div class="progress-bar"><div class="progress-fill"></div></div>

        <p class="note">
            Token perangkat disimpan otomatis di HP ini.<br>
            Tidak perlu aktivasi lagi ke depannya.
        </p>

        <?php else :
            ?>

        <span class="icon">❌</span>
        <h1>Aktivasi Gagal</h1>
        <p class="subtitle"><?= htmlspecialchars($error ?? 'Terjadi kesalahan.', ENT_QUOTES); ?></p>
        <button class="btn btn-danger" onclick="window.history.back()">← Kembali</button>
        <p class="note">
            Minta admin untuk membuat pairing token baru dari menu<br>
            <strong>Absensi → Manajemen Perangkat Scan</strong>.
        </p>

        <?php
        endif; ?>

</div>

<?php if ($success) :
    ?>
<script>
(function () {
    'use strict';

    // Simpan device_token ke localStorage HP
    const token  = <?= json_encode($deviceToken ?? ''); ?>;
    const portal = <?= json_encode(url('/scan-portal')); ?>;

    if (token) {
        localStorage.setItem('scan_device_token', token);
    }

    // Countdown + redirect
    let sisa = 3;
    const btn = document.getElementById('btn-portal');

    const tick = () => {
        sisa--;
        btn.textContent = '🎯 Buka Portal Scan (' + sisa + ')';
        if (sisa <= 0) {
            clearInterval(timer);
            window.location.href = portal;
        }
    };

    const timer = setInterval(tick, 1000);

    btn.addEventListener('click', function () {
        clearInterval(timer);
        window.location.href = portal;
    });
}());
</script>
    <?php
endif; ?>

</body>
</html>

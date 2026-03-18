<?php

/**
 * View: 403 Forbidden Error Page
 * Ditampilkan ketika user tidak punya akses
 */

http_response_code(403);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>403 — Akses Ditolak — <?= htmlspecialchars(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
    <style>
        #content {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 2rem;
            margin: 0;
        }

        .error-container {
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
            padding: 3rem 2rem;
            max-width: 500px;
            width: 100%;
            text-align: center;
            animation: slideUp 0.5s ease-out;
        }

        @keyframes slideUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .error-icon { font-size: 80px; margin-bottom: 1rem; display: block; }
        .error-title { font-size: 2rem; font-weight: 700; color: #2d3748; margin: 0 0 1rem 0; }
        .error-message { font-size: 1rem; color: #4a5568; margin-bottom: 2rem; line-height: 1.6; }
        .error-code { display: inline-block; background: #fff5f5; color: #c53030; padding: 0.5rem 1rem; border-radius: 6px; font-family: monospace; font-size: 0.9rem; margin-bottom: 2rem; }
        .btn-back { display: inline-block; padding: 0.875rem 2rem; background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); color: white; text-decoration: none; border-radius: 6px; font-weight: 600; transition: all 0.3s ease; }
        .btn-back:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(245, 87, 108, 0.4); }

        @media (max-width: 480px) {
            .error-container { padding: 2rem 1.5rem; }
            .error-icon { font-size: 60px; }
            .error-title { font-size: 1.5rem; }
        }
    </style>
</head>
<body>
    <div id="content">
        <div class="error-container">
            <span class="error-icon">🚫</span>
            <h1 class="error-title">403 — Akses Ditolak</h1>
            <div class="error-code">HTTP 403</div>
            <p class="error-message"><?= htmlspecialchars('Anda tidak memiliki izin untuk mengakses halaman ini.') ?></p>
            <a href="<?= url('/dashboard') ?>" class="btn-back">← Kembali ke Dashboard</a>
        </div>
    </div>
</body>
</html>

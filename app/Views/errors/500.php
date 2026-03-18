<?php

/**
 * View: 500 Internal Server Error Page
 * Ditampilkan ketika terjadi kesalahan server
 */

http_response_code(500);
$isDevelopment = (getenv('APP_ENV') === 'development');
$errorMessage = $errorMessage ?? null;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>500 — Terjadi Kesalahan Server — <?= htmlspecialchars(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
    <style>
        #content {
            background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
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
            max-width: 600px;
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
        
        .error-details {
            background: #f7fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 1.5rem;
            text-align: left;
            margin-bottom: 2rem;
            display: none;
        }

        .error-details.show { display: block; }
        .error-details pre { overflow-x: auto; font-size: 0.85rem; line-height: 1.4; color: #2d3748; }
        .error-details h4 { margin: 0 0 0.5rem 0; color: #2d3748; font-size: 0.95rem; }
        
        .btn-back { display: inline-block; padding: 0.875rem 2rem; background: linear-gradient(135deg, #fa709a 0%, #fee140 100%); color: white; text-decoration: none; border-radius: 6px; font-weight: 600; transition: all 0.3s ease; margin-right: 0.5rem; }
        .btn-back:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(250, 112, 154, 0.4); }
        .btn-details { display: none; }
        .btn-details.show { display: inline-block; }

        @media (max-width: 480px) {
            .error-container { padding: 2rem 1.5rem; }
            .error-icon { font-size: 60px; }
            .error-title { font-size: 1.5rem; }
            .btn-back { display: block; margin-bottom: 0.5rem; margin-right: 0; }
        }
    </style>
</head>
<body>
    <div id="content">
        <div class="error-container">
            <span class="error-icon">⚠️</span>
            <h1 class="error-title">500 — Terjadi Kesalahan Server</h1>
            <div class="error-code">HTTP 500</div>
            <p class="error-message"><?= htmlspecialchars('Terjadi kesalahan. Tim kami sudah diberitahu.') ?></p>

            <?php if ($isDevelopment && $errorMessage) :
                ?>
            <div class="error-details show">
                <h4>🔍 Detail Error (Development Mode):</h4>
                <pre><?= htmlspecialchars($errorMessage) ?></pre>
            </div>
                <?php
            endif; ?>

            <div>
                <a href="<?= url('/dashboard') ?>" class="btn-back">🏠 Dashboard</a>
                <?php if ($isDevelopment) :
                    ?>
                <button type="button" class="btn-details show" id="toggleDetails" style="background: #edf2f7; color: #4a5568; border: 1px solid #cbd5e0; padding: 0.875rem 2rem; border-radius: 6px; font-weight: 600; cursor: pointer; transition: all 0.3s ease;">
                    📋 Show Details
                </button>
                    <?php
                endif; ?>
            </div>
        </div>
    </div>

    <?php if ($isDevelopment) :
        ?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const btn = document.getElementById('toggleDetails');
            const details = document.querySelector('.error-details');
            
            if (btn && details) {
                btn.addEventListener('click', function() {
                    details.classList.toggle('show');
                    btn.textContent = details.classList.contains('show') ? '📋 Hide Details' : '📋 Show Details';
                });
            }
        });
    </script>
        <?php
    endif; ?>
</body>
</html>

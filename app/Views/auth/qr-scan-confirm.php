<?php

/**
 * View: QR Scan Confirm Page
 * Ditampilkan di HP ketika user scan QR code dari PC
 * User dapat confirm atau cancel login
 */

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    
    <!-- Meta untuk JavaScript -->
    <meta name="base-url" content="<?= APP_URL ?>">
    <meta name="csrf-token" content="<?= $_SESSION['csrf_token'] ?? '' ?>">
    
    <title><?= htmlspecialchars($title ?? 'Konfirmasi Login') ?> — <?= APP_NAME ?></title>
    
    <!-- CSS -->
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
    
    <style>
        html, body {
            margin: 0;
            padding: 0;
            height: 100%;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 1rem;
        }
        
        .confirm-container {
            background: white;
            border-radius: 12px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            padding: 2.5rem;
            max-width: 400px;
            width: 100%;
            animation: slideUp 0.5s ease-out;
        }
        
        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .confirm-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .confirm-icon {
            font-size: 64px;
            margin-bottom: 1rem;
            display: block;
        }
        
        .confirm-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: #2d3748;
            margin: 0;
        }
        
        .confirm-message {
            font-size: 0.95rem;
            color: #4a5568;
            margin: 0.5rem 0 0 0;
        }
        
        .device-info {
            background: #f7fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 1.25rem;
            margin: 2rem 0;
            font-size: 0.9rem;
        }
        
        .device-info-item {
            display: flex;
            justify-content: space-between;
            padding: 0.5rem 0;
        }
        
        .device-info-label {
            color: #718096;
            font-weight: 500;
        }
        
        .device-info-value {
            color: #2d3748;
            font-weight: 600;
            word-break: break-all;
        }
        
        .device-info-item:not(:last-child) {
            border-bottom: 1px solid #e2e8f0;
        }
        
        .confirm-actions {
            display: flex;
            flex-direction: column;
            gap: 1rem;
            margin-top: 2rem;
        }
        
        .btn {
            padding: 0.875rem 1.5rem;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
            box-sizing: border-box;
        }
        
        .btn-confirm {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-confirm:hover:not(:disabled) {
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.4);
            transform: translateY(-2px);
        }
        
        .btn-confirm:active:not(:disabled) {
            transform: translateY(0);
        }
        
        .btn-confirm:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }
        
        .btn-cancel {
            background: #e2e8f0;
            color: #2d3748;
            border: 1px solid #cbd5e0;
        }
        
        .btn-cancel:hover:not(:disabled) {
            background: #cbd5e0;
            transform: translateY(-2px);
        }
        
        .btn-cancel:active:not(:disabled) {
            transform: translateY(0);
        }
        
        .btn-cancel:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }
        
        .loading-spinner {
            display: none;
            width: 16px;
            height: 16px;
            border: 2px solid rgba(255,255,255,0.3);
            border-top: 2px solid white;
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        .btn-confirm.loading .loading-spinner {
            display: inline-block;
        }
        
        .btn-confirm.loading {
            position: relative;
        }
        
        /* Tablet */
        @media (max-width: 768px) {
            .confirm-container {
                padding: 2rem;
                margin: 1rem;
            }
        }
        
        /* Mobile */
        @media (max-width: 480px) {
            .confirm-container {
                padding: 1.5rem;
                margin: 0.5rem;
                border-radius: 8px;
            }
            
            .confirm-icon {
                font-size: 48px;
                margin-bottom: 0.75rem;
            }
            
            .confirm-title {
                font-size: 1.25rem;
            }
            
            .confirm-message {
                font-size: 0.9rem;
            }
            
            .device-info {
                padding: 1rem;
                margin: 1.5rem 0;
            }
            
            .device-info-item {
                padding: 0.4rem 0;
                font-size: 0.85rem;
            }
            
            .device-info-value {
                font-size: 0.8rem;
            }
            
            .btn {
                padding: 0.75rem 1rem;
                font-size: 0.95rem;
            }
            
            .confirm-actions {
                gap: 0.75rem;
                margin-top: 1.5rem;
            }
        }
            }
            
            .confirm-title {
                font-size: 1.25rem;
            }
        }
    </style>
</head>
<body>
    <div class="confirm-container">
        <div class="confirm-header">
            <span class="confirm-icon">✅</span>
            <h1 class="confirm-title">Konfirmasi Login</h1>
            <p class="confirm-message">Konfirmasi login dari perangkat lain?</p>
        </div>
        
        <div class="device-info">
            <div class="device-info-item">
                <span class="device-info-label">Browser</span>
                <span class="device-info-value"><?= htmlspecialchars($device_info['browser'] ?? 'Unknown') ?></span>
            </div>
            <div class="device-info-item">
                <span class="device-info-label">Sistem Operasi</span>
                <span class="device-info-value"><?= htmlspecialchars($device_info['os'] ?? 'Unknown') ?></span>
            </div>
            <div class="device-info-item">
                <span class="device-info-label">IP Address</span>
                <span class="device-info-value"><?= htmlspecialchars($ip_address ?? 'Unknown') ?></span>
            </div>
            <div class="device-info-item">
                <span class="device-info-label">User Agent</span>
                <span class="device-info-value" style="font-size: 0.8rem;"><?= htmlspecialchars(substr($user_agent ?? 'Unknown', 0, 60)) ?></span>
            </div>
        </div>
        
        <form id="confirm-form" class="confirm-actions">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
            <input type="hidden" name="token" value="<?= htmlspecialchars($token ?? '') ?>">
            
            <button type="submit" class="btn btn-confirm" id="confirm-btn">
                <span class="loading-spinner"></span>
                ✅ Konfirmasi Login
            </button>
            <button type="button" class="btn btn-cancel" id="cancel-btn">
                ❌ Batal
            </button>
        </form>
    </div>
    
    <script src="/assets/js/global/app.js"></script>
    <script src="/assets/js/global/api.js"></script>
    <script src="/assets/js/global/ui.js"></script>
    
    <script>
        const ConfirmForm = {
            init() {
                const form = document.getElementById('confirm-form');
                const confirmBtn = document.getElementById('confirm-btn');
                const cancelBtn = document.getElementById('cancel-btn');
                
                if (form) {
                    form.addEventListener('submit', (e) => this.handleConfirm(e));
                }
                if (cancelBtn) {
                    cancelBtn.addEventListener('click', (e) => this.handleCancel(e));
                }
            },
            
            handleConfirm(e) {
                e.preventDefault();
                
                const confirmBtn = document.getElementById('confirm-btn');
                const token = document.querySelector('input[name="token"]').value;
                const csrfToken = document.querySelector('input[name="csrf_token"]').value;
                
                confirmBtn.disabled = true;
                confirmBtn.classList.add('loading');
                
                Api.post('/api/qr-login/confirm', {
                    token: token,
                    csrf_token: csrfToken
                })
                .then(response => {
                    if (response.success) {
                        UI.toast('Login berhasil dikonfirmasi!', 'success');
                        setTimeout(() => {
                            window.location.href = response.redirect || '/dashboard';
                        }, 500);
                    } else {
                        UI.toast(response.message || 'Gagal mengkonfirmasi login', 'error');
                        confirmBtn.disabled = false;
                        confirmBtn.classList.remove('loading');
                    }
                })
                .catch(error => {
                    console.error('Confirm error:', error);
                    UI.toast('Terjadi kesalahan', 'error');
                    confirmBtn.disabled = false;
                    confirmBtn.classList.remove('loading');
                });
            },
            
            handleCancel(e) {
                e.preventDefault();
                
                const token = document.querySelector('input[name="token"]').value;
                const csrfToken = document.querySelector('input[name="csrf_token"]').value;
                
                Api.post(`/api/qr-login/cancel/${token}`, {
                    csrf_token: csrfToken
                })
                .then(() => {
                    UI.toast('Login dibatalkan', 'info');
                    window.location.href = '/login';
                })
                .catch(error => {
                    console.error('Cancel error:', error);
                    window.location.href = '/login';
                });
            }
        };
        
        document.addEventListener('DOMContentLoaded', () => {
            ConfirmForm.init();
        });
    </script>
</body>
</html>

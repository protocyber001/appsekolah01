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
    <meta name="base-url" content="<?= htmlspecialchars($base_url ?? APP_URL, ENT_QUOTES); ?>">
    <meta name="current-host" content="<?= htmlspecialchars($current_host ?? '', ENT_QUOTES); ?>">
    <meta name="csrf-token" content="<?= $_SESSION['csrf_token'] ?? ''; ?>">
    
    <title><?= htmlspecialchars($title ?? 'Konfirmasi Login'); ?> — <?= APP_NAME; ?></title>
    
    <!-- CSS -->
    <link rel="stylesheet" href="<?= asset('css/app.css'); ?>">
    <link rel="stylesheet" href="<?= asset('css/components.css'); ?>">
    
    <style>
        html, body {
            margin: 0;
            padding: 0;
            width: 100%;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            flex-direction: column;
            align-items: stretch;
            justify-content: center;
            min-height: 100vh;
            padding: 0;
            width: 100%;
            overflow-x: hidden;
        }
        
        .qr-confirm-container {
            background: white;
            border-radius: 12px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            padding: 2.5rem;
            max-width: 400px;
            width: calc(100% - 2rem);
            min-height: auto;
            max-height: 90vh;
            margin: 1rem auto;
            animation: slideUp 0.5s ease-out;
            display: flex;
            flex-direction: column;
            overflow-y: auto;
            box-sizing: border-box;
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
        
        .qr-confirm-header {
            text-align: center;
            margin-bottom: 2rem;
            flex-shrink: 0;
        }
        
        .qr-confirm-icon {
            font-size: 64px;
            margin-bottom: 1rem;
            display: block;
        }
        
        .qr-confirm-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: #2d3748;
            margin: 0;
        }
        
        .qr-confirm-message {
            font-size: 0.95rem;
            color: #4a5568;
            margin: 0.5rem 0 0 0;
        }
        
        .qr-device-info {
            background: #f7fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 1.25rem;
            margin: 2rem 0 auto 0;
            font-size: 0.9rem;
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 0;
        }
        
        .qr-device-info-item {
            display: grid;
            grid-template-columns: 120px 1fr;
            gap: 1rem;
            padding: 0.5rem 0;
            align-items: flex-start;
        }
        
        .qr-device-info-label {
            color: #718096;
            font-weight: 500;
        }
        
        .qr-device-info-value {
            color: #2d3748;
            font-weight: 600;
            word-break: break-word;
        }
        
        .qr-device-info-item:not(:last-child) {
            border-bottom: 1px solid #e2e8f0;
        }
        
        .qr-confirm-actions {
            display: flex;
            flex-direction: column;
            gap: 1rem;
            margin-top: auto;
            flex-shrink: 0;
        }
        
        .qr-btn {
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
        
        .qr-btn-confirm {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .qr-btn-confirm:hover:not(:disabled) {
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.4);
            transform: translateY(-2px);
        }
        
        .qr-btn-confirm:active:not(:disabled) {
            transform: translateY(0);
        }
        
        .qr-btn-confirm:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }
        
        .qr-btn-cancel {
            background: #e2e8f0;
            color: #2d3748;
            border: 1px solid #cbd5e0;
        }
        
        .qr-btn-cancel:hover:not(:disabled) {
            background: #cbd5e0;
            transform: translateY(-2px);
        }
        
        .qr-btn-cancel:active:not(:disabled) {
            transform: translateY(0);
        }
        
        .qr-btn-cancel:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }
        
        .qr-loading-spinner {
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
        
        .qr-btn-confirm.loading .qr-loading-spinner {
            display: inline-block;
        }
        
        /* Tablet */
        @media (max-width: 768px) {
            .qr-confirm-container {
                padding: 2rem;
                margin: 1rem auto;
                max-height: 85vh;
            }
        }
        
        /* Mobile */
        @media (max-width: 480px) {
            .qr-confirm-container {
                padding: 1.5rem;
                margin: 0.75rem auto;
                border-radius: 8px;
                width: calc(100% - 1.5rem);
            }
            
            .qr-confirm-icon {
                font-size: 48px;
                margin-bottom: 0.75rem;
            }
            
            .qr-confirm-title {
                font-size: 1.25rem;
            }
            
            .qr-confirm-message {
                font-size: 0.9rem;
            }
            
            .qr-device-info {
                padding: 1rem;
                margin: 1.5rem 0 auto 0;
            }
            
            .qr-device-info-item {
                grid-template-columns: 80px 1fr;
                padding: 0.4rem 0;
                font-size: 0.85rem;
                gap: 0.75rem;
            }
            
            .qr-device-info-label {
                font-size: 0.8rem;
            }
            
            .qr-device-info-value {
                font-size: 0.8rem;
            }
            
            .qr-btn {
                padding: 0.75rem 1rem;
                font-size: 0.95rem;
            }
            
            .qr-confirm-actions {
                gap: 0.75rem;
                margin-top: auto;
            }
        }
    </style>
</head>
<body>
    <div class="qr-confirm-container">
        <div class="qr-confirm-header">
            <span class="qr-confirm-icon">✅</span>
            <h1 class="qr-confirm-title">Konfirmasi Login</h1>
            <p class="qr-confirm-message">Konfirmasi login dari perangkat lain?</p>
        </div>
        
        <div class="qr-device-info">
            <div class="qr-device-info-item">
                <span class="qr-device-info-label">Browser</span>
                <span class="qr-device-info-value"><?= htmlspecialchars($device_info['browser'] ?? 'Unknown'); ?></span>
            </div>
            <div class="qr-device-info-item">
                <span class="qr-device-info-label">Sistem Operasi</span>
                <span class="qr-device-info-value"><?= htmlspecialchars($device_info['os'] ?? 'Unknown'); ?></span>
            </div>
            <div class="qr-device-info-item">
                <span class="qr-device-info-label">IP Address</span>
                <span class="qr-device-info-value"><?= htmlspecialchars($ip_address ?? 'Unknown'); ?></span>
            </div>
            <div class="qr-device-info-item">
                <span class="qr-device-info-label">User Agent</span>
                <span class="qr-device-info-value" style="font-size: 0.8rem;"><?= htmlspecialchars(substr($user_agent ?? 'Unknown', 0, 60)); ?></span>
            </div>
        </div>
        
        <form id="confirm-form" class="qr-confirm-actions">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? ''); ?>">
            <input type="hidden" name="token" value="<?= htmlspecialchars($token ?? ''); ?>">
            
            <button type="submit" class="qr-btn qr-btn-confirm" id="confirm-btn">
                <span class="qr-loading-spinner"></span>
                ✅ Konfirmasi Login
            </button>
            <button type="button" class="qr-btn qr-btn-cancel" id="cancel-btn">
                ❌ Batal
            </button>
        </form>
    </div>
    
    <script src="<?= asset('js/global/app.js'); ?>"></script>
    <script src="<?= asset('js/global/api.js'); ?>"></script>
    <script src="<?= asset('js/global/ui.js'); ?>"></script>
    
    <script>
        const ConfirmForm = {
            // Get base URL dari meta tag (set oleh server dengan smart host detection)
            baseUrl: document.querySelector('meta[name="base-url"]')?.content || '',
            currentHost: document.querySelector('meta[name="current-host"]')?.content || window.location.hostname,
            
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
                
                // DEBUG: Log base URL dan current host
                console.log('[ConfirmForm] baseUrl from meta:', this.baseUrl);
                console.log('[ConfirmForm] currentHost:', this.currentHost);
                console.log('[ConfirmForm] window.location.hostname:', window.location.hostname);
                console.log('[ConfirmForm] window.location.host:', window.location.host);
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
                        
                        // Explicit: gunakan response.redirect, dengan fallback ke current host
                        let redirectUrl = response.redirect;
                        if (!redirectUrl) {
                            const baseUrl = this.baseUrl.endsWith('/') ? this.baseUrl : this.baseUrl + '/';
                            redirectUrl = baseUrl + 'dashboard';
                        }
                        
                        console.log('[ConfirmForm] Redirecting to:', redirectUrl);
                        setTimeout(() => {
                            window.location.href = redirectUrl;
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
                    const baseUrl = this.baseUrl.endsWith('/') ? this.baseUrl : this.baseUrl + '/';
                    const loginUrl = baseUrl + 'login';
                    console.log('[ConfirmForm] Cancel redirect to:', loginUrl);
                    window.location.href = loginUrl;
                })
                .catch(error => {
                    console.error('Cancel error:', error);
                    const baseUrl = this.baseUrl.endsWith('/') ? this.baseUrl : this.baseUrl + '/';
                    window.location.href = baseUrl + 'login';
                });
            }
        };
        
        document.addEventListener('DOMContentLoaded', () => {
            ConfirmForm.init();
        });
    </script>
</body>
</html>

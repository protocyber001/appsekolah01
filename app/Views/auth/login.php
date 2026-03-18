<style>
    /* Login page specific styles */
    #content {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        display: flex;
        flex-direction: column;
        min-height: 100vh;
        padding: 0 !important;
        margin: 0 !important;
    }
    
    .login-wrapper {
        flex: 1;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 1rem;
    }
    
    .login-container {
        background: white;
        padding: 2.5rem;
        border-radius: 12px;
        box-shadow: 0 10px 40px rgba(0,0,0,0.2);
        width: 100%;
        max-width: 400px;
    }
    
    .login-header {
        text-align: center;
        margin-bottom: 2rem;
    }
    
    .login-header h1 {
        margin: 0 0 0.5rem 0;
        color: #333;
        font-size: 1.75rem;
    }
    
    .login-header p {
        margin: 0;
        color: #666;
        font-size: 0.95rem;
    }
    
    .form-group {
        margin-bottom: 1.25rem;
    }
    
    .form-group label {
        display: block;
        margin-bottom: 0.5rem;
        color: #333;
        font-weight: 500;
        font-size: 0.9rem;
    }
    
    .form-group input {
        width: 100%;
        padding: 0.75rem;
        border: 1px solid #ddd;
        border-radius: 6px;
        font-size: 1rem;
        transition: border-color 0.3s;
        box-sizing: border-box;
    }
    
    .form-group input:focus {
        outline: none;
        border-color: #667eea;
    }
    
    .form-actions {
        margin-top: 1.5rem;
    }
    
    .btn-login {
        width: 100%;
        padding: 0.875rem;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        border: none;
        border-radius: 6px;
        font-size: 1rem;
        font-weight: 600;
        cursor: pointer;
        transition: transform 0.2s, box-shadow 0.2s;
    }
    
    .btn-login:hover:not(:disabled) {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
    }
    
    .btn-login:active:not(:disabled) {
        transform: translateY(0);
    }
    
    .btn-login:disabled {
        opacity: 0.6;
        cursor: not-allowed;
    }
    
    .btn-toggle {
        background: none;
        border: none;
        color: #667eea;
        font-size: 0.9rem;
        font-weight: 600;
        cursor: pointer;
        transition: color 0.2s;
        padding: 0.5rem 0;
    }
    
    .btn-toggle:hover {
        color: #764ba2;
        text-decoration: underline;
    }
    
    .alert {
        padding: 0.875rem 1rem;
        border-radius: 6px;
        margin-bottom: 1.25rem;
        font-size: 0.9rem;
    }
    
    .alert-error {
        background: #fee;
        color: #c33;
        border: 1px solid #fcc;
    }
    
    .alert-info {
        background: #e7f3ff;
        color: #0066cc;
        border: 1px solid #b3d9ff;
    }
    
    .login-footer {
        background: rgba(255,255,255,0.97);
        text-align: center;
        padding: 1.2rem 0 0.7rem 0;
        border-top: 1px solid #eee;
        color: #666;
        font-size: 0.85rem;
        box-shadow: 0 -2px 12px rgba(102,126,234,0.08);
    }
    
    .login-footer p {
        margin: 0.2rem 0;
    }
    
    /* QR Code styles */
    #qr-code-display {
        position: relative;
    }
    
    #qr-code-display img.qr-code-image {
        max-width: 100%;
        height: auto;
    }
    
    .hidden {
        display: none !important;
    }
    
    #qr-timer {
        display: inline-block;
        font-weight: 600;
        padding: 4px 8px;
        border-radius: 4px;
        background: #fff3cd;
        color: #856404;
    }
    
    #qr-timer.expired {
        background: #f8d7da;
        color: #721c24;
    }
    
    @media (max-width: 768px) {
        .login-container {
            padding: 1.75rem;
        }
        
        .login-footer {
            font-size: 0.8rem;
            padding: 0.8rem 0 0.5rem 0;
        }
    }
</style>

<div class="login-wrapper">
    <div class="login-container">
            <div class="login-header">
                <h1><?= htmlspecialchars($siteSettings['nama_sekolah'] ?? APP_NAME, ENT_QUOTES, 'UTF-8') ?></h1>
                <p>Silakan login untuk melanjutkan</p>
            </div>
            
            <!-- Flash Messages -->
            <?php if (isset($_SESSION['flash_error'])) : ?>
                <div class="alert alert-error">
                    <?= htmlspecialchars($_SESSION['flash_error']) ?>
                    <?php unset($_SESSION['flash_error']); ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['flash_info'])) : ?>
                <div class="alert alert-info">
                    <?= htmlspecialchars($_SESSION['flash_info']) ?>
                    <?php unset($_SESSION['flash_info']); ?>
                </div>
            <?php endif; ?>
            
            <!-- Manual Login Form -->
            <form id="manual-login-form" method="POST" action="<?= url('/login') ?>" style="display: block;">
                <!-- CSRF Token -->
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                
                <div class="form-group">
                    <label for="email">Email</label>
                    <input 
                        type="email" 
                        id="email" 
                        name="email" 
                        required 
                        autofocus 
                        placeholder="nama@sekolah.com"
                        autocomplete="email"
                    >
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <input 
                        type="password" 
                        id="password" 
                        name="password" 
                        required 
                        placeholder="Masukkan password"
                        autocomplete="current-password"
                    >
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn-login">🔐 Login</button>
                </div>
            </form>
            
            <!-- QR Code Login Section -->
            <div id="qr-login-section" class="qr-section">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                
                <!-- Status Message Container -->
                <div id="qr-status-message" style="margin-bottom: 1rem;"></div>
                
                <div style="text-align: center; margin: 1.5rem 0;">
                    <p style="color: #666; font-size: 0.9rem; margin-bottom: 1rem;">
                        📱 Scan kode QR berikut dengan HP Anda
                    </p>
                    
                    <div id="qr-code-display" class="qr-container">
                        <div style="text-align: center; color: #718096;">
                            <p style="margin: 0 0 0.5rem 0; font-size: 0.9rem;">Klik tombol generate untuk membuat QR code</p>
                        </div>
                    </div>
                    
                    <p id="qr-timer" style="color: #718096; font-size: 0.85rem; margin: 0.5rem 0;"></p>
                </div>
                
                <div class="form-actions">
                    <button type="button" id="qr-generate-btn" class="btn-login" style="background: #48bb78;">
                        🔄 Generate QR Code
                    </button>
                </div>
            </div>
            
            <!-- Toggle Button -->
            <div style="text-align: center; margin-top: 1.5rem; padding-top: 1.5rem; border-top: 1px solid #eee;">
                <button type="button" id="qr-login-toggle" class="btn-toggle">
                    Scan QR Code →
                </button>
            </div>
        </div>
    </div>

    <div class="login-footer">
        <p>&copy; 2026 Sistem Manajemen Sekolah. All rights reserved.</p>
        <p>Version 1.0.0 | PHP <?= PHP_VERSION ?></p>
    </div>

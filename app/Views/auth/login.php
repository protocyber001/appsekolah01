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
    
    /* Host Selector Styles */
    .qr-host-selector {
        background: #f7fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 1rem;
        margin-bottom: 1.25rem;
    }
    
    .qr-host-selector-title {
        font-size: 0.85rem;
        font-weight: 600;
        color: #2d3748;
        margin-bottom: 0.75rem;
        display: block;
    }
    
    .qr-host-buttons {
        display: flex;
        gap: 0.75rem;
        flex-direction: column;
    }
    
    .qr-host-btn {
        flex: 1;
        padding: 0.75rem;
        border: 2px solid #cbd5e0;
        border-radius: 6px;
        background: white;
        cursor: pointer;
        transition: all 0.2s;
        text-align: left;
        font-size: 0.9rem;
        font-weight: 500;
        color: #4a5568;
    }
    
    .qr-host-btn:hover {
        border-color: #667eea;
        background: #f7fafc;
    }
    
    .qr-host-btn.active {
        border-color: #667eea;
        background: linear-gradient(135deg, #667eea15 0%, #764ba215 100%);
        color: #667eea;
    }
    
    .qr-host-label {
        display: block;
        font-weight: 600;
        margin-bottom: 0.25rem;
    }
    
    .qr-host-desc {
        display: block;
        font-size: 0.75rem;
        color: #718096;
        margin-top: 0.25rem;
        font-weight: 400;
    }
    
    .qr-warning {
        background: #fffaf0;
        border-left: 4px solid #f6ad55;
        padding: 0.75rem;
        border-radius: 4px;
        margin-top: 0.75rem;
        font-size: 0.8rem;
        color: #7c2d12;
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
                <h1><?= htmlspecialchars($siteSettings['nama_sekolah'] ?? APP_NAME, ENT_QUOTES, 'UTF-8'); ?></h1>
                <p>Silakan login untuk melanjutkan</p>
            </div>
            
            <!-- Flash Messages -->
            <?php if (isset($_SESSION['flash_error'])) : ?>
                <div class="alert alert-error">
                    <?= htmlspecialchars($_SESSION['flash_error']); ?>
                    <?php unset($_SESSION['flash_error']); ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['flash_info'])) : ?>
                <div class="alert alert-info">
                    <?= htmlspecialchars($_SESSION['flash_info']); ?>
                    <?php unset($_SESSION['flash_info']); ?>
                </div>
            <?php endif; ?>
            
            <!-- Manual Login Form -->
            <!-- IMPORTANT: Use relative path /login instead of url('/login') 
                 so form submits to current host (192.168.0.100 or localhost) -->
            <form id="manual-login-form" method="POST" action="/login" style="display: block;">
                <!-- CSRF Token -->
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? ''; ?>">
                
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
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? ''; ?>">
                
                <!-- Status Message Container -->
                <div id="qr-status-message" style="margin-bottom: 1rem;"></div>
                
                <!-- Host Selector (detect localhost vs IP) -->
                <div class="qr-host-selector">
                    <label class="qr-host-selector-title">🌐 Pilih cara akses untuk QR Code:</label>
                    <div class="qr-host-buttons">
                        <!-- Option 1: Localhost -->
                        <button type="button" class="qr-host-btn active" data-host="localhost" id="qr-host-localhost">
                            <span class="qr-host-label">Laptop Saja (localhost)</span>
                            <span class="qr-host-desc">HP scan dari HP yang sama jaringan ❌ Tidak bisa</span>
                        </button>
                        
                        <!-- Option 2: IP Address (LAN) -->
                        <button type="button" class="qr-host-btn" data-host="lan" id="qr-host-lan">
                            <span class="qr-host-label">Laptop + HP (IP Address)</span>
                            <span class="qr-host-desc">HP scan dari HP lain di WiFi yang sama ✅ Bisa</span>
                        </button>
                    </div>
                    <div class="qr-warning" id="qr-host-warning" style="display: none;">
                        ⚠️ HP tidak bisa akses localhost. Gunakan opsi "IP Address" untuk scan dari device lain.
                    </div>
                </div>
                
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
            
            <!-- Toggle Buttons -->
            <div style="text-align: center; margin-top: 1.5rem; padding-top: 1.5rem; border-top: 1px solid #eee;">
                <button type="button" id="qr-camera-login-toggle" class="btn-toggle"
                        style="width: 100%; margin-bottom: 0.75rem; background: #4299e1; color: #fff;">
                    📷 Login dengan Kamera (Scan Kartu QR)
                </button>
                <button type="button" id="qr-login-toggle" class="btn-toggle">
                    Login via QR Code HP →
                </button>
            </div>
        </div>
    </div>

    <!-- Modal Kamera: Login via scan kartu QR siswa -->
    <div id="qr-camera-modal" style="display: none; position: fixed; inset: 0; z-index: 9999;
         background: rgba(0,0,0,0.75); align-items: center; justify-content: center;">
        <div style="background: #fff; border-radius: 12px; padding: 1.25rem; width: 100%;
             max-width: 420px; margin: 1rem;">
            <h3 style="margin: 0 0 0.5rem; font-size: 1.05rem; color: #2d3748;">
                📷 Scan Kartu QR Siswa
            </h3>
            <p style="margin: 0 0 0.75rem; font-size: 0.85rem; color: #718096;">
                Arahkan kartu QR siswa ke kamera. Login otomatis setelah QR terbaca.
            </p>
            <div id="qr-reader-login" style="width: 100%;"></div>
            <div id="qr-camera-status" style="margin: 0.75rem 0 0; font-size: 0.85rem;
                 color: #e53e3e; display: none;"></div>
            <button type="button" id="qr-camera-close" class="btn-toggle"
                    style="width: 100%; margin-top: 1rem; background: #e2e8f0; color: #2d3748;">
                ✕ Tutup Kamera
            </button>
        </div>
    </div>

    <div class="login-footer">
        <p>&copy; 2026 Sistem Manajemen Sekolah. All rights reserved.</p>
        <p>Version 1.0.0 | PHP <?= PHP_VERSION; ?></p>
    </div>
<!-- html5-qrcode library (kamera login via scan kartu QR) -->
<script src="https://unpkg.com/html5-qrcode"></script>
<script src="/assets/js/modules/login-qr-camera.js"></script>
<script>
    // Redirect kembali ke halaman ketika sesi habis: saat modal "Sesi Anda
    // Telah Habis" muncul, URL halaman disimpan di sessionStorage. Saat form
    // login disubmit, nilai itu disisipkan sebagai hidden input redirect_to
    // yang dipakai AuthController::login() untuk mengarahkan kembali.
    document.getElementById('manual-login-form').addEventListener('submit', function () {
        try {
            const target = sessionStorage.getItem('redirect_after_login');
            if (target && target.startsWith('/') && !target.startsWith('//')) {
                let inp = document.getElementById('redirect-after-login-input');
                if (!inp) {
                    inp = document.createElement('input');
                    inp.type = 'hidden';
                    inp.id = 'redirect-after-login-input';
                    inp.name = 'redirect_to';
                    this.appendChild(inp);
                }
                inp.value = target;
                sessionStorage.removeItem('redirect_after_login');
            }
        } catch (e) { /* sessionStorage tidak tersedia */ }
    });
</script>

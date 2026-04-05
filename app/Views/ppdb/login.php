<?php
/**
 * View: Login Calon Siswa
 * Path: app/Views/ppdb/login.php
 */
?>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <!-- Header -->
            <div class="card card-header-primary mb-4">
                <div class="card-body text-center">
                    <h2 class="card-title mb-0">Login PPDB</h2>
                </div>
            </div>

            <!-- Flash Message -->
            <?php if ($flash = $this->getFlash('error')): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($flash) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <!-- Login Form -->
            <div class="card card-body">
                <form id="formLogin" method="POST" action="/ppdb/auth" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>" />

                    <!-- Email -->
                    <div class="mb-4">
                        <label for="email" class="form-label fw-bold">Email <span class="text-danger">*</span></label>
                        <input 
                            type="email" 
                            class="form-control form-control-lg" 
                            id="email" 
                            name="email" 
                            placeholder="Masukkan email pendaftaran Anda"
                            required
                            autofocus
                        />
                        <div class="invalid-feedback" id="error-email"></div>
                    </div>

                    <!-- Password -->
                    <div class="mb-4">
                        <label for="password" class="form-label fw-bold">Password <span class="text-danger">*</span></label>
                        <input 
                            type="password" 
                            class="form-control form-control-lg" 
                            id="password" 
                            name="password" 
                            placeholder="Masukkan password"
                            required
                        />
                        <div class="invalid-feedback" id="error-password"></div>
                    </div>

                    <!-- Remember Me -->
                    <div class="form-check mb-4">
                        <input class="form-check-input" type="checkbox" id="remember" name="remember" />
                        <label class="form-check-label" for="remember">
                            Ingat saya
                        </label>
                    </div>

                    <!-- Submit -->
                    <button type="submit" class="btn btn-primary btn-lg w-100 mb-3" id="btnLogin">
                        <i class="fas fa-sign-in-alt"></i> Masuk
                    </button>

                    <!-- Register Link -->
                    <p class="text-center mb-0">
                        Belum terdaftar? <a href="/ppdb/daftar" class="fw-bold">Daftar sekarang</a>
                    </p>
                </form>
            </div>

            <!-- Info -->
            <div class="card card-info mt-4">
                <div class="card-body">
                    <p class="small mb-0">
                        <i class="fas fa-info-circle"></i>
                        Gunakan email dan password yang Anda gunakan saat mendaftar.
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Safe toast fallback if global UI script didn't load
    const showToast = (msg, type) => {
        if (typeof UI !== 'undefined' && UI.toast) {
            UI.toast(msg, type);
        } else {
            alert(msg);
        }
    };

    const form = document.getElementById('formLogin');
    const btnLogin = document.getElementById('btnLogin');
    const emailInput = document.getElementById('email');
    const passwordInput = document.getElementById('password');
    const csrfInput = form.querySelector('input[name="csrf_token"]');
    
    console.log('✅ Form scripts loaded');
    console.log('Form ID:', form.id);
    console.log('Form action:', form.action);
    console.log('Initial CSRF token:', csrfInput.value.substring(0, 30));
    
    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        console.log('\n========== LOGIN ATTEMPT START ==========');
        
        // Clear previous errors
        document.querySelectorAll('.invalid-feedback').forEach(el => el.textContent = '');
        
        // Disable button
        btnLogin.disabled = true;
        const originalHtml = btnLogin.innerHTML;
        btnLogin.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Memasuki...';
        
        try {
            // Get input values
            const email = emailInput.value.trim();
            const password = passwordInput.value;
            
            console.log('Email:', email);
            console.log('Password length:', password.length);
            console.log('CSRF token (before refresh):', csrfInput.value.substring(0, 30));
            
            // Try to get fresh token
            console.log('\n--- Attempting to refresh CSRF token ---');
            try {
                const tokenResp = await fetch('/ppdb/api/csrf-token', {
                    method: 'GET',
                    credentials: 'same-origin'
                });
                
                console.log('Token endpoint response:', tokenResp.status);
                
                if (tokenResp.ok) {
                    const tokenData = await tokenResp.json();
                    console.log('Token data received:', tokenData);
                    
                    if (tokenData.token) {
                        csrfInput.value = tokenData.token;
                        console.log('✓ Token refreshed:', csrfInput.value.substring(0, 30));
                    }
                }
            } catch (e) {
                console.log('⚠️ Token refresh failed:', e.message);
            }
            
            // Now submit with simple POST
            console.log('\n--- Submitting form with POST ---');
            console.log('CSRF token (final):', csrfInput.value.substring(0, 30));
            
            // Create form data manually
            const data = new FormData();
            data.append('email', email);
            data.append('password', password);
            data.append('csrf_token', csrfInput.value);
            
            // Log what we're sending
            console.log('Form fields being sent:');
            for (let [key, value] of data.entries()) {
                const val = key === 'password' ? '*'.repeat(value.length) : 
                           key === 'csrf_token' ? value.substring(0, 30) : value;
                console.log('  -', key, ':', val);
            }
            
            // STEP 4: Send login request
            console.log('Sending POST to:', form.action);
            const loginResponse = await fetch(form.action, {
                method: 'POST',
                body: data,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin'
            });
            
            console.log('Response status:', loginResponse.status, loginResponse.statusText);
            
            // ALWAYS read response body, even on 403/401/500
            // Server sends JSON with error message on all status codes
            const result = await loginResponse.json();
            console.log('Response body:', result);
            
            if (result.success) {
                console.log('✅ LOGIN SUCCESSFUL');
                showToast('✓ Login berhasil!', 'success');
                setTimeout(() => {
                    window.location.href = '/ppdb/dashboard';
                }, 1000);
            } else {
                // Auth failed - show error
                console.log('❌ AUTH FAILED:', result.message);
                btnLogin.disabled = false;
                btnLogin.innerHTML = originalHtml;
                
                showToast(result.message || 'Login gagal', 'error');
                
                // Show field errors
                if (result.errors) {
                    Object.entries(result.errors).forEach(([field, msg]) => {
                        const el = document.getElementById('error-' + field);
                        if (el) el.textContent = msg;
                    });
                }
            }
            
        } catch (error) {
            console.error('EXCEPTION:', error.message);
            console.error('Stack:', error.stack);
            
            btnLogin.disabled = false;
            btnLogin.innerHTML = originalHtml;
            showToast('❌ Error: ' + error.message, 'error');
        }
        
        console.log('========== LOGIN ATTEMPT END ==========\n');
    });
});
</script>

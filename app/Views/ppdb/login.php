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
                <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($flash); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <!-- Login Form -->
            <div class="card card-body">
                <form id="formLogin" method="POST" action="/ppdb/auth" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? ''); ?>" />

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
    const showToast = (msg, type) => {
        if (typeof UI !== 'undefined' && UI.toast) {
            UI.toast(msg, type);
        } else {
            alert(msg);
        }
    };

    const form = document.getElementById('formLogin');
    if (!form) return;

    const btnLogin = document.getElementById('btnLogin');
    const csrfInput = form.querySelector('input[name="csrf_token"]');

    async function refreshCsrfToken() {
        const tokenResp = await fetch('/ppdb/api/csrf-token', {
            method: 'GET',
            credentials: 'same-origin',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        });

        if (!tokenResp.ok) {
            throw new Error('Gagal mengambil CSRF token terbaru');
        }

        const tokenData = await tokenResp.json();
        const token = String(tokenData?.token || '');
        if (!token) {
            throw new Error('CSRF token kosong dari server');
        }

        if (csrfInput) csrfInput.value = token;
        const metaCsrf = document.querySelector('meta[name="csrf-token"]');
        if (metaCsrf) metaCsrf.setAttribute('content', token);

        return token;
    }

    async function getValidCsrfToken() {
        const fromInput = String(csrfInput?.value || '').trim();
        if (fromInput) return fromInput;

        const fromMeta = String(document.querySelector('meta[name="csrf-token"]')?.content || '').trim();
        if (fromMeta) {
            if (csrfInput) csrfInput.value = fromMeta;
            return fromMeta;
        }

        return refreshCsrfToken();
    }

    async function submitLogin(token) {
        const data = new FormData(form);
        data.set('csrf_token', token);

        const response = await fetch(form.action, {
            method: 'POST',
            body: data,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-Token': token,
                'Accept': 'application/json'
            },
            credentials: 'same-origin'
        });

        let result;
        try {
            result = await response.json();
        } catch (err) {
            result = {
                success: false,
                message: 'Respons server tidak valid. Silakan coba lagi.'
            };
        }

        return { response, result };
    }

    form.addEventListener('submit', async (e) => {
        e.preventDefault();

        document.querySelectorAll('.invalid-feedback').forEach((el) => {
            el.textContent = '';
        });

        btnLogin.disabled = true;
        const originalHtml = btnLogin.innerHTML;
        btnLogin.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Memasuki...';

        try {
            // Selalu refresh token sebelum submit untuk menghindari mismatch token lama.
            let token = '';
            try {
                token = await refreshCsrfToken();
            } catch (err) {
                token = await getValidCsrfToken();
            }
            let { response, result } = await submitLogin(token);

            // Retry sekali khusus untuk kegagalan CSRF agar user tidak perlu refresh manual.
            if (response.status === 403 && /csrf/i.test(String(result.message || ''))) {
                token = await refreshCsrfToken();
                ({ response, result } = await submitLogin(token));
            }

            if (result.success) {
                showToast('Login berhasil', 'success');
                setTimeout(() => {
                    window.location.href = result.redirect_url || '/ppdb/dashboard';
                }, 800);
                return;
            }

            showToast(result.message || 'Login gagal', 'error');
            if (result.errors) {
                Object.entries(result.errors).forEach(([field, msg]) => {
                    const el = document.getElementById('error-' + field);
                    if (el) el.textContent = msg;
                });
            }
        } catch (error) {
            console.error('PPDB login error:', error);
            showToast('Terjadi kesalahan saat login. Silakan coba lagi.', 'error');
        } finally {
            btnLogin.disabled = false;
            btnLogin.innerHTML = originalHtml;
        }
    });
});
</script>

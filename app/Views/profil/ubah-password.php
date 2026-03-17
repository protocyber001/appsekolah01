<?php require_once __DIR__ . '/../layouts/header.php'; ?>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>🔐 Ubah Password</h2>
        <a href="<?= url('/profil') ?>" class="btn btn-secondary">← Kembali</a>
    </div>

    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-body">
                    <!-- Alert Info -->
                    <div class="alert alert-warning alert-dismissible fade show" role="alert">
                        <strong>🔒 Keamanan:</strong> Gunakan password yang kuat dengan kombinasi huruf besar, huruf kecil, angka, dan simbol.
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>

                    <!-- Form Ubah Password -->
                    <form id="formUbahPassword">
                        <!-- CSRF Token -->
                        <input type="hidden" name="csrf_token" id="csrfToken" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES) ?>">
                        
                        <!-- Password Lama -->
                        <div class="mb-3">
                            <label class="form-label fw-bold">Password Saat Ini <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="password" name="password_lama" id="passwordLama" class="form-control" 
                                    placeholder="Masukkan password saat ini" required
                                    autocomplete="current-password">
                                <button class="btn btn-outline-secondary" type="button" id="togglePasswordLama">
                                    👁️
                                </button>
                            </div>
                            <div class="invalid-feedback d-block" id="errorPasswordLama"></div>
                            <small class="text-muted">Diperlukan untuk verifikasi identitas</small>
                        </div>

                        <!-- Password Baru -->
                        <div class="mb-3">
                            <label class="form-label fw-bold">Password Baru <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="password" name="password_baru" id="passwordBaru" class="form-control" 
                                    placeholder="Masukkan password baru (minimal 8 karakter)" required
                                    autocomplete="new-password">
                                <button class="btn btn-outline-secondary" type="button" id="togglePasswordBaru">
                                    👁️
                                </button>
                            </div>
                            <div class="invalid-feedback d-block" id="errorPasswordBaru"></div>
                            
                            <!-- Password Strength Indicator -->
                            <div id="passwordStrengthContainer" class="mt-2" style="display: none;">
                                <div class="progress" style="height: 5px;">
                                    <div id="passwordStrengthBar" class="progress-bar" role="progressbar" style="width: 0%; background-color: #dc3545;"></div>
                                </div>
                                <small id="passwordStrengthText" class="text-danger">Lemah</small>
                            </div>
                            
                            <small class="text-muted">Minimal 8 karakter, disarankan kombinasi huruf, angka, dan simbol</small>
                        </div>

                        <!-- Konfirmasi Password Baru -->
                        <div class="mb-4">
                            <label class="form-label fw-bold">Konfirmasi Password Baru <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="password" name="password_baru_konfirmasi" id="passwordBaruKonfirmasi" class="form-control" 
                                    placeholder="Ketik ulang password baru" required
                                    autocomplete="new-password">
                                <button class="btn btn-outline-secondary" type="button" id="togglePasswordBaruKonfirmasi">
                                    👁️
                                </button>
                            </div>
                            <div id="passwordMatchStatus" class="mt-2"></div>
                            <small class="text-muted">Password harus sesuai dengan password baru di atas</small>
                        </div>

                        <!-- Status -->
                        <div id="statusMessage" class="mb-3"></div>

                        <!-- Tombol -->
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary btn-lg" id="btnSubmit">
                                <span id="btnText">🔐 Ubah Password</span>
                                <span id="btnSpinner" class="spinner-border spinner-border-sm ms-2" style="display: none;" role="status" aria-hidden="true"></span>
                            </button>
                            <a href="<?= url('/profil') ?>" class="btn btn-secondary">Batal</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const formUbahPassword = document.getElementById('formUbahPassword');
const passwordLama = document.getElementById('passwordLama');
const passwordBaru = document.getElementById('passwordBaru');
const passwordBaruKonfirmasi = document.getElementById('passwordBaruKonfirmasi');
const togglePasswordLama = document.getElementById('togglePasswordLama');
const togglePasswordBaru = document.getElementById('togglePasswordBaru');
const togglePasswordBaruKonfirmasi = document.getElementById('togglePasswordBaruKonfirmasi');
const btnSubmit = document.getElementById('btnSubmit');
const btnText = document.getElementById('btnText');
const btnSpinner = document.getElementById('btnSpinner');

// Toggle password visibility
function createToggle(toggleBtn, inputField) {
    toggleBtn.addEventListener('click', function() {
        const type = inputField.getAttribute('type') === 'password' ? 'text' : 'password';
        inputField.setAttribute('type', type);
        toggleBtn.textContent = type === 'password' ? '👁️' : '🙈';
    });
}

createToggle(togglePasswordLama, passwordLama);
createToggle(togglePasswordBaru, passwordBaru);
createToggle(togglePasswordBaruKonfirmasi, passwordBaruKonfirmasi);

// Password strength indicator
function checkPasswordStrength(password) {
    const strengthContainer = document.getElementById('passwordStrengthContainer');
    const strengthBar = document.getElementById('passwordStrengthBar');
    const strengthText = document.getElementById('passwordStrengthText');
    
    if (!password) {
        strengthContainer.style.display = 'none';
        return;
    }
    
    strengthContainer.style.display = 'block';
    
    let strength = 0;
    
    // Length
    if (password.length >= 8) strength += 20;
    if (password.length >= 12) strength += 10;
    if (password.length >= 16) strength += 10;
    
    // Has lowercase
    if (/[a-z]/.test(password)) strength += 15;
    
    // Has uppercase
    if (/[A-Z]/.test(password)) strength += 15;
    
    // Has numbers
    if (/[0-9]/.test(password)) strength += 15;
    
    // Has special characters
    if (/[!@#$%^&*()_+\-=\[\]{};':"\\|,.<>\/?]/.test(password)) strength += 15;
    
    // Update UI
    strengthBar.style.width = strength + '%';
    
    if (strength < 40) {
        strengthBar.style.backgroundColor = '#dc3545';
        strengthText.textContent = '⚠️ Lemah';
        strengthText.className = 'text-danger';
    } else if (strength < 70) {
        strengthBar.style.backgroundColor = '#ffc107';
        strengthText.textContent = '⚡ Sedang';
        strengthText.className = 'text-warning';
    } else {
        strengthBar.style.backgroundColor = '#28a745';
        strengthText.textContent = '✅ Kuat';
        strengthText.className = 'text-success';
    }
}

// Real-time password strength check
passwordBaru.addEventListener('input', function() {
    checkPasswordStrength(this.value);
});

// Real-time password match validation
passwordBaruKonfirmasi.addEventListener('input', function() {
    const passwordMatchStatus = document.getElementById('passwordMatchStatus');
    if (passwordBaru.value && passwordBaruKonfirmasi.value) {
        if (passwordBaru.value === passwordBaruKonfirmasi.value) {
            passwordMatchStatus.innerHTML = '<span class="text-success">✅ Password cocok</span>';
            passwordBaruKonfirmasi.classList.remove('is-invalid');
            passwordBaruKonfirmasi.classList.add('is-valid');
        } else {
            passwordMatchStatus.innerHTML = '<span class="text-danger">❌ Password tidak cocok</span>';
            passwordBaruKonfirmasi.classList.remove('is-valid');
            passwordBaruKonfirmasi.classList.add('is-invalid');
        }
    } else {
        passwordMatchStatus.innerHTML = '';
        passwordBaruKonfirmasi.classList.remove('is-valid', 'is-invalid');
    }
});

// Form submission
formUbahPassword.addEventListener('submit', async function(e) {
    e.preventDefault();

    const statusMessage = document.getElementById('statusMessage');
    statusMessage.innerHTML = '';

    // Disable submit button
    btnSubmit.disabled = true;
    btnText.style.display = 'none';
    btnSpinner.style.display = 'inline-block';

    try {
        const csrfToken = document.getElementById('csrfToken').value || 
                         document.querySelector('meta[name="csrf-token"]')?.content || '';
        
        const response = await fetch('<?= url('/profil/ubah-password') ?>', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': csrfToken
            },
            body: JSON.stringify({
                csrf_token: csrfToken,
                password_lama: passwordLama.value,
                password_baru: passwordBaru.value,
                password_baru_konfirmasi: passwordBaruKonfirmasi.value
            })
        });

        const result = await response.json();

        if (result.success) {
            statusMessage.innerHTML = `
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <strong>✅ Sukses!</strong> ${result.message}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            `;
            
            // Clear form
            formUbahPassword.reset();
            
            // Redirect after 2 seconds
            setTimeout(() => {
                window.location.href = '<?= url('/login') ?>';
            }, 2000);
        } else {
            statusMessage.innerHTML = `
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <strong>❌ Error:</strong> ${result.message}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            `;

            // Display field errors
            if (result.errors) {
                Object.keys(result.errors).forEach(field => {
                    const fieldName = field.replace(/_/g, '');
                    const errorElement = document.getElementById(`error${fieldName.charAt(0).toUpperCase() + fieldName.slice(1)}`);
                    if (errorElement) {
                        errorElement.textContent = result.errors[field];
                    }
                });
            }
        }
    } catch (error) {
        console.error('Error:', error);
        statusMessage.innerHTML = `
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <strong>⚠️ Error:</strong> Terjadi kesalahan. Silakan coba lagi.
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        `;
    } finally {
        btnSubmit.disabled = false;
        btnText.style.display = 'inline';
        btnSpinner.style.display = 'none';
    }
});
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>

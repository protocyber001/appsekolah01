<?php require_once __DIR__ . '/../layouts/header.php'; ?>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>✉️ Ubah Email</h2>
        <a href="<?= url('/profil') ?>" class="btn btn-secondary">← Kembali</a>
    </div>

    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-body">
                    <!-- Alert Info -->
                    <div class="alert alert-info alert-dismissible fade show" role="alert">
                        <strong>ℹ️ Informasi:</strong> Anda akan diminta untuk login kembali setelah email diubah.
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>

                    <!-- Form Ubah Email -->
                    <form id="formUbahEmail">
                        <!-- CSRF Token -->
                        <input type="hidden" name="csrf_token" id="csrfToken" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES) ?>">
                        
                        <!-- Email Saat Ini -->
                        <div class="mb-4">
                            <label class="form-label fw-bold">Email Saat Ini</label>
                            <input type="email" class="form-control" 
                                value="<?= htmlspecialchars($currentEmail) ?>" disabled>
                            <small class="text-muted">Tidak dapat diubah dari sini</small>
                        </div>

                        <!-- Password Lama -->
                        <div class="mb-3">
                            <label class="form-label fw-bold">Password Saat Ini <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="password" name="password_lama" id="passwordLama" class="form-control" 
                                    placeholder="Masukkan password saat ini" required>
                                <button class="btn btn-outline-secondary" type="button" id="togglePasswordLama">
                                    👁️
                                </button>
                            </div>
                            <div class="invalid-feedback d-block" id="errorPasswordLama"></div>
                            <small class="text-muted">Diperlukan untuk verifikasi identitas</small>
                        </div>

                        <!-- Email Baru -->
                        <div class="mb-3">
                            <label class="form-label fw-bold">Email Baru <span class="text-danger">*</span></label>
                            <input type="email" name="email_baru" id="emailBaru" class="form-control" 
                                placeholder="Masukkan email baru Anda" required>
                            <div class="invalid-feedback d-block" id="errorEmailBaru"></div>
                            <small class="text-muted">Email baru harus valid dan belum terdaftar di sistem</small>
                        </div>

                        <!-- Konfirmasi Email Baru -->
                        <div class="mb-4">
                            <label class="form-label fw-bold">Konfirmasi Email Baru <span class="text-danger">*</span></label>
                            <input type="email" name="email_baru_konfirmasi" id="emailBaruKonfirmasi" class="form-control" 
                                placeholder="Ketik ulang email baru" required>
                            <div id="emailMatchStatus" class="mt-2"></div>
                            <small class="text-muted">Email harus sesuai dengan email baru di atas</small>
                        </div>

                        <!-- Status -->
                        <div id="statusMessage" class="mb-3"></div>

                        <!-- Tombol -->
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary btn-lg" id="btnSubmit">
                                <span id="btnText">✉️ Ubah Email</span>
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
const formUbahEmail = document.getElementById('formUbahEmail');
const passwordLama = document.getElementById('passwordLama');
const togglePasswordLama = document.getElementById('togglePasswordLama');
const emailBaru = document.getElementById('emailBaru');
const emailBaruKonfirmasi = document.getElementById('emailBaruKonfirmasi');
const btnSubmit = document.getElementById('btnSubmit');
const btnText = document.getElementById('btnText');
const btnSpinner = document.getElementById('btnSpinner');

// Toggle password visibility
togglePasswordLama.addEventListener('click', function() {
    const type = passwordLama.getAttribute('type') === 'password' ? 'text' : 'password';
    passwordLama.setAttribute('type', type);
    togglePasswordLama.textContent = type === 'password' ? '👁️' : '🙈';
});

// Real-time email match validation
emailBaruKonfirmasi.addEventListener('input', function() {
    const emailMatchStatus = document.getElementById('emailMatchStatus');
    if (emailBaru.value && emailBaruKonfirmasi.value) {
        if (emailBaru.value === emailBaruKonfirmasi.value) {
            emailMatchStatus.innerHTML = '<span class="text-success">✅ Email cocok</span>';
            emailBaruKonfirmasi.classList.remove('is-invalid');
            emailBaruKonfirmasi.classList.add('is-valid');
        } else {
            emailMatchStatus.innerHTML = '<span class="text-danger">❌ Email tidak cocok</span>';
            emailBaruKonfirmasi.classList.remove('is-valid');
            emailBaruKonfirmasi.classList.add('is-invalid');
        }
    } else {
        emailMatchStatus.innerHTML = '';
        emailBaruKonfirmasi.classList.remove('is-valid', 'is-invalid');
    }
});

// Form submission
formUbahEmail.addEventListener('submit', async function(e) {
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
        
        const response = await fetch('<?= url('/profil/ubah-email') ?>', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': csrfToken
            },
            body: JSON.stringify({
                csrf_token: csrfToken,
                password_lama: passwordLama.value,
                email_baru: emailBaru.value,
                email_baru_konfirmasi: emailBaruKonfirmasi.value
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
            formUbahEmail.reset();
            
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
                    const errorElement = document.getElementById(`error${field.charAt(0).toUpperCase() + field.slice(1)}`);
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

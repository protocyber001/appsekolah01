<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * Admin: Communication Settings — SMS Gateway & Email Blast Configuration
 * ═══════════════════════════════════════════════════════════════════════════
*/

require_once ROOT_PATH . '/app/Views/layouts/header.php';
?>

<div class="container-lg mt-4">
    <!-- PAGE HEADER -->
    <div class="page-header mb-4">
        <div class="flex-grow-1">
            <h1 class="page-title">📡 Pengaturan Komunikasi</h1>
            <p class="text-muted">Konfigurasi SMS Gateway, Email Blast, dan WhatsApp</p>
        </div>
    </div>

    <!-- TABS -->
    <ul class="nav nav-tabs mb-4" role="tablist">
        <li class="nav-item">
            <a class="nav-link active" href="#sms-tab" data-bs-toggle="tab" role="tab">
                📲 SMS Gateway
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" href="#email-tab" data-bs-toggle="tab" role="tab">
                ✉️ Email Blast
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" href="#whatsapp-tab" data-bs-toggle="tab" role="tab">
                💬 WhatsApp
            </a>
        </li>
    </ul>

    <!-- TAB CONTENT -->
    <div class="tab-content">
        <!-- SMS GATEWAY TAB -->
        <div class="tab-pane fade show active" id="sms-tab">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Konfigurasi SMS Gateway</h5>
                </div>
                <div class="card-body">
                    <form id="smsForm">
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" id="sms_enabled"
                                   name="sms_enabled" value="1"
                                   <?= ($settings['sms_enabled'] ?? false) ? 'checked' : '' ?>>
                            <label class="form-check-label" for="sms_enabled">
                                Aktifkan SMS Gateway
                            </label>
                        </div>

                        <div class="form-group mb-3">
                            <label for="sms_gateway" class="form-label">Pilih Gateway:</label>
                            <select class="form-select" id="sms_gateway" name="sms_gateway"
                                    onchange="toggleSmsGateway()">
                                <option value="twilio" <?= ($settings['sms_gateway'] ?? 'twilio') === 'twilio' ? 'selected' : '' ?>>
                                    Twilio
                                </option>
                                <option value="whatsapp" <?= ($settings['sms_gateway'] ?? 'twilio') === 'whatsapp' ? 'selected' : '' ?>>
                                    WhatsApp Business API
                                </option>
                            </select>
                        </div>

                        <!-- TWILIO SETTINGS -->
                        <div id="twilioSettings">
                            <div class="form-group mb-3">
                                <label for="twilio_account_sid" class="form-label">Twilio Account SID: <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="twilio_account_sid"
                                       name="twilio_account_sid" required
                                       value="<?= htmlspecialchars($settings['twilio_account_sid'] ?? '', ENT_QUOTES) ?>">
                                <small class="form-text text-muted">
                                    Dapatkan dari <a href="https://www.twilio.com/console" target="_blank">Twilio Console</a>
                                </small>
                            </div>

                            <div class="form-group mb-3">
                                <label for="twilio_auth_token" class="form-label">Twilio Auth Token: <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="password" class="form-control" id="twilio_auth_token"
                                           name="twilio_auth_token" required
                                           value="<?= htmlspecialchars($settings['twilio_auth_token'] ?? '', ENT_QUOTES) ?>">
                                    <button class="btn btn-outline-secondary" type="button" onclick="togglePassword(this)">
                                        👁️
                                    </button>
                                </div>
                            </div>

                            <div class="form-group mb-3">
                                <label for="twilio_phone" class="form-label">Twilio Phone Number: <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="twilio_phone"
                                       name="twilio_phone" required
                                       placeholder="+1234567890"
                                       value="<?= htmlspecialchars($settings['twilio_phone'] ?? '', ENT_QUOTES) ?>">
                                <small class="form-text text-muted">Nomor telepon Twilio yang terdaftar (format: +country code + number)</small>
                            </div>

                            <button type="button" class="btn btn-outline-primary btn-sm" onclick="testSms('twilio')">
                                🧪 Test SMS
                            </button>
                        </div>

                        <!-- WHATSAPP SETTINGS -->
                        <div id="whatsappSettings" style="display: none;">
                            <div class="form-group mb-3">
                                <label for="whatsapp_api_key" class="form-label">WhatsApp API Key: <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="password" class="form-control" id="whatsapp_api_key"
                                           name="whatsapp_api_key" required
                                           value="<?= htmlspecialchars($settings['whatsapp_api_key'] ?? '', ENT_QUOTES) ?>">
                                    <button class="btn btn-outline-secondary" type="button" onclick="togglePassword(this)">
                                        👁️
                                    </button>
                                </div>
                            </div>

                            <div class="form-group mb-3">
                                <label for="whatsapp_phone" class="form-label">WhatsApp Phone ID: <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="whatsapp_phone"
                                       name="whatsapp_phone" required
                                       placeholder="120363123456789"
                                       value="<?= htmlspecialchars($settings['whatsapp_phone'] ?? '', ENT_QUOTES) ?>">
                            </div>

                            <button type="button" class="btn btn-outline-primary btn-sm" onclick="testSms('whatsapp')">
                                🧪 Test WhatsApp
                            </button>
                        </div>

                        <hr class="my-4">

                        <button type="button" class="btn btn-primary" onclick="submitCommunicationSettings()">
                            💾 Simpan Semua Pengaturan
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- EMAIL BLAST TAB -->
        <div class="tab-pane fade" id="email-tab">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Konfigurasi Email Blast</h5>
                </div>
                <div class="card-body">
                    <form id="emailForm">
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" id="email_enabled"
                                   name="email_enabled" value="1"
                                   <?= ($settings['email_enabled'] ?? false) ? 'checked' : '' ?>>
                            <label class="form-check-label" for="email_enabled">
                                Aktifkan Email Blast
                            </label>
                        </div>

                        <div class="form-group mb-3">
                            <label for="email_provider" class="form-label">Email Provider: <span class="text-danger">*</span></label>
                            <select class="form-select" id="email_provider" name="email_provider" required
                                    onchange="toggleEmailProvider()">
                                <option value="smtp" <?= ($settings['email_provider'] ?? 'smtp') === 'smtp' ? 'selected' : '' ?>>
                                    SMTP (Gmail, Office 365, dll)
                                </option>
                                <option value="php_mail" <?= ($settings['email_provider'] ?? 'smtp') === 'php_mail' ? 'selected' : '' ?>>
                                    PHP Mail (Lokal Server)
                                </option>
                                <option value="sendgrid" <?= ($settings['email_provider'] ?? 'smtp') === 'sendgrid' ? 'selected' : '' ?>>
                                    SendGrid
                                </option>
                            </select>
                        </div>

                        <!-- GENERAL EMAIL SETTINGS -->
                        <div class="form-group mb-3">
                            <label for="email_from" class="form-label">Email Pengirim: <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" id="email_from"
                                   name="email_from" required
                                   value="<?= htmlspecialchars($settings['email_from'] ?? '', ENT_QUOTES) ?>">
                        </div>

                        <div class="form-group mb-3">
                            <label for="email_from_name" class="form-label">Nama Pengirim: <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="email_from_name"
                                   name="email_from_name" required
                                   value="<?= htmlspecialchars($settings['email_from_name'] ?? '', ENT_QUOTES) ?>">
                        </div>

                        <!-- SMTP SETTINGS -->
                        <div id="smtpSettings">
                            <h6 class="mt-4 mb-3">Konfigurasi SMTP</h6>

                            <div class="form-group mb-3">
                                <label for="smtp_host" class="form-label">SMTP Host: <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="smtp_host"
                                       name="smtp_host" required
                                       placeholder="smtp.gmail.com"
                                       value="<?= htmlspecialchars($settings['smtp_host'] ?? '', ENT_QUOTES) ?>">
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group mb-3">
                                        <label for="smtp_port" class="form-label">SMTP Port: <span class="text-danger">*</span></label>
                                        <input type="number" class="form-control" id="smtp_port"
                                               name="smtp_port" required
                                               value="<?= htmlspecialchars($settings['smtp_port'] ?? 587, ENT_QUOTES) ?>">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group mb-3">
                                        <label for="smtp_encryption" class="form-label">Encryption:</label>
                                        <select class="form-select" id="smtp_encryption" name="smtp_encryption">
                                            <option value="tls" <?= ($settings['smtp_encryption'] ?? 'tls') === 'tls' ? 'selected' : '' ?>>
                                                TLS
                                            </option>
                                            <option value="ssl" <?= ($settings['smtp_encryption'] ?? 'tls') === 'ssl' ? 'selected' : '' ?>>
                                                SSL
                                            </option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group mb-3">
                                <label for="smtp_username" class="form-label">SMTP Username: <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="smtp_username"
                                       name="smtp_username" required
                                       value="<?= htmlspecialchars($settings['smtp_username'] ?? '', ENT_QUOTES) ?>">
                            </div>

                            <div class="form-group mb-3">
                                <label for="smtp_password" class="form-label">SMTP Password: <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="password" class="form-control" id="smtp_password"
                                           name="smtp_password" required
                                           value="<?= htmlspecialchars($settings['smtp_password'] ?? '', ENT_QUOTES) ?>">
                                    <button class="btn btn-outline-secondary" type="button" onclick="togglePassword(this)">
                                        👁️
                                    </button>
                                </div>
                                <small class="form-text text-muted">
                                    Untuk Gmail, gunakan App Password, bukan password biasa
                                </small>
                            </div>
                        </div>

                        <div class="form-group mb-3">
                            <label for="batch_email_delay" class="form-label">Batch Email Delay (detik):</label>
                            <input type="number" class="form-control" id="batch_email_delay"
                                   name="batch_email_delay"
                                   value="<?= htmlspecialchars($settings['batch_email_delay'] ?? 300, ENT_QUOTES) ?>">
                            <small class="form-text text-muted">
                                Jeda waktu antara pengiriman email batch (untuk menghindari rate limiting)
                            </small>
                        </div>

                        <hr class="my-4">

                        <div class="row">
                            <div class="col-md-6">
                                <button type="button" class="btn btn-primary" onclick="submitCommunicationSettings()">
                                    💾 Simpan Semua Pengaturan
                                </button>
                            </div>
                            <div class="col-md-6">
                                <button type="button" class="btn btn-outline-primary" onclick="testEmail()">
                                    🧪 Test Email
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- WHATSAPP TAB -->
        <div class="tab-pane fade" id="whatsapp-tab">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Dokumentasi WhatsApp Business API</h5>
                </div>
                <div class="card-body">
                    <h6>Langkah-Langkah Setup WhatsApp Business API:</h6>
                    <ol>
                        <li>Daftar di <a href="https://www.whatsapp.com/business/api/" target="_blank">WhatsApp Business Platform</a></li>
                        <li>Buat aplikasi di <a href="https://developers.facebook.com" target="_blank">Facebook Developer Console</a></li>
                        <li>Dapatkan Phone Number ID dan Access Token</li>
                        <li>Masukkan kredensial di tab SMS Gateway</li>
                    </ol>
                    <p class="text-muted">Untuk bantuan lebih lanjut, baca dokumentasi resmi WhatsApp Business API.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // Toggle SMS Gateway Options
    function toggleSmsGateway() {
        const gateway = document.getElementById('sms_gateway').value;
        document.getElementById('twilioSettings').style.display = gateway === 'twilio' ? 'block' : 'none';
        document.getElementById('whatsappSettings').style.display = gateway === 'whatsapp' ? 'block' : 'none';
    }

    // Toggle Email Provider Settings
    function toggleEmailProvider() {
        const provider = document.getElementById('email_provider').value;
        document.getElementById('smtpSettings').style.display = provider === 'smtp' ? 'block' : 'none';
    }

    // Toggle Password Visibility
    function togglePassword(button) {
        const input = button.previousElementSibling;
        if (input.type === 'password') {
            input.type = 'text';
            button.textContent = '🙈';
        } else {
            input.type = 'password';
            button.textContent = '👁️';
        }
    }

    // Test SMS
    async function testSms(gateway) {
        const phone = prompt('Masukkan nomor telepon untuk test (contoh: +62812345678):');
        if (!phone) return;

        try {
            const response = await fetch('<?= url('/api/admin/test-sms') ?>', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ phone, gateway })
            });

            const result = await response.json();
            if (result.success) {
                UI.toast('✅ ' + result.message, 'success');
            } else {
                UI.toast('❌ ' + result.message, 'error');
            }
        } catch (error) {
            UI.toast('❌ Terjadi kesalahan: ' + error.message, 'error');
        }
    }

    // Test Email
    async function testEmail() {
        const email = prompt('Masukkan email untuk test:');
        if (!email) return;

        try {
            const response = await fetch('<?= url('/api/admin/test-email') ?>', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ email })
            });

            const result = await response.json();
            if (result.success) {
                UI.toast('✅ ' + result.message, 'success');
            } else {
                UI.toast('❌ ' + result.message, 'error');
            }
        } catch (error) {
            UI.toast('❌ Terjadi kesalahan: ' + error.message, 'error');
        }
    }

    // Form submissions - unified handler that collects both SMS and Email forms
    async function submitCommunicationSettings() {
        const smsFormData = new FormData(document.getElementById('smsForm'));
        const emailFormData = new FormData(document.getElementById('emailForm'));
        
        // Combine both form data
        const data = {};
        for (let [key, value] of smsFormData.entries()) {
            data[key] = value;
        }
        for (let [key, value] of emailFormData.entries()) {
            data[key] = value;
        }
        
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
        data['csrf_token'] = csrfToken;

        try {
            const response = await fetch('<?= url('/api/admin/pengaturan-komunikasi') ?>', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(data)
            });

            const result = await response.json();
            if (result.success) {
                UI.toast('✅ ' + result.message, 'success');
            } else {
                UI.toast('❌ ' + result.message, 'error');
                if (result.errors) {
                    console.error('Validation errors:', result.errors);
                    // Show error details in alert or form
                    let errorMsg = 'Kesalahan validasi:\n\n';
                    for (let [field, message] of Object.entries(result.errors)) {
                        errorMsg += `• ${message}\n`;
                    }
                    alert(errorMsg);
                }
            }
        } catch (error) {
            UI.toast('❌ Terjadi kesalahan: ' + error.message, 'error');
        }
    }

    // Old form submissions - for reference (disabled)
    /*
    document.getElementById('smsForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        const data = Object.fromEntries(formData);
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
        data['csrf_token'] = csrfToken;

        try {
            const response = await fetch('<?= url('/api/admin/pengaturan-komunikasi') ?>', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(data)
            });

            const result = await response.json();
            if (result.success) {
                UI.toast('✅ ' + result.message, 'success');
            } else {
                UI.toast('❌ ' + result.message, 'error');
            }
        } catch (error) {
            UI.toast('❌ Terjadi kesalahan: ' + error.message, 'error');
        }
    });

    document.getElementById('emailForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        const data = Object.fromEntries(formData);
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
        data['csrf_token'] = csrfToken;

        try {
            const response = await fetch('<?= url('/api/admin/pengaturan-komunikasi') ?>', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(data)
            });

            const result = await response.json();
            if (result.success) {
                UI.toast('✅ ' + result.message, 'success');
            } else {
                UI.toast('❌ ' + result.message, 'error');
            }
        } catch (error) {
            UI.toast('❌ Terjadi kesalahan: ' + error.message, 'error');
        }
    });
    */

    // Initialize on load
    window.addEventListener('load', function() {
        toggleSmsGateway();
        toggleEmailProvider();
        updateRequiredFields();
    });

    // Update required fields based on checkboxes
    function updateRequiredFields() {
        const smsEnabled = document.getElementById('sms_enabled')?.checked;
        const emailEnabled = document.getElementById('email_enabled')?.checked;

        // SMS fields
        const smsFields = document.querySelectorAll('#twilioSettings input, #twilioSettings input[type="password"], #whatsappSettings input, #whatsappSettings input[type="password"]');
        smsFields.forEach(field => {
            if (smsEnabled) {
                field.required = true;
            } else {
                field.required = false;
            }
        });

        // Email fields
        const emailFields = document.querySelectorAll('#smtpSettings input, #smtpSettings input[type="password"]');
        const emailFromFields = document.querySelectorAll('input[name="email_from"], input[name="email_from_name"]');
        
        if (emailEnabled) {
            emailFields.forEach(field => field.required = true);
            emailFromFields.forEach(field => field.required = true);
        } else {
            emailFields.forEach(field => field.required = false);
            emailFromFields.forEach(field => field.required = false);
        }
    }

    // Listen for SMS enable/disable
    document.getElementById('sms_enabled')?.addEventListener('change', updateRequiredFields);
    document.getElementById('email_enabled')?.addEventListener('change', updateRequiredFields);
</script>

<?php require_once ROOT_PATH . '/app/Views/layouts/footer.php'; ?>

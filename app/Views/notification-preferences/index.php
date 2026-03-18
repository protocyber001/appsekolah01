<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * View: Notification Preferences — User Notification Settings
 * ═══════════════════════════════════════════════════════════════════════════
*/

require_once ROOT_PATH . '/app/Views/layouts/header.php';
?>

<div class="container-lg mt-4">
    <!-- PAGE HEADER -->
    <div class="page-header mb-4">
        <div class="flex-grow-1">
            <h1 class="page-title">🔔 Pengaturan Notifikasi</h1>
        </div>
    </div>

    <!-- PREFERENCES FORM -->
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="card-title mb-0">Pilih Cara Notifikasi</h5>
            <p class="text-muted small mb-0">Atur bagaimana Anda ingin menerima notifikasi</p>
        </div>
        <div class="card-body">
            <form id="preferencesForm">
                <?= isset($_SESSION['csrf_token']) ? '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES) . '">' : '' ?>

                <!-- IN-APP NOTIFICATIONS -->
                <div class="section mb-4">
                    <h6 class="section-title">📱 Notifikasi di Aplikasi</h6>
                    <div class="notification-grid">
                        <?php foreach ($notifTypes as $key => $label) :
                            ?>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="notify_<?= $key ?>"
                                       name="notify_<?= $key ?>" value="1"
                                       <?= ($preferences['notify_' . $key] ?? false) ? 'checked' : '' ?>>
                                <label class="form-check-label" for="notify_<?= $key ?>">
                                    <?= htmlspecialchars($label, ENT_QUOTES) ?>
                                </label>
                            </div>
                            <?php
                        endforeach; ?>
                    </div>
                </div>

                <!-- EMAIL NOTIFICATIONS -->
                <div class="section mb-4">
                    <h6 class="section-title">✉️ Notifikasi Email</h6>
                    <div class="notification-grid">
                        <?php foreach ($notifTypes as $key => $label) :
                            ?>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="email_<?= $key ?>"
                                       name="email_<?= $key ?>" value="1"
                                       <?= ($preferences['email_' . $key] ?? false) ? 'checked' : '' ?>>
                                <label class="form-check-label" for="email_<?= $key ?>">
                                    <?= htmlspecialchars($label, ENT_QUOTES) ?>
                                </label>
                            </div>
                            <?php
                        endforeach; ?>
                    </div>

                    <!-- Batch Email & Frequency -->
                    <div class="row mt-3 g-3">
                        <div class="col-md-6">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="batch_email"
                                       name="batch_email" value="1"
                                       <?= ($preferences['batch_email'] ?? false) ? 'checked' : '' ?>>
                                <label class="form-check-label" for="batch_email">
                                    <small>Gabung Email</small>
                                </label>
                            </div>
                            <small class="text-muted d-block mt-1">Jangan kirim satu per satu</small>
                        </div>
                        <div class="col-md-6">
                            <label for="email_frequency" class="form-label small d-block mb-2">Frekuensi Email:</label>
                            <select class="form-select form-select-sm" id="email_frequency" name="email_frequency">
                                <?php foreach ($freqOptions as $val => $label) :
                                    ?>
                                    <option value="<?= htmlspecialchars($val, ENT_QUOTES) ?>"
                                        <?= ($preferences['email_frequency'] ?? 'immediate') === $val ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($label, ENT_QUOTES) ?>
                                    </option>
                                    <?php
                                endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- SMS/WHATSAPP NOTIFICATIONS -->
                <div class="section mb-4">
                    <h6 class="section-title">📲 Notifikasi SMS / WhatsApp</h6>
                    <div class="notification-grid">
                        <?php foreach ($notifTypes as $key => $label) :
                            ?>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="sms_<?= $key ?>"
                                       name="sms_<?= $key ?>" value="1"
                                       <?= ($preferences['sms_' . $key] ?? false) ? 'checked' : '' ?>>
                                <label class="form-check-label" for="sms_<?= $key ?>">
                                    <?= htmlspecialchars($label, ENT_QUOTES) ?>
                                </label>
                            </div>
                            <?php
                        endforeach; ?>
                    </div>
                </div>

                <!-- QUIET HOURS -->
                <div class="section mb-4">
                    <h6 class="section-title">🌙 Jam Senyap (Jangan kirim notifikasi)</h6>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" id="quiet_hours_enabled"
                               name="quiet_hours_enabled" value="1"
                               <?= ($preferences['quiet_hours_enabled'] ?? false) ? 'checked' : '' ?>>
                        <label class="form-check-label" for="quiet_hours_enabled">
                            Aktifkan jam senyap
                        </label>
                    </div>

                    <div id="quietHoursSettings" class="row g-3 d-flex" style="<?= ($preferences['quiet_hours_enabled'] ?? false) ? '' : 'display: none !important;' ?>">
                        <div class="col-md-6">
                            <label for="quiet_hours_start" class="form-label small d-block mb-1">Mulai:</label>
                            <input type="time" class="form-control form-control-sm" id="quiet_hours_start"
                                   name="quiet_hours_start"
                                   value="<?= htmlspecialchars($preferences['quiet_hours_start'] ?? '22:00', ENT_QUOTES) ?>">
                        </div>
                        <div class="col-md-6">
                            <label for="quiet_hours_end" class="form-label small d-block mb-1">Selesai:</label>
                            <input type="time" class="form-control form-control-sm" id="quiet_hours_end"
                                   name="quiet_hours_end"
                                   value="<?= htmlspecialchars($preferences['quiet_hours_end'] ?? '06:00', ENT_QUOTES) ?>">
                        </div>
                    </div>
                </div>

                <!-- BUTTONS -->
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        💾 Simpan Pengaturan
                    </button>
                    <button type="reset" class="btn btn-secondary">
                        ↺ Reset
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- INFO CARD -->
    <div class="alert alert-info" role="alert">
        <strong>💡 Informasi:</strong>
        Pengaturan notifikasi membantu Anda mengontrol bagaimana dan kapan Anda menerima update dari sekolah.
        Anda dapat mengubahnya kapan saja.
    </div>
</div>

<style>
    .section {
        padding: 16px 0;
        border-bottom: 1px solid #e0e0e0;
    }

    .section:last-child {
        border-bottom: none;
    }

    .section-title {
        font-weight: 600;
        color: #333;
        margin-bottom: 12px;
    }

    .notification-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        gap: 12px;
        padding: 8px 0;
    }

    .form-check {
        display: flex;
        align-items: center;
        padding: 5px 0;
        margin-bottom: 0;
    }

    .form-check-input {
        margin-right: 6px;
        margin-top: 0;
        flex-shrink: 0;
        width: 1rem;
        height: 1rem;
        cursor: pointer;
    }

    .form-check-label {
        margin-left: 0;
        cursor: pointer;
        user-select: none;
        font-size: 0.9rem;
        line-height: 1.4;
        word-wrap: break-word;
        word-break: break-word;
    }

    .section {
        padding: 12px 0;
        border-bottom: 1px solid #e9ecef;
    }

    .section:last-of-type {
        border-bottom: none;
    }

    #quietHoursSettings {
        padding-top: 12px;
        padding-bottom: 8px;
    }

    #quietHoursSettings.d-flex {
        display: flex !important;
    }

    /* Mobile responsive */
    @media (max-width: 576px) {
        .notification-grid {
            grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
            gap: 8px;
        }
        
        .section {
            padding: 12px 0;
        }
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const form = document.getElementById('preferencesForm');
        const quietCheckbox = document.getElementById('quiet_hours_enabled');
        const quietSettings = document.getElementById('quietHoursSettings');

        // Toggle quiet hours settings
        quietCheckbox?.addEventListener('change', function() {
            quietSettings.style.display = this.checked ? 'flex' : 'none';
        });

        // Form submission
        form?.addEventListener('submit', async function(e) {
            e.preventDefault();

            const formData = new FormData(form);
            const data = Object.fromEntries(formData);
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
            data['csrf_token'] = csrfToken;

            try {
                const response = await fetch('<?= url('/api/pengaturan-notifikasi') ?>', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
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
    });
</script>

<?php require_once ROOT_PATH . '/app/Views/layouts/footer.php'; ?>

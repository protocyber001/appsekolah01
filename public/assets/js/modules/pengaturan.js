/**
 * ═══════════════════════════════════════════════════════════════════════════
 * Module: PengaturanModule
 * Halaman: /pengaturan  (admin only)
 * ═══════════════════════════════════════════════════════════════════════════
 * Tanggung jawab:
 * - Preview gambar logo & banner sebelum upload
 * - Konfirmasi sebelum submit form
 * ═══════════════════════════════════════════════════════════════════════════
 */
const PengaturanModule = (() => {
    // ── Inisialisasi preview gambar ─────────────────────────────────────────
    function initImagePreviews() {
        document.querySelectorAll('input[type="file"][data-preview]').forEach(input => {
            const previewId   = input.dataset.preview;
            const previewImg  = document.getElementById(previewId);
            const previewWrap = document.getElementById(previewId + '-wrap');

            if (!previewImg || !previewWrap) return;

            input.addEventListener('change', () => {
                const file = input.files[0];
                if (!file) return;

                if (!file.type.startsWith('image/')) {
                    UI.toast('File harus berupa gambar.', 'error');
                    input.value = '';
                    return;
                }

                const reader = new FileReader();
                reader.onload = e => {
                    previewImg.src = e.target.result;
                    previewWrap.classList.remove('d-none');
                };
                reader.readAsDataURL(file);
            });
        });
    }

    // ── Konfirmasi submit ────────────────────────────────────────────────────
    function initFormConfirm() {
        const form = document.getElementById('app');
        if (!form) return;

        form.addEventListener('submit', e => {
            const namaInput = form.querySelector('#nama_sekolah');
            if (namaInput && namaInput.value.trim() === '') {
                e.preventDefault();
                UI.toast('Nama sekolah wajib diisi.', 'error');
                namaInput.focus();
            }
        });
    }
    // ── Regenerate semua token QR ────────────────────────────────────────────
    function initQrSection() {
        const app        = document.getElementById('qr-settings-app');
        const btn        = document.getElementById('btn-regenerate-tokens');
        const resultEl   = document.getElementById('regenerate-result');
        if (!app || !btn) return;

        const csrf = app.dataset.csrf;

        btn.addEventListener('click', async () => {
            const ok = await UI.confirm({
                title: 'Regenerate Semua Token QR?',
                message: 'Semua kartu QR siswa aktif akan berubah dan kartu lama tidak bisa digunakan lagi. Lanjutkan?',
                confirmText: 'Regenerate',
            });
            if (!ok) return;

            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Memproses...';
            resultEl.innerHTML = '';

            try {
                const res = await Api.post('/api/pengaturan/regenerate-tokens', {});
                if (res.success) {
                    resultEl.innerHTML = `<div class="alert alert-success">
                        <i class="fas fa-check-circle"></i> ${res.message}
                    </div>`;
                    UI.toast(res.message, 'success');
                } else {
                    resultEl.innerHTML = `<div class="alert alert-danger">${res.message ?? 'Gagal regenerate.'}</div>`;
                    UI.toast(res.message ?? 'Gagal.', 'error');
                }
            } catch (e) {
                resultEl.innerHTML = `<div class="alert alert-danger">Terjadi kesalahan jaringan.</div>`;
                UI.toast('Kesalahan jaringan.', 'error');
            } finally {
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-sync-alt"></i> Regenerate Semua Token';
            }
        });
    }
    // ── Session Timeout Settings ───────────────────────────────────────────
    function initSessionTimeout() {
        const smartphoneInput = document.getElementById('session_timeout_smartphone');
        const desktopInput = document.getElementById('session_timeout_desktop');
        const smartphoneDisplay = document.getElementById('smartphone-display');
        const desktopDisplay = document.getElementById('desktop-display');

        if (!smartphoneInput || !desktopInput) return;

        // Helper function to format seconds to readable duration
        function formatDuration(seconds) {
            const hours = Math.floor(seconds / 3600);
            const minutes = Math.floor((seconds % 3600) / 60);
            
            if (hours > 0 && minutes > 0) {
                return `${hours} jam ${minutes} menit`;
            } else if (hours > 0) {
                return `${hours} jam`;
            } else {
                return `${minutes} menit`;
            }
        }

        // Update display text
        function updateDisplay(input, display) {
            const seconds = parseInt(input.value) || 0;
            const formatted = formatDuration(seconds);
            display.textContent = `⏱️ ${formatted}`;
        }

        // Setup change listeners
        smartphoneInput.addEventListener('change', () => updateDisplay(smartphoneInput, smartphoneDisplay));
        desktopInput.addEventListener('change', () => updateDisplay(desktopInput, desktopDisplay));

        // Setup preset buttons
        document.querySelectorAll('.btn-group button[data-set-value]').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                const value = parseInt(btn.dataset.setValue);
                
                // Determine which input to update based on parent card
                const card = btn.closest('.card');
                const input = card.querySelector('input[type="number"]');
                
                if (input) {
                    input.value = value;
                    input.dispatchEvent(new Event('change'));
                }
            });
        });

        // Initial display update
        updateDisplay(smartphoneInput, smartphoneDisplay);
        updateDisplay(desktopInput, desktopDisplay);
    }

    // ── Public init ─────────────────────────────────────────────────────────
    function init() {
        initImagePreviews();
        initFormConfirm();
        initSessionTimeout();
        initQrSection();
    }

    return { init };
})();

document.addEventListener('DOMContentLoaded', PengaturanModule.init);

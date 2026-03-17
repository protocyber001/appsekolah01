/**
 * ═══════════════════════════════════════════════════════════════════════════
 * UserModule — Manajemen User (Admin Only)
 * ═══════════════════════════════════════════════════════════════════════════
 * Menangani interaksi di halaman /manajemen-user:
 *  - Toggle status aktif/nonaktif via AJAX
 *  - Modal reset password
 *  - Konfirmasi soft delete (pindah ke gudang)
 *  - Live search filter (debounce)
 * ═══════════════════════════════════════════════════════════════════════════
 */

const UserModule = (() => {
    // ── State ────────────────────────────────────────────────────────────────
    let resetTargetId   = null;
    let hapusTargetId   = null;
    let hapusTargetNama = '';

    // ── DOM refs (set di init) ────────────────────────────────────────────────
    let app, csrfToken, selfId;
    let modalReset, modalHapus;
    let inputNewPass, inputConfirmPass, resetError;

    // ── Helpers ───────────────────────────────────────────────────────────────
    function getCsrf() {
        return document.querySelector('meta[name="csrf-token"]')?.content ?? csrfToken ?? '';
    }

    async function postJson(url, body) {
        const res = await fetch(url, {
            method:  'POST',
            headers: {
                'Content-Type':  'application/json',
                'X-CSRF-Token':  getCsrf(),
            },
            body: JSON.stringify({ ...body, csrf_token: getCsrf() }),
        });
        return res.json();
    }

    function showModal(modal) { if (modal) modal.style.display = 'flex'; }
    function hideModal(modal) { if (modal) modal.style.display = 'none'; }

    // ── Toggle Status ─────────────────────────────────────────────────────────
    async function handleToggleStatus(btn) {
        const id    = parseInt(btn.dataset.id, 10);
        const nama  = btn.dataset.nama;
        const aktif = btn.dataset.aktif === '1';
        const aksi  = aktif ? 'nonaktifkan' : 'aktifkan';

        if (!confirm(`${aksi.charAt(0).toUpperCase() + aksi.slice(1)} akun "${nama}"?`)) return;

        btn.disabled    = true;
        btn.textContent = '⏳';

        try {
            const data = await postJson(`/api/manajemen-user/${id}/toggle-status`, {});

            if (data.success) {
                // Update badge status di baris
                const badge = document.getElementById(`status-badge-${id}`);
                const row   = document.getElementById(`row-user-${id}`);

                if (data.new_status) {
                    if (badge) { badge.textContent = '✅ Aktif'; badge.className = 'badge badge-success'; }
                    if (row)   row.classList.remove('row-nonaktif');
                    btn.textContent    = '🚫';
                    btn.className      = btn.className.replace('btn-success', 'btn-warning');
                    btn.dataset.aktif  = '1';
                    btn.title          = 'Nonaktifkan';
                } else {
                    if (badge) { badge.textContent = '🚫 Nonaktif'; badge.className = 'badge badge-danger'; }
                    if (row)   row.classList.add('row-nonaktif');
                    btn.textContent    = '✅';
                    btn.className      = btn.className.replace('btn-warning', 'btn-success');
                    btn.dataset.aktif  = '0';
                    btn.title          = 'Aktifkan';
                }
                UI.toast(data.message, 'success');
            } else {
                UI.toast(data.message ?? 'Gagal mengubah status.', 'error');
                // Kembalikan tampilan button
                btn.textContent = aktif ? '🚫' : '✅';
            }
        } catch (e) {
            UI.toast('Terjadi kesalahan jaringan.', 'error');
            btn.textContent = aktif ? '🚫' : '✅';
        }

        btn.disabled = false;
    }

    // ── Reset Password ────────────────────────────────────────────────────────
    function openResetModal(btn) {
        resetTargetId = parseInt(btn.dataset.id, 10);
        const nama    = btn.dataset.nama;

        document.getElementById('reset-user-nama').textContent = nama;
        if (inputNewPass)    inputNewPass.value    = '';
        if (inputConfirmPass) inputConfirmPass.value = '';
        if (resetError) { resetError.style.display = 'none'; resetError.textContent = ''; }

        showModal(modalReset);
    }

    async function doResetPassword() {
        const pw  = inputNewPass?.value.trim()    ?? '';
        const cpw = inputConfirmPass?.value.trim() ?? '';

        if (pw.length < 8) {
            resetError.textContent = '⚠️ Password minimal 8 karakter.';
            resetError.style.display = 'block'; return;
        }
        if (pw !== cpw) {
            resetError.textContent = '❌ Konfirmasi password tidak cocok.';
            resetError.style.display = 'block'; return;
        }

        const confirmBtn = document.getElementById('btn-confirm-reset');
        confirmBtn.disabled    = true;
        confirmBtn.textContent = '⏳ Memproses...';

        try {
            const data = await postJson(`/api/manajemen-user/${resetTargetId}/reset-password`, {
                new_password:     pw,
                confirm_password: cpw,
            });

            if (data.success) {
                hideModal(modalReset);
                UI.toast(data.message, 'success');
            } else {
                resetError.textContent   = '❌ ' + (data.message ?? 'Gagal reset password.');
                resetError.style.display = 'block';
            }
        } catch (e) {
            resetError.textContent   = '❌ Terjadi kesalahan jaringan.';
            resetError.style.display = 'block';
        }

        confirmBtn.disabled    = false;
        confirmBtn.textContent = '🔑 Reset Password';
    }

    // ── Soft Delete (Hapus) ───────────────────────────────────────────────────
    function openHapusModal(btn) {
        hapusTargetId   = parseInt(btn.dataset.id, 10);
        hapusTargetNama = btn.dataset.nama;
        document.getElementById('hapus-user-nama').textContent = hapusTargetNama;
        showModal(modalHapus);
    }

    async function doHapus() {
        const confirmBtn = document.getElementById('btn-confirm-hapus');
        confirmBtn.disabled    = true;
        confirmBtn.textContent = '⏳ Memproses...';

        try {
            const data = await postJson(`/manajemen-user/${hapusTargetId}/hapus`, {});

            if (data.success) {
                hideModal(modalHapus);
                // Hapus baris dari tabel
                const row = document.getElementById(`row-user-${hapusTargetId}`);
                if (row) {
                    row.style.transition = 'opacity .3s';
                    row.style.opacity    = '0';
                    setTimeout(() => row.remove(), 350);
                }
                UI.toast(data.message, 'success');
            } else {
                hideModal(modalHapus);
                UI.toast(data.message ?? 'Gagal menghapus.', 'error');
            }
        } catch (e) {
            hideModal(modalHapus);
            UI.toast('Terjadi kesalahan jaringan.', 'error');
        }

        confirmBtn.disabled    = false;
        confirmBtn.textContent = '🗑️ Pindah ke Gudang';
    }

    // ── Live Search Debounce ──────────────────────────────────────────────────
    function initLiveSearch() {
        const inputSearch = document.getElementById('input-search');
        if (!inputSearch) return;

        let timer;
        inputSearch.addEventListener('input', () => {
            clearTimeout(timer);
            timer = setTimeout(() => {
                document.getElementById('filter-form')?.submit();
            }, 600);
        });
    }

    // ── Event Delegation pada tabel ───────────────────────────────────────────
    function initTableEvents() {
        const table = document.getElementById('tabel-user');
        if (!table) return;

        table.addEventListener('click', (e) => {
            const btn = e.target.closest('button');
            if (!btn) return;

            if (btn.classList.contains('btn-toggle-status')) {
                handleToggleStatus(btn);
            } else if (btn.classList.contains('btn-reset-password')) {
                openResetModal(btn);
            } else if (btn.classList.contains('btn-hapus')) {
                openHapusModal(btn);
            }
        });
    }

    // ── Init ──────────────────────────────────────────────────────────────────
    function init() {
        app       = document.getElementById('user-app');
        if (!app) return;

        csrfToken = app.dataset.csrf;
        selfId    = parseInt(app.dataset.selfId, 10);

        modalReset       = document.getElementById('modal-reset-password');
        modalHapus       = document.getElementById('modal-hapus');
        inputNewPass     = document.getElementById('input-new-password');
        inputConfirmPass = document.getElementById('input-confirm-password');
        resetError       = document.getElementById('reset-error');

        // Modal reset password buttons
        document.getElementById('btn-confirm-reset')?.addEventListener('click', doResetPassword);
        document.getElementById('btn-cancel-reset')?.addEventListener('click',  () => hideModal(modalReset));
        document.getElementById('btn-close-reset-modal')?.addEventListener('click', () => hideModal(modalReset));

        // Modal hapus buttons
        document.getElementById('btn-confirm-hapus')?.addEventListener('click', doHapus);
        document.getElementById('btn-cancel-hapus')?.addEventListener('click',  () => hideModal(modalHapus));

        // Tutup modal saat klik overlay
        [modalReset, modalHapus].forEach(modal => {
            modal?.querySelector('.modal-overlay')?.addEventListener('click', () => hideModal(modal));
        });

        initTableEvents();
        initLiveSearch();
    }

    return { init };
})();

document.addEventListener('DOMContentLoaded', UserModule.init);

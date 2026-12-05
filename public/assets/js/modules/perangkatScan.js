/**
 * ═══════════════════════════════════════════════════════════════════════════
 * PerangkatScanModule — Manajemen Perangkat Scan QR (index + show page)
 * ═══════════════════════════════════════════════════════════════════════════
 *
 * Halaman index (/absensi/perangkat-scan):
 *   - Modal tambah perangkat → POST /absensi/perangkat-scan/tambah
 *   - Tampilkan QR pairing di modal setelah tambah
 *   - Toggle aktif/nonaktif perangkat
 *   - Hapus perangkat (soft delete)
 *
 * Halaman show (/absensi/perangkat-scan/{id}):
 *   - Render QR dari pairingUrl yang ada di data-* attribute
 *   - Countdown timer expiry
 *   - Tombol buat QR baru (regenerate pairing)
 *   - Toggle aktif/nonaktif
 *   - Hapus
 *
 * Kedua halaman menggunakan QRCode.js via CDN untuk render QR di browser
 * tanpa perlu hit server untuk generate gambar QR.
 * ═══════════════════════════════════════════════════════════════════════════
 */

/* global bootstrap */

const PerangkatScanModule = {

    // ── State shared ──────────────────────────────────────────────────────────
    csrf       : '',
    countdownTimer: null,

    init() {
        const app = document.getElementById('perangkat-app')
                 || document.getElementById('perangkat-show-app');
        if (!app) return;

        this.csrf = app.dataset.csrf || '';

        if (document.getElementById('perangkat-app')) {
            this._initIndexPage();
        } else {
            this._initShowPage(app);
        }
    },

    // ══════════════════════════════════════════════════════════════════════════
    // INDEX PAGE
    // ══════════════════════════════════════════════════════════════════════════

    _initIndexPage() {
        // Pengaturan toleransi keterlambatan
        document.getElementById('btn-toleransi')
            ?.addEventListener('click', () => this._simpanToleransi());

        // Tambah perangkat
        document.getElementById('btn-tambah')
            ?.addEventListener('click', () => {
                document.getElementById('inp-nama').value    = '';
                document.getElementById('inp-catatan').value = '';
                document.getElementById('inp-pemegang').value = '';
                new bootstrap.Modal(document.getElementById('modal-tambah')).show();
            });

        document.getElementById('btn-simpan-tambah')
            ?.addEventListener('click', () => this._storeTambah());

        // Toggle aktif
        document.querySelectorAll('.btn-toggle').forEach(btn => {
            btn.addEventListener('click', () => this._toggleActive(btn.dataset.id));
        });

        // Hapus
        document.querySelectorAll('.btn-hapus').forEach(btn => {
            btn.addEventListener('click', () => {
                document.getElementById('hapus-nama').textContent = btn.dataset.nama;
                this._pendingHapusId = btn.dataset.id;
                new bootstrap.Modal(document.getElementById('modal-hapus')).show();
            });
        });

        document.getElementById('btn-konfirmasi-hapus')
            ?.addEventListener('click', () => {
                if (this._pendingHapusId) this._hapus(this._pendingHapusId);
            });
    },

    async _simpanToleransi() {
        const raw = (document.getElementById('inp-toleransi')?.value || '').trim();
        const val = Number(raw);
        if (raw === '' || !Number.isInteger(val) || val < 0 || val > 480) {
            alert('Nilai harus angka bulat 0-480 menit.');
            return;
        }
        const notifAktif = document.getElementById('inp-notif-aktif')?.checked ? '1' : '0';
        try {
            const json = await Api.post('/absensi/perangkat-scan/pengaturan', {
                toleransi_menit: val,
                notif_aktif: notifAktif,
            });
            if (!json.success) {
                alert('Gagal: ' + (json.message || 'Terjadi kesalahan.'));
                return;
            }
            alert(json.message || 'Pengaturan disimpan.');
            location.reload();
        } catch (_e) {
            alert('Koneksi gagal. Coba lagi.');
        }
    },

    async _storeTambah() {
        const nama     = document.getElementById('inp-nama')?.value.trim();
        const catatan  = document.getElementById('inp-catatan')?.value.trim();
        const pemegang = document.getElementById('inp-pemegang')?.value.trim() || '';

        if (!nama) {
            alert('Nama perangkat wajib diisi.');
            return;
        }

        const spin = document.getElementById('spin-tambah');
        const btn  = document.getElementById('btn-simpan-tambah');
        if (spin) spin.classList.remove('d-none');
        if (btn)  btn.disabled = true;

        try {
            const json = await Api.post('/absensi/perangkat-scan/tambah', {
                nama_perangkat: nama,
                catatan,
                pemegang,
            });

            if (!json.success) {
                alert('Gagal: ' + (json.message || 'Terjadi kesalahan.'));
                return;
            }

            // Tutup modal tambah
            bootstrap.Modal.getInstance(document.getElementById('modal-tambah'))?.hide();

            // Tampilkan QR pairing
            this._showQrModal(
                json.data.pairing_url,
                json.data.pairing_expires_at,
                nama,
                json.data.id
            );

            // Reload halaman setelah modal QR ditutup supaya tabel ter-update
            document.getElementById('modal-qr')
                ?.addEventListener('hidden.bs.modal', () => location.reload(), { once: true });

        } catch (_e) {
            alert('Koneksi gagal. Coba lagi.');
        } finally {
            if (spin) spin.classList.add('d-none');
            if (btn)  btn.disabled = false;
        }
    },

    async _toggleActive(id) {
        try {
            const json = await Api.post(`/absensi/perangkat-scan/${id}/toggle`);
            if (!json.success) { alert(json.message); return; }

            const badge = document.getElementById('badge-' + id);
            const btn   = document.querySelector(`.btn-toggle[data-id="${id}"]`);

            if (badge) {
                badge.className = 'badge ' + (json.data.is_active ? 'bg-success' : 'bg-secondary');
                badge.textContent = json.data.is_active ? '✅ Aktif' : '⏸ Nonaktif';
            }
            if (btn) {
                btn.className = 'btn btn-outline-' + (json.data.is_active ? 'warning' : 'success') + ' btn-toggle btn-sm';
                btn.querySelector('i').className = 'fas fa-' + (json.data.is_active ? 'pause' : 'play');
                btn.dataset.id = id;
            }
        } catch (_e) {
            alert('Koneksi gagal.');
        }
    },

    async _hapus(id) {
        const spin = document.getElementById('spin-hapus');
        if (spin) spin.classList.remove('d-none');

        try {
            const json = await Api.post(`/absensi/perangkat-scan/${id}/hapus`);

            bootstrap.Modal.getInstance(document.getElementById('modal-hapus'))?.hide();

            if (json.success) {
                document.getElementById('row-' + id)?.remove();
            } else {
                alert('Gagal: ' + (json.message || 'Terjadi kesalahan.'));
            }
        } catch (_e) {
            alert('Koneksi gagal.');
        } finally {
            if (spin) spin.classList.add('d-none');
        }
    },

    // ══════════════════════════════════════════════════════════════════════════
    // SHOW PAGE
    // ══════════════════════════════════════════════════════════════════════════

    _initShowPage(app) {
        const id         = app.dataset.id;
        const pairingUrl = app.dataset.pairingUrl;
        const expires    = app.dataset.expires;
        const isPaired   = app.dataset.paired === '1';

        // Render QR jika URL ada
        if (pairingUrl) {
            this._renderQr('qr-canvas-here', pairingUrl, 220);
            if (expires) this._startCountdown('countdown-badge', expires);
        }

        // Tombol toggle
        document.getElementById('btn-toggle')
            ?.addEventListener('click', () => this._toggleActiveShow(id));

        // Tombol refresh pairing (dua id: dari card normal & card expired)
        ['btn-refresh-pairing', 'btn-refresh-pairing-2'].forEach(btnId => {
            document.getElementById(btnId)
                ?.addEventListener('click', () => this._regeneratePairing(id));
        });

        // Tombol hapus
        document.getElementById('btn-hapus')
            ?.addEventListener('click', () => {
                new bootstrap.Modal(document.getElementById('modal-hapus')).show();
            });

        document.getElementById('btn-konfirmasi-hapus')
            ?.addEventListener('click', () => this._hapusShow(id));

        // Pemegang & PIN
        document.getElementById('btn-simpan-pemegang')
            ?.addEventListener('click', () => this._simpanPemegang(id));
        document.getElementById('btn-set-pin')
            ?.addEventListener('click', () => this._simpanPin(id, 'set'));
        document.getElementById('btn-hapus-pin')
            ?.addEventListener('click', () => this._simpanPin(id, 'hapus'));

        // Kategori perangkat (piket / bk)
        document.getElementById('btn-simpan-kategori')
            ?.addEventListener('click', () => this._simpanKategori(id));
    },

    async _simpanPemegang(id) {
        const input = document.getElementById('inp-pemegang-show');
        const btn   = document.getElementById('btn-simpan-pemegang');
        const pemegang = (input?.value || '').trim();

        if (btn) btn.disabled = true;
        try {
            const json = await Api.post(`/absensi/perangkat-scan/${id}/pemegang`, {
                pemegang,
            });
            if (!json.success) {
                alert('Gagal: ' + (json.message || 'Terjadi kesalahan.'));
                return;
            }
            alert(json.message || 'Pemegang diperbarui.');
            location.reload();
        } catch (_e) {
            alert('Koneksi gagal. Coba lagi.');
        } finally {
            if (btn) btn.disabled = false;
        }
    },

    async _simpanKategori(id) {
        const sel = document.getElementById('sel-kategori');
        const btn = document.getElementById('btn-simpan-kategori');
        const kategori = sel?.value || 'piket';

        if (btn) btn.disabled = true;
        try {
            const json = await Api.post(`/absensi/perangkat-scan/${id}/kategori`, {
                kategori,
            });
            if (!json.success) {
                alert('Gagal: ' + (json.message || 'Terjadi kesalahan.'));
                return;
            }
            alert(json.message || 'Kategori diperbarui.');
            location.reload();
        } catch (_e) {
            alert('Koneksi gagal. Coba lagi.');
        } finally {
            if (btn) btn.disabled = false;
        }
    },

    async _simpanPin(id, mode) {
        const input = document.getElementById('inp-pin-show');
        const btnId = (mode === 'hapus') ? 'btn-hapus-pin' : 'btn-set-pin';
        const btn   = document.getElementById(btnId);
        const pin   = (input?.value || '').trim();

        if (mode === 'set' && pin !== '' && !/^[0-9]{4,8}$/.test(pin)) {
            alert('PIN harus 4-8 digit angka.');
            return;
        }
        if (mode === 'hapus' && !confirm('Hapus PIN? Portal bisa dibuka tanpa PIN.')) {
            return;
        }

        if (btn) btn.disabled = true;
        try {
            const json = await Api.post(`/absensi/perangkat-scan/${id}/pin`, {
                pin: (mode === 'hapus') ? '' : pin,
            });
            if (!json.success) {
                alert('Gagal: ' + (json.message || 'Terjadi kesalahan.'));
                return;
            }
            alert(json.message || 'PIN diperbarui.');
            location.reload();
        } catch (_e) {
            alert('Koneksi gagal. Coba lagi.');
        } finally {
            if (btn) btn.disabled = false;
        }
    },

    async _toggleActiveShow(id) {
        try {
            const json = await Api.post(`/absensi/perangkat-scan/${id}/toggle`);
            if (!json.success) { alert(json.message); return; }
            location.reload();
        } catch (_e) {
            alert('Koneksi gagal.');
        }
    },

    async _regeneratePairing(id) {
        const spin = document.getElementById('spin-refresh');
        const btn  = document.getElementById('btn-refresh-pairing');
        if (spin) spin.classList.remove('d-none');
        if (btn)  btn.disabled = true;

        try {
            const json = await Api.post(`/absensi/perangkat-scan/${id}/refresh`);

            if (!json.success) { alert(json.message); return; }

            // Bangun ulang seluruh kartu (bekerja juga saat status
            // "Sudah Terpasang" maupun "Token Kedaluwarsa")
            this._renderPairingArea(json.data);

        } catch (_e) {
            alert('Koneksi gagal.');
        } finally {
            if (spin) spin.classList.add('d-none');
            if (btn)  btn.disabled = false;
        }
    },

    async _hapusShow(id) {
        try {
            const json = await Api.post(`/absensi/perangkat-scan/${id}/hapus`);
            bootstrap.Modal.getInstance(document.getElementById('modal-hapus'))?.hide();

            if (json.success) {
                window.location.href = App.BASE_URL + '/absensi/perangkat-scan';
            } else {
                alert('Gagal: ' + (json.message || 'Terjadi kesalahan.'));
            }
        } catch (_e) {
            alert('Koneksi gagal.');
        }
    },

    // ══════════════════════════════════════════════════════════════════════════
    // QR RENDER (modal dari index page)
    // ══════════════════════════════════════════════════════════════════════════

    _showQrModal(pairingUrl, expiresAt, namaPerangkat, deviceId) {
        const container = document.getElementById('qr-canvas-container');
        if (container) {
            container.innerHTML = '';
            this._renderQr('qr-canvas-container', pairingUrl, 200);
        }

        const el = document.getElementById('qr-device-name');
        if (el) el.textContent = namaPerangkat;

        const urlEl = document.getElementById('qr-url-text');
        if (urlEl) urlEl.textContent = pairingUrl;

        const expEl = document.getElementById('qr-expires');
        if (expEl && expiresAt) {
            expEl.textContent = new Date(expiresAt).toLocaleTimeString('id-ID');
        }

        if (this.countdownTimer) clearInterval(this.countdownTimer);
        this._startCountdown('qr-countdown', expiresAt);

        const detailBtn = document.getElementById('btn-open-detail');
        if (detailBtn) detailBtn.href = App.BASE_URL + '/absensi/perangkat-scan/' + deviceId;

        new bootstrap.Modal(document.getElementById('modal-qr')).show();
    },

    // ══════════════════════════════════════════════════════════════════════════
    // HELPERS
    // ══════════════════════════════════════════════════════════════════════════

    /**
     * Render QR code ke container element menggunakan qrcodejs library.
     * Library dimuat dari CDN di footer halaman yang memuatnya.
     */
    _renderPairingArea(data) {
        const card = document.getElementById('card-qr');
        if (!card || !data || !data.pairing_url) return;

        const cardBody = card.querySelector('.card-body');
        const header = card.querySelector('.card-header');
        if (!cardBody || !header) return;

        header.className = 'card-header bg-warning text-dark';
        header.innerHTML = '<h6 class="mb-0">\u23f3 Menunggu Pairing</h6>';

        cardBody.innerHTML =
            '<p class="text-muted small mb-3">'
            + 'Arahkan kamera HP petugas ke QR ini untuk mengaktifkan portal scan.<br>'
            + 'QR berlaku sampai: <strong></strong>'
            + '<span id="countdown-badge" class="badge bg-warning text-dark ms-1"></span>'
            + '</p>'
            + '<div id="qr-canvas-here" class="d-flex justify-content-center mb-3"></div>'
            + '<div class="bg-light rounded p-2">'
            + '<small class="font-monospace text-break" id="qr-url-display"></small>'
            + '</div>';

        // Isi teks via textContent agar aman dari XSS
        const strong = cardBody.querySelector('p strong');
        if (strong) strong.textContent = data.pairing_expires_at || '-';
        const urlEl = cardBody.querySelector('#qr-url-display');
        if (urlEl) urlEl.textContent = data.pairing_url;

        this._renderQr('qr-canvas-here', data.pairing_url, 220);
        if (this.countdownTimer) clearInterval(this.countdownTimer);
        this._startCountdown('countdown-badge', data.pairing_expires_at);
    },

    _renderQr(containerId, text, size) {
        const el = document.getElementById(containerId);
        if (!el) return;

        if (typeof QRCode !== 'undefined') {
            new QRCode(el, {
                text,
                width : size,
                height: size,
                correctLevel: QRCode.CorrectLevel.M,
            });
        } else {
            // Fallback: tampilkan URL saja jika library belum load
            el.innerHTML = `<div class="alert alert-warning small p-2">
                QR library belum dimuat. URL pairing:<br>
                <span class="font-monospace" style="word-break:break-all">${text}</span>
            </div>`;
        }
    },

    _startCountdown(badgeId, expiresAt) {
        const badge = document.getElementById(badgeId);
        if (!badge) return;

        const expiryTs = new Date(expiresAt).getTime();

        const tick = () => {
            const diff = Math.floor((expiryTs - Date.now()) / 1000);
            if (diff <= 0) {
                clearInterval(this.countdownTimer);
                badge.className = 'badge bg-danger';
                badge.textContent = 'Kedaluwarsa';
                return;
            }
            const m = String(Math.floor(diff / 60)).padStart(2, '0');
            const s = String(diff % 60).padStart(2, '0');
            badge.textContent = `${m}:${s}`;
            badge.className   = diff < 60 ? 'badge bg-danger' : 'badge bg-warning text-dark';
        };

        tick();
        this.countdownTimer = setInterval(tick, 1000);
    },
};

document.addEventListener('DOMContentLoaded', () => PerangkatScanModule.init());

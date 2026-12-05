/**
 * ═══════════════════════════════════════════════════════════════════════════
 * ScanPortalModule — Portal Scan QR Absensi
 * ═══════════════════════════════════════════════════════════════════════════
 *
 * Menggunakan html5-qrcode library untuk scanning kamera.
 * device_token disimpan di localStorage, tidak di session.
 *
 * Alur:
 *   1. DOMContentLoaded → ScanPortalModule.init()
 *   2. Baca device_token dari localStorage
 *   3. GET /api/scan-portal/status (header: X-Device-Token)
 *   4. Jika valid → tampilkan kamera
 *   5. Scan sukses → POST /api/scan-portal/check-in
 *   6. Render hasil di panel bawah
 *
 * Aturan komunikasi:
 *   - Semua fetch dilakukan di dalam module ini (tidak lewat Api global
 *     karena portal tidak memiliki session login biasa)
 *   - BASE_URL diinjeksi dari PHP via tag <script> di view
 * ═══════════════════════════════════════════════════════════════════════════
 */

const ScanPortalModule = {

    // ── State ─────────────────────────────────────────────────────────────────
    deviceToken  : null,
    scanner      : null,
    pairingScanner: null,
    isProcessing : false,
    isPairingProcessing: false,
    scanCount    : 0,
    clockTimer   : null,
    statusPayload: null,    // data dari /api/scan-portal/status
    cooldownMs   : 2500,    // jeda minimum antar scan (ms)
    manualNomor  : null,    // nomor induk yang sedang diverifikasi (absen manual)

    // ── Init ──────────────────────────────────────────────────────────────────

    init() {
        console.log('[ScanPortal] Module initialized');
        this.deviceToken = localStorage.getItem('scan_device_token') || null;
        console.log('[ScanPortal] Device token from localStorage:', this.deviceToken);
        this._checkDevice();
    },

    // ── Device Validation ─────────────────────────────────────────────────────

    async _checkDevice() {
        if (!this.deviceToken) {
            // Perangkat belum paired — tampilkan pairing screen langsung
            // User bisa input token manual atau scan QR pairing
            console.log('[ScanPortal] Device token kosong, tampilkan pairing screen');
            try {
                this._showPairingScreen();
            } catch (err) {
                console.error('[ScanPortal] Error di _showPairingScreen:', err);
                this._showUnauthorized('Error: ' + err.message);
            }
            return;
        }

        try {
            const res  = await fetch(BASE_URL + '/api/scan-portal/status', {
                headers: { 'X-Device-Token': this.deviceToken },
            });
            const json = await res.json();

            if (!res.ok || !json.success) {
                // Hapus token yang tidak valid agar tidak loop
                if (res.status === 403) {
                    localStorage.removeItem('scan_device_token');
                }
                this._showUnauthorized(json.message || 'Perangkat tidak dikenali.');
                return;
            }

            this.statusPayload = json.data;
            this.scanCount     = json.data.total_scan_hari_ini || 0;

            // Perangkat terproteksi PIN → minta PIN dulu sebelum scanner
            if (json.data.device?.pin_required) {
                this._showPinScreen();
                return;
            }

            this._showScanner();

        } catch (_e) {
            this._showUnauthorized(
                'Tidak dapat terhubung ke server.\n'
              + 'Pastikan HP terhubung ke jaringan sekolah.'
            );
        }
    },

    // ── UI Screens ────────────────────────────────────────────────────────────

    _showPairingScreen() {
        // Tampilkan screen pairing untuk device baru (tidak ada device_token)
        // User bisa memilih: scan QR atau input manual
        console.log('[ScanPortal] _showPairingScreen() called');
        document.getElementById('screen-loading').style.display = 'none';
        
        // Buat/tampilkan container pairing
        let pairingScreen = document.getElementById('screen-pairing');
        if (!pairingScreen) {
            // Jika belum ada, buat dinamis
            pairingScreen = document.createElement('div');
            pairingScreen.id = 'screen-pairing';
            pairingScreen.style.cssText = `
                display: flex;
                flex-direction: column;
                height: 100vh;
                background: var(--bg);
                color: var(--text);
            `;
            document.body.appendChild(pairingScreen);
        }
        
        pairingScreen.innerHTML = `
            <div style="display: flex; gap: 0; background: var(--secondary); border-bottom: 1px solid var(--border);">
                <button id="btn-mode-qr-pairing" style="flex:1; padding:10px; background:var(--primary); color:#fff; border:none; font-size:0.85rem; font-weight:700; cursor:pointer; border-radius:0;">📱 Scan QR</button>
                <button id="btn-mode-manual-pairing" style="flex:1; padding:10px; background:var(--secondary); color:#ccc; border:none; font-size:0.85rem; font-weight:700; cursor:pointer; border-radius:0;">💻 Input Manual</button>
            </div>
            <div id="pairing-qr-section" style="flex:1; display:flex; flex-direction:column; align-items:center; justify-content:center; gap:20px; padding:20px 16px; text-align:center;">
                <div style="font-size:72px;">📱</div>
                <h2 style="font-size:1.2rem; font-weight:700; color:#fff;">Scan QR Pairing</h2>
                <p style="color:var(--muted); font-size:0.9rem; max-width:280px;">
                    Admin akan memberikan QR code untuk aktivasi perangkat.<br>Scan QR tersebut dengan kamera perangkat ini.
                </p>
                <div id="qr-reader-pairing" style="width:100%; max-width:300px;"></div>
            </div>
            <div id="pairing-manual-section" style="display:none; flex:1; flex-direction:column; align-items:center; justify-content:center; gap:20px; padding:20px 16px;">
                <div style="font-size:72px;">💻</div>
                <h2 style="font-size:1.2rem; font-weight:700; color:#fff;">Input Token Manual</h2>
                <p style="color:var(--muted); font-size:0.9rem; max-width:280px;">
                    Untuk perangkat yang tidak memiliki kamera.<br>Admin akan memberikan token pairing (berlaku 10 menit).
                </p>
                <form id="form-pairing-manual" style="width:100%; max-width:320px; display:flex; flex-direction:column; gap:12px;">
                    <div style="display:flex; flex-direction:column; gap:6px;">
                        <label for="input-pairing-token-pairing" style="color:#fff; font-size:0.85rem; font-weight:600;">Token Pairing</label>
                        <input type="text" id="input-pairing-token-pairing" placeholder="Paste token dari admin" style="padding:10px 12px; border:1px solid var(--border); border-radius:8px; background:var(--surface); color:#fff; font-size:0.9rem;" autocomplete="off" spellcheck="false">
                        <span style="font-size:0.75rem; color:var(--muted);">Token ini bersifat rahasia dan berlaku 10 menit.</span>
                    </div>
                    <button type="submit" style="padding:12px; background:var(--primary); color:#fff; border:none; border-radius:8px; font-size:0.95rem; font-weight:700; cursor:pointer;">Daftarkan Perangkat</button>
                </form>
            </div>
        `;
        
        pairingScreen.style.display = 'flex';
        this._setupPairingModeToggle();
        this._setupPairingManualForm();
        this._startPairingScanner();
    },

    _showUnauthorized(msg) {
        document.getElementById('screen-loading').style.display     = 'none';
        const el = document.getElementById('screen-unauthorized');
        el.style.display = 'flex';
        if (msg) {
            document.getElementById('unauth-msg').textContent = msg;
        }
    },

    _showScanner() {
        document.getElementById('screen-loading').style.display = 'none';
        const screen = document.getElementById('screen-scanner');
        screen.style.display = 'flex';

        // Counter
        document.getElementById('counter').textContent = this.scanCount;

        // Nama device
        const nama = this.statusPayload?.device?.nama_perangkat || 'Portal Scan';
        const el   = document.getElementById('device-label');
        if (el) el.textContent = nama;

        // Info piket
        this._renderPiketBar();

        // Jam live
        this._startClock();

        // Setup mode toggle buttons
        this._setupModeToggle();

        // Setup manual input form (pairing token)
        this._setupManualInputForm();

        // Setup form absen manual (kartu QR hilang)
        this._setupAbsenManualForm();

        // Setup form PIN (cadangan: jika alur tidak lewat layar PIN)
        this._setupPinForm();

        // Badge perangkat terdaftar
        this._renderDeviceBadge();

        // Mulai scanner
        this._startScanner();
    },

    _renderPiketBar() {
        const bar    = document.getElementById('piket-bar');
        if (!bar) return;
        const piket  = this.statusPayload?.piket_hari_ini || [];
        const hari   = this.statusPayload?.hari || '';

        if (piket.length === 0) {
            bar.textContent = `📋 ${hari} — Belum ada jadwal piket`;
        } else {
            const names = piket.map(p => p.nama_guru).join(', ');
            bar.textContent = `📋 Piket ${hari}: ${names}`;
        }
    },

    _startClock() {
        const el   = document.getElementById('clock');
        const tick = () => {
            if (!el) return;
            el.textContent = new Date().toLocaleTimeString('id-ID', {
                hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false,
            });
        };
        tick();
        this.clockTimer = setInterval(tick, 1000);
    },

    // ── Pairing Setup ────────────────────────────────────────────────────────

    _setupPairingModeToggle() {
        const btnQr = document.getElementById('btn-mode-qr-pairing');
        const btnManual = document.getElementById('btn-mode-manual-pairing');
        const sectionQr = document.getElementById('pairing-qr-section');
        const sectionManual = document.getElementById('pairing-manual-section');

        if (!btnQr || !btnManual) return;

        btnQr.addEventListener('click', () => {
            sectionQr.style.display = 'flex';
            sectionManual.style.display = 'none';
            btnQr.style.background = 'var(--primary)';
            btnQr.style.color = '#fff';
            btnManual.style.background = 'var(--secondary)';
            btnManual.style.color = '#ccc';
            this._startPairingScanner();
        });

        btnManual.addEventListener('click', () => {
            sectionQr.style.display = 'none';
            sectionManual.style.display = 'flex';
            btnQr.style.background = 'var(--secondary)';
            btnQr.style.color = '#ccc';
            btnManual.style.background = 'var(--primary)';
            btnManual.style.color = '#fff';
            if (this.pairingScanner) {
                this.pairingScanner.stop().catch(() => {});
            }
            document.getElementById('input-pairing-token-pairing')?.focus();
        });
    },

    _setupPairingManualForm() {
        const form = document.getElementById('form-pairing-manual');
        if (!form) return;

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const token = document.getElementById('input-pairing-token-pairing')?.value?.trim() || '';
            if (!token) {
                this._toast('⚠️ Token tidak boleh kosong', 'error');
                return;
            }
            await this._submitManualPairing(token);
        });
    },

    async _startPairingScanner() {
        if (typeof Html5Qrcode === 'undefined') {
            this._toast('❌ Library scanner tidak tersedia. Periksa koneksi internet.', 'error');
            return;
        }

        // Stop scanner lama jika ada
        if (this.pairingScanner) {
            await this.pairingScanner.stop().catch(() => {});
        }

        this.pairingScanner = new Html5Qrcode('qr-reader-pairing');

        Html5Qrcode.getCameras()
            .then(cameras => {
                if (!cameras || cameras.length === 0) {
                    this._toast('⚠️ Kamera tidak ditemukan di perangkat ini.', 'error');
                    return;
                }

                const camId = cameras[cameras.length - 1].id;
                const config = {
                    fps                     : 15,
                    qrbox                   : { width: 240, height: 240 },
                    rememberLastUsedCamera  : true,
                    showTorchButtonIfSupported: true,
                    aspectRatio             : 1.0,
                };

                return this.pairingScanner.start(
                    camId,
                    config,
                    (pairingToken) => this._onPairingScanResult(pairingToken),
                    ()        => {}
                );
            })
            .catch(err => {
                this._toast('❌ Gagal memulai kamera: ' + err, 'error');
            });
    },

    async _onPairingScanResult(pairingToken) {
        if (this.isPairingProcessing) return;
        this.isPairingProcessing = true;

        try {
            await this._submitPairingViaQr(pairingToken);
        } finally {
            setTimeout(() => {
                this.isPairingProcessing = false;
            }, 1500);
        }
    },

    async _submitPairingViaQr(pairingToken) {
        // Stop scanner dulu
        if (this.pairingScanner) {
            await this.pairingScanner.stop().catch(() => {});
        }

        try {
            const res = await fetch(BASE_URL + '/api/scan-portal/pairing-manual', {
                method : 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    pairing_token: pairingToken,
                }),
            });

            const json = await res.json();

            if (res.ok && json.success) {
                this.deviceToken = json.device_token;
                localStorage.setItem('scan_device_token', json.device_token);
                this._toast('✅ ' + (json.message || 'Perangkat berhasil diaktifkan!'), 'hadir');

                setTimeout(() => {
                    window.location.reload();
                }, 1500);
            } else {
                this._toast('❌ ' + (json.message || 'Pairing gagal'), 'error');
                // Resume scanner
                this._startPairingScanner();
            }
        } catch (_e) {
            this._toast('❌ Koneksi terputus. Coba lagi.', 'error');
            this._startPairingScanner();
        }
    },

    // ── Scanner ───────────────────────────────────────────────────────────
    _setupModeToggle() {
        const btnQr = document.getElementById('btn-mode-qr');
        const btnAbsen = document.getElementById('btn-mode-absen');
        const btnManual = document.getElementById('btn-mode-manual');

        if (!btnQr || !btnManual) return;

        btnQr.addEventListener('click', () => {
            if (this.scanner) this.scanner.resume();
            this._setModeVisual(btnQr, [btnAbsen, btnManual]);
            this._showModeContainer('container-qr');
            this._toast('📱 Mode QR Scan aktif', 'info');
        });

        if (btnAbsen) {
            btnAbsen.addEventListener('click', () => {
                if (this.scanner) this.scanner.pause();
                this._setModeVisual(btnAbsen, [btnQr, btnManual]);
                this._showModeContainer('container-absen-manual');
                this._toast('🆘 Mode Kartu Hilang aktif', 'info');
                document.getElementById('input-nomor-induk')?.focus();
            });
        }

        btnManual.addEventListener('click', () => {
            if (this.scanner) this.scanner.pause();
            this._setModeVisual(btnManual, [btnQr, btnAbsen]);
            this._showModeContainer('container-manual');
            this._toast('💻 Mode Input Token aktif', 'info');
            document.getElementById('input-pairing-token')?.focus();
        });
    },

    _setModeVisual(activeBtn, inactiveBtns) {
        activeBtn.style.background = 'var(--primary)';
        activeBtn.style.color = '#fff';
        inactiveBtns.forEach((b) => {
            if (!b) return;
            b.style.background = 'var(--secondary)';
            b.style.color = '#ccc';
        });
    },

    _showModeContainer(containerId) {
        const ids = ['container-qr', 'container-manual', 'container-absen-manual'];
        ids.forEach((id) => {
            const el = document.getElementById(id);
            if (el) el.style.display = (id === containerId) ? 'flex' : 'none';
        });
        if (containerId !== 'container-absen-manual') {
            this._resetManualVerify();
        }
    },

    _setupManualInputForm() {
        const form = document.getElementById('form-manual-input');
        if (!form) return;

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const token = document.getElementById('input-pairing-token')?.value?.trim() || '';
            if (!token) {
                this._toast('⚠️ Token tidak boleh kosong', 'error');
                return;
            }
            await this._submitManualPairing(token);
        });
    },

    // ── PIN Verifikasi Perangkat ─────

    _showPinScreen() {
        document.getElementById('screen-loading').style.display = 'none';
        const screen = document.getElementById('screen-pin');
        if (!screen) {
            // Elemen tidak ada → fallback tampilkan scanner biasa
            this._showScanner();
            return;
        }
        screen.style.display = 'flex';
        // Listener submit form PIN harus dipasang SEKARANG — _showScanner()
        // tidak dipanggil saat perangkat ber-PIN, jadi tanpa ini form akan
        // submit native (reload halaman) dan portal tak pernah terbuka.
        this._setupPinForm();

        const dev = this.statusPayload?.device || {};
        const label = document.getElementById('pin-device-label');
        if (label) label.textContent = dev.nama_perangkat || '';

        document.getElementById('input-pin')?.focus();
    },

    _setupPinForm() {
        const form = document.getElementById('form-pin');
        if (!form || this._pinFormWired) return;
        this._pinFormWired = true;

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const pin = (document.getElementById('input-pin')?.value || '').trim();
            if (!/^[0-9]{4,8}$/.test(pin)) {
                this._showPinError('PIN harus 4-8 digit angka');
                return;
            }
            await this._submitPin(pin);
        });
    },

    _showPinError(msg) {
        const el = document.getElementById('pin-error');
        if (!el) {
            this._toast('❌ ' + msg, 'error');
            return;
        }
        el.textContent = '❌ ' + msg;
        el.style.display = 'block';
    },

    async _submitPin(pin) {
        const btn = document.getElementById('btn-pin-submit');
        if (btn) {
            btn.disabled = true;
            btn.textContent = '⏳ Memeriksa…';
        }

        try {
            const res = await fetch(BASE_URL + '/api/scan-portal/verify-pin', {
                method : 'POST',
                headers: {
                    'Content-Type'  : 'application/json',
                    'X-Device-Token': this.deviceToken,
                },
                body: JSON.stringify({
                    device_token: this.deviceToken,
                    pin,
                }),
            });
            const json = await res.json();

            if (res.ok && json.success) {
                // PIN benar → update pemegang lalu buka scanner
                if (json.data?.device?.pemegang) {
                    this.statusPayload.device.pemegang = json.data.device.pemegang;
                }
                const screen = document.getElementById('screen-pin');
                if (screen) screen.style.display = 'none';
                this._toast('🔓 PIN benar — portal aktif', 'hadir');
                this._showScanner();
            } else if (res.status === 403) {
                localStorage.removeItem('scan_device_token');
                this._showUnauthorized(json.message || 'Perangkat dinonaktifkan.');
            } else {
                this._showPinError(json.message || 'PIN salah. Coba lagi.');
                const input = document.getElementById('input-pin');
                if (input) {
                    input.value = '';
                    input.focus();
                }
            }
        } catch (_e) {
            this._showPinError('Koneksi terputus. Coba lagi.');
        } finally {
            if (btn) {
                btn.disabled = false;
                btn.textContent = '🔓 Buka Portal';
            }
        }
    },

    // ── Absen Manual (kartu QR siswa hilang) ─────

    _renderDeviceBadge() {
        const badge = document.getElementById('device-badge');
        const text  = document.getElementById('device-badge-text');
        if (!badge || !text) return;

        const dev = this.statusPayload?.device || {};
        const nama = dev.nama_perangkat || 'Perangkat';
        let detail = '✅ Perangkat Terdaftar & Aktif — ' + nama;
        if (dev.pemegang) {
            detail += ' — Pemegang: ' + dev.pemegang;
        }
        const lastUsed = dev.last_used_at;
        if (lastUsed) {
            detail += ' (terakhir aktif ' + String(lastUsed).substring(0, 16) + ')';
        }
        text.textContent = detail;
        badge.style.display = 'block';
    },

    _setupAbsenManualForm() {
        const form = document.getElementById('form-absen-manual');
        if (!form) return;

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const input = document.getElementById('input-nomor-induk');
            const nomor = (input?.value || '').trim();
            if (!nomor) {
                this._toast('⚠️ Nomor induk tidak boleh kosong', 'error');
                return;
            }
            if (!/^[0-9]+$/.test(nomor)) {
                this._toast('⚠️ Nomor induk hanya boleh berisi angka', 'error');
                return;
            }
            await this._manualLookup(nomor);
        });

        const btnConfirm = document.getElementById('btn-manual-confirm');
        if (btnConfirm) {
            btnConfirm.addEventListener('click', () => {
                if (this.manualNomor) {
                    this._manualConfirm(this.manualNomor);
                } else {
                    this._toast('⚠️ Cek siswa terlebih dahulu', 'error');
                }
            });
        }

        const btnBatal = document.getElementById('btn-manual-batal');
        if (btnBatal) {
            btnBatal.addEventListener('click', () => this._resetManualVerify());
        }
    },

    async _manualLookup(nomor) {
        const btnCek = document.getElementById('btn-manual-cek');
        if (btnCek) {
            btnCek.disabled = true;
            btnCek.textContent = '⏳ Mencari…';
        }

        try {
            const res = await fetch(BASE_URL + '/api/scan-portal/check-in-manual', {
                method : 'POST',
                headers: {
                    'Content-Type'  : 'application/json',
                    'X-Device-Token': this.deviceToken,
                },
                body: JSON.stringify({
                    device_token: this.deviceToken,
                    nomor_induk : nomor,
                    confirm     : false,
                }),
            });
            const json = await res.json();

            if (res.ok && json.success && json.data?.preview) {
                this.manualNomor = nomor;
                this._renderManualVerify(json.data.siswa);
            } else {
                this._toast('❌ ' + (json.message || 'Siswa tidak ditemukan.'), 'error');
            }
        } catch (_e) {
            this._toast('❌ Koneksi terputus. Coba lagi.', 'error');
        } finally {
            if (btnCek) {
                btnCek.disabled = false;
                btnCek.textContent = '🔍 Cek Siswa';
            }
        }
    },

    _renderManualVerify(siswa) {
        const box  = document.getElementById('manual-verify-box');
        const foto = document.getElementById('manual-verify-foto');
        const nama = document.getElementById('manual-verify-nama');
        const meta = document.getElementById('manual-verify-meta');
        if (!box || !foto || !nama || !meta) return;

        if (siswa.foto) {
            const src = BASE_URL + '/assets/uploads/foto-siswa/' + siswa.foto;
            foto.innerHTML = `<img src="${src}" style="width:56px;height:56px;border-radius:50%;object-fit:cover;" alt="">`;
        } else {
            foto.innerHTML = '<div style="width:56px;height:56px;border-radius:50%;background:var(--border);display:flex;align-items:center;justify-content:center;font-size:24px;">👤</div>';
        }

        nama.textContent = siswa.nama_lengkap || '?';
        meta.textContent = 'Kelas: ' + (siswa.kelas || '-')
            + ' • NISN: ' + (siswa.nisn || '-')
            + ' • NIS: ' + (siswa.nis || '-');
        box.style.display = 'block';
    },

    async _manualConfirm(nomor) {
        const btnConfirm = document.getElementById('btn-manual-confirm');
        if (btnConfirm) {
            btnConfirm.disabled = true;
            btnConfirm.textContent = '⏳ Menyimpan…';
        }

        try {
            const res = await fetch(BASE_URL + '/api/scan-portal/check-in-manual', {
                method : 'POST',
                headers: {
                    'Content-Type'  : 'application/json',
                    'X-Device-Token': this.deviceToken,
                },
                body: JSON.stringify({
                    device_token: this.deviceToken,
                    nomor_induk : nomor,
                    confirm     : true,
                }),
            });
            const json = await res.json();

            if (res.status === 200 && json.success) {
                this.scanCount++;
                const counter = document.getElementById('counter');
                if (counter) counter.textContent = this.scanCount;

                this._renderLastCard(json.data, 'hadir');
                this._addToRecent(json.data.siswa, 'hadir', json.data.waktu_check_in);
                this._toast('✅ ' + json.data.siswa.nama_lengkap + ' — Hadir (manual)', 'hadir');
                this._resetManualVerify();
                const input = document.getElementById('input-nomor-induk');
                if (input) input.value = '';
            } else if (res.status === 409 && json.code === 'DUPLICATE') {
                this._renderLastCard(json.data, 'duplikat');
                this._toast('⚠️ ' + json.message, 'duplikat');
                this._resetManualVerify();
            } else {
                this._toast('❌ ' + (json.message || 'Gagal absen manual.'), 'error');
            }
        } catch (_e) {
            this._toast('❌ Koneksi terputus. Coba lagi.', 'error');
        } finally {
            if (btnConfirm) {
                btnConfirm.disabled = false;
                btnConfirm.textContent = '✅ Absen Sekarang';
            }
        }
    },

    _resetManualVerify() {
        this.manualNomor = null;
        const box = document.getElementById('manual-verify-box');
        if (box) box.style.display = 'none';
    },

    async _submitManualPairing(pairingToken) {
        const btnSubmit = document.querySelector('#form-manual-input button[type="submit"]');
        const inputToken = document.getElementById('input-pairing-token');

        if (btnSubmit) {
            btnSubmit.disabled = true;
            btnSubmit.style.opacity = '0.6';
        }

        try {
            const res = await fetch(BASE_URL + '/api/scan-portal/pairing-manual', {
                method : 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    pairing_token: pairingToken,
                }),
            });

            const json = await res.json();

            if (res.ok && json.success) {
                // Simpan device token ke localStorage
                this.deviceToken = json.device_token;
                localStorage.setItem('scan_device_token', json.device_token);
                
                // Clear input
                if (inputToken) inputToken.value = '';

                this._toast('✅ ' + (json.message || 'Perangkat berhasil diaktifkan!'), 'hadir');

                // Reload untuk tampilkan scanner dengan device token baru
                setTimeout(() => {
                    window.location.reload();
                }, 1500);

            } else {
                this._toast('❌ ' + (json.message || 'Pairing gagal'), 'error');
            }
        } catch (_e) {
            this._toast('❌ Koneksi terputus. Coba lagi.', 'error');
        } finally {
            if (btnSubmit) {
                btnSubmit.disabled = false;
                btnSubmit.style.opacity = '1';
            }
        }
    },
    _startScanner() {
        if (typeof Html5Qrcode === 'undefined') {
            this._toast('❌ Library scanner tidak tersedia. Periksa koneksi internet.', 'error');
            return;
        }

        this.scanner = new Html5Qrcode('qr-reader');

        Html5Qrcode.getCameras()
            .then(cameras => {
                if (!cameras || cameras.length === 0) {
                    this._toast('⚠️ Kamera tidak ditemukan di perangkat ini.', 'error');
                    return;
                }

                // Pilih kamera terakhir (biasanya kamera belakang pada HP)
                const camId = cameras[cameras.length - 1].id;

                const config = {
                    fps                     : 15,
                    qrbox                   : { width: 240, height: 240 },
                    rememberLastUsedCamera  : true,
                    showTorchButtonIfSupported: true,
                    aspectRatio             : 1.0,
                };

                return this.scanner.start(
                    camId,
                    config,
                    (qrToken) => this._onScanResult(qrToken),
                    ()        => {}   // error per frame — abaikan
                );
            })
            .catch(err => {
                this._toast('❌ Gagal memulai kamera: ' + err, 'error');
            });
    },

    // ── Scan Result ───────────────────────────────────────────────────────────

    async _onScanResult(qrToken) {
        if (this.isProcessing) return;
        this.isProcessing = true;

        const overlay = document.getElementById('proc-overlay');
        if (overlay) overlay.classList.add('show');

        try {
            await this._submitCheckIn(qrToken);
        } finally {
            setTimeout(() => {
                if (overlay) overlay.classList.remove('show');
                this.isProcessing = false;
            }, this.cooldownMs);
        }
    },

    async _submitCheckIn(qrToken) {
        try {
            const res = await fetch(BASE_URL + '/api/scan-portal/check-in', {
                method : 'POST',
                headers: {
                    'Content-Type'  : 'application/json',
                    'X-Device-Token': this.deviceToken,
                },
                body: JSON.stringify({
                    device_token: this.deviceToken,
                    qr_token    : qrToken,
                }),
            });

            const json = await res.json();

            if (res.status === 200 && json.success) {
                // ✅ Check-in berhasil
                this.scanCount++;
                document.getElementById('counter').textContent = this.scanCount;

                this._renderLastCard(json.data, 'hadir');
                this._addToRecent(json.data.siswa, 'hadir', json.data.waktu_check_in);
                this._toast('✅ ' + json.data.siswa.nama_lengkap + ' — Hadir', 'hadir');

            } else if (res.status === 409 && json.code === 'DUPLICATE') {
                // ⚠️ Sudah check-in hari ini
                this._renderLastCard(json.data, 'duplikat');
                this._toast('⚠️ ' + json.message, 'duplikat');

            } else if (res.status === 403) {
                // Device dinonaktifkan — keluar dari scanner
                if (this.clockTimer) clearInterval(this.clockTimer);
                localStorage.removeItem('scan_device_token');
                this._showUnauthorized(json.message || 'Perangkat dinonaktifkan oleh admin.');

            } else {
                // Error lain (404 QR invalid, 422 expired, 503 tidak ada TA, dll.)
                const msg = json.message || 'Gagal memproses scan.';
                this._toast('❌ ' + msg, 'error');
            }

        } catch (_e) {
            this._toast('❌ Koneksi terputus. Coba lagi.', 'error');
        }
    },

    // ── UI Updates ────────────────────────────────────────────────────────────

    _renderLastCard(scanData, type) {
        const card = document.getElementById('last-scan-card');
        const hint = document.getElementById('scan-hint');
        if (!card) return;

        const siswa = scanData.siswa || {};
        const waktu = (scanData.waktu_check_in || '').substring(0, 5)
                   || new Date().toLocaleTimeString('id-ID', { hour:'2-digit', minute:'2-digit', hour12:false });

        // Foto siswa
        let fotoHtml = '';
        if (siswa.foto) {
            const src = BASE_URL + '/assets/uploads/foto-siswa/' + siswa.foto;
            fotoHtml  = `<img src="${src}" class="card-foto" alt=""
                              onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
                         <div class="card-avatar" style="display:none">👤</div>`;
        } else {
            fotoHtml = `<div class="card-avatar">👤</div>`;
        }

        const badgeLabel = type === 'hadir' ? 'HADIR' : 'SUDAH SCAN';

        card.className = 'hadir' === type ? 'hadir' : (type === 'duplikat' ? 'duplikat' : 'error');

        // Reset inline style supaya display bisa dikontrol CSS via class
        card.style.display = 'flex';

        card.innerHTML = `
            ${fotoHtml}
            <div class="card-info">
                <div class="card-name">${this._esc(siswa.nama_lengkap || '?')}</div>
                <div class="card-meta">${this._esc(siswa.kelas || '')} &bull; ${this._esc(siswa.nis || siswa.nisn || '')}</div>
                <div class="card-meta" style="margin-top:2px">⏰ ${waktu}</div>
            </div>
            <span class="card-badge ${type}">${badgeLabel}</span>
        `;

        if (hint) hint.style.display = 'none';
    },

    _addToRecent(siswa, type, waktuCheckIn) {
        const list = document.getElementById('recent-list');
        if (!list || !siswa) return;

        const waktu = (waktuCheckIn || '').substring(0, 5)
                   || new Date().toLocaleTimeString('id-ID', { hour:'2-digit', minute:'2-digit', hour12:false });

        const li        = document.createElement('li');
        li.className    = 'ri';
        li.innerHTML    = `
            <div class="ri-dot ${type}"></div>
            <span class="ri-name">${this._esc(siswa.nama_lengkap || '?')}</span>
            <span class="ri-time">${waktu}</span>
        `;

        list.insertBefore(li, list.firstChild);

        // Batasi 12 item terakhir
        while (list.children.length > 12) {
            list.removeChild(list.lastChild);
        }
    },

    _toast(msg, type) {
        const box = document.getElementById('toast-box');
        if (!box) return;

        const el      = document.createElement('div');
        el.className  = `toast ${type}`;
        el.textContent = msg;
        box.appendChild(el);

        setTimeout(() => el.remove(), 3000);
    },

    // ── Helpers ───────────────────────────────────────────────────────────────

    _esc(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    },
};

// Auto-init setelah DOM siap
document.addEventListener('DOMContentLoaded', () => ScanPortalModule.init());

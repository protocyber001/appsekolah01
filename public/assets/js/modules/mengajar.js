/**
 * ═══════════════════════════════════════════════════════════════════════════
 * MengajarModule — Catat Sesi Mengajar & Jadwal Tidak Dilaksanakan
 * ═══════════════════════════════════════════════════════════════════════════
 * Menangani (halaman /jadwal, role guru & admin):
 * 1. Modal "Catat Sesi Mengajar": kehadiran siswa per pertemuan,
 *    catatan materi (bab, sub bab, topik, ringkasan — opsional),
 *    foto ruangan kelas via KAMERA WEB (getUserMedia, bukan kamera HP).
 * 2. Modal "Jadwal Tidak Dilaksanakan": sakit / izin resmi / izin pribadi.
 *
 * ATURAN:
 * ✓ Semua AJAX via Api.get() / Api.post() dari global/api.js
 * ✗ DILARANG fetch() langsung di module ini
 * ✓ Semua UI feedback via UI.toast() dari global/ui.js
 * ═══════════════════════════════════════════════════════════════════════════
 */

const MengajarModule = {
    jadwalSaya: [],
    kandidatPengganti: [],
    stream: null,
    fotoDataUrl: '',
    siswaCache: [],

    // ── Inisialisasi ────────────────────────────────────────────────────────
    init() {
        const btnSesi = document.getElementById('btn-catat-sesi');
        const btnIzin = document.getElementById('btn-catat-izin');
        if (btnSesi) {
            btnSesi.addEventListener('click', () => this.bukaModalSesi());
        }
        if (btnIzin) {
            btnIzin.addEventListener('click', () => this.bukaModalIzin());
        }

        // Tombol tutup modal
        document.querySelectorAll('[data-action="close-sesi"]').forEach((btn) => {
            btn.addEventListener('click', () => this.tutupModal('modal-sesi'));
        });
        document.querySelectorAll('[data-action="close-izin"]').forEach((btn) => {
            btn.addEventListener('click', () => this.tutupModal('modal-izin'));
        });

        // Kamera
        const btnBuka = document.getElementById('btn-buka-kamera');
        const btnAmbil = document.getElementById('btn-ambil-foto');
        const btnTutupKamera = document.getElementById('btn-tutup-kamera');
        if (btnBuka) {
            btnBuka.addEventListener('click', () => this.bukaKamera());
        }
        if (btnAmbil) {
            btnAmbil.addEventListener('click', () => this.ambilFoto());
        }
        if (btnTutupKamera) {
            btnTutupKamera.addEventListener('click', () => this.tutupKamera());
        }

        // Simpan
        const btnSimpanSesi = document.getElementById('btn-simpan-sesi');
        const btnSimpanIzin = document.getElementById('btn-simpan-izin');
        if (btnSimpanSesi) {
            btnSimpanSesi.addEventListener('click', () => this.simpanSesi());
        }
        if (btnSimpanIzin) {
            btnSimpanIzin.addEventListener('click', () => this.simpanIzin());
        }

        // Pilih jadwal -> isi jam + muat siswa
        const selJadwal = document.getElementById('sesi-jadwal');
        if (selJadwal) {
            selJadwal.addEventListener('change', () => this.onPilihJadwal());
        }

        // Pilih jadwal izin -> toggle durasi manual
        const selIzinJadwal = document.getElementById('izin-jadwal');
        if (selIzinJadwal) {
            selIzinJadwal.addEventListener('change', () => this.onPilihJadwalIzin());
        }
    },

    // ── Modal Catat Sesi ────────────────────────────────────────────────────
    async bukaModalSesi() {
        this.tampilkanModal('modal-sesi');
        this.sembunyikanError('sesi-error');
        const selJadwal = document.getElementById('sesi-jadwal');
        selJadwal.innerHTML = '<option value="">Memuat…</option>';

        try {
            const res = await Api.get('/api/mengajar/jadwal-sesi');
            this.jadwalSaya = (res.data && res.data.jadwal_saya) || [];
            this.kandidatPengganti = (res.data && res.data.kandidat_pengganti) || [];
        } catch (e) {
            UI.toast('error', 'Gagal memuat daftar jadwal.');
            this.jadwalSaya = [];
            this.kandidatPengganti = [];
        }

        let html = '<option value="">-- Pilih Jadwal --</option>';
        if (this.jadwalSaya.length > 0) {
            html += '<optgroup label="Jadwal Saya">';
            this.jadwalSaya.forEach((j) => {
                html += `<option value="${j.id}">${j.hari} ${String(j.jam_mulai).substring(0, 5)} — ${j.nama_kelas} (${j.kode_mapel})</option>`;
            });
            html += '</optgroup>';
        }
        if (this.kandidatPengganti.length > 0) {
            html += '<optgroup label="Menggantikan Guru Lain (mapel sama)">';
            this.kandidatPengganti.forEach((j) => {
                html += `<option value="${j.id}">${j.hari} ${String(j.jam_mulai).substring(0, 5)} — ${j.nama_kelas} (${j.kode_mapel}, ${j.nama_guru})</option>`;
            });
            html += '</optgroup>';
        }
        if (this.jadwalSaya.length === 0 && this.kandidatPengganti.length === 0) {
            html += '<option value="">Tidak ada jadwal tersedia</option>';
        }
        selJadwal.innerHTML = html;
    },

    async onPilihJadwal() {
        const id = parseInt(document.getElementById('sesi-jadwal').value, 10);
        const semua = this.jadwalSaya.concat(this.kandidatPengganti);
        const j = semua.find((x) => parseInt(x.id, 10) === id);
        const info = document.getElementById('sesi-jadwal-info');
        if (!j) {
            document.getElementById('sesi-jam-mulai').value = '';
            document.getElementById('sesi-jam-selesai').value = '';
            info.textContent = '';
            return;
        }

        document.getElementById('sesi-jam-mulai').value = String(j.jam_mulai).substring(0, 5);
        document.getElementById('sesi-jam-selesai').value = String(j.jam_selesai).substring(0, 5);
        info.textContent = j.guru_id
            ? `Guru: ${j.nama_guru || '-'} | Mapel: ${j.nama_mapel}`
            : `Mapel: ${j.nama_mapel}`;

        await this.muatSiswa(j.kelas_id, j.tahun_ajaran_id);
    },

    async muatSiswa(kelasId, taId) {
        const wrap = document.getElementById('sesi-siswa-list');
        const loading = document.getElementById('sesi-siswa-loading');
        wrap.innerHTML = '';
        wrap.style.display = 'none';
        loading.style.display = 'block';
        this.siswaCache = [];

        try {
            const res = await Api.get('/api/mengajar/siswa-kelas', {
                kelas_id: kelasId,
                tahun_ajaran_id: taId,
            });
            this.siswaCache = (res.data && res.data.siswa) || [];
        } catch (e) {
            loading.textContent = 'Gagal memuat daftar siswa.';
            UI.toast('error', 'Gagal memuat daftar siswa.');
            return;
        }

        if (this.siswaCache.length === 0) {
            loading.textContent = 'Tidak ada siswa aktif di kelas ini.';
            return;
        }

        loading.style.display = 'none';
        wrap.style.display = 'block';
        this.siswaCache.forEach((s, idx) => {
            const row = document.createElement('div');
            row.className = 'd-flex align-items-center gap-2 py-1 border-bottom';
            row.innerHTML = `
                <div class="flex-grow-1 text-truncate" style="min-width: 120px;">
                    ${this.escapeHtml(s.nama_lengkap)}
                    <small class="text-muted">(${this.escapeHtml(s.nis || '-')})</small>
                </div>
                <select class="form-select form-select-sm" style="width: 150px;"
                        data-status="${s.id}">
                    <option value="mengikuti" selected>✅ Mengikuti</option>
                    <option value="tidak_mengikuti">❌ Tidak Mengikuti</option>
                </select>
                <input type="text" class="form-control form-control-sm" style="width: 130px;"
                       placeholder="Ket." data-ket="${s.id}" disabled>
            `;
            wrap.appendChild(row);

            const sel = row.querySelector(`[data-status="${s.id}"]`);
            const ket = row.querySelector(`[data-ket="${s.id}"]`);
            sel.addEventListener('change', () => {
                ket.disabled = sel.value !== 'tidak_mengikuti';
            });
        });
    },

    async simpanSesi() {
        const jadwalId = parseInt(document.getElementById('sesi-jadwal').value, 10);
        const tanggal = document.getElementById('sesi-tanggal').value;
        if (!jadwalId || !tanggal) {
            this.tampilkanError('sesi-error', 'Jadwal dan tanggal wajib diisi.');
            return;
        }

        const hadir = this.siswaCache.map((s) => ({
            siswa_id: s.id,
            status: document.querySelector(`[data-status="${s.id}"]`).value,
            keterangan: document.querySelector(`[data-ket="${s.id}"]`).value || '',
        }));

        const btn = document.getElementById('btn-simpan-sesi');
        btn.disabled = true;
        btn.textContent = 'Menyimpan…';

        try {
            await Api.post('/api/mengajar/sesi', {
                jadwal_id: jadwalId,
                tanggal: tanggal,
                jam_mulai: document.getElementById('sesi-jam-mulai').value,
                jam_selesai: document.getElementById('sesi-jam-selesai').value,
                bab: document.getElementById('sesi-bab').value,
                sub_bab: document.getElementById('sesi-subbab').value,
                topik: document.getElementById('sesi-topik').value,
                ringkasan: document.getElementById('sesi-ringkasan').value,
                foto: this.fotoDataUrl,
                hadir: hadir,
                csrf_token: document.getElementById('sesi-csrf').value,
            });
            UI.toast('success', 'Sesi mengajar berhasil dicatat.');
            this.tutupKamera();
            this.tutupModal('modal-sesi');
            setTimeout(() => window.location.reload(), 800);
        } catch (e) {
            this.tampilkanError('sesi-error', (e && e.message) || 'Gagal menyimpan sesi.');
        } finally {
            btn.disabled = false;
            btn.textContent = '💾 Simpan Sesi';
        }
    },

    // ── Modal Izin ──────────────────────────────────────────────────────────
    async bukaModalIzin() {
        this.tampilkanModal('modal-izin');
        this.sembunyikanError('izin-error');
        const selJadwal = document.getElementById('izin-jadwal');
        selJadwal.innerHTML = '<option value="">-- Tanpa jadwal (durasi manual) --</option>';

        if (this.jadwalSaya.length === 0) {
            try {
                const res = await Api.get('/api/mengajar/jadwal-sesi');
                this.jadwalSaya = (res.data && res.data.jadwal_saya) || [];
            } catch (e) {
                // biarkan kosong — durasi manual tetap bisa
            }
        }
        this.jadwalSaya.forEach((j) => {
            const opt = document.createElement('option');
            opt.value = j.id;
            opt.textContent = `${j.hari} ${String(j.jam_mulai).substring(0, 5)} — ${j.nama_kelas} (${j.kode_mapel})`;
            selJadwal.appendChild(opt);
        });
    },

    onPilihJadwalIzin() {
        const id = parseInt(document.getElementById('izin-jadwal').value, 10);
        const wrap = document.getElementById('izin-durasi-wrap');
        wrap.style.display = id > 0 ? 'none' : 'block';
    },

    async simpanIzin() {
        const tanggal = document.getElementById('izin-tanggal').value;
        const tipe = document.getElementById('izin-tipe').value;
        const jadwalId = parseInt(document.getElementById('izin-jadwal').value, 10) || 0;
        if (!tanggal || !tipe) {
            this.tampilkanError('izin-error', 'Tanggal dan tipe wajib diisi.');
            return;
        }
        const durasi = parseInt(document.getElementById('izin-durasi').value, 10) || 0;
        if (jadwalId === 0 && durasi <= 0) {
            this.tampilkanError('izin-error', 'Isi durasi menit bila tidak memilih jadwal.');
            return;
        }

        const btn = document.getElementById('btn-simpan-izin');
        btn.disabled = true;
        btn.textContent = 'Menyimpan…';

        try {
            await Api.post('/api/mengajar/izin', {
                jadwal_id: jadwalId,
                tanggal: tanggal,
                tipe: tipe,
                durasi_menit: durasi,
                keterangan: document.getElementById('izin-keterangan').value,
                csrf_token: document.getElementById('izin-csrf').value,
            });
            UI.toast('success', 'Izin berhasil dicatat.');
            this.tutupModal('modal-izin');
            setTimeout(() => window.location.reload(), 800);
        } catch (e) {
            this.tampilkanError('izin-error', (e && e.message) || 'Gagal menyimpan izin.');
        } finally {
            btn.disabled = false;
            btn.textContent = '💾 Simpan';
        }
    },

    // ── Kamera web (getUserMedia) ───────────────────────────────────────────
    async bukaKamera() {
        const video = document.getElementById('sesi-kamera-video');
        const errEl = document.getElementById('sesi-kamera-error');
        errEl.style.display = 'none';

        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            errEl.textContent = 'Browser tidak mendukung kamera web (getUserMedia).';
            errEl.style.display = 'block';
            return;
        }

        try {
            this.stream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: 'environment', width: { ideal: 1280 } },
                audio: false,
            });
            video.srcObject = this.stream;
            video.style.display = 'block';
            document.getElementById('btn-ambil-foto').style.display = 'inline-block';
            document.getElementById('btn-tutup-kamera').style.display = 'inline-block';
            document.getElementById('btn-buka-kamera').style.display = 'none';
            document.getElementById('sesi-foto-preview').style.display = 'none';
        } catch (e) {
            errEl.textContent = 'Tidak dapat mengakses kamera: '
                + (e && e.message ? e.message : 'izin ditolak.')
                + ' Pastikan izin kamera diberikan dan halaman diakses via HTTPS.';
            errEl.style.display = 'block';
        }
    },

    ambilFoto() {
        const video = document.getElementById('sesi-kamera-video');
        const canvas = document.getElementById('sesi-kamera-canvas');
        if (!video.videoWidth) {
            UI.toast('error', 'Kamera belum siap.');
            return;
        }
        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;
        canvas.getContext('2d').drawImage(video, 0, 0);
        this.fotoDataUrl = canvas.toDataURL('image/jpeg', 0.85);

        const preview = document.getElementById('sesi-foto-preview');
        preview.src = this.fotoDataUrl;
        preview.style.display = 'block';
        this.tutupKamera();
        UI.toast('success', 'Foto diambil. Tekan Simpan Sesi untuk menyimpan.');
    },

    tutupKamera() {
        if (this.stream) {
            this.stream.getTracks().forEach((t) => t.stop());
            this.stream = null;
        }
        const video = document.getElementById('sesi-kamera-video');
        if (video) {
            video.srcObject = null;
            video.style.display = 'none';
        }
        const btnAmbil = document.getElementById('btn-ambil-foto');
        const btnTutup = document.getElementById('btn-tutup-kamera');
        const btnBuka = document.getElementById('btn-buka-kamera');
        if (btnAmbil) btnAmbil.style.display = 'none';
        if (btnTutup) btnTutup.style.display = 'none';
        if (btnBuka) btnBuka.style.display = 'inline-block';
    },

    // ── Helper ──────────────────────────────────────────────────────────────
    tampilkanModal(id) {
        const modal = document.getElementById(id);
        if (modal) modal.classList.add('active');
    },

    // Pesan validasi/error tampil DI PALING ATAS dialog (bukan toast)
    tampilkanError(elId, msg) {
        const el = document.getElementById(elId);
        if (!el) return;
        el.textContent = String(msg || '');
        el.style.display = 'block';
        const body = el.closest('.modal-body');
        if (body) body.scrollTop = 0;
        el.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    },

    sembunyikanError(elId) {
        const el = document.getElementById(elId);
        if (el) {
            el.textContent = '';
            el.style.display = 'none';
        }
    },

    tutupModal(id) {
        const modal = document.getElementById(id);
        if (modal) modal.classList.remove('active');
        if (id === 'modal-sesi') this.tutupKamera();
    },

    escapeHtml(s) {
        return String(s == null ? '' : s)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;');
    },
};

// Auto-init
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => MengajarModule.init());
} else {
    MengajarModule.init();
}

// Export
window.MengajarModule = MengajarModule;

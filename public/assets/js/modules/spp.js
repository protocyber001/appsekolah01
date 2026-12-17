/**
 * ═══════════════════════════════════════════════════════════════════════════
 * SppModule — JavaScript untuk Modul SPP
 * ═══════════════════════════════════════════════════════════════════════════
 * Features:
 * - Filter dan load SPP data
 * - Submit pembayaran SPP
 * - Handle upload bukti transfer
 * - Generate tagihan bulanan
 * ═══════════════════════════════════════════════════════════════════════════
 */

const SppModule = {
    // ── STATE ────────────────────────────────────────────────────────────────
    currentBulan: null,
    currentTahun: null,
    currentKelasId: null,
    currentTahunAjaranId: null,
    tunggakanData: [],
    filterBulanTunggakan: null,
    bayarTarget: null,

    // ── INITIALIZATION ───────────────────────────────────────────────────────
    init() {
        console.log('💰 SppModule: Initializing...');

        // Detect halaman mana yang aktif
        const app = document.getElementById('spp-app');
        const inputApp = document.querySelector('form[data-action*="/bayar"]');
        const generateApp = document.getElementById('form-generate-tagihan');

        if (app) {
            this.initIndexPage();
        } else if (inputApp) {
            this.initInputPage();
        } else if (generateApp) {
            this.initGeneratePage();
        }
    },

    // ── INDEX PAGE ───────────────────────────────────────────────────────────
    initIndexPage() {
        console.log('💰 SppModule: Index page init');

        // Kartu filter sudah dihapus — state diambil langsung dari tanggal
        // berjalan; API memakai Tahun Ajaran aktif bila id = 0
        const sekarang = new Date();
        this.currentBulan = sekarang.getMonth() + 1;
        this.currentTahun = sekarang.getFullYear();
        this.currentKelasId = 0;
        this.currentTahunAjaranId = 0;

        // Load initial data jika bukan halaman siswa
        const isSiswa = document.body.dataset.isSiswa === 'true';
        if (!isSiswa) {
            this.loadSpp();
            // Load riwayat SPP
            this.loadRiwayatSpp();
            // Load daftar tunggakan (Daftar SPP belum diterima)
            this.initTunggakan();
        } else {
            // Untuk siswa, tampilkan langsung
            this.renderTabelIndex();
        }
    },

    applyFilter() {
        // Dipertahankan untuk reload statistik + tunggakan
        // (state sudah diatur tanpa kartu filter)
        if (!this.currentBulan || !this.currentTahun) {
            return;
        }
        this.loadSpp();
        this.loadTunggakan();
    },

    async loadSpp() {
        console.log('💰 loadSpp called with:', { bulan: this.currentBulan, tahun: this.currentTahun, kelas: this.currentKelasId, tahunAjaran: this.currentTahunAjaranId });

        UI.toast('loading', 'Memuat data...');

        try {
            const params = {
                bulan: this.currentBulan,
                tahun: this.currentTahun,
                kelas_id: this.currentKelasId
            };

            if (this.currentTahunAjaranId > 0) {
                params.tahun_ajaran_id = this.currentTahunAjaranId;
            }

            const response = await Api.get('/api/spp', params);

            console.log('💰 API response:', response);

            if (response.success) {
                // Handle both response formats:
                // 1. Old format: response.data is array of spp
                // 2. New format: response.data is {spp: [...], statistik: {...}}
                let sppData = [];
                let statistik = null;

                if (Array.isArray(response.data)) {
                    // Old format: data is array directly
                    sppData = response.data;
                    statistik = null;
                } else if (response.data && typeof response.data === 'object') {
                    // New format: data is {spp: [...], statistik: {...}, ...}
                    sppData = response.data.spp || response.data;
                    statistik = response.data.statistik || null;
                }

                console.log('💰 Parsed sppData:', sppData, 'statistik:', statistik);

                this.renderTabelIndex(sppData);

                // Update statistik jika ada
                if (statistik) {
                    this.updateStatistik(statistik);
                }

                UI.hideToast();
            } else {
                UI.toast('error', response.message || 'Gagal memuat data');
            }
        } catch (error) {
            console.error('💰 Error loading SPP:', error);
            UI.toast('error', 'Gagal memuat data SPP');
        }
    },

    async loadRiwayatSpp() {
        console.log('💰 loadRiwayatSpp called');

        try {
            const response = await Api.get('/api/spp/riwayat', {});

            console.log('💰 Riwayat SPP response:', response);

            if (response.success && response.data) {
                this.renderRiwayatSpp(response.data);
            } else {
                console.log('💰 No riwayat data or failed');
            }
        } catch (error) {
            console.error('💰 Error loading riwayat SPP:', error);
        }
    },

    renderTabelIndex(data = null) {
        console.log('💰 renderTabelIndex called with data:', data);

        const tbody = document.getElementById('tbody-spp');
        if (!tbody) return;

        // Jika data kosong atau tidak disediakan
        if (!data || !Array.isArray(data) || data.length === 0) {
            tbody.innerHTML = '<tr><td colspan="9" class="text-center text-muted">Tidak ada data SPP</td></tr>';
            return;
        }

        let html = '';
        data.forEach((spp, idx) => {
            const statusClass = this.getStatusClass(spp.status);
            const statusBadge = `<span class="badge ${statusClass}">${this.getStatusLabel(spp.status)}</span>`;
            const bulanNama = this.getNamaBulan(spp.bulan);

            // Tombol aksi
            let akciBtnClass = 'btn-secondary';
            let aksiText = '❓';
            let aksiLink = '#';

            if (spp.status === 'belum') {
                akciBtnClass = 'btn-warning';
                aksiText = '💰 Bayar';
                aksiLink = `${App.BASE_URL}/spp/${spp.id}/bayar`;
            } else if (spp.status === 'lunas' || spp.status === 'terlambat') {
                akciBtnClass = 'btn-info';
                aksiText = '🧾 Bukti';
                aksiLink = `${App.BASE_URL}/spp/${spp.id}/bukti`;
            }

            html += `<tr>
                <td>${idx + 1}</td>
                <td>${Utils.escapeHtml(spp.nama_lengkap)}</td>
                <td>${Utils.escapeHtml(spp.nama_kelas || '-')}</td>
                <td>${bulanNama} ${spp.tahun}</td>
                <td class="text-end">Rp ${Number(spp.nominal).toLocaleString('id-ID')}</td>
                <td>${spp.tanggal_bayar ? this.formatDate(spp.tanggal_bayar) : '-'}</td>
                <td>${this.getMetodeLabel(spp.metode_bayar)}</td>
                <td class="text-center">${statusBadge}</td>
                <td class="text-center">
                    <a href="${aksiLink}" class="btn btn-sm btn-${akciBtnClass}">
                        ${aksiText}
                    </a>
                </td>
            </tr>`;
        });

        tbody.innerHTML = html;
    },

    getStatusClass(status) {
        return {
            'lunas': 'bg-success',
            'terlambat': 'bg-danger',
            'belum': 'bg-warning'
        }[status] || 'bg-secondary';
    },

    getStatusLabel(status) {
        return {
            'lunas': '✅ Lunas',
            'terlambat': '⚠️ Terlambat',
            'belum': '❌ Belum'
        }[status] || '-';
    },

    getMetodeLabel(metode) {
        return {
            'tunai': '💵 Tunai',
            'transfer': '🏦 Transfer'
        }[metode] || '-';
    },

    getNamaBulan(bulan) {
        const nama = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        return nama[bulan - 1] || '-';
    },

    formatDate(dateStr) {
        try {
            const date = new Date(dateStr + 'T00:00:00');
            return date.toLocaleDateString('id-ID');
        } catch (e) {
            return dateStr;
        }
    },

    // ── INPUT PAGE (Pembayaran) ──────────────────────────────────────────────
    initInputPage() {
        console.log('💰 SppModule: Input page init');

        const form = document.getElementById('form-spp');
        if (!form) return;

        // Toggle bukti upload section
        const metodeTunai = document.getElementById('metode-tunai');
        const metodeTransfer = document.getElementById('metode-transfer');
        const buktiSection = document.getElementById('bukti-upload-section');
        const alertTerlambat = document.getElementById('alert-terlambat');

        if (metodeTunai && metodeTransfer && buktiSection) {
            metodeTunai.addEventListener('change', () => buktiSection.classList.add('d-none'));
            metodeTransfer.addEventListener('change', () => buktiSection.classList.remove('d-none'));
        }

        // Check terlambat warning
        const tanggalInput = document.getElementById('tanggal-bayar');
        const checkTerlambat = () => {
            if (tanggalInput && alertTerlambat) {
                const hari = parseInt(tanggalInput.value.split('-')[2]);
                if (hari > 10) {
                    alertTerlambat.classList.remove('d-none');
                } else {
                    alertTerlambat.classList.add('d-none');
                }
            }
        };

        if (tanggalInput) {
            tanggalInput.addEventListener('change', checkTerlambat);
            checkTerlambat(); // Check on load
        }

        // Form submit
        if (form) {
            form.addEventListener('submit', (e) => {
                e.preventDefault();
                this.submitBayar(form);
            });
        }
    },

    async submitBayar(form) {
        console.log('💰 submitBayar called');

        try {
            UI.toast('loading', 'Menyimpan pembayaran...');

            const endpoint = form.getAttribute('data-action') || '/spp/bayar';
            const formData = new FormData(form);

            const response = await Api.postForm(endpoint, formData);

            if (response.success) {
                UI.toast('success', 'Pembayaran berhasil dicatat');
                setTimeout(() => {
                    window.location.href = App.BASE_URL + '/spp';
                }, 1500);
            } else {
                UI.toast('error', response.message || 'Gagal menyimpan pembayaran');
            }
        } catch (error) {
            console.error('Error submitting pembayaran:', error);
            UI.toast('error', 'Gagal menyimpan pembayaran');
        }
    },

    // ── GENERATE PAGE ────────────────────────────────────────────────────────
    initGeneratePage() {
        console.log('💰 SppModule: Generate page init');

        const form = document.getElementById('form-generate-tagihan');
        if (!form) return;

        form.addEventListener('submit', (e) => {
            e.preventDefault();
            this.submitGenerate(form);
        });

        // Alert "sudah di-generate" hilang begitu input diubah,
        // tidak menunggu submit berikutnya
        const alertInfo = document.getElementById('alert-sudah-generate');
        if (alertInfo) {
            form.addEventListener('input', () => alertInfo.classList.add('d-none'));
            form.addEventListener('change', () => alertInfo.classList.add('d-none'));
        }

        // Muat daftar hasil generate via AJAX (halaman tidak pernah ditinggalkan)
        this.loadDaftarGenerate();
    },

    async loadDaftarGenerate() {
        const tbody = document.getElementById('tbody-daftar-generate');
        if (!tbody) return;

        try {
            const response = await Api.get('/api/spp/daftar-generate', {});
            if (response.success) {
                this.renderDaftarGenerate(response.data || []);
            } else {
                UI.toast('error', response.message || 'Gagal memuat daftar generate');
            }
        } catch (error) {
            console.error('Gagal memuat daftar generate:', error);
            tbody.innerHTML = '<tr><td colspan="11" class="text-center text-danger">'
                + 'Gagal memuat daftar generate</td></tr>';
        }
    },

    renderDaftarGenerate(data) {
        const tbody = document.getElementById('tbody-daftar-generate');
        if (!tbody) return;

        if (!data || data.length === 0) {
            tbody.innerHTML = '<tr><td colspan="11" class="text-center text-muted">'
                + 'Belum ada tagihan yang di-generate.</td></tr>';
            return;
        }

        tbody.innerHTML = data.map((dg) => {
            const ts = dg.waktu_generate ? Date.parse(dg.waktu_generate.replace(' ', 'T')) : NaN;
            const waktu = isNaN(ts) ? '-'
                : new Date(ts).toLocaleString('id-ID', {
                    day: '2-digit', month: '2-digit', year: 'numeric',
                    hour: '2-digit', minute: '2-digit'
                });
            const taNama = `${dg.tahun_ajaran_nama || '-'} — Semester ${dg.semester || '-'}`;
            const link = `${App.BASE_URL}/spp?bulan=${dg.bulan}&tahun=${dg.tahun}`
                + `&tahun_ajaran_id=${dg.tahun_ajaran_id}`;
            return `<tr>
                <td>${this.getNamaBulan(dg.bulan)}</td>
                <td>${dg.tahun}</td>
                <td>${taNama}</td>
                <td class="text-center"><strong>${dg.total_tagihan}</strong></td>
                <td class="text-end">Rp ${this.formatNumber(dg.nominal_per_siswa)}</td>
                <td class="text-end">Rp ${this.formatNumber(dg.total_nominal)}</td>
                <td class="text-center"><span class="badge bg-success">${dg.lunas}</span></td>
                <td class="text-center"><span class="badge bg-warning text-dark">${dg.belum}</span></td>
                <td class="text-end">Rp ${this.formatNumber(dg.tunggakan)}</td>
                <td>${waktu}</td>
                <td>
                    <a href="${link}" class="btn btn-sm btn-outline-primary">👁 Lihat</a>
                </td>
            </tr>`;
        }).join('');
    },

    async submitGenerate(form) {
        console.log('💰 submitGenerate called');

        const bulan = parseInt(form.querySelector('select[name="bulan"]').value);
        const tahun = parseInt(form.querySelector('input[name="tahun"]').value);

        const bulanNama = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 
                          'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'][bulan];

        if (!confirm(`Generate tagihan SPP untuk bulan ${bulanNama} ${tahun}?`)) {
            return;
        }

        const btn = form.querySelector('#btn-generate');
        if (btn) btn.disabled = true;

        // Sembunyikan alert lama — hanya tampil lagi bila memang diperlukan
        const alertEl = document.getElementById('alert-sudah-generate');
        if (alertEl) alertEl.classList.add('d-none');

        try {
            UI.toast('loading', 'Generate tagihan...');

            const endpoint = form.getAttribute('data-action') || '/spp/generate';
            const formData = new FormData(form);

            const response = await Api.postForm(endpoint, formData);

            if (response.success) {
                UI.toast('success', response.message || 'Tagihan berhasil di-generate');
                // Tetap di halaman ini — cukup refresh daftar hasil generate
                this.loadDaftarGenerate();
            } else {
                UI.toast('error', response.message || 'Gagal generate tagihan');
                // Tampilkan info HANYA bila tagihan bulan itu sudah pernah di-generate
                const pesan = (response.message || '').toLowerCase();
                if (pesan.includes('sudah') && alertEl) {
                    alertEl.classList.remove('d-none');
                }
            }
        } catch (error) {
            console.error('Error generating tagihan:', error);
            UI.toast('error', 'Gagal generate tagihan');
        } finally {
            if (btn) btn.disabled = false;
        }
    },

    /**
     * Render riwayat SPP per tahun ajaran
     */
    renderRiwayatSpp(riwayatData) {
        console.log('💰 renderRiwayatSpp called with:', riwayatData);

        const tbody = document.getElementById('tbody-riwayat-spp');
        if (!tbody) return;

        if (!riwayatData || riwayatData.length === 0) {
            tbody.innerHTML = '<tr><td colspan="8" class="text-center text-muted">Tidak ada data</td></tr>';
            return;
        }

        const rows = riwayatData.map((item, idx) => {
            const totalSiswa = parseInt(item.total_siswa || 0);
            const totalTagihan = parseInt(item.total_tagihan || 0);
            const totalBayar = parseInt(item.total_bayar || 0);
            const tunggakan = parseInt(item.tunggakan || 0);
            const jumlahLunas = parseInt(item.jumlah_lunas || 0);
            const jumlahBelum = parseInt(item.jumlah_belum || 0);
            const persentaseKepatuhan = totalSiswa > 0 ? Math.round((jumlahLunas / totalSiswa) * 100) : 0;

            const tahunAjaranName = `${item.tahun} - Semester ${item.semester}${item.is_active ? ' (Aktif)' : ''}`;
            const statusBadge = item.is_active ? '<span class="badge bg-success">Aktif</span>' : '';

            return `
                <tr>
                    <td>${tahunAjaranName} ${statusBadge}</td>
                    <td class="text-center"><strong>${totalSiswa}</strong></td>
                    <td class="text-end">Rp ${this.formatNumber(totalTagihan)}</td>
                    <td class="text-end" style="color: green;"><strong>Rp ${this.formatNumber(totalBayar)}</strong></td>
                    <td class="text-end" style="color: red;"><strong>Rp ${this.formatNumber(tunggakan)}</strong></td>
                    <td class="text-center"><span class="badge bg-success">${jumlahLunas}</span></td>
                    <td class="text-center"><span class="badge bg-danger">${jumlahBelum}</span></td>
                    <td class="text-center"><strong>${persentaseKepatuhan}%</strong></td>
                </tr>
            `;
        }).join('');

        tbody.innerHTML = rows;
    },

    /**
     * Update statistik cards
     */
    updateStatistik(statistik) {
        console.log('💰 updateStatistik called with:', statistik);

        // Guard: jika statistik undefined atau null, return saja
        if (!statistik || typeof statistik !== 'object') {
            console.log('💰 updateStatistik: statistik is empty, skipping');
            return;
        }

        const pemasukan = Number(statistik.total_pemasukan_bulan_ini || 0);
        const pemasukanHariIni = Number(statistik.total_pemasukan_hari_ini || 0);
        const pemasukanMingguIni = Number(statistik.total_pemasukan_minggu_ini || 0);
        const totalTagihan = statistik.total_tagihan_bulan_ini || 0;
        const jumlahLunas = statistik.total_lunas_bulan_ini || 0;
        const jumlahBelum = statistik.total_belum_bulan_ini || 0;
        const tunggakan = Number(statistik.total_tunggakan || 0);
        const persentaseKepatuhan = totalTagihan > 0 ? Math.round((jumlahLunas / totalTagihan) * 100) : 0;

        const elPemasukan = document.getElementById('stat-pemasukan');
        const elPemasukanHariIni = document.getElementById('stat-pemasukan-hari-ini');
        const elPemasukanMingguIni = document.getElementById('stat-pemasukan-minggu-ini');
        const elTunggakan = document.getElementById('stat-tunggakan');
        const elPersentase = document.getElementById('stat-persentase');

        const elLunas = document.getElementById('stat-lunas');
        const elBelum = document.getElementById('stat-belum');

        if (elPemasukan) elPemasukan.textContent = 'Rp ' + this.formatNumber(pemasukan);
        if (elPemasukanHariIni) elPemasukanHariIni.textContent = 'Rp ' + this.formatNumber(pemasukanHariIni);
        if (elPemasukanMingguIni) elPemasukanMingguIni.textContent = 'Rp ' + this.formatNumber(pemasukanMingguIni);
        if (elLunas) elLunas.textContent = jumlahLunas;
        if (elBelum) elBelum.textContent = jumlahBelum;
        if (elPersentase) elPersentase.textContent = persentaseKepatuhan + '%';

        // Tagihan belum dibayar bulan ini (tagihan = harus dibayar bulan ini)
        if (elTunggakan) {
            const tagihanBelum = Number(statistik.total_tagihan_belum ?? statistik.total_tunggakan ?? 0);
            elTunggakan.textContent = 'Rp ' + this.formatNumber(tagihanBelum);
        }

        // Total tagihan = sisa tagihan yang masih belum dibayar
        // (semua bulan, TA aktif) — berkurang seiring transaksi
        const elTotalTagihan = document.getElementById('stat-total-tagihan');
        if (elTotalTagihan) {
            const sisaAll = statistik.total_belum_all
                ?? statistik.total_tagihan_bulan_ini
                ?? totalTagihan;
            elTotalTagihan.textContent = sisaAll;
        }

        // Total tunggakan = tagihan bulan-bulan lewat yang belum dibayar
        const elTunggakanAll = document.getElementById('stat-tunggakan-all');
        if (elTunggakanAll) {
            const tunggakanAll = Number(statistik.total_tunggakan_all || 0);
            elTunggakanAll.textContent = 'Rp ' + this.formatNumber(tunggakanAll);
        }

        // % Kepatuhan Bayar = se-TAHUN AJARAN (konsisten dengan kartu Total Tagihan)
        if (elPersentase) {
            let persen;
            if (statistik.total_lunas_all !== undefined
                && statistik.total_tagihan_all !== undefined) {
                persen = statistik.total_tagihan_all > 0
                    ? Math.round((statistik.total_lunas_all / statistik.total_tagihan_all) * 100)
                    : 0;
            } else {
                persen = persentaseKepatuhan;
            }
            elPersentase.textContent = persen + '%';
        }
    },

    // ─── DAFTAR SPP BELUM DITERIMA (TUNGGAKAN) ───

    initTunggakan() {
        const selectKelas = document.getElementById('filter-tunggakan-kelas');
        const inputNama = document.getElementById('filter-tunggakan-nama');
        if (selectKelas) {
            selectKelas.addEventListener('change', () => this.loadTunggakan());
        }
        if (inputNama) {
            inputNama.addEventListener('input', () => this.renderTunggakan());
        }

        // Klik bulan pada kartu rekap -> filter tabel penunggak bulan itu
        // (klik bulan yang aktif lagi untuk menampilkan semua)
        const rekapEl = document.getElementById('rekap-bulan-tunggakan');
        if (rekapEl) {
            rekapEl.addEventListener('click', (ev) => {
                const btn = ev.target.closest('.badge-rekap-bulan');
                if (!btn) return;
                const tahun = parseInt(btn.dataset.tahun, 10);
                const bulan = parseInt(btn.dataset.bulan, 10);
                if (this.filterBulanTunggakan
                    && this.filterBulanTunggakan.tahun === tahun
                    && this.filterBulanTunggakan.bulan === bulan) {
                    this.filterBulanTunggakan = null;
                } else {
                    this.filterBulanTunggakan = { tahun, bulan };
                }
                this.renderTunggakan();
            });
        }

        // Event modal (delegasi karena isi dialog dirender dinamis)
        const elSemua = document.getElementById('bt-semua');
        if (elSemua) {
            elSemua.addEventListener('change', () => {
                document.querySelectorAll('#bt-daftar-bulan input[type=checkbox]')
                    .forEach((cb) => { cb.checked = elSemua.checked; });
                this.updateTotalDialog();
            });
        }

        const daftar = document.getElementById('bt-daftar-bulan');
        if (daftar) {
            daftar.addEventListener('change', (ev) => {
                if (ev.target && ev.target.type === 'checkbox') {
                    this.updateTotalDialog();
                }
            });
        }

        const btnSimpan = document.getElementById('btn-bt-simpan');
        if (btnSimpan) {
            btnSimpan.addEventListener('click', () => this.simpanBayarTunggakan());
        }

        this.loadTunggakan();
    },

    async loadTunggakan() {
        const tbody = document.getElementById('tbody-tunggakan');
        if (!tbody) return;

        try {
            const params = {};
            if (this.currentTahunAjaranId > 0) {
                params.tahun_ajaran_id = this.currentTahunAjaranId;
            }
            const kelasEl = document.getElementById('filter-tunggakan-kelas');
            if (kelasEl && kelasEl.value) {
                params.kelas_id = parseInt(kelasEl.value);
            }

            const response = await Api.get('/api/spp/tunggakan', params);
            if (response.success) {
                this.tunggakanData = response.data || [];
            } else {
                this.tunggakanData = [];
                UI.toast('error', response.message || 'Gagal memuat tunggakan');
            }
        } catch (error) {
            console.error('Gagal memuat tunggakan:', error);
            this.tunggakanData = [];
            UI.toast('error', 'Gagal memuat daftar tunggakan');
        }

        this.renderTunggakan();
    },

    // Rekap bulan-bulan yang masih memiliki tunggakan (bulan lewat,
    // bukan bulan aktif). Dihitung dari tunggakanData sehingga ikut
    // filter kelas dan otomatis diperbarui setelah pembayaran.
    renderRekapBulanTunggakan() {
        const container = document.getElementById('rekap-bulan-tunggakan');
        if (!container) return;

        const rekap = {};
        this.tunggakanData.forEach((row) => {
            (row.tunggakan || []).forEach((b) => {
                const key = b.tahun + '-' + b.bulan;
                if (!rekap[key]) {
                    rekap[key] = { tahun: b.tahun, bulan: b.bulan, total: 0, siswa: 0 };
                }
                rekap[key].total += Number(b.nominal || 0);
                rekap[key].siswa += 1;
            });
        });

        const daftar = Object.values(rekap).sort((a, b) =>
            (a.tahun - b.tahun) || (a.bulan - b.bulan));

        if (daftar.length === 0) {
            container.innerHTML = '<span class="text-muted">'
                + 'Tidak ada tunggakan \u2014 semua SPP bulan lewat sudah diterima \ud83c\udf89'
                + '</span>';
            return;
        }

        const fb = this.filterBulanTunggakan;
        container.innerHTML = daftar.map((r) => {
            const aktif = fb && fb.tahun === r.tahun && fb.bulan === r.bulan;
            const kelas = aktif ? 'btn btn-sm btn-primary' : 'btn btn-sm btn-outline-danger';
            return '<button type="button" class="' + kelas + ' badge-rekap-bulan"'
                + ' data-tahun="' + r.tahun + '" data-bulan="' + r.bulan + '"'
                + ' title="' + (aktif ? 'Klik lagi untuk menampilkan semua'
                    : 'Tampilkan penunggak bulan ini') + '">'
                + this.getNamaBulan(r.bulan) + ' ' + r.tahun
                + ' \u2014 Rp ' + this.formatNumber(r.total)
                + ' \u2014 ' + r.siswa + ' siswa'
                + '</button>';
        }).join('');
    },

    renderTunggakan() {
        const tbody = document.getElementById('tbody-tunggakan');
        if (!tbody) return;

        this.renderRekapBulanTunggakan();

        const inputNama = document.getElementById('filter-tunggakan-nama');
        const cari = (inputNama?.value || '').trim().toLowerCase();
        const fb = this.filterBulanTunggakan;

        // Isi autosuggestion nama (datalist) dari seluruh data
        const datalist = document.getElementById('daftar-nama-siswa');
        if (datalist) {
            datalist.innerHTML = this.tunggakanData
                .map((row) => `<option value="${row.nama.replace(/"/g, '&quot;')}"></option>`)
                .join('');
        }

        const data = this.tunggakanData.filter((row) => {
            if (cari && !row.nama.toLowerCase().includes(cari)) {
                return false;
            }
            if (fb && !(row.tunggakan || []).some((b) =>
                b.tahun === fb.tahun && b.bulan === fb.bulan)) {
                return false;
            }
            return true;
        });

        if (data.length === 0) {
            tbody.innerHTML = '<tr><td colspan="8" class="text-center text-muted">'
                + (this.tunggakanData.length === 0
                    ? 'Tidak ada tunggakan — semua SPP sudah diterima 🎉'
                    : (fb
                        ? 'Tidak ada penunggak pada bulan '
                            + this.getNamaBulan(fb.bulan) + ' ' + fb.tahun
                        : 'Tidak ada nama yang cocok'))
                + '</td></tr>';
            return;
        }

        tbody.innerHTML = data.map((row, idx) => {
            const ketTunggakan = (row.tunggakan || [])
                .map((b) => `${this.getNamaBulan(b.bulan)} ${b.tahun}`)
                .join(', ');
            const ketTagihan = (row.tagihan || [])
                .map((b) => `${this.getNamaBulan(b.bulan)} ${b.tahun}`)
                .join(', ');
            const keterangan = [
                ketTunggakan ? 'Tunggakan: ' + ketTunggakan : '',
                ketTagihan ? 'Tagihan bulan ini: ' + ketTagihan : ''
            ].filter(Boolean).join('<br>');
            const total = Number(row.total_tunggakan || 0) + Number(row.total_tagihan || 0);
            return `<tr>
                <td>${idx + 1}</td>
                <td><strong>${row.nama}</strong></td>
                <td>${row.kelas || '-'}</td>
                <td class="text-end" style="color: red;">${row.total_tunggakan ? '<strong>Rp ' + this.formatNumber(row.total_tunggakan) + '</strong>' : '-'}</td>
                <td class="text-end" style="color: darkorange;">${row.total_tagihan ? '<strong>Rp ' + this.formatNumber(row.total_tagihan) + '</strong>' : '-'}</td>
                <td class="text-end"><strong>Rp ${this.formatNumber(total)}</strong></td>
                <td>${keterangan || '-'}</td>
                <td class="text-center">
                    <button type="button" class="btn btn-sm btn-warning"
                            data-bayar-sid="${row.siswa_id}">
                        💵 Bayar
                    </button>
                </td>
            </tr>`;
        }).join('');

        tbody.querySelectorAll('button[data-bayar-sid]').forEach((btn) => {
            btn.addEventListener('click', () =>
                this.bukaDialogBayar(parseInt(btn.dataset.bayarSid)));
        });
    },

    bukaDialogBayar(siswaId) {
        // Cari berdasarkan siswa_id — aman saat filter nama/kelas aktif
        const row = this.tunggakanData.find((r) => r.siswa_id === siswaId);
        if (!row) return;

        this.bayarTarget = row;
        const modalEl = document.getElementById('modal-bayar-tunggakan');
        if (!modalEl) return;

        document.getElementById('bt-nama').textContent = row.nama;
        document.getElementById('bt-kelas').textContent = row.kelas || '-';

        const daftar = document.getElementById('bt-daftar-bulan');
        const tunggakan = row.tunggakan || [];
        const tagihan = row.tagihan || [];
        const totalBulan = tunggakan.length + tagihan.length;
        // Jika jumlah bulan lebih dari 10, tampilkan dalam 2 kolom
        const pakaiKolom = totalBulan > 10;
        const buatCb = (item, grp, i) => {
            const idCb = `bt-cb-${grp}-${i}`;
            const kelasWrap = pakaiKolom ? 'form-check col-md-6' : 'form-check';
            return `<div class="${kelasWrap}">
                <input class="form-check-input bt-cb-bulan" type="checkbox" id="${idCb}"
                       data-grp="${grp}" data-idx="${i}" checked>
                <label class="form-check-label" for="${idCb}">
                    Bayar ${this.getNamaBulan(item.bulan)} ${item.tahun}
                    — Rp ${this.formatNumber(item.nominal)}
                </label>
            </div>`;
        };

        let html = '';
        if (tunggakan.length > 0) {
            html += '<div class="fw-bold mb-1">🕐 Tunggakan (bulan lewat)</div>';
            html += pakaiKolom ? '<div class="row">' : '';
            html += tunggakan.map((b, i) => buatCb(b, 't', i)).join('');
            html += pakaiKolom ? '</div>' : '';
        }
        if (tagihan.length > 0) {
            html += '<div class="fw-bold mt-2 mb-1">📅 Tagihan bulan ini</div>';
            html += pakaiKolom ? '<div class="row">' : '';
            html += tagihan.map((b, i) => buatCb(b, 'g', i)).join('');
            html += pakaiKolom ? '</div>' : '';
        }
        daftar.innerHTML = html;

        document.getElementById('bt-semua').checked = true;
        document.getElementById('bt-tanggal').value = new Date().toISOString().slice(0, 10);
        this.updateTotalDialog();

        // Pindahkan modal ke <body> agar bebas dari konteks induk (overflow, zoom)
        if (modalEl.parentElement !== document.body) {
            document.body.appendChild(modalEl);
        }

        // Hapus backdrop lama yang menempel — mencegah background ganda
        document.querySelectorAll('.modal-backdrop').forEach((el) => el.remove());

        bootstrap.Modal.getOrCreateInstance(modalEl).show();

        // Saat zoom global aktif (body di-zoom), backdrop ikut ter-zoom dan
        // jadi tidak memenuhi layar — kembalikan ke 1:1 ukuran layar
        const bodyZoom = parseFloat(document.body.style.zoom);
        if (bodyZoom && bodyZoom !== 1) {
            const kebalikan = String(1 / bodyZoom);
            modalEl.style.zoom = kebalikan;
            document.querySelectorAll('.modal-backdrop').forEach((el) => {
                el.style.zoom = kebalikan;
            });
        } else {
            modalEl.style.zoom = '';
        }
    },

    ambilItemDialog(cb) {
        const grp = cb.dataset.grp;
        const idx = parseInt(cb.dataset.idx);
        if (grp === 't') {
            return this.bayarTarget?.tunggakan?.[idx];
        }
        return this.bayarTarget?.tagihan?.[idx];
    },

    updateTotalDialog() {
        const total = this.pilihIdsDialog()
            .reduce((acc, id) => {
                const item = (this.bayarTarget?.tunggakan || [])
                    .concat(this.bayarTarget?.tagihan || [])
                    .find((b) => b.id === id);
                return acc + (item ? item.nominal : 0);
            }, 0);
        const elTotal = document.getElementById('bt-total');
        if (elTotal) elTotal.textContent = 'Rp ' + this.formatNumber(total);
    },

    pilihIdsDialog() {
        const ids = [];
        document.querySelectorAll('#bt-daftar-bulan input[type=checkbox]:checked')
            .forEach((cb) => {
                const item = this.ambilItemDialog(cb);
                if (item) ids.push(item.id);
            });
        return ids;
    },

    async simpanBayarTunggakan() {
        if (!this.bayarTarget) return;

        const ids = this.pilihIdsDialog();
        if (ids.length === 0) {
            UI.toast('warning', 'Pilih minimal satu bulan untuk dibayar');
            return;
        }

        const tanggal = document.getElementById('bt-tanggal')?.value || '';
        const metode = document.getElementById('bt-metode')?.value || 'tunai';
        if (!tanggal) {
            UI.toast('warning', 'Tanggal bayar harus diisi');
            return;
        }

        const btn = document.getElementById('btn-bt-simpan');
        if (btn) btn.disabled = true;

        try {
            const response = await Api.post('/spp/bayar-tunggakan', {
                ids: ids,
                tanggal_bayar: tanggal,
                metode_bayar: metode
            });

            if (response.success) {
                UI.toast('success', response.message || 'Pembayaran berhasil dicatat');
                const modalEl = document.getElementById('modal-bayar-tunggakan');
                if (modalEl) {
                    bootstrap.Modal.getInstance(modalEl)?.hide();
                }
                // Muat ulang daftar tunggakan + statistik
                this.loadTunggakan();
                this.loadSpp();
            } else {
                UI.toast('error', response.message || 'Gagal mencatat pembayaran');
            }
        } catch (error) {
            console.error('Gagal simpan pembayaran tunggakan:', error);
            UI.toast('error', 'Gagal mencatat pembayaran');
        } finally {
            if (btn) btn.disabled = false;
        }
    },

    /**
     * Format number as currency
     */
    formatNumber(num) {
        return new Intl.NumberFormat('id-ID').format(num);
    }
};

// Auto init ketika DOM ready
document.addEventListener('DOMContentLoaded', () => {
    SppModule.init();
});

window.SppModule = SppModule;

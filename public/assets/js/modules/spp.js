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

        const btnFilter = document.getElementById('btn-filter-spp');
        if (btnFilter) {
            btnFilter.addEventListener('click', () => this.applyFilter());
        }

        // Event listener untuk filter tahun ajaran
        const filterTahunAjaran = document.getElementById('filter-tahun-ajaran');
        if (filterTahunAjaran) {
            filterTahunAjaran.addEventListener('change', () => this.applyFilter());
        }

        // Load initial data jika bukan halaman siswa
        const isSiswa = document.body.dataset.isSiswa === 'true';
        if (!isSiswa) {
            const bulanEl = document.getElementById('filter-bulan');
            const tahunEl = document.getElementById('filter-tahun');
            const tahunAjaranEl = document.getElementById('filter-tahun-ajaran');
            if (bulanEl && tahunEl) {
                this.currentBulan = parseInt(bulanEl.value);
                this.currentTahun = parseInt(tahunEl.value);
                this.currentTahunAjaranId = tahunAjaranEl ? parseInt(tahunAjaranEl.value || 0) : 0;
                // Load data immediately
                this.loadSpp();
                // Load riwayat SPP
                this.loadRiwayatSpp();
            }
        } else {
            // Untuk siswa, tampilkan langsung
            this.renderTabelIndex();
        }
    },

    applyFilter() {
        console.log('💰 applyFilter called');

        const bulanEl = document.getElementById('filter-bulan');
        const tahunEl = document.getElementById('filter-tahun');
        const kelasEl = document.getElementById('filter-kelas');
        const tahunAjaranEl = document.getElementById('filter-tahun-ajaran');

        this.currentBulan = parseInt(bulanEl?.value || 0);
        this.currentTahun = parseInt(tahunEl?.value || 0);
        this.currentKelasId = parseInt(kelasEl?.value || 0);
        this.currentTahunAjaranId = parseInt(tahunAjaranEl?.value || 0);

        if (!this.currentBulan || !this.currentTahun) {
            UI.toast('warning', 'Pilih bulan dan tahun terlebih dahulu');
            return;
        }

        this.loadSpp();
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

        try {
            UI.toast('loading', 'Generate tagihan...');

            const endpoint = form.getAttribute('data-action') || '/spp/generate';
            const formData = new FormData(form);

            const response = await Api.postForm(endpoint, formData);

            if (response.success) {
                UI.toast('success', response.message || 'Tagihan berhasil di-generate');
                setTimeout(() => {
                    window.location.href = App.BASE_URL + '/spp';
                }, 1500);
            } else {
                UI.toast('error', response.message || 'Gagal generate tagihan');
            }
        } catch (error) {
            console.error('Error generating tagihan:', error);
            UI.toast('error', 'Gagal generate tagihan');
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

        const pemasukan = parseInt(statistik.total_pemasukan_bulan_ini || 0);
        const pemasukanHariIni = parseInt(statistik.total_pemasukan_hari_ini || 0);
        const pemasukanMingguIni = parseInt(statistik.total_pemasukan_minggu_ini || 0);
        const totalTagihan = statistik.total_tagihan_bulan_ini || 0;
        const jumlahLunas = statistik.total_lunas_bulan_ini || 0;
        const jumlahBelum = statistik.total_belum_bulan_ini || 0;
        const tunggakan = parseInt(statistik.total_tunggakan || 0);
        const persentaseKepatuhan = totalTagihan > 0 ? Math.round((jumlahLunas / totalTagihan) * 100) : 0;

        const elPemasukan = document.getElementById('stat-pemasukan');
        const elPemasukanHariIni = document.getElementById('stat-pemasukan-hari-ini');
        const elPemasukanMingguIni = document.getElementById('stat-pemasukan-minggu-ini');
        const elTunggakan = document.getElementById('stat-tunggakan');
        const elPersentase = document.getElementById('stat-persentase');

        if (elPemasukan) elPemasukan.textContent = 'Rp ' + this.formatNumber(pemasukan);
        if (elPemasukanHariIni) elPemasukanHariIni.textContent = 'Rp ' + this.formatNumber(pemasukanHariIni);
        if (elPemasukanMingguIni) elPemasukanMingguIni.textContent = 'Rp ' + this.formatNumber(pemasukanMingguIni);
        if (elTunggakan) elTunggakan.textContent = 'Rp ' + this.formatNumber(tunggakan);
        if (elPersentase) elPersentase.textContent = persentaseKepatuhan + '%';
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

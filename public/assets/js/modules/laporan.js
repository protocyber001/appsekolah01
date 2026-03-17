/**
 * ═══════════════════════════════════════════════════════════════════════════
 * LaporanModule — JavaScript module untuk halaman laporan
 * ═══════════════════════════════════════════════════════════════════════════
 * Fitur:
 * - Tab switching dengan persisten state (sessionStorage)
 * - Dynamic siswa loading saat filter kelas berubah (AJAX)
 * - Highlight nilai dan kehadiran dengan warna
 * - Export button handling (print, pdf, excel, csv)
 * ═══════════════════════════════════════════════════════════════════════════
 */

const LaporanModule = {
    /**
     * Inisialisasi module — dipanggil saat DOM ready
     */
    init() {
        console.log('🚀 LaporanModule initialized');
        this.initTabs();
        this.initFilterAjax();
        this.highlightNilai();
        this.highlightKehadiran();
        this.initExportButtons();
    },

    /**
     * Inisialisasi tab switching dengan sessionStorage
     */
    initTabs() {
        const tabButtons = document.querySelectorAll('.tab-btn');
        const tabContents = document.querySelectorAll('.tab-content');
        const pagePathKey = 'laporan_tab_' + window.location.pathname;

        // Restore previous tab state
        const savedTab = sessionStorage.getItem(pagePathKey);
        if (savedTab && document.getElementById('tab-' + savedTab)) {
            this.switchTab(savedTab);
        }

        // Attach click listeners
        tabButtons.forEach(btn => {
            btn.addEventListener('click', () => {
                const targetTab = btn.dataset.target;
                this.switchTab(targetTab);
                sessionStorage.setItem(pagePathKey, targetTab);
            });
        });
    },

    /**
     * Pindah ke tab tertentu
     * 
     * @param {string} targetTab
     */
    switchTab(targetTab) {
        // Hapus active dari semua button
        document.querySelectorAll('.tab-btn').forEach(btn => {
            btn.classList.remove('active');
        });

        // Sembunyikan semua tab content
        document.querySelectorAll('.tab-content').forEach(content => {
            content.classList.remove('active');
        });

        // Aktifkan yang dipilih
        const btn = document.querySelector(`#tab-${targetTab}`);
        const content = document.querySelector(`#content-${targetTab}`);

        if (btn) btn.classList.add('active');
        if (content) {
            content.classList.add('active');
            content.style.display = 'block';
        }
    },

    /**
     * Inisialisasi filter AJAX — load siswa saat kelas berubah
     */
    initFilterAjax() {
        const kelasSelect = document.querySelector('select[name="kelas_id"]');
        if (!kelasSelect) return;

        kelasSelect.addEventListener('change', () => {
            const kelasId = parseInt(kelasSelect.value);
            if (kelasId > 0) {
                this.loadSiswaByKelas(kelasId);
            }
        });
    },

    /**
     * Load siswa per kelas via AJAX
     * 
     * @param {number} kelasId
     */
    async loadSiswaByKelas(kelasId) {
        try {
            console.log('📝 Loading siswa for kelas:', kelasId);

            const res = await Api.get(App.BASE_URL + '/api/laporan/siswa-by-kelas?kelas_id=' + kelasId);

            if (!res.success) {
                UI.toast('Gagal memuat data siswa', 'error');
                return;
            }

            const siswaSelect = document.querySelector('select[name="siswa_id"]');
            if (!siswaSelect) return;

            // Reset options
            siswaSelect.innerHTML = '<option value="">— Semua Siswa —</option>';

            // Add options from API response
            res.data.forEach(siswa => {
                const option = document.createElement('option');
                option.value = siswa.id;
                option.textContent = `${siswa.nis} - ${siswa.nama_lengkap}`;
                siswaSelect.appendChild(option);
            });

            console.log('✅ Loaded', res.data.length, 'siswa');
        } catch (error) {
            console.error('❌ Error loading siswa:', error);
            UI.toast('Error loading siswa data', 'error');
        }
    },

    /**
     * Highlight nilai dengan warna (hijau/kuning/merah)
     * >= 85 → hijau
     * 70-84 → kuning
     * < 70 → merah
     */
    highlightNilai() {
        document.querySelectorAll('td.nilai-cell').forEach(cell => {
            const nilai = parseFloat(cell.textContent);

            if (isNaN(nilai) || nilai === 0) return;

            if (nilai >= 85) {
                cell.classList.add('text-success');
            } else if (nilai >= 70) {
                cell.classList.add('text-warning');
            } else {
                cell.classList.add('text-danger');
            }
        });
    },

    /**
     * Highlight kehadiran < 75% dengan merah bold
     */
    highlightKehadiran() {
        document.querySelectorAll('td.persen-kehadiran').forEach(cell => {
            const persen = parseFloat(cell.textContent);

            if (isNaN(persen) || persen >= 75) return;

            cell.classList.add('text-danger');
            cell.style.fontWeight = 'bold';
        });
    },

    /**
     * Inisialisasi tombol export (PDF, Excel, CSV, Print)
     */
    initExportButtons() {
        document.querySelectorAll('.btn-outline-danger, .btn-outline-success, .btn-outline-secondary, .btn-outline-primary').forEach(btn => {
            if (btn.textContent.includes('PDF') || btn.textContent.includes('Excel') || btn.textContent.includes('CSV') || btn.textContent.includes('Print')) {
                btn.addEventListener('click', (e) => {
                    this.handleExportClick(e);
                });
            }
        });
    },

    /**
     * Handle export button click — build query string dan redirect/open
     * 
     * @param {Event} event
     */
    handleExportClick(event) {
        const btn = event.target.closest('a[href*="laporan"]');
        if (!btn) return;

        const href = btn.getAttribute('href');
        
        // Ambil format dari URL (pdf, excel, csv, print)
        let format = 'pdf';
        if (href.includes('excel')) format = 'excel';
        else if (href.includes('csv')) format = 'csv';
        else if (href.includes('print')) {
            // Print: buka di tab baru
            window.open(href, '_blank');
            return;
        }

        // Tampilkan loading state
        const originalText = btn.innerHTML;
        btn.innerHTML = '⏳ Memproses...';
        btn.disabled = true;

        // Tunggu 500ms baru redirect (UX)
        setTimeout(() => {
            window.location.href = href;
        }, 500);

        // Reset setelah 3 detik
        setTimeout(() => {
            btn.innerHTML = originalText;
            btn.disabled = false;
        }, 3000);
    }
};

// Auto-initialize saat DOM ready
document.addEventListener('DOMContentLoaded', () => {
    LaporanModule.init();
});

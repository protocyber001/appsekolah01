/**
 * ═══════════════════════════════════════════════════════════════════════════
 * DashboardChartsModule — Visualisasi grafik untuk dashboard admin
 * ═══════════════════════════════════════════════════════════════════════════
 * Data dibaca dari atribut data-chart pada masing-masing canvas element.
 * Bergantung pada Chart.js (CDN di-load sebelum module ini via extraScripts).
 * Di-load hanya di halaman dashboard (via $scripts di Controller).
 * ═══════════════════════════════════════════════════════════════════════════
 */

const DashboardChartsModule = {
    init() {
        if (typeof Chart === 'undefined') {
            console.warn('DashboardChartsModule: Chart.js belum dimuat.');
            return;
        }
        this.renderAll();
    },

    renderAll() {
        this.renderNilaiPerKelas();
        this.renderKehadiran();
        this.renderDistribusiGrade();
        this.renderSpp();
        this.renderTrenAbsensi();
    },

    /**
     * Baca dan parse JSON dari data-chart attribute pada canvas
     * @param {string} canvasId
     * @returns {Array|null}
     */
    parseData(canvasId) {
        const el = document.getElementById(canvasId);
        if (!el) return null;
        try {
            return JSON.parse(el.dataset.chart || '[]');
        } catch (e) {
            console.warn('DashboardChartsModule: Gagal parse data untuk', canvasId, e);
            return null;
        }
    },

    renderNilaiPerKelas() {
        const data = this.parseData('chartNilaiPerKelas');
        if (!data || data.length === 0) return;
        new Chart(document.getElementById('chartNilaiPerKelas'), {
            type: 'bar',
            data: {
                labels: data.map(d => d.nama_kelas),
                datasets: [{
                    label: 'Rata-Rata Nilai',
                    data: data.map(d => parseFloat(d.rata_rata) || 0),
                    backgroundColor: 'rgba(0, 123, 255, 0.7)',
                    borderColor: 'rgb(0, 123, 255)',
                    borderWidth: 1,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                scales: { y: { beginAtZero: true, max: 100 } },
                plugins: { legend: { display: false } }
            }
        });
    },

    renderKehadiran() {
        const data = this.parseData('chartKehadiran');
        if (!data || data.length === 0) return;
        new Chart(document.getElementById('chartKehadiran'), {
            type: 'bar',
            data: {
                labels: data.map(d => d.nama_kelas),
                datasets: [{
                    label: 'Persentase Hadir (%)',
                    data: data.map(d => parseFloat(d.persentase_hadir) || 0),
                    backgroundColor: 'rgba(40, 167, 69, 0.7)',
                    borderColor: 'rgb(40, 167, 69)',
                    borderWidth: 1,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                scales: { y: { beginAtZero: true, max: 100 } },
                plugins: { legend: { display: false } }
            }
        });
    },

    renderDistribusiGrade() {
        const data = this.parseData('chartDistribusiGrade');
        if (!data || data.length === 0) return;
        new Chart(document.getElementById('chartDistribusiGrade'), {
            type: 'bar',
            data: {
                labels: data.map(d => d.nama_kelas),
                datasets: [
                    { label: 'Grade A', data: data.map(d => d.grade_a || 0), backgroundColor: 'rgba(40, 167, 69, 0.7)', borderColor: 'rgb(40, 167, 69)', borderWidth: 1 },
                    { label: 'Grade B', data: data.map(d => d.grade_b || 0), backgroundColor: 'rgba(23, 162, 184, 0.7)', borderColor: 'rgb(23, 162, 184)', borderWidth: 1 },
                    { label: 'Grade C', data: data.map(d => d.grade_c || 0), backgroundColor: 'rgba(255, 193, 7, 0.7)', borderColor: 'rgb(255, 193, 7)', borderWidth: 1 },
                    { label: 'Grade D', data: data.map(d => d.grade_d || 0), backgroundColor: 'rgba(255, 152, 0, 0.7)', borderColor: 'rgb(255, 152, 0)', borderWidth: 1 },
                    { label: 'Grade E', data: data.map(d => d.grade_e || 0), backgroundColor: 'rgba(220, 53, 69, 0.7)', borderColor: 'rgb(220, 53, 69)', borderWidth: 1 },
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                scales: { x: { stacked: false }, y: { stacked: false, beginAtZero: true } }
            }
        });
    },

    renderSpp() {
        const data = this.parseData('chartSpp');
        if (!data || data.length === 0) return;
        new Chart(document.getElementById('chartSpp'), {
            type: 'bar',
            data: {
                labels: data.map(d => d.nama_kelas),
                datasets: [
                    { label: 'Lunas', data: data.map(d => d.lunas || 0), backgroundColor: 'rgba(40, 167, 69, 0.7)', borderColor: 'rgb(40, 167, 69)', borderWidth: 1 },
                    { label: 'Belum Lunas', data: data.map(d => d.belum || 0), backgroundColor: 'rgba(220, 53, 69, 0.7)', borderColor: 'rgb(220, 53, 69)', borderWidth: 1 },
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                scales: { y: { beginAtZero: true } }
            }
        });
    },

    renderTrenAbsensi() {
        const data = this.parseData('chartTrenAbsensi');
        if (!data || data.length === 0) return;
        new Chart(document.getElementById('chartTrenAbsensi'), {
            type: 'line',
            data: {
                labels: data.map(d => d.bulan),
                datasets: [
                    { label: 'Hadir', data: data.map(d => d.hadir || 0), borderColor: 'rgb(40, 167, 69)', backgroundColor: 'rgba(40, 167, 69, 0.1)', tension: 0.4, fill: true },
                    { label: 'Sakit', data: data.map(d => d.sakit || 0), borderColor: 'rgb(255, 193, 7)', backgroundColor: 'rgba(255, 193, 7, 0.1)', tension: 0.4, fill: true },
                    { label: 'Izin', data: data.map(d => d.izin || 0), borderColor: 'rgb(23, 162, 184)', backgroundColor: 'rgba(23, 162, 184, 0.1)', tension: 0.4, fill: true },
                    { label: 'Alpa', data: data.map(d => d.alpa || 0), borderColor: 'rgb(220, 53, 69)', backgroundColor: 'rgba(220, 53, 69, 0.1)', tension: 0.4, fill: true },
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                scales: { y: { beginAtZero: true } }
            }
        });
    }
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => DashboardChartsModule.init());
} else {
    DashboardChartsModule.init();
}

window.DashboardChartsModule = DashboardChartsModule;

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * LaporanDinasChartsModule — Visualisasi grafik untuk Laporan Dinas
 * ═══════════════════════════════════════════════════════════════════════════
 * Membaca data dari #laporan-dinas-chart-data[data-type][data-chart].
 * Bergantung pada Chart.js (CDN di-load via extraScripts).
 * Di-load hanya di halaman laporan dinas.
 * ═══════════════════════════════════════════════════════════════════════════
 */

const LaporanDinasChartsModule = {
    init() {
        if (typeof Chart === 'undefined') {
            console.warn('LaporanDinasChartsModule: Chart.js belum dimuat.');
            return;
        }

        const container = document.getElementById('laporan-dinas-chart-data');
        if (!container) return;

        const type = container.dataset.type;
        let data = null;
        try {
            data = JSON.parse(container.dataset.chart || 'null');
        } catch (e) {
            console.warn('LaporanDinasChartsModule: Gagal parse chart data', e);
            return;
        }
        if (!data) return;

        const section = document.getElementById('laporan-dinas-charts-section');
        const btnShow = document.getElementById('btn-show-dinas-charts');
        const btnHide = document.getElementById('btn-hide-dinas-charts');

        if (btnShow) {
            btnShow.addEventListener('click', () => {
                if (section) section.style.display = '';
                btnShow.style.display = 'none';
                this._renderType(type, data);
            });
        }
        if (btnHide) {
            btnHide.addEventListener('click', () => {
                if (section) section.style.display = 'none';
                if (btnShow) btnShow.style.display = '';
            });
        }
    },

    _renderType(type, data) {
        if (type === 'rekap_siswa')     this._renderRekapSiswa(data);
        if (type === 'rekap_akademik')  this._renderRekapAkademik(data);
        if (type === 'rekap_kehadiran') this._renderRekapKehadiran(data);
    },

    /** Bar Chart: L/P/Total per Kelas + Doughnut gender total */
    _renderRekapSiswa(data) {
        this._destroyAndCreate('chartSiswaPerKelas', (ctx) => new Chart(ctx, {
            type: 'bar',
            data: {
                labels: data.labels,
                datasets: [
                    { label: 'Laki-laki',  data: data.laki,      backgroundColor: 'rgba(54,162,235,0.7)' },
                    { label: 'Perempuan',  data: data.perempuan,  backgroundColor: 'rgba(255,99,132,0.7)' },
                    { label: 'Total',      data: data.total,      backgroundColor: 'rgba(75,192,192,0.7)' },
                ]
            },
            options: {
                responsive: true,
                plugins: { legend: { position: 'top' }, title: { display: true, text: 'Jumlah Siswa per Kelas' } },
                scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
            }
        }));

        const totalL = data.laki.reduce((a, b) => a + b, 0);
        const totalP = data.perempuan.reduce((a, b) => a + b, 0);
        this._destroyAndCreate('chartSiswaGender', (ctx) => new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Laki-laki', 'Perempuan'],
                datasets: [{ data: [totalL, totalP], backgroundColor: ['rgba(54,162,235,0.8)', 'rgba(255,99,132,0.8)'] }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { position: 'bottom' },
                    title: { display: true, text: 'Proporsi Gender' }
                }
            }
        }));
    },

    /** Bar Chart: Rata-rata nilai per kelas */
    _renderRekapAkademik(data) {
        this._destroyAndCreate('chartAkademikPerKelas', (ctx) => new Chart(ctx, {
            type: 'bar',
            data: {
                labels: data.labels,
                datasets: [{
                    label: 'Rata-rata Nilai',
                    data: data.rata_rata,
                    backgroundColor: data.rata_rata.map(v => v >= 75 ? 'rgba(40,167,69,0.75)' : 'rgba(255,193,7,0.75)'),
                    borderColor:     data.rata_rata.map(v => v >= 75 ? 'rgba(40,167,69,1)'    : 'rgba(255,193,7,1)'),
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { display: false },
                    title: { display: true, text: 'Rata-rata Nilai per Kelas (hijau ≥ 75)' },
                    annotation: {}
                },
                scales: {
                    y: {
                        beginAtZero: false,
                        min: 50,
                        max: 100,
                        ticks: { stepSize: 5 }
                    }
                }
            }
        }));
    },

    /** Bar Chart: % Hadir per kelas + Doughnut hadir/sakit/izin/alpa */
    _renderRekapKehadiran(data) {
        this._destroyAndCreate('chartKehadiranPerKelas', (ctx) => new Chart(ctx, {
            type: 'bar',
            data: {
                labels: data.labels,
                datasets: [{
                    label: '% Kehadiran',
                    data: data.persen_hadir,
                    backgroundColor: data.persen_hadir.map(v => v >= 80 ? 'rgba(40,167,69,0.75)' : v >= 70 ? 'rgba(255,193,7,0.75)' : 'rgba(220,53,69,0.75)'),
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { display: false }, title: { display: true, text: '% Kehadiran per Kelas' } },
                scales: { y: { beginAtZero: false, min: 0, max: 100 } }
            }
        }));

        const totalH = data.hadir.reduce((a, b) => a + b, 0);
        const totalS = data.sakit.reduce((a, b) => a + b, 0);
        const totalI = data.izin.reduce((a, b) => a + b, 0);
        const totalA = data.alpa.reduce((a, b) => a + b, 0);
        this._destroyAndCreate('chartKehadiranSummary', (ctx) => new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Hadir', 'Sakit', 'Izin', 'Alpa'],
                datasets: [{
                    data: [totalH, totalS, totalI, totalA],
                    backgroundColor: [
                        'rgba(40,167,69,0.8)',
                        'rgba(23,162,184,0.8)',
                        'rgba(255,193,7,0.8)',
                        'rgba(220,53,69,0.8)'
                    ]
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { position: 'bottom' }, title: { display: true, text: 'Komposisi Kehadiran' } }
            }
        }));
    },

    /** Destroy existing chart on canvas then create new */
    _destroyAndCreate(canvasId, createFn) {
        const canvas = document.getElementById(canvasId);
        if (!canvas) return;
        const existing = Chart.getChart(canvas);
        if (existing) existing.destroy();
        createFn(canvas.getContext('2d'));
    }
};

document.addEventListener('DOMContentLoaded', () => LaporanDinasChartsModule.init());

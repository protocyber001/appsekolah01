/**
 * ═══════════════════════════════════════════════════════════════════════════
 * LaporanChartsModule — Visualisasi grafik untuk halaman Laporan
 * ═══════════════════════════════════════════════════════════════════════════
 * Membaca data dari atribut data-chart pada #laporan-chart-data container.
 * Bergantung pada Chart.js (CDN di-load via extraScripts di Controller).
 * Di-load hanya di halaman laporan (via $scripts di Controller).
 * ═══════════════════════════════════════════════════════════════════════════
 */

const LaporanChartsModule = {
    init() {
        if (typeof Chart === 'undefined') {
            console.warn('LaporanChartsModule: Chart.js belum dimuat.');
            return;
        }
        const container = document.getElementById('laporan-chart-data');
        if (!container) return;

        const type = container.dataset.type;
        let data = null;
        try {
            data = JSON.parse(container.dataset.chart || 'null');
        } catch (e) {
            console.warn('LaporanChartsModule: Gagal parse chart data', e);
            return;
        }

        if (!data) return;

        switch (type) {
            case 'absensi':   this.renderAbsensi(data); break;
            case 'nilai':     this.renderNilai(data); break;
            case 'spp':       this.renderSpp(data); break;
        }

        // Tampilkan section chart setelah berhasil render
        const section = document.getElementById('laporan-charts-section');
        if (section) section.style.display = 'block';

        // Tombol toggle show/hide chart section
        const btnToggle = document.getElementById('btn-toggle-charts');
        if (btnToggle) {
            btnToggle.addEventListener('click', () => {
                const inner = document.getElementById('laporan-charts-inner');
                if (!inner) return;
                const isHidden = inner.style.display === 'none';
                inner.style.display = isHidden ? 'block' : 'none';
                btnToggle.textContent = isHidden ? '▼ Sembunyikan' : '▶ Tampilkan';
            });
        }
    },

    /**
     * Chart Laporan Absensi:
     * 1. Doughnut — Total Hadir/Sakit/Izin/Alpha
     * 2. Horizontal Bar — % Kehadiran per Siswa (top 20)
     */
    renderAbsensi(data) {
        // Chart 1: Doughnut summary
        const ctxDoughnut = document.getElementById('chartAbsensiSummary');
        if (ctxDoughnut && data.totals) {
            const t = data.totals;
            new Chart(ctxDoughnut, {
                type: 'doughnut',
                data: {
                    labels: ['Hadir', 'Sakit', 'Izin', 'Alpha'],
                    datasets: [{
                        data: [t.hadir, t.sakit, t.izin, t.alpha],
                        backgroundColor: [
                            'rgba(40, 167, 69, 0.8)',
                            'rgba(255, 193, 7, 0.8)',
                            'rgba(23, 162, 184, 0.8)',
                            'rgba(220, 53, 69, 0.8)',
                        ],
                        borderWidth: 2,
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: { position: 'bottom' },
                        tooltip: {
                            callbacks: {
                                label: ctx => {
                                    const total = ctx.dataset.data.reduce((a, b) => a + b, 0);
                                    const pct = total > 0 ? ((ctx.parsed / total) * 100).toFixed(1) : 0;
                                    return ` ${ctx.label}: ${ctx.parsed} (${pct}%)`;
                                }
                            }
                        }
                    }
                }
            });
        }

        // Chart 2: Horizontal bar — % Kehadiran per Siswa (max 20 siswa)
        const ctxBar = document.getElementById('chartAbsensiPerSiswa');
        if (ctxBar && data.labels && data.persen) {
            const limit = 20;
            // Buat pair [label, persen] dan sort ascending (% terendah di atas)
            const pairs = data.labels.map((l, i) => ({ label: l, persen: data.persen[i] }));
            pairs.sort((a, b) => a.persen - b.persen);
            const sliced = pairs.slice(0, limit);

            new Chart(ctxBar, {
                type: 'bar',
                data: {
                    labels: sliced.map(p => p.label),
                    datasets: [{
                        label: '% Kehadiran',
                        data: sliced.map(p => p.persen),
                        backgroundColor: sliced.map(p =>
                            p.persen >= 80 ? 'rgba(40, 167, 69, 0.7)' :
                            p.persen >= 60 ? 'rgba(255, 193, 7, 0.7)' :
                                             'rgba(220, 53, 69, 0.7)'
                        ),
                        borderWidth: 1,
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    scales: {
                        x: {
                            beginAtZero: true,
                            max: 100,
                            ticks: { callback: v => v + '%' }
                        }
                    },
                    plugins: {
                        legend: { display: false },
                        tooltip: { callbacks: { label: ctx => ` ${ctx.parsed.x.toFixed(1)}%` } }
                    }
                }
            });
        }
    },

    /**
     * Chart Laporan Nilai:
     * 1. Bar — Nilai rata-rata per siswa dengan garis rata-rata kelas
     * 2. Bar — Distribusi komponen nilai (UH/UTS/UAS/Tugas/Praktik) — rata kelas
     */
    renderNilai(data) {
        // Chart 1: Nilai rata per siswa
        const ctxBar = document.getElementById('chartNilaiPerSiswa');
        if (ctxBar && data.labels && data.nilai_rata) {
            const rataKelas = data.stats ? data.stats.rata : 0;
            const colors = data.nilai_rata.map(v => v >= rataKelas
                ? 'rgba(40, 167, 69, 0.7)'
                : 'rgba(220, 53, 69, 0.7)'
            );

            new Chart(ctxBar, {
                type: 'bar',
                data: {
                    labels: data.labels,
                    datasets: [
                        {
                            label: 'Nilai Rata-rata',
                            data: data.nilai_rata,
                            backgroundColor: colors,
                            borderWidth: 1,
                        },
                        {
                            label: `Rata Kelas (${rataKelas.toFixed(1)})`,
                            data: new Array(data.labels.length).fill(rataKelas),
                            type: 'line',
                            borderColor: 'rgb(0, 123, 255)',
                            borderDash: [6, 3],
                            borderWidth: 2,
                            pointRadius: 0,
                            fill: false,
                        }
                    ]
                },
                options: {
                    responsive: true,
                    scales: {
                        y: { beginAtZero: true, max: 100 }
                    },
                    plugins: {
                        tooltip: {
                            callbacks: {
                                label: ctx => ` ${ctx.dataset.label}: ${
                                    typeof ctx.parsed.y === 'number' ? ctx.parsed.y.toFixed(1) : ctx.parsed.y
                                }`
                            }
                        }
                    }
                }
            });
        }

        // Chart 2: Perbandingan rata komponen
        const ctxKomponen = document.getElementById('chartNilaiKomponen');
        if (ctxKomponen && data.nilai_uh && data.nilai_uh.length > 0) {
            const avg = arr => arr.length ? (arr.reduce((a, b) => a + b, 0) / arr.length).toFixed(1) : 0;
            new Chart(ctxKomponen, {
                type: 'bar',
                data: {
                    labels: ['UH', 'UTS', 'UAS', 'Tugas', 'Praktik'],
                    datasets: [{
                        label: 'Rata-Rata Kelas',
                        data: [
                            avg(data.nilai_uh),
                            avg(data.nilai_uts),
                            avg(data.nilai_uas),
                            avg(data.nilai_tugas || []),
                            avg(data.nilai_praktik || []),
                        ],
                        backgroundColor: [
                            'rgba(0, 123, 255, 0.7)',
                            'rgba(40, 167, 69, 0.7)',
                            'rgba(255, 193, 7, 0.7)',
                            'rgba(23, 162, 184, 0.7)',
                            'rgba(156, 39, 176, 0.7)',
                        ],
                        borderWidth: 1,
                    }]
                },
                options: {
                    responsive: true,
                    scales: { y: { beginAtZero: true, max: 100 } },
                    plugins: { legend: { display: false } }
                }
            });
        }
    },

    /**
     * Chart Laporan SPP:
     * 1. Doughnut — Jumlah siswa Lunas vs Belum
     * 2. Bar horizontal — Tunggakan per siswa (top 15 tertinggi)
     */
    renderSpp(data) {
        // Chart 1: Doughnut lunas vs belum
        const ctxDoughnut = document.getElementById('chartSppStatus');
        if (ctxDoughnut && data.totals) {
            const t = data.totals;
            new Chart(ctxDoughnut, {
                type: 'doughnut',
                data: {
                    labels: ['Lunas', 'Belum Lunas'],
                    datasets: [{
                        data: [t.lunas, t.belum],
                        backgroundColor: ['rgba(40, 167, 69, 0.8)', 'rgba(220, 53, 69, 0.8)'],
                        borderWidth: 2,
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: { position: 'bottom' },
                        tooltip: {
                            callbacks: {
                                label: ctx => {
                                    const total = ctx.dataset.data.reduce((a, b) => a + b, 0);
                                    const pct = total > 0 ? ((ctx.parsed / total) * 100).toFixed(1) : 0;
                                    return ` ${ctx.label}: ${ctx.parsed} siswa (${pct}%)`;
                                }
                            }
                        }
                    }
                }
            });
        }

        // Chart 2: Bar tunggakan per siswa (top 15)
        const ctxBar = document.getElementById('chartSppTunggakan');
        if (ctxBar && data.labels && data.tunggakan) {
            const pairs = data.labels.map((l, i) => ({ label: l, val: data.tunggakan[i] }))
                .filter(p => p.val > 0)
                .sort((a, b) => b.val - a.val)
                .slice(0, 15);

            if (pairs.length > 0) {
                new Chart(ctxBar, {
                    type: 'bar',
                    data: {
                        labels: pairs.map(p => p.label),
                        datasets: [{
                            label: 'Tunggakan (Rp)',
                            data: pairs.map(p => p.val),
                            backgroundColor: 'rgba(220, 53, 69, 0.7)',
                            borderWidth: 1,
                        }]
                    },
                    options: {
                        indexAxis: 'y',
                        responsive: true,
                        scales: {
                            x: {
                                beginAtZero: true,
                                ticks: {
                                    callback: v => 'Rp ' + v.toLocaleString('id-ID')
                                }
                            }
                        },
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                callbacks: {
                                    label: ctx => ` Rp ${ctx.parsed.x.toLocaleString('id-ID')}`
                                }
                            }
                        }
                    }
                });
            }
        }
    }
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => LaporanChartsModule.init());
} else {
    LaporanChartsModule.init();
}

window.LaporanChartsModule = LaporanChartsModule;

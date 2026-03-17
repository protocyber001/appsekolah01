/**
 * ═══════════════════════════════════════════════════════════════════════════
 * Dashboard Module — Frontend Logic untuk Dashboard
 * ═══════════════════════════════════════════════════════════════════════════
 * Module JavaScript khusus untuk halaman dashboard.
 * Di-load hanya di halaman dashboard (via $scripts parameter di Controller).
 * ═══════════════════════════════════════════════════════════════════════════
 */

const DashboardModule = {
    /**
     * Initialize dashboard
     */
    init() {
        console.log('Dashboard module loaded');
        
        // Animasi angka counter (jika ada)
        this.animateCounters();
        
        // Auto-refresh data (optional)
        // this.startAutoRefresh();
    },
    
    /**
     * Animasi counter dari 0 ke nilai target
     */
    animateCounters() {
        const counters = document.querySelectorAll('.card-content h3');
        
        counters.forEach(counter => {
            const target = parseInt(counter.textContent);
            // Skip elemen yang bukan angka (misal: nama kelas "X-A")
            if (isNaN(target)) return;

            const duration = 1000; // 1 detik
            const step = target / (duration / 16); // 60fps
            let current = 0;
            
            const animate = () => {
                current += step;
                if (current < target) {
                    counter.textContent = Math.floor(current);
                    requestAnimationFrame(animate);
                } else {
                    counter.textContent = target;
                }
            };
            
            // Mulai animasi dengan delay kecil
            setTimeout(() => animate(), 100);
        });
    },
    
    /**
     * Auto-refresh data dashboard setiap N detik (optional)
     */
    startAutoRefresh(intervalSeconds = 60) {
        setInterval(async () => {
            try {
                // Fetch data terbaru dari API
                const response = await Api.get('/api/dashboard/stats');
                if (response.success) {
                    this.updateStats(response.data);
                }
            } catch (error) {
                console.error('Failed to refresh dashboard data:', error);
            }
        }, intervalSeconds * 1000);
    },
    
    /**
     * Update statistik dashboard dengan data baru
     */
    updateStats(data) {
        // Update card values
        if (data.total_siswa !== undefined) {
            const siswaCounter = document.querySelector('.card-content h3[data-stat="siswa"]');
            if (siswaCounter) siswaCounter.textContent = data.total_siswa;
        }
        
        if (data.total_guru !== undefined) {
            const guruCounter = document.querySelector('.card-content h3[data-stat="guru"]');
            if (guruCounter) guruCounter.textContent = data.total_guru;
        }
        
        // Tambahkan update untuk stat lainnya sesuai kebutuhan
    },
    
    /**
     * Load chart/grafik (jika menggunakan Chart.js atau library lain)
     */
    loadCharts() {
        // TODO: Implement chart loading jika diperlukan
        // Contoh: Chart untuk absensi, nilai, dll
    }
};

// Initialize saat DOM ready
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => DashboardModule.init());
} else {
    DashboardModule.init();
}

// Export ke window agar bisa diakses dari console untuk debugging
window.DashboardModule = DashboardModule;

/**
 * Module: Wali Kelas
 * Untuk halaman guru wali kelas (list siswa, nilai, absensi, dll)
 */

const WaliKelasModule = {
    init() {
        console.log('WaliKelasModule initialized');
        this.setupEventHandlers();
    },

    setupEventHandlers() {
        // Back button
        const backBtn = document.querySelector('[data-action="back"]');
        if (backBtn) {
            backBtn.addEventListener('click', (e) => {
                e.preventDefault();
                window.history.back();
            });
        }

        // Delete/soft delete handlers
        const deleteButtons = document.querySelectorAll('[data-action="delete"]');
        deleteButtons.forEach(btn => {
            btn.addEventListener('click', (e) => this.handleDelete(e));
        });

        // Edit handlers
        const editButtons = document.querySelectorAll('[data-action="edit"]');
        editButtons.forEach(btn => {
            btn.addEventListener('click', (e) => this.handleEdit(e));
        });

        // Filter/search handlers
        const filterInputs = document.querySelectorAll('[data-action="filter"]');
        filterInputs.forEach(input => {
            input.addEventListener('change', (e) => this.handleFilter(e));
        });

        // Export handlers
        const exportButtons = document.querySelectorAll('[data-action="export"]');
        exportButtons.forEach(btn => {
            btn.addEventListener('click', (e) => this.handleExport(e));
        });
    },

    handleDelete(event) {
        event.preventDefault();
        const btn = event.target.closest('button');
        const itemName = btn.dataset.name || 'item';
        const itemId = btn.dataset.id;

        if (!itemId) return;

        UI.confirm({
            title: 'Pindah ke Gudang?',
            message: `Data "${itemName}" akan dipindahkan ke Gudang dan dapat dikembalikan kapan saja.`,
            onConfirm: () => this.deleteItem(itemId, btn)
        });
    },

    deleteItem(itemId, btn) {
        const url = btn.dataset.url || App.BASE_URL + '/api/' + btn.dataset.resource + '/' + itemId;
        
        Api.post(url, {})
            .then(response => {
                UI.toast('Data berhasil dipindahkan ke Gudang', 'success');
                setTimeout(() => {
                    btn.closest('tr')?.fadeOut(300, function() { this.remove(); });
                }, 500);
            })
            .catch(error => {
                UI.toast(error.message || 'Gagal menghapus data', 'error');
            });
    },

    handleEdit(event) {
        event.preventDefault();
        const btn = event.target.closest('a, button');
        const url = btn.href || btn.dataset.url;
        
        if (url) {
            window.location.href = url;
        }
    },

    handleFilter(event) {
        const filterName = event.target.name || event.target.dataset.filterName;
        const filterValue = event.target.value;
        
        // Collect all active filters
        const filters = {};
        document.querySelectorAll('[data-action="filter"]').forEach(input => {
            const name = input.name || input.dataset.filterName;
            if (input.value) {
                filters[name] = input.value;
            }
        });

        this.applyFilter(filters);
    },

    applyFilter(filters) {
        // Build query string
        const params = new URLSearchParams(filters).toString();
        const currentUrl = window.location.pathname;
        const newUrl = params ? currentUrl + '?' + params : currentUrl;
        
        window.history.pushState(null, '', newUrl);
        window.location.reload();
    },

    handleExport(event) {
        event.preventDefault();
        const btn = event.target.closest('a, button');
        const format = btn.dataset.format || 'pdf';
        const resource = btn.dataset.resource;

        if (!resource) return;

        UI.loading(true);
        const url = App.BASE_URL + '/api/' + resource + '/export?format=' + format;
        
        Api.get(url)
            .then(response => {
                if (response.success && response.data.download_url) {
                    window.location.href = response.data.download_url;
                }
                UI.loading(false);
            })
            .catch(error => {
                UI.toast(error.message || 'Gagal mengekspor data', 'error');
                UI.loading(false);
            });
    }
};

// Auto-init pada DOM ready
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => WaliKelasModule.init());
} else {
    WaliKelasModule.init();
}

<?php
extract($viewData ?? []);
?>

<!-- Header -->
<div class="header-section mb-4">
    <div class="d-flex justify-content-between align-items-center">
        <h1 class="h3 mb-0">
            <i class="fas fa-handshake text-primary"></i>
            Peminjaman Aset
        </h1>
        <a href="<?= url('/peminjaman/tambah'); ?>" class="btn btn-primary btn-sm">
            <i class="fas fa-plus"></i> Tambah Peminjaman
        </a>
    </div>
</div>

<!-- Statistics -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card stats-card shadow-sm text-center">
            <div class="card-body">
                <h6 class="text-muted mb-2">Total Peminjaman</h6>
                <h3 class="text-primary"><?= $stats['total'] ?? 0; ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stats-card shadow-sm text-center">
            <div class="card-body">
                <h6 class="text-muted mb-2">Sedang Dipinjam</h6>
                <h3 class="text-info"><?= $stats['dipinjam'] ?? 0; ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stats-card shadow-sm text-center">
            <div class="card-body">
                <h6 class="text-muted mb-2">Dikembalikan</h6>
                <h3 class="text-success"><?= $stats['dikembalikan'] ?? 0; ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stats-card shadow-sm text-center">
            <div class="card-body">
                <h6 class="text-muted mb-2">Hilang</h6>
                <h3 class="text-danger"><?= $stats['hilang'] ?? 0; ?></h3>
            </div>
        </div>
    </div>
</div>

<!-- Filter & Search -->
<div class="card shadow-sm mb-4">
    <div class="card-body">
        <div class="row">
            <div class="col-md-8">
                <input type="text" id="search" class="form-control" placeholder="Cari peminjam, keperluan...">
            </div>
            <div class="col-md-4">
                <select id="status-filter" class="form-select">
                    <option value="">-- Semua Status --</option>
                    <?php foreach ($statusList ?? [] as $key => $label): ?>
                        <option value="<?= htmlspecialchars($key); ?>"><?= htmlspecialchars($label); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    </div>
</div>

<!-- Table -->
<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th>Peminjam</th>
                    <th>Keperluan</th>
                    <th>Tanggal Pinjam</th>
                    <th>Tanggal Kembali</th>
                    <th>Status</th>
                    <th class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody id="data-table">
                <tr><td colspan="6" class="text-center text-muted py-3">Loading...</td></tr>
            </tbody>
        </table>
    </div>
</div>

<!-- Pagination -->
<nav class="mt-3">
    <ul id="pagination" class="pagination justify-content-center mb-0"></ul>
</nav>

<script>
const PeminjamanModule = {
    state: {
        currentPage: 1,
        currentSearch: '',
        currentStatus: '',
        perPage: 15,
        totalData: 0,
    },

    async loadData() {
        const params = new URLSearchParams({
            page: this.state.currentPage,
            per_page: this.state.perPage,
            search: this.state.currentSearch,
            status: this.state.currentStatus,
        });

        const response = await Api.get(`/api/peminjaman?${params}`);
        if (!response.success) {
            UI.toast('Error loading data', 'danger');
            return;
        }

        this.state.totalData = response.total;
        this.renderTable(response.data);
        this.renderPagination();
    },

    renderTable(data) {
        const table = document.getElementById('data-table');
        if (!data || data.length === 0) {
            table.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-3">Tidak ada data</td></tr>';
            return;
        }

        table.innerHTML = data.map(row => {
            const isReturned = row.status === 'dikembalikan';
            return `
            <tr>
                <td>
                    <strong>${this.escapeHtml(row.peminjam_nama)}</strong><br>
                    <small class="text-muted">${this.escapeHtml(row.peminjam_keterangan || '')}</small>
                </td>
                <td>${this.escapeHtml(row.keperluan || '-')}</td>
                <td>${Utils.formatDate(row.tanggal_pinjam)}</td>
                <td>${row.tanggal_kembali_aktual ? Utils.formatDate(row.tanggal_kembali_aktual) : '<span class="badge bg-warning">Blm Kembali</span>'}</td>
                <td>${this.getStatusBadge(row.status)}</td>
                <td class="text-center">
                    <a href="<?= url('/peminjaman'); ?>/${row.id}/show" class="btn btn-sm btn-info" title="Lihat">
                        <i class="fas fa-eye"></i>
                    </a>
                    <button class="btn btn-sm btn-primary btn-edit" data-id="${row.id}" title="${isReturned ? 'Tidak bisa diedit (sudah dikembalikan)' : 'Edit'}" ${isReturned ? 'disabled' : ''}>
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="btn btn-sm btn-danger btn-hapus" data-id="${row.id}" data-nama="${this.escapeHtml(row.peminjam_nama)}" title="Hapus">
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            </tr>
        `;
        }).join('');

        this.attachEventHandlers();
    },

    renderPagination() {
        const total = Math.ceil(this.state.totalData / this.state.perPage);
        const current = this.state.currentPage;
        const paginationHtml = document.getElementById('pagination');

        if (total <= 1) {
            paginationHtml.innerHTML = '';
            return;
        }

        let html = '';

        // Previous button
        html += `<li class="page-item ${current === 1 ? 'disabled' : ''}">
            <a class="page-link" href="#" data-page="${current - 1}">← Sebelumnya</a>
        </li>`;

        // Page numbers
        let start = Math.max(1, current - 3);
        let end = Math.min(total, current + 3);

        if (start > 1) {
            html += `<li class="page-item"><a class="page-link" href="#" data-page="1">1</a></li>`;
            if (start > 2) html += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
        }

        for (let i = start; i <= end; i++) {
            html += `<li class="page-item ${i === current ? 'active' : ''}">
                <a class="page-link" href="#" data-page="${i}">${i}</a>
            </li>`;
        }

        if (end < total) {
            if (end < total - 1) html += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
            html += `<li class="page-item"><a class="page-link" href="#" data-page="${total}">${total}</a></li>`;
        }

        // Next button
        html += `<li class="page-item ${current === total ? 'disabled' : ''}">
            <a class="page-link" href="#" data-page="${current + 1}">Selanjutnya →</a>
        </li>`;

        paginationHtml.innerHTML = html;

        // Attach pagination handlers
        document.querySelectorAll('#pagination .page-link').forEach(link => {
            link.addEventListener('click', (e) => {
                e.preventDefault();
                const page = parseInt(link.dataset.page);
                if (page >= 1 && page <= total && page !== current) {
                    this.state.currentPage = page;
                    this.loadData();
                }
            });
        });
    },

    attachEventHandlers() {
        // Edit button handler - prevent if disabled
        document.querySelectorAll('.btn-edit').forEach(btn => {
            btn.addEventListener('click', (e) => {
                if (btn.disabled) {
                    e.preventDefault();
                    UI.toast('Tidak bisa diedit - aset sudah dikembalikan', 'warning');
                    return;
                }
                const id = btn.dataset.id;
                window.location.href = `/peminjaman/${id}/edit`;
            });
        });

        // Delete button handler
        document.querySelectorAll('.btn-hapus').forEach(btn => {
            btn.addEventListener('click', () => {
                const id = btn.dataset.id;
                const nama = btn.dataset.nama;
                if (confirm(`Hapus peminjaman "${nama}"?`)) {
                    this.deleteRecord(id);
                }
            });
        });
    },

    async deleteRecord(id) {
        const response = await Api.post(`/peminjaman/${id}/hapus`, {
            csrf_token: document.querySelector('meta[name="csrf-token"]')?.content || ''
        });

        if (response.success) {
            UI.toast('Peminjaman berhasil dihapus', 'success');
            this.loadData();
        } else {
            UI.toast(response.message || 'Gagal menghapus', 'danger');
        }
    },

    getStatusBadge(status) {
        const badgeClass = {
            'dipinjam': 'bg-info',
            'dikembalikan': 'bg-success',
            'hilang': 'bg-danger',
            'ditahan': 'bg-warning',
        }[status] || 'bg-secondary';

        const label = {
            'dipinjam': '📌 Sedang Dipinjam',
            'dikembalikan': '✅ Sudah Dikembalikan',
            'hilang': '❌ Hilang',
            'ditahan': '⏸️ Ditahan',
        }[status] || status;

        return `<span class="badge ${badgeClass}">${label}</span>`;
    },

    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    },

    init() {
        // Search handler
        const searchInput = document.getElementById('search');
        const searchHandler = () => {
            this.state.currentSearch = searchInput.value;
            this.state.currentPage = 1;
            this.loadData();
        };
        searchInput?.addEventListener('input', Utils.debounce(searchHandler.bind(this), 400));

        // Filter handler
        document.getElementById('status-filter')?.addEventListener('change', (e) => {
            this.state.currentStatus = e.target.value;
            this.state.currentPage = 1;
            this.loadData();
        });

        // Load initial data
        this.loadData();
    }
};

document.addEventListener('DOMContentLoaded', () => {
    // Ensure App.BASE_URL is set up (fallback to meta tag if not already done)
    if (!App.BASE_URL) {
        App.BASE_URL = document.querySelector('meta[name="base-url"]')?.content || window.location.origin;
    }
    if (!App.CSRF_TOKEN) {
        App.CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.content || '';
    }
    
    // Initialize module
    PeminjamanModule.init();
});
</script>

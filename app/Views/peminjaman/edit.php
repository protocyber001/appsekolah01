<?php
extract($viewData ?? []);
?>

<!-- Header -->
<div class="header-section mb-4">
    <h1 class="h3 mb-0">
        <i class="fas fa-edit text-primary"></i>
        Edit Peminjaman
    </h1>
</div>

<div class="row">
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-header bg-light">
                <h5 class="mb-0">Form Edit Peminjaman</h5>
            </div>
            <div class="card-body">
                <!-- Error Alert -->
                <div id="error-alert" class="alert alert-danger alert-dismissible fade hide" role="alert">
                    <div id="error-message"></div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>

                <!-- Form -->
                <form id="form-edit">
                    <!-- Peminjam Section -->
                    <div class="section mb-4">
                        <h5 class="section-title mb-3">
                            <i class="fas fa-user"></i> Identitas Peminjam
                        </h5>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Peminjam <span class="text-danger">*</span></label>
                                    <div class="position-relative">
                                        <input type="text" 
                                               id="peminjam-search" 
                                               name="peminjam_search"
                                               class="form-control" 
                                               placeholder="Cari nama siswa/guru atau ketik 'guru' untuk lihat semua guru..."
                                               autocomplete="off"
                                               required
                                               value="<?= htmlspecialchars($peminjaman['peminjam_nama'] ?? ''); ?> <?= $peminjaman['peminjam_keterangan'] && $peminjaman['peminjam_keterangan'] !== 'Guru' ? '(' . htmlspecialchars($peminjaman['peminjam_keterangan']) . ')' : ''; ?>">
                                        <input type="hidden" name="peminjam_id" id="peminjam-id" value="<?= (int) $peminjaman['peminjam_id']; ?>" required>
                                        <input type="hidden" name="peminjam_type" id="peminjam-type" value="<?= htmlspecialchars($peminjaman['peminjam_type'] ?? 'siswa'); ?>" required>
                                        
                                        <!-- Autocomplete Dropdown -->
                                        <div id="peminjam-dropdown" 
                                             class="dropdown-list position-absolute w-100 bg-white border rounded mt-1 d-none" 
                                             style="max-height: 300px; overflow-y: auto; z-index: 1000;">
                                            <div id="peminjam-list"></div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Active Peminjaman Warning -->
                                <div id="active-peminjaman-info" class="alert alert-warning d-none mb-3" role="alert">
                                    <i class="fas fa-exclamation-triangle"></i>
                                    <strong>Perhatian:</strong> Siswa ini masih memiliki <span id="active-count">0</span> peminjaman aktif.
                                    <button type="button" class="btn btn-link btn-sm p-0 ms-2" id="btn-view-active">Lihat Detail</button>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Keterangan Peminjam</label>
                                    <input type="text" id="peminjam-kelas" name="peminjam_keterangan" class="form-control" placeholder="Jika ada informasi tambahan" readonly 
                                        value="<?= htmlspecialchars($peminjaman['peminjam_keterangan'] ?? ''); ?>">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Detail Section -->
                    <div class="section mb-4">
                        <h6 class="text-uppercase text-muted mb-3">
                            <i class="fas fa-calendar-alt"></i> Detail Peminjaman
                        </h6>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Tanggal Pinjam <span class="text-danger">*</span></label>
                                <input type="datetime-local" name="tanggal_pinjam" class="form-control" 
                                    value="<?= date('Y-m-d\TH:i', strtotime($peminjaman['tanggal_pinjam'])); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Tanggal Kembali Direncanakan <span class="text-danger">*</span></label>
                                <input type="datetime-local" name="tanggal_kembali_direncanakan" class="form-control"
                                    value="<?= $peminjaman['tanggal_kembali_direncanakan'] ? date('Y-m-d\TH:i', strtotime($peminjaman['tanggal_kembali_direncanakan'])) : ''; ?>">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Keperluan <span class="text-danger">*</span></label>
                            <textarea name="keperluan" class="form-control" rows="3" required><?= htmlspecialchars($peminjaman['keperluan'] ?? ''); ?></textarea>
                            <small class="text-muted">Jelaskan keperluan peminjaman aset ini</small>
                        </div>
                    </div>

                    <!-- Items Section -->
                    <div class="section mb-4">
                        <h6 class="text-uppercase text-muted mb-3">
                            <i class="fas fa-cube"></i> Aset yang Dipinjamkan
                        </h6>

                        <div class="mb-3">
                            <label class="form-label">Pilih Aset <span class="text-danger">*</span></label>
                            <select id="item-select" class="form-select">
                                <option value="">-- Pilih Aset (Tekan Ctrl+Click untuk pilih multiple) --</option>
                                <?php foreach ($inventaris ?? [] as $item): ?>
                                    <option value="<?= (int) $item['id']; ?>" 
                                        data-kode="<?= htmlspecialchars($item['kode_barang']); ?>"
                                        data-nama="<?= htmlspecialchars($item['nama_barang']); ?>"
                                        data-kategori="<?= htmlspecialchars($item['kategori']); ?>">
                                        [<?= htmlspecialchars($item['kode_barang']); ?>] <?= htmlspecialchars($item['nama_barang']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <small class="text-muted d-block mt-1">
                                💡 Tekan <kbd>Ctrl</kbd> + Click untuk memilih multiple aset
                            </small>
                        </div>

                        <!-- Item Table -->
                        <div class="table-responsive">
                            <table class="table table-sm table-hover" id="item-table">
                                <thead class="table-light">
                                    <tr>
                                        <th>Kode</th>
                                        <th>Nama Aset</th>
                                        <th>Kategori</th>
                                        <th class="text-center" style="width: 50px;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="item-tbody">
                                    <!-- Items akan ditambah via JS -->
                                </tbody>
                            </table>
                            <div id="no-items" class="text-center text-muted py-3">
                                Belum ada aset yang dipilih
                            </div>
                        </div>
                        <input type="hidden" name="inventaris_items" id="inventaris-items" value="">
                    </div>

                    <!-- Buttons -->
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Simpan Perubahan
                        </button>
                        <a href="<?= url('/peminjaman/' . $peminjaman['id'] . '/show'); ?>" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Kembali
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Sidebar Info -->
    <div class="col-lg-4">
        <div class="card shadow-sm">
            <div class="card-header bg-light">
                <h5 class="mb-0">Informasi</h5>
            </div>
            <div class="card-body text-muted">
                <small>
                    <strong>ID Peminjaman:</strong> <?= (int) $peminjaman['id']; ?><br>
                    <strong>Status:</strong> <?= htmlspecialchars($peminjaman['status']); ?><br>
                    <strong>Dibuat:</strong> <?= date('d/m/Y H:i', strtotime($peminjaman['created_at'])); ?><br>
                    <strong>Diperbarui:</strong> <?= date('d/m/Y H:i', strtotime($peminjaman['updated_at'])); ?>
                </small>
            </div>
        </div>
    </div>
</div>

<script>
const EditPeminjamanModule = {
    currentItems: [],
    existingItems: <?= json_encode($items ?? []); ?>,
    siswaData: <?= json_encode($siswa ?? []); ?>,

    init() {
        // Deduplicate siswa by ID and TYPE to prevent duplicates from multiple tahun_ajaran
        // Guru entries should NOT be deduplicated against siswa entries (separate ID sequences)
        const seenIds = new Set();
        this.siswaData = this.siswaData.filter(s => {
            // Create unique key combining type and id to prevent guru being removed as duplicate of siswa
            const uniqueKey = `${s.type}_${s.id}`;
            if (seenIds.has(uniqueKey)) return false;
            seenIds.add(uniqueKey);
            return true;
        });
        
        this.loadExistingItems();
        this.attachHandlers();
        this.initAutocomplete();
    },

    loadExistingItems() {
        // Populate items from current peminjaman
        this.existingItems.forEach(item => {
            this.currentItems.push({
                id: item.inventaris_id,
                kode: item.kode_barang,
                nama: item.nama_barang,
                kategori: item.kategori
            });
        });
        this.renderItemTable();
    },

    attachHandlers() {
        // Item select
        const itemSelect = document.getElementById('item-select');
        itemSelect?.addEventListener('change', (e) => {
            const selected = Array.from(e.target.selectedOptions);
            selected.forEach(option => {
                const itemId = parseInt(option.value);
                if (itemId && !this.currentItems.find(i => i.id === itemId)) {
                    this.currentItems.push({
                        id: itemId,
                        kode: option.dataset.kode,
                        nama: option.dataset.nama,
                        kategori: option.dataset.kategori
                    });
                }
            });
            document.getElementById('item-select').value = '';
            this.renderItemTable();
        });

        // Form submission
        document.getElementById('form-edit')?.addEventListener('submit', (e) => {
            e.preventDefault();
            this.submitForm();
        });
    },

    initAutocomplete() {
        const peminjamSearch = document.getElementById('peminjam-search');
        const peminjamId = document.getElementById('peminjam-id');
        const peminjamType = document.getElementById('peminjam-type');
        const peminjamDropdown = document.getElementById('peminjam-dropdown');
        const peminjamList = document.getElementById('peminjam-list');
        const peminjamKelas = document.getElementById('peminjam-kelas');
        const activePeminjamanInfo = document.getElementById('active-peminjaman-info');
        const activeCountSpan = document.getElementById('active-count');

        let debounceTimer;

        peminjamSearch.addEventListener('input', (e) => {
            clearTimeout(debounceTimer);
            const query = e.target.value.trim().toLowerCase();

            if (!query) {
                peminjamDropdown.classList.add('d-none');
                return;
            }

            debounceTimer = setTimeout(() => {
                // Filter siswa dan guru by nama atau kelas, support "guru" keyword
                let filtered;
                if (query === 'guru' || query === 'guru '.substring(0, query.length)) {
                    // Special: if search is "guru", show all gurus
                    filtered = this.siswaData.filter(item => item.type === 'guru');
                } else {
                    // Normal search: filter by nama atau kelas
                    filtered = this.siswaData.filter(item => 
                        (item.nama && item.nama.toLowerCase().includes(query)) ||
                        (item.nama_kelas && item.nama_kelas.toLowerCase().includes(query))
                    );
                }

                if (filtered.length > 0) {
                    peminjamList.innerHTML = filtered.map(item => {
                        const badge = item.type === 'guru' 
                            ? '<span class="badge bg-info ms-2">Guru</span>' 
                            : '<span class="badge bg-primary ms-2">Siswa</span>';
                        return `
                            <div class="dropdown-item cursor-pointer p-2 border-bottom" 
                                 data-id="${item.id}" 
                                 data-nama="${item.nama}"
                                 data-kelas="${item.nama_kelas}"
                                 data-type="${item.type}">
                                <strong>${item.nama}</strong>
                                ${badge}
                                <small class="text-muted d-block">${item.nama_kelas}</small>
                            </div>
                        `;
                    }).join('');
                    peminjamDropdown.classList.remove('d-none');

                    // Handle selection
                    document.querySelectorAll('#peminjam-list .dropdown-item').forEach(item => {
                        item.addEventListener('click', () => {
                            const id = item.dataset.id;
                            const nama = item.dataset.nama;
                            const kelas = item.dataset.kelas;
                            const type = item.dataset.type;

                            peminjamId.value = id;
                            peminjamType.value = type;
                            peminjamSearch.value = nama;
                            peminjamKelas.value = kelas;
                            peminjamDropdown.classList.add('d-none');

                            // Check active peminjaman (siswa only)
                            if (type === 'siswa') {
                                this.checkActivePeminjaman(id);
                            } else {
                                activePeminjamanInfo.classList.add('d-none');
                            }
                        });
                    });
                } else {
                    peminjamList.innerHTML = '<div class="p-2 text-muted">Tidak ada siswa/guru ditemukan</div>';
                    peminjamDropdown.classList.remove('d-none');
                }
            }, 300);
        });

        // Close dropdown when clicking outside
        document.addEventListener('click', function(e) {
            if (!peminjamSearch.contains(e.target) && !peminjamDropdown.contains(e.target)) {
                peminjamDropdown.classList.add('d-none');
            }
        });
    },

    async checkActivePeminjaman(siswaId) {
        try {
            const response = await Api.get(`/api/peminjaman?peminjam_id=${siswaId}&status=dipinjam`);
            
            if (response.success) {
                const activePeminjaman = Array.isArray(response.data) ? response.data : response.data?.items || [];
                const count = activePeminjaman.length;

                const activePeminjamanInfo = document.getElementById('active-peminjaman-info');
                const activeCountSpan = document.getElementById('active-count');

                if (count > 0) {
                    activeCountSpan.textContent = count;
                    activePeminjamanInfo.classList.remove('d-none');
                } else {
                    activePeminjamanInfo.classList.add('d-none');
                }
            }
        } catch (error) {
            console.error('Error checking active peminjaman:', error);
        }
    },

    renderItemTable() {
        const tbody = document.getElementById('item-tbody');
        const noItems = document.getElementById('no-items');
        const itemsInput = document.getElementById('inventaris-items');

        tbody.innerHTML = this.currentItems.map((item, idx) => `
            <tr>
                <td><strong>${item.kode}</strong></td>
                <td>${item.nama}</td>
                <td><small>${item.kategori}</small></td>
                <td class="text-center">
                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="EditPeminjamanModule.removeItem(${idx})">
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            </tr>
        `).join('');

        noItems.classList.toggle('d-none', this.currentItems.length > 0);
        itemsInput.value = JSON.stringify(this.currentItems.map(i => i.id));
    },

    removeItem(index) {
        this.currentItems.splice(index, 1);
        this.renderItemTable();
    },

    async submitForm() {
        const form = document.getElementById('form-edit');
        const errAlert = document.getElementById('error-alert');
        const errMsg = document.getElementById('error-message');
        const peminjamId = document.getElementById('peminjam-id');
        const peminjamType = document.getElementById('peminjam-type');

        // Validate peminjam selected
        if (!peminjamId.value) {
            errMsg.innerHTML = 'Pilih siswa peminjam terlebih dahulu';
            errAlert.classList.remove('hide');
            return;
        }

        if (this.currentItems.length === 0) {
            errMsg.innerHTML = 'Minimal pilih 1 aset untuk dipinjamkan';
            errAlert.classList.remove('hide');
            return;
        }

        const formData = {
            peminjam_id: peminjamId.value,
            peminjam_type: peminjamType.value || 'siswa',
            tanggal_pinjam: form.querySelector('[name="tanggal_pinjam"]').value,
            tanggal_kembali_direncanakan: form.querySelector('[name="tanggal_kembali_direncanakan"]').value,
            keperluan: form.querySelector('[name="keperluan"]').value,
            inventaris_items: JSON.stringify(this.currentItems.map(i => i.id)),
            csrf_token: document.querySelector('meta[name="csrf-token"]')?.content || ''
        };

        const response = await Api.post('/peminjaman/<?= $peminjaman['id']; ?>/update', formData);

        if (response.success) {
            UI.toast('Peminjaman berhasil diperbarui', 'success');
            setTimeout(() => {
                window.location.href = '/peminjaman/<?= $peminjaman['id']; ?>/show';
            }, 1500);
        } else {
            errMsg.innerHTML = response.message || 'Gagal menyimpan peminjaman';
            errAlert.classList.remove('hide');
        }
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
    
    EditPeminjamanModule.init();
});
</script>

<style>
.dropdown-list {
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    background: white;
    border: 1px solid #ddd;
    border-radius: 0.375rem;
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
    z-index: 1000;
    max-height: 300px;
    overflow-y: auto;
    margin-top: 0.25rem;
}

.dropdown-list .dropdown-item {
    cursor: pointer;
}

.dropdown-list .dropdown-item:hover {
    background-color: #f8f9fa;
}

.dropdown-list .dropdown-item.active {
    background-color: #e7f1ff;
    color: #0c63e4;
}

#peminjam-search {
    position: relative;
}

#peminjam-search + .dropdown-list {
    width: 100%;
}
</style>

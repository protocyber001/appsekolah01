<?php
extract($viewData ?? []);
?>

<!-- Header -->
<div class="header-section mb-4">
    <h1 class="h3 mb-0">
        <i class="fas fa-plus text-primary"></i>
        Tambah Peminjaman Aset
    </h1>
</div>

<!-- Form -->
<div class="card shadow-sm">
    <div class="card-body">
        <form id="form-peminjaman" method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? ''; ?>">

            <!-- Identitas Peminjam -->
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
                                       required>
                                <input type="hidden" id="peminjam-id" name="peminjam_id" required>
                                <input type="hidden" id="peminjam-type" name="peminjam_type" required>
                                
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
                            <input type="text" id="peminjam-kelas" name="peminjam_keterangan" class="form-control" placeholder="Jika ada informasi tambahan" readonly>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">Tanggal Pinjam <span class="text-danger">*</span></label>
                            <input type="datetime-local" name="tanggal_pinjam" class="form-control" required>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">Tanggal Kembali Direncanakan</label>
                            <input type="datetime-local" name="tanggal_kembali_direncanakan" class="form-control">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Detail Peminjaman -->
            <div class="section mb-4">
                <h5 class="section-title mb-3">
                    <i class="fas fa-boxes"></i> Detail Aset yang Dipinjam
                </h5>

                <div class="mb-3">
                    <label class="form-label">Keperluan <span class="text-danger">*</span></label>
                    <textarea name="keperluan" class="form-control" rows="2" required placeholder="Jelaskan keperluan peminjaman aset..."></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label">Pilih Aset <span class="text-danger">*</span></label>
                    <select id="inventaris-select" class="form-select" multiple>
                        <option value="">-- Pilih Aset (Bisa Lebih dari 1) --</option>
                        <?php foreach ($inventaris ?? [] as $item): ?>
                            <option value="<?= (int) $item['id']; ?>" data-kode="<?= htmlspecialchars($item['kode_barang']); ?>" data-nama="<?= htmlspecialchars($item['nama_barang']); ?>" data-kondisi="<?= htmlspecialchars($item['kondisi']); ?>">
                                [<?= htmlspecialchars($item['kode_barang']); ?>] <?= htmlspecialchars($item['nama_barang']); ?> (<?= htmlspecialchars($item['kategori']); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <small class="form-text text-muted d-block mt-2">Tahan Ctrl untuk pilih lebih dari satu</small>
                </div>

                <!-- Selected Items Table -->
                <div id="selected-items-container" class="d-none">
                    <h6 class="mb-2">Aset yang Dipilih:</h6>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Kode</th>
                                    <th>Nama Aset</th>
                                    <th>Kondisi Saat Pinjam</th>
                                    <th class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="selected-items-table">
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Error Messages -->
            <div id="error-messages" class="alert alert-danger d-none">
                <ul class="mb-0"></ul>
            </div>

            <!-- Buttons -->
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Simpan Peminjaman
                </button>
                <a href="<?= url('/peminjaman'); ?>" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Batal
                </a>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Ensure App.BASE_URL is set up (fallback to meta tag if not already done)
    if (!App.BASE_URL) {
        App.BASE_URL = document.querySelector('meta[name="base-url"]')?.content || window.location.origin;
    }
    if (!App.CSRF_TOKEN) {
        App.CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.content || '';
    }

    // ===== AUTOCOMPLETE PEMINJAM (Siswa & Guru) =====
    let siswaData = <?= json_encode($siswa ?? []); ?>;
    
    const peminjamSearch = document.getElementById('peminjam-search');
    const peminjamId = document.getElementById('peminjam-id');
    const peminjamType = document.getElementById('peminjam-type');
    const peminjamDropdown = document.getElementById('peminjam-dropdown');
    const peminjamList = document.getElementById('peminjam-list');
    const peminjamKelas = document.getElementById('peminjam-kelas');
    const activePeminjamanInfo = document.getElementById('active-peminjaman-info');
    const activeCountSpan = document.getElementById('active-count');

    let debounceTimer;
    let selectedPeminjam = null;

    // Filter dan tampilkan dropdown suggestions (support siswa & guru)
    peminjamSearch.addEventListener('input', function(e) {
        clearTimeout(debounceTimer);
        const query = this.value.trim().toLowerCase();

        if (!query) {
            peminjamDropdown.classList.add('d-none');
            peminjamId.value = '';
            peminjamType.value = '';
            peminjamKelas.value = '';
            activePeminjamanInfo.classList.add('d-none');
            selectedPeminjam = null;
            return;
        }

        debounceTimer = setTimeout(() => {
            // Filter berdasarkan nama atau kelas, support "guru" keyword untuk show all gurus
            let filtered;
            if (query === 'guru' || query === 'guru '.substring(0, query.length)) {
                // Special: if search is "guru", show all gurus
                filtered = siswaData.filter(item => item.type === 'guru');
            } else {
                // Normal search: filter by nama atau kelas
                filtered = siswaData.filter(item => 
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
                    item.addEventListener('click', function() {
                        const id = this.dataset.id;
                        const nama = this.dataset.nama;
                        const kelas = this.dataset.kelas;
                        const type = this.dataset.type;

                        selectedPeminjam = { id, nama, kelas, type };
                        peminjamId.value = id;
                        peminjamType.value = type;
                        peminjamSearch.value = nama;
                        peminjamKelas.value = kelas;
                        peminjamDropdown.classList.add('d-none');

                        // Check active peminjaman (hanya untuk siswa)
                        if (type === 'siswa') {
                            checkActivePeminjaman(id);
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

    // Check for active peminjaman (siswa only)
    async function checkActivePeminjaman(siswaId) {
        try {
            // Get peminjaman by filter status=dipinjam for this siswa
            const response = await Api.get(`/api/peminjaman?peminjam_id=${siswaId}&status=dipinjam`);
            
            if (response.success) {
                const activePeminjaman = Array.isArray(response.data) ? response.data : response.data?.items || [];
                const count = activePeminjaman.length;

                if (count > 0) {
                    activeCountSpan.textContent = count;
                    activePeminjamanInfo.classList.remove('d-none');
                } else {
                    activePeminjamanInfo.classList.add('d-none');
                }
            } else {
                activePeminjamanInfo.classList.add('d-none');
            }
        } catch (error) {
            console.error('Error checking active peminjaman:', error);
            activePeminjamanInfo.classList.add('d-none');
        }
    }

    // Close dropdown when clicking outside
    document.addEventListener('click', function(e) {
        if (!peminjamSearch.contains(e.target) && !peminjamDropdown.contains(e.target)) {
            peminjamDropdown.classList.add('d-none');
        }
    });

    // ===== END AUTOCOMPLETE PEMINJAM =====
    
    const form = document.getElementById('form-peminjaman');
    const inventarisSelect = document.getElementById('inventaris-select');
    const selectedItemsContainer = document.getElementById('selected-items-container');
    const selectedItemsTable = document.getElementById('selected-items-table');

    // Track selected items
    let selectedItems = {};

    inventarisSelect.addEventListener('change', function() {
        selectedItems = {};
        Array.from(this.selectedOptions).forEach(option => {
            selectedItems[option.value] = {
                id: option.value,
                kode: option.dataset.kode,
                nama: option.dataset.nama,
                kondisi: option.dataset.kondisi,
            };
        });

        if (Object.keys(selectedItems).length > 0) {
            selectedItemsContainer.classList.remove('d-none');
            renderSelectedItems();
        } else {
            selectedItemsContainer.classList.add('d-none');
        }
    });

    function renderSelectedItems() {
        selectedItemsTable.innerHTML = Object.values(selectedItems).map(item => `
            <tr>
                <td>${item.kode}</td>
                <td>${item.nama}</td>
                <td>
                    <input type="hidden" name="inventaris_items[]" value='${JSON.stringify(item)}' class="item-json">
                    <span class="badge bg-info">${item.kondisi}</span>
                </td>
                <td class="text-center">
                    <button type="button" class="btn btn-xs btn-danger btn-remove-item" data-id="${item.id}">
                        <i class="fas fa-x"></i>
                    </button>
                </td>
            </tr>
        `).join('');

        document.querySelectorAll('.btn-remove-item').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                delete selectedItems[btn.dataset.id];
                // Deselect from multi-select
                Array.from(inventarisSelect.options).forEach(opt => {
                    if (opt.value === btn.dataset.id) opt.selected = false;
                });
                inventarisSelect.dispatchEvent(new Event('change'));
            });
        });
    }

    form.addEventListener('submit', async function(e) {
        e.preventDefault();

        // Validate peminjam selected
        if (!peminjamId.value) {
            UI.toast('Pilih siswa peminjam terlebih dahulu', 'warning');
            peminjamSearch.focus();
            return;
        }

        // Validate inventaris selected
        if (Object.keys(selectedItems).length === 0) {
            UI.toast('Pilih minimal 1 item aset untuk dipinjam', 'warning');
            return;
        }

        const formData = new FormData(form);

        // Add selected items as JSON array
        const itemsArray = Object.values(selectedItems).map(item => ({
            inventaris_id: item.id,
            kondisi: item.kondisi
        }));
        formData.set('inventaris_items', JSON.stringify(itemsArray));

        const btn = form.querySelector('[type="submit"]');
        const errorDiv = document.getElementById('error-messages');
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Loading...';

        try {
            const response = await Api.post('/peminjaman/tambah', Object.fromEntries(formData));

            if (response.success) {
                UI.toast('Peminjaman berhasil dibuat', 'success');
                setTimeout(() => {
                    window.location.href = '/peminjaman/' + response.data.id + '/show';
                }, 1500);
            } else {
                if (response.errors) {
                    errorDiv.classList.remove('d-none');
                    const list = errorDiv.querySelector('ul');
                    list.innerHTML = '';
                    Object.values(response.errors).forEach(msg => {
                        list.innerHTML += '<li>' + msg + '</li>';
                    });
                } else {
                    UI.toast(response.message || 'Gagal membuat peminjaman', 'danger');
                }
            }
        } catch (error) {
            UI.toast('Error: ' + error.message, 'danger');
        } finally {
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-save"></i> Simpan Peminjaman';
        }
    });

    // Set default tanggal pinjam to now
    const now = new Date();
    const dateInput = form.querySelector('input[name="tanggal_pinjam"]');
    dateInput.value = now.toISOString().slice(0, 16);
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

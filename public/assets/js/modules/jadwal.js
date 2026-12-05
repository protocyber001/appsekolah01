/**
 * ═══════════════════════════════════════════════════════════════════════════
 * JadwalModule — JavaScript untuk Halaman Jadwal Pelajaran
 * ═══════════════════════════════════════════════════════════════════════════
 * Menangani:
 * 1. Toggle view: tabel vs grid
 * 2. Filter jadwal (AJAX)
 * 3. Render grid Senin-Sabtu × slot jam
 * 4. CRUD operations (hapus, form submit)
 * 5. Validasi form real-time
 * 
 * ATURAN:
 * ✓ Semua AJAX via Api.get() / Api.post() dari global/api.js
 * ✗ DILARANG fetch() langsung di module ini
 * ✓ Semua UI feedback via UI.toast() dari global/ui.js
 * ═════════════════════════════════════════════════════════════════════════���═
 */

const JadwalModule = {
    
    // ── STATE ────────────────────────────────────────────────────────────────
    currentData: [],
    currentFilter: {},
    lockedFilter: {},   // filter permanen yang tidak bisa diubah client (kelas siswa)
    currentView: 'tabel', // 'tabel' atau 'grid'
    userRole: '',
    kelasList: [],
    mapelList: [],
    tahunAjaranList: [],

    // ── INITIALIZATION ───────────────────────────────────────────────────────
    init() {
        console.log('🚀 JadwalModule: Initializing...');
        
        // Baca dataset dari DOM
        const app = document.getElementById('jadwal-app');
        if (app) {
            this.userRole = app.dataset.role || '';
            this.kelasList = this.parseJSON(app.dataset.kelas) || [];
            this.mapelList = this.parseJSON(app.dataset.mapel) || [];
            this.tahunAjaranList = this.parseJSON(app.dataset.tahunAjaran) || [];
            this.currentFilter = this.parseJSON(app.dataset.currentFilter) || {};
            // lockedFilter: filter yang tidak boleh diubah (dipakai untuk siswa — kelas & tahun ajaran)
            this.lockedFilter = this.parseJSON(app.dataset.lockedFilter) || {};
        }

        // Pasang event listeners
        this.attachEventListeners();
        
        // Set view default ke GRID
        this.setActiveView('grid');
        this.currentView = 'grid';
        this.loadJadwal();
        
        console.log('✅ JadwalModule: Ready', { 
            userRole: this.userRole, 
            filter: this.currentFilter 
        });
    },

    parseJSON(str) {
        try {
            return str ? JSON.parse(str) : null;
        } catch (e) {
            console.warn('⚠️ JadwalModule: Invalid JSON:', str);
            return null;
        }
    },

    // ── EVENT LISTENERS ──────────────────────────────────────────────────────
    attachEventListeners() {
        // Toggle view buttons
        const btnViewTabel = document.getElementById('btn-view-tabel');
        const btnViewGrid = document.getElementById('btn-view-grid');
        
        if (btnViewTabel) {
            btnViewTabel.addEventListener('click', () => this.switchView('tabel'));
        }
        if (btnViewGrid) {
            btnViewGrid.addEventListener('click', () => this.switchView('grid'));
        }

        // Filter buttons
        const btnApplyFilter = document.getElementById('btn-apply-filter');
        const btnResetFilter = document.getElementById('btn-reset-filter');
        
        if (btnApplyFilter) {
            btnApplyFilter.addEventListener('click', () => this.applyFilter());
        }
        if (btnResetFilter) {
            btnResetFilter.addEventListener('click', () => this.resetFilter());
        }

        // Filter select changes - auto apply filter
        const filterKelas = document.getElementById('filter-kelas');
        const filterHari = document.getElementById('filter-hari');
        const filterTahunAjaran = document.getElementById('filter-tahun-ajaran');
        
        if (filterKelas) {
            filterKelas.addEventListener('change', () => this.applyFilter());
        }
        if (filterHari) {
            filterHari.addEventListener('change', () => this.applyFilter());
        }
        if (filterTahunAjaran) {
            filterTahunAjaran.addEventListener('change', () => this.applyFilter());
        }

        // Tombol tambah jadwal modal
        const btnTambahJadwal = document.getElementById('btn-tambah-jadwal');
        if (btnTambahJadwal) {
            btnTambahJadwal.addEventListener('click', () => this.openModalJadwal());
        }

        // Tombol edit jadwal modal
        document.addEventListener('click', (e) => {
            if (e.target.closest('.btn-edit-jadwal')) {
                const btn = e.target.closest('.btn-edit-jadwal');
                const id = btn.dataset.id;
                this.openModalJadwal(id);
            }
        });

        // Tombol tambah jadwal dari grid (empty slot)
        document.addEventListener('click', (e) => {
            if (e.target.closest('.btn-tambah-slot')) {
                const btn = e.target.closest('.btn-tambah-slot');
                this.openModalJadwal(null, {
                    hari: btn.dataset.hari,
                    jam_mulai: btn.dataset.jamMulai,
                    kelas_id: btn.dataset.kelasId,
                    tahun_ajaran_id: btn.dataset.tahunAjaranId
                });
            }
        });

        // Tombol hapus jadwal (soft delete)
        document.addEventListener('click', (e) => {
            if (e.target.closest('.btn-hapus')) {
                const btn = e.target.closest('.btn-hapus');
                const id = btn.dataset.id;
                const nama = btn.dataset.nama;
                this.confirmGudang(id, nama);
            }
        });

        // Tombol duplikat jadwal
        document.addEventListener('click', (e) => {
            if (e.target.closest('.btn-duplikat-jadwal')) {
                const btn = e.target.closest('.btn-duplikat-jadwal');
                const id = btn.dataset.id;
                this.openModalDuplikat(id);
            }
        });

        // Form submission
        const formJadwal = document.getElementById('form-jadwal');
        if (formJadwal) {
            formJadwal.addEventListener('submit', (e) => {
                e.preventDefault();
                this.submitForm();
            });
            
            // Real-time preview untuk form create/edit
            formJadwal.addEventListener('input', () => this.updatePreview());

            // Clear benturan info saat user ubah field terkait
            ['jam_mulai', 'jam_selesai', 'guru_id'].forEach(name => {
                const el = formJadwal.querySelector(`[name="${name}"]`);
                if (el) {
                    el.addEventListener('change', () => this.removeBenturanInfo());
                }
            });

            // Populate mapel dropdown saat kelas diubah
            const kelasSelect = formJadwal.querySelector('[name="kelas_id"]');
            if (kelasSelect) {
                kelasSelect.addEventListener('change', () => this.populateMapelDropdown());
            }

            // Populate guru dropdown saat mapel diubah
            const mapelSelect = formJadwal.querySelector('[name="mapel_id"]');
            if (mapelSelect) {
                mapelSelect.addEventListener('change', () => this.populateGuruDropdown());
            }
        }

        // Modal confirm delete
        const confirmDeleteBtn = document.getElementById('confirm-delete-btn');
        if (confirmDeleteBtn) {
            confirmDeleteBtn.addEventListener('click', () => this.pindahKeGudang());
        }

        // Modal jadwal close buttons
        const modalJadwal = document.getElementById('modal-jadwal');
        if (modalJadwal) {
            modalJadwal.querySelectorAll('[data-action="close"]').forEach(btn => {
                btn.addEventListener('click', () => modalJadwal.classList.remove('active'));
            });
            modalJadwal.addEventListener('click', (e) => {
                if (e.target === modalJadwal) modalJadwal.classList.remove('active');
            });
        }

        // Modal jadwal form submit
        const btnSubmitJadwal = document.getElementById('btn-submit-jadwal');
        if (btnSubmitJadwal) {
            btnSubmitJadwal.addEventListener('click', () => this.submitJadwalForm());
        }

        // Modal hapus close buttons
        const modalHapus = document.getElementById('modal-hapus');
        if (modalHapus) {
            modalHapus.querySelectorAll('[data-action="close"]').forEach(btn => {
                btn.addEventListener('click', () => modalHapus.classList.remove('active'));
            });
            // Close on overlay click
            modalHapus.addEventListener('click', (e) => {
                if (e.target === modalHapus) modalHapus.classList.remove('active');
            });
        }

        // Modal duplikat handlers
        const modalDuplikat = document.getElementById('modal-duplikat');
        if (modalDuplikat) {
            modalDuplikat.querySelectorAll('[data-action="close"]').forEach(btn => {
                btn.addEventListener('click', () => modalDuplikat.classList.remove('active'));
            });
            // Close on overlay click
            modalDuplikat.addEventListener('click', (e) => {
                if (e.target === modalDuplikat) modalDuplikat.classList.remove('active');
            });
            // Confirm button
            const btnConfirm = document.getElementById('confirm-duplikat-btn');
            if (btnConfirm) {
                btnConfirm.addEventListener('click', () => this.confirmDuplikat());
            }
        }

        // Klik kotak jadwal di grid -> popup detail
        document.addEventListener('click', (e) => {
            const item = e.target.closest('.jadwal-item-google');
            if (item) {
                this.showDetailPopup(item.dataset);
                return;
            }
            // Klik overlay/tombol tutup -> hilangkan popup
            if (e.target.closest('#jadwal-detail-close')
                || e.target.id === 'jadwal-detail-overlay') {
                const overlay = document.getElementById('jadwal-detail-overlay');
                if (overlay) overlay.remove();
            }
        });
    },

    // ── VIEW SWITCHING ───────────────────────────────────────────────────────
    switchView(viewType) {
        this.currentView = viewType;
        this.setActiveView(viewType);
        
        // Render view sesuai dengan data yang sudah ada
        this.renderCurrentView();
        
        console.log(`✅ Switched to ${viewType} view`);
    },

    setActiveView(viewType) {
        const btnTabel = document.getElementById('btn-view-tabel');
        const btnGrid = document.getElementById('btn-view-grid');
        const viewTabel = document.getElementById('view-tabel');
        const viewGrid = document.getElementById('view-grid');

        if (btnTabel && btnGrid && viewTabel && viewGrid) {
            // Toggle button states
            btnTabel.classList.toggle('active', viewType === 'tabel');
            btnGrid.classList.toggle('active', viewType === 'grid');
            
            // Toggle view visibility using CSS class
            viewTabel.classList.toggle('hidden', viewType !== 'tabel');
            viewGrid.classList.toggle('hidden', viewType !== 'grid');
        }
    },

    // ── DATA LOADING & FILTERING ─────────────────────────────────────────────
    loadJadwal(forceApiCall = false) {
        // Check if jadwal data sudah ada di dataset (dari initial page load)
        // Tapi JANGAN gunakan cached data jika sudah ada filter aktif
        const hasActiveFilter = Object.keys(this.currentFilter).length > 0;
        
        const app = document.getElementById('jadwal-app');
        if (!forceApiCall && !hasActiveFilter && app && app.dataset.jadwal) {
            try {
                const initialData = JSON.parse(app.dataset.jadwal);
                this.currentData = initialData || [];
                this.renderCurrentView();
                console.log('✅ Loaded jadwal from dataset:', this.currentData.length, 'items');
                return;
            } catch (e) {
                console.warn('⚠️ Failed to parse initial jadwal data:', e);
            }
        }
        
        // Jika data tidak ada di dataset atau ada filter, fetch dari API
        this.showLoading(true);
        
        // Build query parameters
        const params = {};
        if (this.currentFilter.kelas_id) params.kelas_id = this.currentFilter.kelas_id;
        if (this.currentFilter.guru_id) params.guru_id = this.currentFilter.guru_id;
        if (this.currentFilter.hari) params.hari = this.currentFilter.hari;
        if (this.currentFilter.tahun_ajaran_id) params.tahun_ajaran_id = this.currentFilter.tahun_ajaran_id;
        
        const queryString = new URLSearchParams(params).toString();
        const url = `/api/jadwal${queryString ? '?' + queryString : ''}`;
        
        console.log('🔄 Fetching jadwal from API:', url, 'with filter:', this.currentFilter);
        
        Api.get(url)
            .then(response => {
                if (response.success) {
                    this.currentData = response.data || [];
                    this.renderCurrentView();
                    console.log('✅ Loaded jadwal from API:', this.currentData.length, 'items');
                } else {
                    UI.toast('error', response.message || 'Gagal memuat jadwal');
                    console.error('❌ API error:', response.message);
                }
            })
            .catch(error => {
                console.error('❌ JadwalModule: Load error:', error);
                UI.toast('error', 'Gagal memuat jadwal. Silakan coba lagi.');
            })
            .finally(() => {
                this.showLoading(false);
            });
    },

    applyFilter() {
        const filterKelas = document.getElementById('filter-kelas');
        const filterHari = document.getElementById('filter-hari');
        const filterTahunAjaran = document.getElementById('filter-tahun-ajaran');

        // Mulai dari lockedFilter (untuk siswa berisi kelas_id & tahun_ajaran_id yang terkunci)
        this.currentFilter = { ...this.lockedFilter };
        
        // Kelas filter: HANYA admin yang bisa ubah
        if (filterKelas?.value && this.userRole === 'admin') {
            this.currentFilter.kelas_id = filterKelas.value;
        }
        
        // Hari filter: SEMUA role (admin, guru, siswa) boleh ubah
        if (filterHari?.value) {
            this.currentFilter.hari = filterHari.value;
        }
        
        // Tahun ajaran: admin bisa ubah; siswa/guru hanya boleh jika belum ada di lockedFilter
        if (filterTahunAjaran?.value && !this.lockedFilter.tahun_ajaran_id) {
            this.currentFilter.tahun_ajaran_id = filterTahunAjaran.value;
        }

        console.log('🔄 Filter updated:', this.currentFilter);
        
        // Reload data dengan filter baru
        this.loadJadwal(true); // force API call untuk reload
    },

    resetFilter() {
        // Reset form filter
        const filterKelas = document.getElementById('filter-kelas');
        const filterHari = document.getElementById('filter-hari');
        const filterTahunAjaran = document.getElementById('filter-tahun-ajaran');
        
        if (filterKelas && this.userRole === 'admin') {
            filterKelas.value = '';
        }
        if (filterHari) {
            filterHari.value = '';
        }
        if (filterTahunAjaran) {
            // Set ke tahun ajaran aktif jika ada
            const tahunAktif = this.tahunAjaranList.find(ta => ta.is_active);
            filterTahunAjaran.value = tahunAktif ? tahunAktif.id : '';
        }

        // Reset ke lockedFilter (bukan {}) — siswa tetap terkunci ke kelasnya
        this.currentFilter = { ...this.lockedFilter };
        this.loadJadwal();
    },

    // ── RENDERING ────────────────────────────────────────────────────────────
    
    /**
     * Update filter state class untuk adjust item width
     * - single-class: filter hanya 1 kelas specific
     * - all-classes: filter semua kelas (empty kelas_id)
     */
    updateFilterStateClass() {
        const container = document.getElementById('jadwal-grid-body');
        if (!container) return;
        
        const filterKelas = document.getElementById('filter-kelas');
        const hasSingleClassFilter = filterKelas?.value && filterKelas.value !== '';
        
        console.log('📊 Filter state:', { hasSingleClassFilter, kelasId: filterKelas?.value });
        
        // Remove both classes first
        container.classList.remove('jadwal-grid-single-class', 'jadwal-grid-all-classes');
        
        // Apply appropriate class
        if (hasSingleClassFilter) {
            container.classList.add('jadwal-grid-single-class');
        } else {
            container.classList.add('jadwal-grid-all-classes');
        }
    },

    renderCurrentView() {
        // Update filter state class sebelum render
        this.updateFilterStateClass();
        
        if (this.currentView === 'tabel') {
            this.renderTabel();
        } else if (this.currentView === 'grid') {
            // Use GridV2 (table-based header) by default
            this.renderGridV2();
        }
    },

    renderTabel() {
        const tbody = document.getElementById('jadwal-tabel-body');
        if (!tbody) return;

        if (this.currentData.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="6" class="text-center py-4 text-muted">
                        📭 Tidak ada jadwal ditemukan
                    </td>
                </tr>
            `;
            return;
        }

        const rows = this.currentData.map(jadwal => {
            const editBtn = this.userRole === 'admin' 
                ? `<button type="button" class="btn btn-sm btn-warning btn-edit-jadwal" data-id="${jadwal.id}" title="Edit">✏️</button>`
                : '';
            
            const deleteBtn = this.userRole === 'admin' 
                ? `<button type="button" class="btn btn-sm btn-outline-danger btn-hapus" 
                           data-id="${jadwal.id}" 
                           data-nama="${jadwal.hari} ${jadwal.jam_mulai} - ${jadwal.nama_kelas}" 
                           title="Pindah ke Gudang">🗑️</button>`
                : '';

            const actionCol = this.userRole === 'admin' 
                ? `<td><div class="btn-group-sm">${editBtn} ${deleteBtn}</div></td>`
                : '';

            return `
                <tr data-id="${jadwal.id}">
                    <td><span class="badge bg-primary">${jadwal.hari}</span></td>
                    <td>
                        <strong>${jadwal.jam_mulai}</strong><br>
                        <small class="text-muted">${jadwal.jam_selesai}</small>
                    </td>
                    <td>
                        <strong>${jadwal.nama_kelas}</strong><br>
                        <small class="text-muted">Kelas ${jadwal.tingkat}</small>
                    </td>
                    <td>
                        <strong>${jadwal.nama_mapel}</strong><br>
                        <small class="text-muted">${jadwal.kode_mapel}</small>
                    </td>
                    <td><strong>${jadwal.nama_guru}</strong></td>
                    <td>${jadwal.ruang || '<span class="text-muted">-</span>'}</td>
                    ${actionCol}
                </tr>
            `;
        }).join('');

        tbody.innerHTML = rows;
    },

    renderGrid() {
        const container = document.getElementById('jadwal-grid-body');
        if (!container) return;

        const hariList = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        const startHour = 7;
        const endHour = 18;
        const pixelsPerHour = 80; // height untuk 1 jam (60 minutes)
        const pixelsPerMinute = pixelsPerHour / 60;

        // Helper: convert time string HH:MM:SS to minutes from startHour
        const timeToMinutes = (timeStr) => {
            const [hours, minutes] = timeStr.substring(0, 5).split(':').map(Number);
            return (hours - startHour) * 60 + minutes;
        };

        // Helper: calculate height in pixels
        const calculateHeight = (jamMulai, jamSelesai) => {
            const startMin = timeToMinutes(jamMulai);
            const endMin = timeToMinutes(jamSelesai);
            return Math.max(50, (endMin - startMin) * pixelsPerMinute);
        };

        // Helper: calculate top position
        const calculateTop = (jamMulai) => {
            return timeToMinutes(jamMulai) * pixelsPerMinute;
        };

        let html = `
            <!-- Main wrapper with scrollable area -->
            <div style="display: flex; height: 100%;">
                <!-- Fixed time track column (left side) -->
                <div style="
                    width: 80px;
                    flex-shrink: 0;
                    border-right: 1px solid #ddd;
                    background: #f8f9fa;
                    display: flex;
                    flex-direction: column;
                ">
                    <!-- Header placeholder for time track -->
                    <div style="
                        height: 56px;
                        flex-shrink: 0;
                        border-bottom: 1px solid #ddd;
                    "></div>
                    
                    <!-- Time labels (scrolls vertically with content) -->
                    <div style="flex: 1; overflow-y: auto;">
        `;

            // Generate time labels
            for (let h = startHour; h <= endHour; h++) {
                const timeLabel = h.toString().padStart(2, '0') + ':00';
                html += `
                    <div style="
                        height: ${pixelsPerHour}px;
                        border-bottom: 1px solid #eee;
                        padding: 4px;
                        font-size: 11px;
                        color: #666;
                        text-align: center;
                    ">
                        ${timeLabel}
                    </div>
                `;
            }

            html += `</div></div>`;

            <!-- Scrollable content area (both header dan grid) -->
            html += `
            <div style="flex: 1; display: flex; flex-direction: column; overflow-x: auto;">
                <!-- Header Row dengan nama hari -->
                <div style="
                    display: flex;
                    flex-shrink: 0;
                    background: #f8f9fa;
                    border-bottom: 1px solid #ddd;
                    height: 56px;
                ">
        `;

            // Generate day headers
            hariList.forEach((hari) => {
                html += `
                    <div style="
                        flex: 1;
                        min-width: 800px;
                        border-right: 1px solid #ddd;
                        padding: 12px;
                        background: #f8f9fa;
                        font-weight: bold;
                        text-align: center;
                        font-size: 13px;
                        color: #333;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                    ">
                        ${hari}
                    </div>
                `;
            });

            html += `</div>`;

            // Days columns grid (scroll handled by outer parent)
            html += `<div style="display: flex; flex: 1; overflow-y: auto;">`;

        hariList.forEach((hari, dayIdx) => {
            const dayJadwal = this.currentData.filter(j => j.hari === hari);
            
            // Calculate column width and handle overlaps
            const columns = this.calculateEventColumns(dayJadwal);
            const maxCols = Math.max(1, columns.length);  // Number of columns, not items per column

            html += `
                <div class="day-column"
                     data-hari="${hari}"
                     style="
                    flex: 1;
                    min-width: 800px;
                    border-right: 1px solid #ddd;
                    position: relative;
                    padding-top: 0;
                    overflow: visible;
                ">
                    <!-- Time grid background -->
                    <div style="position: relative; height: ${(endHour - startHour) * pixelsPerHour}px; overflow: visible;">
            `;

            // Grid lines for each hour
            for (let h = startHour; h <= endHour; h++) {
                html += `
                    <div style="
                        position: absolute;
                        top: ${(h - startHour) * pixelsPerHour}px;
                        left: 0;
                        right: 0;
                        height: 1px;
                        background: #eee;
                    "></div>
                `;
            }

            // Render events with overlap handling
            columns.forEach((colEvents, colIdx) => {
                const colWidth = 100 / maxCols;
                colEvents.forEach(j => {
                    const top = calculateTop(j.jam_mulai);
                    const height = calculateHeight(j.jam_mulai, j.jam_selesai);
                    
                    html += `
                        <div class="jadwal-item-google" 
                             data-id="${j.id}"
                             data-hari="${j.hari}"
                             data-jam-mulai="${j.jam_mulai}"
                             data-jam-selesai="${j.jam_selesai}"
                             data-kelas="${j.nama_kelas}"
                             data-mapel="${j.nama_mapel}"
                             data-guru="${j.nama_guru}"
                             draggable="true"
                             style="
                                 position: absolute;
                                 left: calc(${colIdx * colWidth}% + 2px);
                                 top: ${top}px;
                                 width: calc(${colWidth}% - 4px);
                                 height: ${height}px;
                                 background: #1e88e5;
                                 color: white;
                                 border-radius: 4px;
                                 padding: 6px;
                                 font-size: 12px;
                                 overflow: hidden;
                                 box-shadow: 0 2px 4px rgba(0,0,0,0.1);
                                 z-index: 10;
                                 display: flex;
                                 flex-direction: column;
                                 justify-content: center;
                                 align-items: center;
                                 user-select: none;
                                 cursor: default;
                             ">
                            <small style="font-weight: bold; text-align: center; line-height: 18px; word-break: break-word;">
                                ${j.nama_kelas}<br>${j.kode_mapel}
                            </small>
                        </div>
                    `;
                });
            });

            // Empty time slots (add buttons for admin)
            if (this.userRole === 'admin') {
                html += this.renderEmptySlotsForDay(hari, startHour, endHour, pixelsPerHour, pixelsPerMinute);
            }

            html += `
                    </div>
                </div>
            `;
        });

        html += `</div></div></div>`;
        container.innerHTML = html;
        
        // Setup drag-and-drop untuk events
        this.setupGridDragListeners();
    },

    /**
     * Grid V2: Menggunakan TABLE untuk header yang rapi dengan alignment sempurna
     * Kombinasi hybrid: tabel header + div layer untuk jadwal items
     */
    /**
     * Grid V2: Proper TABLE responsive dengan <thead> + <tbody>
     * Row per JAM, Kolom per HARI, Items positioned absolutely dalam cell
     * Column width dinamis berdasarkan max overlapping items per hari
     */
    renderGridV2() {
        const container = document.getElementById('jadwal-grid-body');
        if (!container) return;

        const hariList = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        const startHour = 7;
        const endHour = 18;
        const pixelsPerHour = 80;
        const pixelsPerMinute = pixelsPerHour / 60;
        
        // DEBUG: Log jadwal per hari
        console.group('🎯 GridV2: Proper TABLE Rendering');
        console.log('Total jadwal:', this.currentData.length);
        const jadwalPerHari = {};
        const maxColsPerHari = {}; // Track max overlapping columns per hari
        
        hariList.forEach(hari => {
            const dayJadwal = this.currentData.filter(j => j.hari === hari);
            jadwalPerHari[hari] = dayJadwal.length;
            
            // Calculate max overlapping columns for this hari
            const columns = this.calculateEventColumns(dayJadwal);
            maxColsPerHari[hari] = Math.max(1, columns.length);
        });
        
        console.table(jadwalPerHari);
        console.log('Max columns per hari:', maxColsPerHari);
        console.groupEnd();

        // Helper functions
        const timeToMinutes = (timeStr) => {
            const [hours, minutes] = timeStr.substring(0, 5).split(':').map(Number);
            return (hours - startHour) * 60 + minutes;
        };

        const calculateHeight = (jamMulai, jamSelesai) => {
            const startMin = timeToMinutes(jamMulai);
            const endMin = timeToMinutes(jamSelesai);
            return Math.max(50, (endMin - startMin) * pixelsPerMinute);
        };

        const calculateTop = (jamMulai) => {
            return timeToMinutes(jamMulai) * pixelsPerMinute;
        };

        // Detect filter state — single class vs all classes
        const filterKelas = document.getElementById('filter-kelas');
        const isSingleClass = filterKelas?.value && filterKelas.value !== '';
        
        // Fixed pixel width per item based on filter
        const ITEM_WIDTH = isSingleClass ? 120 : 80; // px per jadwal item
        const ITEM_GAP = 4; // px gap between items

        // Calculate column min-width based on max overlapping items
        const getColumnWidth = (hari) => {
            const maxCols = maxColsPerHari[hari] || 1;
            return maxCols * (ITEM_WIDTH + ITEM_GAP);
        };

        console.log('📏 Item sizing:', { isSingleClass, ITEM_WIDTH, ITEM_GAP });

        // Build TABLE HTML
        let html = `
            <div style="width: 100%; overflow: auto;">
                <table style="width: 100%; border-collapse: collapse; background: white;">
                    <thead style="background: #f8f9fa; position: sticky; top: 0; z-index: 100;">
                        <tr>
                            <th style="width: 80px; padding: 12px; text-align: center; font-weight: bold; border-right: 1px solid #ddd; background: #f8f9fa;">JAM</th>
        `;

        // Header row dengan hari-hari
        hariList.forEach(hari => {
            const colWidth = getColumnWidth(hari);
            html += `<th style="min-width: ${colWidth}px; padding: 12px; text-align: center; font-weight: bold; border-right: 1px solid #ddd; background: #f8f9fa;">${hari}</th>`;
        });

        html += `
                        </tr>
                    </thead>
                    <tbody>
        `;

        // Body rows — satu row per jam
        for (let h = startHour; h < endHour; h++) {
            const timeLabel = h.toString().padStart(2, '0') + ':00';
            html += `
                        <tr style="height: ${pixelsPerHour}px; border-bottom: 1px solid #ddd;">
                            <td style="width: 80px; padding: 8px; text-align: center; font-size: 11px; color: #666; border-right: 1px solid #ddd; background: #f8f9fa; font-weight: 500;">${timeLabel}</td>
            `;

            // Day columns
            hariList.forEach(hari => {
                const dayJadwal = this.currentData.filter(j => j.hari === hari);
                const columns = this.calculateEventColumns(dayJadwal);
                const maxCols = Math.max(1, columns.length);
                const colWidth = getColumnWidth(hari);

                html += `
                            <td style="min-width: ${colWidth}px; border-right: 1px solid #ddd; position: relative; padding: 0; vertical-align: top;">
                                <div style="position: relative; width: 100%; height: ${pixelsPerHour}px;">
                `;

                // Render jadwal items yang cocok untuk jam ini
                columns.forEach((colEvents, colIdx) => {
                    colEvents.forEach(j => {
                        const jamMulaiHour = parseInt(j.jam_mulai.split(':')[0]);
                        const jamSelesaiHour = parseInt(j.jam_selesai.split(':')[0]);
                        
                        // Only render item jika hour range cocok
                        if (jamMulaiHour <= h && h < jamSelesaiHour) {
                            const top = calculateTop(j.jam_mulai);
                            const height = calculateHeight(j.jam_mulai, j.jam_selesai);
                            const topInCell = top - ((h - startHour) * pixelsPerHour);
                            
                            // Fixed pixel positioning
                            const leftPx = colIdx * (ITEM_WIDTH + ITEM_GAP);
                            
                            html += `
                                    <div class="jadwal-item-google"
                                         data-id="${j.id}"
                                         data-hari="${j.hari}"
                                         data-jam-mulai="${j.jam_mulai}"
                                         data-jam-selesai="${j.jam_selesai}"
                                         data-kelas="${j.nama_kelas}"
                                         data-mapel="${j.nama_mapel}"
                                         data-guru="${j.nama_guru}"
                                         draggable="true"
                                         style="
                                             position: absolute;
                                             left: ${leftPx}px;
                                             top: ${topInCell}px;
                                             width: ${ITEM_WIDTH}px;
                                             height: ${height}px;
                                             background: #1e88e5;
                                             color: white;
                                             border-radius: 4px;
                                             padding: 6px;
                                             font-size: 12px;
                                             box-shadow: 0 2px 4px rgba(0,0,0,0.1);
                                             z-index: 10;
                                             display: flex;
                                             flex-direction: column;
                                             justify-content: center;
                                             align-items: center;
                                             user-select: none;
                                             cursor: default;
                                         ">
                                        <small style="font-weight: bold; text-align: center; line-height: 18px; word-break: break-word;">
                                            ${j.nama_kelas}<br>${j.kode_mapel}
                                        </small>
                                    </div>
                            `;
                        }
                    });
                });

                html += `
                                </div>
                            </td>
                `;
            });

            html += `</tr>`;
        }

        html += `
                    </tbody>
                </table>
            </div>
        `;

        container.innerHTML = html;
        
        // Setup drag-and-drop untuk events
        this.setupGridDragListeners();
    },

    /**
     * Tampilkan popup detail jadwal saat kotak mapel diklik.
     * Data diambil dari attribute data-* elemen kotak.
     */
    showDetailPopup(data) {
        // Hindari popup ganda
        const existing = document.getElementById('jadwal-detail-overlay');
        if (existing) existing.remove();

        const jamMulai = String(data.jamMulai || data['jam-mulai'] || '').substring(0, 5);
        const jamSelesai = String(data.jamSelesai || data['jam-selesai'] || '').substring(0, 5);
        const esc = (s) => String(s == null ? '' : s)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');

        const overlay = document.createElement('div');
        overlay.id = 'jadwal-detail-overlay';
        overlay.innerHTML = `
            <div id="jadwal-detail-popup">
                <div style="display: flex; justify-content: space-between;
                     align-items: center; margin-bottom: 0.75rem;">
                    <h5 style="margin: 0; font-size: 1.05rem; color: #1e88e5;">
                        📅 Detail Jadwal
                    </h5>
                    <button type="button" id="jadwal-detail-close"
                            style="background: none; border: none; font-size: 1.25rem;
                             cursor: pointer; color: #64748b; line-height: 1;">&times;</button>
                </div>
                <div class="jd-row">
                    <span class="jd-label">Hari</span>
                    <span class="jd-value">${esc(data.hari)}</span>
                </div>
                <div class="jd-row">
                    <span class="jd-label">Waktu</span>
                    <span class="jd-value">${esc(jamMulai)} - ${esc(jamSelesai)}</span>
                </div>
                <div class="jd-row">
                    <span class="jd-label">Kelas</span>
                    <span class="jd-value">${esc(data.kelas)}</span>
                </div>
                <div class="jd-row">
                    <span class="jd-label">Mata Pelajaran</span>
                    <span class="jd-value">${esc(data.mapel)}</span>
                </div>
                <div class="jd-row">
                    <span class="jd-label">Guru</span>
                    <span class="jd-value">${esc(data.guru)}</span>
                </div>
            </div>
        `;
        document.body.appendChild(overlay);
    },

    /**
     * Helper untuk mendeteksi overlap events dan group ke dalam columns
     */
    calculateEventColumns(dayJadwal) {
        const columns = [];
        
        dayJadwal.forEach(event => {
            const startMin = this.timeStringToMinutes(event.jam_mulai.substring(0, 5));
            const endMin = this.timeStringToMinutes(event.jam_selesai.substring(0, 5));
            
            let placed = false;
            
            // Try to place di existing column
            for (let col of columns) {
                let canPlace = true;
                for (let existing of col) {
                    const existStart = this.timeStringToMinutes(existing.jam_mulai.substring(0, 5));
                    const existEnd = this.timeStringToMinutes(existing.jam_selesai.substring(0, 5));
                    
                    // Check overlap
                    if (!(endMin <= existStart || startMin >= existEnd)) {
                        canPlace = false;
                        break;
                    }
                }
                
                if (canPlace) {
                    col.push(event);
                    placed = true;
                    break;
                }
            }
            
            // Create new column if needed
            if (!placed) {
                columns.push([event]);
            }
        });
        
        return columns;
    },

    /**
     * Helper: convert HH:MM to minutes
     */
    timeStringToMinutes(timeStr) {
        const [h, m] = timeStr.split(':').map(Number);
        return h * 60 + m;
    },

    /**
     * Render empty slots untuk admin bisa add jadwal
     */
    renderEmptySlotsForDay(hari, startHour, endHour, pixelsPerHour, pixelsPerMinute) {
        let html = '';
        
        for (let h = startHour; h < endHour; h++) {
            const jamMulai = h.toString().padStart(2, '0') + ':00';
            const jamSelesai = (h + 1).toString().padStart(2, '0') + ':00';
            const top = (h - startHour) * pixelsPerHour;
            
            html += `
                <button type="button"
                        class="btn-tambah-slot"
                        data-hari="${hari}"
                        data-jam-mulai="${jamMulai}"
                        data-kelas-id="${this.currentFilter.kelas_id || ''}"
                        data-tahun-ajaran-id="${this.currentFilter.tahun_ajaran_id || ''}"
                        style="
                            position: absolute;
                            left: 2px;
                            top: ${top}px;
                            right: 2px;
                            height: ${pixelsPerHour - 2}px;
                            background: rgba(200, 200, 200, 0.1);
                            border: 1px dashed #ccc;
                            border-radius: 4px;
                            cursor: pointer;
                            color: #999;
                            font-size: 10px;
                            z-index: 1;
                        "
                        title="Tambah jadwal ${jamMulai} - ${jamSelesai}">
                    +
                </button>
            `;
        }
        
        return html;
    },

    /**
     * Setup drag-and-drop untuk jadwal items
     */
    setupGridDragListeners() {
        const container = document.getElementById('jadwal-grid-body');
        if (!container || this.userRole !== 'admin') return;

        const jadwalItems = container.querySelectorAll('.jadwal-item-google');
        const dayColumns = container.querySelectorAll('.day-column');
        const pixelsPerHour = 80;
        const pixelsPerMinute = pixelsPerHour / 60;
        
        console.log('DEBUG: Found', dayColumns.length, 'day columns');
        
        let draggedElement = null;
        let guideLine = null;
        let guideLabel = null;

        // Create drag tooltip instead of guide lines
        const createDragTooltip = () => {
            // Remove existing tooltip if any
            const existing = document.querySelectorAll('.drag-tooltip');
            existing.forEach(g => g.remove());

            // Create tooltip element
            const tooltip = document.createElement('div');
            tooltip.className = 'drag-tooltip';
            tooltip.style.cssText = `
                position: absolute;
                background: #2196F3;
                color: white;
                padding: 8px 12px;
                border-radius: 6px;
                font-size: 13px;
                font-weight: bold;
                z-index: 1001;
                pointer-events: none;
                white-space: nowrap;
                box-shadow: 0 4px 12px rgba(33, 150, 243, 0.6);
                letter-spacing: 0.5px;
            `;

            container.appendChild(tooltip);
            return tooltip;
        };

        // Setup drag events pada items
        jadwalItems.forEach(item => {
            item.addEventListener('dragstart', (e) => {
                draggedElement = item;
                item.style.opacity = '0.6';
                e.dataTransfer.effectAllowed = 'move';
                e.dataTransfer.setData('text/html', item.innerHTML);
            });

            item.addEventListener('dragend', (e) => {
                item.style.opacity = '1';
                draggedElement = null;
                // Hide tooltip
                const tooltip = container.querySelector('.drag-tooltip');
                if (tooltip) {
                    tooltip.style.display = 'none';
                }
            });

            // Right-click context menu untuk jadwal item
            item.addEventListener('contextmenu', (e) => {
                e.preventDefault();
                this.showJadwalContextMenu(item, e.clientX, e.clientY);
            });
        });

        // Setup drop zones pada day columns
        dayColumns.forEach((col) => {
            const hari = col.dataset.hari;
            
            console.log('DEBUG: Setting up drop zone for hari:', hari);

            col.addEventListener('dragover', (e) => {
                e.preventDefault();
                e.dataTransfer.dropEffect = 'move';
                col.style.backgroundColor = 'rgba(30, 136, 229, 0.05)';

                // Show drag tooltip
                if (draggedElement) {
                    // Create or get tooltip
                    let tooltip = container.querySelector('.drag-tooltip');
                    if (!tooltip) {
                        tooltip = createDragTooltip();
                    }

                    const containerRect = container.getBoundingClientRect();
                    
                    // Calculate time from cursor position
                    const offsetY = e.clientY - containerRect.top;
                    const offsetX = e.clientX - containerRect.left;
                    const startHour = 7;
                    const totalMinutes = Math.round(offsetY / pixelsPerMinute);
                    const newHour = Math.min(Math.max(startHour + Math.floor(totalMinutes / 60), startHour), 17);
                    const newMinute = totalMinutes % 60;
                    const timeStr = newHour.toString().padStart(2, '0') + ':' + newMinute.toString().padStart(2, '0');

                    // Update tooltip with day and time
                    tooltip.textContent = `${hari} ${timeStr}`;
                    
                    // Position tooltip follow cursor tightly
                    // Minimal offset to keep close to cursor
                    tooltip.style.left = offsetX + 'px';
                    tooltip.style.top = offsetY + 'px';
                    tooltip.style.display = 'block';
                }
            });

            col.addEventListener('dragleave', (e) => {
                if (e.target === col) {
                    col.style.backgroundColor = '';
                    // Hide tooltip when leaving
                    const tooltip = container.querySelector('.drag-tooltip');
                    if (tooltip) {
                        tooltip.style.display = 'none';
                    }
                }
            });

            col.addEventListener('drop', (e) => {
                e.preventDefault();
                col.style.backgroundColor = '';
                // Hide tooltip on drop
                const tooltip = container.querySelector('.drag-tooltip');
                if (tooltip) {
                    tooltip.style.display = 'none';
                }

                if (!draggedElement) return;

                console.log('DEBUG: Drop event - hari:', hari);

                // Hitung jam baru dari posisi drop
                const rect = col.getBoundingClientRect();
                const offsetY = e.clientY - rect.top;
                
                // Hitung jam dari offsetY
                const startHour = 7;
                const totalMinutes = Math.round(offsetY / pixelsPerMinute);
                const newHour = startHour + Math.floor(totalMinutes / 60);
                const newMinute = totalMinutes % 60;
                
                // Clamp ke jam kerja (7-18)
                if (newHour < startHour || newHour >= 18) {
                    UI.toast('warning', 'Jadwal harus dalam jam kerja (07:00 - 18:00)');
                    return;
                }

                const jamMulai = newHour.toString().padStart(2, '0') + ':' + newMinute.toString().padStart(2, '0');
                const jadwalId = draggedElement.dataset.id;
                const oldHari = draggedElement.dataset.hari;
                const oldJamMulai = draggedElement.dataset.jamMulai;

                console.log('DEBUG: Calculated values - hari:', hari, 'jamMulai:', jamMulai);

                // Cegah drag ke position yang sama
                if (hari === oldHari && jamMulai === oldJamMulai) {
                    return;
                }

                // Update jadwal
                this.updateJadwalPosition(jadwalId, hari, jamMulai);
            });
        });
    },

    /**
     * Update jadwal position via API
     */
    async updateJadwalPosition(jadwalId, newHari, newJamMulai) {
        try {
            console.log('DEBUG: updateJadwalPosition called with:', {
                jadwalId: jadwalId,
                newHari: newHari, 
                newJamMulai: newJamMulai
            });
            
            UI.toast('loading', 'Menggeser jadwal...');

            // Data yang dikirim (CSRF token sudah ada di header)
            const data = {
                hari: newHari,
                jam_mulai: newJamMulai
            };
            console.log('Sending data to /jadwal/' + jadwalId + '/pindah:', data);

            const response = await Api.post(`/jadwal/${jadwalId}/pindah`, data);
            console.log('🔍 Full API response:', response);

            if (response.success) {
                UI.toast('success', 'Jadwal berhasil dipindah');
                this.loadJadwal();
            } else {
                UI.toast('error', response.message || 'Gagal memindah jadwal');
            }
        } catch (err) {
            console.error('Error updating jadwal position:', err);
            UI.toast('error', 'Terjadi kesalahan saat memindah jadwal');
        }
    },

    // ── SOFT DELETE ──────────────────────────────────────────────────────────
    confirmGudang(id, nama) {
        const modal = document.getElementById('modal-hapus');
        if (!modal) {
            console.error('Modal hapus tidak ditemukan');
            return;
        }

        document.getElementById('delete-jadwal-nama').textContent = nama;
        document.getElementById('confirm-delete-btn').dataset.jadwalId = id;

        modal.classList.add('active');
    },

    pindahKeGudang() {
        const btn = document.getElementById('confirm-delete-btn');
        const id = btn.dataset.jadwalId;
        
        if (!id) return;

        // Disable button selama proses
        btn.disabled = true;
        btn.textContent = 'Memproses...';

        Api.post(`/jadwal/${id}/hapus`, {
            csrf_token: App.CSRF_TOKEN
        })
        .then(response => {
            if (response.success) {
                // Store undo info untuk quick restore
                sessionStorage.setItem('last_deleted_jadwal', JSON.stringify({
                    id: id,
                    timestamp: Date.now()
                }));
                
                // Close modal
                const modal = document.getElementById('modal-hapus');
                if (modal) modal.classList.remove('active');
                
                // Show success toast dengan undo button
                const container = document.createElement('div');
                container.className = 'd-flex align-items-center gap-2';
                container.innerHTML = `
                    <span>${response.message || 'Jadwal berhasil dipindah ke gudang'}</span>
                    <button type="button" class="btn btn-sm btn-outline-warning" id="btn-undo-delete">
                        ⟲ Batal
                    </button>
                `;
                
                // Create custom toast div
                const toast = document.createElement('div');
                toast.className = 'toast-custom success';
                toast.innerHTML = container.innerHTML;
                toast.style.cssText = `
                    position: fixed;
                    top: 20px;
                    right: 20px;
                    background: #28a745;
                    color: white;
                    padding: 16px 20px;
                    border-radius: 4px;
                    box-shadow: 0 2px 10px rgba(0,0,0,0.2);
                    z-index: 9999;
                    display: flex;
                    align-items: center;
                    gap: 12px;
                    animation: slideIn 0.3s ease-out;
                `;
                
                document.body.appendChild(toast);
                
                // Handle undo button
                const undoBtn = toast.querySelector('#btn-undo-delete');
                if (undoBtn) {
                    undoBtn.addEventListener('click', () => {
                        this.restoreLastDeleted(id, toast);
                    });
                }
                
                // Auto remove toast after 8 seconds (or if undo is clicked)
                setTimeout(() => {
                    if (toast.parentNode) {
                        toast.style.animation = 'slideOut 0.3s ease-out';
                        setTimeout(() => {
                            if (toast.parentNode) toast.parentNode.removeChild(toast);
                            sessionStorage.removeItem('last_deleted_jadwal');
                        }, 300);
                    }
                }, 8000);
                
                // Reload data
                this.loadJadwal();
                
            } else {
                UI.toast('error', response.message || 'Gagal memindahkan jadwal ke gudang');
            }
        })
        .catch(error => {
            console.error('❌ JadwalModule: Delete error:', error);
            UI.toast('error', 'Gagal memindahkan jadwal ke gudang. Silakan coba lagi.');
        })
        .finally(() => {
            btn.disabled = false;
            btn.textContent = 'Pindah ke Gudang';
        });
    },

    // New method: Restore last deleted jadwal
    restoreLastDeleted(id, toastElement) {
        const undoBtn = toastElement?.querySelector('#btn-undo-delete');
        if (undoBtn) {
            undoBtn.disabled = true;
            undoBtn.textContent = 'Mengembalikan...';
        }

        Api.post(`/jadwal/${id}/restore`, {
            csrf_token: App.CSRF_TOKEN
        })
        .then(response => {
            if (response.success) {
                // Remove toast
                if (toastElement && toastElement.parentNode) {
                    toastElement.parentNode.removeChild(toastElement);
                }
                
                // Show success message
                UI.toast('success', '✓ Jadwal berhasil dikembalikan');
                sessionStorage.removeItem('last_deleted_jadwal');
                
                // Reload data
                this.loadJadwal();
            } else {
                UI.toast('error', response.message || 'Gagal mengembalikan jadwal');
                if (undoBtn) {
                    undoBtn.disabled = false;
                    undoBtn.textContent = '⟲ Batal';
                }
            }
        })
        .catch(error => {
            console.error('❌ JadwalModule: Restore error:', error);
            UI.toast('error', 'Gagal mengembalikan jadwal');
            if (undoBtn) {
                undoBtn.disabled = false;
                undoBtn.textContent = '⟲ Batal';
            }
        });
    },

    // ── FORM HANDLING ────────────────────────────────────────────────────────
    submitForm() {
        const form = document.getElementById('form-jadwal');
        const submitBtn = document.getElementById('btn-submit');
        
        if (!form || !submitBtn) return;

        // Clear previous errors & benturan info
        this.clearFormErrors();
        this.removeBenturanInfo();

        // Disable submit button
        submitBtn.disabled = true;
        const originalText = submitBtn.textContent;
        submitBtn.textContent = 'Menyimpan...';

        // Get form data
        const formData = new FormData(form);
        const action = form.dataset.action;

        Api.postForm(action, formData)
            .then(response => {
                if (response.success) {
                    UI.toast('success', response.message || 'Jadwal berhasil disimpan');
                    setTimeout(() => {
                        window.location.href = App.BASE_URL + '/jadwal';
                    }, 1200);

                } else if (response.errors?.type === 'benturan_kelas') {
                    // 409 — benturan kelas
                    UI.toast('error', response.message, 6000);
                    this.highlightField('jam_mulai');
                    this.highlightField('jam_selesai');
                    this.showBenturanInfo('kelas', response.message);

                } else if (response.errors?.type === 'benturan_guru') {
                    // 409 — benturan guru
                    UI.toast('error', response.message, 6000);
                    this.highlightField('guru_id');
                    this.showBenturanInfo('guru', response.message);

                } else {
                    // 422 atau error lain
                    if (response.errors) {
                        this.showFormErrors(response.errors);
                    }
                    UI.toast('error', response.message || 'Validasi gagal');
                }
            })
            .catch(error => {
                console.error('❌ JadwalModule: Form submit error:', error);
                UI.toast('error', 'Gagal menyimpan jadwal. Silakan coba lagi.');
            })
            .finally(() => {
                submitBtn.disabled = false;
                submitBtn.textContent = originalText;
            });
    },

    clearFormErrors() {
        const form = document.getElementById('form-jadwal');
        if (!form) return;

        // Clear all invalid feedback
        form.querySelectorAll('.is-invalid').forEach(el => {
            el.classList.remove('is-invalid');
        });
        
        form.querySelectorAll('.invalid-feedback').forEach(el => {
            el.textContent = '';
        });
    },

    showFormErrors(errors) {
        Object.entries(errors).forEach(([field, message]) => {
            const input = document.querySelector(`[name="${field}"]`);
            if (input) {
                input.classList.add('is-invalid');
                
                const feedback = input.parentElement.querySelector('.invalid-feedback');
                if (feedback) {
                    feedback.textContent = message;
                }
            }
        });
    },

    /**
     * Highlight field yang bermasalah (benturan)
     */
    highlightField(fieldName) {
        const input = document.querySelector(`[name="${fieldName}"]`);
        if (!input) return;

        input.classList.add('is-invalid');

        // Hapus highlight setelah 5 detik atau saat user ubah nilai
        const removeHighlight = () => {
            input.classList.remove('is-invalid');
            input.removeEventListener('change', removeHighlight);
            input.removeEventListener('input', removeHighlight);
        };
        setTimeout(removeHighlight, 5000);
        input.addEventListener('change', removeHighlight);
        input.addEventListener('input', removeHighlight);
    },

    /**
     * Tampilkan info benturan di atas form
     */
    showBenturanInfo(type, message) {
        this.removeBenturanInfo();

        const form = document.getElementById('form-jadwal');
        if (!form) return;

        const div = document.createElement('div');
        div.id = 'benturan-info';
        div.className = 'alert alert-warning';
        div.innerHTML = `
            <div style="display:flex;justify-content:space-between;align-items:start;gap:8px">
                <span>⚠️ <strong>${type === 'kelas' ? 'Benturan Kelas' : 'Benturan Guru'}:</strong> ${Utils.escapeHtml(message)}</span>
                <button type="button" class="btn-close-benturan" style="background:none;border:none;font-size:1.2rem;cursor:pointer;padding:0;line-height:1">&times;</button>
            </div>
        `;

        // Tombol tutup
        div.querySelector('.btn-close-benturan').addEventListener('click', () => this.removeBenturanInfo());

        form.parentNode.insertBefore(div, form);
    },

    /**
     * Hapus info benturan
     */
    removeBenturanInfo() {
        const existing = document.getElementById('benturan-info');
        if (existing) existing.remove();
    },

    // ── FORM PREVIEW ─────────────────────────────────────────────────────────
    updatePreview() {
        const form = document.getElementById('form-jadwal');
        const previewCard = document.getElementById('preview-card');
        const previewContent = document.getElementById('preview-content');
        
        if (!form || !previewCard || !previewContent) return;

        const formData = new FormData(form);
        
        // Get selected options text
        const kelasSelect = form.querySelector('[name="kelas_id"]');
        const mapelSelect = form.querySelector('[name="mapel_id"]');
        const guruSelect = form.querySelector('[name="guru_id"]');
        const tahunAjaranSelect = form.querySelector('[name="tahun_ajaran_id"]');
        
        const preview = {
            kelas: kelasSelect?.selectedOptions[0]?.textContent || '',
            mapel: mapelSelect?.selectedOptions[0]?.textContent || '',
            guru: guruSelect?.selectedOptions[0]?.textContent || '',
            tahunAjaran: tahunAjaranSelect?.selectedOptions[0]?.textContent || '',
            hari: formData.get('hari') || '',
            jamMulai: formData.get('jam_mulai') || '',
            jamSelesai: formData.get('jam_selesai') || '',
            ruang: formData.get('ruang') || '-'
        };

        // Show preview jika minimal ada beberapa field terisi
        const hasData = preview.kelas && preview.mapel && preview.hari && preview.jamMulai;
        
        if (hasData) {
            previewContent.innerHTML = `
                <table class="table table-sm">
                    <tr><td><strong>Kelas:</strong></td><td>${preview.kelas}</td></tr>
                    <tr><td><strong>Mapel:</strong></td><td>${preview.mapel}</td></tr>
                    <tr><td><strong>Guru:</strong></td><td>${preview.guru}</td></tr>
                    <tr><td><strong>Waktu:</strong></td><td>${preview.hari} ${preview.jamMulai} - ${preview.jamSelesai}</td></tr>
                    <tr><td><strong>Ruang:</strong></td><td>${preview.ruang}</td></tr>
                    <tr><td><strong>TA:</strong></td><td>${preview.tahunAjaran}</td></tr>
                </table>
            `;
            previewCard.style.display = 'block';
        } else {
            previewCard.style.display = 'none';
        }
    },

    /**
     * Buka modal jadwal untuk create atau edit
     */
    async openModalJadwal(jadwalId = null, prefillData = {}) {
        const modal = document.getElementById('modal-jadwal');
        
        // Return early if modal doesn't exist (e.g., on pages without jadwal modal)
        if (!modal) {
            console.warn('Modal jadwal tidak ditemukan di halaman ini');
            return;
        }
        
        const title = modal.querySelector('#modal-jadwal-title');
        const form = document.getElementById('form-jadwal');
        
        // Clear previous errors
        form.querySelectorAll('.form-error').forEach(el => el.textContent = '');
        form.querySelectorAll('select, input[type="text"], input[type="time"]').forEach(el => el.classList.remove('error'));
        
        if (jadwalId) {
            // EDIT MODE
            title.textContent = '✏️ Edit Jadwal';
            document.getElementById('jadwal_id').value = jadwalId;
            
            // Populate dropdowns FIRST, then load data
            this.populateKelasDropdown();
            this.populateTahunAjaranDropdown();
            await this.populateMapelDropdown();
            
            // Load data jadwal dan set values SETELAH dropdown terisi
            await this.loadJadwalData(jadwalId);
        } else {
            // CREATE MODE
            title.textContent = '➕ Tambah Jadwal';
            form.reset();
            document.getElementById('jadwal_id').value = '';
            
            // Prefill data dari grid slot
            if (Object.keys(prefillData).length > 0) {
                if (prefillData.hari) document.getElementById('hari').value = prefillData.hari;
                if (prefillData.jam_mulai) document.getElementById('jam_mulai').value = prefillData.jam_mulai;
                if (prefillData.kelas_id) document.getElementById('kelas_id').value = prefillData.kelas_id;
                if (prefillData.tahun_ajaran_id) document.getElementById('tahun_ajaran_id').value = prefillData.tahun_ajaran_id;
            }
            
            // Populate dropdowns
            this.populateKelasDropdown();
            this.populateTahunAjaranDropdown();
            await this.populateMapelDropdown();
            
            // Populate guru dropdown jika ada mapel yang terpilih
            if (document.getElementById('mapel_id').value) {
                await this.populateGuruDropdown();
            }
        }
        
        modal.classList.add('active');
    },

    /**
     * Load data jadwal untuk form edit
     */
    async loadJadwalData(jadwalId) {
        try {
            const response = await Api.get(`/api/jadwal/${jadwalId}`);
            
            if (response.success && response.data) {
                const data = response.data;
                document.getElementById('kelas_id').value = data.kelas_id || '';
                document.getElementById('mapel_id').value = data.mapel_id || '';
                document.getElementById('guru_id').value = data.guru_id || '';
                document.getElementById('tahun_ajaran_id').value = data.tahun_ajaran_id || '';
                document.getElementById('hari').value = data.hari || '';
                document.getElementById('jam_mulai').value = data.jam_mulai || '';
                document.getElementById('jam_selesai').value = data.jam_selesai || '';
                document.getElementById('ruang').value = data.ruang || '';
                
                // Populate guru dropdown sesuai mapel yang dipilih
                if (data.mapel_id) {
                    await this.populateGuruDropdown();
                }
            } else {
                UI.toast('Gagal memuat data jadwal', 'error');
            }
        } catch (error) {
            console.error('Error loading jadwal data:', error);
            UI.toast('Terjadi kesalahan saat memuat data', 'error');
        }
    },

    /**
     * Submit jadwal form via AJAX
     */
    async submitJadwalForm() {
        const form = document.getElementById('form-jadwal');
        const jadwalId = document.getElementById('jadwal_id').value;
        
        // Clear previous errors
        form.querySelectorAll('.form-error').forEach(el => el.textContent = '');
        form.querySelectorAll('select, input[type="text"], input[type="time"]').forEach(el => el.classList.remove('error'));
        
        // Basic validation
        if (!form.checkValidity()) {
            form.classList.add('was-validated');
            UI.toast('Harap isi semua field yang diperlukan', 'error');
            return;
        }
        
        const formData = new FormData(form);
        const action = jadwalId ? `/jadwal/${jadwalId}/edit` : '/jadwal/tambah';
        
        const btnSubmit = document.getElementById('btn-submit-jadwal');
        const originalText = btnSubmit.textContent;
        btnSubmit.disabled = true;
        btnSubmit.textContent = 'Menyimpan...';
        
        try {
            const response = await Api.postForm(action, formData);
            
            if (response.success) {
                // Close modal langsung
                document.getElementById('modal-jadwal').classList.remove('active');
                
                UI.toast(response.message || 'Jadwal berhasil disimpan', 'success');
                
                // Reload data dari API (force) tanpa reload halaman
                this.loadJadwal(true);
            } else {
                // Cek apakah bentrok (benturan kelas atau guru)
                const errType = response.errors?.type || '';
                if (errType === 'benturan_kelas' || errType === 'benturan_guru') {
                    UI.toast('Jadwal bentrok. Ubah jam atau pindah hari.', 'error');
                } else {
                    // Handle validation errors biasa
                    if (response.errors && typeof response.errors === 'object') {
                        Object.keys(response.errors).forEach(field => {
                            const errorEl = document.getElementById(`error-${field}`);
                            const inputEl = document.getElementById(field);
                            
                            if (errorEl) {
                                errorEl.textContent = response.errors[field];
                            }
                            if (inputEl) {
                                inputEl.classList.add('error');
                            }
                        });
                    }
                    
                    UI.toast(response.message || 'Validasi gagal', 'error');
                }
            }
        } catch (error) {
            console.error('Error submitting form:', error);
            UI.toast('Terjadi kesalahan saat menyimpan', 'error');
        } finally {
            btnSubmit.disabled = false;
            btnSubmit.textContent = originalText;
        }
    },

    /**
     * Populate dropdown mata pelajaran berdasarkan mapel yang tersedia
     * Fetch data mapel dari API /api/mapel
     */
    async populateMapelDropdown() {
        const mapelSelect = document.getElementById('mapel_id');
        if (!mapelSelect) return;
        
        // Simpan selected value jika ada
        const currentValue = mapelSelect.value;
        
        // Clear existing options kecuali placeholder
        mapelSelect.querySelectorAll('option:not(:first-child)').forEach(opt => opt.remove());
        
        try {
            // Fetch mapel data dari API
            const response = await Api.get('/api/mapel');
            
            if (response.success && response.data && Array.isArray(response.data.mapel)) {
                // Deduplicate by id
                const seenIds = new Set();
                const uniqueMapel = response.data.mapel.filter(mapel => {
                    if (seenIds.has(mapel.id)) {
                        return false;
                    }
                    seenIds.add(mapel.id);
                    return true;
                });
                
                uniqueMapel.forEach(mapel => {
                    const option = document.createElement('option');
                    option.value = mapel.id;
                    // Nama mapel bisa di field 'nama_mapel' atau 'nama'
                    const kode = mapel.kode || mapel.kode_mapel || '';
                    const nama = mapel.nama || mapel.nama_mapel || '(Tanpa Nama)';
                    option.textContent = kode ? `${kode} - ${nama}` : nama;
                    mapelSelect.appendChild(option);
                });
            } else {
                console.warn('Gagal fetch mapel data', response);
            }
        } catch (error) {
            console.error('Error fetching mapel data:', error);
        }
        
        // Restore selected value jika ada
        if (currentValue) {
            mapelSelect.value = currentValue;
        }
    },

    /**
     * Populate dropdown guru berdasarkan mapel yang dipilih
     * Fetch data guru from API /api/mapel/{mapel_id}/guru
     * Auto-select jika hanya 1 guru
     */
    async populateGuruDropdown() {
        const guruSelect = document.getElementById('guru_id');
        const mapelSelect = document.getElementById('mapel_id');
        
        if (!guruSelect || !mapelSelect) return;
        
        const mapelId = mapelSelect.value;
        if (!mapelId) {
            // Reset guru dropdown jika mapel kosong
            guruSelect.querySelectorAll('option:not(:first-child)').forEach(opt => opt.remove());
            guruSelect.value = '';
            return;
        }
        
        // Simpan selected value jika ada
        const currentValue = guruSelect.value;
        
        // Clear existing options kecuali placeholder
        guruSelect.querySelectorAll('option:not(:first-child)').forEach(opt => opt.remove());
        
        try {
            // Fetch guru data dari API berdasarkan mapel_id
            const response = await Api.get(`/api/mapel/${mapelId}/guru`);
            
            if (response.success && response.data && Array.isArray(response.data.guru)) {
                const guruList = response.data.guru;
                
                guruList.forEach(guru => {
                    const option = document.createElement('option');
                    option.value = guru.id;
                    option.textContent = guru.nama_lengkap_gelar || guru.nama_lengkap || '(Tanpa Nama)';
                    guruSelect.appendChild(option);
                });
                
                // Auto-select jika hanya 1 guru
                if (guruList.length === 1) {
                    guruSelect.value = guruList[0].id;
                } else if (currentValue) {
                    // Restore selected value jika ada di list yang baru
                    const optionExists = Array.from(guruSelect.options).some(opt => opt.value === currentValue);
                    if (optionExists) {
                        guruSelect.value = currentValue;
                    }
                }
            } else {
                console.warn('Gagal fetch guru data', response);
            }
        } catch (error) {
            console.error('Error fetching guru data:', error);
        }
    },

    /**
     * Populate dropdown kelas dari app data
     */
    populateKelasDropdown() {
        const kelasSelect = document.getElementById('kelas_id');
        if (!kelasSelect) return;
        
        // Simpan selected value jika ada
        const currentValue = kelasSelect.value;
        
        // Clear existing options kecuali placeholder
        kelasSelect.querySelectorAll('option:not(:first-child)').forEach(opt => opt.remove());
        
        // Populate dari app data (kelasList)
        if (this.kelasList && Array.isArray(this.kelasList)) {
            this.kelasList.forEach(kelas => {
                const option = document.createElement('option');
                option.value = kelas.id;
                option.textContent = kelas.nama_kelas || `(Kelas ${kelas.id})`;
                kelasSelect.appendChild(option);
            });
        }
        
        // Restore selected value jika ada
        if (currentValue) {
            kelasSelect.value = currentValue;
        }
    },

    /**
     * Populate dropdown tahun_ajaran dari app data
     */
    populateTahunAjaranDropdown() {
        const tahunSelect = document.getElementById('tahun_ajaran_id');
        if (!tahunSelect) return;
        
        // Simpan selected value jika ada
        const currentValue = tahunSelect.value;
        
        // Clear existing options kecuali placeholder
        tahunSelect.querySelectorAll('option:not(:first-child)').forEach(opt => opt.remove());
        
        // Populate dari app data (tahunAjaranList)
        if (this.tahunAjaranList && Array.isArray(this.tahunAjaranList)) {
            this.tahunAjaranList.forEach(ta => {
                const option = document.createElement('option');
                option.value = ta.id;
                option.textContent = `${ta.tahun} - Semester ${ta.semester}${ta.is_active ? ' (Aktif)' : ''}`;
                tahunSelect.appendChild(option);
            });
        }
        
        // Restore selected value jika ada
        if (currentValue) {
            tahunSelect.value = currentValue;
        }
    },

    // ── UTILITY ──────────────────────────────────────────────────────────────
    showLoading(show) {
        const loading = document.getElementById('loading');
        if (loading) {
            loading.style.display = show ? 'block' : 'none';
        }
    },

    /**
     * Tampilkan context menu saat klik kanan jadwal item
     */
    showJadwalContextMenu(item, clientX, clientY) {
        // Remove previous context menu
        const existing = document.querySelector('.jadwal-context-menu');
        if (existing) existing.remove();

        const jadwalId = item.dataset.id;
        const hari = item.dataset.hari;
        const jamMulai = item.dataset.jamMulai;
        const jamSelesai = item.dataset.jamSelesai;
        const kelas = item.dataset.kelas;
        const mapel = item.dataset.mapel;
        const guru = item.dataset.guru;

        // Create context menu
        const menu = document.createElement('div');
        menu.className = 'jadwal-context-menu';
        menu.style.cssText = `
            position: fixed;
            left: ${clientX}px;
            top: ${clientY}px;
            background: white;
            border: 1px solid #ddd;
            border-radius: 4px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.15);
            z-index: 2000;
            min-width: 220px;
        `;

        menu.innerHTML = `
            <div style="padding: 10px;">
                <div style="font-weight: bold; font-size: 13px; margin-bottom: 8px; border-bottom: 1px solid #eee; padding-bottom: 8px;">
                    ${kelas} - ${mapel}
                </div>
                <div style="font-size: 12px; margin-bottom: 6px;">
                    📅 ${hari}
                </div>
                <div style="font-size: 12px; margin-bottom: 6px;">
                    <span style="color: #666;">⏰</span> ${jamMulai} - ${jamSelesai}
                </div>
                <div style="font-size: 12px; margin-bottom: 10px; color: #666;">
                    <span>👨‍🏫</span> ${guru}
                </div>
                <div style="display: flex; gap: 6px; border-top: 1px solid #eee; padding-top: 8px;">
                    <button class="ctx-edit" data-id="${jadwalId}" style="
                        background: #ffc107;
                        color: #000;
                        border: none;
                        padding: 6px 12px;
                        border-radius: 3px;
                        cursor: pointer;
                        font-size: 12px;
                        flex: 1;
                    ">✏️ Edit</button>
                    <button class="ctx-duplikat" data-id="${jadwalId}" style="
                        background: #4caf50;
                        color: white;
                        border: none;
                        padding: 6px 12px;
                        border-radius: 3px;
                        cursor: pointer;
                        font-size: 12px;
                        flex: 1;
                    ">📋 Duplikat</button>
                    <button class="ctx-hapus" data-id="${jadwalId}" data-nama="${kelas} - ${mapel}" style="
                        background: #f44336;
                        color: white;
                        border: none;
                        padding: 6px 12px;
                        border-radius: 3px;
                        cursor: pointer;
                        font-size: 12px;
                        flex: 1;
                    ">🗑️ Hapus</button>
                </div>
            </div>
        `;

        document.body.appendChild(menu);

        // Setup button event listeners
        const editBtn = menu.querySelector('.ctx-edit');
        const duplikatBtn = menu.querySelector('.ctx-duplikat');
        const hapusBtn = menu.querySelector('.ctx-hapus');

        if (editBtn) {
            editBtn.addEventListener('click', () => {
                this.openModalJadwal(jadwalId);
                menu.remove();
            });
        }

        if (duplikatBtn) {
            duplikatBtn.addEventListener('click', () => {
                this.openModalDuplikat(jadwalId);
                menu.remove();
            });
        }

        if (hapusBtn) {
            hapusBtn.addEventListener('click', () => {
                this.confirmGudang(jadwalId, hapusBtn.dataset.nama);
                menu.remove();
            });
        }

        // Close menu on click outside
        const closeMenu = (e) => {
            if (!menu.contains(e.target)) {
                menu.remove();
                document.removeEventListener('click', closeMenu);
            }
        };
        document.addEventListener('click', closeMenu);

        // Close menu on ESC
        const escClose = (e) => {
            if (e.key === 'Escape') {
                menu.remove();
                document.removeEventListener('keydown', escClose);
            }
        };
        document.addEventListener('keydown', escClose);
    },

    /**
     * Buka modal duplikat jadwal
     */
    async openModalDuplikat(jadwalId) {
        const modal = document.getElementById('modal-duplikat');
        if (!modal) return;

        try {
            UI.toast('loading', 'Memuat data jadwal...');
            
            // Load data jadwal asli
            const response = await Api.get(`/api/jadwal/${jadwalId}`);
            if (!response.success) {
                UI.toast('error', 'Gagal memuat data jadwal');
                return;
            }

            const jadwal = response.data;
            if (!jadwal) {
                UI.toast('error', 'Jadwal tidak ditemukan');
                return;
            }

            // Simpan jadwal ID asli dan kelas ID di modal untuk digunakan saat submit
            modal.dataset.jadwalId = jadwalId;
            modal.dataset.originalJamSelesai = jadwal.jam_selesai;
            modal.dataset.duration = this.calculateDuration(jadwal.jam_mulai, jadwal.jam_selesai);
            modal.dataset.kelasId = jadwal.kelas_id;

            // Store in module property untuk diakses di validation
            this.currentKelasId = jadwal.kelas_id;

            // Reset form
            document.getElementById('duplikat-kelas').value = jadwal.kelas_id;
            document.getElementById('duplikat-hari').value = jadwal.hari;
            document.getElementById('duplikat-jam-mulai').value = jadwal.jam_selesai;
            
            // Hitung jam selesai berdasarkan durasi
            const jsDuration = modal.dataset.duration;
            const newJamSelesai = this.addMinutesToTime(jadwal.jam_selesai, jsDuration);
            document.getElementById('duplikat-jam-selesai').value = newJamSelesai;

            // Clear messages
            document.getElementById('duplikat-warning').style.display = 'none';
            document.getElementById('duplikat-error').style.display = 'none';

            modal.classList.add('active');
            UI.hideToast();

            // Setup event listeners
            const kelasSelect = document.getElementById('duplikat-kelas');
            const hariSelect = document.getElementById('duplikat-hari');
            const jamMulaiInput = document.getElementById('duplikat-jam-mulai');

            kelasSelect.addEventListener('change', () => {
                this.currentKelasId = kelasSelect.value;
                this.validateDuplikatSchedule(jadwalId, hariSelect.value, jamMulaiInput.value);
            });
            hariSelect.addEventListener('change', () => this.validateDuplikatSchedule(jadwalId, hariSelect.value, jamMulaiInput.value));
            jamMulaiInput.addEventListener('change', () => this.validateDuplikatSchedule(jadwalId, hariSelect.value, jamMulaiInput.value));

        } catch (error) {
            console.error('Error opening duplikat modal:', error);
            UI.toast('error', 'Terjadi kesalahan');
        }
    },

    /**
     * Hitung durasi jadwal dalam menit
     */
    calculateDuration(jamMulai, jamSelesai) {
        const [h1, m1] = jamMulai.split(':').map(Number);
        const [h2, m2] = jamSelesai.split(':').map(Number);
        return (h2 * 60 + m2) - (h1 * 60 + m1);
    },

    /**
     * Tambah menit ke waktu HH:MM
     */
    addMinutesToTime(timeStr, minutes) {
        let [h, m] = timeStr.split(':').map(Number);
        m += minutes;
        h += Math.floor(m / 60);
        m = m % 60;
        if (h >= 24) h -= 24;
        return String(h).padStart(2, '0') + ':' + String(m).padStart(2, '0');
    },

    /**
     * Validasi jadwal duplikat untuk benturan
     */
    async validateDuplikatSchedule(originalJadwalId, hari, jamMulai) {
        const modal = document.getElementById('modal-duplikat');
        const warningEl = document.getElementById('duplikat-warning');
        const errorEl = document.getElementById('duplikat-error');
        const jamSelesaiInput = document.getElementById('duplikat-jam-selesai');

        warningEl.style.display = 'none';
        errorEl.style.display = 'none';

        if (!hari || !jamMulai) return;

        // Hitung jam selesai
        const duration = parseInt(modal.dataset.duration);
        const jamSelesai = this.addMinutesToTime(jamMulai, duration);
        jamSelesaiInput.value = jamSelesai;

        try {
            // Cek benturan jadwal
            const response = await Api.post('/api/jadwal/check-benturan', {
                hari: hari,
                jam_mulai: jamMulai,
                jam_selesai: jamSelesai,
                exclude_id: originalJadwalId,
                kelas_id: this.currentKelasId || null
            });

            if (response.benturan && response.benturan.length > 0) {
                let msg = '<strong>⚠️ Terdapat benturan jadwal:</strong><br>';
                response.benturan.forEach(b => {
                    msg += `→ ${b.nama_kelas} - ${b.kode_mapel} (${b.jam_mulai} - ${b.jam_selesai})<br>`;
                });
                errorEl.innerHTML = msg;
                errorEl.style.display = 'block';
            } else {
                warningEl.innerHTML = '<strong>✅ Jadwal tersedia</strong> dan tidak ada benturan.';
                warningEl.classList.remove('alert-warning');
                warningEl.classList.add('alert-success');
                warningEl.style.display = 'block';
            }
        } catch (error) {
            console.error('Error checking benturan:', error);
        }
    },

    /**
     * Konfirmasi dan submit duplikat jadwal
     */
    async confirmDuplikat() {
        const modal = document.getElementById('modal-duplikat');
        const jadwalId = modal.dataset.jadwalId;
        const kelasId = document.getElementById('duplikat-kelas').value;
        const hari = document.getElementById('duplikat-hari').value;
        const jamMulai = document.getElementById('duplikat-jam-mulai').value;
        const jamSelesai = document.getElementById('duplikat-jam-selesai').value;

        if (!kelasId || !hari || !jamMulai || !jamSelesai) {
            UI.toast('warning', 'Mohon lengkapi semua field');
            return;
        }

        const errorEl = document.getElementById('duplikat-error');
        if (errorEl.style.display === 'block') {
            UI.toast('warning', 'Mohon selesaikan benturan jadwal terlebih dahulu');
            return;
        }

        // Submit duplikat request
        try {
            UI.toast('loading', 'Menduplikat jadwal...');

            const response = await Api.post('/jadwal/duplikat', {
                jadwal_id: jadwalId,
                kelas_id: kelasId,
                hari: hari,
                jam_mulai: jamMulai,
                jam_selesai: jamSelesai
            });

            if (response.success) {
                UI.hideToast();
                UI.toast('success', 'Jadwal berhasil diduplikat');
                modal.classList.remove('active');
                
                // Reload data
                setTimeout(() => {
                    this.init();
                }, 500);
            } else {
                UI.toast('error', response.message || 'Gagal menduplikat jadwal');
            }
        } catch (error) {
            console.error('Error duplicating jadwal:', error);
            UI.toast('error', 'Terjadi kesalahan saat menduplikat');
        }
    }
};

// ── AUTO-INIT & EXPORT ──────────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('jadwal-app') || document.getElementById('form-jadwal')) {
        JadwalModule.init();
    }
});

// Export ke window untuk akses global
window.JadwalModule = JadwalModule;
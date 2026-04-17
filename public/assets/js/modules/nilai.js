/**
 * ═══════════════════════════════════════════════════════════════════════════
 * NilaiModule — Modul JavaScript untuk Kelola Nilai Siswa
 * ═══════════════════════════════════════════════════════════════════════════
 * Features:
 * - Input nilai dengan realtime calculation
 * - Pengaturan bobot (total = 100%)
 * - Pengaturan KKM per mapel
 * - Rekap nilai dengan Chart.js
 * - Color coding (hijau/merah vs KKM)
 * ═══════════════════════════════════════════════════════════════════════════
 */

const NilaiModule = {
    // ── STATE ────────────────────────────────────────────────────────────────
    bobot: {},
    kkm: 70,
    currentKelasId: null,
    currentMapelId: null,

    // ── INITIALIZATION ───────────────────────────────────────────────────────
    init() {
        console.log('📝 NilaiModule: Initializing...');

        // Detect halaman mana yang aktif
        const inputApp = document.getElementById('nilai-input-app');
        const indexApp = document.getElementById('nilai-app');
        const rekapApp = document.getElementById('nilai-rekap-app');
        const siswaApp = document.getElementById('nilai-siswa-app');

        if (inputApp) {
            this.initInputPage();
        } else if (indexApp) {
            this.initIndexPage();
        } else if (rekapApp) {
            this.initRekapPage();
        } else if (siswaApp) {
            this.initSiswaPage();
        }
    },

    // ── INDEX PAGE (Daftar Kelas & Mapel) ────────────────────────────────────
    initIndexPage() {
        console.log('📝 NilaiModule: Index page init');

        const indexApp = document.getElementById('nilai-app');
        const savedKelasId = parseInt(indexApp?.dataset?.savedKelasId || '0', 10);
        const savedMapelId = parseInt(indexApp?.dataset?.savedMapelId || '0', 10);
        const savedTahunAjaranId = parseInt(indexApp?.dataset?.savedTahunAjaranId || '0', 10);

        // Load bobot untuk tab pengaturan (hanya untuk admin)
        const formBobot = document.getElementById('form-bobot');
        if (formBobot) {
            this.loadBobotSettings();
        }

        // Load KKM settings (hanya jika form ada, untuk admin)
        const formKkm = document.getElementById('form-kkm');
        if (formKkm) {
            this.loadKkmSettings();
        }

        // Event: Duplikat KKM button
        const btnDuplikatKkm = document.getElementById('btn-duplikat-kkm');
        if (btnDuplikatKkm) {
            btnDuplikatKkm.addEventListener('click', () => this.handleDuplikatKkm());
        }

        // Event: Filter
        const btnFilter = document.getElementById('btn-filter-nilai');
        if (btnFilter) {
            btnFilter.addEventListener('click', () => this.applyFilter());
        }

        const btnReset = document.getElementById('btn-reset-filter');
        if (btnReset) {
            btnReset.addEventListener('click', () => this.resetFilter());
        }

        // Apply saved filter otomatis agar list tetap konsisten setelah kembali dari edit
        if (savedKelasId > 0 && savedMapelId > 0) {
            const kelasSelect = document.getElementById('filter-kelas');
            const mapelSelect = document.getElementById('filter-mapel');
            if (kelasSelect) kelasSelect.value = String(savedKelasId);
            if (mapelSelect) mapelSelect.value = String(savedMapelId);

            this.loadDaftarNilai({
                kelas_id: savedKelasId,
                mapel_id: savedMapelId,
                tahun_ajaran_id: savedTahunAjaranId > 0 ? savedTahunAjaranId : 1
            });
        }

        // Event: Form Bobot (attach listeners, form already checked above)
        if (formBobot) {
            // Realtime update total bobot
            const bobotInputs = formBobot.querySelectorAll('.bobot-input');
            bobotInputs.forEach(input => {
                input.addEventListener('input', () => this.updateTotalBobot());
            });

            // Submit bobot
            formBobot.addEventListener('submit', (e) => {
                e.preventDefault();
                this.submitBobot(formBobot);
            });
        }

        // Event: Form KKM (attach listeners, form already checked above)
        if (formKkm) {
            formKkm.addEventListener('submit', (e) => {
                e.preventDefault();
                this.submitKkm(formKkm);
            });
        }
    },

    applyFilter() {
        console.log('📝 applyFilter called');
        
        const kelasSelect = document.getElementById('filter-kelas');
        const mapelSelect = document.getElementById('filter-mapel');
        const container = document.getElementById('nilai-app');

        const kelasId = parseInt(kelasSelect.value);
        const mapelId = parseInt(mapelSelect.value);
        
        // Ambil tahun ajaran dari data attribute di container
        let tahunAjaranId = 1;
        if (container?.dataset?.tahunAjaran) {
            try {
                const ta = JSON.parse(container.dataset.tahunAjaran);
                tahunAjaranId = ta.id || 1;
            } catch (e) {
                console.error('📝 Error parsing tahun ajaran data:', e);
                tahunAjaranId = 1;
            }
        }

        console.log('📝 Filter values:', { kelasId, mapelId, tahunAjaranId });

        if (!kelasId || !mapelId) {
            UI.toast('warning', 'Pilih kelas dan mata pelajaran terlebih dahulu');
            return;
        }

        console.log('📝 Filter valid, loading data...');
        this.loadDaftarNilai({
            kelas_id: kelasId,
            mapel_id: mapelId,
            tahun_ajaran_id: tahunAjaranId
        });
    },

    resetFilter() {
        document.getElementById('filter-kelas').value = '';
        document.getElementById('filter-mapel').value = '';
        this.currentKelasId = null;
        this.currentMapelId = null;

        // Clear filter di session backend
        Api.get('/api/nilai', {
            kelas_id: 0,
            mapel_id: 0,
            tahun_ajaran_id: 0
        }).catch(() => {
            // no-op: reset UI tetap berjalan walau request clear session gagal
        });

        const tbody = document.getElementById('tbody-daftar-nilai');
        if (tbody) {
            tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted">Pilih filter kelas dan mapel untuk melihat data</td></tr>';
        }
        
        // Hide summary info
        const summaryInfo = document.getElementById('summary-info');
        if (summaryInfo) {
            summaryInfo.classList.add('d-none');
        }
    },

    async loadDaftarNilai(filter) {
        console.log('📝 loadDaftarNilai called with:', filter);
        UI.toast('loading', 'Memuat data...');

        try {
            // Extract and validate filter parameters
            const kelasId = parseInt(filter?.kelas_id ?? 0);
            const mapelId = parseInt(filter?.mapel_id ?? 0);
            const tahunAjaranId = parseInt(filter?.tahun_ajaran_id ?? 1);

            // Simpan filter aktif di state
            this.currentKelasId = kelasId;
            this.currentMapelId = mapelId;

            console.log('📝 Extracted parameters:', { kelasId, mapelId, tahunAjaranId });
            console.log('📝 Requesting API with:', { kelas_id: kelasId, mapel_id: mapelId, tahun_ajaran_id: tahunAjaranId });

            const response = await Api.get('/api/nilai', {
                kelas_id: kelasId,
                mapel_id: mapelId,
                tahun_ajaran_id: tahunAjaranId
            });

            console.log('📝 API response:', response);

            if (response.success) {
                console.log('📝 Response success, data length:', response.data?.length ?? 0);
                console.log('📝 Data content:', response.data);
                this.renderDaftarTabel(response.data, { kelas_id: kelasId, mapel_id: mapelId });
                UI.hideToast();
            } else {
                console.warn('📝 API error response:', response.message);
                UI.toast('error', response.message);
            }
        } catch (error) {
            console.error('📝 Error loading daftar nilai:', error);
            UI.toast('error', 'Gagal memuat data: ' + error.message);
        }
    },

    renderDaftarTabel(data, filter) {
        console.log('📝 renderDaftarTabel called with data:', data);
        
        const tbody = document.getElementById('tbody-daftar-nilai');
        if (!tbody) {
            console.error('📝 tbody-daftar-nilai not found');
            return;
        }

        // Clear existing content first
        tbody.innerHTML = '';

        // Check if filters are properly applied
        if (!this.currentKelasId || !this.currentMapelId) {
            console.warn('📝 Filters not applied - currentKelasId:', this.currentKelasId, 'currentMapelId:', this.currentMapelId);
            tbody.innerHTML = `<tr>
                <td colspan="5" class="text-center text-muted">
                    ⚠️ Pilih kelas dan mata pelajaran terlebih dahulu
                </td>
            </tr>`;
            
            const summaryInfo = document.getElementById('summary-info');
            if (summaryInfo) {
                summaryInfo.classList.add('d-none');
            }

            const summaryInputBtn = document.getElementById('summary-input-btn');
            if (summaryInputBtn) {
                summaryInputBtn.style.display = 'none';
                summaryInputBtn.setAttribute('href', '#');
            }
            return;
        }

        // Safely check if data is empty
        if (!data || !Array.isArray(data) || data.length === 0) {
            console.log('📝 No data to render');
            tbody.innerHTML = `<tr>
                <td colspan="5" class="text-center text-muted">
                    Tidak ada siswa di kelas ini
                </td>
            </tr>`;
            
            // Hide summary info
            const summaryInfo = document.getElementById('summary-info');
            if (summaryInfo) {
                summaryInfo.classList.add('d-none');
            }

            const summaryInputBtn = document.getElementById('summary-input-btn');
            if (summaryInputBtn) {
                summaryInputBtn.style.display = 'none';
                summaryInputBtn.setAttribute('href', '#');
            }
            return;
        }

        console.log('📝 Rendering table with', data.length, 'siswa');

        // Loop data dan render baris per siswa
        let html = '';
        let sudahInput = 0;

        data.forEach((siswa, index) => {
            // Check if student has nilai
            const sudah = siswa.nilai && typeof siswa.nilai === 'object' && Object.keys(siswa.nilai).length > 0;
            if (sudah) sudahInput++;

            // Foto URL with fallback (support filename or full uploads path)
            const fotoPath = siswa.foto
                ? (String(siswa.foto).includes('uploads/')
                    ? `/${String(siswa.foto).replace(/^\/+/, '')}`
                    : `/uploads/foto_siswa/${siswa.foto}`)
                : '';
            const fotoUrl = fotoPath
                ? `${App.BASE_URL}${fotoPath}`
                : `${App.BASE_URL}/assets/img/avatar-placeholder.png`;

            html += `<tr>
                <td class="text-center">${index + 1}</td>
                <td>
                    <img src="${fotoUrl}" width="32" height="32"
                         class="rounded-circle me-2"
                         style="object-fit: cover;"
                         onerror="this.src='${App.BASE_URL}/assets/img/avatar-placeholder.png'">
                    ${Utils.escapeHtml(siswa.nama_lengkap)}
                </td>
                <td>${Utils.escapeHtml(siswa.nisn)}</td>
                <td>${Utils.escapeHtml(siswa.nis)}</td>
                <td>
                    <span class="badge ${sudah ? 'bg-success' : 'bg-warning'}">
                        ${sudah ? '✓ Sudah' : '○ Belum'}
                    </span>
                </td>
            </tr>`;
        });

        tbody.innerHTML = html;
        
        console.log('📝 Table rendered successfully:', { total: data.length, sudahInput, belumInput: data.length - sudahInput });

        // Update summary bar if elements exist
        const summaryTotal = document.getElementById('summary-total');
        const summarySudah = document.getElementById('summary-sudah');
        const summaryBelum = document.getElementById('summary-belum');
        const summaryInfo = document.getElementById('summary-info');

        if (summaryTotal) summaryTotal.textContent = data.length;
        if (summarySudah) summarySudah.textContent = sudahInput;
        if (summaryBelum) summaryBelum.textContent = data.length - sudahInput;
        
        // Show summary bar if it exists
        if (summaryInfo) {
            summaryInfo.classList.remove('d-none');
        }

        const summaryInputBtn = document.getElementById('summary-input-btn');
        if (summaryInputBtn && this.currentKelasId && this.currentMapelId) {
            summaryInputBtn.setAttribute('href', `${App.BASE_URL}/nilai/kelas/${this.currentKelasId}/mapel/${this.currentMapelId}`);
            summaryInputBtn.style.display = 'inline-block';
        }
    },

    // ── BOBOT SETTINGS ───────────────────────────────────────────────────────
    async loadBobotSettings() {
        try {
            const response = await Api.get('/api/nilai/bobot');
            if (response.success && response.data) {
                const bobotList = response.data.bobot || [];
                
                bobotList.forEach(b => {
                    const input = document.getElementById(`bobot-${b.jenis_nilai.toLowerCase()}`);
                    if (input) {
                        input.value = b.bobot;
                    }
                });

                this.updateTotalBobot();
            }
        } catch (error) {
            console.error('Error loading bobot:', error);
        }
    },

    updateTotalBobot() {
        const inputs = document.querySelectorAll('.bobot-input');
        let total = 0;

        inputs.forEach(input => {
            total += parseFloat(input.value) || 0;
        });

        const display = document.getElementById('total-bobot-display');
        const errorDiv = document.getElementById('bobot-error');

        if (display) {
            display.textContent = total.toFixed(0);
        }

        if (errorDiv) {
            if (total !== 100) {
                errorDiv.style.display = 'block';
            } else {
                errorDiv.style.display = 'none';
            }
        }
    },

    async submitBobot(form) {
        const total = parseFloat(document.getElementById('total-bobot-display').textContent);

        if (total !== 100) {
            UI.toast('warning', 'Total bobot harus tepat 100%');
            return;
        }

        try {
            UI.toast('loading', 'Menyimpan bobot...');

            // Extract endpoint from form action attribute or data-action
            const endpoint = form.getAttribute('action') 
                          || form.getAttribute('data-action') 
                          || '/api/nilai/bobot';
            
            // Create FormData from form
            const formData = new FormData(form);

            const response = await Api.postForm(endpoint, formData);

            if (response.success) {
                UI.toast('success', 'Bobot berhasil disimpan');
            } else {
                UI.toast('error', response.message);
            }
        } catch (error) {
            console.error('Error submitting bobot:', error);
            UI.toast('error', 'Gagal menyimpan bobot');
        }
    },

    // ── KKM SETTINGS ─────────────────────────────────────────────────────────
    async loadKkmSettings() {
        try {
            const response = await Api.get('/api/nilai/kkm');
            if (response.success && response.data) {
                this.renderKkmTable(response.data);
            }
        } catch (error) {
            console.error('Error loading KKM:', error);
        }
    },

    renderKkmTable(kkmList) {
        const tbody = document.querySelector('#tabel-kkm tbody');
        const emptyState = document.getElementById('kkm-empty-state');
        
        // Safety check - if tbody doesn't exist, skip rendering
        if (!tbody) {
            console.warn('KKM table tbody not found in DOM');
            return;
        }
        
        if (!kkmList || kkmList.length === 0) {
            tbody.innerHTML = '<tr><td colspan="3" class="text-center text-muted">Tidak ada data KKM</td></tr>';
            // Show empty state with duplicate button
            if (emptyState) {
                emptyState.classList.remove('d-none');
            }
            return;
        }

        // Hide empty state
        if (emptyState) {
            emptyState.classList.add('d-none');
        }

        tbody.innerHTML = kkmList.map(k => `
            <tr>
                <td>${Utils.escapeHtml(k.kode_mapel)}</td>
                <td>${Utils.escapeHtml(k.nama_mapel)}</td>
                <td>
                    <input type="number" 
                           class="form-control form-control-sm" 
                           name="kkm[${k.mapel_id}]" 
                           min="0" 
                           max="100" 
                           step="0.01" 
                           value="${k.nilai_kkm}"
                           required>
                </td>
            </tr>
        `).join('');
    },

    async handleDuplikatKkm() {
        if (!confirm('Duplikat KKM dari tahun ajaran sebelumnya?')) {
            return;
        }

        try {
            UI.toast('loading', 'Menduplikasi KKM...');

            // Get current tahun_ajaran from page or use active one
            const btnDuplikat = document.getElementById('btn-duplikat-kkm');
            const tahunAjaranId = btnDuplikat?.closest('form').querySelector('input[name="tahun_ajaran_id"]')?.value
                               || document.querySelector('meta[name="tahun_ajaran_aktif"]')?.content
                               || 2; // Default tahun ajaran

            const formData = new FormData();
            formData.append('csrf_token', document.querySelector('input[name="csrf_token"]').value);
            formData.append('target_tahun_ajaran_id', tahunAjaranId);

            const response = await Api.postForm('/api/nilai/kkm-duplikat', formData);

            if (response.success) {
                UI.toast('success', `KKM berhasil diduplikasi! (${response.data.count} mapel)`);
                // Reload KKM table
                this.loadKkmSettings();
            } else {
                UI.toast('error', response.message || 'Gagal menduplikasi KKM');
            }
        } catch (error) {
            console.error('Error duplicating KKM:', error);
            UI.toast('error', 'Gagal menduplikasi KKM');
        }
    },

    async submitKkm(form) {
        try {
            UI.toast('loading', 'Menyimpan KKM...');

            // Extract endpoint from form action attribute or data-action
            const endpoint = form.getAttribute('action') 
                          || form.getAttribute('data-action') 
                          || '/api/nilai/kkm';
            
            // Create FormData from form
            const formData = new FormData(form);

            const response = await Api.postForm(endpoint, formData);

            if (response.success) {
                UI.toast('success', 'KKM berhasil disimpan');
            } else {
                UI.toast('error', response.message);
            }
        } catch (error) {
            console.error('Error submitting KKM:', error);
            UI.toast('error', 'Gagal menyimpan KKM');
        }
    },

    // ── INPUT PAGE ───────────────────────────────────────────────────────────
    initInputPage() {
        console.log('📝 NilaiModule: Input page init');

        const form = document.getElementById('form-nilai');
        if (!form) return;

        // Parse bobot dan KKM dari form dataset
        const bobotData = form.dataset.bobot;
        const kkmValue = parseFloat(form.dataset.kkm) || 70;

        if (bobotData) {
            this.bobot = JSON.parse(bobotData);
        }
        this.kkm = kkmValue;

        console.log('📝 Bobot:', this.bobot);
        console.log('📝 KKM:', this.kkm);

        const btnSwitch = document.getElementById('btn-switch-kelas-mapel');
        if (btnSwitch) {
            btnSwitch.addEventListener('click', () => {
                const kelasSelect = document.getElementById('switch-kelas');
                const mapelSelect = document.getElementById('switch-mapel');
                const kelasId = parseInt(kelasSelect?.value || '0', 10);
                const mapelId = parseInt(mapelSelect?.value || '0', 10);

                if (!kelasId || !mapelId) {
                    UI.toast('warning', 'Pilih kelas dan mata pelajaran terlebih dahulu');
                    return;
                }

                window.location.href = `${App.BASE_URL}/nilai/kelas/${kelasId}/mapel/${mapelId}`;
            });
        }

        // Event: Input nilai berubah → hitung ulang nilai akhir
        const nilaiInputs = form.querySelectorAll('.nilai-input');
        nilaiInputs.forEach(input => {
            input.addEventListener('input', (e) => {
                const row = e.target.closest('tr');
                this.hitungNilaiAkhir(row);
                this.updateSummaryRow();
            });
        });

        // Event: Submit form
        form.addEventListener('submit', (e) => {
            e.preventDefault();
            this.submitNilai(form);
        });

        // Hitung nilai akhir existing
        const rows = form.querySelectorAll('tbody tr[data-siswa-id]');
        rows.forEach(row => this.hitungNilaiAkhir(row));
        this.updateSummaryRow();
    },

    hitungNilaiAkhir(row) {
        const inputs = row.querySelectorAll('.nilai-input');
        let nilaiAkhir = 0;

        inputs.forEach(input => {
            const jenis = input.dataset.jenis;
            const nilai = parseFloat(input.value) || 0;
            const bobot = parseFloat(this.bobot[jenis]) || 0;

            nilaiAkhir += (nilai * (bobot / 100));
        });

        // Update display
        const badgeEl = row.querySelector('.nilai-akhir');
        if (badgeEl) {
            badgeEl.textContent = nilaiAkhir > 0 ? nilaiAkhir.toFixed(4) : '-';

            // Color coding
            badgeEl.classList.remove('bg-success', 'bg-danger', 'bg-secondary');
            if (nilaiAkhir === 0) {
                badgeEl.classList.add('bg-secondary');
            } else if (nilaiAkhir >= this.kkm) {
                badgeEl.classList.add('bg-success');
            } else {
                badgeEl.classList.add('bg-danger');
            }
        }
    },

    updateSummaryRow() {
        const form = document.getElementById('form-nilai');
        if (!form) return;

        const rows = form.querySelectorAll('tbody tr[data-siswa-id]');
        const jenisNilai = ['UH', 'UTS', 'UAS', 'Tugas', 'Praktik'];
        const totals = { UH: 0, UTS: 0, UAS: 0, Tugas: 0, Praktik: 0 };
        const counts = { UH: 0, UTS: 0, UAS: 0, Tugas: 0, Praktik: 0 };
        let totalAkhir = 0;
        let countAkhir = 0;

        rows.forEach(row => {
            jenisNilai.forEach(jenis => {
                const input = row.querySelector(`.nilai-input[data-jenis="${jenis}"]`);
                if (input) {
                    const nilai = parseFloat(input.value) || 0;
                    if (nilai > 0) {
                        totals[jenis] += nilai;
                        counts[jenis]++;
                    }
                }
            });

            // Nilai akhir
            const badgeEl = row.querySelector('.nilai-akhir');
            if (badgeEl) {
                const nilai = parseFloat(badgeEl.textContent) || 0;
                if (nilai > 0) {
                    totalAkhir += nilai;
                    countAkhir++;
                }
            }
        });

        // Update avg displays
        jenisNilai.forEach(jenis => {
            const avgEl = document.getElementById(`avg-${jenis.toLowerCase()}`);
            if (avgEl) {
                const avg = counts[jenis] > 0 ? (totals[jenis] / counts[jenis]).toFixed(2) : '-';
                avgEl.textContent = avg;
            }
        });

        const avgAkhirEl = document.getElementById('avg-akhir');
        if (avgAkhirEl) {
            const avg = countAkhir > 0 ? (totalAkhir / countAkhir).toFixed(2) : '-';
            avgAkhirEl.textContent = avg;
        }
    },

    async submitNilai(form) {
        try {
            UI.toast('loading', 'Menyimpan nilai...');

            // Extract endpoint from form action attribute or data-action
            const endpoint = form.getAttribute('action') 
                          || form.getAttribute('data-action') 
                          || '/nilai/simpan';
            
            // Create FormData from form
            const formData = new FormData(form);

            const response = await Api.postForm(endpoint, formData);

            if (response.success) {
                UI.toast('success', 'Nilai berhasil disimpan');
                
                // Reload setelah 1 detik
                setTimeout(() => {
                    window.location.reload();
                }, 1000);
            } else {
                UI.toast('error', response.message || 'Gagal menyimpan nilai');
            }
        } catch (error) {
            console.error('Error submitting nilai:', error);
            UI.toast('error', 'Gagal menyimpan nilai');
        }
    },

    // ── REKAP PAGE ───────────────────────────────────────────────────────────
    initRekapPage() {
        console.log('📝 NilaiModule: Rekap page init');

        // Check if chart data available
        if (typeof rekapChartData !== 'undefined') {
            this.renderGrafikRekap(rekapChartData);
        }

        // Export buttons
        const exportButtons = document.querySelectorAll('.btn-export');
        exportButtons.forEach(btn => {
            btn.addEventListener('click', () => {
                const format = btn.dataset.format;
                this.exportNilai(format);
            });
        });
    },

    renderGrafikRekap(data) {
        const canvas = document.getElementById('chart-rekap-nilai');
        if (!canvas || !data || !data.siswa) return;

        const labels = data.siswa.map(s => s.nama_lengkap);
        const rataRata = data.siswa.map(s => s.rata_rata);

        new Chart(canvas, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Rata-rata Nilai',
                    data: rataRata,
                    backgroundColor: 'rgba(54, 162, 235, 0.5)',
                    borderColor: 'rgba(54, 162, 235, 1)',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        display: false
                    },
                    title: {
                        display: true,
                        text: 'Rata-rata Nilai Siswa'
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100
                    }
                }
            }
        });
    },

    exportNilai(format) {
        UI.toast('info', `Export ${format.toUpperCase()} sedang dalam pengembangan`);
        // TODO: Implement actual export functionality
    },

    // ── SISWA PAGE ───────────────────────────────────────────────────────────
    initSiswaPage() {
        console.log('📝 NilaiModule: Siswa page init');

        // Check if chart data available
        if (typeof nilaiSiswaData !== 'undefined') {
            this.renderGrafikNilaiSiswa(nilaiSiswaData);
        }
    },

    renderGrafikNilaiSiswa(data) {
        const canvas = document.getElementById('chart-nilai-siswa');
        if (!canvas || !data) return;

        const labels = data.map(n => n.nama_mapel);
        const nilaiAkhir = data.map(n => n.nilai_akhir);
        const kkmValues = data.map(n => n.kkm);

        new Chart(canvas, {
            type: 'radar',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: 'Nilai Akhir',
                        data: nilaiAkhir,
                        backgroundColor: 'rgba(75, 192, 192, 0.2)',
                        borderColor: 'rgba(75, 192, 192, 1)',
                        borderWidth: 2
                    },
                    {
                        label: 'KKM',
                        data: kkmValues,
                        backgroundColor: 'rgba(255, 99, 132, 0.2)',
                        borderColor: 'rgba(255, 99, 132, 1)',
                        borderWidth: 2
                    }
                ]
            },
            options: {
                responsive: true,
                scales: {
                    r: {
                        beginAtZero: true,
                        max: 100
                    }
                }
            }
        });
    }
};

// ── AUTO-INIT & EXPORT ──────────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('nilai-app') || 
        document.getElementById('nilai-input-app') || 
        document.getElementById('nilai-rekap-app') || 
        document.getElementById('nilai-siswa-app')) {
        NilaiModule.init();
    }
});

// Export ke window untuk akses global
window.NilaiModule = NilaiModule;

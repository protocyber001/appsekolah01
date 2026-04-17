const PpdbAdminNilaiModule = {
    init() {
        this.app = document.getElementById('ppdbNilaiApp');
        if (!this.app) return;

        this.seleksiId = parseInt(this.app.dataset.seleksiId || '0', 10);
        this.isReadOnly = this.app.dataset.readOnly === '1';
        this.bindRowSave();
        this.bindRowHistory();
        this.bindGenerateButtons();
        this.bindRealtimeFinalScore();
        this.bindPrestasiConfirmationModal();
    },

    bindPrestasiConfirmationModal() {
        const modalEl = document.getElementById('modalKonfirmasiPrestasi');
        const confirmBtn = document.getElementById('btnKonfirmasiYa');
        const calonNameEl = document.getElementById('konfirmasiCalonNama');

        if (!modalEl || !confirmBtn || !calonNameEl) {
            return;
        }

        let pendingCalonId = 0;
        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);

        document.querySelectorAll('input[data-field="poin_prestasi_raw"]').forEach((input) => {
            input.addEventListener('focus', () => {
                const row = input.closest('.nilai-row');
                const calonId = parseInt(row?.dataset.calonId || '0', 10);
                const calonNama = row?.dataset.calonNama || 'Calon Siswa';

                if (calonId <= 0) {
                    return;
                }

                pendingCalonId = calonId;
                calonNameEl.textContent = calonNama;
                modal.show();
            });
        });

        confirmBtn.addEventListener('click', () => {
            if (pendingCalonId <= 0) {
                return;
            }
            window.location.href = `/admin/ppdb/calon-siswa/${pendingCalonId}#berkas-section`;
        });
    },

    bindRowHistory() {
        document.querySelectorAll('.btn-history-row').forEach((btn) => {
            btn.addEventListener('click', async () => {
                const row = btn.closest('.nilai-row');
                if (!row) return;

                const calonId = parseInt(row.dataset.calonId || '0', 10);
                const calonNama = row.dataset.calonNama || '-';
                if (calonId <= 0 || this.seleksiId <= 0) {
                    UI.toast('Data calon/seleksi tidak valid', 'error');
                    return;
                }

                await this.showHistoryModal(calonId, calonNama);
            });
        });
    },

    async showHistoryModal(calonId, calonNama) {
        const nameEl = document.getElementById('riwayatCalonNama');
        const loadingEl = document.getElementById('riwayatLoading');
        const containerEl = document.getElementById('riwayatContainer');
        const bodyEl = document.getElementById('riwayatBody');
        const modalEl = document.getElementById('modalRiwayatNilai');

        if (!nameEl || !loadingEl || !containerEl || !bodyEl || !modalEl) {
            UI.toast('Komponen modal riwayat tidak ditemukan', 'error');
            return;
        }

        nameEl.textContent = calonNama;
        loadingEl.style.display = 'block';
        containerEl.style.display = 'none';
        bodyEl.innerHTML = '';

        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
        modal.show();

        try {
            const res = await Api.get(`/api/ppdb/nilai-calon/${calonId}/history`, {
                seleksi_id: this.seleksiId,
                limit: 50,
            });

            if (!res.success) {
                loadingEl.textContent = res.message || 'Gagal memuat riwayat';
                return;
            }

            const rows = Array.isArray(res.data) ? res.data : [];
            if (rows.length === 0) {
                loadingEl.textContent = 'Belum ada riwayat perubahan.';
                return;
            }

            const toNum = (x) => {
                const n = parseFloat(x ?? 0);
                return Number.isNaN(n) ? 0 : n;
            };
            const fmtDelta = (oldVal, newVal) => {
                const o = toNum(oldVal);
                const n = toNum(newVal);
                const delta = (n - o).toFixed(2);
                const badge = (n - o) > 0 ? 'success' : ((n - o) < 0 ? 'danger' : 'secondary');
                return `<div><span class="text-muted">${o.toFixed(2)}</span> → <strong>${n.toFixed(2)}</strong> <span class="badge bg-${badge}">${delta}</span></div>`;
            };

            rows.forEach((r) => {
                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td>${r.changed_at || '-'}</td>
                    <td>${r.changed_by_name || 'System'}</td>
                    <td>${fmtDelta(r.old_nilai_ujian_internal, r.new_nilai_ujian_internal)}</td>
                    <td>${fmtDelta(r.old_nilai_tka, r.new_nilai_tka)}</td>
                    <td>${fmtDelta(r.old_nilai_rapor_8_9, r.new_nilai_rapor_8_9)}</td>
                    <td>${fmtDelta(r.old_nilai_prestasi, r.new_nilai_prestasi)}</td>
                    <td>${fmtDelta(r.old_nilai_akhir_komposit, r.new_nilai_akhir_komposit)}</td>
                `;
                bodyEl.appendChild(tr);
            });

            loadingEl.style.display = 'none';
            containerEl.style.display = 'block';
        } catch (e) {
            loadingEl.textContent = 'Terjadi kesalahan saat memuat riwayat.';
        }
    },

    bindRowSave() {
        document.querySelectorAll('.btn-save-row').forEach((btn) => {
            btn.addEventListener('click', async () => {
                if (this.isReadOnly) {
                    UI.toast('Periode seleksi sudah tutup. Nilai tidak dapat diubah.', 'error');
                    return;
                }

                const row = btn.closest('.nilai-row');
                if (!row) return;

                const calonId = parseInt(row.dataset.calonId || '0', 10);
                if (calonId <= 0 || this.seleksiId <= 0) {
                    UI.toast('Data calon/seleksi tidak valid', 'error');
                    return;
                }

                const payload = {
                    seleksi_id: this.seleksiId,
                    nilai_ujian_internal: this.getField(row, 'nilai_ujian_internal'),
                    nilai_tka: this.getField(row, 'nilai_tka'),
                    nilai_rapor_8_9: this.getField(row, 'nilai_rapor_8_9'),
                };

                const err = this.validate(payload);
                if (err) {
                    UI.toast(err, 'error');
                    return;
                }

                const old = btn.innerHTML;
                btn.disabled = true;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

                try {
                    const res = await Api.put(`/api/ppdb/nilai-calon/${calonId}`, payload);
                    if (res.success) {
                        this.applySavedResult(row, res.data || null);
                        UI.toast('Nilai berhasil disimpan', 'success');
                    } else {
                        UI.toast(res.message || 'Gagal menyimpan nilai', 'error');
                    }
                } catch (e) {
                    const detail = (e && e.message) ? `: ${e.message}` : '';
                    UI.toast(`Terjadi kesalahan saat simpan nilai${detail}`, 'error');
                } finally {
                    btn.disabled = false;
                    btn.innerHTML = old;
                }
            });
        });
    },

    bindGenerateButtons() {
        const btnGenerate = document.getElementById('btnGenerateNilai');
        const btnForce = document.getElementById('btnGenerateNilaiForce');

        if (btnGenerate) {
            btnGenerate.addEventListener('click', async () => {
                await this.generate(false, btnGenerate);
            });
        }

        if (btnForce) {
            btnForce.addEventListener('click', async () => {
                if (!confirm('Generate ulang nilai dengan --force? Nilai yang sudah ada akan ditimpa.')) return;
                await this.generate(true, btnForce);
            });
        }
    },

    async generate(force, buttonEl) {
        if (this.isReadOnly) {
            UI.toast('Periode seleksi sudah tutup. Generate nilai dinonaktifkan.', 'error');
            return;
        }

        const old = buttonEl.innerHTML;
        buttonEl.disabled = true;
        buttonEl.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';

        try {
            const res = await Api.post('/api/ppdb/nilai-calon/generate', {
                force: force,
                seleksi_id: this.seleksiId,
            });
            if (res.success) {
                UI.toast('Generate nilai selesai. Halaman akan dimuat ulang.', 'success');
                setTimeout(() => window.location.reload(), 900);
            } else {
                UI.toast(res.message || 'Generate nilai gagal', 'error');
                if (Array.isArray(res.output) && res.output.length) {
                    console.error('Generator output:', res.output.join('\n'));
                }
            }
        } catch (e) {
            UI.toast('Terjadi kesalahan saat generate nilai', 'error');
        } finally {
            buttonEl.disabled = false;
            buttonEl.innerHTML = old;
        }
    },

    bindRealtimeFinalScore() {
        document.querySelectorAll('.nilai-row').forEach((row) => {
            row.querySelectorAll('.input-nilai').forEach((el) => {
                el.addEventListener('input', () => this.renderFinal(row));
            });
            this.renderFinal(row);
        });
    },

    getField(row, field, integer = false) {
        const el = row.querySelector(`.input-nilai[data-field="${field}"]`);
        if (!el) return integer ? 0 : 0.0;
        const val = integer ? parseInt(el.value || '0', 10) : parseFloat(el.value || '0');
        if (Number.isNaN(val)) return integer ? 0 : 0.0;
        return val;
    },

    validate(payload) {
        const inRange = (v) => typeof v === 'number' && !Number.isNaN(v) && v >= 0 && v <= 100;
        if (!inRange(payload.nilai_ujian_internal)) return 'Nilai ujian internal harus 0-100';
        if (!inRange(payload.nilai_tka)) return 'Nilai TKA harus 0-100';
        if (!inRange(payload.nilai_rapor_8_9)) return 'Nilai rapor harus 0-100';
        return '';
    },

    renderFinal(row) {
        const internal = this.getField(row, 'nilai_ujian_internal');
        const tka = this.getField(row, 'nilai_tka');
        const rapor = this.getField(row, 'nilai_rapor_8_9');
        const prestasi = this.getField(row, 'nilai_prestasi');
        const akhir = ((internal * 0.30) + (tka * 0.30) + (rapor * 0.30) + (prestasi * 0.10));
        const el = row.querySelector('.nilai-akhir');
        if (el) el.textContent = akhir.toFixed(2);
    },

    applySavedResult(row, result) {
        this.renderFinal(row);

        if (result && typeof result.nilai_akhir_komposit === 'number') {
            const nilaiAkhirEl = row.querySelector('.nilai-akhir');
            if (nilaiAkhirEl) {
                nilaiAkhirEl.textContent = result.nilai_akhir_komposit.toFixed(2);
            }
        }

        if (result && Number.isInteger(result.ranking_global)) {
            const peringkatEl = row.querySelector('.badge-peringkat');
            if (peringkatEl) {
                peringkatEl.textContent = `Peringkat #${result.ranking_global}`;
            }
        }
    }
};

document.addEventListener('DOMContentLoaded', () => PpdbAdminNilaiModule.init());

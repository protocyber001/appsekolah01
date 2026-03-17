/**
 * ═══════════════════════════════════════════════════════════════════════════
 * JadwalPiketModule — Manajemen Jadwal Guru Piket
 * ═══════════════════════════════════════════════════════════════════════════
 *
 * Fitur:
 *   - Tambah jadwal piket via modal → POST /api/jadwal-piket
 *   - Edit jadwal piket → POST /api/jadwal-piket/{id}
 *   - Hapus jadwal piket → POST /api/jadwal-piket/{id}/hapus
 *   - Update baris tabel tanpa reload halaman
 * ═══════════════════════════════════════════════════════════════════════════
 */

/* global bootstrap */

const JadwalPiketModule = {

    // ── State ─────────────────────────────────────────────────────────────────
    csrf          : '',
    tahunAjaranId : 0,
    editMode      : false,
    editId        : null,
    pendingHapusId: null,

    init() {
        const app = document.getElementById('jadwal-piket-app');
        if (!app) return;

        this.csrf          = app.dataset.csrf          || '';
        this.tahunAjaranId = parseInt(app.dataset.tahunAjaranId || '0', 10);

        this._bindEvents();
    },

    _bindEvents() {
        // Buka modal tambah
        document.getElementById('btn-tambah')
            ?.addEventListener('click', () => this._openModalTambah());

        // Simpan (tambah / edit)
        document.getElementById('btn-simpan')
            ?.addEventListener('click', () => this._simpan());

        // Edit rows
        document.querySelectorAll('.btn-edit').forEach(btn => {
            btn.addEventListener('click', () => this._openModalEdit(btn.dataset));
        });

        // Hapus rows
        document.querySelectorAll('.btn-hapus').forEach(btn => {
            btn.addEventListener('click', () => {
                this.pendingHapusId = btn.dataset.id;
                document.getElementById('hapus-nama').textContent = btn.dataset.nama;
                new bootstrap.Modal(document.getElementById('modal-hapus')).show();
            });
        });

        document.getElementById('btn-konfirmasi-hapus')
            ?.addEventListener('click', () => {
                if (this.pendingHapusId) this._hapus(this.pendingHapusId);
            });
    },

    // ── Modal Helpers ─────────────────────────────────────────────────────────

    _openModalTambah() {
        this.editMode = false;
        this.editId   = null;

        document.getElementById('modal-title').textContent = '📋 Tambah Jadwal Piket';
        document.getElementById('edit-id').value           = '';
        document.getElementById('sel-guru').value          = '';
        document.getElementById('sel-hari').value          = '';
        document.getElementById('sel-sesi').value          = 'penuh';
        document.getElementById('inp-jam-mulai').value     = '06:30';
        document.getElementById('inp-jam-selesai').value   = '08:00';
        document.getElementById('sel-active').value        = '1';
        document.getElementById('inp-catatan').value       = '';

        new bootstrap.Modal(document.getElementById('modal-form')).show();
    },

    _openModalEdit(data) {
        this.editMode = true;
        this.editId   = data.id;

        document.getElementById('modal-title').textContent = '✏️ Edit Jadwal Piket';
        document.getElementById('edit-id').value           = data.id;
        document.getElementById('sel-guru').value          = data.guruId;
        document.getElementById('sel-hari').value          = data.hari;
        document.getElementById('sel-sesi').value          = data.sesi;
        document.getElementById('inp-jam-mulai').value     = data.jamMulai;
        document.getElementById('inp-jam-selesai').value   = data.jamSelesai;
        document.getElementById('sel-active').value        = data.isActive;
        document.getElementById('inp-catatan').value       = data.catatan;

        new bootstrap.Modal(document.getElementById('modal-form')).show();
    },

    // ── CRUD ─────────────────────────────────────────────────────────────────

    async _simpan() {
        const guruId     = document.getElementById('sel-guru')?.value;
        const hari       = document.getElementById('sel-hari')?.value;
        const sesi       = document.getElementById('sel-sesi')?.value;
        const jamMulai   = document.getElementById('inp-jam-mulai')?.value;
        const jamSelesai = document.getElementById('inp-jam-selesai')?.value;
        const isActive   = document.getElementById('sel-active')?.value;
        const catatan    = document.getElementById('inp-catatan')?.value.trim();

        if (!guruId) { alert('Guru wajib dipilih.'); return; }
        if (!hari)   { alert('Hari wajib dipilih.'); return; }

        const spin = document.getElementById('spin-simpan');
        const btn  = document.getElementById('btn-simpan');
        if (spin) spin.classList.remove('d-none');
        if (btn)  btn.disabled = true;

        const endpoint = this.editMode
            ? `/api/jadwal-piket/${this.editId}`
            : `/api/jadwal-piket`;

        try {
            const json = await Api.post(endpoint, {
                guru_id        : guruId,
                tahun_ajaran_id: this.tahunAjaranId,
                hari,
                sesi,
                jam_mulai      : jamMulai,
                jam_selesai    : jamSelesai,
                is_active      : isActive,
                catatan,
            });

            bootstrap.Modal.getInstance(document.getElementById('modal-form'))?.hide();

            if (!json.success) {
                alert('Gagal: ' + (json.message || 'Terjadi kesalahan.'));
                return;
            }

            // Reload untuk sederhananya (tabel bisa di-rebuild, tapi reload lebih aman)
            location.reload();

        } catch (_e) {
            alert('Koneksi gagal. Coba lagi.');
        } finally {
            if (spin) spin.classList.add('d-none');
            if (btn)  btn.disabled = false;
        }
    },

    async _hapus(id) {
        const spin = document.getElementById('spin-hapus');
        if (spin) spin.classList.remove('d-none');

        try {
            const json = await Api.post(`/api/jadwal-piket/${id}/hapus`);

            bootstrap.Modal.getInstance(document.getElementById('modal-hapus'))?.hide();

            if (json.success) {
                document.getElementById('row-' + id)?.remove();

                // Update badge jumlah
                const badge = document.getElementById('badge-jumlah');
                if (badge) {
                    const now = document.querySelectorAll('#tbody-jadwal tr').length;
                    badge.textContent = now + ' jadwal';
                }
            } else {
                alert('Gagal: ' + (json.message || 'Terjadi kesalahan.'));
            }
        } catch (_e) {
            alert('Koneksi gagal.');
        } finally {
            if (spin) spin.classList.add('d-none');
        }
    },
};

document.addEventListener('DOMContentLoaded', () => JadwalPiketModule.init());

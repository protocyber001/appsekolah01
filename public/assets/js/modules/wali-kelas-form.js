/**
 * Module: Wali Kelas Form
 * Fungsi: Filter pilihan kelas berdasarkan tahun ajaran yang dipilih
 * Dependency: none
 */

const WaliKelasFormModule = {
    init() {
        const form = document.getElementById('formWaliKelas');
        if (!form) {
            return;
        }

        const mode = form.dataset.mode || 'create';
        if (mode !== 'create') {
            return;
        }

        this.form = form;
        this.tahunAjaranSelect = document.getElementById('tahunAjaranSelect');
        this.kelasSelect = document.getElementById('kelasSelect');

        if (!this.tahunAjaranSelect || !this.kelasSelect) {
            return;
        }

        this.allKelas = this.parseJsonDataset(form.dataset.allKelas, []);
        this.assignedClasses = this.parseJsonDataset(form.dataset.assignedClasses, {});

        this.bindEvents();
        this.renderAvailableClasses();
    },

    bindEvents() {
        this.tahunAjaranSelect.addEventListener('change', () => {
            this.renderAvailableClasses();
        });
    },

    renderAvailableClasses() {
        const selectedTahunAjaranId = String(this.tahunAjaranSelect.value || '');
        const assignedClassIds = Array.isArray(this.assignedClasses[selectedTahunAjaranId])
            ? this.assignedClasses[selectedTahunAjaranId].map((id) => Number(id))
            : [];

        const availableClasses = this.allKelas.filter((kelas) => {
            return !assignedClassIds.includes(Number(kelas.id));
        });

        this.kelasSelect.innerHTML = '';

        const defaultOption = document.createElement('option');
        defaultOption.value = '';
        defaultOption.textContent = '-- Pilih Kelas --';
        this.kelasSelect.appendChild(defaultOption);

        if (availableClasses.length === 0) {
            const emptyOption = document.createElement('option');
            emptyOption.value = '';
            emptyOption.textContent = 'Semua kelas sudah memiliki wali kelas aktif';
            emptyOption.disabled = true;
            this.kelasSelect.appendChild(emptyOption);
            this.kelasSelect.value = '';
            return;
        }

        availableClasses.forEach((kelas) => {
            const option = document.createElement('option');
            option.value = String(kelas.id);
            option.textContent = `${kelas.nama_kelas} (${Number(kelas.kapasitas || 0)} siswa)`;
            this.kelasSelect.appendChild(option);
        });
    },

    parseJsonDataset(rawValue, fallbackValue) {
        if (!rawValue) {
            return fallbackValue;
        }

        try {
            return JSON.parse(rawValue);
        } catch (error) {
            console.error('Gagal parse dataset WaliKelasFormModule:', error);
            return fallbackValue;
        }
    }
};

document.addEventListener('DOMContentLoaded', () => WaliKelasFormModule.init());

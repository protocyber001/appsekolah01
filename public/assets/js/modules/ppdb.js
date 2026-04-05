/**
 * PPDB Module — Dashboard Calon Siswa
 * Path: public/assets/js/modules/ppdb.js
 *
 * Handles:
 * - Upload berkas (dokumen persyaratan)
 * - View file berkas
 *
 * Reads config from data attributes on #ppdb-app:
 *   data-upload-url  → POST endpoint untuk upload berkas
 */

const PpdbModule = {
    init() {
        const app = document.getElementById('ppdb-app');
        if (!app) return;

        const uploadUrl = app.dataset.uploadUrl || '/ppdb/berkas/upload';

        PpdbModule.initUploadForm(uploadUrl);
        PpdbModule.initViewFile();
    },

    initUploadForm(uploadUrl) {
        const form = document.getElementById('formUploadBerkas');
        if (!form) return;

        form.addEventListener('submit', async (e) => {
            e.preventDefault();

            const submitBtn = form.querySelector('button[type="submit"]');
            const originalHTML = submitBtn.innerHTML;

            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Uploading...';

            try {
                const formData = new FormData(form);

                const response = await Api.postForm(uploadUrl, formData);

                if (response.success) {
                    UI.toast(response.message || 'Berkas berhasil diupload', 'success');
                    setTimeout(() => location.reload(), 1500);
                } else {
                    UI.toast(response.message || 'Gagal upload berkas', 'error');
                }
            } catch (error) {
                console.error('Upload error:', error);
                UI.toast('Terjadi kesalahan saat upload: ' + (error.message || 'Unknown error'), 'error');
            } finally {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalHTML;
            }
        });
    },

    initViewFile() {
        document.querySelectorAll('.btn-view-file').forEach((btn) => {
            btn.addEventListener('click', () => {
                const id = btn.dataset.id;
                if (id) {
                    window.open(App.BASE_URL + '/ppdb/berkas/' + id, '_blank');
                }
            });
        });
    },
};

document.addEventListener('DOMContentLoaded', () => PpdbModule.init());

<?php
/**
 * View: Admin Panitia PPDB
 * Path: app/Views/ppdb/admin-panitia.php
 */
?>

<div class="container-fluid mt-4">
    <?php include APP_PATH . '/Views/partials/ppdb_admin_nav.php'; ?>

    <!-- Header -->
    <div class="row mb-4 align-items-center">
        <div class="col-md-8">
            <h2 class="page-title mb-1">
                <i class="fas fa-user-tie"></i> Panitia PPDB
            </h2>
            <p class="text-muted mt-1">
                Kelola guru yang bertugas sebagai Panitia PPDB.
                Panitia dapat mengakses manajemen data pendaftar dan seleksi.
            </p>
        </div>
        <div class="col-md-4 text-md-end">
            <?php if (!empty($guruTersedia)): ?>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambahPanitia">
                    <i class="fas fa-user-plus"></i> Tambah Panitia
                </button>
            <?php else: ?>
                <button class="btn btn-secondary" disabled title="Semua guru sudah menjadi panitia">
                    <i class="fas fa-user-plus"></i> Tambah Panitia
                </button>
            <?php endif; ?>
        </div>
    </div>

    <!-- Flash messages -->
    <div id="alertContainer"></div>

    <!-- Tabel Panitia -->
    <div class="card">
        <div class="card-header bg-light d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="fas fa-list"></i> Daftar Panitia Aktif</h5>
            <span class="badge bg-primary"><?= count($panitia ?? []); ?> panitia</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width:50px">No</th>
                        <th>Nama Lengkap</th>
                        <th>Email</th>
                        <th>NIP</th>
                        <th>No. HP</th>
                        <th>Ditambahkan Oleh</th>
                        <th>Tanggal</th>
                        <th style="width:100px">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($panitia)): ?>
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="fas fa-users-slash fa-2x mb-2 d-block"></i>
                                Belum ada Panitia PPDB yang ditunjuk.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php $no = 1; ?>
                        <?php foreach ($panitia as $p): ?>
                            <tr>
                                <td><?= $no++; ?></td>
                                <td>
                                    <strong><?= htmlspecialchars(trim($p['nama_lengkap_gelar'])); ?></strong>
                                </td>
                                <td>
                                    <a href="mailto:<?= htmlspecialchars($p['email']); ?>">
                                        <?= htmlspecialchars($p['email']); ?>
                                    </a>
                                </td>
                                <td><?= htmlspecialchars($p['nip'] ?? '-'); ?></td>
                                <td><?= htmlspecialchars($p['no_hp'] ?? '-'); ?></td>
                                <td>
                                    <small class="text-muted"><?= htmlspecialchars($p['ditambahkan_oleh'] ?? 'Sistem'); ?></small>
                                </td>
                                <td>
                                    <small class="text-muted">
                                        <?= !empty($p['created_at']) ? date('d/m/Y', strtotime($p['created_at'])) : '-'; ?>
                                    </small>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-outline-danger btn-hapus-panitia"
                                        data-id="<?= (int) $p['id']; ?>"
                                        data-nama="<?= htmlspecialchars(trim($p['nama_lengkap_gelar'])); ?>">
                                        <i class="fas fa-user-minus"></i> Hapus
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Info Box -->
    <div class="alert alert-info mt-4">
        <i class="fas fa-info-circle"></i>
        <strong>Informasi:</strong> Guru yang ditunjuk sebagai Panitia PPDB akan mendapatkan akses ke Menu PPDB
        (Data Pendaftar, Periode Seleksi) setelah login ulang.
    </div>
</div>

<!-- Modal Tambah Panitia -->
<div class="modal fade" id="modalTambahPanitia" tabindex="-1" aria-labelledby="modalTambahPanitiaLabel">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTambahPanitiaLabel">
                    <i class="fas fa-user-plus"></i> Tambah Panitia PPDB
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="formTambahPanitia">
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" id="csrfToken"
                        value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? ''); ?>">

                    <div class="mb-3">
                        <label for="user_id" class="form-label">
                            <strong>Pilih Guru</strong>
                            <span class="text-danger">*</span>
                        </label>
                        <select name="user_id" id="user_id" class="form-select" required>
                            <option value="">-- Pilih Guru --</option>
                            <?php foreach ($guruTersedia ?? [] as $g): ?>
                                <option value="<?= (int) $g['user_id']; ?>">
                                    <?= htmlspecialchars(trim($g['nama_lengkap_gelar'])); ?>
                                    (<?= htmlspecialchars($g['email']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="invalid-feedback" id="errorUserId"></div>
                    </div>

                    <div class="alert alert-warning mb-0">
                        <i class="fas fa-exclamation-triangle"></i>
                        Guru yang dipilih akan mendapatkan akses ke menu PPDB setelah login ulang.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary" id="btnSimpanPanitia">
                        <i class="fas fa-save"></i> Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Konfirmasi Hapus -->
<div class="modal fade" id="modalHapusPanitia" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-user-minus"></i> Hapus dari Panitia?</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>
                    Hapus <strong id="namaHapus"></strong> dari daftar Panitia PPDB?
                </p>
                <p class="text-muted small mb-0">
                    Guru tersebut tidak akan lagi memiliki akses ke menu PPDB setelah login ulang.
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-danger" id="btnKonfirmasiHapus">
                    <i class="fas fa-user-minus"></i> Ya, Hapus
                </button>
            </div>
        </div>
    </div>
</div>

<div id="app"
    data-base-url="<?= url('/'); ?>">
</div>

<script>
(function () {
    const BASE_URL = document.getElementById('app').dataset.baseUrl ?? '';
    const CSRF_TOKEN = document.getElementById('csrfToken')?.value ?? '';

    let hapusId = null;

    // ── Tambah Panitia ────────────────────────────────────────────────────────
    document.getElementById('formTambahPanitia').addEventListener('submit', async function (e) {
        e.preventDefault();
        const btn  = document.getElementById('btnSimpanPanitia');
        const form = new FormData(this);

        btn.disabled = true;
        btn.textContent = 'Menyimpan...';

        try {
            const res  = await fetch(BASE_URL + '/admin/ppdb/panitia', {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: form,
            });
            const json = await res.json();

            if (json.success) {
                bootstrap.Modal.getInstance(document.getElementById('modalTambahPanitia')).hide();
                showAlert('success', json.message);
                setTimeout(() => location.reload(), 1000);
            } else {
                showAlert('danger', json.message ?? 'Gagal menyimpan');
            }
        } catch (err) {
            showAlert('danger', 'Terjadi kesalahan. Silakan coba lagi.');
        } finally {
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-save"></i> Simpan';
        }
    });

    // ── Hapus Panitia ─────────────────────────────────────────────────────────
    document.querySelectorAll('.btn-hapus-panitia').forEach(btn => {
        btn.addEventListener('click', function () {
            hapusId = this.dataset.id;
            document.getElementById('namaHapus').textContent = this.dataset.nama;
            new bootstrap.Modal(document.getElementById('modalHapusPanitia')).show();
        });
    });

    document.getElementById('btnKonfirmasiHapus').addEventListener('click', async function () {
        if (!hapusId) return;

        const btn  = this;
        btn.disabled = true;
        btn.textContent = 'Menghapus...';

        const form = new FormData();
        form.append('csrf_token', CSRF_TOKEN);

        try {
            const res  = await fetch(BASE_URL + '/admin/ppdb/panitia/' + hapusId + '/hapus', {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: form,
            });
            const json = await res.json();

            bootstrap.Modal.getInstance(document.getElementById('modalHapusPanitia')).hide();

            if (json.success) {
                showAlert('success', json.message);
                setTimeout(() => location.reload(), 1000);
            } else {
                showAlert('danger', json.message ?? 'Gagal menghapus');
            }
        } catch (err) {
            showAlert('danger', 'Terjadi kesalahan. Silakan coba lagi.');
        } finally {
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-user-minus"></i> Ya, Hapus';
        }
    });

    function showAlert(type, msg) {
        const el = document.getElementById('alertContainer');
        el.innerHTML = `<div class="alert alert-${type} alert-dismissible fade show" role="alert">
            ${msg}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>`;
        el.scrollIntoView({ behavior: 'smooth' });
    }
}());
</script>

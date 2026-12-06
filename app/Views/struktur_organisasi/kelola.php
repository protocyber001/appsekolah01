<?php

/**
 * ════════════════════════════════════════════════════════════════════════════
 * View: struktur_organisasi/kelola.php — CRUD Struktur Organisasi (Admin)
 * Form di atas (tambah/edit via ?edit={id}), daftar terkelompok di bawah.
 * ════════════════════════════════════════════════════════════════════════════
 */

require_once __DIR__ . '/../layouts/header.php';

$struktur = $struktur ?? [];
$editData = $editData ?? null;
$kandidatPegawai = $kandidatPegawai ?? [];
$tingkatLabel = $tingkatLabel ?? [];

$perTingkat = [];
foreach ($struktur as $s) {
    $perTingkat[(int) $s['tingkat']][] = $s;
}

$csrf = htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8');
$e = static function ($key) use ($editData): string {
    return htmlspecialchars((string) ($editData[$key] ?? ''), ENT_QUOTES, 'UTF-8');
};
?>

<div class="page-header">
    <div class="page-header-left">
        <h1>Kelola Struktur Organisasi</h1>
        <p>Tambah, ubah, hapus jabatan dalam organisasi sekolah</p>
    </div>
    <div class="page-header-right">
        <a class="btn btn-outline-secondary" href="/struktur-organisasi">← Lihat Bagan</a>
    </div>
</div>

<?php if (!empty($_SESSION['flash_success'])) : ?>
    <div class="alert alert-success"><?= htmlspecialchars((string) $_SESSION['flash_success'], ENT_QUOTES, 'UTF-8'); ?></div>
    <?php unset($_SESSION['flash_success']); ?>
<?php endif; ?>
<?php if (!empty($_SESSION['flash_error'])) : ?>
    <div class="alert alert-danger"><?= htmlspecialchars((string) $_SESSION['flash_error'], ENT_QUOTES, 'UTF-8'); ?></div>
    <?php unset($_SESSION['flash_error']); ?>
<?php endif; ?>

<!-- Form Tambah / Edit -->
<div class="card mb-3">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <?= $editData ? '✏️ Edit Jabatan: ' . htmlspecialchars((string) $editData['nama_jabatan'], ENT_QUOTES, 'UTF-8') : '➕ Tambah Jabatan'; ?>
        </h5>
    </div>
    <div class="card-body">
        <form action="/struktur-organisasi/kelola/simpan" method="POST" enctype="multipart/form-data"
              class="row g-3">
            <input type="hidden" name="csrf_token" value="<?= $csrf; ?>">
            <input type="hidden" name="id" value="<?= (int) ($editData['id'] ?? 0); ?>">
            <div class="col-12 col-md-4">
                <label class="form-label fw-semibold">Nama Jabatan <span class="text-danger">*</span></label>
                <input type="text" name="nama_jabatan" class="form-control" required maxlength="150"
                       placeholder="Contoh: Kepala Sekolah"
                       value="<?= $e('nama_jabatan'); ?>">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label fw-semibold">Tingkat *</label>
                <select name="tingkat" class="form-select" required>
                    <?php foreach ($tingkatLabel as $tKey => $tLabel) : ?>
                        <option value="<?= (int) $tKey; ?>"
                            <?= ((int) ($editData['tingkat'] ?? 1) === (int) $tKey) ? 'selected' : ''; ?>>
                            <?= (int) $tKey; ?> — <?= htmlspecialchars((string) $tLabel, ENT_QUOTES, 'UTF-8'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label fw-semibold">Urutan</label>
                <input type="number" name="urutan" class="form-control"
                       value="<?= (int) ($editData['urutan'] ?? 0); ?>" min="0">
                <div class="form-text">Angka kecil = tampil duluan</div>
            </div>
            <div class="col-12 col-md-4">
                <label class="form-label">Deskripsi (opsional)</label>
                <input type="text" name="deskripsi" class="form-control" maxlength="255"
                       placeholder="Contoh: Bidang Kurikulum"
                       value="<?= $e('deskripsi'); ?>">
            </div>
            <div class="col-12 col-md-4">
                <label class="form-label fw-semibold">Jabatan Atasan (Parent)</label>
                <select name="parent_id" class="form-select">
                    <option value="0"
                        <?= ((int) ($editData['parent_id'] ?? 0) === 0) ? 'selected' : ''; ?>>
                        — Puncak (tanpa atasan, contoh: Kepala Sekolah) —
                    </option>
                    <?php $editIdAktif = (int) ($editData['id'] ?? 0); ?>
                    <?php foreach ($struktur as $s) : ?>
                        <?php if ($editIdAktif > 0 && (int) $s['id'] === $editIdAktif) {
                            continue;
                        } ?>
                        <option value="<?= (int) $s['id']; ?>"
                            <?= ((int) ($editData['parent_id'] ?? 0) === (int) $s['id']) ? 'selected' : ''; ?>>
                            <?= htmlspecialchars((string) $s['nama_jabatan'], ENT_QUOTES, 'UTF-8'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <div class="form-text">Jabatan dengan parent sama tampil sejajar di bagan</div>
            </div>
            <div class="col-12 col-md-5">
                <label class="form-label fw-semibold">Pegawai — dari akun user (guru/admin)</label>
                <select name="user_id" class="form-select" id="so-user-select">
                    <option value="0">— Tanpa akun user (isi nama manual) —</option>
                    <?php foreach ($kandidatPegawai as $k) : ?>
                        <?php
                            $labelKandidat = (string) $k['nama_lengkap'] . ' (' . (string) $k['role'];
                            if ((string) $k['role'] === 'guru' && !empty($k['mapel_diampu'])) {
                                $labelKandidat .= ' ' . (string) $k['mapel_diampu'];
                            }
                            $labelKandidat .= ')';
                        ?>
                        <option value="<?= (int) $k['id']; ?>"
                            <?= ((int) ($editData['user_id'] ?? 0) === (int) $k['id']) ? 'selected' : ''; ?>>
                            <?= htmlspecialchars($labelKandidat, ENT_QUOTES, 'UTF-8'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-md-4">
                <label class="form-label fw-semibold">Nama Manual <small class="text-muted">(bila tanpa akun)</small></label>
                <input type="text" name="nama_pegawai" class="form-control" maxlength="150"
                       placeholder="Contoh: Siti — Kepala TU"
                       value="<?= $e('nama_pegawai'); ?>">
            </div>
            <div class="col-12 col-md-3">
                <label class="form-label">Foto Pegawai
                    <small class="text-muted">(jpg/png/webp — otomatis dikompres bila &gt;2MB)</small>
                </label>
                <input type="hidden" name="foto_terunggah" id="so-foto-path"
                       value="<?= $e('foto_pegawai'); ?>">
                <input type="file" name="foto_pegawai" id="so-foto-input" class="form-control"
                       accept=".jpg,.jpeg,.png,.webp">
                <div id="so-foto-status" class="form-text"></div>
                <div id="so-foto-preview" class="mt-2">
                    <?php if (!empty($editData['foto_pegawai'])) : ?>
                        <img src="<?= htmlspecialchars(fotoUrl((string) $editData['foto_pegawai']), ENT_QUOTES, 'UTF-8'); ?>"
                             alt="Foto pegawai" style="max-width: 120px; max-height: 120px; border-radius: 8px;">
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-12">
                <button type="submit" class="btn btn-primary">
                    <?= $editData ? '💾 Simpan Perubahan' : '➕ Tambah Jabatan'; ?>
                </button>
                <?php if ($editData) : ?>
                    <a class="btn btn-secondary" href="/struktur-organisasi/kelola">Batal Edit</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<!-- Daftar Jabatan -->
<div class="card">
    <div class="card-header">
        <h5 class="card-title mb-0">📋 Daftar Jabatan (<?= count($struktur); ?>)</h5>
    </div>
    <div class="card-body">
        <?php if ($struktur === []) : ?>
            <div class="text-center text-muted py-4">Belum ada jabatan. Tambahkan lewat form di atas.</div>
        <?php endif; ?>
        <?php foreach ($perTingkat as $tKey => $list) : ?>
            <h6 class="mt-3 text-uppercase text-muted" style="font-size: 12px; letter-spacing: 1px;">
                Tingkat <?= (int) $tKey; ?> —
                <?= htmlspecialchars((string) ($tingkatLabel[$tKey] ?? ''), ENT_QUOTES, 'UTF-8'); ?>
            </h6>
            <div class="table-responsive">
                <table class="table table-striped table-sm align-middle">
                    <thead>
                        <tr>
                            <th style="width: 60px;">Urutan</th>
                            <th>Jabatan</th>
                            <th>Pegawai</th>
                            <th>Deskripsi</th>
                            <th style="width: 240px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($list as $s) : ?>
                            <?php
                                $nama = trim((string) ($s['nama_gelar'] ?? ''));
                                if ($nama === '') {
                                    $nama = trim((string) ($s['user_nama'] ?? ''));
                                }
                                if ($nama === '') {
                                    $nama = trim((string) ($s['nama_pegawai'] ?? '')) ?: '—';
                                }
                            ?>
                            <tr>
                                <td><?= (int) $s['urutan']; ?></td>
                                <td class="fw-semibold">
                                    <?= htmlspecialchars((string) $s['nama_jabatan'], ENT_QUOTES, 'UTF-8'); ?>
                                </td>
                                <td><?= htmlspecialchars($nama, ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="small">
                                    <?= htmlspecialchars((string) ($s['deskripsi'] ?? '') ?: '-', ENT_QUOTES, 'UTF-8'); ?>
                                </td>
                                <td>
                                    <a class="btn btn-sm btn-outline-primary"
                                       href="/struktur-organisasi/kelola?edit=<?= (int) $s['id']; ?>">✏️ Edit</a>
                                    <form action="/struktur-organisasi/kelola/duplikat" method="POST" class="d-inline"
                                          onsubmit="return confirm('Duplikat jabatan ini? Salinan akan dibuat dengan urutan sejajar.');">
                                        <input type="hidden" name="csrf_token" value="<?= $csrf; ?>">
                                        <input type="hidden" name="id" value="<?= (int) $s['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-secondary">⧉ Duplikat</button>
                                    </form>
                                    <form action="/struktur-organisasi/kelola/hapus" method="POST" class="d-inline"
                                          onsubmit="return confirm('Hapus jabatan ini?');">
                                        <input type="hidden" name="csrf_token" value="<?= $csrf; ?>">
                                        <input type="hidden" name="id" value="<?= (int) $s['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">🗑 Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>

<script>
(function () {
    var input = document.getElementById('so-foto-input');
    var pathInput = document.getElementById('so-foto-path');
    var preview = document.getElementById('so-foto-preview');
    var status = document.getElementById('so-foto-status');
    var csrf = '<?= $csrf; ?>';
    if (!input) {
        return;
    }
    input.addEventListener('change', function () {
        var file = input.files && input.files[0];
        if (!file) {
            return;
        }
        status.textContent = '\u23f3 Mengunggah foto...';
        status.className = 'form-text text-muted';
        var fd = new FormData();
        fd.append('foto_pegawai', file);
        fd.append('csrf_token', csrf);
        fetch('/struktur-organisasi/kelola/upload-foto', {
            method: 'POST',
            headers: { 'X-CSRF-Token': csrf },
            body: fd
        }).then(function (r) { return r.json(); }).then(function (res) {
            input.value = '';
            if (res && res.success && res.data && res.data.path) {
                pathInput.value = res.data.path;
                preview.innerHTML = '';
                var img = document.createElement('img');
                img.src = res.data.url;
                img.alt = 'Foto pegawai';
                img.style.maxWidth = '120px';
                img.style.maxHeight = '120px';
                img.style.borderRadius = '8px';
                preview.appendChild(img);
                status.textContent = res.data.dikompres
                    ? '\u2705 Foto terunggah (dikompres otomatis menjadi \u22642MB).'
                    : '\u2705 Foto terunggah.';
                status.className = 'form-text text-success';
            } else {
                status.textContent = '\u274c ' + ((res && res.message) || 'Gagal mengunggah foto.');
                status.className = 'form-text text-danger';
            }
        }).catch(function () {
            input.value = '';
            status.textContent = '\u274c Gagal mengunggah foto (koneksi terputus).';
            status.className = 'form-text text-danger';
        });
    });
})();
</script>

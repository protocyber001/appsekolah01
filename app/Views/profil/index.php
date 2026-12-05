<?php require_once __DIR__ . '/../layouts/header.php'; ?>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>👤 Profil Saya</h2>
        <div class="gap-2" style="display: flex; gap: 0.5rem;">
            <a href="/profil/edit" class="btn btn-warning">✏️ Edit Profil</a>
            <a href="/dashboard" class="btn btn-secondary">← Kembali</a>
        </div>
    </div>
    <!-- Security Actions -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-header bg-light">
                    <h5 class="mb-0">🔒 Keamanan Akun</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <p class="text-muted">Kelola email dan password akun Anda untuk keamanan maksimal.</p>
                        </div>
                        <div class="col-md-6" style="display: flex; gap: 1rem; justify-content: flex-end;">
                            <a href="/profil/ubah-email" class="btn btn-outline-primary">
                                ✉️ Ubah Email
                            </a>
                            <a href="/profil/ubah-password" class="btn btn-outline-danger">
                                🔐 Ubah Password
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-md-4">
            <!-- Avatar & Status -->
            <div class="card shadow-sm mb-3">
                <div class="card-body text-center">
                    <?php if (!empty($profile['foto_url']) || !empty($profile['foto'])) : ?>
                        <div style="width: 120px; height: 120px; margin: 0 auto 1rem; border-radius: 50%; overflow: hidden; border: 3px solid #007bff;">
                            <img src="<?= htmlspecialchars($profile['foto_url'] ?? $profile['foto']); ?>" 
                                 alt="Foto Profil" 
                                 style="width: 100%; height: 100%; object-fit: cover;"
                                 onerror="this.style.display='none'">
                        </div>
                    <?php else : ?>
                        <div style="font-size: 80px; margin-bottom: 1rem;">
                            <?php
                            $roleEmoji = [
                                'admin' => '👮',
                                'guru' => '👨‍🏫',
                                'siswa' => '👨‍🎓',
                                'ortu' => '👨‍👩‍👧',
                            ];
                        echo $roleEmoji[$activeRole] ?? '👤';
                        ?>
                        </div>
                    <?php endif; ?>
                    <h3><?= htmlspecialchars($profile['nama_lengkap'] ?? 'User'); ?></h3>
                    <p class="text-muted mb-2">
                        <span class="badge bg-primary">
                            <?= ucfirst($profile['role']); ?>
                        </span>
                    </p>
                    <p class="small text-muted mb-0">
                        <?= $profile['is_active'] ? '✅ Aktif' : '❌ Tidak Aktif'; ?>
                    </p>
                </div>
            </div>

            <!-- Info Box -->
            <div class="card shadow-sm">
                <div class="card-header bg-light">
                    <h5 class="mb-0">💳 Informasi Akun</h5>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-6 text-muted small fw-bold">Email:</div>
                        <div class="col-6 small"><?= htmlspecialchars($profile['email']); ?></div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-6 text-muted small fw-bold">Role:</div>
                        <div class="col-6 small"><?= ucfirst($profile['role']); ?></div>
                    </div>
                    <?php if (!empty($profile['created_at'])) : ?>
                        <div class="row mb-3">
                            <div class="col-6 text-muted small fw-bold">Bergabung:</div>
                            <div class="col-6 small"><?= date('d M Y', strtotime($profile['created_at'])); ?></div>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($profile['last_login'])) : ?>
                        <div class="row">
                            <div class="col-6 text-muted small fw-bold">Login Terakhir:</div>
                            <div class="col-6 small"><?= date('d M Y H:i', strtotime($profile['last_login'])); ?></div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <!-- Profil Lengkap -->
            <div class="card shadow-sm">
                <div class="card-header bg-light">
                    <h5 class="mb-0">
                        <?php
                        if ($activeRole === 'siswa') {
                            echo '📚 Data Siswa';
                        } elseif ($activeRole === 'guru') {
                            echo '👨‍🏫 Data Guru';
                        } else {
                            echo '👤 Data Profil';
                        }
?>
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label text-muted small fw-bold">Nama Lengkap</label>
                                <p class="mb-0"><?= htmlspecialchars($profile['nama_lengkap'] ?? 'User'); ?></p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label text-muted small fw-bold">Email</label>
                                <p class="mb-0"><?= htmlspecialchars($profile['email']); ?></p>
                            </div>
                        </div>
                    </div>

                    <?php if ($activeRole === 'siswa') : ?>
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label text-muted small fw-bold">NISN</label>
                                    <p class="mb-0"><?= htmlspecialchars($profile['nisn'] ?? '-'); ?></p>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label text-muted small fw-bold">NIS</label>
                                    <p class="mb-0"><?= htmlspecialchars($profile['nis'] ?? '-'); ?></p>
                                </div>
                            </div>
                        </div>

                        <div class="row mb-4">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label text-muted small fw-bold">Kelas</label>
                                    <p class="mb-0"><?= htmlspecialchars($profile['nama_kelas'] ?? '-'); ?></p>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label text-muted small fw-bold">Jenis Kelamin</label>
                                    <p class="mb-0">
                                        <?php
                $jenisKelamin = $profile['jenis_kelamin'] ?? '-';
                        echo ($jenisKelamin === 'L') ? 'Laki-laki' : (($jenisKelamin === 'P') ? 'Perempuan' : htmlspecialchars($jenisKelamin));
                        ?>
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="row mb-4">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label text-muted small fw-bold">Status</label>
                                    <p class="mb-0">
                                        <span class="badge bg-success">
                                            <?= ucfirst($profile['status'] ?? 'Aktif'); ?>
                                        </span>
                                    </p>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if ($activeRole === 'guru') : ?>
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label text-muted small fw-bold">NIP</label>
                                    <p class="mb-0"><?= htmlspecialchars($profile['nip'] ?? '-'); ?></p>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label text-muted small fw-bold">Jenis Kelamin</label>
                                    <p class="mb-0">
                                        <?php
                        $jenisKelamin = $profile['jenis_kelamin'] ?? '-';
                        echo ($jenisKelamin === 'L') ? 'Laki-laki' : (($jenisKelamin === 'P') ? 'Perempuan' : htmlspecialchars($jenisKelamin));
                        ?>
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="row mb-4">
                            <div class="col-md-12">
                                <div class="mb-3">
                                    <label class="form-label text-muted small fw-bold">Status</label>
                                    <p class="mb-0">
                                        <span class="badge bg-success">
                                            <?= ucfirst($profile['status'] ?? 'Aktif'); ?>
                                        </span>
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="row mb-4">
                            <div class="col-md-12">
                                <div class="mb-3">
                                    <label class="form-label text-muted small fw-bold">📚 Mata Pelajaran yang Diajar</label>
                                    <p class="mb-0">
                                        <?php if (!empty($profile['mapel'])) : ?>
                                            <div class="mt-2">
                                                <?php foreach ($profile['mapel'] as $m) : ?>
                                                    <span class="badge bg-info me-2 mb-2">
                                                        <?= htmlspecialchars($m['nama'] ?? $m['kode'] ?? '-'); ?>
                                                    </span>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php else : ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </p>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Detail Pribadi (jika ada) -->
                    <?php if (!empty($profile['tempat_lahir']) || !empty($profile['tanggal_lahir']) || !empty($profile['agama'])) : ?>
                        <hr class="my-4">

                        <h5 class="mb-3">👤 Detail Pribadi</h5>
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label text-muted small fw-bold">Tempat Lahir</label>
                                    <p class="mb-0"><?= htmlspecialchars($profile['tempat_lahir'] ?? '-'); ?></p>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label text-muted small fw-bold">Tanggal Lahir</label>
                                    <p class="mb-0">
                                        <?= !empty($profile['tanggal_lahir']) ? date('d M Y', strtotime($profile['tanggal_lahir'])) : '-'; ?>
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="row mb-4">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label text-muted small fw-bold">Agama</label>
                                    <p class="mb-0"><?= htmlspecialchars($profile['agama'] ?? '-'); ?></p>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label text-muted small fw-bold">No. HP</label>
                                    <p class="mb-0"><?= htmlspecialchars($profile['no_hp'] ?? '-'); ?></p>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-12">
                                <div class="mb-3">
                                    <label class="form-label text-muted small fw-bold">Alamat</label>
                                    <p class="mb-0"><?= htmlspecialchars($profile['alamat'] ?? '-'); ?></p>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($qrKartu)) : ?>
                        <hr class="my-4">
                        <h5 class="mb-3">🪪 Kartu QR Login (Staff)</h5>
                        <p class="text-muted small">
                            Kartu ini dipakai untuk login via kamera (scan QR di halaman
                            login). Wajib diaktifkan dengan <strong>PIN 4-8 digit</strong>
                            sebagai faktor kedua. Setelah mengubah PIN, scan ulang kartu
                            dari awal.
                        </p>
                        <div class="row">
                            <div class="col-md-4 text-center">
                                <div id="qr-kartu-img-wrap">
                                    <?php if (!empty($qrKartu['qr'])) : ?>
                                        <img src="<?= htmlspecialchars($qrKartu['qr']['data_uri'] ?? $qrKartu['qr']['url']); ?>"
                                             alt="Kartu QR Staff" class="img-fluid border rounded mb-2"
                                             style="max-width:220px;">
                                    <?php else : ?>
                                        <div class="border rounded p-4 text-muted mb-2">
                                            Belum ada kartu QR.
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <button type="button" id="btn-qr-generate"
                                        class="btn btn-sm btn-primary">
                                    <?= empty($qrKartu['token']) ? '📷 Generate Kartu QR' : '🔁 Regenerate Kartu QR'; ?>
                                </button>
                                <div class="small text-muted mt-2">
                                    Token: <code id="qr-token-text"><?= htmlspecialchars($qrKartu['token'] ?? '-'); ?></code>
                                </div>
                            </div>
                            <div class="col-md-8">
                                <div class="mb-3">
                                    <label class="form-label fw-bold small">PIN Kartu QR (4-8 digit)</label>
                                    <div class="input-group" style="max-width:280px;">
                                        <input type="password" id="inp-qr-pin" class="form-control"
                                               placeholder="PIN 4-8 digit" maxlength="8" autocomplete="new-password">
                                        <button type="button" id="btn-qr-pin-simpan"
                                                class="btn btn-success">Simpan PIN</button>
                                    </div>
                                    <div class="form-text">
                                        PIN ini diminta setiap kali kartu QR discan saat login.
                                    </div>
                                </div>
                                <button type="button" id="btn-qr-pin-hapus"
                                        class="btn btn-sm btn-outline-danger">
                                    🗑 Hapus PIN (nonaktifkan kartu)
                                </button>
                                <div id="qr-msg" class="mt-3" style="display:none;"></div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if (!empty($qrKartu)) : ?>
<script>
(function () {
    'use strict';

    var csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
    var msg = document.getElementById('qr-msg');

    function showMsg(ok, text) {
        msg.style.display = 'block';
        msg.className = 'mt-3 alert ' + (ok ? 'alert-success' : 'alert-danger');
        msg.textContent = text;
    }

    function post(url, body) {
        return fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': csrf,
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify(body || {})
        }).then(function (r) { return r.json(); });
    }

    document.getElementById('btn-qr-generate').addEventListener('click', function () {
        post('<?= url('/profil/qr-kartu'); ?>').then(function (res) {
            if (res && res.success) {
                showMsg(true, res.message || 'Kartu QR berhasil dibuat.');
                var img = document.createElement('img');
                img.src = res.data.qr_image;
                img.alt = 'Kartu QR Staff';
                img.className = 'img-fluid border rounded mb-2';
                img.style.maxWidth = '220px';
                var wrap = document.getElementById('qr-kartu-img-wrap');
                wrap.innerHTML = '';
                wrap.appendChild(img);
                document.getElementById('qr-token-text').textContent = res.data.token;
            } else {
                showMsg(false, (res && res.message) || 'Gagal membuat kartu QR.');
            }
        }).catch(function () { showMsg(false, 'Kesalahan jaringan.'); });
    });

    document.getElementById('btn-qr-pin-simpan').addEventListener('click', function () {
        var pin = document.getElementById('inp-qr-pin').value.trim();
        post('<?= url('/profil/qr-pin'); ?>', { pin: pin }).then(function (res) {
            if (res && res.success) {
                showMsg(true, res.message || 'PIN berhasil disimpan.');
                document.getElementById('inp-qr-pin').value = '';
            } else {
                showMsg(false, (res && res.message) || 'Gagal menyimpan PIN.');
            }
        }).catch(function () { showMsg(false, 'Kesalahan jaringan.'); });
    });

    document.getElementById('btn-qr-pin-hapus').addEventListener('click', function () {
        if (!confirm('Hapus PIN kartu QR? Kartu akan nonaktif untuk login.')) {
            return;
        }
        post('<?= url('/profil/qr-pin'); ?>', { hapus: 1 }).then(function (res) {
            if (res && res.success) {
                showMsg(true, res.message || 'PIN dihapus.');
            } else {
                showMsg(false, (res && res.message) || 'Gagal menghapus PIN.');
            }
        }).catch(function () { showMsg(false, 'Kesalahan jaringan.'); });
    });
})();
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>


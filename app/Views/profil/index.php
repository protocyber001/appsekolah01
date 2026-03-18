<?php require_once __DIR__ . '/../layouts/header.php'; ?>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>👤 Profil Saya</h2>
        <div class="gap-2" style="display: flex; gap: 0.5rem;">
            <a href="<?= url('/profil/edit') ?>" class="btn btn-warning">✏️ Edit Profil</a>
            <a href="<?= url('/dashboard') ?>" class="btn btn-secondary">← Kembali</a>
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
                            <a href="<?= url('/profil/ubah-email') ?>" class="btn btn-outline-primary">
                                ✉️ Ubah Email
                            </a>
                            <a href="<?= url('/profil/ubah-password') ?>" class="btn btn-outline-danger">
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
                            <img src="<?= htmlspecialchars($profile['foto_url'] ?? $profile['foto']) ?>" 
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
                                'ortu' => '👨‍👩‍👧'
                            ];
                            echo $roleEmoji[$activeRole] ?? '👤';
                            ?>
                        </div>
                    <?php endif; ?>
                    <h3><?= htmlspecialchars($profile['nama_lengkap'] ?? 'User') ?></h3>
                    <p class="text-muted mb-2">
                        <span class="badge bg-primary">
                            <?= ucfirst($profile['role']) ?>
                        </span>
                    </p>
                    <p class="small text-muted mb-0">
                        <?= $profile['is_active'] ? '✅ Aktif' : '❌ Tidak Aktif' ?>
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
                        <div class="col-6 small"><?= htmlspecialchars($profile['email']) ?></div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-6 text-muted small fw-bold">Role:</div>
                        <div class="col-6 small"><?= ucfirst($profile['role']) ?></div>
                    </div>
                    <?php if (!empty($profile['created_at'])) : ?>
                        <div class="row mb-3">
                            <div class="col-6 text-muted small fw-bold">Bergabung:</div>
                            <div class="col-6 small"><?= date('d M Y', strtotime($profile['created_at'])) ?></div>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($profile['last_login'])) : ?>
                        <div class="row">
                            <div class="col-6 text-muted small fw-bold">Login Terakhir:</div>
                            <div class="col-6 small"><?= date('d M Y H:i', strtotime($profile['last_login'])) ?></div>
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
                                <p class="mb-0"><?= htmlspecialchars($profile['nama_lengkap'] ?? 'User') ?></p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label text-muted small fw-bold">Email</label>
                                <p class="mb-0"><?= htmlspecialchars($profile['email']) ?></p>
                            </div>
                        </div>
                    </div>

                    <?php if ($activeRole === 'siswa') : ?>
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label text-muted small fw-bold">NISN</label>
                                    <p class="mb-0"><?= htmlspecialchars($profile['nisn'] ?? '-') ?></p>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label text-muted small fw-bold">NIS</label>
                                    <p class="mb-0"><?= htmlspecialchars($profile['nis'] ?? '-') ?></p>
                                </div>
                            </div>
                        </div>

                        <div class="row mb-4">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label text-muted small fw-bold">Kelas</label>
                                    <p class="mb-0"><?= htmlspecialchars($profile['nama_kelas'] ?? '-') ?></p>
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
                                            <?= ucfirst($profile['status'] ?? 'Aktif') ?>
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
                                    <p class="mb-0"><?= htmlspecialchars($profile['nip'] ?? '-') ?></p>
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
                                            <?= ucfirst($profile['status'] ?? 'Aktif') ?>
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
                                                        <?= htmlspecialchars($m['nama'] ?? $m['kode'] ?? '-') ?>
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
                                    <p class="mb-0"><?= htmlspecialchars($profile['tempat_lahir'] ?? '-') ?></p>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label text-muted small fw-bold">Tanggal Lahir</label>
                                    <p class="mb-0">
                                        <?= !empty($profile['tanggal_lahir']) ? date('d M Y', strtotime($profile['tanggal_lahir'])) : '-' ?>
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="row mb-4">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label text-muted small fw-bold">Agama</label>
                                    <p class="mb-0"><?= htmlspecialchars($profile['agama'] ?? '-') ?></p>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label text-muted small fw-bold">No. HP</label>
                                    <p class="mb-0"><?= htmlspecialchars($profile['no_hp'] ?? '-') ?></p>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-12">
                                <div class="mb-3">
                                    <label class="form-label text-muted small fw-bold">Alamat</label>
                                    <p class="mb-0"><?= htmlspecialchars($profile['alamat'] ?? '-') ?></p>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>


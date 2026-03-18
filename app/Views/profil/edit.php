<?php
?>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>✏️ Edit Profil</h2>
        <a href="<?= url('/profil') ?>" class="btn btn-secondary">← Kembali</a>
    </div>

    <div class="row">
        <div class="col-md-4">
            <!-- Foto Profil -->
            <div class="card shadow-sm mb-3">
                <div class="card-body text-center">
                    <div id="fotoProfil" 
                        style="width: 150px; height: 150px; margin: 0 auto 1rem; border-radius: 50%; overflow: hidden; background: #f0f0f0; display: flex; align-items: center; justify-content: center; border: 3px solid #007bff;">
                        <?php if (!empty($profile['foto_url']) || !empty($profile['foto'])) : ?>
                            <img src="<?= htmlspecialchars($profile['foto_url'] ?? $profile['foto']) ?>" alt="Foto Profil" style="width: 100%; height: 100%; object-fit: cover;">
                        <?php else : ?>
                            <div style="font-size: 60px;">
                                <?php
                                $roleEmoji = [
                                    'admin' => '🔐',
                                    'guru' => '👨‍🫶',
                                    'siswa' => '👨‍🎓',
                                    'ortu' => '👨‍👩‍👧'
                                ];
                                echo $roleEmoji[$activeRole] ?? '👤';
                                ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <p class="text-muted small mb-3">
                        JPG, PNG, WebP — Max 5MB
                    </p>

                    <div class="input-group">
                        <input type="file" id="inputFoto" class="form-control" accept="image/*" style="display: none;">
                        <button type="button" class="btn btn-primary w-100" onclick="document.getElementById('inputFoto').click()">
                            📷 Pilih Foto
                        </button>
                    </div>

                    <div id="progressFoto" class="progress mt-3" style="display: none;">
                        <div id="progressBarFoto" class="progress-bar" role="progressbar" style="width: 0%"></div>
                    </div>

                    <div id="fotoStatus" class="mt-2"></div>
                </div>
            </div>

            <!-- Info Akun -->
            <div class="card shadow-sm">
                <div class="card-header bg-light">
                    <h5 class="mb-0">📋 Informasi Akun</h5>
                </div>
                <div class="card-body small">
                    <div class="mb-3">
                        <span class="text-muted fw-bold">Email:</span><br>
                        <code><?= htmlspecialchars($profile['email']) ?></code>
                    </div>
                    <div class="mb-3">
                        <span class="text-muted fw-bold">Role:</span><br>
                        <span class="badge bg-primary"><?= ucfirst($profile['role']) ?></span>
                    </div>
                    <div>
                        <span class="text-muted fw-bold">Bergabung:</span><br>
                        <small class="text-muted">
                            <?= date('d M Y', strtotime($profile['created_at'] ?? date('Y-m-d'))) ?>
                        </small>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <!-- Form Edit Profil -->
            <div class="card shadow-sm">
                <div class="card-header bg-light">
                    <h5 class="mb-0">👤 Data Profil</h5>
                </div>
                <div class="card-body">
                    <form id="formEditProfil">
                        <!-- Nama Lengkap -->
                        <div class="mb-3">
                            <label class="form-label fw-bold">Nama Lengkap</label>
                            <input type="text" name="nama_lengkap" class="form-control" 
                                value="<?= htmlspecialchars($profile['nama_lengkap'] ?? '') ?>" required>
                            <small class="form-text text-muted">Nama lengkap sesuai identitas resmi</small>
                        </div>

                        <!-- Nomor Telepon -->
                        <div class="mb-3">
                            <label class="form-label fw-bold">Nomor Telepon</label>
                            <input type="tel" name="nomor_telp" class="form-control" 
                                placeholder="+62 8XX XXXX XXXX atau 08XX XXXX XXXX"
                                value="<?= htmlspecialchars($profile['nomor_telp'] ?? '') ?>">
                            <small class="form-text text-muted">Format: +62 atau 0, diikuti 9-12 digit</small>
                        </div>

                        <!-- Alamat Lengkap -->
                        <div class="mb-3">
                            <label class="form-label fw-bold">Alamat Lengkap</label>
                            <textarea name="alamat_lengkap" class="form-control" rows="3" 
                                placeholder="Contoh: Jl. Pendidikan No. 1, Kel. Cerdas, Kec. Pintar, Kota Belajar, 12345"><?= htmlspecialchars($profile['alamat_lengkap'] ?? '') ?></textarea>
                            <small class="form-text text-muted">Alamat tempat tinggal saat ini</small>
                        </div>

                        <!-- Buttons -->
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                💾 Simpan Perubahan
                            </button>
                            <a href="<?= url('/profil') ?>" class="btn btn-secondary">
                                ✕ Batal
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Alert Messages -->
            <div id="alertContainer" class="mt-3"></div>
        </div>
    </div>
</div>

<script>
    // Handle photo upload
    document.getElementById('inputFoto').addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (!file) return;

        // Validasi tipe file
        const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
        if (!allowedTypes.includes(file.type)) {
            showAlert('Hanya file JPG, PNG, atau WebP yang diizinkan', 'danger');
            return;
        }

        // Validasi ukuran file
        if (file.size > 5 * 1024 * 1024) {
            showAlert('Ukuran file maksimal 5MB', 'danger');
            return;
        }

        // Tampilkan preview
        const reader = new FileReader();
        reader.onload = function(evt) {
            document.getElementById('fotoProfil').innerHTML = 
                `<img src="${evt.target.result}" alt="Preview" style="width: 100%; height: 100%; object-fit: cover;">`;
        };
        reader.readAsDataURL(file);

        // Upload file
        const formData = new FormData();
        formData.append('foto', file);

        const progressBar = document.getElementById('progressFoto');
        const progressBarElement = document.getElementById('progressBarFoto');
        progressBar.style.display = 'block';
        progressBarElement.style.width = '0%';

        fetch('<?= url("/profil/upload-foto") ?>', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
            },
            body: formData
        })
        .then(r => r.json())
        .then(data => {
            progressBar.style.display = 'none';
            if (data.success) {
                showAlert('✅ Foto berhasil diupload', 'success');
                document.getElementById('inputFoto').value = '';
            } else {
                showAlert('❌ ' + (data.message || 'Gagal mengupload foto'), 'danger');
            }
        })
        .catch(err => {
            progressBar.style.display = 'none';
            showAlert('❌ Error: ' + err.message, 'danger');
        });
    });

    // Handle form submit
    document.getElementById('formEditProfil').addEventListener('submit', function(e) {
        e.preventDefault();

        const formData = new FormData(this);
        formData.append('csrf_token', document.querySelector('meta[name="csrf-token"]')?.content || '');
        const data = Object.fromEntries(formData);

        fetch('<?= url("/profil/update") ?>', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
            },
            body: JSON.stringify(data)
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                showAlert('✅ ' + data.message, 'success');
                setTimeout(() => window.location.href = '/profil', 1500);
            } else {
                showAlert('❌ ' + (data.message || 'Gagal menyimpan profil'), 'danger');
                if (data.errors) {
                    Object.keys(data.errors).forEach(field => {
                        const input = document.querySelector(`[name="${field}"]`);
                        if (input) {
                            input.classList.add('is-invalid');
                            const feedback = document.createElement('div');
                            feedback.className = 'invalid-feedback';
                            feedback.textContent = data.errors[field];
                            input.parentElement.appendChild(feedback);
                        }
                    });
                }
            }
        })
        .catch(err => {
            showAlert('❌ Error: ' + err.message, 'danger');
        });
    });

    function showAlert(message, type = 'info') {
        const container = document.getElementById('alertContainer');
        const alert = document.createElement('div');
        alert.className = `alert alert-${type} alert-dismissible fade show`;
        alert.innerHTML = `
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;
        container.innerHTML = '';
        container.appendChild(alert);

        // Auto-dismiss after 5 seconds
        setTimeout(() => {
            alert.remove();
        }, 5000);
    }
</script>

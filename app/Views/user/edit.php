<?php

/**
 * View: Edit User
 * Data dari Controller: $user (array)
 */

?>
<div class="page-header">
    <div class="page-header-left">
        <h1>✏️ Edit User</h1>
        <p>Ubah data akun: <strong><?= htmlspecialchars($user['nama_lengkap'], ENT_QUOTES) ?></strong></p>
    </div>
    <div class="page-header-right">
        <a href="<?= url('/manajemen-user/' . (int)$user['id']) ?>" class="btn btn-outline">← Detail</a>
        <a href="<?= url('/manajemen-user') ?>" class="btn btn-outline" style="margin-left:.5rem;">← Daftar</a>
    </div>
</div>

<div class="card" style="max-width:600px;">
    <div class="card-body">
        <form method="POST" action="<?= url('/manajemen-user/' . (int)$user['id'] . '/edit') ?>" id="form-edit-user">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES) ?>">

            <div class="form-group">
                <label for="nama_lengkap">Nama Lengkap <span style="color:red;">*</span></label>
                <input type="text"
                       id="nama_lengkap"
                       name="nama_lengkap"
                       class="form-control"
                       value="<?= htmlspecialchars($user['nama_lengkap'], ENT_QUOTES) ?>"
                       required>
            </div>

            <div class="form-group">
                <label for="email">Email <span style="color:red;">*</span></label>
                <input type="email"
                       id="email"
                       name="email"
                       class="form-control"
                       value="<?= htmlspecialchars($user['email'], ENT_QUOTES) ?>"
                       required>
            </div>

            <div class="form-row" style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;">
                <div class="form-group">
                    <label for="role">Role <span style="color:red;">*</span></label>
                    <select id="role" name="role" class="form-control" required>
                        <option value="admin" <?= $user['role'] === 'admin' ? 'selected' : '' ?>>🛡️ Admin</option>
                        <option value="guru"  <?= $user['role'] === 'guru' ? 'selected' : '' ?>>👨‍🏫 Guru</option>
                        <option value="siswa" <?= $user['role'] === 'siswa' ? 'selected' : '' ?>>🎒 Siswa</option>
                        <option value="ortu"  <?= $user['role'] === 'ortu' ? 'selected' : '' ?>>👪 Orang Tua</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="is_active">Status</label>
                    <?php
                    $selfId   = (int)($_SESSION['user']['id'] ?? 0);
                    $isSelf   = (int)$user['id'] === $selfId;
                    ?>
                    <select id="is_active" name="is_active" class="form-control" <?= $isSelf ? 'disabled' : '' ?>>
                        <option value="1" <?= ($user['is_active'] ?? 0) ? 'selected' : '' ?>>✅ Aktif</option>
                        <option value="0" <?= !($user['is_active'] ?? 0) ? 'selected' : '' ?>>🚫 Nonaktif</option>
                    </select>
                    <?php if ($isSelf) :
                        ?>
                        <input type="hidden" name="is_active" value="1">
                        <small style="color:#888;">Anda tidak dapat menonaktifkan akun Anda sendiri.</small>
                        <?php
                    endif; ?>
                </div>
            </div>

            <div class="form-group">
                <label for="nomor_telp">Nomor Telepon</label>
                <input type="text"
                       id="nomor_telp"
                       name="nomor_telp"
                       class="form-control"
                       placeholder="08xx-xxxx-xxxx (opsional)"
                       value="<?= htmlspecialchars($user['nomor_telp'] ?? '', ENT_QUOTES) ?>">
            </div>

            <div class="form-actions" style="display:flex;gap:.75rem;margin-top:1.5rem;">
                <button type="submit" class="btn btn-primary">💾 Simpan Perubahan</button>
                <a href="<?= url('/manajemen-user') ?>" class="btn btn-outline">Batal</a>
            </div>
        </form>

        <!-- Reset Password Section -->
        <hr style="margin:2rem 0;">
        <h4>🔑 Reset Password</h4>
        <p style="color:#666;font-size:.9rem;margin-bottom:1rem;">
            Gunakan fitur ini untuk mengatur ulang password user. Password lama akan langsung diganti.
        </p>
        <div id="reset-section">
            <div class="form-row" style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;">
                <div class="form-group">
                    <label>Password Baru <span style="color:red;">*</span></label>
                    <input type="password" id="rp-new"     class="form-control" placeholder="Min. 8 karakter">
                </div>
                <div class="form-group">
                    <label>Konfirmasi Password <span style="color:red;">*</span></label>
                    <input type="password" id="rp-confirm" class="form-control" placeholder="Ulangi password baru">
                </div>
            </div>
            <div id="rp-msg" style="font-size:.85rem;min-height:1.2rem;margin-bottom:.75rem;"></div>
            <button type="button" class="btn btn-warning" id="btn-do-reset">🔑 Reset Password</button>
        </div>
    </div>
</div>

<script>
(function () {
    const userId   = <?= (int)$user['id'] ?>;
    const csrf     = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

    document.getElementById('btn-do-reset')?.addEventListener('click', async function () {
        const pw  = document.getElementById('rp-new')?.value.trim() ?? '';
        const cpw = document.getElementById('rp-confirm')?.value.trim() ?? '';
        const msg = document.getElementById('rp-msg');

        if (pw.length < 8) { msg.textContent = '⚠️ Password minimal 8 karakter.'; msg.style.color = '#e74c3c'; return; }
        if (pw !== cpw)    { msg.textContent = '❌ Password tidak cocok.'; msg.style.color = '#e74c3c'; return; }

        this.disabled = true;
        this.textContent = '⏳ Memproses...';

        try {
            const res  = await fetch(`/api/manajemen-user/${userId}/reset-password`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf },
                body: JSON.stringify({ new_password: pw, confirm_password: cpw, csrf_token: csrf }),
            });
            const data = await res.json();
            if (data.success) {
                msg.textContent = '✅ ' + data.message; msg.style.color = '#27ae60';
                document.getElementById('rp-new').value     = '';
                document.getElementById('rp-confirm').value = '';
            } else {
                msg.textContent = '❌ ' + (data.message ?? 'Gagal.'); msg.style.color = '#e74c3c';
            }
        } catch (e) {
            msg.textContent = '❌ Terjadi kesalahan.'; msg.style.color = '#e74c3c';
        }

        this.disabled    = false;
        this.textContent = '🔑 Reset Password';
    });
}());
</script>

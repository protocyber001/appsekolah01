<?php

/**
 * View: Tambah User Baru
 */

?>
<div class="page-header">
    <div class="page-header-left">
        <h1>➕ Tambah User Baru</h1>
        <p>Buat akun baru untuk admin, guru, siswa, atau orang tua</p>
    </div>
    <div class="page-header-right">
        <a href="<?= url('/manajemen-user') ?>" class="btn btn-outline">← Kembali</a>
    </div>
</div>

<div class="card" style="max-width:600px;">
    <div class="card-body">
        <form method="POST" action="<?= url('/manajemen-user/tambah') ?>" id="form-tambah-user">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES) ?>">

            <div class="form-group">
                <label for="nama_lengkap">Nama Lengkap <span style="color:red;">*</span></label>
                <input type="text"
                       id="nama_lengkap"
                       name="nama_lengkap"
                       class="form-control"
                       placeholder="Nama lengkap user"
                       value="<?= htmlspecialchars($_POST['nama_lengkap'] ?? '', ENT_QUOTES) ?>"
                       required>
            </div>

            <div class="form-group">
                <label for="email">Email <span style="color:red;">*</span></label>
                <input type="email"
                       id="email"
                       name="email"
                       class="form-control"
                       placeholder="email@sekolah.id"
                       value="<?= htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES) ?>"
                       required>
            </div>

            <div class="form-row" style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;">
                <div class="form-group">
                    <label for="role">Role <span style="color:red;">*</span></label>
                    <select id="role" name="role" class="form-control" required>
                        <option value="">— Pilih Role —</option>
                        <option value="admin" <?= ($_POST['role'] ?? '') === 'admin' ? 'selected' : '' ?>>🛡️ Admin</option>
                        <option value="guru"  <?= ($_POST['role'] ?? '') === 'guru' ? 'selected' : '' ?>>👨‍🏫 Guru</option>
                        <option value="siswa" <?= ($_POST['role'] ?? '') === 'siswa' ? 'selected' : '' ?>>🎒 Siswa</option>
                        <option value="ortu"  <?= ($_POST['role'] ?? '') === 'ortu' ? 'selected' : '' ?>>👪 Orang Tua</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="is_active">Status</label>
                    <select id="is_active" name="is_active" class="form-control">
                        <option value="1" <?= ($_POST['is_active'] ?? '1') === '1' ? 'selected' : '' ?>>✅ Aktif</option>
                        <option value="0" <?= ($_POST['is_active'] ?? '1') === '0' ? 'selected' : '' ?>>🚫 Nonaktif</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label for="nomor_telp">Nomor Telepon</label>
                <input type="text"
                       id="nomor_telp"
                       name="nomor_telp"
                       class="form-control"
                       placeholder="08xx-xxxx-xxxx (opsional)"
                       value="<?= htmlspecialchars($_POST['nomor_telp'] ?? '', ENT_QUOTES) ?>">
            </div>

            <hr style="margin:1.5rem 0;">
            <h4 style="margin-bottom:1rem;">🔐 Password</h4>

            <div class="form-row" style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;">
                <div class="form-group">
                    <label for="password">Password <span style="color:red;">*</span></label>
                    <div style="position:relative;">
                        <input type="password"
                               id="password"
                               name="password"
                               class="form-control"
                               placeholder="Min. 8 karakter"
                               required>
                        <button type="button" class="btn-toggle-pass" data-target="password"
                                style="position:absolute;right:.75rem;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;">👁️</button>
                    </div>
                    <!-- Password strength indicator -->
                    <div id="password-strength" style="margin-top:.4rem;font-size:.8rem;height:1rem;"></div>
                </div>
                <div class="form-group">
                    <label for="password_confirmation">Konfirmasi Password <span style="color:red;">*</span></label>
                    <div style="position:relative;">
                        <input type="password"
                               id="password_confirmation"
                               name="password_confirmation"
                               class="form-control"
                               placeholder="Ulangi password"
                               required>
                        <button type="button" class="btn-toggle-pass" data-target="password_confirmation"
                                style="position:absolute;right:.75rem;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;">👁️</button>
                    </div>
                    <div id="password-match" style="margin-top:.4rem;font-size:.8rem;height:1rem;"></div>
                </div>
            </div>

            <div class="form-actions" style="display:flex;gap:.75rem;margin-top:1.5rem;">
                <button type="submit" class="btn btn-primary">💾 Simpan User</button>
                <a href="<?= url('/manajemen-user') ?>" class="btn btn-outline">Batal</a>
            </div>
        </form>
    </div>
</div>

<script>
// Password strength & match (inline karena sederhana, data tidak dari PHP)
document.getElementById('password')?.addEventListener('input', function () {
    const val = this.value;
    const el  = document.getElementById('password-strength');
    if (!el) return;
    if (val.length === 0) { el.textContent = ''; return; }
    if (val.length < 8)   { el.textContent = '⚠️ Terlalu pendek'; el.style.color = '#e74c3c'; return; }
    const strong = /[A-Z]/.test(val) && /[0-9]/.test(val) && /[^A-Za-z0-9]/.test(val);
    const medium = /[A-Z]/.test(val) || /[0-9]/.test(val);
    if (strong)       { el.textContent = '✅ Kuat';   el.style.color = '#27ae60'; }
    else if (medium)  { el.textContent = '🟡 Sedang'; el.style.color = '#f39c12'; }
    else              { el.textContent = '🔴 Lemah';  el.style.color = '#e74c3c'; }
});

document.getElementById('password_confirmation')?.addEventListener('input', function () {
    const match  = document.getElementById('password-match');
    if (!match) return;
    const pass   = document.getElementById('password')?.value ?? '';
    if (this.value === '') { match.textContent = ''; return; }
    if (this.value === pass) { match.textContent = '✅ Password cocok'; match.style.color = '#27ae60'; }
    else                     { match.textContent = '❌ Password tidak cocok'; match.style.color = '#e74c3c'; }
});

document.querySelectorAll('.btn-toggle-pass').forEach(btn => {
    btn.addEventListener('click', () => {
        const inp = document.getElementById(btn.dataset.target);
        if (!inp) return;
        inp.type = inp.type === 'password' ? 'text' : 'password';
    });
});
</script>

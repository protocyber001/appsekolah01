<?php

/**
 * View: Detail User
 * Data dari Controller: $user (array)
 */

$selfId = (int)($_SESSION['user']['id'] ?? 0);
$isSelf = (int)$user['id'] === $selfId;
$roleLabel = ['admin' => '🛡️ Admin', 'guru' => '👨‍🏫 Guru', 'siswa' => '🎒 Siswa', 'ortu' => '👪 Orang Tua'];
$roleColor = ['admin' => '#e74c3c', 'guru' => '#27ae60', 'siswa' => '#2980b9', 'ortu' => '#8e44ad'];
?>

<div class="page-header">
    <div class="page-header-left">
        <h1>👤 Detail User</h1>
        <p>Informasi lengkap akun user</p>
    </div>
    <div class="page-header-right">
        <a href="<?= url('/manajemen-user/' . (int)$user['id'] . '/edit') ?>" class="btn btn-info">✏️ Edit</a>
        <a href="<?= url('/manajemen-user') ?>" class="btn btn-outline" style="margin-left:.5rem;">← Kembali</a>
    </div>
</div>

<div class="card" style="max-width:600px;">
    <div class="card-body">
        <!-- Avatar & nama -->
        <div style="display:flex;align-items:center;gap:1.25rem;margin-bottom:1.5rem;">
            <div style="width:64px;height:64px;border-radius:50%;background:<?= $roleColor[$user['role']] ?? '#666' ?>;
                        display:flex;align-items:center;justify-content:center;color:#fff;font-size:1.75rem;font-weight:700;flex-shrink:0;">
                <?= strtoupper(substr($user['nama_lengkap'], 0, 1)) ?>
            </div>
            <div>
                <h2 style="margin:0;"><?= htmlspecialchars($user['nama_lengkap'], ENT_QUOTES) ?></h2>
                <span style="background:<?= $roleColor[$user['role']] ?? '#666' ?>;color:#fff;padding:.2rem .75rem;border-radius:4px;font-size:.85rem;">
                    <?= $roleLabel[$user['role']] ?? $user['role'] ?>
                </span>
                <?php if ($isSelf) :
                    ?>
                    <span style="background:#3498db;color:#fff;padding:.2rem .6rem;border-radius:4px;font-size:.75rem;margin-left:.4rem;">Anda</span>
                    <?php
                endif; ?>
            </div>
        </div>

        <!-- Detail info -->
        <div class="table-responsive">
            <table class="data-table" style="width:100%;">
                <tbody>
                    <tr>
                    <td style="width:40%;color:#666;font-weight:500;">Email</td>
                    <td><?= htmlspecialchars($user['email'], ENT_QUOTES) ?></td>
                </tr>
                <tr>
                    <td style="color:#666;font-weight:500;">Status</td>
                    <td>
                        <span id="detail-status-badge"
                              class="badge <?= $user['is_active'] ? 'badge-success' : 'badge-danger' ?>"
                              style="padding:.2rem .6rem;border-radius:4px;font-size:.85rem;">
                            <?= $user['is_active'] ? '✅ Aktif' : '🚫 Nonaktif' ?>
                        </span>
                    </td>
                </tr>
                <tr>
                    <td style="color:#666;font-weight:500;">Nomor Telepon</td>
                    <td><?= htmlspecialchars($user['nomor_telp'] ?? '—', ENT_QUOTES) ?></td>
                </tr>
                <tr>
                    <td style="color:#666;font-weight:500;">Login Terakhir</td>
                    <td><?= $user['last_login'] ? date('d/m/Y H:i', strtotime($user['last_login'])) : '— (belum pernah login)' ?></td>
                </tr>
                <tr>
                    <td style="color:#666;font-weight:500;">Akun Dibuat</td>
                    <td><?= $user['created_at'] ? date('d/m/Y H:i', strtotime($user['created_at'])) : '—' ?></td>
                </tr>
                <tr>
                    <td style="color:#666;font-weight:500;">Terakhir Diupdate</td>
                    <td><?= $user['updated_at'] ? date('d/m/Y H:i', strtotime($user['updated_at'])) : '—' ?></td>
                </tr>
            </tbody>
        </table>
        </div>

        <!-- Action buttons -->
        <?php if (!$isSelf) :
            ?>
            <div style="margin-top:1.5rem;display:flex;gap:.75rem;flex-wrap:wrap;">
                <button type="button"
                        class="btn <?= $user['is_active'] ? 'btn-warning' : 'btn-success' ?>"
                        id="btn-toggle-status"
                        data-id="<?= (int)$user['id'] ?>"
                        data-nama="<?= htmlspecialchars($user['nama_lengkap'], ENT_QUOTES) ?>"
                        data-aktif="<?= (int)$user['is_active'] ?>">
                    <?= $user['is_active'] ? '🚫 Nonaktifkan Akun' : '✅ Aktifkan Akun' ?>
                </button>

                <button type="button"
                        class="btn btn-danger btn-hapus-show"
                        data-id="<?= (int)$user['id'] ?>"
                        data-nama="<?= htmlspecialchars($user['nama_lengkap'], ENT_QUOTES) ?>">
                    🗑️ Pindah ke Gudang
                </button>
            </div>
            <?php
        endif; ?>
    </div>
</div>

<!-- Form hapus (hidden, submit via JS) -->
<?php if (!$isSelf) :
    ?>
<form id="form-hapus-show" method="POST" action="<?= url('/manajemen-user/' . (int)$user['id'] . '/hapus') ?>" style="display:none;">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES) ?>">
</form>
    <?php
endif; ?>

<style>
.badge-success { background:#27ae60;color:#fff; }
.badge-danger  { background:#e74c3c;color:#fff; }
</style>

<script>
(function () {
    const userId = <?= (int)$user['id'] ?>;
    const csrf   = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

    // Toggle status
    document.getElementById('btn-toggle-status')?.addEventListener('click', async function () {
        const nama  = this.dataset.nama;
        const aktif = this.dataset.aktif === '1';
        const aksi  = aktif ? 'nonaktifkan' : 'aktifkan';

        if (!confirm(`${aksi.charAt(0).toUpperCase() + aksi.slice(1)} akun "${nama}"?`)) return;

        this.disabled = true;
        try {
            const res  = await fetch(`/api/manajemen-user/${userId}/toggle-status`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf },
                body: JSON.stringify({ csrf_token: csrf }),
            });
            const data = await res.json();
            if (data.success) {
                const badge = document.getElementById('detail-status-badge');
                if (data.new_status) {
                    badge.textContent = '✅ Aktif';
                    badge.className   = 'badge badge-success';
                    this.textContent  = '🚫 Nonaktifkan Akun';
                    this.className    = 'btn btn-warning';
                    this.dataset.aktif = '1';
                } else {
                    badge.textContent = '🚫 Nonaktif';
                    badge.className   = 'badge badge-danger';
                    this.textContent  = '✅ Aktifkan Akun';
                    this.className    = 'btn btn-success';
                    this.dataset.aktif = '0';
                }
            } else {
                alert(data.message ?? 'Gagal mengubah status.');
            }
        } catch (e) { alert('Terjadi kesalahan.'); }
        this.disabled = false;
    });

    // Hapus
    document.querySelector('.btn-hapus-show')?.addEventListener('click', function () {
        if (confirm(`Pindahkan akun "${this.dataset.nama}" ke Gudang? Data dapat dikembalikan kapan saja.`)) {
            document.getElementById('form-hapus-show')?.submit();
        }
    });
}());
</script>

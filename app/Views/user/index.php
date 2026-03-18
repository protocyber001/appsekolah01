<?php

/**
 * View: Manajemen User — Daftar User
 * Data dari Controller: $users, $total, $page, $perPage, $totalPages,
 *                       $stats, $q, $filterRole, $filterStatus
 */

?>

<!-- Stats Cards -->
<div class="page-header">
    <div class="page-header-left">
        <h1>👥 Manajemen User</h1>
        <p>Kelola akun admin, guru, siswa, dan orang tua</p>
    </div>
    <div class="page-header-right">
        <a href="<?= url('/manajemen-user/tambah') ?>" class="btn btn-primary">
            + Tambah User
        </a>
    </div>
</div>

<!-- Stat cards -->
<div class="stats-row" style="display:flex;gap:1rem;flex-wrap:wrap;margin-bottom:1.5rem;">
    <?php
    $statItems = [
        ['label' => 'Total',   'value' => $stats['total'], 'icon' => '👥', 'color' => '#667eea'],
        ['label' => 'Admin',   'value' => $stats['admin'], 'icon' => '🛡️', 'color' => '#e74c3c'],
        ['label' => 'Guru',    'value' => $stats['guru'],  'icon' => '👨‍🏫', 'color' => '#27ae60'],
        ['label' => 'Siswa',   'value' => $stats['siswa'], 'icon' => '🎒', 'color' => '#2980b9'],
        ['label' => 'Ortu',    'value' => $stats['ortu'],  'icon' => '👪', 'color' => '#8e44ad'],
    ];
    foreach ($statItems as $s) :
        ?>
        <div class="card" style="flex:1;min-width:120px;padding:1rem;text-align:center;border-top:3px solid <?= $s['color'] ?>;">
            <div style="font-size:1.75rem;"><?= $s['icon'] ?></div>
            <div style="font-size:1.5rem;font-weight:700;color:<?= $s['color'] ?>;"><?= (int)$s['value'] ?></div>
            <div style="font-size:.85rem;color:#666;"><?= $s['label'] ?></div>
        </div>
        <?php
    endforeach; ?>
</div>

<!-- Filter Form -->
<form method="GET" action="<?= url('/manajemen-user') ?>" class="filter-bar" id="filter-form" style="flex-wrap:wrap;gap:.75rem;margin-bottom:1.25rem;">
    <div class="filter-group">
        <input type="text"
               name="q"
               value="<?= htmlspecialchars($q, ENT_QUOTES, 'UTF-8') ?>"
               class="form-control"
               placeholder="Cari nama atau email..."
               id="input-search">
    </div>
    <div class="filter-group">
        <select name="role" class="form-control" id="filter-role">
            <option value="">— Semua Role —</option>
            <?php foreach (['admin' => '🛡️ Admin', 'guru' => '👨‍🏫 Guru', 'siswa' => '🎒 Siswa', 'ortu' => '👪 Orang Tua'] as $val => $label) :
                ?>
                <option value="<?= $val ?>" <?= $filterRole === $val ? 'selected' : '' ?>><?= $label ?></option>
                <?php
            endforeach; ?>
        </select>
    </div>
    <div class="filter-group">
        <select name="status" class="form-control" id="filter-status">
            <option value="">— Semua Status —</option>
            <option value="aktif"    <?= $filterStatus === 'aktif' ? 'selected' : '' ?>>✅ Aktif</option>
            <option value="nonaktif" <?= $filterStatus === 'nonaktif' ? 'selected' : '' ?>>🚫 Nonaktif</option>
        </select>
    </div>
    <div class="filter-group">
        <button type="submit" class="btn btn-primary">🔍 Cari</button>
        <a href="<?= url('/manajemen-user') ?>" class="btn btn-outline" style="margin-left:.5rem;">Reset</a>
    </div>
</form>

<!-- Tabel User -->
<div id="user-app"
     data-csrf="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES) ?>"
     data-self-id="<?= (int)($_SESSION['user']['id'] ?? 0) ?>">

    <div class="table-responsive">
        <table class="data-table" id="tabel-user">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Nama Lengkap</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Login Terakhir</th>
                    <th>Dibuat</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($users)) :
                    ?>
                    <tr>
                        <td colspan="8" style="text-align:center;padding:2rem;color:#999;">
                            Tidak ada user ditemukan.
                        </td>
                    </tr>
                    <?php
                else :
                    ?>
                    <?php
                    $selfId = (int)($_SESSION['user']['id'] ?? 0);
                    $no = ($page - 1) * $perPage + 1;
                    foreach ($users as $u) :
                        $isSelf = (int)$u['id'] === $selfId;
                        ?>
                    <tr id="row-user-<?= (int)$u['id'] ?>" class="<?= $u['is_active'] ? '' : 'row-nonaktif' ?>">
                        <td><?= $no++ ?></td>
                        <td>
                            <div style="display:flex;align-items:center;gap:.6rem;">
                                <div class="user-avatar-sm" style="background:<?= match ($u['role']) {
                                    'admin' => '#e74c3c', 'guru' => '#27ae60', 'siswa' => '#2980b9', default => '#8e44ad'
                                                                              } ?>;">
                                    <?= strtoupper(substr($u['nama_lengkap'], 0, 1)) ?>
                                </div>
                                <div>
                                    <strong><?= htmlspecialchars($u['nama_lengkap'], ENT_QUOTES, 'UTF-8') ?></strong>
                                    <?php if ($isSelf) :
                                        ?>
                                        <span class="badge badge-info" style="font-size:.7rem;">Anda</span>
                                        <?php
                                    endif; ?>
                                </div>
                            </div>
                        </td>
                        <td><?= htmlspecialchars($u['email'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td>
                            <?php
                            $roleLabel = ['admin' => '🛡️ Admin', 'guru' => '👨‍🏫 Guru', 'siswa' => '🎒 Siswa', 'ortu' => '👪 Ortu'];
                            $roleColor = ['admin' => '#e74c3c', 'guru' => '#27ae60', 'siswa' => '#2980b9', 'ortu' => '#8e44ad'];
                            ?>
                            <span class="badge" style="background:<?= $roleColor[$u['role']] ?? '#666' ?>;color:#fff;padding:.2rem .6rem;border-radius:4px;font-size:.8rem;">
                                <?= $roleLabel[$u['role']] ?? $u['role'] ?>
                            </span>
                        </td>
                        <td>
                            <span id="status-badge-<?= (int)$u['id'] ?>"
                                  class="badge <?= $u['is_active'] ? 'badge-success' : 'badge-danger' ?>"
                                  style="font-size:.8rem;">
                                <?= $u['is_active'] ? '✅ Aktif' : '🚫 Nonaktif' ?>
                            </span>
                        </td>
                        <td style="font-size:.85rem;color:#666;">
                            <?= $u['last_login'] ? date('d/m/Y H:i', strtotime($u['last_login'])) : '—' ?>
                        </td>
                        <td style="font-size:.85rem;color:#666;">
                            <?= $u['created_at'] ? date('d/m/Y', strtotime($u['created_at'])) : '—' ?>
                        </td>
                        <td>
                            <div class="action-buttons" style="display:flex;gap:.3rem;flex-wrap:wrap;">
                                <a href="<?= url('/manajemen-user/' . (int)$u['id']) ?>"
                                   class="btn btn-sm btn-outline" title="Detail">👁️</a>
                                <a href="<?= url('/manajemen-user/' . (int)$u['id'] . '/edit') ?>"
                                   class="btn btn-sm btn-info" title="Edit">✏️</a>
                                <?php if (!$isSelf) :
                                    ?>
                                    <button type="button"
                                            class="btn btn-sm <?= $u['is_active'] ? 'btn-warning' : 'btn-success' ?> btn-toggle-status"
                                            data-id="<?= (int)$u['id'] ?>"
                                            data-nama="<?= htmlspecialchars($u['nama_lengkap'], ENT_QUOTES) ?>"
                                            data-aktif="<?= (int)$u['is_active'] ?>"
                                            title="<?= $u['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?>">
                                        <?= $u['is_active'] ? '🚫' : '✅' ?>
                                    </button>
                                    <button type="button"
                                            class="btn btn-sm btn-secondary btn-reset-password"
                                            data-id="<?= (int)$u['id'] ?>"
                                            data-nama="<?= htmlspecialchars($u['nama_lengkap'], ENT_QUOTES) ?>"
                                            title="Reset Password">🔑</button>
                                    <button type="button"
                                            class="btn btn-sm btn-danger btn-hapus"
                                            data-id="<?= (int)$u['id'] ?>"
                                            data-nama="<?= htmlspecialchars($u['nama_lengkap'], ENT_QUOTES) ?>"
                                            title="Pindah ke Gudang">🗑️</button>
                                    <?php
                                endif; ?>
                            </div>
                        </td>
                    </tr>
                        <?php
                    endforeach; ?>
                    <?php
                endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <?php if ($totalPages > 1) :
        ?>
        <div class="pagination" style="margin-top:1rem;display:flex;gap:.4rem;justify-content:center;flex-wrap:wrap;">
            <?php
            $qStr = http_build_query(['q' => $q, 'role' => $filterRole, 'status' => $filterStatus]);
            for ($p = 1; $p <= $totalPages; $p++) :
                ?>
                <a href="<?= url('/manajemen-user?' . $qStr . '&page=' . $p) ?>"
                   class="btn btn-sm <?= $p === $page ? 'btn-primary' : 'btn-outline' ?>">
                    <?= $p ?>
                </a>
                <?php
            endfor; ?>
        </div>
        <div style="text-align:center;margin-top:.5rem;color:#666;font-size:.85rem;">
            Menampilkan <?= count($users) ?> dari <?= $total ?> user
        </div>
        <?php
    endif; ?>
</div>

<!-- Modal: Reset Password -->
<div id="modal-reset-password" class="modal" style="display:none;">
    <div class="modal-overlay"></div>
    <div class="modal-box" style="max-width:420px;">
        <div class="modal-header">
            <h3>🔑 Reset Password</h3>
            <button class="modal-close" id="btn-close-reset-modal">✕</button>
        </div>
        <div class="modal-body">
            <p>Reset password untuk: <strong id="reset-user-nama">—</strong></p>
            <div class="form-group" style="margin-top:1rem;">
                <label>Password Baru <span style="color:red;">*</span></label>
                <input type="password" id="input-new-password" class="form-control" placeholder="Minimal 8 karakter">
            </div>
            <div class="form-group">
                <label>Konfirmasi Password <span style="color:red;">*</span></label>
                <input type="password" id="input-confirm-password" class="form-control" placeholder="Ulangi password baru">
            </div>
            <div id="reset-error" class="alert alert-error" style="display:none;margin-top:.75rem;"></div>
        </div>
        <div class="modal-footer" style="display:flex;gap:.5rem;justify-content:flex-end;">
            <button class="btn btn-outline" id="btn-cancel-reset">Batal</button>
            <button class="btn btn-primary" id="btn-confirm-reset">🔑 Reset Password</button>
        </div>
    </div>
</div>

<!-- Modal: Hapus -->
<div id="modal-hapus" class="modal" style="display:none;">
    <div class="modal-overlay"></div>
    <div class="modal-box" style="max-width:420px;">
        <div class="modal-header">
            <h3>🗑️ Pindah ke Gudang?</h3>
        </div>
        <div class="modal-body">
            <p>Data <strong id="hapus-user-nama">—</strong> tidak akan hilang dan dapat dikembalikan kapan saja oleh Admin.</p>
        </div>
        <div class="modal-footer" style="display:flex;gap:.5rem;justify-content:flex-end;">
            <button class="btn btn-outline" id="btn-cancel-hapus">Batal</button>
            <button class="btn btn-danger" id="btn-confirm-hapus">🗑️ Pindah ke Gudang</button>
        </div>
    </div>
</div>

<style>
.user-avatar-sm {
    width: 32px; height: 32px; border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    color: #fff; font-weight: 700; font-size: .9rem; flex-shrink: 0;
}
.row-nonaktif { opacity: .6; }
.badge-success { background: #27ae60; color: #fff; padding: .2rem .6rem; border-radius: 4px; }
.badge-danger  { background: #e74c3c; color: #fff; padding: .2rem .6rem; border-radius: 4px; }
.badge-info    { background: #3498db; color: #fff; padding: .2rem .5rem; border-radius: 4px; }
.modal { position:fixed;inset:0;z-index:1000;display:flex;align-items:center;justify-content:center; }
.modal-overlay { position:absolute;inset:0;background:rgba(0,0,0,.5); }
.modal-box { background:#fff;border-radius:8px;padding:0;width:90%;z-index:1;box-shadow:0 20px 60px rgba(0,0,0,.3); }
.modal-header { padding:1rem 1.5rem;border-bottom:1px solid #eee;display:flex;align-items:center;justify-content:space-between; }
.modal-header h3 { margin:0; }
.modal-body  { padding:1rem 1.5rem; }
.modal-footer{ padding:1rem 1.5rem;border-top:1px solid #eee; }
.modal-close { background:none;border:none;font-size:1.2rem;cursor:pointer;color:#999; }
</style>

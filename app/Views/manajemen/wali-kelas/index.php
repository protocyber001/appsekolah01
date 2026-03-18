<?php

/**
 * View: Daftar Wali Kelas (Admin Panel)
 * Path: app/Views/manajemen/wali-kelas/index.php
 * Route: GET /manajemen/wali-kelas
 */

$title = $title ?? '📚 Kelola Wali Kelas';
$waliKelasList = $waliKelasList ?? [];
$tahunAjaranList = $tahunAjaranList ?? [];
$kelasList = $kelasList ?? [];
$tahunAjaranAktif = $tahunAjaranAktif ?? null;
$filterTahunAjaranId = $filterTahunAjaranId ?? 0;
$filterKelasId = $filterKelasId ?? 0;
$flash = $flash ?? null;
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0"><?= $title ?></h1>
    <a href="<?= url('/manajemen/wali-kelas/tambah') ?>" class="btn btn-primary">
        ➕ Tambah Wali Kelas
    </a>
</div>

<!-- Flash Message -->
<?php if ($flash) :
    ?>
    <div class="alert alert-<?= strpos($flash, '✅') ? 'success' : 'danger' ?> alert-dismissible fade show">
        <?= htmlspecialchars($flash, ENT_QUOTES) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php
endif; ?>

<!-- Filter Section -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3 mb-3">
            <div class="col-md-4">
                <label class="form-label">Tahun Ajaran</label>
                <select name="tahun_ajaran_id" class="form-select">
                    <option value="0">Semua Tahun</option>
                    <?php foreach ($tahunAjaranList as $ta) :
                        ?>
                        <?php $isTaActive = !empty($ta['is_active']); ?>
                        <option value="<?= (int)$ta['id'] ?>" 
                            <?= $filterTahunAjaranId === (int)$ta['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($ta['tahun'], ENT_QUOTES) ?>
                            <?= $isTaActive ? ' (⭐ Aktif)' : '' ?>
                        </option>
                        <?php
                    endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Kelas</label>
                <select name="kelas_id" class="form-select">
                    <option value="0">Semua Kelas</option>
                    <?php foreach ($kelasList as $k) :
                        ?>
                        <option value="<?= (int)$k['id'] ?>" 
                            <?= $filterKelasId === (int)$k['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($k['nama_kelas'], ENT_QUOTES) ?>
                        </option>
                        <?php
                    endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">&nbsp;</label>
                <button type="submit" class="btn btn-outline-secondary w-100">
                    🔍 Filter
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Data Table -->
<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width: 5%;">No</th>
                    <th style="width: 15%;">Tahun Ajaran</th>
                    <th style="width: 15%;">Kelas</th>
                    <th style="width: 25%;">Guru Wali</th>
                    <th style="width: 12%;">Mulai Tgl</th>
                    <th style="width: 12%;">Akhir Tgl</th>
                    <th style="width: 16%;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($waliKelasList)) :
                    ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">
                            📭 Belum ada data Wali Kelas
                        </td>
                    </tr>
                    <?php
                else :
                    ?>
                    <?php foreach ($waliKelasList as $idx => $wali) :
                        ?>
                        <tr class="<?= $wali['deleted_at'] ? 'table-secondary opacity-50' : '' ?>">
                            <td><?= $idx + 1 ?></td>
                            <td>
                                <strong><?= htmlspecialchars($wali['tahun_ajaran'], ENT_QUOTES) ?></strong>
                                <?php if ($wali['tahun_aktif']) :
                                    ?>
                                    <span class="badge bg-success ms-1">✓ Aktif</span>
                                    <?php
                                endif; ?>
                            </td>
                            <td><?= htmlspecialchars($wali['nama_kelas'], ENT_QUOTES) ?></td>
                            <td>
                                <strong><?= htmlspecialchars($wali['guru_nama'], ENT_QUOTES) ?></strong>
                                <div class="small text-muted">NIP: <?= htmlspecialchars($wali['guru_nip'] ?? '-', ENT_QUOTES) ?></div>
                            </td>
                            <td><?= date('d M Y', strtotime($wali['mulai_tgl'])) ?></td>
                            <td>
                                <?= $wali['akhir_tgl'] ? date('d M Y', strtotime($wali['akhir_tgl'])) : '<span class="text-success">✓ Aktif</span>' ?>
                            </td>
                            <td>
                                <?php if (!$wali['deleted_at']) :
                                    ?>
                                    <a href="<?= url("/manajemen/wali-kelas/{$wali['id']}/edit") ?>" 
                                       class="btn btn-sm btn-warning" title="Edit">
                                        ✏️
                                    </a>
                                    <form method="POST" action="<?= url("/manajemen/wali-kelas/{$wali['id']}/delete") ?>" 
                                          class="d-inline" onsubmit="return confirm('Yakin ingin menghapus?');">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES) ?>">
                                        <button type="submit" class="btn btn-sm btn-danger" title="Hapus">
                                            🗑️
                                        </button>
                                    </form>
                                    <?php
                                else :
                                    ?>
                                    <form method="POST" action="<?= url("/manajemen/wali-kelas/{$wali['id']}/restore") ?>" 
                                          class="d-inline" onsubmit="return confirm('Kembalikan dari Gudang?');">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES) ?>">
                                        <button type="submit" class="btn btn-sm btn-info" title="Restore">
                                            ↩️ Restore
                                        </button>
                                    </form>
                                    <?php
                                endif; ?>
                            </td>
                        </tr>
                        <?php
                    endforeach; ?>
                    <?php
                endif; ?>
            </tbody>
        </table>
    </div>
</div>

<style>
    .opacity-50 { opacity: 0.5; }
</style>

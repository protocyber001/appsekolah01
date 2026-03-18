<?php

/**
 * View: Form Tambah/Edit Wali Kelas
 * Path: app/Views/manajemen/wali-kelas/form.php
 * Route: GET /manajemen/wali-kelas/tambah, GET /manajemen/wali-kelas/{id}/edit
 */

$title = $title ?? '📝 Wali Kelas Form';
$mode = $mode ?? 'create';
$wali = $wali ?? null;
$guruList = $guruList ?? [];
$kelasList = $kelasList ?? [];
$allKelasList = $allKelasList ?? $kelasList;
$tahunAjaranList = $tahunAjaranList ?? [];
$tahunAjaranAktif = $tahunAjaranAktif ?? null;
$selectedTahunAjaranId = (int)($selectedTahunAjaranId ?? $tahunAjaranAktif['id'] ?? 0);
$assignedClassIdsByTahunAjaran = $assignedClassIdsByTahunAjaran ?? [];
?>

<div class="card">
    <div class="card-header bg-light">
        <h5 class="mb-0"><?= $title ?></h5>
    </div>
    <div class="card-body">
        <?php
            $actionUrl = $mode === 'create' ? url('/manajemen/wali-kelas') : url("/manajemen/wali-kelas/{$wali['id']}/update");
        $actionMethod = 'POST';
        ?>

          <form method="<?= $actionMethod ?>" action="<?= $actionUrl ?>" id="formWaliKelas"
              data-mode="<?= htmlspecialchars($mode, ENT_QUOTES) ?>"
              data-selected-tahun-ajaran-id="<?= (int)$selectedTahunAjaranId ?>"
              data-all-kelas='<?= htmlspecialchars(json_encode($allKelasList, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), ENT_QUOTES) ?>'
              data-assigned-classes='<?= htmlspecialchars(json_encode($assignedClassIdsByTahunAjaran, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), ENT_QUOTES) ?>'>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES) ?>">

            <div class="row">
                <!-- Tahun Ajaran (readonly on edit) -->
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-bold">
                        Tahun Ajaran <span class="text-danger">*</span>
                    </label>
                    <select name="tahun_ajaran_id" id="tahunAjaranSelect" class="form-select" 
                            <?= $mode === 'edit' ? 'disabled' : 'required' ?>>
                        <option value="">-- Pilih Tahun Ajaran --</option>
                        <?php foreach ($tahunAjaranList as $ta) :
                            ?>
                            <?php $isTaActive = !empty($ta['is_active']); ?>
                            <option value="<?= (int)$ta['id'] ?>" 
                                <?= (($mode === 'create' && $isTaActive) || ($mode === 'edit' && $ta['id'] == $wali['tahun_ajaran_id'])) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($ta['tahun'], ENT_QUOTES) ?>
                                <?= $isTaActive ? ' (⭐ Aktif)' : '' ?>
                            </option>
                            <?php
                        endforeach; ?>
                    </select>
                    <?php if ($mode === 'edit') :
                        ?>
                        <input type="hidden" name="tahun_ajaran_id" value="<?= (int)$wali['tahun_ajaran_id'] ?>">
                        <?php
                    endif; ?>
                    <small class="text-muted d-block mt-1">Tahun ajaran tempat guru menjadi wali kelas</small>
                </div>

                <!-- Kelas (readonly on edit) -->
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-bold">
                        Kelas <span class="text-danger">*</span>
                    </label>
                    <select name="kelas_id" id="kelasSelect" class="form-select" 
                            <?= $mode === 'edit' ? 'disabled' : 'required' ?>>
                        <option value="">-- Pilih Kelas --</option>
                        <?php foreach ($kelasList as $k) :
                            ?>
                            <option value="<?= (int)$k['id'] ?>" 
                                <?= ($mode === 'edit' && $k['id'] == $wali['kelas_id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($k['nama_kelas'], ENT_QUOTES) ?>
                                (<?= (int)$k['kapasitas'] ?> siswa)
                            </option>
                            <?php
                        endforeach; ?>
                    </select>
                    <?php if ($mode === 'create' && empty($kelasList)) :
                        ?>
                        <small class="text-warning d-block mt-1">Semua kelas pada tahun ajaran terpilih sudah memiliki wali kelas aktif.</small>
                        <?php
                    endif; ?>
                    <?php if ($mode === 'edit') :
                        ?>
                        <input type="hidden" name="kelas_id" value="<?= (int)$wali['kelas_id'] ?>">
                        <?php
                    endif; ?>
                    <small class="text-muted d-block mt-1">Kelas yang akan dipimpin guru</small>
                </div>
            </div>

            <div class="row">
                <!-- Guru Wali -->
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-bold">
                        Guru Wali <span class="text-danger">*</span>
                    </label>
                    <select name="guru_id" class="form-select" required id="guruSelect">
                        <option value="">-- Pilih Guru --</option>
                        <?php foreach ($guruList as $g) :
                            ?>
                            <?php $guruNama = (string)($g['nama_lengkap'] ?? $g['nama'] ?? '-'); ?>
                            <option value="<?= (int)$g['id'] ?>" 
                                <?= ($mode === 'edit' && $g['id'] == $wali['guru_id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($guruNama, ENT_QUOTES) ?>
                                (NIP: <?= htmlspecialchars($g['nip'] ?? '-', ENT_QUOTES) ?>)
                            </option>
                            <?php
                        endforeach; ?>
                    </select>
                    <small class="text-muted d-block mt-1">
                        <?php if ($mode === 'edit') :
                            ?>
                            ⚠️ Mengganti guru akan membuat record lama menjadi serah
                            <?php
                        else :
                            ?>
                            Guru yang akan menjadi wali (1 guru = 1 wali per tahun)
                            <?php
                        endif; ?>
                    </small>
                </div>

                <!-- Tanggal Mulai -->
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-bold">
                        Tanggal Mulai <span class="text-danger">*</span>
                    </label>
                    <input type="date" name="mulai_tgl" class="form-control" required 
                           value="<?= $mode === 'edit' ? htmlspecialchars($wali['mulai_tgl'], ENT_QUOTES) : date('Y-m-d', strtotime('2025-07-01')) ?>">
                    <small class="text-muted d-block mt-1">Biasanya 1 Juli saat tahun ajaran dimulai</small>
                </div>
            </div>

            <!-- Info Box -->
            <div class="alert alert-info mb-4">
                <strong>ℹ️ Catatan:</strong><br>
                <?php if ($mode === 'create') :
                    ?>
                    • Satu guru hanya bisa menjadi wali untuk satu kelas per tahun ajaran<br>
                    • Jika guru sudah menjadi wali kelas lain, akan ditampilkan error<br>
                    • Guru dapat mengajar mapel lain sambil menjadi wali kelas
                    <?php
                else :
                    ?>
                    • Anda mengubah guru wali untuk kelas ini<br>
                    • Guru lama akan ditandai selesai dengan akhir_tgl = hari ini<br>
                    • Record lama tetap tersimpan di database (soft delete concept)
                    <?php
                endif; ?>
            </div>

            <!-- Buttons -->
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">
                    <?= $mode === 'create' ? '✅ Tambah Wali Kelas' : '💾 Perbarui Wali Kelas' ?>
                </button>
                <a href="<?= url('/manajemen/wali-kelas') ?>" class="btn btn-outline-secondary">
                    ❌ Batal
                </a>
            </div>
        </form>
    </div>
</div>

<style>
    .form-label {
        font-weight: 600;
    }
    .text-danger {
        color: #dc3545;
    }
</style>

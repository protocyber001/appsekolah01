<?php

/**
 * View: Absensi Kelas (Guru Wali)
 * Path: /wali-kelas/absensi
 *
 * Data passed from controller:
 * - $waliKelas: object { kelas_id, guru_id, tahun_ajaran_id, ... }
 * - $absensiData: array of absensi records
 * - $bulan: int month (1-12)
 * - $tahun: int year
 * - $bulanNama: string month name
 */

?>

<?php
$absensiList = is_array($absensiData ?? null) ? $absensiData : [];
$bulanTerpilih = (int)($bulan ?? date('n'));
$tahunTerpilih = (int)($tahun ?? date('Y'));
$bulanList = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$bulanNama = $bulanList[$bulanTerpilih - 1] ?? 'N/A';
?>

<div class="container-fluid mt-4">
    <div class="row mb-4">
        <div class="col-md-8">
            <h2 class="mb-0">
                <i class="fas fa-clipboard-list"></i> Absensi Kelas
            </h2>
            <p class="text-muted small">
                <?php echo htmlspecialchars($waliKelas['nama_kelas'] ?? 'N/A'); ?>
            </p>
        </div>
        <div class="col-md-4 text-end">
            <a href="<?php echo url('/wali-kelas/dashboard'); ?>" class="btn btn-sm btn-secondary">
                <i class="fas fa-arrow-left"></i> Kembali
            </a>
        </div>
    </div>

    <!-- Filter Section -->
    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" class="row g-2">
                <div class="col-md-3">
                    <label class="form-label small text-muted">Bulan</label>
                    <select name="bulan" class="form-select">
                        <?php for ($i = 1; $i <= 12; $i++) :
                            $selected = ($bulanTerpilih == $i) ? 'selected' : '';
                            ?>
                            <option value="<?php echo $i; ?>" <?php echo $selected; ?>>
                                <?php echo $bulanList[$i - 1]; ?>
                            </option>
                            <?php
                        endfor; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small text-muted">Tahun</label>
                    <input type="number" name="tahun" class="form-control" value="<?php echo (int)$tahunTerpilih; ?>">
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-filter"></i> Filter
                    </button>
                </div>
                <div class="col-md-3 text-end d-flex align-items-end gap-1">
                    <button type="button" class="btn btn-outline-success w-50" onclick="alert('Export PDF - Coming Soon')">
                        <i class="fas fa-file-pdf"></i> PDF
                    </button>
                    <button type="button" class="btn btn-outline-info w-50" onclick="alert('Export Excel - Coming Soon')">
                        <i class="fas fa-file-excel"></i> Excel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Summary Stats -->
    <div class="row mb-3">
        <?php
        $totalHadir = array_sum(array_column($absensiList, 'hadir'));
        $totalIzin = array_sum(array_column($absensiList, 'izin'));
        $totalSakit = array_sum(array_column($absensiList, 'sakit'));
        $totalAlpa = array_sum(array_column($absensiList, 'alpa'));
        ?>
        <div class="col-md-3 mb-2">
            <div class="card border-success">
                <div class="card-body text-center">
                    <h5 class="card-title">Hadir</h5>
                    <p class="display-6 text-success">
                        <?php echo $totalHadir; ?>
                    </p>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-2">
            <div class="card border-warning">
                <div class="card-body text-center">
                    <h5 class="card-title">Izin</h5>
                    <p class="display-6 text-warning">
                        <?php echo $totalIzin; ?>
                    </p>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-2">
            <div class="card border-danger">
                <div class="card-body text-center">
                    <h5 class="card-title">Sakit</h5>
                    <p class="display-6 text-danger">
                        <?php echo $totalSakit; ?>
                    </p>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-2">
            <div class="card border-secondary">
                <div class="card-body text-center">
                    <h5 class="card-title">Alfa</h5>
                    <p class="display-6 text-secondary">
                        <?php echo $totalAlpa; ?>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Data Table -->
    <div class="card">
        <div class="card-header bg-light">
            <h5 class="mb-0">Absensi <?php echo htmlspecialchars($bulanNama ?? 'N/A'); ?> <?php echo (int)$tahunTerpilih; ?></h5>
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th width="50">No</th>
                        <th>NIS</th>
                        <th>Nama Siswa</th>
                        <th width="80" class="text-center">Hadir</th>
                        <th width="80" class="text-center">Izin</th>
                        <th width="80" class="text-center">Sakit</th>
                        <th width="80" class="text-center">Alfa</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($absensiList)) :
                        ?>
                        <?php $no = 1; foreach ($absensiList as $record) :
                            ?>
                            <tr>
                                <td><?php echo $no++; ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($record['nis'] ?? '-'); ?></strong>
                                </td>
                                <td>
                                    <?php echo htmlspecialchars($record['nama_lengkap'] ?? 'N/A'); ?>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-success"><?php echo (int)($record['hadir'] ?? 0); ?></span>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-warning"><?php echo (int)($record['izin'] ?? 0); ?></span>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-danger"><?php echo (int)($record['sakit'] ?? 0); ?></span>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-secondary"><?php echo (int)($record['alpa'] ?? 0); ?></span>
                                </td>
                            </tr>
                            <?php
                        endforeach; ?>
                        <?php
                    else :
                        ?>
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">
                                <i class="fas fa-inbox"></i> Tidak ada data absensi
                            </td>
                        </tr>
                        <?php
                    endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

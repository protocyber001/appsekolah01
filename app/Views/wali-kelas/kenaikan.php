<?php

/**
 * View: Kenaikan Kelas (Guru Wali)
 * Path: /wali-kelas/kenaikan
 *
 * Data passed from controller:
 * - $waliKelas: row { kelas_id, nama_kelas, tingkat, tahun_ajaran, tahun_ajaran_id }
 * - $siswaList: array siswa di kelas wali kelas (TA asal)
 * - $daftarTa: semua tahun ajaran
 * - $taTujuanId: id TA tujuan terpilih
 * - $taTujuan: row TA tujuan (atau null)
 * - $laporan: array hasil eksekusi (atau null)
 */

$noLaporan = 0;
?>
<div class="container-fluid mt-4">
    <div class="row mb-4">
        <div class="col-md-8">
            <h2 class="mb-0">
                <i class="fas fa-user-graduate"></i> Kenaikan Kelas
                <?php echo htmlspecialchars($waliKelas['nama_kelas'] ?? '', ENT_QUOTES); ?>
            </h2>
            <p class="text-muted small">
                Tahun Ajaran Asal:
                <?php echo htmlspecialchars($waliKelas['tahun_ajaran'] ?? 'N/A', ENT_QUOTES); ?>
                — tentukan keputusan tiap siswa, lalu eksekusi.
            </p>
        </div>
        <div class="col-md-4 text-end">
            <a href="/wali-kelas/dashboard" class="btn btn-sm btn-secondary">
                <i class="fas fa-arrow-left"></i> Kembali
            </a>
        </div>
    </div>

    <?php if ($laporan) : ?>
        <!-- ======= LAPORAN HASIL EKSEKUSI ======= -->
        <div class="card mb-4 border-success">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0"><i class="fas fa-clipboard-check"></i>
                    <?php echo htmlspecialchars($laporan['judul'], ENT_QUOTES); ?>
                </h5>
            </div>
            <div class="card-body">
                <p class="small text-muted mb-2">
                    Tahun Ajaran:
                    <?php echo htmlspecialchars($laporan['ta_asal'], ENT_QUOTES); ?>
                    &rarr; <?php echo htmlspecialchars($laporan['ta_tujuan'], ENT_QUOTES); ?>
                    | Waktu: <?php echo htmlspecialchars($laporan['waktu'], ENT_QUOTES); ?>
                </p>

                <div class="mb-3">
                    <?php
                    $badgeMap = [
                        'naik' => ['success', 'Naik'],
                        'tinggal' => ['warning', 'Tinggal'],
                        'pindah' => ['info', 'Pindah Sekolah'],
                        'keluar' => ['danger', 'Dikeluarkan'],
                        'gagal' => ['secondary', 'Dilewati/Gagal'],
                    ];
                    foreach ($badgeMap as $kunci => [$warna, $teks]) {
                        $angka = (int) ($laporan['ringkas'][$kunci] ?? 0);
                        echo '<span class="badge bg-' . $warna . ' me-2">'
                            . $teks . ': ' . $angka . '</span>';
                    }
                    ?>
                </div>

                <div class="mb-3">
                    <a class="btn btn-success btn-sm me-2"
                       href="<?php echo url('/wali-kelas/kenaikan/export'); ?>?format=xlsx">
                        <i class="fas fa-file-excel"></i> Unduh Excel
                    </a>
                    <a class="btn btn-danger btn-sm"
                       href="<?php echo url('/wali-kelas/kenaikan/export'); ?>?format=pdf">
                        <i class="fas fa-file-pdf"></i> Unduh PDF
                    </a>
                </div>

                <div class="table-responsive">
                    <table class="table table-sm table-striped table-bordered mb-0">
                        <thead class="table-light">
                            <tr>
                                <th width="50">No</th>
                                <th>NISN</th>
                                <th>Nama Siswa</th>
                                <th>Kelas Asal</th>
                                <th>Keputusan</th>
                                <th>Hasil</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($laporan['rows'] as $baris) : ?>
                                <?php $noLaporan++; ?>
                                <tr>
                                    <td><?php echo $noLaporan; ?></td>
                                    <td><?php echo htmlspecialchars((string) $baris[0], ENT_QUOTES); ?></td>
                                    <td><?php echo htmlspecialchars((string) $baris[1], ENT_QUOTES); ?></td>
                                    <td><?php echo htmlspecialchars((string) $baris[2], ENT_QUOTES); ?></td>
                                    <td><?php echo htmlspecialchars((string) $baris[3], ENT_QUOTES); ?></td>
                                    <td><?php echo htmlspecialchars((string) $baris[4], ENT_QUOTES); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- ======= FORM KEPUTUSAN ======= -->
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">
                <i class="fas fa-list-check"></i> Keputusan Kenaikan per Siswa
            </h5>
        </div>
        <div class="card-body">
            <form method="POST"
                  action="<?php echo url('/wali-kelas/kenaikan/eksekusi'); ?>"
                  id="form-kenaikan">
                <input type="hidden" name="csrf_token"
                       value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">

                <div class="row mb-3">
                    <div class="col-md-5">
                        <label class="form-label fw-bold">Tahun Ajaran Tujuan</label>
                        <select name="ta_tujuan" class="form-select">
                            <?php foreach ($daftarTa as $ta) : ?>
                                <?php
                                $taId = (int) $ta['id'];
                                $taText = $ta['tahun'] . ' - Semester ' . $ta['semester'];
                                if ((int) ($ta['is_active'] ?? 0) === 1) {
                                    $taText .= ' (Aktif)';
                                }
                                if ($taId === (int) ($waliKelas['tahun_ajaran_id'] ?? -1)) {
                                    $taText .= ' (TA Asal)';
                                }
                                ?>
                                <option value="<?php echo $taId; ?>"
                                    <?php echo $taId === (int) $taTujuanId ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($taText, ENT_QUOTES); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="text-muted">
                            Siswa yang naik/tinggal akan didaftarkan di tahun ajaran ini.
                        </small>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover table-bordered mb-0">
                        <thead class="table-light">
                            <tr>
                                <th width="50">No</th>
                                <th>NISN</th>
                                <th>Nama Siswa</th>
                                <th width="440">Keputusan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($siswaList)) : ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">
                                        Tidak ada siswa di kelas ini.
                                    </td>
                                </tr>
                            <?php else : ?>
                                <?php $no = 0; ?>
                                <?php foreach ($siswaList as $s) : ?>
                                    <?php $no++; ?>
                                    <?php $sid = (int) $s['id']; ?>
                                    <tr>
                                        <td><?php echo $no; ?></td>
                                        <td><?php echo htmlspecialchars((string) ($s['nisn'] ?? '-'), ENT_QUOTES); ?></td>
                                        <td><?php echo htmlspecialchars((string) ($s['nama_lengkap'] ?? ''), ENT_QUOTES); ?></td>
                                        <td>
                                            <div class="d-flex flex-wrap gap-3">
                                                <label class="form-check-label">
                                                    <input type="radio"
                                                           name="keputusan[<?php echo $sid; ?>]"
                                                           value="naik" checked>
                                                    Naik kelas
                                                </label>
                                                <label class="form-check-label">
                                                    <input type="radio"
                                                           name="keputusan[<?php echo $sid; ?>]"
                                                           value="tinggal">
                                                    Tidak naik
                                                </label>
                                                <label class="form-check-label">
                                                    <input type="radio"
                                                           name="keputusan[<?php echo $sid; ?>]"
                                                           value="pindah">
                                                    Pindah sekolah
                                                </label>
                                                <label class="form-check-label">
                                                    <input type="radio"
                                                           name="keputusan[<?php echo $sid; ?>]"
                                                           value="keluar">
                                                    Dikeluarkan
                                                </label>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <?php if (!empty($siswaList)) : ?>
                    <div class="mt-3">
                        <button type="submit" class="btn btn-primary"
                                onclick="return confirm('Eksekusi keputusan kenaikan kelas sekarang? Tindakan ini mengubah penempatan kelas/status siswa.');">
                            <i class="fas fa-play"></i> Eksekusi Kenaikan Kelas
                        </button>
                    </div>
                <?php endif; ?>
            </form>
        </div>
    </div>
</div>

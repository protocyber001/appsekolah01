<?php

/**
 * View: Nilai Kelas (Guru Wali)
 * Path: /wali-kelas/nilai
 *
 * Data passed from controller:
 * - $waliKelas: object { kelas_id, guru_id, tahun_ajaran_id, ... }
 * - $kelas: object { id, nama_kelas, tingkat, jurusan, ... }
 * - $nilaiList: array of student grades
 * - $mapelList: array of all subjects in class
 * - $mapelTerpilih: string subject name (optional filter)
 */

?>

<div class="container-fluid mt-4">
    <div class="row mb-4">
        <div class="col-md-8">
            <h2 class="mb-0">
                <i class="fas fa-chart-line"></i> Nilai Kelas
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
                <div class="col-md-6">
                    <label class="form-label small text-muted">Filter Mata Pelajaran</label>
                    <select name="mapel_id" class="form-select">
                        <option value="">-- Semua Mata Pelajaran --</option>
                        <?php if (!empty($mapelList)) :
                            ?>
                            <?php foreach ($mapelList as $mapel) :
                                ?>
                                <?php if (!empty($mapel['nama_mapel'] ?? $mapel['nama'])) :
                                    ?>
                                    <option 
                                        value="<?php echo (int)($mapel['id'] ?? 0); ?>"
                                        <?php echo ((int)($selectedMapelId ?? 0) === (int)($mapel['id'] ?? 0)) ? 'selected' : ''; ?>
                                    >
                                        <?php echo htmlspecialchars($mapel['nama_mapel'] ?? $mapel['nama']); ?>
                                    </option>
                                    <?php
                                endif; ?>
                                <?php
                            endforeach; ?>
                            <?php
                        endif; ?>
                    </select>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-filter"></i> Filter
                    </button>
                </div>
                <div class="col-md-4 text-end d-flex align-items-end gap-1">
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

    <!-- Data Table -->
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th width="50">No</th>
                        <th>NIS</th>
                        <th>Nama Siswa</th>
                        
                        <?php
                        // CONDITIONAL DISPLAY: Show either detailed components OR all mapels
                        $siswaList = [];
                        $mapelList = [];
                        $isDetailedView = false;
// Check if specific mapel is selected
                        if ($selectedMapelId > 0 && is_array($nilaiData) && !empty($nilaiData)) {
// DETAILED VIEW: Show individual grade components
                            $isDetailedView = true;
                            $siswaList = $nilaiData;
// Direct array of students with grade components
                        } elseif (is_array($nilaiData) && isset($nilaiData['siswa']) && isset($nilaiData['mapel'])) {
                        // SUMMARY VIEW: Show all mapels
                            $siswaList = $nilaiData['siswa'] ?? [];
                            $mapelList = $nilaiData['mapel'] ?? [];
                        } elseif (is_array($nilaiData) && !empty($nilaiData)) {
                        // Fallback: flat array structure
                            $siswaList = $nilaiData;
                        }

                        if ($isDetailedView) :
// DETAILED VIEW COLUMNS
                            ?>
                            <th class="text-center">UH</th>
                            <th class="text-center">UTS</th>
                            <th class="text-center">UAS</th>
                            <th class="text-center">Tugas</th>
                            <th class="text-center">Praktik</th>
                            <th width="100" class="text-center">
                                Nilai Akhir
                                <?php if (!empty($siswaList) && isset($siswaList[0]['kkm']) && $siswaList[0]['kkm'] > 0) :
                                    $kkm = number_format((float)$siswaList[0]['kkm'], 0, ',', '.');
                                    ?>
                                    <br><span class="badge bg-secondary small">KKM: <?= $kkm ?></span>
                                    <?php
                                endif; ?>
                            </th>
                            <?php
                        else :
// SUMMARY VIEW COLUMNS
                            foreach ($mapelList as $mapel) :
                                ?>
                            <th class="text-center">
                                <small><?php echo htmlspecialchars($mapel['nama_mapel'] ?? '-'); ?></small>
                            </th>
                                <?php
                            endforeach;
                            ?>
                            <th width="100" class="text-center">Rata-rata</th>
                            <?php
                        endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($siswaList)) :
                        ?>
                        <?php $no = 1; foreach ($siswaList as $data) :
                            ?>
                            <tr>
                                <td><?php echo $no++; ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($data['nis'] ?? $data['nisn'] ?? '-'); ?></strong>
                                </td>
                                <td>
                                    <?php echo htmlspecialchars($data['nama_lengkap'] ?? 'N/A'); ?>
                                </td>
                                
                                <?php if ($isDetailedView) :
                                    ?>
                                    <!-- DETAILED VIEW: Show individual components -->
                                    <?php
                                    $komponenNilai = ['UH', 'UTS', 'UAS', 'Tugas', 'Praktik'];
                                    foreach ($komponenNilai as $komponen) :
                                        $nilaiKomponen = 0;
                                        if (isset($data['nilai'][$komponen]) && $data['nilai'][$komponen]['nilai']) {
                                            $nilaiKomponen = (float)$data['nilai'][$komponen]['nilai'];
                                        }
                                        ?>
                                        <td class="text-center">
                                            <?php
                                            if ($nilaiKomponen > 0) {
                                                echo number_format($nilaiKomponen, 2, ',', '.');
                                            } else {
                                                echo '<span class="text-muted">-</span>';
                                            }
                                            ?>
                                        </td>
                                        <?php
                                    endforeach; ?>
                                    <td class="text-center fw-bold">
                                        <?php
                                        $nilaiAkhir = $data['nilai_akhir'] ?? 0;
                                        $kkm = $data['kkm'] ?? 0;
                                        if ($nilaiAkhir > 0) {
                                            $isBelowKkm = ($kkm > 0 && $nilaiAkhir < $kkm);
                                            $class = $isBelowKkm ? 'text-danger' : '';
                                            echo '<span class="' . $class . '">' . number_format((float)$nilaiAkhir, 2, ',', '.') . '</span>';
                                        } else {
                                            echo '<span class="text-muted">-</span>';
                                        }
                                        ?>
                                    </td>
                                    <?php
                                else :
                                    ?>
                                    <!-- SUMMARY VIEW: Show all mapels -->
                                    <?php
                                    foreach ($mapelList as $mapel) :
                                        $nilaiMapel = 0;
                                        if (isset($data['mapel']) && isset($data['mapel'][$mapel['kode']])) {
                                            $nilaiMapel = $data['mapel'][$mapel['kode']];
                                        }
                                        ?>
                                        <td class="text-center">
                                            <?php
                                            if ($nilaiMapel > 0) {
                                                echo number_format((float)$nilaiMapel, 2, ',', '.');
                                            } else {
                                                echo '<span class="text-muted">-</span>';
                                            }
                                            ?>
                                        </td>
                                        <?php
                                    endforeach; ?>
                                    <td class="text-center fw-bold">
                                        <?php
                                        $rataRata = $data['rata_rata'] ?? 0;
                                        if ($rataRata > 0) {
                                            echo number_format((float)$rataRata, 2, ',', '.');
                                        } else {
                                            echo '<span class="text-muted">-</span>';
                                        }
                                        ?>
                                    </td>
                                    <?php
                                endif; ?>
                            </tr>
                            <?php
                        endforeach; ?>
                        <?php
                    else :
                        ?>
                        <tr>
                            <td colspan="<?php echo $isDetailedView ? 9 : (4 + count($mapelList)); ?>" class="text-center py-4 text-muted">
                                <i class="fas fa-inbox"></i> Tidak ada data nilai
                            </td>
                        </tr>
                        <?php
                    endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Legend -->
    <div class="card mt-3">
        <div class="card-body small">
            <p class="mb-0">
                <i class="fas fa-info-circle text-info"></i> 
                <strong>Informasi:</strong> 
                <?php if ($selectedMapelId > 0) :
                    ?>
                    Tabel menampilkan komponen nilai per siswa (UH, UTS, UAS, Tugas, Praktik). 
                    <strong>Nilai Akhir</strong> dihitung dari rata-rata semua komponen yang ada.
                    <?php
                else :
                    ?>
                    Tabel menampilkan nilai rata-rata per siswa berdasarkan mata pelajaran. 
                    Pilih satu mata pelajaran di filter untuk melihat detail komponen nilai.
                    <?php
                endif; ?>
            </p>
        </div>
    </div>
</div>

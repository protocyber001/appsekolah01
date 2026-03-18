<?php require_once ROOT_PATH . '/app/Views/layouts/header.php'; ?>

<div id="nilai-siswa-app" class="container-fluid">
    
    <!-- Header -->
    <div class="page-header d-flex justify-content-between align-items-start">
        <div>
            <h1>🎓 Nilai Saya</h1>
            <p class="text-muted">
                Tahun Ajaran: <?= htmlspecialchars($tahunAjaran['tahun']) ?> - Semester <?= htmlspecialchars($tahunAjaran['semester']) ?>
                <?php if ($kelasInfo) : ?>
                    | Kelas: <?= htmlspecialchars($kelasInfo['nama_kelas']) ?>
                <?php endif; ?>
            </p>
        </div>
        <div>
            <a href="<?= url('/nilai/raport/' . (int)$siswaId) ?>" class="btn btn-primary" target="_blank">
                <i class="bi bi-file-pdf"></i> Download Raport PDF
            </a>
        </div>
    </div>

    <?php if (empty($nilai)) : ?>
        <div class="alert alert-info">
            <strong>ℹï¸ Info:</strong> Belum ada nilai untuk tahun ajaran ini.
        </div>
    <?php else : ?>
        <!-- Warning: Mapel Tidak Lulus -->
        <?php
        $tidakLulus = array_filter($nilai, fn($n) => !$n['lulus'] && $n['nilai_akhir'] > 0);
        if (!empty($tidakLulus)) :
            ?>
            <div class="alert alert-danger">
                <h5>⚠️ Perhatian!</h5>
                <p class="mb-0">Anda memiliki <strong><?= count($tidakLulus) ?></strong> mata pelajaran yang belum mencapai KKM:</p>
                <ul class="mb-0 mt-2">
                    <?php foreach ($tidakLulus as $n) : ?>
                        <li>
                            <?= htmlspecialchars($n['nama_mapel']) ?>: 
                            <strong><?= number_format($n['nilai_akhir'], 2) ?></strong> 
                            (KKM: <?= number_format($n['kkm'], 2) ?>)
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <!-- Grafik Radar Nilai Semua Mapel -->
        <div class="card mb-4">
            <div class="card-body">
                <h5 class="card-title">Grafik Nilai Semua Mata Pelajaran</h5>
                <canvas id="chart-nilai-siswa" height="80"></canvas>
            </div>
        </div>

        <!-- List Card Per Mapel -->
        <div class="row">
            <?php foreach ($nilai as $n) : ?>
                <div class="col-md-6 col-lg-4 mb-4">
                    <div class="card h-100 <?= $n['lulus'] ? 'border-success' : 'border-danger' ?>">
                        <div class="card-header <?= $n['lulus'] ? 'bg-success' : 'bg-danger' ?> text-white">
                            <h6 class="mb-0">
                                <?= htmlspecialchars($n['nama_mapel']) ?>
                                <br>
                                <small>[<?= htmlspecialchars($n['kode_mapel']) ?>]</small>
                            </h6>
                        </div>
                        <div class="card-body">
                            <!-- Detail Nilai per Jenis -->
                            <div class="table-responsive">
                                <table class="table table-sm table-borderless">
                                <tbody>
                                    <?php if (!empty($n['detail'])) : ?>
                                        <?php foreach ($n['detail'] as $d) : ?>
                                            <tr>
                                                <td width="120"><strong><?= htmlspecialchars($d['jenis_nilai']) ?></strong></td>
                                                <td class="text-end">
                                                    <span class="badge bg-secondary">
                                                        <?= number_format($d['nilai'], 2) ?>
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else : ?>
                                        <tr>
                                            <td colspan="2" class="text-center text-muted">
                                                <em>Belum ada nilai</em>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                            </div>

                            <hr>

                            <!-- Nilai Akhir & Grade -->
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <strong>Nilai Akhir:</strong>
                                <div>
                                    <h5 class="mb-0 d-inline-block">
                                        <span class="badge <?= $n['lulus'] ? 'bg-success' : 'bg-danger' ?>">
                                            <?= number_format($n['nilai_akhir'], 2) ?>
                                        </span>
                                    </h5>
                                    <h4 class="mb-0 ms-2 d-inline-block">
                                        <span class="badge <?= $n['grade_class'] ?>" style="font-size: 18px; padding: 8px 14px;">
                                            <?= htmlspecialchars($n['grade']) ?>
                                        </span>
                                    </h4>
                                </div>
                            </div>

                            <!-- Predikat Grade -->
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="text-muted">Predikat:</span>
                                <strong><?= htmlspecialchars($n['predikat']) ?></strong>
                            </div>

                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-muted">KKM:</span>
                                <span class="badge bg-info"><?= number_format($n['kkm'], 2) ?></span>
                            </div>

                            <hr>

                            <!-- Status -->
                            <div class="text-center">
                                <?php if ($n['nilai_akhir'] > 0) : ?>
                                    <?php if ($n['lulus']) : ?>
                                        <span class="badge bg-success" style="font-size: 14px;">
                                            ✅ LULUS
                                        </span>
                                    <?php else : ?>
                                        <span class="badge bg-danger" style="font-size: 14px;">
                                            ❌ TIDAK LULUS
                                        </span>
                                    <?php endif; ?>
                                <?php else : ?>
                                    <span class="badge bg-secondary" style="font-size: 14px;">
                                        ⏳ Belum Ada Nilai
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- ═══════════════════════════════════════════════════════════
             SECTION 1: Akumulasi Nilai Semua Mata Pelajaran
        ═══════════════════════════════════════════════════════════ -->
        <?php if (!empty($akumulasi)) : ?>
            <?php
            $gradeBgMap  = ['A' => 'success', 'B' => 'primary', 'C' => 'warning', 'D' => 'warning', 'E' => 'danger'];
            $gradeTxtMap = ['A' => '', 'B' => '', 'C' => 'text-dark', 'D' => 'text-dark', 'E' => ''];
            $g = $akumulasi['grade'];
            $gradeBg  = $gradeBgMap[$g] ?? 'secondary';
            $gradeTxt = $gradeTxtMap[$g] ?? '';
            $pctLulus      = $akumulasi['total_mapel'] > 0 ? ($akumulasi['jumlah_lulus'] / $akumulasi['total_mapel']) * 100 : 0;
            $pctTidakLulus = $akumulasi['total_mapel'] > 0 ? ($akumulasi['jumlah_tidak_lulus'] / $akumulasi['total_mapel']) * 100 : 0;
            ?>
        <div class="card shadow-sm border-0 mt-4 mb-4">
            <div class="card-header bg-dark text-white d-flex align-items-center gap-2">
                <span style="font-size:1.3rem;">📊</span>
                <h5 class="mb-0">Akumulasi Nilai Semua Mata Pelajaran</h5>
            </div>
            <div class="card-body py-4">
                <div class="row align-items-center g-4">

                    <!-- Rata-rata besar -->
                    <div class="col-md-4 text-center">
                        <p class="text-muted mb-1 small">Rata-rata Keseluruhan</p>
                        <div class="display-3 fw-bold lh-1 mb-2">
                            <?= number_format($akumulasi['rata_rata'], 2) ?>
                        </div>
                        <span class="badge bg-<?= $gradeBg ?> <?= $gradeTxt ?> fs-6 px-3 py-2">
                            Grade <?= htmlspecialchars($akumulasi['grade']) ?> &mdash; <?= htmlspecialchars($akumulasi['predikat']) ?>
                        </span>
                    </div>

                    <!-- Statistik & progress bar -->
                    <div class="col-md-8">
                        <div class="row text-center g-3 mb-3">
                            <div class="col-4">
                                <div class="card border-success">
                                    <div class="card-body py-2 px-1">
                                        <div class="fs-2 fw-bold text-success"><?= $akumulasi['jumlah_lulus'] ?></div>
                                        <small class="text-muted">Mapel Lulus</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="card border-danger">
                                    <div class="card-body py-2 px-1">
                                        <div class="fs-2 fw-bold text-danger"><?= $akumulasi['jumlah_tidak_lulus'] ?></div>
                                        <small class="text-muted">Belum Lulus</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="card border-secondary">
                                    <div class="card-body py-2 px-1">
                                        <div class="fs-2 fw-bold text-secondary"><?= $akumulasi['jumlah_belum_nilai'] ?></div>
                                        <small class="text-muted">Belum Ada Nilai</small>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div>
                            <div class="d-flex justify-content-between small text-muted mb-1">
                                <span>Progress Kelulusan</span>
                                <span><strong><?= $akumulasi['jumlah_lulus'] ?></strong> / <?= $akumulasi['total_mapel'] ?> mapel</span>
                            </div>
                            <div class="progress rounded-pill" style="height:22px;">
                                <?php if ($pctLulus > 0) : ?>
                                <div class="progress-bar bg-success fw-semibold" role="progressbar"
                                     style="width:<?= round($pctLulus, 1) ?>%">
                                    <?php if ($pctLulus >= 12) :
                                        ?><?= round($pctLulus) ?>%<?php
                                    endif; ?>
                                </div>
                                <?php endif; ?>
                                <?php if ($pctTidakLulus > 0) : ?>
                                <div class="progress-bar bg-danger fw-semibold" role="progressbar"
                                     style="width:<?= round($pctTidakLulus, 1) ?>%">
                                    <?php if ($pctTidakLulus >= 12) :
                                        ?><?= round($pctTidakLulus) ?>%<?php
                                    endif; ?>
                                </div>
                                <?php endif; ?>
                            </div>
                            <div class="d-flex gap-3 mt-2 small">
                                <span><span class="badge bg-success">&nbsp;</span> Lulus</span>
                                <span><span class="badge bg-danger">&nbsp;</span> Belum Lulus</span>
                                <span><span class="badge bg-light text-dark border">&nbsp;</span> Belum Ada Nilai</span>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- ═══════════════════════════════════════════════════════════
             SECTION 2 & 3: Peringkat Kelas & Kelas Paralel
        ═══════════════════════════════════════════════════════════ -->
        <?php if (!empty($peringkat)) : ?>
            <?php
            // Badge medal helper
            $medalKelas = '';
            $rk = $peringkat['peringkat_kelas'];
            if ($rk === 1) {
                $medalKelas = '🥇';
            } elseif ($rk === 2) {
                $medalKelas = '🥈';
            } elseif ($rk === 3) {
                $medalKelas = '🥉';
            } elseif ($rk <= 5) {
                $medalKelas = '⭐';
            } elseif ($rk <= 10) {
                $medalKelas = '🌟';
            }

            $medalParalel = '';
            $rp = $peringkat['peringkat_paralel'];
            if ($rp === 1) {
                $medalParalel = '🥇';
            } elseif ($rp === 2) {
                $medalParalel = '🥈';
            } elseif ($rp === 3) {
                $medalParalel = '🥉';
            } elseif ($rp <= 5) {
                $medalParalel = '⭐';
            } elseif ($rp <= 10) {
                $medalParalel = '🌟';
            } elseif ($rp <= 20) {
                $medalParalel = '👍';
            }
            ?>
        <div class="row g-4 mb-4">

            <!-- Peringkat di kelas sendiri -->
            <div class="col-md-6">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-header bg-primary text-white d-flex align-items-center gap-2">
                        <span style="font-size:1.2rem;">🏆</span>
                        <h5 class="mb-0">
                            Peringkat di Kelas
                            <strong><?= htmlspecialchars($peringkat['nama_kelas']) ?></strong>
                        </h5>
                    </div>
                    <div class="card-body text-center py-4">
                        <?php if ($peringkat['peringkat_kelas'] !== null) : ?>
                            <?php if ($medalKelas) : ?>
                                <div style="font-size:3rem; line-height:1;"><?= $medalKelas ?></div>
                            <?php endif; ?>
                            <div class="display-1 fw-bold text-primary lh-1 mt-1">
                                <?= $peringkat['peringkat_kelas'] ?>
                            </div>
                            <p class="fs-5 text-muted mt-2 mb-1">
                                dari <strong><?= $peringkat['total_kelas'] ?></strong> siswa
                            </p>
                            <p class="text-muted small mb-0">
                                Kelas <strong><?= htmlspecialchars($peringkat['nama_kelas']) ?></strong>
                            </p>
                        <?php else : ?>
                            <p class="text-muted mt-3">Belum ada data peringkat</p>
                            <small class="text-muted">Nilai mapel diperlukan untuk menghitung peringkat</small>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Peringkat di kelas paralel (setingkat) -->
            <div class="col-md-6">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-header bg-success text-white d-flex align-items-center gap-2">
                        <span style="font-size:1.2rem;">🏅</span>
                        <h5 class="mb-0">
                            Peringkat Paralel Kelas
                            <strong><?= htmlspecialchars($peringkat['tingkat']) ?></strong>
                        </h5>
                    </div>
                    <div class="card-body text-center py-4">
                        <?php if ($peringkat['peringkat_paralel'] !== null) : ?>
                            <?php if ($medalParalel) : ?>
                                <div style="font-size:3rem; line-height:1;"><?= $medalParalel ?></div>
                            <?php endif; ?>
                            <div class="display-1 fw-bold text-success lh-1 mt-1">
                                <?= $peringkat['peringkat_paralel'] ?>
                            </div>
                            <p class="fs-5 text-muted mt-2 mb-1">
                                dari <strong><?= $peringkat['total_paralel'] ?></strong> siswa
                            </p>
                            <p class="text-muted small mb-0">
                                Seluruh kelas tingkat <strong><?= htmlspecialchars($peringkat['tingkat']) ?></strong>
                            </p>
                        <?php else : ?>
                            <p class="text-muted mt-3">Belum ada data peringkat</p>
                            <small class="text-muted">Nilai mapel diperlukan untuk menghitung peringkat</small>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

        </div>
        <?php endif; ?>

    <?php endif; ?>

</div>

<!-- Chart.js CDN -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>

<?php if (!empty($nilai)) : ?>
<script>
// Data untuk Chart.js - pass dari PHP
const nilaiSiswaData = <?= json_encode($nilai) ?>;
</script>
<?php endif; ?>

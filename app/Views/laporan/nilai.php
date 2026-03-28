<div class="container mt-4">
    <!-- Header -->
    <div class="mb-3">
        <a href="<?= url('/laporan') ?>" class="btn btn-sm btn-secondary">← Kembali</a>
        <h1 class="h3 d-inline-block ms-2">📝 Laporan Nilai & Raport</h1>
    </div>



    <!-- Filter Form -->
    <div class="card card-filter mb-3 shadow-sm">
        <div class="card-header bg-light py-2">
            <strong>🔍 Filter Data Nilai</strong>
            <small class="text-danger ms-2">* Semua filter wajib dipilih</small>
        </div>
        <div class="card-body">
            <form method="GET" action="<?= url('/laporan/nilai') ?>" id="formFilterNilai" class="row g-2 align-items-end">

                <!-- Tahun Ajaran * -->
                <div class="col-md-3">
                    <label class="form-label fw-semibold">
                        Tahun Ajaran <span class="text-danger">*</span>
                    </label>
                    <select name="tahun_ajaran_id" id="selTahunAjaran"
                            class="form-select form-select-sm <?= empty($filter['tahun_ajaran_id']) ? 'border-danger' : '' ?>">
                        <option value="">— Pilih Tahun Ajaran —</option>
                        <?php foreach ($tahunAjaranList as $ta) : ?>
                            <?php
                                $isActive = isset($ta['is_active']) && $ta['is_active'];
                                $activeLabel = $isActive ? ' ✓ (Aktif)' : '';
                            ?>
                            <option value="<?= htmlspecialchars($ta['id'], ENT_QUOTES) ?>"
                                <?= ($filter['tahun_ajaran_id'] == $ta['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($ta['tahun'], ENT_QUOTES) ?> — Semester <?= htmlspecialchars($ta['semester'], ENT_QUOTES) ?><?= htmlspecialchars($activeLabel) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Kelas * -->
                <div class="col-md-3">
                    <label class="form-label fw-semibold">
                        Kelas <span class="text-danger">*</span>
                    </label>
                    <select name="kelas_id" id="selKelas"
                            class="form-select form-select-sm <?= empty($filter['kelas_id']) ? 'border-danger' : '' ?>">
                        <option value="">— Pilih Kelas —</option>
                        <?php foreach ($kelasList as $kelas) : ?>
                            <option value="<?= htmlspecialchars($kelas['id'], ENT_QUOTES) ?>"
                                <?= ($filter['kelas_id'] == $kelas['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($kelas['nama_kelas'], ENT_QUOTES) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Mapel * (diisi server berdasarkan kelas_id) -->
                <div class="col-md-3">
                    <label class="form-label fw-semibold">
                        Mata Pelajaran <span class="text-danger">*</span>
                    </label>
                    <select name="mapel_id" id="selMapel"
                            class="form-select form-select-sm <?= empty($filter['mapel_id']) ? 'border-danger' : '' ?>"
                            <?= empty($filter['kelas_id']) ? 'disabled' : '' ?>>
                        <option value="">— Pilih Mata Pelajaran —</option>
                        <?php foreach ($mapelList as $mapel) : ?>
                            <option value="<?= htmlspecialchars($mapel['id'], ENT_QUOTES) ?>"
                                <?= ($filter['mapel_id'] == $mapel['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($mapel['nama_mapel'] ?? $mapel['nama'], ENT_QUOTES) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (empty($filter['kelas_id'])) : ?>
                        <small class="text-muted">Pilih kelas dahulu</small>
                    <?php endif; ?>
                </div>

                <!-- Tombol -->
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-primary"
                            <?= (!$hasRequiredFilters && !empty($filter['tahun_ajaran_id']) && !empty($filter['kelas_id'])) ? '' : '' ?>>
                        🔍 Tampilkan Data
                    </button>
                    <a href="<?= url('/laporan/nilai') ?>" class="btn btn-sm btn-outline-secondary">
                        ↻ Reset
                    </a>
                </div>
            </form>
        </div>
    </div>

    <?php if (!$hasRequiredFilters) : ?>
        <!-- Prompt: belum pilih semua filter -->
        <div class="card border-info shadow-sm">
            <div class="card-body text-center py-5 text-muted">
                <div style="font-size:3rem">📋</div>
                <h5 class="mt-3">Pilih Filter Terlebih Dahulu</h5>
                <p class="mb-0">
                    Silakan pilih <strong>Tahun Ajaran</strong>,
                    <strong>Kelas</strong>, dan <strong>Mata Pelajaran</strong>
                    di atas untuk menampilkan data nilai.
                </p>
                <?php if (!empty($filter['kelas_id']) && empty($filter['mapel_id'])) : ?>
                    <p class="text-warning mt-2 mb-0">
                        ⚠️ Kelas sudah dipilih — silakan pilih Mata Pelajaran.
                    </p>
                <?php endif; ?>
            </div>
        </div>

    <?php else : ?>
        <!-- Statistics Cards -->
        <div class="row g-2 mb-3">
            <div class="col-md">
                <div class="card bg-primary text-white text-center shadow-sm">
                    <div class="card-body">
                        <h6 class="card-title mb-0">📊 Rata-rata</h6>
                        <h2 class="mb-0"><?= number_format((float)($stats['rata_kelas'] ?? 0), 1) ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md">
                <div class="card bg-success text-white text-center shadow-sm">
                    <div class="card-body">
                        <h6 class="card-title mb-0">⬆️ Tertinggi</h6>
                        <h2 class="mb-0"><?= number_format((float)($stats['nilai_tertinggi'] ?? 0), 1) ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md">
                <div class="card bg-danger text-white text-center shadow-sm">
                    <div class="card-body">
                        <h6 class="card-title mb-0">⬇️ Terendah</h6>
                        <h2 class="mb-0"><?= number_format((float)($stats['nilai_terendah'] ?? 0), 1) ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md">
                <div class="card bg-info text-white text-center shadow-sm">
                    <div class="card-body">
                        <h6 class="card-title mb-0">✅ Lulus (≥KKM)</h6>
                        <h2 class="mb-0"><?= (int)($stats['jumlah_lulus'] ?? 0) ?></h2>
                    </div>
                </div>
            </div>
        </div>

        <!-- Visualisasi Chart (ditampilkan & diisi oleh laporan-charts.js) -->
        <?php if (!empty($chartData)) : ?>
        <div id="laporan-chart-data" style="display:none"
             data-type="nilai"
             data-chart='<?= $chartData ?>'></div>
        <div id="laporan-charts-section" class="mb-3" style="display:none">
            <div class="card shadow-sm">
                <div class="card-header d-flex justify-content-between align-items-center py-2">
                    <strong>📊 Visualisasi Data Nilai</strong>
                    <button id="btn-toggle-charts" class="btn btn-sm btn-outline-secondary">▼ Sembunyikan</button>
                </div>
                <div class="card-body" id="laporan-charts-inner">
                    <div class="row">
                        <div class="col-md-8">
                            <h6 class="text-center text-muted mb-2">Nilai Rata-rata per Siswa</h6>
                            <canvas id="chartNilaiPerSiswa" height="120"></canvas>
                        </div>
                        <div class="col-md-4">
                            <h6 class="text-center text-muted mb-2">Rata-rata per Komponen</h6>
                            <canvas id="chartNilaiKomponen" height="120"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Export Buttons -->
        <div class="mb-3">
            <span class="text-muted me-2">📥 Export:</span>
            <a href="<?= url('/laporan/nilai/print?' . http_build_query($filter)) ?>"
               target="_blank"
               class="btn btn-sm btn-outline-primary">🖨️ Print</a>
            <a href="<?= url('/laporan/nilai?' . http_build_query(array_merge($filter, ['format' => 'pdf']))) ?>"
               class="btn btn-sm btn-outline-danger">📄 PDF</a>
            <a href="<?= url('/laporan/nilai?' . http_build_query(array_merge($filter, ['format' => 'excel']))) ?>"
               class="btn btn-sm btn-outline-success">📊 Excel</a>
            <a href="<?= url('/laporan/nilai?' . http_build_query(array_merge($filter, ['format' => 'csv']))) ?>"
               class="btn btn-sm btn-outline-secondary">📋 CSV</a>
        </div>

        <!-- Tabs -->
        <ul class="nav nav-tabs mb-3" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link tab-btn" id="tab-detail" data-target="detail">
                    📋 Detail per Nilai
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link tab-btn active" id="tab-rekap" data-target="rekap">
                    📊 Rekap per Siswa
                </button>
            </li>
        </ul>

        <!-- Tab 1: Detail -->
        <div class="tab-content" id="content-detail">
            <div class="table-responsive card shadow-sm">
                <table class="table table-hover mb-0">
                    <thead class="table-dark sticky-top">
                        <tr>
                            <th>No</th>
                            <th>NIS</th>
                            <th>Nama</th>
                            <th>Kelas</th>
                            <th>Mapel</th>
                            <th class="text-center">UH</th>
                            <th class="text-center">UTS</th>
                            <th class="text-center">UAS</th>
                            <th class="text-center">Tugas</th>
                            <th class="text-center">Praktik</th>
                            <th class="text-center">Rata-rata</th>
                            <th class="text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($laporan)) : ?>
                            <tr>
                                <td colspan="12" class="text-center text-muted py-4">
                                    Tidak ada data nilai untuk filter yang dipilih.
                                </td>
                            </tr>
                        <?php else : ?>
                            <?php foreach ($laporan as $idx => $item) : ?>
                                <tr <?php
                                    $clickUrl = '';
                                    $isWaliKelas = ($authUser['role'] === 'guru') ? true : false;
                                if ($isWaliKelas) {
                                    // Check if guru is wali kelas (would require query, so use a simple heuristic for now)
                                    $clickUrl = url('/laporan/nilai/detail-siswa/' . (int)($item['siswa_id'] ?? 0) . '?kelas_id=' . (int)($filter['kelas_id'] ?? 0));
                                }
                                ?>
                                    style="<?= $clickUrl ? 'cursor: pointer;' : '' ?>"
                                    <?php if ($clickUrl) :
                                        ?>onclick="window.location.href='<?= htmlspecialchars($clickUrl, ENT_QUOTES) ?>';"<?php
                                    endif; ?>>
                                    <td><?= $idx + 1 ?></td>
                                    <td><code><?= htmlspecialchars($item['nis'] ?? '', ENT_QUOTES) ?></code></td>
                                    <td><?php if ($clickUrl) :
                                        ?><a href="<?= htmlspecialchars($clickUrl, ENT_QUOTES) ?>" class="text-decoration-none"><?= htmlspecialchars($item['nama_lengkap'] ?? '', ENT_QUOTES) ?></a><?php
                                        else :
                                            ?><?= htmlspecialchars($item['nama_lengkap'] ?? '', ENT_QUOTES) ?><?php
                                        endif; ?></td>
                                    <td><?= htmlspecialchars($item['nama_kelas'] ?? '', ENT_QUOTES) ?></td>
                                    <td><?= htmlspecialchars($item['nama_mapel'] ?? '', ENT_QUOTES) ?></td>
                                    <td class="text-center nilai-cell">
                                        <?php $uh = (float)($item['nilai_uh'] ?? 0); ?>
                                        <span><?= $uh > 0 ? number_format($uh, 2, ',', '.') : '-' ?></span>
                                    </td>
                                    <td class="text-center nilai-cell">
                                        <?php $uts = (float)($item['nilai_uts'] ?? 0); ?>
                                        <span><?= $uts > 0 ? number_format($uts, 2, ',', '.') : '-' ?></span>
                                    </td>
                                    <td class="text-center nilai-cell">
                                        <?php $uas = (float)($item['nilai_uas'] ?? 0); ?>
                                        <span><?= $uas > 0 ? number_format($uas, 2, ',', '.') : '-' ?></span>
                                    </td>
                                    <td class="text-center nilai-cell">
                                        <?php $tugas = (float)($item['nilai_tugas'] ?? 0); ?>
                                        <span><?= $tugas > 0 ? number_format($tugas, 2, ',', '.') : '-' ?></span>
                                    </td>
                                    <td class="text-center nilai-cell">
                                        <?php $praktik = (float)($item['nilai_praktik'] ?? 0); ?>
                                        <span><?= $praktik > 0 ? number_format($praktik, 2, ',', '.') : '-' ?></span>
                                    </td>
                                    <td class="text-center nilai-cell fw-bold">
                                        <?php
                                            $rata = (float)($item['nilai_rata'] ?? 0);
                                            $class = '';
                                        if ($rata >= 85) {
                                            $class = 'text-success';
                                        } elseif ($rata >= 70) {
                                            $class = 'text-warning';
                                        } elseif ($rata > 0) {
                                            $class = 'text-danger';
                                        }
                                        ?>
                                        <span class="<?= $class ?>"><?= number_format($rata, 1, ',', '.') ?></span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge <?= ($item['lulus'] ?? false) ? 'bg-success' : 'bg-danger' ?>">
                                            <?= ($item['lulus'] ?? false) ? 'Lulus' : 'Tidak Lulus' ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Tab 2: Rekap per Siswa (Default) -->
        <div class="tab-content active" id="content-rekap">
            <div class="table-responsive card shadow-sm">
                <table class="table table-hover mb-0">
                    <thead class="table-dark sticky-top">
                        <tr>
                            <th>No</th>
                            <th>NIS</th>
                            <th>Nama</th>
                            <th>Kelas</th>
                            <th class="text-center">Rata-rata</th>
                            <th class="text-center">Tertinggi</th>
                            <th class="text-center">Terendah</th>
                            <th class="text-center">Jml Nilai</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($rekap)) : ?>
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">
                                    Tidak ada data rekap nilai untuk filter yang dipilih.
                                </td>
                            </tr>
                        <?php else : ?>
                            <?php foreach ($rekap as $idx => $item) : ?>
                                <tr <?php
                                    $rata = (float)($item['rata_nilai'] ?? 0);
                                if ($rata < 70) {
                                    echo 'class="table-danger"';
                                }
                                ?>
                                    style="cursor: pointer;"
                                    onclick="window.location.href='<?= url('/laporan/nilai/detail-siswa/' . (int)($item['siswa_id'] ?? 0) . '?kelas_id=' . (int)($filter['kelas_id'] ?? 0)) ?>';">
                                    <td><?= $idx + 1 ?></td>
                                    <td><code><?= htmlspecialchars($item['nis'] ?? '', ENT_QUOTES) ?></code></td>
                                    <td><a href="<?= url('/laporan/nilai/detail-siswa/' . (int)($item['siswa_id'] ?? 0) . '?kelas_id=' . (int)($filter['kelas_id'] ?? 0)) ?>" class="text-decoration-none"><?= htmlspecialchars($item['nama_lengkap'] ?? '', ENT_QUOTES) ?></a></td>
                                    <td><?= htmlspecialchars($item['nama_kelas'] ?? '', ENT_QUOTES) ?></td>
                                    <td class="text-center nilai-cell fw-bold"><?= number_format($rata, 1, ',', '.') ?></td>
                                    <td class="text-center"><?= number_format((float)($item['nilai_tertinggi'] ?? 0), 1, ',', '.') ?></td>
                                    <td class="text-center"><?= number_format((float)($item['nilai_terendah'] ?? 0), 1, ',', '.') ?></td>
                                    <td class="text-center"><?= (int)($item['jml_nilai'] ?? 0) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    <?php endif; ?>
</div>

<style>
    .tab-btn {
        background: none;
        border: 1px solid #dee2e6;
        cursor: pointer;
        padding: 0.5rem 1rem;
        border-radius: 0.25rem 0.25rem 0 0;
    }
    .tab-btn.active {
        background: #fff;
        border-bottom-color: #fff;
        font-weight: 600;
    }
    /* semua panel sembunyi by default */
    .tab-content {
        display: none !important;
    }
    /* hanya panel aktif yang tampil */
    .tab-content.active {
        display: block !important;
    }
    #selTahunAjaran.border-danger,
    #selKelas.border-danger,
    #selMapel.border-danger {
        border-color: #dc3545 !important;
        box-shadow: 0 0 0 0.2rem rgba(220,53,69,.15);
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function () {

        // ── Tab switching ────────────────────────────────────────────
        document.querySelectorAll('.tab-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var target = this.dataset.target;
                document.querySelectorAll('.tab-btn').forEach(function (b) { b.classList.remove('active'); });
                document.querySelectorAll('.tab-content').forEach(function (c) { c.classList.remove('active'); });
                this.classList.add('active');
                var el = document.getElementById('content-' + target);
                if (el) { el.classList.add('active'); }
            });
        });

        // ── Kelas change → reload halaman untuk memperbarui daftar Mapel ──
        var selKelas  = document.getElementById('selKelas');
        var selMapel  = document.getElementById('selMapel');
        var form      = document.getElementById('formFilterNilai');

        if (selKelas && selMapel && form) {
            selKelas.addEventListener('change', function () {
                // Reset mapel dan submit form agar server mengisi ulang dropdown mapel
                selMapel.value = '';
                // Tambahkan hidden flag agar controller tahu ini reload mapel, bukan submit filter penuh
                var inp = document.createElement('input');
                inp.type  = 'hidden';
                inp.name  = 'reload_mapel';
                inp.value = '1';
                form.appendChild(inp);
                form.submit();
            });
        }
    });
</script>

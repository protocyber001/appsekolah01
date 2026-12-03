<?php require_once ROOT_PATH . '/app/Views/layouts/header.php'; ?>

<div id="nilai-input-app" class="container-fluid">
    
    <!-- Header -->
    <div class="page-header d-flex justify-content-between align-items-center">
        <div>
            <h1>📝 Input Nilai</h1>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="<?= url('/nilai'); ?>">Kelola Nilai</a></li>
                    <li class="breadcrumb-item active">Input Nilai</li>
                </ol>
            </nav>
        </div>
        <a href="<?= url('/nilai'); ?>" class="btn btn-outline-secondary">
            ← Kembali
        </a>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-md-5">
                    <label for="switch-kelas" class="form-label">Ganti Kelas</label>
                    <select id="switch-kelas" class="form-select">
                        <?php foreach ($kelasList as $k) : ?>
                            <option value="<?= (int) $k['id']; ?>" <?= (int) $k['id'] === (int) $kelasId ? 'selected' : ''; ?>>
                                <?= htmlspecialchars($k['nama_kelas']); ?> - Kelas <?= htmlspecialchars($k['tingkat']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-5">
                    <label for="switch-mapel" class="form-label">Ganti Mata Pelajaran</label>
                    <select id="switch-mapel" class="form-select">
                        <?php foreach ($mapelList as $m) : ?>
                            <option value="<?= (int) $m['id']; ?>" <?= (int) $m['id'] === (int) $mapelId ? 'selected' : ''; ?>>
                                [<?= htmlspecialchars($m['kode']); ?>] <?= htmlspecialchars($m['nama']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 d-grid">
                    <button type="button" id="btn-switch-kelas-mapel" class="btn btn-outline-primary">
                        🔀 Buka
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Info Card -->
    <div class="row mb-4">
        <div class="col-md-12">
            <div class="card bg-light">
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3">
                            <strong>Kelas:</strong><br>
                            <?= htmlspecialchars($kelas['nama_kelas']); ?> - Kelas <?= htmlspecialchars($kelas['tingkat']); ?>
                        </div>
                        <div class="col-md-3">
                            <strong>Mata Pelajaran:</strong><br>
                            [<?= htmlspecialchars($mapel['kode']); ?>] <?= htmlspecialchars($mapel['nama']); ?>
                        </div>
                        <div class="col-md-3">
                            <strong>Tahun Ajaran:</strong><br>
                            <?= htmlspecialchars($tahunAjaran['tahun']); ?> - Semester <?= htmlspecialchars($tahunAjaran['semester']); ?>
                        </div>
                        <div class="col-md-3">
                            <strong>KKM:</strong><br>
                            <span class="badge bg-info"><?= number_format($kkm, 2); ?></span>
                        </div>
                    </div>
                    <hr class="my-2">
                    <div class="row">
                        <div class="col-12">
                            <strong>Bobot Penilaian:</strong>
                            <?php foreach ($bobot as $jenis => $persen) : ?>
                                <span class="badge bg-secondary me-1"><?= $jenis; ?>: <?= $persen; ?>%</span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Form Input Nilai -->
    <div class="card">
        <div class="card-body">
            <form id="form-nilai" 
                  data-action="<?= url("/nilai/kelas/{$kelasId}/mapel/{$mapelId}/simpan"); ?>" 
                  data-method="POST"
                  data-bobot='<?= htmlspecialchars(json_encode($bobot), ENT_QUOTES); ?>'
                  data-kkm="<?= $kkm; ?>">
                
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token']; ?>">
                
                <div class="table-responsive">
                    <table class="table table-bordered table-hover" id="tabel-input-nilai">
                        <thead class="table-light">
                            <tr>
                                <th rowspan="2" width="50">No</th>
                                <th rowspan="2" width="80">Foto</th>
                                <th rowspan="2">Nama Siswa</th>
                                <th rowspan="2" width="120">NISN</th>
                                <th colspan="5" class="text-center">Jenis Nilai</th>
                                <th rowspan="2" width="100" class="text-center">Nilai Akhir</th>
                            </tr>
                            <tr>
                                <th width="80" class="text-center">UH</th>
                                <th width="80" class="text-center">UTS</th>
                                <th width="80" class="text-center">UAS</th>
                                <th width="80" class="text-center">Tugas</th>
                                <th width="80" class="text-center">Praktik</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($siswaList)) : ?>
                                <tr>
                                    <td colspan="10" class="text-center text-muted">
                                        Tidak ada siswa dalam kelas ini
                                    </td>
                                </tr>
                            <?php else : ?>
                                <?php foreach ($siswaList as $idx => $siswa) : ?>
                                    <tr data-siswa-id="<?= $siswa['siswa_id']; ?>">
                                        <td class="text-center"><?= $idx + 1; ?></td>
                                        <td class="text-center">
                                            <img src="<?= !empty($siswa['foto']) ? htmlspecialchars(fotoUrl((string) $siswa['foto'], 'siswa'), ENT_QUOTES, 'UTF-8') : '#'; ?>" 
                                                 alt="Foto" 
                                                 class="rounded-circle" 
                                                 width="40" 
                                                 height="40"
                                                 style="object-fit: cover; <?= empty($siswa['foto']) ? 'display:none;' : ''; ?>"
                                                onerror="if(this.nextElementSibling) this.nextElementSibling.style.display='inline-flex'; this.style.display='none';">
                                            <div class="rounded-circle bg-secondary align-items-center justify-content-center" 
                                                style="width:40px;height:40px;color:white; <?= empty($siswa['foto']) ? 'display:inline-flex;' : 'display:none;'; ?>">
                                                <?= strtoupper(substr($siswa['nama_lengkap'], 0, 1)); ?>
                                            </div>
                                        </td>
                                        <td><?= htmlspecialchars($siswa['nama_lengkap']); ?></td>
                                        <td><?= htmlspecialchars($siswa['nisn']); ?></td>
                                        
                                        <!-- Input Nilai UH -->
                                        <td>
                                            <input type="number" 
                                                   class="form-control form-control-sm nilai-input" 
                                                   name="nilai[<?= $siswa['siswa_id']; ?>][UH]" 
                                                   data-jenis="UH"
                                                   min="0" 
                                                   max="100" 
                                                   step="0.01" 
                                                   value="<?= isset($siswa['nilai']['UH']) ? htmlspecialchars($siswa['nilai']['UH']['nilai']) : ''; ?>">
                                        </td>
                                        
                                        <!-- Input Nilai UTS -->
                                        <td>
                                            <input type="number" 
                                                   class="form-control form-control-sm nilai-input" 
                                                   name="nilai[<?= $siswa['siswa_id']; ?>][UTS]" 
                                                   data-jenis="UTS"
                                                   min="0" 
                                                   max="100" 
                                                   step="0.01" 
                                                   value="<?= isset($siswa['nilai']['UTS']) ? htmlspecialchars($siswa['nilai']['UTS']['nilai']) : ''; ?>">
                                        </td>
                                        
                                        <!-- Input Nilai UAS -->
                                        <td>
                                            <input type="number" 
                                                   class="form-control form-control-sm nilai-input" 
                                                   name="nilai[<?= $siswa['siswa_id']; ?>][UAS]" 
                                                   data-jenis="UAS"
                                                   min="0" 
                                                   max="100" 
                                                   step="0.01" 
                                                   value="<?= isset($siswa['nilai']['UAS']) ? htmlspecialchars($siswa['nilai']['UAS']['nilai']) : ''; ?>">
                                        </td>
                                        
                                        <!-- Input Nilai Tugas -->
                                        <td>
                                            <input type="number" 
                                                   class="form-control form-control-sm nilai-input" 
                                                   name="nilai[<?= $siswa['siswa_id']; ?>][Tugas]" 
                                                   data-jenis="Tugas"
                                                   min="0" 
                                                   max="100" 
                                                   step="0.01" 
                                                   value="<?= isset($siswa['nilai']['Tugas']) ? htmlspecialchars($siswa['nilai']['Tugas']['nilai']) : ''; ?>">
                                        </td>
                                        
                                        <!-- Input Nilai Praktik -->
                                        <td>
                                            <input type="number" 
                                                   class="form-control form-control-sm nilai-input" 
                                                   name="nilai[<?= $siswa['siswa_id']; ?>][Praktik]" 
                                                   data-jenis="Praktik"
                                                   min="0" 
                                                   max="100" 
                                                   step="0.01" 
                                                   value="<?= isset($siswa['nilai']['Praktik']) ? htmlspecialchars($siswa['nilai']['Praktik']['nilai']) : ''; ?>">
                                        </td>
                                        
                                        <!-- Nilai Akhir (auto-calculated) -->
                                        <td class="text-center">
                                            <span class="nilai-akhir badge" style="font-size: 14px;">-</span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                
                                <!-- Summary Row -->
                                <tr class="table-secondary fw-bold">
                                    <td colspan="4" class="text-end">Rata-rata Kelas:</td>
                                    <td class="text-center" id="avg-uh">-</td>
                                    <td class="text-center" id="avg-uts">-</td>
                                    <td class="text-center" id="avg-uas">-</td>
                                    <td class="text-center" id="avg-tugas">-</td>
                                    <td class="text-center" id="avg-praktik">-</td>
                                    <td class="text-center" id="avg-akhir">-</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="mt-3 d-flex justify-content-between align-items-center">
                    <div>
                        <small class="text-muted">
                            <strong>Keterangan:</strong>
                            <span class="badge bg-success me-1">Hijau</span> = Nilai ≥ KKM
                            <span class="badge bg-danger">Merah</span> = Nilai < KKM
                        </small>
                    </div>
                    <div>
                        <button type="submit" class="btn btn-primary btn-lg" id="btn-simpan-nilai">
                            💾 Simpan Semua Nilai
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

</div>

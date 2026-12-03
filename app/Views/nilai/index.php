<?php require_once ROOT_PATH . '/app/Views/layouts/header.php'; ?>

<div id="nilai-app" 
     class="container-fluid" 
     data-role="<?= $_SESSION['user']['role']; ?>"
    data-tahun-ajaran='<?= htmlspecialchars(json_encode($tahunAjaranAktif), ENT_QUOTES); ?>'
    data-saved-kelas-id="<?= (int) ($savedKelasId ?? 0); ?>"
    data-saved-mapel-id="<?= (int) ($savedMapelId ?? 0); ?>"
    data-saved-tahun-ajaran-id="<?= (int) ($savedTahunAjaranId ?? 0); ?>">

    <!-- Header -->
    <div class="page-header">
        <h1>📝 Kelola Nilai Siswa</h1>
        <p class="text-muted">Tahun Ajaran: <?= htmlspecialchars($tahunAjaranAktif['tahun']); ?> - Semester <?= htmlspecialchars($tahunAjaranAktif['semester']); ?></p>
    </div>

    <!-- Tab Navigation -->
    <ul class="nav nav-tabs mb-4" role="tablist">
        <li class="nav-item">
            <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-daftar">
                📋 Daftar Kelas & Mapel
            </button>
        </li>
        <?php if ($isAdmin) : ?>
            <li class="nav-item">
                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-bobot">
                    ⚖️ Pengaturan Bobot
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-kkm">
                    🎯 Pengaturan KKM
                </button>
            </li>
        <?php endif; ?>
    </ul>

    <!-- Tab Content -->
    <div class="tab-content">
        
        <!-- Tab: Daftar Kelas & Mapel -->
        <div class="tab-pane fade show active" id="tab-daftar">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title mb-3">Filter Pencarian</h5>
                    
                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <label for="filter-kelas" class="form-label">Kelas</label>
                            <select class="form-select" id="filter-kelas">
                                <option value="">-- Semua Kelas --</option>
                                <?php foreach ($kelas as $k) : ?>
                                    <option value="<?= $k['id']; ?>">
                                        <?= htmlspecialchars($k['nama_kelas']); ?> - Kelas <?= htmlspecialchars($k['tingkat']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="filter-mapel" class="form-label">Mata Pelajaran</label>
                            <select class="form-select" id="filter-mapel">
                                <option value="">-- Semua Mapel --</option>
                                <?php foreach ($mapel as $m) : ?>
                                    <option value="<?= $m['id']; ?>">
                                        [<?= htmlspecialchars($m['kode']); ?>] <?= htmlspecialchars($m['nama']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">&nbsp;</label><br>
                            <button type="button" class="btn btn-primary" id="btn-filter-nilai">
                                🔍 Filter
                            </button>
                            <button type="button" class="btn btn-outline-secondary" id="btn-reset-filter">
                                🔄 Reset
                            </button>
                        </div>
                    </div>

                    <!-- Tabel Daftar -->
                    <div class="alert alert-info d-none" id="summary-info" role="alert">
                        <strong>Ringkasan:</strong>
                        Total Siswa: <span class="badge bg-primary" id="summary-total">0</span> |
                        Sudah Input: <span class="badge bg-success" id="summary-sudah">0</span> |
                        Belum Input: <span class="badge bg-warning" id="summary-belum">0</span>
                        <span class="ms-3">
                            <a href="#" id="summary-input-btn" class="btn btn-sm btn-primary" style="display:none;">
                                📝 Input Nilai
                            </a>
                        </span>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="table table-hover" id="tabel-daftar-nilai">
                            <thead>
                                <tr>
                                    <th width="50">No</th>
                                    <th>Nama Siswa</th>
                                    <th width="120">NISN</th>
                                    <th width="100">NIS</th>
                                    <th width="100" class="text-center">Status</th>
                                </tr>
                            </thead>
                            <tbody id="tbody-daftar-nilai">
                                <tr>
                                    <td colspan="5" class="text-center text-muted">
                                        Pilih filter kelas dan mapel untuk melihat data
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tab: Pengaturan Bobot -->
        <?php if ($isAdmin) : ?>
        <div class="tab-pane fade" id="tab-bobot">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title mb-3">Pengaturan Bobot Penilaian</h5>
                    <p class="text-muted">Total bobot HARUS = 100%</p>

                    <form id="form-bobot" data-action="<?= url('/api/nilai/bobot'); ?>" data-method="POST">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token']; ?>">
                        
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="bobot-uh" class="form-label">Ulangan Harian (UH)</label>
                                <div class="input-group">
                                    <input type="number" class="form-control bobot-input" id="bobot-uh" name="bobot[UH]" min="0" max="100" step="1" required>
                                    <span class="input-group-text">%</span>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label for="bobot-uts" class="form-label">Ujian Tengah Semester (UTS)</label>
                                <div class="input-group">
                                    <input type="number" class="form-control bobot-input" id="bobot-uts" name="bobot[UTS]" min="0" max="100" step="1" required>
                                    <span class="input-group-text">%</span>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label for="bobot-uas" class="form-label">Ujian Akhir Semester (UAS)</label>
                                <div class="input-group">
                                    <input type="number" class="form-control bobot-input" id="bobot-uas" name="bobot[UAS]" min="0" max="100" step="1" required>
                                    <span class="input-group-text">%</span>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label for="bobot-tugas" class="form-label">Tugas</label>
                                <div class="input-group">
                                    <input type="number" class="form-control bobot-input" id="bobot-tugas" name="bobot[Tugas]" min="0" max="100" step="1" required>
                                    <span class="input-group-text">%</span>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label for="bobot-praktik" class="form-label">Praktik</label>
                                <div class="input-group">
                                    <input type="number" class="form-control bobot-input" id="bobot-praktik" name="bobot[Praktik]" min="0" max="100" step="1" required>
                                    <span class="input-group-text">%</span>
                                </div>
                            </div>
                        </div>

                        <div class="mt-3">
                            <div class="alert alert-info" id="total-bobot-info">
                                Total Bobot: <strong id="total-bobot-display">0</strong>%
                            </div>
                            <div class="alert alert-danger" id="bobot-error" style="display: none;">
                                ⚠️ Total bobot harus tepat 100%
                            </div>
                        </div>

                        <div class="mt-3">
                            <button type="submit" class="btn btn-primary" id="btn-simpan-bobot">
                                💾 Simpan Bobot
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Tab: Pengaturan KKM -->
        <div class="tab-pane fade" id="tab-kkm">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title mb-3">Pengaturan KKM per Mata Pelajaran</h5>

                    <form id="form-kkm" data-action="<?= url('/api/nilai/kkm'); ?>" data-method="POST">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token']; ?>">
                        
                        <div class="table-responsive">
                            <table class="table table-bordered" id="tabel-kkm">
                                <thead>
                                    <tr>
                                        <th>Kode</th>
                                        <th>Mata Pelajaran</th>
                                        <th width="200">Nilai KKM</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td colspan="3" class="text-center">
                                            <em>Loading data KKM...</em>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- Empty State dengan opsi duplikasi -->
                        <div id="kkm-empty-state" class="alert alert-warning d-none mb-3">
                            <div class="d-flex align-items-center justify-content-between">
                                <span>
                                    <strong>⚠️ Tidak ada data KKM</strong> untuk tahun ajaran ini.
                                </span>
                                <button type="button" class="btn btn-sm btn-outline-primary" id="btn-duplikat-kkm" title="Duplikat KKM dari tahun ajaran sebelumnya">
                                    📋 Duplikat dari TA Sebelumnya
                                </button>
                            </div>
                        </div>

                        <div class="table-responsive" id="kkm-table-container" style="display: none;">
                            <table class="table table-bordered" id="tabel-kkm-2">
                                <thead>
                                    <tr>
                                        <th>Kode</th>
                                        <th>Mata Pelajaran</th>
                                        <th width="200">Nilai KKM</th>
                                    </tr>
                                </thead>
                                <tbody>
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-3">
                            <button type="submit" class="btn btn-primary" id="btn-simpan-kkm">
                                💾 Simpan KKM
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <?php endif; ?>

    </div>
</div>

<div class="container mt-4">
    <!-- Header -->
    <div class="mb-3">
        <a href="<?= url('/laporan') ?>" class="btn btn-sm btn-secondary">← Kembali</a>
        <h1 class="h3 d-inline-block ms-2">👨‍🎓 Laporan Data Siswa</h1>
    </div>



    <!-- Filter Form -->
    <div class="card card-filter mb-3 shadow-sm">
        <div class="card-body">
            <form method="GET" action="<?= url('/laporan/siswa') ?>" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label">Tahun Ajaran</label>
                    <select name="tahun_ajaran_id" class="form-select form-select-sm">
                        <option value="">Semua</option>
                        <?php foreach ($tahunAjaranList as $ta): ?>
                            <?php 
                                $isActive = isset($ta['is_active']) && $ta['is_active'];
                                $activeLabel = $isActive ? ' ✓ (Aktif)' : '';
                            ?>
                            <option value="<?= htmlspecialchars($ta['id'], ENT_QUOTES) ?>"
                                <?= ($filter['tahun_ajaran_id'] == $ta['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($ta['tahun'], ENT_QUOTES) ?> - Semester <?= htmlspecialchars($ta['semester'], ENT_QUOTES) ?><?= htmlspecialchars($activeLabel) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-2">
                    <label class="form-label">Kelas</label>
                    <select name="kelas_id" class="form-select form-select-sm">
                        <option value="">Semua</option>
                        <?php foreach ($kelasList as $kelas): ?>
                            <option value="<?= htmlspecialchars($kelas['id'], ENT_QUOTES) ?>"
                                <?= ($filter['kelas_id'] == $kelas['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($kelas['nama_kelas'], ENT_QUOTES) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-2">
                    <label class="form-label">Jenis Kelamin</label>
                    <select name="jenis_kelamin" class="form-select form-select-sm">
                        <option value="">Semua</option>
                        <option value="L" <?= ($filter['jenis_kelamin'] === 'L') ? 'selected' : '' ?>>Laki-laki</option>
                        <option value="P" <?= ($filter['jenis_kelamin'] === 'P') ? 'selected' : '' ?>>Perempuan</option>
                    </select>
                </div>

                <div class="col-md-3">
                    <button type="submit" class="btn btn-sm btn-primary">🔍 Filter</button>
                    <a href="<?= url('/laporan/siswa') ?>" class="btn btn-sm btn-secondary">↻ Reset</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row g-2 mb-3">
        <div class="col-md-4">
            <div class="card bg-primary text-white text-center shadow-sm">
                <div class="card-body">
                    <h6 class="card-title mb-0">Total Siswa</h6>
                    <h2 class="mb-0"><?= (int)($stats['total_siswa'] ?? 0) ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card bg-info text-white text-center shadow-sm">
                <div class="card-body">
                    <h6 class="card-title mb-0">👦 Laki-laki</h6>
                    <h2 class="mb-0"><?= (int)($stats['total_laki'] ?? 0) ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card bg-danger text-white text-center shadow-sm">
                <div class="card-body">
                    <h6 class="card-title mb-0">👧 Perempuan</h6>
                    <h2 class="mb-0"><?= (int)($stats['total_perempuan'] ?? 0) ?></h2>
                </div>
            </div>
        </div>
    </div>

    <!-- Export Buttons -->
    <div class="mb-3">
        <span class="text-muted me-2">📥 Export:</span>
        <a href="<?= url('/laporan/siswa/print?' . http_build_query($filter)) ?>"
           target="_blank" 
           class="btn btn-sm btn-outline-primary"
           id="btnPrint"
           <?= (empty($filter['tahun_ajaran_id']) || empty($filter['kelas_id'])) ? 'title="Pilih Tahun Ajaran dan Kelas terlebih dahulu" disabled style="pointer-events: none; opacity: 0.5;" onclick="return false;"' : '' ?>>
           🖨️ Print</a>
        <a href="<?= url('/laporan/siswa?' . http_build_query(array_merge($filter, ['format' => 'pdf']))) ?>"
           class="btn btn-sm btn-outline-danger"
           id="btnPdf"
           <?= (empty($filter['tahun_ajaran_id']) || empty($filter['kelas_id'])) ? 'title="Pilih Tahun Ajaran dan Kelas terlebih dahulu" onclick="return false;" style="pointer-events: none; opacity: 0.5; cursor: not-allowed;"' : '' ?>>
           📄 PDF</a>
        <a href="<?= url('/laporan/siswa?' . http_build_query(array_merge($filter, ['format' => 'excel']))) ?>"
           class="btn btn-sm btn-outline-success"
           id="btnExcel"
           <?= (empty($filter['tahun_ajaran_id']) || empty($filter['kelas_id'])) ? 'title="Pilih Tahun Ajaran dan Kelas terlebih dahulu" onclick="return false;" style="pointer-events: none; opacity: 0.5; cursor: not-allowed;"' : '' ?>>
           📊 Excel</a>
        <a href="<?= url('/laporan/siswa?' . http_build_query(array_merge($filter, ['format' => 'csv']))) ?>"
           class="btn btn-sm btn-outline-secondary"
           id="btnCsv"
           <?= (empty($filter['tahun_ajaran_id']) || empty($filter['kelas_id'])) ? 'title="Pilih Tahun Ajaran dan Kelas terlebih dahulu" onclick="return false;" style="pointer-events: none; opacity: 0.5; cursor: not-allowed;"' : '' ?>>
           📋 CSV</a>
    </div>
    
    <?php if (empty($filter['tahun_ajaran_id']) || empty($filter['kelas_id'])): ?>
        <div class="alert alert-info alert-dismissible fade show" role="alert">
            <strong>ℹ️ Perhatian:</strong> Silakan pilih <strong>Tahun Ajaran</strong> dan <strong>Kelas</strong> di filter untuk mengaktifkan fitur export.
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <!-- Data Table -->
    <div class="table-responsive card shadow-sm">
        <table class="table table-hover mb-0">
            <thead class="table-dark sticky-top">
                <tr>
                    <th>No</th>
                    <th>NIS</th>
                    <th>Nama Siswa</th>
                    <th>Kelas</th>
                    <th>JK</th>
                    <th>Tgl Lahir</th>
                    <th>Alamat</th>
                    <th>No HP Ortu</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($laporan)): ?>
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">
                            Tidak ada data siswa.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($laporan as $idx => $item): ?>
                        <tr>
                            <td><?= (($pagination['page'] - 1) * $pagination['limit']) + $idx + 1 ?></td>
                            <td><code><?= htmlspecialchars($item['nis'] ?? '', ENT_QUOTES) ?></code></td>
                            <td><?= htmlspecialchars($item['nama_lengkap'] ?? '', ENT_QUOTES) ?></td>
                            <td><?= htmlspecialchars($item['nama_kelas'] ?? '', ENT_QUOTES) ?></td>
                            <td>
                                <?php
                                    $jk = $item['jenis_kelamin'] ?? '';
                                    echo ($jk === 'L') ? 'Laki-laki' : (($jk === 'P') ? 'Perempuan' : '-');
                                ?>
                            </td>
                            <td>
                                <?php
                                    if (!empty($item['tanggal_lahir'])) {
                                        echo date_create($item['tanggal_lahir'])->format('d/m/Y');
                                    }
                                ?>
                            </td>
                            <td><?= htmlspecialchars($item['alamat'] ?? '', ENT_QUOTES) ?></td>
                            <td><?= htmlspecialchars($item['no_hp_ortu'] ?? '', ENT_QUOTES) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <?php if (!empty($pagination) && $pagination['pages'] > 1): ?>
        <nav class="mt-4" aria-label="Page navigation">
            <ul class="pagination justify-content-center">
                <!-- Previous Button -->
                <?php if ($pagination['page'] > 1): ?>
                    <li class="page-item">
                        <a class="page-link" href="<?= url('/laporan/siswa?' . http_build_query(array_merge($filter, ['page' => 1]))) ?>">
                            ⏮ First
                        </a>
                    </li>
                    <li class="page-item">
                        <a class="page-link" href="<?= url('/laporan/siswa?' . http_build_query(array_merge($filter, ['page' => $pagination['page'] - 1]))) ?>">
                            ◀ Prev
                        </a>
                    </li>
                <?php else: ?>
                    <li class="page-item disabled">
                        <span class="page-link">⏮ First</span>
                    </li>
                    <li class="page-item disabled">
                        <span class="page-link">◀ Prev</span>
                    </li>
                <?php endif; ?>

                <!-- Page Numbers -->
                <?php
                    $startPage = max(1, $pagination['page'] - 2);
                    $endPage = min($pagination['pages'], $pagination['page'] + 2);
                    
                    if ($startPage > 1):
                        echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                    endif;
                    
                    for ($i = $startPage; $i <= $endPage; $i++):
                        if ($i === $pagination['page']):
                            echo '<li class="page-item active"><span class="page-link">' . $i . '</span></li>';
                        else:
                            echo '<li class="page-item"><a class="page-link" href="' . url('/laporan/siswa?' . http_build_query(array_merge($filter, ['page' => $i]))) . '">' . $i . '</a></li>';
                        endif;
                    endfor;
                    
                    if ($endPage < $pagination['pages']):
                        echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                    endif;
                ?>

                <!-- Next Button -->
                <?php if ($pagination['page'] < $pagination['pages']): ?>
                    <li class="page-item">
                        <a class="page-link" href="<?= url('/laporan/siswa?' . http_build_query(array_merge($filter, ['page' => $pagination['page'] + 1]))) ?>">
                            Next ▶
                        </a>
                    </li>
                    <li class="page-item">
                        <a class="page-link" href="<?= url('/laporan/siswa?' . http_build_query(array_merge($filter, ['page' => $pagination['pages']]))) ?>">
                            Last ⏭
                        </a>
                    </li>
                <?php else: ?>
                    <li class="page-item disabled">
                        <span class="page-link">Next ▶</span>
                    </li>
                    <li class="page-item disabled">
                        <span class="page-link">Last ⏭</span>
                    </li>
                <?php endif; ?>
            </ul>
        </nav>
        
        <!-- Page Info -->
        <div class="text-center text-muted small mt-2">
            Menampilkan <?= count($pagination['data']) > 0 ? (($pagination['page'] - 1) * $pagination['limit']) + 1 : 0 ?>
            hingga <?= (($pagination['page'] - 1) * $pagination['limit']) + count($pagination['data']) ?>
            dari <strong><?= $pagination['total'] ?></strong> siswa
            (Halaman <?= $pagination['page'] ?> dari <?= $pagination['pages'] ?>)
        </div>
    <?php endif; ?>
</div>

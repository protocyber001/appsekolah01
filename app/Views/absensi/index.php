<?php require_once __DIR__ . '/../layouts/header.php'; ?>

<div id="absensi-app" 
     data-role="<?= htmlspecialchars($_SESSION['user']['role'], ENT_QUOTES); ?>"
     data-today="<?= htmlspecialchars($today, ENT_QUOTES); ?>">

    <div class="container-fluid py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>📋 Absensi Siswa</h2>
            <div class="btn-group">
                <a href="/absensi/rekap" class="btn btn-info">
                    📊 Lihat Rekap
                </a>
            </div>
        </div>

        <?php if (isset($_SESSION['flash_success'])) : ?>
            <div class="alert alert-success alert-dismissible fade show">
                <?= htmlspecialchars($_SESSION['flash_success'], ENT_QUOTES); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['flash_success']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['flash_error'])) : ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <?= htmlspecialchars($_SESSION['flash_error'], ENT_QUOTES); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['flash_error']); ?>
        <?php endif; ?>

        <div class="row">
            <div class="col-12">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">Daftar Kelas - <?= htmlspecialchars($hari, ENT_QUOTES); ?>, <?= date('d M Y', strtotime($today)); ?></h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($kelas)) : ?>
                            <div class="alert alert-info">
                                🔭 Tidak ada kelas yang ditampilkan.
                                <?php if ($_SESSION['user']['role'] === 'guru') : ?>
                                    <br>Anda belum memiliki jadwal mengajar atau bukan guru jadwal pertama hari ini.
                                <?php endif; ?>
                            </div>
                        <?php else : ?>
                            <div class="table-responsive">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Kelas</th>
                                            <th>Tingkat</th>
                                            <?php if ($_SESSION['user']['role'] === 'admin') : ?>
                                                <th>Jurusan</th>
                                            <?php endif; ?>
                                            <th>Kapasitas</th>
                                            <th class="text-center">Status Absensi</th>
                                            <th class="text-center">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($kelas as $k) : ?>
                                            <tr>
                                                <td>
                                                    <strong><?= htmlspecialchars($k['nama_kelas'], ENT_QUOTES); ?></strong>
                                                </td>
                                                <td><?= htmlspecialchars($k['tingkat'], ENT_QUOTES); ?></td>
                                                <?php if ($_SESSION['user']['role'] === 'admin') : ?>
                                                    <td><?= htmlspecialchars($k['jurusan'] ?? '-', ENT_QUOTES); ?></td>
                                                <?php endif; ?>
                                                <td><?= (int) $k['kapasitas']; ?> siswa</td>
                                                <td class="text-center">
                                                    <?php if ($k['sudah_absen'] && isset($statistik[$k['id']])) : ?>
                                                        <?php $stat = $statistik[$k['id']]; ?>
                                                        <div>
                                                            <span class="badge bg-success mb-1">✅ Sudah Absen</span>
                                                        </div>
                                                        <div class="absensi-stat d-flex gap-2 justify-content-center flex-wrap" style="font-size: 0.85rem;">
                                                            <span class="stat-hadir text-success fw-bold">✅ <?= (int) $stat['hadir']; ?></span>
                                                            <?php if ($stat['sakit'] > 0) : ?>
                                                                <span class="stat-sakit text-warning fw-bold">🤒 <?= (int) $stat['sakit']; ?></span>
                                                            <?php endif; ?>
                                                            <?php if ($stat['izin'] > 0) : ?>
                                                                <span class="stat-izin text-info fw-bold">📋 <?= (int) $stat['izin']; ?></span>
                                                            <?php endif; ?>
                                                            <?php if ($stat['alpa'] > 0) : ?>
                                                                <span class="stat-alpa text-danger fw-bold">❌ <?= (int) $stat['alpa']; ?></span>
                                                            <?php endif; ?>
                                                        </div>
                                                    <?php else : ?>
                                                        <span class="badge bg-secondary">⬜ Belum Absen</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-center">
                                                    <a href="<?= url('/absensi/kelas/' . (int) $k['id']); ?>" 
                                                       class="btn btn-sm <?= $k['sudah_absen'] ? 'btn-warning' : 'btn-primary'; ?>">
                                                        <?= $k['sudah_absen'] ? '✏️ Edit Absensi' : '📝 Input Absensi'; ?>
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mt-4">
            <div class="col-md-6">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <h6 class="text-muted">ℹ️ Informasi</h6>
                        <ul class="mb-0">
                            <li>Absensi dilakukan oleh <strong>Guru Jadwal Pertama</strong> pada hari tersebut</li>
                            <li>Admin dapat melakukan absensi untuk semua kelas kapan saja</li>
                            <li>Absensi yang sudah tersimpan dapat diedit kembali</li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <h6 class="text-muted">📊 Status Absensi</h6>
                        <div class="d-flex gap-3">
                            <div><span class="badge bg-success">Hadir</span></div>
                            <div><span class="badge bg-warning">Sakit</span></div>
                            <div><span class="badge bg-info">Izin</span></div>
                            <div><span class="badge bg-danger">Alpa</span></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>


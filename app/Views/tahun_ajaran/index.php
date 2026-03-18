<?php require_once ROOT_PATH . '/app/Views/layouts/header.php'; ?>

<div class="container-fluid">
    <!-- Header -->
    <div class="page-header d-flex justify-content-between align-items-center">
        <div>
            <h1>📅 Tahun Ajaran</h1>
            <p class="text-muted">Kelola tahun ajaran dan semester pembelajaran</p>
        </div>
        <a href="<?= url('/tahun-ajaran/tambah') ?>" class="btn btn-primary">
            ➕ Tambah Tahun Ajaran
        </a>
    </div>

    <!-- Alert Info -->
    <div class="alert alert-info" role="alert">
        <strong>ℹ️ Info:</strong> Hanya satu tahun ajaran yang bisa menjadi aktif. Tahun ajaran yang aktif akan digunakan sebagai default di semua modul.
    </div>

    <!-- Tabel Tahun Ajaran -->
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>No</th>
                            <th>Tahun</th>
                            <th>Semester</th>
                            <th>Tgl Mulai</th>
                            <th>Tgl Selesai</th>
                            <th>Status</th>
                            <th>Digunakan di</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="tbody-tahun-ajaran">
                        <?php if (empty($tahunAjaran)) : ?>
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">
                                    Tidak ada data tahun ajaran
                                </td>
                            </tr>
                        <?php else : ?>
                            <?php foreach ($tahunAjaran as $idx => $ta) : ?>
                                <tr>
                                    <td><?= $idx + 1 ?></td>
                                    <td><strong><?= htmlspecialchars($ta['tahun']) ?></strong></td>
                                    <td>
                                        <?php
                                            $semesterText = $ta['semester'] == '1' ? 'Ganjil' : 'Genap';
                                            echo htmlspecialchars($semesterText);
                                        ?>
                                    </td>
                                    <td><?= !empty($ta['tanggal_mulai']) ? date('d-m-Y', strtotime($ta['tanggal_mulai'])) : '-' ?></td>
                                    <td><?= !empty($ta['tanggal_selesai']) ? date('d-m-Y', strtotime($ta['tanggal_selesai'])) : '-' ?></td>
                                    <td>
                                        <?php if ($ta['is_active'] == 1) : ?>
                                            <span class="badge bg-success">🟢 Aktif</span>
                                        <?php else : ?>
                                            <span class="badge bg-secondary">⚪ Nonaktif</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php
                                            $parts = [];
                                        if ($ta['usage']['spp'] > 0) {
                                            $parts[] = "💳 SPP: {$ta['usage']['spp']}";
                                        }
                                        if ($ta['usage']['nilai'] > 0) {
                                            $parts[] = "📊 Nilai: {$ta['usage']['nilai']}";
                                        }
                                        if ($ta['usage']['absensi'] > 0) {
                                            $parts[] = "📅 Absensi: {$ta['usage']['absensi']}";
                                        }
                                        if ($ta['usage']['jadwal'] > 0) {
                                            $parts[] = "🕐 Jadwal: {$ta['usage']['jadwal']}";
                                        }

                                        if (empty($parts)) {
                                            echo '<span class="text-muted">Belum dipakai</span>';
                                        } else {
                                            echo implode(' | ', $parts);
                                        }
                                        ?>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm" role="group">
                                            <!-- Edit -->
                                            <a href="<?= url("/tahun-ajaran/{$ta['id']}/edit") ?>" class="btn btn-outline-primary" title="Edit">
                                                ✏️
                                            </a>

                                            <!-- Hapus (hanya jika belum aktif dan belum dipakai) -->
                                            <?php if ($ta['is_active'] != 1 && $ta['usage']['total'] == 0) : ?>
                                                <button type="button"
                                                        class="btn btn-outline-danger btn-hapus" 
                                                        data-id="<?= (int)$ta['id'] ?>"
                                                        data-tahun="<?= htmlspecialchars($ta['tahun']) ?>"
                                                        data-semester="<?= $ta['semester'] == 1 ? 'Ganjil' : 'Genap' ?>"
                                                        title="Hapus">
                                                    🗑️
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

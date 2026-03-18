<?php

/**
 * View: Daftar Siswa Kelas (Guru Wali)
 * Path: /wali-kelas/siswa
 *
 * Data passed from controller:
 * - $waliKelas: object { kelas_id, guru_id, tahun_ajaran_id, ... }
 * - $kelas: object { id, nama_kelas, tingkat, jurusan, ... }
 * - $siswaList: array of siswa within kelas
 * - $totalSiswa: int total count
 * - $page: current page number
 * - $perPage: items per page
 * - $searchQuery: search string (optional)
 */

?>

<?php
$perPage = max(1, (int)($perPage ?? 20));
$searchQuery = $cari ?? '';
?>

<div class="container-fluid mt-4">
    <div class="row mb-4">
        <div class="col-md-8">
            <h2 class="mb-0">
                <i class="fas fa-users"></i> Daftar Siswa Kelas
            </h2>
            <p class="text-muted small">
                <?php echo htmlspecialchars($waliKelas['nama_kelas'] ?? 'N/A'); ?> 
                <?php echo isset($waliKelas['tahun_ajaran']) ? '(TA ' . htmlspecialchars($waliKelas['tahun_ajaran']) . ')' : ''; ?>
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
                    <input 
                        type="text" 
                        name="cari" 
                        class="form-control" 
                        placeholder="Cari Nama/NIS..." 
                        value="<?php echo htmlspecialchars($searchQuery ?? '', ENT_QUOTES); ?>"
                    >
                </div>
                <div class="col-md-6">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-search"></i> Cari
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
                        <th width="100">Jenis Kelamin</th>
                        <th width="100">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($siswaList)) :
                        ?>
                        <?php
                        $offset = ($page - 1) * $perPage + 1;
                        foreach ($siswaList as $index => $siswa) :
                            ?>
                            <tr>
                                <td><?php echo $offset + $index; ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($siswa['nis'] ?? '-'); ?></strong>
                                </td>
                                <td>
                                    <?php echo htmlspecialchars($siswa['nama_lengkap'] ?? $siswa['nama'] ?? 'N/A'); ?>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark">
                                        <?php echo htmlspecialchars($siswa['jenis_kelamin'] ?? '-'); ?>
                                    </span>
                                </td>
                                <td>
                                    <a 
                                        href="<?php echo url('/wali-kelas/siswa/' . (int)$siswa['id']); ?>" 
                                        class="btn btn-sm btn-primary"
                                        title="Lihat Detail"
                                    >
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php
                        endforeach; ?>
                        <?php
                    else :
                        ?>
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">
                                <i class="fas fa-inbox"></i> Tidak ada siswa
                            </td>
                        </tr>
                        <?php
                    endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($totalSiswa > $perPage) :
            ?>
            <div class="card-footer d-flex justify-content-between align-items-center">
                <span class="text-muted small">
                    Total: <?php echo (int)$totalSiswa; ?> siswa
                </span>
                
                <nav aria-label="Page navigation">
                    <ul class="pagination mb-0">
                        <?php
                        $maxPage = (int)ceil($totalSiswa / $perPage);
                        $searchQueryString = $searchQuery !== '' ? '&cari=' . urlencode($searchQuery) : '';
                        ?>
                        
                        <!-- Previous -->
                        <?php if ($page > 1) :
                            ?>
                            <li class="page-item">
                                <a class="page-link" href="<?php echo url('/wali-kelas/siswa?page=' . ($page - 1) . $searchQueryString); ?>">
                                    &laquo; Sebelumnya
                                </a>
                            </li>
                            <?php
                        else :
                            ?>
                            <li class="page-item disabled">
                                <span class="page-link">&laquo; Sebelumnya</span>
                            </li>
                            <?php
                        endif; ?>

                        <!-- Page Numbers -->
                        <?php
                        $startPage = max(1, $page - 2);
                        $endPage = min($maxPage, $page + 2);

                        if ($startPage > 1) :
                            ?>
                            <li class="page-item">
                                <a class="page-link" href="<?php echo url('/wali-kelas/siswa?page=1' . $searchQueryString); ?>">1</a>
                            </li>
                            <?php if ($startPage > 2) :
                                ?>
                                <li class="page-item disabled">
                                    <span class="page-link">...</span>
                                </li>
                                <?php
                            endif;
                        endif;

                        for ($i = $startPage; $i <= $endPage; $i++) :
                            if ($i === $page) :
                                ?>
                                <li class="page-item active">
                                    <span class="page-link"><?php echo $i; ?></span>
                                </li>
                                <?php
                            else :
                                ?>
                                <li class="page-item">
                                    <a class="page-link" href="<?php echo url('/wali-kelas/siswa?page=' . $i . $searchQueryString); ?>">
                                        <?php echo $i; ?>
                                    </a>
                                </li>
                                <?php
                            endif;
                        endfor;

                        if ($endPage < $maxPage) :
                            ?>
                            <?php if ($endPage < $maxPage - 1) :
                                ?>
                                <li class="page-item disabled">
                                    <span class="page-link">...</span>
                                </li>
                                <?php
                            endif; ?>
                            <li class="page-item">
                                <a class="page-link" href="<?php echo url('/wali-kelas/siswa?page=' . $maxPage . $searchQueryString); ?>">
                                    <?php echo $maxPage; ?>
                                </a>
                            </li>
                            <?php
                        endif; ?>

                        <!-- Next -->
                        <?php if ($page < $maxPage) :
                            ?>
                            <li class="page-item">
                                <a class="page-link" href="<?php echo url('/wali-kelas/siswa?page=' . ($page + 1) . $searchQueryString); ?>">
                                    Berikutnya &raquo;
                                </a>
                            </li>
                            <?php
                        else :
                            ?>
                            <li class="page-item disabled">
                                <span class="page-link">Berikutnya &raquo;</span>
                            </li>
                            <?php
                        endif; ?>
                    </ul>
                </nav>
            </div>
            <?php
        endif; ?>
    </div>
</div>

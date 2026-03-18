<?php

/**
 * app/Views/gudang/tabel.php — List Data Terhapus Per Tabel
 */

?>

<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col-md-8">
            <h1 class="h3 mb-0">🗑️ Gudang — <?= htmlspecialchars(ucfirst($tabel)) ?></h1>
        </div>
        <div class="col-md-4 text-end">
            <a href="<?= url('/gudang') ?>" class="btn btn-secondary btn-sm">
                ← Kembali ke Gudang
            </a>
        </div>
    </div>

    <!-- Filter Form -->
    <div class="card mb-4">
        <div class="card-header bg-light">
            <h6 class="mb-0">🔍 Filter Data Terhapus — <?= htmlspecialchars(ucfirst($tabel)) ?></h6>
        </div>
        <div class="card-body">
            <form method="GET" action="<?= url('/gudang/' . $tabel) ?>" class="row g-3">
                <!-- Dari Tanggal -->
                <div class="col-md-3">
                    <label class="form-label">Dari Tanggal</label>
                    <input type="date" name="date_from" class="form-control" 
                           value="<?= htmlspecialchars($filters['dateFrom']) ?>">
                </div>

                <!-- Sampai Tanggal -->
                <div class="col-md-3">
                    <label class="form-label">Sampai Tanggal</label>
                    <input type="date" name="date_to" class="form-control" 
                           value="<?= htmlspecialchars($filters['dateTo']) ?>">
                </div>

                <!-- Search -->
                <div class="col-md-4">
                    <label class="form-label">Cari Nama/ID</label>
                    <input type="text" name="search" class="form-control" placeholder="Cari..."
                           value="<?= htmlspecialchars($filters['search']) ?>">
                </div>

                <!-- Button -->
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-search"></i> Filter
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Info -->
    <div class="alert alert-warning mb-3">
        <strong>Total Data Terhapus:</strong> <?= number_format($total) ?> item
        <?php if ($total > 0) :
            ?>
            | <strong>Halaman:</strong> <?= $page ?> dari <?= $total_pages ?>
            <?php
        endif; ?>
    </div>

    <!-- Data Table -->
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover table-sm mb-0">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Tabel</th>
                        <th>Dihapus Tanggal</th>
                        <th>Oleh User</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($items)) :
                        ?>
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">
                                ✨ Tidak ada data terhapus di tabel ini.
                            </td>
                        </tr>
                        <?php
                    else :
                        ?>
                        <?php foreach ($items as $item) :
                            ?>
                            <tr>
                                <td class="text-muted text-center">
                                    <?= $item['id'] ?>
                                </td>
                                <td>
                                    <strong><?= htmlspecialchars($this->getItemName($item, $tabel)) ?></strong>
                                </td>
                                <td>
                                    <small class="text-muted">
                                        <?= date('d/m/Y H:i', strtotime($item['deleted_at'])) ?>
                                    </small>
                                </td>
                                <td>
                                    <small class="text-muted">
                                        <?= htmlspecialchars($item['deleted_by_name'] ?? 'Unknown') ?>
                                    </small>
                                </td>
                                <td class="text-center">
                                    <a href="<?= url('/gudang/' . $tabel . '/' . $item['id']) ?>" 
                                       class="btn btn-sm btn-outline-info" title="Detail">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <form method="POST" action="<?= url('/gudang/' . $tabel . '/' . $item['id'] . '/restore') ?>" 
                                          style="display:inline;" onsubmit="return confirm('Restore data ini?');">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-success">
                                            ♻️
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            <?php
                        endforeach; ?>
                        <?php
                    endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Pagination -->
    <?php if ($total_pages > 1) :
        ?>
        <nav class="mt-4">
            <ul class="pagination justify-content-center">
                <?php
                $start = max(1, $page - 2);
                $end = min($total_pages, $page + 2);
                if ($page > 1) :
                    echo '<li class="page-item"><a class="page-link" href="' . url('/gudang/' . $tabel) . '?' . http_build_query(array_merge($filters, ['page' => $page - 1])) . '">← Previous</a></li>';
                endif;

                for ($i = $start; $i <= $end; $i++) :
                    $activeClass = $i === $page ? 'active' : '';
                    echo '<li class="page-item ' . $activeClass . '"><a class="page-link" href="' . url('/gudang/' . $tabel) . '?' . http_build_query(array_merge($filters, ['page' => $i])) . '">' . $i . '</a></li>';
                endfor;
                if ($page < $total_pages) :
                    echo '<li class="page-item"><a class="page-link" href="' . url('/gudang/' . $tabel) . '?' . http_build_query(array_merge($filters, ['page' => $page + 1])) . '">Next →</a></li>';
                endif;
                ?>
            </ul>
        </nav>
        <?php
    endif; ?>

</div>

<?php
function getItemName($item, $tabel)
{

    $nameFields = ['nama_lengkap', 'nama_kelas', 'nama_mapel', 'nama_spp', 'judul', 'email'];
    foreach ($nameFields as $field) {
        if (isset($item[$field]) && !empty($item[$field])) {
            return htmlspecialchars($item[$field]);
        }
    }
    return 'Data ID ' . $item['id'];
}
?>

<?php

/**
 * app/Views/gudang/index.php — List Data Terhapus Semua Tabel
 */

?>

<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col-md-8">
            <h1 class="h3 mb-0">🗑️ Gudang — Recycle Bin</h1>
            <p class="text-muted small">Lihat dan restore data yang sudah dihapus</p>
        </div>
        <div class="col-md-4 text-end">
            <a href="<?= url('/dashboard') ?>" class="btn btn-secondary btn-sm">
                ← Kembali ke Dashboard
            </a>
        </div>
    </div>

    <!-- Filter Form -->
    <div class="card mb-4">
        <div class="card-header bg-light">
            <h6 class="mb-0">🔍 Filter Data Terhapus</h6>
        </div>
        <div class="card-body">
            <form method="GET" action="<?= url('/gudang') ?>" class="row g-3">
                <!-- Tabel -->
                <div class="col-md-2">
                    <label class="form-label">Tabel</label>
                    <select name="tabel" class="form-select">
                        <option value="">— Semua Tabel —</option>
                        <?php foreach ($tabel_list as $t) :
                            ?>
                            <option value="<?= htmlspecialchars($t) ?>" <?= $filters['tabel'] === $t ? 'selected' : '' ?>>
                                <?= htmlspecialchars($t) ?>
                            </option>
                            <?php
                        endforeach; ?>
                    </select>
                </div>

                <!-- Dari Tanggal -->
                <div class="col-md-2">
                    <label class="form-label">Dari Tanggal</label>
                    <input type="date" name="date_from" class="form-control" 
                           value="<?= htmlspecialchars($filters['dateFrom']) ?>">
                </div>

                <!-- Sampai Tanggal -->
                <div class="col-md-2">
                    <label class="form-label">Sampai Tanggal</label>
                    <input type="date" name="date_to" class="form-control" 
                           value="<?= htmlspecialchars($filters['dateTo']) ?>">
                </div>

                <!-- Search -->
                <div class="col-md-4">
                    <label class="form-label">Cari Nama/ID</label>
                    <input type="text" name="search" class="form-control" placeholder="Nama, NISN, email, dsb"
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
        <i class="bi bi-exclamation-triangle"></i>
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
                        <th>Tabel</th>
                        <th>ID</th>
                        <th>User</th>
                        <th>Dihapus Tanggal</th>
                        <th>Oleh User</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($items)) :
                        ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">
                                ✨ Tidak ada data terhapus. Gudang kosong!
                            </td>
                        </tr>
                        <?php
                    else :
                        ?>
                        <?php foreach ($items as $item) :
                            ?>
                            <tr>
                                <td>
                                    <span class="badge bg-secondary"><?= htmlspecialchars($item['tabel']) ?></span>
                                </td>
                                <td class="text-muted text-center">
                                    <?= $item['id'] ?>
                                </td>
                                <td>
                                    <strong><?= htmlspecialchars($this->getItemName($item, $item['tabel'])) ?></strong>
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
                                    <a href="<?= url('/gudang/' . $item['tabel'] . '/' . $item['id']) ?>" 
                                       class="btn btn-sm btn-outline-info" title="Detail">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <form method="POST" action="<?= url('/gudang/' . $item['tabel'] . '/' . $item['id'] . '/restore') ?>" 
                                          style="display:inline;" onsubmit="return confirm('Restore data ini?');">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-success" title="Restore">
                                            ♻️ Restore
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
// Previous
                if ($page > 1) :
                    echo '<li class="page-item">';
                    echo '<a class="page-link" href="' . url('/gudang') . '?' . http_build_query(array_merge($filters, ['page' => $page - 1])) . '">← Previous</a>';
                    echo '</li>';
                endif;

                // Pages
                for ($i = $start; $i <= $end; $i++) :
                    $activeClass = $i === $page ? 'active' : '';
                    echo '<li class="page-item ' . $activeClass . '">';
                    echo '<a class="page-link" href="' . url('/gudang') . '?' . http_build_query(array_merge($filters, ['page' => $i])) . '">' . $i . '</a>';
                    echo '</li>';
                endfor;
// Next
                if ($page < $total_pages) :
                    echo '<li class="page-item">';
                    echo '<a class="page-link" href="' . url('/gudang') . '?' . http_build_query(array_merge($filters, ['page' => $page + 1])) . '">Next →</a>';
                    echo '</li>';
                endif;
                ?>
            </ul>
        </nav>
        <?php
    endif; ?>

</div>

<?php
/**
 * Helper function untuk ambil item name
*/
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

<?php

/**
 * app/Views/activity-log/index.php — List Activity Log dengan Filter
 */

?>

<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col-md-6">
            <h1 class="h3 mb-0">📋 Activity Log — Audit Trail</h1>
        </div>
        <div class="col-md-6 text-end">
            <a href="<?= url('/activity-log/stats') ?>" class="btn btn-info btn-sm">
                <i class="bi bi-graph-up"></i> Statistics
            </a>
            <a href="<?= url('/activity-log/export') . '?' . http_build_query($filters) ?>" class="btn btn-success btn-sm">
                <i class="bi bi-download"></i> Export CSV
            </a>
        </div>
    </div>

    <!-- Filter Form -->
    <div class="card mb-4">
        <div class="card-header bg-light">
            <h6 class="mb-0">🔍 Filter & Search</h6>
        </div>
        <div class="card-body">
            <form method="GET" action="<?= url('/activity-log') ?>" class="row g-3">
                <!-- Aksi -->
                <div class="col-md-2">
                    <label class="form-label">Aksi</label>
                    <select name="aksi" class="form-select">
                        <option value="">— Semua —</option>
                        <?php foreach ($aksiList as $a) :
                            ?>
                            <option value="<?= htmlspecialchars($a) ?>" <?= $filters['aksi'] === $a ? 'selected' : '' ?>>
                                <?= htmlspecialchars($a) ?>
                            </option>
                            <?php
                        endforeach; ?>
                    </select>
                </div>

                <!-- Modul -->
                <div class="col-md-2">
                    <label class="form-label">Modul</label>
                    <select name="modul" class="form-select">
                        <option value="">— Semua —</option>
                        <?php foreach ($modulList as $m) :
                            ?>
                            <option value="<?= htmlspecialchars($m) ?>" <?= $filters['modul'] === $m ? 'selected' : '' ?>>
                                <?= htmlspecialchars($m) ?>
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
                <div class="col-md-2">
                    <label class="form-label">Search</label>
                    <input type="text" name="search" class="form-control" placeholder="Keterangan / ID"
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
    <div class="alert alert-info mb-3">
        <strong>Total:</strong> <?= number_format($total) ?> aktivitas
        <?php if ($total > 0) :
            ?>
            | <strong>Halaman:</strong> <?= $page ?> dari <?= $total_pages ?>
            <?php
        endif; ?>
    </div>

    <!-- Activity Log Table -->
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover table-sm mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 60px;">ID</th>
                        <th>User</th>
                        <th style="width: 80px;">Aksi</th>
                        <th style="width: 100px;">Modul</th>
                        <th style="width: 80px;">Record</th>
                        <th>Keterangan</th>
                        <th style="width: 140px;">Waktu</th>
                        <th style="width: 60px;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($logs)) :
                        ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">
                                Tidak ada aktivitas yang ditemukan.
                            </td>
                        </tr>
                        <?php
                    else :
                        ?>
                        <?php foreach ($logs as $log) :
                            ?>
                            <tr>
                                <td class="text-muted"><?= $log['id'] ?></td>
                                <td>
                                    <small>
                                        <strong><?= htmlspecialchars($log['user_name'] ?? 'System') ?></strong><br>
                                        <span class="text-muted"><?= htmlspecialchars($log['user_email'] ?? '-') ?></span>
                                    </small>
                                </td>
                                <td>
                                    <?= $this->getAksiBadge($log['aksi']) ?>
                                </td>
                                <td>
                                    <span class="badge bg-secondary"><?= htmlspecialchars($log['modul']) ?></span>
                                </td>
                                <td class="text-muted text-center">
                                    <?= $log['record_id'] ?? '-' ?>
                                </td>
                                <td>
                                    <small><?= htmlspecialchars($log['keterangan'] ?? '-') ?></small>
                                </td>
                                <td>
                                    <small class="text-muted">
                                        <?= date('d/m/Y H:i', strtotime($log['created_at'])) ?>
                                    </small>
                                </td>
                                <td class="text-center">
                                    <a href="<?= url('/activity-log/' . $log['id']) ?>" class="btn btn-sm btn-outline-primary"
                                       title="Detail">
                                        <i class="bi bi-eye"></i>
                                    </a>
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
                    echo '<a class="page-link" href="' . url('/activity-log') . '?' . http_build_query(array_merge($filters, ['page' => $page - 1])) . '">← Previous</a>';
                    echo '</li>';
                endif;

                // Pages
                for ($i = $start; $i <= $end; $i++) :
                    $activeClass = $i === $page ? 'active' : '';
                    echo '<li class="page-item ' . $activeClass . '">';
                    echo '<a class="page-link" href="' . url('/activity-log') . '?' . http_build_query(array_merge($filters, ['page' => $i])) . '">' . $i . '</a>';
                    echo '</li>';
                endfor;
// Next
                if ($page < $total_pages) :
                    echo '<li class="page-item">';
                    echo '<a class="page-link" href="' . url('/activity-log') . '?' . http_build_query(array_merge($filters, ['page' => $page + 1])) . '">Next →</a>';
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
 * Helper function untuk badge aksi
*/
function getAksiBadge($aksi)
{

    $colors = [
        'login' => 'success',
        'logout' => 'secondary',
        'create' => 'primary',
        'update' => 'info',
        'soft_delete' => 'danger',
        'restore' => 'warning',
        'export' => 'secondary',
        'purge' => 'dark',
    ];
    $icons = [
        'login' => '🔓',
        'logout' => '🔐',
        'create' => '✨',
        'update' => '🔄',
        'soft_delete' => '🗑️',
        'restore' => '♻️',
        'export' => '📥',
        'purge' => '⚠️',
    ];
    $color = $colors[$aksi] ?? 'secondary';
    $icon = $icons[$aksi] ?? '•';
    return '<span class="badge bg-' . $color . '">' . $icon . ' ' . htmlspecialchars($aksi) . '</span>';
}
?>

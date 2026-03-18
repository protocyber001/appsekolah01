<?php

/**
 * app/Views/activity-log/show.php — Detail Activity Log
 */

?>

<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col-md-8">
            <h1 class="h3 mb-0">📋 Detail Activity Log</h1>
        </div>
        <div class="col-md-4 text-end">
            <a href="<?= url('/activity-log') ?>" class="btn btn-secondary btn-sm">
                ← Back to List
            </a>
        </div>
    </div>

    <!-- Basic Info -->
    <div class="card mb-4">
        <div class="card-header bg-light">
            <h6 class="mb-0">Informasi Aktivitas</h6>
        </div>
        <div class="card-body">
            <div class="row mb-3">
                <div class="col-md-3">
                    <label class="form-label text-muted">ID</label>
                    <p class="h6"><?= $log['id'] ?></p>
                </div>
                <div class="col-md-3">
                    <label class="form-label text-muted">Aksi</label>
                    <p class="h6"><?= htmlspecialchars($log['aksi']) ?></p>
                </div>
                <div class="col-md-3">
                    <label class="form-label text-muted">Modul</label>
                    <p class="h6"><?= htmlspecialchars($log['modul']) ?></p>
                </div>
                <div class="col-md-3">
                    <label class="form-label text-muted">Record ID</label>
                    <p class="h6"><?= $log['record_id'] ?? '-' ?></p>
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-md-4">
                    <label class="form-label text-muted">User</label>
                    <p class="h6">
                        <?= htmlspecialchars($log['user_name'] ?? 'System') ?><br>
                        <small class="text-muted"><?= htmlspecialchars($log['user_email'] ?? '-') ?></small>
                    </p>
                </div>
                <div class="col-md-4">
                    <label class="form-label text-muted">IP Address</label>
                    <p class="h6 text-monospace"><?= htmlspecialchars($log['ip_address'] ?? '-') ?></p>
                </div>
                <div class="col-md-4">
                    <label class="form-label text-muted">Waktu</label>
                    <p class="h6"><?= date('d/m/Y H:i:s', strtotime($log['created_at'])) ?></p>
                </div>
            </div>

            <div class="row">
                <div class="col-md-12">
                    <label class="form-label text-muted">Keterangan</label>
                    <p class="h6"><?= htmlspecialchars($log['keterangan'] ?? '-') ?></p>
                </div>
            </div>

            <div class="row">
                <div class="col-md-12">
                    <label class="form-label text-muted">User Agent</label>
                    <p class="text-monospace small"><?= htmlspecialchars($log['user_agent'] ?? '-') ?></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Data Changes (Before/After) -->
    <?php if (!empty($log['data_lama_arr']) || !empty($log['data_baru_arr'])) :
        ?>
        <div class="row">
            <?php if (!empty($log['data_lama_arr'])) :
                ?>
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header bg-danger bg-opacity-10">
                            <h6 class="mb-0 text-danger">❌ Data Lama (Before)</h6>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-sm table-borderless">
                                    <tbody>
                                        <?php foreach ($log['data_lama_arr'] as $key => $value) :
                                            ?>
                                            <tr>
                                                <td class="text-muted" style="width: 40%;">
                                                    <small><code><?= htmlspecialchars($key) ?></code></small>
                                                </td>
                                                <td>
                                                    <small class="text-danger">
                                                        <?= $this->formatValue($value) ?>
                                                    </small>
                                                </td>
                                            </tr>
                                            <?php
                                        endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                <?php
            endif; ?>

            <?php if (!empty($log['data_baru_arr'])) :
                ?>
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header bg-success bg-opacity-10">
                            <h6 class="mb-0 text-success">✅ Data Baru (After)</h6>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-sm table-borderless">
                                    <tbody>
                                        <?php foreach ($log['data_baru_arr'] as $key => $value) :
                                            ?>
                                            <tr>
                                                <td class="text-muted" style="width: 40%;">
                                                    <small><code><?= htmlspecialchars($key) ?></code></small>
                                                </td>
                                                <td>
                                                    <small class="text-success">
                                                        <?= $this->formatValue($value) ?>
                                                    </small>
                                                </td>
                                            </tr>
                                            <?php
                                        endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                <?php
            endif; ?>
        </div>
        <?php
    else :
        ?>
        <div class="alert alert-info">
            💡 Tidak ada data before/after untuk aktivitas ini.
        </div>
        <?php
    endif; ?>
</div>

<?php
/**
 * Helper function untuk format value display
*/
function formatValue($value)
{

    if (is_null($value)) {
        return '<em class="text-muted">NULL</em>';
    } elseif (is_bool($value)) {
        return $value ? '<span class="badge bg-success">TRUE</span>' : '<span class="badge bg-secondary">FALSE</span>';
    } elseif (is_array($value) || is_object($value)) {
        return '<pre class="small" style="max-height: 200px; overflow-y: auto;">' . htmlspecialchars(json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) . '</pre>';
    } else {
        $str = htmlspecialchars($value);
        if (strlen($str) > 100) {
            return '<span title="' . htmlspecialchars($value) . '">' . substr($str, 0, 100) . '...</span>';
        }
        return $str;
    }
}
?>

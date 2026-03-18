<?php

/**
 * app/Views/activity-log/stats.php — Activity Statistics Dashboard
 */

?>

<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col-md-8">
            <h1 class="h3 mb-0">📊 Activity Statistics</h1>
        </div>
        <div class="col-md-4 text-end">
            <a href="<?= url('/activity-log') ?>" class="btn btn-secondary btn-sm">
                ← Back to Log
            </a>
        </div>
    </div>

    <!-- Today's Stats -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h4 class="card-title">🔓 Login</h4>
                    <h2 class="text-success"><?= $today_stats['login'] ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h4 class="card-title">✨ Create</h4>
                    <h2 class="text-primary"><?= $today_stats['create'] ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h4 class="card-title">🔄 Update</h4>
                    <h2 class="text-info"><?= $today_stats['update'] ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h4 class="card-title">🗑️ Delete</h4>
                    <h2 class="text-danger"><?= $today_stats['soft_delete'] ?></h2>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Row -->
    <div class="row mb-4">
        <!-- Aksi Stats (7 hari) -->
        <div class="col-md-6">
            <div class="card">
                <div class="card-header bg-light">
                    <h6 class="mb-0">📈 Aktivitas per Aksi (7 hari terakhir)</h6>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Aksi</th>
                                    <th class="text-end">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $total_aksi = array_sum(array_column($aksi_stats, 'total'));
                                foreach ($aksi_stats as $stat) :
                                    $percent = $total_aksi > 0 ? ($stat['total'] / $total_aksi) * 100 : 0;
                                    ?>
                                    <tr>
                                        <td><?= htmlspecialchars($stat['aksi']) ?></td>
                                        <td class="text-end">
                                            <div class="progress" style="height: 20px;">
                                                <div class="progress-bar" style="width: <?= $percent ?>%">
                                                    <?= $stat['total'] ?>
                                                </div>
                                            </div>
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

        <!-- Modul Stats (30 hari) -->
        <div class="col-md-6">
            <div class="card">
                <div class="card-header bg-light">
                    <h6 class="mb-0">📊 Aktivitas per Modul (30 hari terakhir)</h6>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Modul</th>
                                    <th class="text-end">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $total_modul = array_sum(array_column($modul_stats, 'total'));
                                foreach ($modul_stats as $stat) :
                                    $percent = $total_modul > 0 ? ($stat['total'] / $total_modul) * 100 : 0;
                                    ?>
                                    <tr>
                                        <td><?= htmlspecialchars($stat['modul']) ?></td>
                                        <td class="text-end">
                                            <div class="progress" style="height: 20px;">
                                                <div class="progress-bar bg-info" style="width: <?= $percent ?>%">
                                                    <?= $stat['total'] ?>
                                                </div>
                                            </div>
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
    </div>

    <!-- Top Users -->
    <div class="card mb-4">
        <div class="card-header bg-light">
            <h6 class="mb-0">👥 Top 10 User Paling Aktif (30 hari terakhir)</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover table-sm">
                    <thead>
                        <tr>
                            <th style="width: 50px;">Rank</th>
                            <th>User</th>
                            <th>Email</th>
                            <th class="text-end" style="width: 100px;">Aktivitas</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        foreach ($top_users as $idx => $user) :
                            $total_top = array_sum(array_column($top_users, 'total'));
                            $percent = $total_top > 0 ? ($user['total'] / $total_top) * 100 : 0;
                            ?>
                            <tr>
                                <td>
                                    <strong class="badge bg-primary"><?= $idx + 1 ?></strong>
                                </td>
                                <td>
                                    <strong><?= htmlspecialchars($user['nama_lengkap'] ?? 'Unknown') ?></strong>
                                </td>
                                <td>
                                    <small class="text-muted"><?= htmlspecialchars($user['email'] ?? '-') ?></small>
                                </td>
                                <td class="text-end">
                                    <div class="progress" style="height: 20px; width: 150px; margin-left: auto;">
                                        <div class="progress-bar bg-warning" style="width: <?= $percent ?>%">
                                            <?= $user['total'] ?>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            <?php
                        endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Timeline (24 jam) -->
    <div class="card">
        <div class="card-header bg-light">
            <h6 class="mb-0">⏰ Timeline Aktivitas (24 jam terakhir per jam)</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-sm">
                    <thead>
                        <tr>
                            <th>Jam</th>
                            <th>Aktivitas</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $max_timeline = max(array_column($timeline, 'total')) ?: 1;
                        foreach ($timeline as $t) :
                            $percent = ($t['total'] / $max_timeline) * 100;
                            ?>
                            <tr>
                                <td style="width: 100px;">
                                    <strong><?= htmlspecialchars($t['jam']) ?></strong>
                                </td>
                                <td>
                                    <div class="progress" style="height: 30px;">
                                        <div class="progress-bar bg-success" style="width: <?= $percent ?>%">
                                            <?= $t['total'] ?>
                                        </div>
                                    </div>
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

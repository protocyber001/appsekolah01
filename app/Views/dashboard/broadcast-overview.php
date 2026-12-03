<!-- Broadcast Monitoring Dashboard -->
<div class="broadcast-dashboard">
    <div class="dashboard-header">
        <h1>📡 Monitoring Broadcast</h1>
        <p>Pantau aktivitas pengumuman dan chat grup</p>
    </div>

    <!-- Summary Cards -->
    <div class="broadcast-cards">
        <div class="card-stat">
            <div class="card-icon" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                <i class="fas fa-bullhorn"></i>
            </div>
            <div class="card-body">
                <h3><?= $summary['total_broadcast'] ?? 0; ?></h3>
                <p>Total Broadcast</p>
                <small class="text-muted"><?= $days; ?> hari terakhir</small>
            </div>
        </div>

        <div class="card-stat">
            <div class="card-icon" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                <i class="fas fa-envelope"></i>
            </div>
            <div class="card-body">
                <h3><?= $summary['pending_emails'] ?? 0; ?></h3>
                <p>Email Pending</p>
                <small class="text-muted">Menunggu pengiriman</small>
            </div>
        </div>

        <div class="card-stat">
            <div class="card-icon" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                <i class="fas fa-comments"></i>
            </div>
            <div class="card-body">
                <h3><?= $summary['group_messages'] ?? 0; ?></h3>
                <p>Pesan Grup</p>
                <small class="text-muted">Chat mata pelajaran</small>
            </div>
        </div>

        <div class="card-stat">
            <div class="card-icon" style="background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);">
                <i class="fas fa-exclamation-circle"></i>
            </div>
            <div class="card-body">
                <h3><?= $summary['failed_delivery'] ?? 0; ?></h3>
                <p>Pengiriman Gagal</p>
                <small class="text-muted">Perlu tindak lanjut</small>
            </div>
        </div>
    </div>

    <!-- Filter & Controls -->
    <div class="broadcast-controls" style="margin-bottom: 2rem;">
        <div class="control-group">
            <label for="daysFilter">Periode:</label>
            <select id="daysFilter" class="form-select" style="width: 150px;">
                <option value="7" <?= $days == 7 ? 'selected' : ''; ?>>7 Hari Terakhir</option>
                <option value="30" <?= $days == 30 ? 'selected' : ''; ?>>30 Hari (Default)</option>
                <option value="90" <?= $days == 90 ? 'selected' : ''; ?>>90 Hari</option>
            </select>
        </div>
        <button class="btn btn-primary" id="refreshBtn" style="margin-left: 1rem;">
            <i class="fas fa-sync-alt"></i> Refresh
        </button>
    </div>

    <!-- Charts Section -->
    <div class="broadcast-charts" style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; margin-bottom: 3rem;">
        <!-- Chart: By Type -->
        <div class="card" style="padding: 1.5rem;">
            <h4 style="margin-bottom: 1rem;">📊 Broadcast by Type</h4>
            <canvas id="chartByType" height="80"></canvas>
        </div>

        <!-- Chart: By Action -->
        <div class="card" style="padding: 1.5rem;">
            <h4 style="margin-bottom: 1rem;">⚡ Aksi Broadcast</h4>
            <canvas id="chartByAction" height="80"></canvas>
        </div>
    </div>

    <!-- Recent Activity Section -->
    <div class="card" style="padding: 1.5rem; margin-bottom: 2rem;">
        <h4 style="margin-bottom: 1.5rem;">📝 Aktivitas Terbaru</h4>

        <?php if (!empty($logs) && count($logs) > 0) : ?>
        <div class="table-responsive">
            <table class="table table-hover" style="margin-bottom: 0;">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>User</th>
                        <th>Tipe</th>
                        <th>Aksi</th>
                        <th>Channel</th>
                        <th>Penerima</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $log) : ?>
                    <tr>
                        <td>
                            <small>
                                <?= htmlspecialchars(date('d/m/Y H:i', strtotime($log['created_at']))); ?>
                            </small>
                        </td>
                        <td><?= htmlspecialchars($log['user_name'] ?? 'System'); ?></td>
                        <td>
                            <span class="badge" style="background: <?= $log['broadcast_type'] === 'pengumuman' ? '#007bff' : '#28a745'; ?>;">
                                <?= $log['broadcast_type'] === 'pengumuman' ? 'Pengumuman' : 'Chat'; ?>
                            </span>
                        </td>
                        <td>
                            <code style="padding: 0.25rem 0.5rem; background: #f5f5f5; border-radius: 3px;">
                                <?= htmlspecialchars($log['action'] ?? '-'); ?>
                            </code>
                        </td>
                        <td>
                            <small><?= htmlspecialchars($log['channel'] ?? '-'); ?></small>
                        </td>
                        <td>
                            <?php if ($log['recipient_count'] > 0) : ?>
                                <span class="badge bg-info"><?= $log['recipient_count']; ?> orang</span>
                            <?php else : ?>
                                <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($log['delivery_status']) : ?>
                                <span class="badge" style="background: <?=
                                    $log['delivery_status'] === 'sent' ? '#28a745'
                                    : ($log['delivery_status'] === 'failed' ? '#dc3545' : '#ffc107');
                                ?>;">
                                    <?= htmlspecialchars($log['delivery_status']); ?>
                                </span>
                            <?php else : ?>
                                <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div style="margin-top: 1rem; text-align: center;">
            <small class="text-muted">Menampilkan <?= count($logs); ?> dari <?= $total_logs ?? 0; ?> total aktivitas</small>
        </div>

        <?php else : ?>
        <div style="text-align: center; padding: 2rem; color: #999;">
            <p>Tidak ada aktivitas broadcast dalam periode ini</p>
        </div>
        <?php endif; ?>
    </div>

    <!-- Statistics Summary -->
    <div class="card" style="padding: 1.5rem;">
        <h4 style="margin-bottom: 1rem;">📈 Ringkasan Statistik</h4>
        <div class="table-responsive">
            <table class="table table-sm" style="margin-bottom: 0;">
                <thead>
                    <tr>
                        <th>Tipe</th>
                        <th>Aksi</th>
                        <th>Jumlah</th>
                        <th>User Unik</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($stats) && count($stats) > 0) : ?>
                        <?php foreach ($stats as $stat) : ?>
                        <tr>
                            <td><?= htmlspecialchars($stat['broadcast_type'] ?? '-'); ?></td>
                            <td><?= htmlspecialchars($stat['action'] ?? '-'); ?></td>
                            <td><strong><?= $stat['count'] ?? 0; ?></strong></td>
                            <td><?= $stat['unique_users'] ?? 0; ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else : ?>
                        <tr>
                            <td colspan="4" style="text-align: center; color: #999;">Tidak ada data statistik</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
.broadcast-dashboard {
    padding: 1rem;
}

.broadcast-cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1.5rem;
    margin-bottom: 3rem;
}

.card-stat {
    display: flex;
    align-items: center;
    gap: 1.5rem;
    padding: 1.5rem;
    background: white;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    transition: transform 0.3s, box-shadow 0.3s;
}

.card-stat:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
}

.card-icon {
    width: 60px;
    height: 60px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 8px;
    color: white;
    font-size: 24px;
}

.card-body h3 {
    margin: 0;
    font-size: 1.8rem;
    font-weight: bold;
    color: #333;
}

.card-body p {
    margin: 0.25rem 0 0 0;
    color: #666;
    font-size: 0.9rem;
}

.broadcast-controls {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 1rem;
    background: #f9f9f9;
    border-radius: 8px;
}

.control-group {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.control-group label {
    margin: 0;
    font-weight: 500;
    font-size: 0.9rem;
}

.form-select {
    padding: 0.5rem 0.75rem;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-size: 0.9rem;
}

.btn {
    padding: 0.5rem 1rem;
    border: none;
    border-radius: 4px;
    cursor: pointer;
    font-size: 0.9rem;
    transition: opacity 0.3s;
}

.btn-primary {
    background: #007bff;
    color: white;
}

.btn-primary:hover {
    opacity: 0.9;
}

.badge {
    display: inline-block;
    padding: 0.25rem 0.75rem;
    border-radius: 20px;
    font-size: 0.75rem;
    font-weight: 500;
    color: white;
}

.bg-info {
    background: #17a2b8 !important;
}

.text-muted {
    color: #6c757d;
}

.table {
    margin-bottom: 1rem;
}

.table th {
    background: #f8f9fa;
    border-bottom: 2px solid #dee2e6;
    font-weight: 600;
    font-size: 0.85rem;
    text-transform: uppercase;
}

.table td {
    vertical-align: middle;
}

.table-responsive {
    overflow-x: auto;
}

code {
    font-family: 'Courier New', monospace;
    color: #d63384;
}
</style>

<script>
// Load charts via AJAX
document.addEventListener('DOMContentLoaded', function() {
    const daysFilter = document.getElementById('daysFilter');
    const refreshBtn = document.getElementById('refreshBtn');

    function loadCharts() {
        const days = daysFilter.value;
        
        fetch(`/api/dashboard/broadcast-stats?days=${days}`)
            .then(res => res.json())
            .then(result => {
                if (result.success) {
                    renderCharts(result.data);
                }
            })
            .catch(err => console.error('Error loading chart data:', err));
    }

    function renderCharts(data) {
        const ctx1 = document.getElementById('chartByType');
        const ctx2 = document.getElementById('chartByAction');

        if (ctx1 && data.by_type) {
            // Chart by type
            const typeLabels = Object.keys(data.by_type);
            const typeData = Object.values(data.by_type);

            if (window.chartByType) window.chartByType.destroy();
            window.chartByType = new Chart(ctx1, {
                type: 'doughnut',
                data: {
                    labels: typeLabels,
                    datasets: [{
                        data: typeData,
                        backgroundColor: ['#667eea', '#f093fb', '#4facfe', '#fa709a', '#43e97b']
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: { position: 'bottom' }
                    }
                }
            });
        }

        if (ctx2 && data.by_action) {
            // Chart by action
            const actionLabels = Object.keys(data.by_action);
            const actionData = Object.values(data.by_action);

            if (window.chartByAction) window.chartByAction.destroy();
            window.chartByAction = new Chart(ctx2, {
                type: 'bar',
                data: {
                    labels: actionLabels,
                    datasets: [{
                        label: 'Jumlah Aksi',
                        data: actionData,
                        backgroundColor: '#007bff'
                    }]
                },
                options: {
                    responsive: true,
                    indexAxis: 'y',
                    plugins: {
                        legend: { display: false }
                    }
                }
            });
        }
    }

    // Event listeners
    daysFilter.addEventListener('change', loadCharts);
    refreshBtn.addEventListener('click', loadCharts);

    // Load initial data
    loadCharts();
});
</script>

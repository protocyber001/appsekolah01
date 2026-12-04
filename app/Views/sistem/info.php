<?php
/**
 * View: Informasi Sistem — konfigurasi server & struktur web (Admin)
 * Path: app/Views/sistem/info.php
 */
?>

<div class="container-fluid mt-4">
    <div class="row mb-4">
        <div class="col-12">
            <h3 class="page-title">
                <i class="fas fa-server"></i> Informasi Sistem
            </h3>
            <p class="text-muted small mb-0">
                Ringkasan konfigurasi server, database, storage, struktur direktori, dan routing
                aplikasi. Halaman ini read-only dan tidak menampilkan credential apa pun.
            </p>
        </div>
    </div>

    <!-- Rilis Server -->
    <div class="row mb-3">
        <div class="col-12">
            <div class="card border-primary">
                <div class="card-header bg-white">
                    <strong><i class="fas fa-code-branch me-1"></i> Rilis Server</strong>
                </div>
                <div class="card-body p-0">
                    <table class="table table-sm mb-0 small">
                        <tbody>
                            <?php foreach ($releases as $label => $value): ?>
                                <tr>
                                    <th width="22%" class="text-muted fw-normal"><?= htmlspecialchars($label); ?></th>
                                    <td class="text-break"><code><?= htmlspecialchars($value); ?></code></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Konfigurasi Aplikasi -->
        <div class="col-lg-6">
            <div class="card mb-3">
                <div class="card-header bg-white">
                    <strong><i class="fas fa-school me-1"></i> Konfigurasi Aplikasi</strong>
                </div>
                <div class="card-body p-0">
                    <table class="table table-sm mb-0 small">
                        <tbody>
                            <?php foreach ($app as $label => $value): ?>
                                <tr>
                                    <th width="38%" class="text-muted fw-normal"><?= htmlspecialchars($label); ?></th>
                                    <td class="text-break"><code><?= htmlspecialchars($value); ?></code></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Database -->
            <div class="card mb-3">
                <div class="card-header bg-white">
                    <strong><i class="fas fa-database me-1"></i> Database</strong>
                </div>
                <div class="card-body p-0">
                    <table class="table table-sm mb-0 small">
                        <tbody>
                            <?php foreach ($database as $label => $value): ?>
                                <tr>
                                    <th width="38%" class="text-muted fw-normal"><?= htmlspecialchars($label); ?></th>
                                    <td><code><?= htmlspecialchars(is_string($value) ? $value : (string) $value); ?></code></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Storage -->
            <div class="card mb-3">
                <div class="card-header bg-white">
                    <strong><i class="fas fa-hard-drive me-1"></i> Storage &amp; Disk</strong>
                </div>
                <div class="card-body p-0">
                    <table class="table table-sm mb-0 small">
                        <tbody>
                            <?php foreach ($storage as $label => $value): ?>
                                <tr>
                                    <th width="38%" class="text-muted fw-normal"><?= htmlspecialchars($label); ?></th>
                                    <td><code><?= htmlspecialchars($value); ?></code></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- PHP -->
        <div class="col-lg-6">
            <div class="card mb-3">
                <div class="card-header bg-white">
                    <strong><i class="fab fa-php me-1"></i> PHP</strong>
                </div>
                <div class="card-body p-0">
                    <table class="table table-sm mb-0 small">
                        <tbody>
                            <?php foreach ($php as $label => $value): ?>
                                <?php if ($label === 'extensions'): ?>
                                    <?php continue; ?>
                                <?php endif; ?>
                                <tr>
                                    <th width="38%" class="text-muted fw-normal"><?= htmlspecialchars($label); ?></th>
                                    <td class="text-break"><code><?= htmlspecialchars(is_string($value) ? $value : (string) $value); ?></code></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Ekstensi PHP -->
            <div class="card mb-3">
                <div class="card-header bg-white">
                    <strong><i class="fas fa-puzzle-piece me-1"></i> Ekstensi PHP</strong>
                </div>
                <div class="card-body">
                    <?php foreach (($php['extensions'] ?? []) as $ext => $loaded): ?>
                        <span class="badge <?= $loaded ? 'bg-success' : 'bg-danger'; ?> me-1 mb-1">
                            <?= $loaded ? '<i class="fas fa-check me-1"></i>' : '<i class="fas fa-xmark me-1"></i>'; ?><?= htmlspecialchars($ext); ?>
                        </span>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Routing -->
            <div class="card mb-3">
                <div class="card-header bg-white">
                    <strong><i class="fas fa-route me-1"></i> Routing</strong>
                </div>
                <div class="card-body">
                    <p class="small mb-2">
                        Total <strong><?= (int) ($routes['total'] ?? 0); ?></strong> route terdaftar.
                    </p>
                    <p class="small mb-2">
                        <?php foreach (($routes['per_method'] ?? []) as $method => $count): ?>
                            <span class="badge bg-light text-dark border me-1">
                                <?= htmlspecialchars($method); ?>: <?= (int) $count; ?>
                            </span>
                        <?php endforeach; ?>
                    </p>
                    <p class="small text-muted mb-1">Controller terdaftar
                        (<?= count(($routes['controllers'] ?? [])); ?>):</p>
                    <p class="small mb-0">
                        <?php foreach (($routes['controllers'] ?? []) as $controller): ?>
                            <span class="badge bg-light text-dark border me-1 mb-1"><?= htmlspecialchars($controller); ?></span>
                        <?php endforeach; ?>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Pohon Direktori -->
    <div class="row">
        <div class="col-12">
            <div class="card mb-3">
                <div class="card-header bg-white">
                    <strong><i class="fas fa-folder-tree me-1"></i> Pohon Direktori Aplikasi</strong>
                    <span class="text-muted small ms-2">(maks. 3 level; .git/vendor/node_modules dan isi storage/logs/backup dilewati)</span>
                </div>
                <div class="card-body">
                    <pre style="font-size:12px;line-height:1.5;margin-bottom:0;"><?= htmlspecialchars($tree); ?></pre>
                </div>
            </div>
        </div>
    </div>

    <!-- Struktur Direktori -->
    <div class="row">
        <div class="col-12">
            <div class="card mb-3">
                <div class="card-header bg-white">
                    <strong><i class="fas fa-folder-tree me-1"></i> Struktur Direktori Utama</strong>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-sm mb-0 small">
                            <thead class="table-light">
                                <tr>
                                    <th>Direktori (relatif ke ROOT_PATH)</th>
                                    <th width="14%">Status</th>
                                    <th width="14%">Jumlah File</th>
                                    <th width="14%">Ukuran</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($structure as $row): ?>
                                    <tr>
                                        <td><code><?= htmlspecialchars($row['path']); ?></code></td>
                                        <td>
                                            <?php if (!empty($row['exists'])): ?>
                                                <span class="badge bg-success">ada</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">tidak ada</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= number_format((float) ($row['files'] ?? 0), 0, ',', '.'); ?></td>
                                        <td><?= htmlspecialchars($row['size']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
/**
 * Google Classroom Settings and Integration Page
 * app/Views/google-classroom/settings.php
 */
?>

<!-- Google Classroom Settings Container -->
<div id="gc-app" 
     data-is-enabled="<?= $is_enabled ? '1' : '0'; ?>"
     data-mapped-kelas-ids="<?= htmlspecialchars(json_encode(array_column($mappings ?? [], 'kelas_id')), ENT_QUOTES); ?>"
     data-mapped-gc-ids="<?= htmlspecialchars(json_encode(array_column($mappings ?? [], 'google_classroom_id')), ENT_QUOTES); ?>"
     class="container mt-4">

    <!-- Header -->
    <div class="row mb-4">
        <div class="col-md-8">
            <h1>
                <i class="fas fa-graduation-cap"></i> 
                Google Classroom Integration
            </h1>
            <p class="text-muted">Sinkronisasi kelas, siswa, dan nilai dengan Google Classroom</p>
        </div>
        <div class="col-md-4 text-right">
            <span class="badge" id="status-badge">
                <?= $is_enabled ? '<i class="fas fa-check-circle"></i> Aktif' : '<i class="fas fa-times-circle"></i> Nonaktif'; ?>
            </span>
        </div>
    </div>

    <!-- Alert Messages -->
    <div id="alert-container"></div>

    <?php if ($reauth_needed ?? false): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle"></i>
        <strong>Otorisasi berhasil!</strong> Token baru sudah disimpan. Silakan coba lagi.
        <button type="button" class="close" data-dismiss="alert">&times;</button>
    </div>
    <?php elseif ($is_enabled && ($auth_url ?? '')): ?>
    <div class="alert alert-warning alert-dismissible fade show" id="reauth-banner" role="alert" style="display:none">
        <i class="fas fa-exclamation-triangle"></i>
        <strong>Izin Google Classroom perlu diperbarui.</strong>
        Token saat ini tidak memiliki izin untuk membuat kelas.
        <a href="<?= htmlspecialchars($auth_url); ?>" class="btn btn-sm btn-warning ml-2">
            <i class="fas fa-key"></i> Otorisasi Ulang Sekarang
        </a>
        <button type="button" class="close" data-dismiss="alert">&times;</button>
    </div>
    <?php endif; ?>

    <!-- Tab Navigation -->
    <ul class="nav nav-tabs mb-4" role="tablist">
        <li class="nav-item">
            <a class="nav-link active" data-bs-toggle="tab" data-toggle="tab" data-bs-target="#setup-tab" href="#setup-tab">
                <i class="fas fa-cog"></i> Setup
            </a>
        </li>
        <li class="nav-item" id="mapping-tab-menu" style="<?= !$is_enabled ? 'display:none' : ''; ?>">
            <a class="nav-link" data-bs-toggle="tab" data-toggle="tab" data-bs-target="#mapping-tab" href="#mapping-tab">
                <i class="fas fa-link"></i> Pemetaan Kelas
            </a>
        </li>
        <li class="nav-item" id="sync-tab-menu" style="<?= !$is_enabled ? 'display:none' : ''; ?>">
            <a class="nav-link" data-bs-toggle="tab" data-toggle="tab" data-bs-target="#sync-tab" href="#sync-tab">
                <i class="fas fa-sync"></i> Sinkronisasi Data
            </a>
        </li>
        <li class="nav-item" id="logs-tab-menu" style="<?= !$is_enabled ? 'display:none' : ''; ?>">
            <a class="nav-link" data-bs-toggle="tab" data-toggle="tab" data-bs-target="#logs-tab" href="#logs-tab">
                <i class="fas fa-history"></i> Riwayat
            </a>
        </li>
    </ul>

    <!-- Tab Content -->
    <div class="tab-content">

        <!-- Setup Tab -->
        <div id="setup-tab" class="tab-pane fade show active">
            <div class="card">
                <div class="card-header">
                    <h5>Konfigurasi Google OAuth 2.0</h5>
                </div>
                <div class="card-body">
                    <?php if (!$is_enabled): ?>
                        <div class="alert alert-warning">
                            <strong>⚠️ Belum dikonfigurasi</strong><br>
                            Google Classroom belum diintegrasikan. Ikuti langkah berikut untuk mengaktifkan:
                        </div>

                        <h6 class="mt-4">Langkah 1: Buat Project di Google Cloud Console</h6>
                        <ol>
                            <li>Buka <a href="https://console.cloud.google.com" target="_blank">Google Cloud Console</a></li>
                            <li>Buat project baru: <strong>Nama Sekolah - Classroom Integration</strong></li>
                            <li>Di sidebar, cari <strong>APIs & Services</strong></li>
                            <li>Klik <strong>Enable APIs and Services</strong></li>
                            <li>Cari dan aktifkan: <strong>Google Classroom API</strong></li>
                        </ol>

                        <h6 class="mt-4">Langkah 2: Buat OAuth 2.0 Credentials</h6>
                        <ol>
                            <li>Di <strong>APIs & Services</strong>, pilih <strong>Credentials</strong></li>
                            <li>Klik <strong>Create Credentials</strong> → <strong>OAuth 2.0 Client ID</strong></li>
                            <li>Pilih <strong>Web Application</strong></li>
                            <li>Di <strong>Authorized redirect URIs</strong>, tambahkan:
                                <code style="display:block; padding:10px; background:#f5f5f5; margin:10px 0;">
                                    <?= htmlspecialchars(url('/admin/google-classroom/callback')); ?>
                                </code>
                            </li>
                            <li>Klik <strong>Create</strong> dan copy <strong>Client ID</strong> dan <strong>Client Secret</strong></li>
                        </ol>

                        <h6 class="mt-4">Langkah 3: Masukkan Kredensial</h6>
                        <form id="setup-form">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? ''); ?>">

                            <div class="form-group">
                                <label for="client_id"><strong>Client ID</strong></label>
                                <input type="text" class="form-control form-control-lg" id="client_id" name="client_id" 
                                       placeholder="Paste Client ID dari Google Cloud Console" required>
                                <small class="form-text text-muted">
                                    Format: xxx.apps.googleusercontent.com
                                </small>
                            </div>

                            <div class="form-group">
                                <label for="client_secret"><strong>Client Secret</strong></label>
                                <input type="password" class="form-control form-control-lg" id="client_secret" name="client_secret" 
                                       placeholder="Paste Client Secret dari Google Cloud Console" required>
                            </div>

                            <div class="alert alert-info">
                                <strong>💡 Catatan Keamanan</strong><br>
                                Client Secret tidak akan pernah ditampilkan lagi. Simpan dengan aman.
                            </div>

                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="fas fa-save"></i> Simpan dan Lanjutkan ke Login Google
                            </button>
                        </form>

                    <?php else: ?>
                        <div class="alert alert-success">
                            <strong>✅ Google Classroom sudah diintegrasikan</strong><br>
                            Sistem dapat mengakses Google Classroom API
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <h6>Status Koneksi</h6>
                                <table class="table table-sm">
                                    <tr>
                                        <td><strong>Status:</strong></td>
                                        <td>
                                            <span class="badge badge-success">Terhubung</span>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td><strong>Terakhir Sinkronisasi:</strong></td>
                                        <td>
                                            <?= $settings['last_sync_at']
                                                ? htmlspecialchars($settings['last_sync_at'])
                                                : '<span class="text-muted">Belum</span>'; ?>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td><strong>Kelas Terpetakan:</strong></td>
                                        <td>
                                            <span class="badge badge-info"><?= count($mappings ?? []); ?></span>
                                        </td>
                                    </tr>
                                </table>
                            </div>

                            <div class="col-md-6">
                                <h6>Aksi</h6>
                                <button type="button" class="btn btn-danger btn-sm" id="btn-disable-gc">
                                    <i class="fas fa-unlink"></i> Putus Koneksi
                                </button>
                                <button type="button" class="btn btn-warning btn-sm" id="btn-re-auth">
                                    <i class="fas fa-redo"></i> Otorisasi Ulang (Update Izin)
                                </button>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Mapping Tab -->
        <div id="mapping-tab" class="tab-pane fade">
            <div class="row">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h5>Google Classroom yang Tersedia</h5>
                        </div>
                        <div class="card-body">
                            <div id="gc-courses-list" class="list-group">
                                <div class="text-center text-muted py-3">
                                    <i class="fas fa-spinner fa-spin"></i> Memuat...
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h5>Kelas Lokal</h5>
                        </div>
                        <div class="card-body">
                            <div id="local-classes-list" class="list-group">
                                <div class="text-center text-muted py-3">
                                    <i class="fas fa-spinner fa-spin"></i> Memuat...
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Mapping Form -->
            <div class="card mt-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Petakan Kelas</h5>
                    <button type="button" class="btn btn-success btn-sm" id="btn-create-gc-course">
                        <i class="fas fa-plus"></i> Buat Kelas Baru di Google Classroom
                    </button>
                </div>
                <div class="card-body">
                    <form id="mapping-form">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? ''); ?>">

                        <div class="form-group">
                            <label for="select_kelas">Kelas Lokal</label>
                            <select class="form-control" id="select_kelas" name="kelas_id" required>
                                <option value="">-- Pilih Kelas --</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="select_gc_course">Google Classroom</label>
                            <select class="form-control" id="select_gc_course" name="google_classroom_id" required>
                                <option value="">-- Pilih Google Classroom --</option>
                            </select>
                        </div>

                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-link"></i> Petakan
                        </button>
                    </form>
                </div>
            </div>

            <!-- Existing Mappings -->
            <div class="card mt-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Pemetaan yang Sudah Ada</h5>
                    <button type="button" class="btn btn-outline-primary btn-sm" id="btn-push-all-rosters-mapping">
                        <i class="fas fa-upload"></i> Dorong Semua Roster
                    </button>
                </div>
                <div class="card-body">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Kelas</th>
                                <th>Google Classroom</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="mappings-table">
                            <?php foreach ($mappings ?? [] as $m): ?>
                                <tr data-mapping-id="<?= $m['id']; ?>">
                                    <td>
                                        <strong><?= htmlspecialchars($m['kelas_name'] ?? 'N/A'); ?></strong>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($m['google_classroom_id'] ?? 'N/A'); ?>
                                    </td>
                                    <td>
                                        <span class="badge badge-<?= $m['sync_status'] === 'synced' ? 'success' : 'warning'; ?>">
                                            <?= htmlspecialchars($m['sync_status'] ?? 'pending'); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <button type="button" class="btn btn-sm btn-info btn-sync-roster" data-id="<?= $m['id']; ?>">
                                            <i class="fas fa-sync-alt"></i> Sinkronisasi
                                        </button>
                                        <button type="button" class="btn btn-sm btn-danger btn-delete-mapping" data-id="<?= $m['id']; ?>">
                                            <i class="fas fa-trash"></i> Hapus
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        <!-- Enrollment Codes Card -->
        <div class="card mt-4" id="enrollment-codes-card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">
                    <i class="fas fa-qrcode"></i> Kode Pendaftaran Google Classroom
                </h5>
                <button type="button" class="btn btn-outline-secondary btn-sm" id="btn-load-enrollment-codes">
                    <i class="fas fa-sync-alt"></i> Muat Kode
                </button>
            </div>
            <div class="card-body">
                <div class="alert alert-info small mb-3">
                    <i class="fas fa-info-circle"></i>
                    Karena API tidak bisa menambah siswa langsung (keterbatasan akun), siswa bisa bergabung sendiri ke kelas Google Classroom menggunakan <strong>kode pendaftaran</strong> di bawah ini, atau melalui link kelas.
                </div>
                <div id="enrollment-codes-container">
                    <p class="text-muted text-center"><i class="fas fa-hand-point-up"></i> Klik "Muat Kode" untuk menampilkan kode pendaftaran.</p>
                </div>
            </div>
        </div>
        </div>

        <!-- Sync Tab -->
        <div id="sync-tab" class="tab-pane fade">
            <div class="card">
                <div class="card-header">
                    <h5>Sinkronisasi Data</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3">
                            <h6>Sinkronisasi Roster (Siswa & Guru)</h6>
                            <p class="text-muted small">
                                Tarik data siswa dan guru dari Google Classroom untuk setiap kelas yang dipetakan
                            </p>
                            <button type="button" class="btn btn-primary" id="btn-sync-all-rosters">
                                <i class="fas fa-sync-alt"></i> Sinkronisasi Semua Roster
                            </button>
                        </div>

                        <div class="col-md-3">
                            <h6>Dorong Roster ke Google Classroom</h6>
                            <p class="text-muted small">
                                Dorong data siswa dan guru lokal ke Google Classroom untuk setiap kelas yang dipetakan
                            </p>
                            <button type="button" class="btn btn-outline-primary" id="btn-push-all-rosters">
                                <i class="fas fa-upload"></i> Dorong Semua Roster
                            </button>
                        </div>

                        <div class="col-md-3">
                            <h6>Sinkronisasi Materi</h6>
                            <p class="text-muted small">
                                Dorong materi tugas dan kuis ke Google Classroom sebagai coursework
                            </p>
                            <button type="button" class="btn btn-primary" id="btn-sync-all-materials">
                                <i class="fas fa-book"></i> Sinkronisasi Semua Materi
                            </button>
                        </div>

                        <div class="col-md-3">
                            <h6>Sinkronisasi Nilai (Grade Passback)</h6>
                            <p class="text-muted small">
                                Dorong nilai dari sistem ke Google Classroom
                            </p>
                            <button type="button" class="btn btn-primary" id="btn-sync-all-grades">
                                <i class="fas fa-sync-alt"></i> Sinkronisasi Semua Nilai
                            </button>
                        </div>
                    </div>

                    <hr class="my-4">

                    <!-- Sync Log -->
                    <h6>Log Sinkronisasi</h6>
                    <div id="sync-log" style="max-height:400px; overflow-y:auto; background:#f5f5f5; padding:10px;">
                        <div class="text-muted">Belum ada log</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Logs Tab -->
        <div id="logs-tab" class="tab-pane fade">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-history"></i> Riwayat Sinkronisasi
                    </h5>
                </div>
                <div class="card-body">
                    <div id="sync-logs-container" class="table-responsive">
                        <table class="table table-sm table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>Waktu</th>
                                    <th>Kelas</th>
                                    <th>Aksi</th>
                                    <th>Status</th>
                                    <th>Pesan</th>
                                    <th>Records</th>
                                </tr>
                            </thead>
                            <tbody id="sync-logs-tbody">
                                <tr>
                                    <td colspan="6" class="text-muted text-center py-3">
                                        <i class="fas fa-spinner fa-spin"></i> Memuat...
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<!-- Modal: Disable Confirmation -->
<div class="modal fade" id="confirm-disable">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Putus Koneksi Google Classroom?</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <p>Anda yakin ingin memutus koneksi Google Classroom?</p>
                <ul class="text-muted small">
                    <li>Pemetaan kelas akan tetap tersimpan tetapi tidak aktif</li>
                    <li>Sinkronisasi roster dan nilai tidak akan berjalan</li>
                    <li>Anda dapat menghubungkan kembali kapan saja</li>
                </ul>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-danger" id="confirm-disable-btn">
                    <i class="fas fa-unlink"></i> Putus Koneksi
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Buat Kelas Baru di Google Classroom -->
<div class="modal fade" id="modal-create-gc-course" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-plus-circle"></i> Buat Kelas Baru di Google Classroom
                </h5>
                <button type="button" class="close" data-bs-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <form id="create-gc-course-form">
                    <input type="hidden" name="csrf_token"
                           value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? ''); ?>">

                    <div class="form-group mb-3">
                        <label for="gc_course_name"><strong>Nama Kelas <span class="text-danger">*</span></strong></label>
                        <input type="text" class="form-control" id="gc_course_name" name="course_name"
                               placeholder="cth: X-A Matematika 2025/2026" required maxlength="750">
                        <small class="form-text text-muted">Nama yang akan tampil di Google Classroom.</small>
                    </div>

                    <div class="form-group mb-3">
                        <label for="gc_course_section">Seksi / Tingkat</label>
                        <input type="text" class="form-control" id="gc_course_section" name="section"
                               placeholder="cth: Kelas X" maxlength="2800">
                    </div>

                    <div class="form-group mb-3">
                        <label for="gc_course_room">Ruangan</label>
                        <input type="text" class="form-control" id="gc_course_room" name="room"
                               placeholder="cth: Ruang 12" maxlength="650">
                    </div>

                    <div class="form-group mb-3">
                        <label for="gc_course_desc">Deskripsi</label>
                        <textarea class="form-control" id="gc_course_desc" name="description"
                                  rows="2" maxlength="30000"
                                  placeholder="Deskripsi opsional"></textarea>
                    </div>

                    <hr>

                    <div class="form-group mb-3">
                        <label for="gc_course_kelas_id">Petakan langsung ke kelas lokal <span class="text-muted">(opsional)</span></label>
                        <select class="form-control" id="gc_course_kelas_id" name="kelas_id">
                            <option value="">-- Pilih kelas lokal untuk dipetakan --</option>
                        </select>
                        <small class="form-text text-muted">
                            Jika dipilih, kelas lokal otomatis terpetakan setelah kelas Google dibuat.
                        </small>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-success" id="btn-create-gc-course-submit">
                    <i class="fas fa-plus"></i> Buat Kelas
                </button>
            </div>
        </div>
    </div>
</div>

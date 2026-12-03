<?php
/**
 * View: Admin Input Nilai Calon PPDB
 */
?>

<div class="container-fluid mt-4" id="ppdbNilaiApp" data-seleksi-id="<?= (int) ($seleksi['id'] ?? 0); ?>" data-read-only="<?= ($isSeleksiClosed ?? false) ? '1' : '0'; ?>">
    <?php include APP_PATH . '/Views/partials/ppdb_admin_nav.php'; ?>

    <div class="row mb-4">
        <div class="col-md-8">
            <h2 class="page-title mb-0"><i class="fas fa-clipboard-check"></i> Input Nilai PPDB</h2>
            <p class="text-muted mt-2 mb-0">
                Periode: <strong><?= htmlspecialchars($seleksi['nama'] ?? '-'); ?></strong> |
                Total calon: <strong><?= number_format((int) ($total ?? 0)); ?></strong>
            </p>
        </div>
        <div class="col-md-4 text-md-end mt-3 mt-md-0">
            <?php $exportQs = http_build_query(['seleksi_id' => (int) ($seleksiId ?? ($seleksi['id'] ?? 0)), 'search' => $search ?? '', 'status' => $status ?? '', 'has_prestasi' => ($hasPrestasi ?? false) ? '1' : '0', 'has_belum_input' => ($hasBelumInput ?? false) ? '1' : '0']); ?>
            <a href="<?= htmlspecialchars(url('/admin/ppdb/nilai/export') . '?' . $exportQs); ?>" class="btn btn-outline-success">
                <i class="fas fa-file-csv"></i> Export CSV
            </a>
            <button type="button" class="btn btn-outline-primary" id="btnGenerateNilai" <?= ($isSeleksiClosed ?? false) ? 'disabled' : ''; ?>>
                <i class="fas fa-cogs"></i> Generate Nilai
            </button>
            <button type="button" class="btn btn-primary" id="btnGenerateNilaiForce" <?= ($isSeleksiClosed ?? false) ? 'disabled' : ''; ?>>
                <i class="fas fa-sync-alt"></i> Generate Ulang (--force)
            </button>
        </div>
    </div>

    <?php if (($isSeleksiClosed ?? false)): ?>
        <div class="alert alert-warning" role="alert">
            <i class="fas fa-lock me-1"></i>
            Periode seleksi ini sudah tutup. Input nilai hanya dapat dilihat (read-only).
        </div>
    <?php endif; ?>

    <div class="card card-filter mb-4">
        <div class="card-body">
            <form method="GET" action="<?= htmlspecialchars(url('/admin/ppdb/nilai')); ?>" class="row g-3" id="filterForm">
                <div class="col-md-3">
                    <label for="seleksi_id" class="form-label">Periode Seleksi</label>
                    <select class="form-select" id="seleksi_id" name="seleksi_id">
                        <?php foreach (($seleksiList ?? []) as $item): ?>
                            <?php
                                $sid = (int) ($item['id'] ?? 0);
                            $labelNama = trim((string) ($item['nama'] ?? ('Periode #' . $sid)));
                            $labelStatus = strtoupper((string) ($item['status'] ?? '-'));
                            $labelTgl = trim((string) ($item['tanggal_mulai'] ?? '')) . ' s/d ' . trim((string) ($item['tanggal_selesai'] ?? ''));
                            ?>
                            <option value="<?= $sid; ?>" <?= ((int) ($seleksiId ?? 0) === $sid) ? 'selected' : ''; ?>>
                                <?= htmlspecialchars($labelNama . ' [' . $labelStatus . '] - ' . $labelTgl); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="search" class="form-label">Cari Calon (Nama/Email/HP)</label>
                          <input type="search" class="form-control" id="search" name="search"
                           value="<?= htmlspecialchars($search ?? ''); ?>"
                           placeholder="Masukkan nama, email, atau no HP">
                </div>
                <div class="col-md-3">
                    <label for="status" class="form-label">Status Calon</label>
                    <select class="form-select" id="status" name="status">
                        <?php foreach (($statusOptions ?? []) as $key => $label): ?>
                            <option value="<?= htmlspecialchars((string) $key); ?>" <?= (($status ?? '') === (string) $key) ? 'selected' : ''; ?>>
                                <?= htmlspecialchars($label); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">&nbsp;</label>
                    <div class="btn-group w-100" role="group">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Cari</button>
                        <?php if (trim((string) ($search ?? '')) !== '' || trim((string) ($status ?? '')) !== '' || ($hasPrestasi ?? false) || ($hasBelumInput ?? false) || (int) ($seleksiId ?? 0) > 0): ?>
                            <a href="<?= htmlspecialchars(url('/admin/ppdb/nilai') . '?seleksi_id=' . (int) ($seleksiId ?? ($seleksi['id'] ?? 0)) . '&reset=1'); ?>" class="btn btn-outline-secondary">
                                <i class="fas fa-undo"></i> Reset
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="col-12">
                    <div class="d-flex flex-wrap gap-4 align-items-center">
                        <div class="form-check mb-0">
                            <input type="hidden" name="has_prestasi" value="0">
                            <input class="form-check-input" type="checkbox" value="1" name="has_prestasi" id="btnFilterPrestasi" <?= ($hasPrestasi ?? false) ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="btnFilterPrestasi">
                                <i class="fas fa-award me-1 text-warning"></i> Dengan Berkas Prestasi
                            </label>
                        </div>
                        <div class="form-check mb-0">
                            <input type="hidden" name="has_belum_input" value="0">
                            <input class="form-check-input" type="checkbox" value="1" name="has_belum_input" id="btnFilterBelumInputNilai" <?= ($hasBelumInput ?? false) ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="btnFilterBelumInputNilai">
                                <i class="fas fa-hourglass-half me-1 text-secondary"></i> Belum input nilai
                                <?php if ((int) ($totalBelumInput ?? 0) > 0): ?>
                                    <span class="badge bg-danger ms-1"><?= number_format((int) $totalBelumInput); ?></span>
                                <?php endif; ?>
                            </label>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover table-sm mb-0 align-middle">
                <thead class="table-light">
                    <tr>
                        <th>No</th>
                        <th>Calon</th>
                        <th>Status</th>
                        <th>Ujian Internal</th>
                        <th>TKA</th>
                        <th>Rapor 8-9</th>
                        <th>Poin Prestasi</th>
                        <th>Nilai Prestasi</th>
                        <th>Nilai Akhir</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($rows)): ?>
                    <tr>
                        <td colspan="10" class="text-center py-4 text-muted">Belum ada data nilai calon</td>
                    </tr>
                <?php else: ?>
                    <?php $no = (($page - 1) * $limit) + 1; ?>
                    <?php $isSearchMode = trim((string) ($search ?? '')) !== '' || ($hasPrestasi ?? false); ?>
                    <?php foreach ($rows as $row): ?>
                        <?php $rank = (int) ($row['ranking_global'] ?? $no); ?>
                        <tr class="nilai-row" data-calon-id="<?= (int) $row['calon_id']; ?>" data-calon-nama="<?= htmlspecialchars($row['nama_lengkap'] ?? '-', ENT_QUOTES); ?>">
                            <td><?= $no++; ?></td>
                            <td>
                                <strong><?= htmlspecialchars($row['nama_lengkap'] ?? '-'); ?></strong>
                                <div class="small text-muted"><?= htmlspecialchars($row['email'] ?? '-'); ?></div>
                                <?php if ($isSearchMode): ?>
                                    <div class="small mt-1"><span class="badge bg-warning text-dark badge-peringkat">Peringkat #<?= (int) $rank; ?></span></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge bg-secondary"><?= htmlspecialchars($row['status'] ?? '-'); ?></span>
                            </td>
                            <td>
                                <input type="number" class="form-control form-control-sm input-nilai"
                                       data-field="nilai_ujian_internal" min="0" max="100" step="0.01"
                                        value="<?= htmlspecialchars((string) $row['nilai_ujian_internal']); ?>" <?= ($isSeleksiClosed ?? false) ? 'disabled' : ''; ?>>
                            </td>
                            <td>
                                <input type="number" class="form-control form-control-sm input-nilai"
                                       data-field="nilai_tka" min="0" max="100" step="0.01"
                                        value="<?= htmlspecialchars((string) $row['nilai_tka']); ?>" <?= ($isSeleksiClosed ?? false) ? 'disabled' : ''; ?>>
                            </td>
                            <td>
                                <input type="number" class="form-control form-control-sm input-nilai"
                                       data-field="nilai_rapor_8_9" min="0" max="100" step="0.01"
                                        value="<?= htmlspecialchars((string) $row['nilai_rapor_8_9']); ?>" <?= ($isSeleksiClosed ?? false) ? 'disabled' : ''; ?>>
                            </td>
                            <td>
                                <input type="number" class="form-control form-control-sm input-nilai"
                                       data-field="poin_prestasi_raw" min="0" max="100000" step="1"
                                       value="<?= htmlspecialchars((string) $row['poin_prestasi_raw']); ?>" readonly>
                            </td>
                            <td>
                                <input type="number" class="form-control form-control-sm input-nilai"
                                       data-field="nilai_prestasi" min="0" max="100" step="0.01"
                                       value="<?= htmlspecialchars((string) $row['nilai_prestasi']); ?>" readonly>
                            </td>
                            <td>
                                <strong class="nilai-akhir"><?= htmlspecialchars((string) $row['nilai_akhir_komposit']); ?></strong>
                            </td>
                            <td>
                                <button type="button" class="btn btn-sm btn-success btn-save-row" <?= ($isSeleksiClosed ?? false) ? 'disabled' : ''; ?>>
                                    <i class="fas fa-save"></i> Simpan
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-info btn-history-row">
                                    <i class="fas fa-history"></i> Riwayat
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php if (($totalPages ?? 1) > 1): ?>
        <nav class="mt-3">
            <ul class="pagination pagination-sm">
                <?php for ($i = 1; $i <= (int) $totalPages; $i++): ?>
                    <?php $qs = http_build_query(['seleksi_id' => (int) ($seleksiId ?? ($seleksi['id'] ?? 0)), 'search' => $search ?? '', 'status' => $status ?? '', 'has_prestasi' => ($hasPrestasi ?? false) ? '1' : '0', 'has_belum_input' => ($hasBelumInput ?? false) ? '1' : '0', 'page' => $i]); ?>
                    <li class="page-item <?= ((int) $page === $i) ? 'active' : ''; ?>">
                        <a class="page-link" href="<?= htmlspecialchars(url('/admin/ppdb/nilai') . '?' . $qs); ?>"><?= $i; ?></a>
                    </li>
                <?php endfor; ?>
            </ul>
        </nav>
    <?php endif; ?>

    <div class="form-text mt-2">
        Komponen prestasi bersifat read-only dan otomatis dihitung dari prestasi terverifikasi calon.
    </div>
</div>

<div class="modal fade" id="modalRiwayatNilai" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-history me-2"></i>Riwayat Nilai: <span id="riwayatCalonNama">-</span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="riwayatLoading" class="text-muted">Memuat riwayat...</div>
                <div class="table-responsive" id="riwayatContainer" style="display:none;">
                    <table class="table table-sm table-striped align-middle">
                        <thead>
                            <tr>
                                <th>Waktu</th>
                                <th>Diubah Oleh</th>
                                <th>Internal</th>
                                <th>TKA</th>
                                <th>Rapor</th>
                                <th>Prestasi</th>
                                <th>Akhir</th>
                            </tr>
                        </thead>
                        <tbody id="riwayatBody"></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Konfirmasi Proses Berkas Prestasi -->
<div class="modal fade" id="modalKonfirmasiPrestasi" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-award text-warning me-2"></i>Proses Berkas Prestasi</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="mb-0">
                    <i class="fas fa-question-circle text-info me-2"></i>
                    Apakah Anda ingin memproses berkas prestasi untuk calon siswa 
                    <strong id="konfirmasiCalonNama">-</strong>?
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tidak</button>
                <button type="button" id="btnKonfirmasiYa" class="btn btn-warning">
                    <i class="fas fa-arrow-right me-1"></i>Ya, Proses Ke Detail
                </button>
            </div>
        </div>
    </div>
</div>

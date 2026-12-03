<?php
/**
 * View: Hasil Seleksi PPDB (Admin)
 * Path: app/Views/admin/ppdb/seleksi-hasil.php
 */
$tahunAjaranLabel = 'N/A';
if (isset($tahun_ajaran['nama']) && trim((string) $tahun_ajaran['nama']) !== '') {
    $tahunAjaranLabel = (string) $tahun_ajaran['nama'];
} elseif (isset($tahun_ajaran['tahun']) && isset($tahun_ajaran['semester'])) {
    $tahunAjaranLabel = (string) $tahun_ajaran['tahun'] . ' - Semester ' . (string) $tahun_ajaran['semester'];
}

$isTahapPrestasi = stripos((string) ($seleksi['nama'] ?? ''), 'prestasi') !== false;
$nilaiModalLabel = $isTahapPrestasi ? 'Nilai berdasarkan berkas' : 'Nilai Tes';
$currentDiterima = (int) ($statistikHasil['diterima'] ?? 0);
$isSetTopDisabled = !empty($displayLimit) && $currentDiterima >= (int) $displayLimit;
$isCadanganMode = ($statusFilter ?? '') === 'cadangan';
$hasActiveCopyFilter = trim((string) ($statusFilter ?? '')) !== '';
?>

<div class="container-fluid mt-4">
    <!-- Header -->
    <div class="row mb-4">
        <div class="col-md-8">
            <h3 class="page-title">
                <i class="fas fa-chart-bar"></i> Hasil Seleksi
            </h3>
            <p class="text-muted">
                <?= htmlspecialchars($tahunAjaranLabel); ?> - 
                <?= htmlspecialchars($seleksi['nama'] ?? 'Reguler'); ?>
            </p>
        </div>
        <div class="col-md-4 text-end">
            <a href="<?= url('/admin/ppdb/seleksi/' . (int) $seleksi['id']); ?>" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Kembali
            </a>
        </div>
    </div>

    <!-- Summary Stats -->
    <div class="row mb-4">
        <div class="col-md-3">
            <a href="<?= url('/admin/ppdb/seleksi/' . (int) $seleksi['id'] . '/hasil?status=diterima'); ?>" class="text-decoration-none">
                <div class="card text-center">
                    <div class="card-body">
                        <h4 class="card-title text-success mb-0"><?= (int) ($statistikHasil['diterima'] ?? 0); ?></h4>
                        <p class="text-muted small mb-0">Diterima</p>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-md-3">
            <a href="<?= url('/admin/ppdb/seleksi/' . (int) $seleksi['id'] . '/hasil?status=cadangan'); ?>" class="text-decoration-none">
                <div class="card text-center">
                    <div class="card-body">
                        <h4 class="card-title text-warning mb-0"><?= (int) ($statistikHasil['cadangan'] ?? 0); ?></h4>
                        <p class="text-muted small mb-0">Cadangan</p>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-md-3">
            <a href="<?= url('/admin/ppdb/seleksi/' . (int) $seleksi['id'] . '/hasil?status=ditolak'); ?>" class="text-decoration-none">
                <div class="card text-center">
                    <div class="card-body">
                        <h4 class="card-title text-danger mb-0"><?= (int) ($statistikHasil['ditolak'] ?? 0); ?></h4>
                        <p class="text-muted small mb-0">Ditolak</p>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-md-3">
            <a href="<?= url('/admin/ppdb/seleksi/' . (int) $seleksi['id'] . '/hasil'); ?>" class="text-decoration-none">
                <div class="card text-center">
                    <div class="card-body">
                        <h4 class="card-title text-primary mb-0"><?= (int) ($statistikHasil['total'] ?? 0); ?></h4>
                        <p class="text-muted small mb-0">Total</p>
                    </div>
                </div>
            </a>
        </div>
    </div>

    <!-- Filter & Search -->
    <div class="row mb-3" id="filterArea" data-has-active-copy-filter="<?= $hasActiveCopyFilter ? '1' : '0'; ?>">
        <div class="col-md-4">
            <div class="input-group">
                <span class="input-group-text">
                    <i class="fas fa-search"></i>
                </span>
                <input type="text" class="form-control" id="searchInput" placeholder="Cari nama, email..." />
            </div>
        </div>
        <div class="col-md-3">
            <select id="filterStatus" class="form-select" onchange="window.location.href = this.value === '' ? window.location.pathname : window.location.pathname + '?status=' + this.value;">
                <option value="">-- Semua Status --</option>
                <option value="diterima" <?= ($statusFilter ?? '') === 'diterima' ? 'selected' : ''; ?>>Diterima</option>
                <option value="cadangan" <?= ($statusFilter ?? '') === 'cadangan' ? 'selected' : ''; ?>>Cadangan</option>
                <option value="ditolak" <?= ($statusFilter ?? '') === 'ditolak' ? 'selected' : ''; ?>>Ditolak</option>
            </select>
        </div>
        <div class="col-md-3">
            <button type="button" class="btn btn-outline-secondary w-100" id="btnExport">
                <i class="fas fa-download"></i> Export
            </button>
        </div>
    </div>

    <?php if ($isCadanganMode): ?>
    <div class="row mb-3">
        <div class="col-md-12">
            <div class="alert alert-warning py-2 mb-0 d-flex flex-column flex-md-row align-items-md-center gap-2">
                <div class="flex-grow-1">
                    <strong>Ditawarkan ke periode seleksi lanjutan</strong>
                    <div class="small">Pilih maksimal 10 nama cadangan per eksekusi.</div>
                </div>
                <select id="offerTargetSeleksi" class="form-select form-select-sm w-auto d-inline-block flex-shrink-0">
                    <option value="">Pilih periode seleksi tujuan</option>
                    <?php foreach (($offerTargetSeleksiList ?? []) as $targetSeleksi): ?>
                        <option value="<?= (int) ($targetSeleksi['id'] ?? 0); ?>">
                            <?= htmlspecialchars((string) ($targetSeleksi['nama'] ?? '-')); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="button" class="btn btn-sm btn-warning" id="btnOfferCadangan">
                    Kirim Penawaran (maks 10)
                </button>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if (!empty($displayLimit) && ($statusFilter ?? '') === ''): ?>
    <div class="row mb-3">
        <div class="col-md-12">
            <div class="alert alert-info py-2 mb-0 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
                <span>Menampilkan <?= (int) $displayLimit; ?> pendaftar teratas sesuai preferensi jumlah pendaftar yang dibutuhkan.</span>
                <button type="button" class="btn btn-sm btn-success" id="btnSetTopDiterima" <?= $isSetTopDisabled ? 'disabled' : ''; ?>>
                    Set 10 teratas menjadi status = Diterima
                </button>
            </div>
            <small class="text-muted d-block mt-1<?= $isSetTopDisabled ? '' : ' d-none'; ?>" id="setTopDisabledHint">Tombol nonaktif karena kuota Diterima sudah mencapai jumlah pendaftar yang dibutuhkan.</small>
        </div>
    </div>
    <?php endif; ?>

    <!-- Results Table -->
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover table-sm mb-0" id="tableHasil">
                <thead class="table-light">
                    <tr>
                        <?php if ($isCadanganMode): ?>
                        <th width="4%" class="text-center">
                            <input type="checkbox" id="checkAllCadangan" />
                        </th>
                        <?php endif; ?>
                        <th width="5%">Ranking</th>
                        <th width="5%">No</th>
                        <th width="20%">Nama Calon</th>
                        <th width="15%">Email</th>
                        <th width="10%">Nilai Tes</th>
                        <th width="10%">Status</th>
                        <th width="15%">Catatan</th>
                        <th width="5%">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($hasilList)): ?>
                    <tr>
                        <td colspan="<?= $isCadanganMode ? '9' : '8'; ?>" class="text-center py-4">
                            <i class="fas fa-inbox fa-2x text-muted mb-2"></i>
                            <p class="text-muted">Belum ada hasil seleksi. Jalankan proses seleksi terlebih dahulu.</p>
                        </td>
                    </tr>
                    <?php else: ?>
                        <?php foreach ($hasilList as $no => $hasil): ?>
                            <?php
                                $hasilId = (int) ($hasil['id'] ?? 0);
                            $offeredTargetLabel = (string) ($offerTargetByHasilId[$hasilId] ?? '');
                            ?>
                        <tr data-hasil-id="<?= (int) $hasil['id']; ?>" class="hasil-row">
                            <?php if ($isCadanganMode): ?>
                            <td class="text-center">
                                <input type="checkbox" class="cadangan-checkbox" value="<?= (int) $hasil['id']; ?>" />
                            </td>
                            <?php endif; ?>
                            <td class="text-center fw-bold">
                                <?php if ($hasil['urutan_rangking']): ?>
                                <span class="badge bg-info">#<?= (int) $hasil['urutan_rangking']; ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center"><?= $no + 1; ?></td>
                            <td class="fw-bold">
                                <button class="btn btn-link p-0 text-dark fw-bold text-start js-copy-value" data-copy-value="<?= htmlspecialchars($hasil['nama_lengkap'] ?? '-', ENT_QUOTES, 'UTF-8'); ?>" data-copy-label="Nama calon" title="Klik untuk copy nama calon"><?= htmlspecialchars($hasil['nama_lengkap'] ?? '-'); ?> <i class="far fa-copy ms-1 text-muted" aria-hidden="true"></i></button>
                                <?php if ($offeredTargetLabel !== ''): ?>
                                    <div class="small mt-1">
                                        <span class="badge bg-primary-subtle text-primary-emphasis border">Ditawari ke: <?= htmlspecialchars($offeredTargetLabel); ?></span>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td><button class="btn btn-link p-0 text-dark text-start js-copy-value" data-copy-value="<?= htmlspecialchars($hasil['email'] ?? '-', ENT_QUOTES, 'UTF-8'); ?>" data-copy-label="Email" title="Klik untuk copy email"><?= htmlspecialchars($hasil['email'] ?? '-'); ?> <i class="far fa-copy ms-1 text-muted" aria-hidden="true"></i></button></td>
                            <td class="text-center">
                                <?php
                                $nilaiTampil = $hasil['nilai_tes'] ?? $hasil['nilai_akhir'] ?? null;
                            ?>
                                <?php if ($nilaiTampil !== null && $nilaiTampil !== ''): ?>
                                <button class="btn btn-link p-0 fw-bold js-copy-value" data-copy-value="<?= number_format((float) $nilaiTampil, 2); ?>" data-copy-label="Nilai tes" title="Klik untuk copy nilai tes"><strong><?= number_format((float) $nilaiTampil, 2); ?></strong> <i class="far fa-copy ms-1 text-muted" aria-hidden="true"></i></button>
                                <?php else: ?>
                                <span class="text-muted small">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php
                            $statusBadges = [
                                'diterima' => 'success',
                                'ditolak' => 'danger',
                                'cadangan' => 'warning',
                            ];
                            $status = $hasil['status_seleksi'] ?? ($hasil['status'] ?? 'ditolak');
                            $badgeClass = $statusBadges[$status] ?? 'secondary';
                            ?>
                                <span class="badge bg-<?= $badgeClass; ?> status-badge" data-status="<?= $status; ?>">
                                    <?= ucfirst($status); ?>
                                </span>
                            </td>
                            <td class="small">
                                <span class="catatan-text"><?= htmlspecialchars($hasil['catatan'] ?? '-'); ?></span>
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm" role="group">
                                    <button type="button" class="btn btn-outline-warning btn-edit" 
                                            data-id="<?= (int) $hasil['id']; ?>" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Pagination -->
    <?php if (!empty($pagination)): ?>
    <div class="row mt-3">
        <div class="col-md-12">
            <nav>
                <ul class="pagination pagination-sm justify-content-center">
                    <?php foreach ($pagination as $link): ?>
                        <?php if ($link['active']): ?>
                        <li class="page-item active">
                            <span class="page-link"><?= htmlspecialchars($link['label']); ?></span>
                        </li>
                        <?php elseif ($link['url']): ?>
                        <li class="page-item">
                            <a class="page-link" href="<?= htmlspecialchars($link['url']); ?>">
                                <?= htmlspecialchars($link['label']); ?>
                            </a>
                        </li>
                        <?php else: ?>
                        <li class="page-item disabled">
                            <span class="page-link"><?= htmlspecialchars($link['label']); ?></span>
                        </li>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </ul>
            </nav>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Modal Edit Hasil -->
<div class="modal fade" id="modalEditHasil" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Hasil Seleksi</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-bold">Nama Calon</label>
                    <p id="editNamaCalon" class="text-muted"></p>
                </div>

                <div class="mb-3">
                    <label for="editStatus" class="form-label fw-bold">Status <span class="text-danger">*</span></label>
                    <select class="form-select" id="editStatus">
                        <option value="diterima">1 Diterima</option>
                        <option value="cadangan" selected>2 Cadangan</option>
                        <option value="ditolak">3 Ditolak</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label for="editNilaiTes" class="form-label fw-bold"><?= htmlspecialchars($nilaiModalLabel); ?></label>
                    <input type="number" class="form-control" id="editNilaiTes" step="0.01" readonly />
                    <small class="text-muted">Nilai ini mengikuti data dari halaman nilai PPDB.</small>
                </div>

                <div class="mb-3">
                    <label for="editUrutanRangking" class="form-label fw-bold">Urutan Ranking</label>
                    <input type="number" class="form-control" id="editUrutanRangking" readonly />
                    <small class="text-muted">Urutan ranking dihitung dari proses seleksi dan tidak dapat diubah manual di dialog ini.</small>
                </div>

                <div class="mb-3">
                    <label for="editCatatan" class="form-label fw-bold">Catatan</label>
                    <textarea class="form-control" id="editCatatan" rows="3" placeholder="Catatan khusus untuk calon ini"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary" id="btnSaveEdit">Simpan Perubahan</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const modalEl = document.getElementById('modalEditHasil');
    const modal = new bootstrap.Modal(modalEl);
    const displayLimit = <?= (int) ($displayLimit ?? 0); ?>;
    const isCadanganMode = <?= $isCadanganMode ? 'true' : 'false'; ?>;
    const offerEndpoint = '<?= url('/admin/ppdb/seleksi/' . (int) $seleksi['id'] . '/offer-cadangan'); ?>';
    const statusBadgeClassMap = {
        diterima: 'bg-success',
        ditolak: 'bg-danger',
        cadangan: 'bg-warning',
    };
    let currentHasilId = null;
    let isModalOpen = false;

    function updateSetTopButtonState() {
        const btnSetTopDiterima = document.getElementById('btnSetTopDiterima');
        const setTopDisabledHint = document.getElementById('setTopDisabledHint');
        if (!btnSetTopDiterima || displayLimit <= 0) {
            return;
        }

        let currentDiterimaCount = 0;
        document.querySelectorAll('.hasil-row .status-badge').forEach(badge => {
            if ((badge.dataset.status || '').toLowerCase() === 'diterima') {
                currentDiterimaCount++;
            }
        });

        const shouldDisable = currentDiterimaCount >= displayLimit;
        btnSetTopDiterima.disabled = shouldDisable;
        if (setTopDisabledHint) {
            setTopDisabledHint.classList.toggle('d-none', !shouldDisable);
        }
    }

    updateSetTopButtonState();

    if (isCadanganMode) {
        const checkAllEl = document.getElementById('checkAllCadangan');
        const checkboxes = Array.from(document.querySelectorAll('.cadangan-checkbox'));
        const btnOfferCadangan = document.getElementById('btnOfferCadangan');
        const offerTargetSeleksi = document.getElementById('offerTargetSeleksi');

        function getSelectedCadanganIds() {
            return checkboxes.filter(cb => cb.checked).map(cb => cb.value);
        }

        if (checkAllEl) {
            checkAllEl.addEventListener('change', function() {
                checkboxes.forEach(cb => {
                    if (this.checked && getSelectedCadanganIds().length >= 10 && !cb.checked) {
                        return;
                    }
                    cb.checked = this.checked;
                });
            });
        }

        checkboxes.forEach(cb => {
            cb.addEventListener('change', function() {
                const selected = getSelectedCadanganIds();
                if (selected.length > 10) {
                    this.checked = false;
                    UI.toast('Maksimal 10 nama per eksekusi', 'warning');
                }
            });
        });

        if (btnOfferCadangan) {
            btnOfferCadangan.addEventListener('click', async function() {
                const targetSeleksiId = offerTargetSeleksi ? offerTargetSeleksi.value : '';
                const selectedIds = getSelectedCadanganIds();

                if (!targetSeleksiId) {
                    UI.toast('Pilih periode seleksi tujuan', 'warning');
                    return;
                }
                if (selectedIds.length === 0) {
                    UI.toast('Pilih minimal satu pendaftar cadangan', 'warning');
                    return;
                }
                if (selectedIds.length > 10) {
                    UI.toast('Maksimal 10 nama per eksekusi', 'warning');
                    return;
                }

                const formData = new FormData();
                formData.append('target_seleksi_id', targetSeleksiId);
                selectedIds.forEach(id => formData.append('hasil_ids[]', id));

                try {
                    const response = await Api.postForm(offerEndpoint, formData);
                    if (response && response.success) {
                        UI.toast(response.message || 'Penawaran berhasil dikirim', 'success');
                        checkboxes.forEach(cb => {
                            cb.checked = false;
                        });
                        if (checkAllEl) {
                            checkAllEl.checked = false;
                        }
                        return;
                    }

                    UI.toast((response && response.message) ? response.message : 'Gagal mengirim penawaran', 'error');
                } catch (error) {
                    console.error('Offer cadangan error:', error);
                    UI.toast('Terjadi kesalahan saat mengirim penawaran', 'error');
                }
            });
        }
    }

    modalEl.addEventListener('shown.bs.modal', function() {
        isModalOpen = true;
        const statusEl = document.getElementById('editStatus');
        if (statusEl) {
            statusEl.focus();
        }
    });

    modalEl.addEventListener('hidden.bs.modal', function() {
        isModalOpen = false;
    });

    document.addEventListener('keydown', function(e) {
        if (!isModalOpen) {
            return;
        }

        const activeTag = (document.activeElement?.tagName || '').toUpperCase();
        if (activeTag === 'TEXTAREA') {
            return;
        }

        const statusEl = document.getElementById('editStatus');
        if (!statusEl) {
            return;
        }

        if (e.key === '1') {
            statusEl.value = 'diterima';
            e.preventDefault();
        } else if (e.key === '2') {
            statusEl.value = 'cadangan';
            e.preventDefault();
        } else if (e.key === '3') {
            statusEl.value = 'ditolak';
            e.preventDefault();
        }
    });
    
    // Edit button
    document.querySelectorAll('.btn-edit').forEach(btn => {
        btn.addEventListener('click', async function() {
            currentHasilId = this.dataset.id;
            const row = document.querySelector(`tr[data-hasil-id="${currentHasilId}"]`);
            
            try {
                const response = await Api.get('<?= url('/api/ppdb/hasil'); ?>/' + currentHasilId);
                
                if (response.success) {
                    const hasil = response.data;
                    const namaCalon = hasil.nama_lengkap || row?.children?.[2]?.textContent?.trim() || '-';
                    const nilaiTes = (hasil.nilai_tes ?? hasil.nilai_akhir ?? '');

                    document.getElementById('editNamaCalon').textContent = namaCalon;
                    document.getElementById('editStatus').value = 'cadangan';
                    document.getElementById('editNilaiTes').value = nilaiTes;
                    document.getElementById('editUrutanRangking').value = hasil.urutan_rangking || '';
                    document.getElementById('editCatatan').value = hasil.catatan || '';
                    
                    modal.show();
                } else {
                    UI.toast('Gagal memuat data', 'error');
                }
            } catch (error) {
                console.error('Error:', error);
                UI.toast('Terjadi kesalahan', 'error');
            }
        });
    });
    
    // Save edit
    document.getElementById('btnSaveEdit').addEventListener('click', async function() {
        if (!currentHasilId) return;
        
        const status = document.getElementById('editStatus').value;
        const catatan = document.getElementById('editCatatan').value;
        
        try {
            const response = await Api.put(
                '<?= url('/api/ppdb/hasil'); ?>/' + currentHasilId,
                {
                    status: status,
                    catatan: catatan
                }
            );
            
            if (response.success) {
                const row = document.querySelector(`tr[data-hasil-id="${currentHasilId}"]`);
                if (row) {
                    const badge = row.querySelector('.status-badge');
                    if (badge) {
                        const normalizedStatus = (status || '').toLowerCase();
                        badge.classList.remove('bg-success', 'bg-danger', 'bg-warning', 'bg-secondary');
                        badge.classList.add(statusBadgeClassMap[normalizedStatus] || 'bg-secondary');
                        badge.textContent = normalizedStatus.charAt(0).toUpperCase() + normalizedStatus.slice(1);
                        badge.dataset.status = normalizedStatus;
                    }
                    row.querySelector('.catatan-text').textContent = catatan || '-';
                }

                updateSetTopButtonState();
                
                modal.hide();
                UI.toast('Perubahan berhasil disimpan!', 'success');
            } else {
                UI.toast(response.message || 'Gagal menyimpan', 'error');
            }
        } catch (error) {
            console.error('Error:', error);
            UI.toast('Terjadi kesalahan', 'error');
        }
    });
    
    // Search & filter
    document.getElementById('searchInput').addEventListener('keyup', filterTable);
    document.getElementById('filterStatus').addEventListener('change', filterTable);
    
    function filterTable() {
        const searchVal = document.getElementById('searchInput').value.toLowerCase();
        const statusVal = document.getElementById('filterStatus').value.toLowerCase();
        
        document.querySelectorAll('.hasil-row').forEach(row => {
            const text = row.textContent.toLowerCase();
            const rowStatus = row.querySelector('.status-badge')?.dataset?.status?.toLowerCase() || '';
            const statusMatch = !statusVal || rowStatus === statusVal;
            const searchMatch = !searchVal || text.includes(searchVal);
            
            row.style.display = (statusMatch && searchMatch) ? '' : 'none';
        });
    }
    
    // Export
    document.getElementById('btnExport').addEventListener('click', function() {
        UI.toast('Fitur export segera hadir', 'info');
    });

    const btnSetTopDiterima = document.getElementById('btnSetTopDiterima');
    if (btnSetTopDiterima) {
        btnSetTopDiterima.addEventListener('click', async function() {
            if (btnSetTopDiterima.disabled) {
                return;
            }

            const confirmed = window.confirm('Set 10 pendaftar teratas yang statusnya belum Diterima menjadi Diterima?');
            if (!confirmed) {
                return;
            }

            const originalText = btnSetTopDiterima.textContent;
            btnSetTopDiterima.disabled = true;
            btnSetTopDiterima.textContent = 'Memproses...';

            try {
                const formData = new FormData();
                formData.append('csrf_token', App.CSRF_TOKEN || '');
                formData.append('top_count', '10');

                const response = await Api.postForm(
                    '<?= url('/admin/ppdb/seleksi/' . (int) $seleksi['id'] . '/set-top-diterima'); ?>',
                    formData
                );

                if (response.success) {
                    UI.toast(response.message || 'Berhasil memperbarui status', 'success');
                    window.location.reload();
                    return;
                }

                UI.toast(response.message || 'Gagal memperbarui status', 'error');
            } catch (error) {
                console.error('Error set top diterima:', error);
                UI.toast('Terjadi kesalahan saat set top diterima', 'error');
            } finally {
                btnSetTopDiterima.disabled = false;
                btnSetTopDiterima.textContent = originalText;
            }
        });
    }

    // Click-to-copy (Nama Calon, Email, Nilai Tes)
    const filterArea = document.getElementById('filterArea');
    document.addEventListener('click', function(e) {
        const trigger = e.target.closest('.js-copy-value');
        if (!trigger) return;

        const hasActiveFilter =
            filterArea?.dataset.hasActiveCopyFilter === '1' ||
            (document.getElementById('searchInput')?.value.trim() !== '');

        if (!hasActiveFilter) {
            UI.toast('Aktifkan minimal satu filter sebelum menyalin data.', 'warning');
            return;
        }

        const value = trigger.dataset.copyValue || '';
        const label = trigger.dataset.copyLabel || 'Data';

        if (!value || value === '-') {
            UI.toast('Tidak ada data untuk disalin.', 'warning');
            return;
        }

        navigator.clipboard.writeText(value).then(function() {
            UI.toast(label + ' berhasil disalin!', 'success');
        }).catch(function() {
            const ta = document.createElement('textarea');
            ta.value = value;
            ta.style.position = 'fixed';
            ta.style.opacity = '0';
            document.body.appendChild(ta);
            ta.select();
            document.execCommand('copy');
            document.body.removeChild(ta);
            UI.toast(label + ' berhasil disalin!', 'success');
        });
    });
});
</script>

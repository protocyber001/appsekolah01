<?php

/**
 * kalender-akademik/daftar-libur.php — Manajemen hari libur
 * Variables: $tahunAjaranAktif, $tahunAjaranId, $daftarTahunAjaran, $daftarLibur, $liburByJenis
 */
?>

<div class="container-fluid mt-4">
    <!-- Header -->
    <div class="row mb-4">
        <div class="col-md-8">
            <h3>🗓️ Hari Libur & Cuti</h3>
            <p class="text-muted">Kelola hari libur nasional, lokal, dan cuti sekolah</p>
        </div>
        <div class="col-md-4 text-end">
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#tambahLiburModal">
                ➕ Hari Libur Baru
            </button>
        </div>
    </div>

    <!-- Filter Tahun Ajaran -->
    <div class="row mb-3">
        <div class="col-md-3">
            <select id="tahunAjaranFilter" class="form-control" onchange="filterByTahunAjaran()">
                <?php foreach ($daftarTahunAjaran as $ta) :
                    ?>
                <option value="<?= $ta['id']; ?>" <?= $ta['id'] == $tahunAjaranId ? 'selected' : ''; ?>>
                    <?= htmlspecialchars($ta['tahun'], ENT_QUOTES); ?> 
                    (Semester <?= htmlspecialchars($ta['semester'], ENT_QUOTES); ?>)
                </option>
                    <?php
                endforeach; ?>
            </select>
        </div>
    </div>

    <!-- Tabs by Jenis -->
    <ul class="nav nav-tabs mb-3" role="tablist">
        <li class="nav-item">
            <a class="nav-link active" href="#nasional" data-bs-toggle="tab">
                🇮🇩 Libur Nasional
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" href="#lokal" data-bs-toggle="tab">
                🏘️ Libur Lokal
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" href="#sekolah" data-bs-toggle="tab">
                🏫 Cuti Sekolah
            </a>
        </li>
    </ul>

    <!-- Tab Content -->
    <div class="tab-content">
        <!-- Libur Nasional -->
        <div class="tab-pane fade show active" id="nasional">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>Tanggal</th>
                            <th>Nama Hari Libur</th>
                            <th>Keterangan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $libursNasional = $liburByJenis['nasional'] ?? [];
if (empty($libursNasional)) :
    ?>
                        <tr>
                            <td colspan="4" class="text-center text-muted py-4">
                                Tidak ada hari libur nasional
                            </td>
                        </tr>
                            <?php else :
                                ?>
                            <?php foreach ($libursNasional as $libur) :
                                ?>
                            <tr>
                                <td>
                                    <strong><?= date('d M Y', strtotime($libur['tanggal'])); ?></strong>
                                </td>
                                <td><?= htmlspecialchars($libur['nama'], ENT_QUOTES); ?></td>
                                <td>
                                    <small class="text-muted">
                                        <?= htmlspecialchars($libur['keterangan'] ?? '-', ENT_QUOTES); ?>
                                    </small>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-warning" 
                                        onclick="editLibur(<?= $libur['id']; ?>, '<?= htmlspecialchars($libur['nama'], ENT_QUOTES); ?>', '<?= $libur['tanggal']; ?>', '<?= $libur['jenis']; ?>', '<?= htmlspecialchars($libur['keterangan'] ?? '', ENT_QUOTES); ?>')">
                                        ✏️ Edit
                                    </button>
                                    <button class="btn btn-sm btn-danger" onclick="deleteLibur(<?= $libur['id']; ?>)">
                                        🗑️ Hapus
                                    </button>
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

        <!-- Libur Lokal -->
        <div class="tab-pane fade" id="lokal">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>Tanggal</th>
                            <th>Nama Hari Libur</th>
                            <th>Keterangan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                            $libursLokal = $liburByJenis['lokal'] ?? [];
if (empty($libursLokal)) :
    ?>
                        <tr>
                            <td colspan="4" class="text-center text-muted py-4">
                                Tidak ada hari libur lokal
                            </td>
                        </tr>
                            <?php else :
                                ?>
                            <?php foreach ($libursLokal as $libur) :
                                ?>
                            <tr>
                                <td>
                                    <strong><?= date('d M Y', strtotime($libur['tanggal'])); ?></strong>
                                </td>
                                <td><?= htmlspecialchars($libur['nama'], ENT_QUOTES); ?></td>
                                <td>
                                    <small class="text-muted">
                                        <?= htmlspecialchars($libur['keterangan'] ?? '-', ENT_QUOTES); ?>
                                    </small>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-warning" 
                                        onclick="editLibur(<?= $libur['id']; ?>, '<?= htmlspecialchars($libur['nama'], ENT_QUOTES); ?>', '<?= $libur['tanggal']; ?>', '<?= $libur['jenis']; ?>', '<?= htmlspecialchars($libur['keterangan'] ?? '', ENT_QUOTES); ?>')">
                                        ✏️ Edit
                                    </button>
                                    <button class="btn btn-sm btn-danger" onclick="deleteLibur(<?= $libur['id']; ?>)">
                                        🗑️ Hapus
                                    </button>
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

        <!-- Cuti Sekolah -->
        <div class="tab-pane fade" id="sekolah">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>Tanggal</th>
                            <th>Nama Cuti</th>
                            <th>Keterangan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                            $liburSekolah = $liburByJenis['sekolah'] ?? [];
if (empty($liburSekolah)) :
    ?>
                        <tr>
                            <td colspan="4" class="text-center text-muted py-4">
                                Tidak ada cuti sekolah
                            </td>
                        </tr>
                            <?php else :
                                ?>
                            <?php foreach ($liburSekolah as $libur) :
                                ?>
                            <tr>
                                <td>
                                    <strong><?= date('d M Y', strtotime($libur['tanggal'])); ?></strong>
                                </td>
                                <td><?= htmlspecialchars($libur['nama'], ENT_QUOTES); ?></td>
                                <td>
                                    <small class="text-muted">
                                        <?= htmlspecialchars($libur['keterangan'] ?? '-', ENT_QUOTES); ?>
                                    </small>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-warning" 
                                        onclick="editLibur(<?= $libur['id']; ?>, '<?= htmlspecialchars($libur['nama'], ENT_QUOTES); ?>', '<?= $libur['tanggal']; ?>', '<?= $libur['jenis']; ?>', '<?= htmlspecialchars($libur['keterangan'] ?? '', ENT_QUOTES); ?>')">
                                        ✏️ Edit
                                    </button>
                                    <button class="btn btn-sm btn-danger" onclick="deleteLibur(<?= $libur['id']; ?>)">
                                        🗑️ Hapus
                                    </button>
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
    </div>
</div>

<!-- Modal Tambah Hari Libur -->
<div class="modal fade" id="tambahLiburModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Tambah Hari Libur</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="tambahLiburForm">
                    <input type="hidden" name="tahun_ajaran_id" value="<?= $tahunAjaranId; ?>">

                    <div class="mb-3">
                        <label class="form-label">Nama Hari Libur</label>
                        <input type="text" name="nama" class="form-control" 
                            placeholder="Contoh: Hari Raya Idul Fitri" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Tanggal</label>
                        <input type="date" name="tanggal" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Jenis</label>
                        <select name="jenis" class="form-control">
                            <option value="nasional">🇮🇩 Libur Nasional</option>
                            <option value="lokal">🏘️ Libur Lokal</option>
                            <option value="sekolah">🏫 Cuti Sekolah</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Keterangan</label>
                        <textarea name="keterangan" class="form-control" rows="2" 
                            placeholder="Catatan tambahan"></textarea>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">Simpan</button>
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal Edit Hari Libur -->
<div class="modal fade" id="editLiburModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title">Edit Hari Libur</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="editLiburForm">
                    <input type="hidden" name="id" id="editLiburId">

                    <div class="mb-3">
                        <label class="form-label">Nama Hari Libur</label>
                        <input type="text" name="nama" id="editLiburNama" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Tanggal</label>
                        <input type="date" name="tanggal" id="editLiburTanggal" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Jenis</label>
                        <select name="jenis" id="editLiburJenis" class="form-control">
                            <option value="nasional">🇮🇩 Libur Nasional</option>
                            <option value="lokal">🏘️ Libur Lokal</option>
                            <option value="sekolah">🏫 Cuti Sekolah</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Keterangan</label>
                        <textarea name="keterangan" id="editLiburKeterangan" class="form-control" rows="2"></textarea>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-warning">Simpan Perubahan</button>
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    const tahunAjaranId = <?= $tahunAjaranId; ?>;

    document.getElementById('tambahLiburForm').addEventListener('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        
        fetch('/kalender-akademik/libur/tambah', {
            method: 'POST',
            body: formData,
            headers: {
                'Accept': 'application/json',
                'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.content || '',
            }
        })
        .then(r => {
            if (!r.ok) {
                return r.text().then(text => {
                    console.error('API Error:', r.status, text);
                    throw new Error(`HTTP ${r.status}: ${text.substring(0, 100)}`);
                });
            }
            return r.json();
        })
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert(data.message || 'Error');
            }
        })
        .catch(err => {
            console.error('Fetch error:', err);
            alert('Error: ' + err.message);
        });
    });

    document.getElementById('editLiburForm').addEventListener('submit', function(e) {
        e.preventDefault();
        const id = document.getElementById('editLiburId').value;
        const formData = new FormData(this);
        
        fetch(`/kalender-akademik/libur/${id}/edit`, {
            method: 'POST',
            body: formData,
            headers: {
                'Accept': 'application/json',
                'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.content || '',
            }
        })
        .then(r => {
            if (!r.ok) {
                return r.text().then(text => {
                    console.error('API Error:', r.status, text);
                    throw new Error(`HTTP ${r.status}: ${text.substring(0, 100)}`);
                });
            }
            return r.json();
        })
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert(data.message || 'Error');
            }
        })
        .catch(err => {
            console.error('Fetch error:', err);
            alert('Error: ' + err.message);
        });
    });

    function editLibur(id, nama, tanggal, jenis, keterangan) {
        document.getElementById('editLiburId').value = id;
        document.getElementById('editLiburNama').value = nama;
        document.getElementById('editLiburTanggal').value = tanggal;
        document.getElementById('editLiburJenis').value = jenis;
        document.getElementById('editLiburKeterangan').value = keterangan;
        
        new bootstrap.Modal(document.getElementById('editLiburModal')).show();
    }

    function deleteLibur(id) {
        if (confirm('Hapus hari libur ini?')) {
            fetch(`/kalender-akademik/libur/${id}/hapus`, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.content || '',
                }
            })
                .then(r => {
                    if (!r.ok) {
                        return r.text().then(text => {
                            console.error('API Error:', r.status, text);
                            throw new Error(`HTTP ${r.status}: ${text.substring(0, 100)}`);
                        });
                    }
                    return r.json();
                })
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert(data.message);
                    }
                })
                .catch(err => {
                    console.error('Fetch error:', err);
                    alert('Error: ' + err.message);
                });
        }
    }

    function filterByTahunAjaran() {
        const tahunAjaranId = document.getElementById('tahunAjaranFilter').value;
        window.location.href = `/kalender-akademik/libur?tahun_ajaran_id=${tahunAjaranId}`;
    }
</script>

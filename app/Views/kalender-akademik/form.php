<?php

/**
 * kalender-akademik/form.php — Form tambah/edit event kalender
 * Variables: $action (add/edit), $event, $tahunAjaranAktif, $daftarTahunAjaran
 */
$isEdit = $action === 'edit' && $event;
$pageTitle = $isEdit ? 'Edit Event' : 'Event Baru';
?>

<div class="container mt-4">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">📅 <?= htmlspecialchars($pageTitle, ENT_QUOTES); ?></h5>
                </div>

                <div class="card-body">
                    <form id="eventForm" method="POST" onsubmit="submitForm(event)">
                        <!-- Tahun Ajaran -->
                        <div class="mb-3">
                            <label class="form-label">Tahun Ajaran</label>
                            <select name="tahun_ajaran_id" class="form-control" required>
                                <option value="">-- Pilih --</option>
                                <?php foreach ($daftarTahunAjaran as $ta) :
                                    ?>
                                <option value="<?= $ta['id']; ?>" 
                                    <?= ($event['tahun_ajaran_id'] ?? $tahunAjaranAktif['id']) == $ta['id'] ? 'selected' : ''; ?>>
                                    <?= htmlspecialchars($ta['tahun'], ENT_QUOTES); ?> 
                                    (Semester <?= htmlspecialchars($ta['semester'], ENT_QUOTES); ?>)
                                </option>
                                    <?php
                                endforeach; ?>
                            </select>
                        </div>

                        <!-- Judul Event -->
                        <div class="mb-3">
                            <label class="form-label">Judul Event <span class="text-danger">*</span></label>
                            <input type="text" name="judul" class="form-control" 
                                value="<?= htmlspecialchars($event['judul'] ?? '', ENT_QUOTES); ?>" 
                                placeholder="Contoh: Ujian Akhir Semester" required>
                            <small class="text-muted">Nama kegiatan/event akademik</small>
                        </div>

                        <!-- Tipe Event -->
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Tipe Event</label>
                                <select name="tipe" class="form-control">
                                    <option value="kegiatan" <?= ($event['tipe'] ?? 'kegiatan') === 'kegiatan' ? 'selected' : ''; ?>>
                                        🎉 Kegiatan
                                    </option>
                                    <option value="ujian" <?= ($event['tipe'] ?? '') === 'ujian' ? 'selected' : ''; ?>>
                                        📝 Ujian
                                    </option>
                                    <option value="libur" <?= ($event['tipe'] ?? '') === 'libur' ? 'selected' : ''; ?>>
                                        🚫 Libur
                                    </option>
                                    <option value="semester" <?= ($event['tipe'] ?? '') === 'semester' ? 'selected' : ''; ?>>
                                        📚 Semester
                                    </option>
                                    <option value="pengumuman" <?= ($event['tipe'] ?? '') === 'pengumuman' ? 'selected' : ''; ?>>
                                        📢 Pengumuman
                                    </option>
                                </select>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">Warna Label</label>
                                <div class="input-group">
                                    <input type="color" name="warna" class="form-control form-control-color" 
                                        value="<?= htmlspecialchars($event['warna'] ?? '#007bff', ENT_QUOTES); ?>" 
                                        style="max-width: 60px;">
                                    <input type="text" class="form-control" 
                                        value="<?= htmlspecialchars($event['warna'] ?? '#007bff', ENT_QUOTES); ?>" 
                                        readonly placeholder="Warna hex">
                                </div>
                            </div>
                        </div>

                        <!-- Tanggal -->
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Tanggal Mulai <span class="text-danger">*</span></label>
                                <input type="date" name="tanggal_mulai" class="form-control" 
                                    value="<?= htmlspecialchars($event['tanggal_mulai'] ?? '', ENT_QUOTES); ?>" required>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">Tanggal Selesai <span class="text-danger">*</span></label>
                                <input type="date" name="tanggal_selesai" class="form-control" 
                                    value="<?= htmlspecialchars($event['tanggal_selesai'] ?? '', ENT_QUOTES); ?>" required>
                            </div>
                        </div>

                        <!-- Deskripsi -->
                        <div class="mb-3">
                            <label class="form-label">Deskripsi</label>
                            <textarea name="deskripsi" class="form-control" rows="3" 
                                placeholder="Catatan tambahan atau keterangan event"><?= htmlspecialchars($event['deskripsi'] ?? '', ENT_QUOTES); ?></textarea>
                        </div>

                        <!-- Action Buttons -->
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <?= $isEdit ? '💾 Simpan Perubahan' : '➕ Buat Event'; ?>
                            </button>
                            <a href="/kalender-akademik" class="btn btn-secondary">Batal</a>
                            <?php if ($isEdit) :
                                ?>
                            <button type="button" class="btn btn-danger ms-auto" onclick="deleteEvent(<?= $event['id']; ?>)">
                                🗑️ Hapus
                            </button>
                                <?php
                            endif; ?>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Info Box -->
            <div class="alert alert-info mt-3">
                <strong>💡 Tip:</strong> Anda dapat membuat event dari kalender dengan klik tanggal langsung
            </div>
        </div>
    </div>
</div>

<script>
    function submitForm(e) {
        e.preventDefault();

        const formData = new FormData(document.getElementById('eventForm'));
        const url = <?= $isEdit ? "'/kalender-akademik/" . $event['id'] . "/edit'" : "'/kalender-akademik/simpan'"; ?>;

        fetch(url, {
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
                window.location.href = '/kalender-akademik';
            } else {
                alert(data.message || 'Terjadi kesalahan');
            }
        })
        .catch(err => {
            console.error('Fetch error:', err);
            alert('Error: ' + err.message);
        });
    }

    function deleteEvent(id) {
        if (confirm('Hapus event ini? Tidak dapat dibatalkan.')) {
            fetch(`/kalender-akademik/${id}/hapus`, {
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
                        window.location.href = '/kalender-akademik';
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

    // Update color input when color picker changes
    document.querySelector('input[name="warna"]').addEventListener('change', function(e) {
        document.querySelector('input[type="color"]').value = e.target.value;
    });
</script>

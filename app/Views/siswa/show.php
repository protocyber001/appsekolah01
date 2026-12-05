<?php

/**
 * View: Detail Siswa (Read-Only)
 * Data dari Controller: $siswa (array dengan data lengkap)
 */
?>

<div class="detail-page">
<div class="page-header">
    <div class="page-header-left">
        <h1>Detail Siswa</h1>
        <p>Informasi lengkap siswa <?= htmlspecialchars($siswa['nama_lengkap'], ENT_QUOTES, 'UTF-8'); ?></p>
    </div>
    <div class="page-header-right">
        <a href="<?= url('/siswa/' . (int) $siswa['id'] . '/edit'); ?>" class="btn btn-primary">
            Edit
        </a>
        <a href="<?= url('/siswa'); ?>" class="btn btn-outline">Kembali</a>
    </div>
</div>

<div class="detail-tabs">
        <div class="tab-nav">
            <button type="button" class="tab-btn active" data-tab="akun">
                Informasi Akun
            </button>
            <button type="button" class="tab-btn" data-tab="data-siswa">
                Data Siswa
            </button>
            <button type="button" class="tab-btn" data-tab="orang-tua">
                Data Orang Tua
            </button>
            <button type="button" class="tab-btn" data-tab="akun-ortu">
                Akun Ortu (Notifikasi)
            </button>
            <button type="button" class="tab-btn" data-tab="foto">
                Foto
            </button>
            <button type="button" class="tab-btn" data-tab="tambahan">
                Informasi Tambahan
            </button>
        </div>

        <!-- Tab 1: Informasi Akun Login -->
        <div class="tab-pane active" data-tab="akun">
            <div class="table-responsive">
                <table class="detail-table">
                    <tr>
                        <th>Nama Lengkap</th>
                        <td><?= htmlspecialchars($siswa['nama_lengkap'], ENT_QUOTES, 'UTF-8'); ?></td>
                    </tr>
                    <tr>
                        <th>Email</th>
                        <td><?= htmlspecialchars($siswa['email'], ENT_QUOTES, 'UTF-8'); ?></td>
                    </tr>
                    <tr>
                        <th>Role</th>
                        <td><span class="badge badge-info">Siswa</span></td>
                    </tr>
                </table>
            </div>
        </div>

        <!-- Tab 2: Data Siswa -->
        <div class="tab-pane" data-tab="data-siswa">
            <div class="table-responsive">
                <table class="detail-table">
                    <tr>
                        <th>NISN</th>
                        <td><?= htmlspecialchars($siswa['nisn'], ENT_QUOTES, 'UTF-8'); ?></td>
                    </tr>
                    <tr>
                        <th>NIS</th>
                        <td><?= htmlspecialchars($siswa['nis'], ENT_QUOTES, 'UTF-8'); ?></td>
                    </tr>
                    <tr>
                        <th>Jenis Kelamin</th>
                        <td><?= htmlspecialchars($siswa['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan', ENT_QUOTES, 'UTF-8'); ?></td>
                    </tr>
                    <tr>
                        <th>Kelas</th>
                        <td>
                            <?php if (!empty($siswa['nama_kelas'])) :
                                ?>
                                <span class="badge badge-primary">
                                    <?= htmlspecialchars($siswa['nama_kelas'], ENT_QUOTES, 'UTF-8'); ?>
                                </span>
                                <?php else :
                                    ?>
                                <span class="text-muted">Belum ditentukan</span>
                                <?php
                                endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <th>Tempat Lahir</th>
                        <td><?= htmlspecialchars($siswa['tempat_lahir'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                    </tr>
                    <tr>
                        <th>Tanggal Lahir</th>
                        <td><?= isset($siswa['tanggal_lahir']) ? date('d M Y', strtotime($siswa['tanggal_lahir'])) : '-'; ?></td>
                    </tr>
                    <tr>
                        <th>Agama</th>
                        <td><?= htmlspecialchars($siswa['agama'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                    </tr>
                    <tr>
                        <th>No HP Siswa</th>
                        <td><?= htmlspecialchars($siswa['no_hp'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                    </tr>
                    <tr>
                        <th>Alamat Lengkap</th>
                        <td><?= nl2br(htmlspecialchars($siswa['alamat'] ?? '-', ENT_QUOTES, 'UTF-8')); ?></td>
                    </tr>
                </table>
            </div>
        </div>

        <!-- Tab 3: Data Orang Tua -->
        <div class="tab-pane" data-tab="orang-tua">
            <div class="table-responsive">
                <table class="detail-table">
                    <tr>
                        <th>Nama Ayah</th>
                        <td><?= htmlspecialchars($siswa['nama_ayah'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                    </tr>
                    <tr>
                        <th>Nama Ibu</th>
                        <td><?= htmlspecialchars($siswa['nama_ibu'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                    </tr>
                    <tr>
                        <th>Pekerjaan Ayah</th>
                        <td><?= htmlspecialchars($siswa['pekerjaan_ayah'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                    </tr>
                    <tr>
                        <th>Pekerjaan Ibu</th>
                        <td><?= htmlspecialchars($siswa['pekerjaan_ibu'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                    </tr>
                    <tr>
                        <th>No HP Orang Tua</th>
                        <td><?= htmlspecialchars($siswa['no_hp_ortu'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                    </tr>
                </table>
            </div>
        </div>

        <!-- Tab: Akun Ortu Terhubung (notifikasi absensi) -->
        <div class="tab-pane" data-tab="akun-ortu">
            <p class="text-muted small">
                Akun ortu yang terhubung akan menerima notifikasi in-app setiap
                kali siswa ini absen (scan QR, absen manual portal, atau absensi kelas).
            </p>
            <div id="daftar-ortu-terhubung">
                <?php if (empty($daftarOrtu)) : ?>
                    <p class="text-muted small mb-2">Belum ada akun ortu terhubung.</p>
                <?php else : ?>
                    <?php foreach ($daftarOrtu as $ortu) : ?>
                        <div class="ortu-item d-flex align-items-center justify-content-between border rounded p-2 mb-2" data-user-id="<?= (int) $ortu['user_id']; ?>">
                            <div>
                                <strong><?= htmlspecialchars($ortu['nama_lengkap'], ENT_QUOTES, 'UTF-8'); ?></strong>
                                <small class="text-muted d-block"><?= htmlspecialchars($ortu['email'], ENT_QUOTES, 'UTF-8'); ?></small>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge bg-secondary"><?= htmlspecialchars($ortu['hubungan'] ?? 'ortu', ENT_QUOTES, 'UTF-8'); ?></span>
                                <button type="button" class="btn btn-sm btn-outline-danger btn-putus-ortu">Putus</button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <hr>
            <div class="d-flex gap-2 flex-wrap align-items-end">
                <div>
                    <label class="form-label small fw-semibold mb-1">Akun Ortu</label>
                    <select class="form-select form-select-sm" id="sel-ortu-baru" style="min-width: 220px;">
                        <option value="">— Pilih akun ortu —</option>
                        <?php foreach (($kandidatOrtu ?? []) as $kandidat) : ?>
                            <option value="<?= (int) $kandidat['id']; ?>">
                                <?= htmlspecialchars($kandidat['nama_lengkap'], ENT_QUOTES, 'UTF-8'); ?>
                                (<?= htmlspecialchars($kandidat['email'], ENT_QUOTES, 'UTF-8'); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="form-label small fw-semibold mb-1">Hubungan</label>
                    <select class="form-select form-select-sm" id="sel-hubungan" style="min-width: 120px;">
                        <option value="ortu">Ortu</option>
                        <option value="ayah">Ayah</option>
                        <option value="ibu">Ibu</option>
                        <option value="wali">Wali</option>
                    </select>
                </div>
                <button type="button" class="btn btn-sm btn-primary" id="btn-hubungkan-ortu">
                    Hubungkan
                </button>
            </div>
            <?php if (empty($kandidatOrtu ?? [])) : ?>
                <p class="text-muted small mt-2 mb-0">Belum ada user dengan role ortu. Buat di menu Manajemen User.</p>
            <?php endif; ?>
        </div>

        <!-- Tab 4: Foto Siswa -->
        <div class="tab-pane" data-tab="foto">
            <div class="detail-photo-block">
                <?php if (!empty($siswa['foto'])) : ?>
                    <img src="<?= htmlspecialchars(fotoUrl((string) $siswa['foto'], 'siswa'), ENT_QUOTES, 'UTF-8'); ?>"
                         alt="Foto <?= htmlspecialchars($siswa['nama_lengkap'], ENT_QUOTES, 'UTF-8'); ?>"
                         class="detail-photo-lg"
                         onerror="this.style.display='none'; document.getElementById('siswa-photo-fallback').style.display='flex';">
                <?php endif; ?>
                <div id="siswa-photo-fallback" class="detail-photo-placeholder" style="<?= !empty($siswa['foto']) ? 'display:none;' : ''; ?>">
                    <span>Foto belum diunggah</span>
                </div>
                <p class="detail-photo-caption">
                    <?= !empty($siswa['foto']) ? 'Foto ' . htmlspecialchars($siswa['nama_lengkap'], ENT_QUOTES, 'UTF-8') : 'Foto belum diunggah'; ?>
                </p>
            </div>
        </div>

        <!-- Tab 5: Informasi Tambahan -->
        <div class="tab-pane" data-tab="tambahan">
            <div class="table-responsive">
                <table class="detail-table">
                    <tr>
                        <th>Tanggal Masuk</th>
                        <td><?= isset($siswa['tanggal_masuk']) ? date('d M Y', strtotime($siswa['tanggal_masuk'])) : '-'; ?></td>
                    </tr>
                    <tr>
                        <th>Status</th>
                        <td>
                            <span class="badge badge-<?= $siswa['status'] === 'aktif' ? 'success' : ($siswa['status'] === 'alumni' ? 'secondary' : 'warning'); ?>">
                                <?= ucfirst($siswa['status']); ?>
                            </span>
                        </td>
                    </tr>
                    <tr>
                        <th>Terakhir Update</th>
                        <td><?= isset($siswa['updated_at']) ? date('d M Y H:i', strtotime($siswa['updated_at'])) : '-'; ?></td>
                    </tr>
                </table>
            </div>
        </div>
</div>
</div>

<!-- JavaScript untuk Tab Navigation -->
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const detailPage = document.querySelector('.detail-page');
        if (!detailPage) return;

        const tabButtons = detailPage.querySelectorAll('.tab-btn');
        const tabPanes = detailPage.querySelectorAll('.tab-pane');

        tabButtons.forEach(button => {
            button.addEventListener('click', function() {
                const targetTab = this.getAttribute('data-tab');

                // Hapus active dari semua tab
                tabButtons.forEach(btn => btn.classList.remove('active'));
                tabPanes.forEach(pane => pane.classList.remove('active'));

                // Tambah active ke yang dipilih
                this.classList.add('active');
                const targetPane = detailPage.querySelector(`.tab-pane[data-tab="${targetTab}"]`);
                if (targetPane) {
                    targetPane.classList.add('active');
                }
            });
        });

        // ── Hubungkan / putus akun ortu ─────────────────────────
        const siswaId = <?= (int) $siswa['id']; ?>;
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

        async function postOrtu(url, body) {
            const resp = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken,
                },
                body: JSON.stringify(body),
            });
            try {
                return await resp.json();
            } catch (e) {
                return { success: false, message: 'Response tidak valid.' };
            }
        }

        document.getElementById('btn-hubungkan-ortu')?.addEventListener('click', async function() {
            const sel = document.getElementById('sel-ortu-baru');
            const hub = document.getElementById('sel-hubungan');
            if (!sel?.value) { alert('Pilih akun ortu terlebih dahulu.'); return; }
            this.disabled = true;
            const json = await postOrtu(`/siswa/${siswaId}/ortu`, {
                user_id: sel.value,
                hubungan: hub?.value || 'ortu',
            });
            this.disabled = false;
            if (!json.success) { alert(json.message || 'Gagal.'); return; }
            location.reload();
        });

        document.querySelectorAll('.btn-putus-ortu').forEach(btn => {
            btn.addEventListener('click', async function() {
                if (!confirm('Putuskan hubungan akun ortu ini?')) return;
                const item = this.closest('.ortu-item');
                const userId = item?.dataset.userId;
                if (!userId) return;
                this.disabled = true;
                const json = await postOrtu(`/siswa/${siswaId}/ortu/hapus`, { user_id: userId });
                if (!json.success) {
                    this.disabled = false;
                    alert(json.message || 'Gagal.');
                    return;
                }
                location.reload();
            });
        });
    });
</script>

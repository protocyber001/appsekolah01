<div class="container mt-4">
    <!-- Page Header -->
    <div class="mb-4">
        <h1 class="h3 mb-2">📊 Laporan</h1>
    </div>

    <!-- Cards Grid -->
    <div class="row g-3 mb-4">
        <!-- Card 1: Laporan Siswa -->
        <div class="col-md-6 col-lg-3">
            <div class="card border-primary h-100 shadow-sm">
                <div class="card-body text-center">
                    <div class="fs-1 mb-2">👨‍🎓</div>
                    <h5 class="card-title">Data Siswa</h5>
                    <p class="card-text text-muted small">Rekap data siswa per kelas dan tahun ajaran</p>
                    <a href="<?= url('/laporan/siswa') ?>" class="btn btn-sm btn-primary">
                        Lihat Laporan
                    </a>
                </div>
            </div>
        </div>

        <!-- Card 2: Laporan Absensi -->
        <div class="col-md-6 col-lg-3">
            <div class="card border-success h-100 shadow-sm">
                <div class="card-body text-center">
                    <div class="fs-1 mb-2">📋</div>
                    <h5 class="card-title">Absensi</h5>
                    <p class="card-text text-muted small">Rekap kehadiran siswa per periode dan kelas</p>
                    <a href="<?= url('/laporan/absensi') ?>" class="btn btn-sm btn-success">
                        Lihat Laporan
                    </a>
                </div>
            </div>
        </div>

        <!-- Card 3: Laporan Nilai -->
        <div class="col-md-6 col-lg-3">
            <div class="card border-warning h-100 shadow-sm">
                <div class="card-body text-center">
                    <div class="fs-1 mb-2">📝</div>
                    <h5 class="card-title">Nilai & Raport</h5>
                    <p class="card-text text-muted small">Rekap nilai per mapel, kelas, dan semester</p>
                    <a href="<?= url('/laporan/nilai') ?>" class="btn btn-sm btn-warning">
                        Lihat Laporan
                    </a>
                </div>
            </div>
        </div>

        <!-- Card 4: Laporan SPP (Admin only) -->
        <?php if ($authUser['role'] === 'admin') : ?>
        <div class="col-md-6 col-lg-3">
            <div class="card border-info h-100 shadow-sm">
                <div class="card-body text-center">
                    <div class="fs-1 mb-2">💰</div>
                    <h5 class="card-title">SPP & Keuangan</h5>
                    <p class="card-text text-muted small">Rekap pembayaran dan tunggakan SPP</p>
                    <a href="<?= url('/laporan/spp') ?>" class="btn btn-sm btn-info">
                        Lihat Laporan
                    </a>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Card 5: Laporan Dinas Pendidikan (Admin only) -->
        <?php if ($authUser['role'] === 'admin') : ?>
        <div class="col-md-6 col-lg-3">
            <div class="card border-danger h-100 shadow-sm">
                <div class="card-body text-center">
                    <div class="fs-1 mb-2">🏛️</div>
                    <h5 class="card-title">Laporan Dinas</h5>
                    <p class="card-text text-muted small">Rekap siswa, akademik, &amp; kehadiran untuk Dinas Pendidikan</p>
                    <a href="<?= url('/laporan/dinas') ?>" class="btn btn-sm btn-danger">
                        Lihat Laporan
                    </a>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Quick Filter -->
    <div class="card shadow-sm">
        <div class="card-header bg-light">
            <h6 class="mb-0">Akses Cepat Filter</h6>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-2" id="filter-laporan-form">
                <div class="col-md-3">
                    <label class="form-label">Tahun Ajaran <span class="text-danger required-flag">*</span></label>
                    <select name="tahun_ajaran_id" id="tahun-ajaran-select" class="form-select form-select-sm">
                        <option value="">-- Pilih Tahun Ajaran --</option>
                        <?php foreach ($tahunAjaranList as $ta) : ?>
                            <?php
                                $isActive = isset($ta['is_active']) && $ta['is_active'];
                                $activeLabel = $isActive ? ' ✓ (Aktif)' : '';
                            ?>
                            <option value="<?= htmlspecialchars($ta['id'], ENT_QUOTES) ?>">
                                <?= htmlspecialchars($ta['tahun'], ENT_QUOTES) ?> - Semester <?= htmlspecialchars($ta['semester'], ENT_QUOTES) ?><?= htmlspecialchars($activeLabel) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <small class="text-danger d-none" id="tahun-error">Tahun Ajaran wajib dipilih jika Nama Siswa tidak diisi</small>
                </div>

                <div class="col-md-2">
                    <label class="form-label">Kelas <span class="text-danger required-flag">*</span></label>
                    <select name="kelas_id" id="kelas-select" class="form-select form-select-sm">
                        <option value="">-- Pilih Kelas --</option>
                        <?php foreach ($kelasList as $kelas) : ?>
                            <option value="<?= htmlspecialchars($kelas['id'], ENT_QUOTES) ?>">
                                <?= htmlspecialchars($kelas['nama_kelas'], ENT_QUOTES) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <small class="text-danger d-none" id="kelas-error">Kelas wajib dipilih jika Nama Siswa tidak diisi</small>
                </div>

                <div class="col-md-2">
                    <label class="form-label">Nama Siswa <span class="text-muted">(min. 3 karakter)</span></label>
                    <input type="text" name="nama_siswa" id="nama-siswa-input" class="form-control form-control-sm" placeholder="Cari nama...">
                    <small class="text-muted d-none" id="nama-info">Jika diisi, Tahun Ajaran dan Kelas tidak wajib</small>
                </div>

                <div class="col-md-3">
                    <label class="form-label">&nbsp;</label>
                    <button type="submit" name="redirect_to" value="siswa" class="btn btn-sm btn-primary w-100">
                        📊 Data Siswa
                    </button>
                </div>

                <div class="col-md-3">
                    <label class="form-label">&nbsp;</label>
                    <button type="submit" name="redirect_to" value="absensi" class="btn btn-sm btn-success w-100">
                        📋 Absensi
                    </button>
                </div>

                <div class="col-md-3">
                    <label class="form-label">&nbsp;</label>
                    <button type="submit" name="redirect_to" value="nilai" class="btn btn-sm btn-warning w-100">
                        📝 Nilai
                    </button>
                </div>

                <?php if ($authUser['role'] === 'admin') : ?>
                <div class="col-md-3">
                    <label class="form-label">&nbsp;</label>
                    <button type="submit" name="redirect_to" value="spp" class="btn btn-sm btn-info w-100">
                        💰 SPP
                    </button>
                </div>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <!-- Script untuk validasi dinamis filter -->
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const form = document.getElementById('filter-laporan-form');
        const tahunSelect = document.getElementById('tahun-ajaran-select');
        const kelasSelect = document.getElementById('kelas-select');
        const namaSiswaInput = document.getElementById('nama-siswa-input');
        const tahunError = document.getElementById('tahun-error');
        const kelasError = document.getElementById('kelas-error');
        const namaInfo = document.getElementById('nama-info');
        const requiredFlags = document.querySelectorAll('.required-flag');

        // Fungsi untuk update validasi
        function updateValidation() {
            const namaSiswa = (namaSiswaInput.value || '').trim();
            const hasValidName = namaSiswa.length >= 3;

            if (hasValidName) {
                // Jika nama siswa >= 3 karakter, Tahun dan Kelas tidak wajib
                tahunSelect.removeAttribute('required');
                kelasSelect.removeAttribute('required');
                tahunError.classList.add('d-none');
                kelasError.classList.add('d-none');
                namaInfo.classList.remove('d-none');
                requiredFlags.forEach(flag => flag.classList.add('d-none'));
            } else {
                // Jika nama siswa tidak diisi atau < 3 karakter, Tahun dan Kelas wajib
                tahunSelect.setAttribute('required', 'required');
                kelasSelect.setAttribute('required', 'required');
                namaInfo.classList.add('d-none');
                requiredFlags.forEach(flag => flag.classList.remove('d-none'));
            }
        }

        // Event listener untuk input nama siswa
        namaSiswaInput.addEventListener('input', updateValidation);
        namaSiswaInput.addEventListener('change', updateValidation);

        // Validasi custom saat submit
        form.addEventListener('submit', function(e) {
            const namaSiswa = (namaSiswaInput.value || '').trim();
            const tahunValue = tahunSelect.value;
            const kelasValue = kelasSelect.value;
            const hasValidName = namaSiswa.length >= 3;

            // Validasi rules:
            // 1. Jika nama siswa >= 3 karakter: submit boleh
            // 2. Jika nama siswa < 3 karakter: Tahun dan Kelas harus diisi
            if (!hasValidName && (!tahunValue || !kelasValue)) {
                e.preventDefault();
                if (!tahunValue) {
                    tahunError.classList.remove('d-none');
                }
                if (!kelasValue) {
                    kelasError.classList.remove('d-none');
                }
                return false;
            }

            // Clear errors jika valid
            tahunError.classList.add('d-none');
            kelasError.classList.add('d-none');
        });

        // Jalankan sekali saat load
        updateValidation();
    });
    </script>


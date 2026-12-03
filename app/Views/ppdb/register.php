<?php
/**
 * View: Form Pendaftaran Calon Siswa
 * Path: app/Views/ppdb/register.php
 *
 * Data from controller:
 * - $registrationOpen: bool - apakah periode pendaftaran masih buka
 * - $seleksi: array - periode seleksi yang aktif
* - $tahunAjaran: array - metadata tahun ajaran untuk periode seleksi yang dipakai
 * - $flash: string - pesan flash (success/error)
 */
?>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <!-- Header -->
            <div class="card card-header-primary mb-4">
                <div class="card-body text-center">
                    <h2 class="card-title mb-2">Pendaftaran Siswa Baru</h2>
                    <p class="card-subtitle">Penerimaan Peserta Didik Baru (PPDB)</p>
                </div>
            </div>

            <!-- Info Periode Aktif -->
            <?php if (!empty($seleksi)): ?>
            <div class="alert alert-info border-0 mb-4 py-3">
                <div class="d-flex align-items-start gap-3">
                    <span style="font-size:1.6rem; line-height:1;">📋</span>
                    <div class="flex-grow-1">
                        <div class="fw-bold mb-1" style="font-size:1.05rem;">
                            <?= htmlspecialchars($seleksi['nama'] ?? 'Periode Seleksi'); ?>
                        </div>
                        <div class="small text-muted mb-1">
                            Tahun Ajaran
                            <strong><?= htmlspecialchars($tahunAjaran['tahun'] ?? ($tahunAjaran['nama'] ?? '')); ?></strong>
                        </div>
                        <div class="small">
                            <i class="fas fa-calendar-alt me-1"></i>
                            <?= date('d M Y', strtotime($seleksi['tanggal_mulai'])); ?>
                            &ndash;
                            <?= date('d M Y', strtotime($seleksi['tanggal_selesai'])); ?>
                            <?php if ($registrationOpen): ?>
                                <span class="badge bg-success ms-2">Sedang Dibuka</span>
                            <?php else: ?>
                                <span class="badge bg-secondary ms-2">Ditutup</span>
                            <?php endif; ?>
                        </div>
                        <?php if (!empty($seleksi['keterangan'])): ?>
                        <div class="small text-muted mt-1">
                            <i class="fas fa-info-circle me-1"></i>
                            <?= htmlspecialchars($seleksi['keterangan']); ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Status Periode -->
            <?php if (!$registrationOpen): ?>
            <div class="alert alert-warning" role="alert">
                <i class="fas fa-info-circle"></i>
                <strong>Informasi:</strong> <?= htmlspecialchars($registrationInfoMessage ?? 'Periode pendaftaran berikut belum tersedia.', ENT_QUOTES, 'UTF-8'); ?>
            </div>
            <?php endif; ?>

            <!-- Form Pendaftaran -->
            <?php if ($registrationOpen): ?>
            <div class="card card-body">
                <form id="formRegister" method="POST" action="/ppdb/register" novalidate>
                    <!-- CSRF Token -->
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? ''); ?>" />

                    <!-- Tahun Ajaran (Hidden) -->
                    <input type="hidden" name="tahun_ajaran_id" value="<?= htmlspecialchars($tahunAjaran['id'] ?? ''); ?>" />

                    <!-- Email -->
                    <div class="mb-3">
                        <label for="email" class="form-label fw-bold">Email <span class="text-danger">*</span></label>
                        <input 
                            type="email" 
                            class="form-control form-control-lg" 
                            id="email" 
                            name="email" 
                            placeholder="nama@example.com"
                            required
                            <?= $registrationOpen ? '' : 'disabled'; ?>
                        />
                        <small class="text-muted d-block mt-1">Email akan digunakan untuk login dan verifikasi akun</small>
                        <div class="invalid-feedback" id="error-email"></div>
                    </div>

                    <!-- Password -->
                    <div class="mb-3">
                        <label for="password" class="form-label fw-bold">Password <span class="text-danger">*</span></label>
                        <input 
                            type="password" 
                            class="form-control form-control-lg" 
                            id="password" 
                            name="password" 
                            placeholder="Minimal 8 karakter"
                            required
                            <?= $registrationOpen ? '' : 'disabled'; ?>
                        />
                        <small class="text-muted d-block mt-1">Minimal 8 karakter, gabungan huruf besar, kecil, dan angka</small>
                        <div class="invalid-feedback" id="error-password"></div>
                    </div>

                    <!-- Konfirmasi Password -->
                    <div class="mb-3">
                        <label for="password_confirmation" class="form-label fw-bold">Konfirmasi Password <span class="text-danger">*</span></label>
                        <input 
                            type="password" 
                            class="form-control form-control-lg" 
                            id="password_confirmation" 
                            name="password_confirmation" 
                            placeholder="Ulangi password"
                            required
                            <?= $registrationOpen ? '' : 'disabled'; ?>
                        />
                        <div class="invalid-feedback" id="error-password_confirmation"></div>
                    </div>

                    <hr class="my-4" />

                    <!-- Nama Lengkap -->
                    <div class="mb-3">
                        <label for="nama_lengkap" class="form-label fw-bold">Nama Lengkap <span class="text-danger">*</span></label>
                        <input 
                            type="text" 
                            class="form-control form-control-lg" 
                            id="nama_lengkap" 
                            name="nama_lengkap" 
                            placeholder="Nama lengkap sesuai KTP/Akta Kelahiran"
                            required
                            <?= $registrationOpen ? '' : 'disabled'; ?>
                        />
                        <div class="invalid-feedback" id="error-nama_lengkap"></div>
                    </div>

                    <!-- Jenis Kelamin -->
                    <div class="mb-3">
                        <label class="form-label fw-bold">Jenis Kelamin <span class="text-danger">*</span></label>
                        <div class="d-flex gap-3">
                            <div class="form-check">
                                <input 
                                    class="form-check-input" 
                                    type="radio" 
                                    id="jk_laki" 
                                    name="jenis_kelamin" 
                                    value="L" 
                                    required
                                    <?= $registrationOpen ? '' : 'disabled'; ?>
                                />
                                <label class="form-check-label" for="jk_laki">Laki-laki</label>
                            </div>
                            <div class="form-check">
                                <input 
                                    class="form-check-input" 
                                    type="radio" 
                                    id="jk_perempuan" 
                                    name="jenis_kelamin" 
                                    value="P" 
                                    required
                                    <?= $registrationOpen ? '' : 'disabled'; ?>
                                />
                                <label class="form-check-label" for="jk_perempuan">Perempuan</label>
                            </div>
                        </div>
                        <div class="invalid-feedback" id="error-jenis_kelamin" style="display:block;"></div>
                    </div>

                    <!-- Tempat Lahir Location Selector -->
                    <div class="mb-3">
                        <label for="provinsi_lahir" class="form-label fw-bold">Provinsi Tempat Lahir</label>
                        <select 
                            class="form-select form-select-lg" 
                            id="provinsi_lahir" 
                            name="provinsi_lahir"
                            <?= $registrationOpen ? '' : 'disabled'; ?>
                        >
                            <option value="">-- Pilih Provinsi --</option>
                        </select>
                        <input type="hidden" id="provinsi_lahir_code" name="provinsi_lahir_code" />
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="kabupaten_lahir" class="form-label fw-bold">Kabupaten/Kota</label>
                            <select 
                                class="form-select form-select-lg" 
                                id="kabupaten_lahir" 
                                name="kabupaten_lahir"
                                <?= $registrationOpen ? '' : 'disabled'; ?>
                            >
                                <option value="">-- Pilih Kabupaten --</option>
                            </select>
                            <input type="hidden" id="kabupaten_lahir_code" name="kabupaten_lahir_code" />
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="kecamatan_lahir" class="form-label fw-bold">Kecamatan</label>
                            <select 
                                class="form-select form-select-lg" 
                                id="kecamatan_lahir" 
                                name="kecamatan_lahir"
                                <?= $registrationOpen ? '' : 'disabled'; ?>
                            >
                                <option value="">-- Pilih Kecamatan --</option>
                            </select>
                            <input type="hidden" id="kecamatan_lahir_code" name="kecamatan_lahir_code" />
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="desa_lahir" class="form-label fw-bold">Desa/Kelurahan</label>
                        <select 
                            class="form-select form-select-lg" 
                            id="desa_lahir" 
                            name="desa_lahir"
                            <?= $registrationOpen ? '' : 'disabled'; ?>
                        >
                            <option value="">-- Pilih Desa --</option>
                        </select>
                        <input type="hidden" id="desa_lahir_code" name="desa_lahir_code" />
                    </div>

                    <div class="mb-3">
                        <label for="tanggal_lahir" class="form-label fw-bold">Tanggal Lahir <span class="text-danger">*</span></label>
                        <input 
                            type="date" 
                            class="form-control form-control-lg" 
                            id="tanggal_lahir" 
                            name="tanggal_lahir" 
                            required
                            <?= $registrationOpen ? '' : 'disabled'; ?>
                        />
                        <div class="invalid-feedback" id="error-tanggal_lahir"></div>
                    </div>

                    <!-- Agama -->
                    <div class="mb-3">
                        <label for="agama" class="form-label fw-bold">Agama</label>
                        <select class="form-select form-select-lg" id="agama" name="agama" <?= $registrationOpen ? '' : 'disabled'; ?>>
                            <option value="">-- Pilih Agama --</option>
                            <option value="Islam">Islam</option>
                            <option value="Kristen">Kristen Protestan</option>
                            <option value="Katolik">Kristen Katolik</option>
                            <option value="Hindu">Hindu</option>
                            <option value="Buddha">Buddha</option>
                            <option value="Konghucu">Konghucu</option>
                            <option value="Lainnya">Lainnya</option>
                        </select>
                        <div class="invalid-feedback" id="error-agama"></div>
                    </div>

                    <!-- No HP -->
                    <div class="mb-3">
                        <label for="no_hp" class="form-label fw-bold">Nomor HP <span class="text-danger">*</span></label>
                        <input 
                            type="tel" 
                            class="form-control form-control-lg" 
                            id="no_hp" 
                            name="no_hp" 
                            placeholder="08xxxxxxxxxx atau +62xxxxxxxxxx"
                            required
                            <?= $registrationOpen ? '' : 'disabled'; ?>
                        />
                        <small class="text-muted d-block mt-1">Akan digunakan untuk komunikasi penting terkait PPDB</small>
                        <div class="invalid-feedback" id="error-no_hp"></div>
                    </div>

                    <!-- Provinsi Domisili Location Selector -->
                    <div class="mb-3">
                        <label for="provinsi_domisili_code" class="form-label fw-bold">Provinsi Domisili <span class="text-danger">*</span></label>
                        <select 
                            class="form-select form-select-lg" 
                            id="provinsi_domisili_code" 
                            name="provinsi_domisili"
                            required
                            <?= $registrationOpen ? '' : 'disabled'; ?>
                        >
                            <option value="">-- Pilih Provinsi --</option>
                        </select>
                        <div class="invalid-feedback" id="error-provinsi_domisili"></div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="kota_domisili_code" class="form-label fw-bold">Kabupaten/Kota Domisili <span class="text-danger">*</span></label>
                            <select 
                                class="form-select form-select-lg" 
                                id="kota_domisili_code" 
                                name="kota_domisili"
                                required
                                <?= $registrationOpen ? '' : 'disabled'; ?>
                            >
                                <option value="">-- Pilih Kabupaten --</option>
                            </select>
                            <div class="invalid-feedback" id="error-kota_domisili"></div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="kecamatan_domisili_code" class="form-label fw-bold">Kecamatan Domisili <span class="text-danger">*</span></label>
                            <select 
                                class="form-select form-select-lg" 
                                id="kecamatan_domisili_code" 
                                name="kecamatan_domisili"
                                required
                                <?= $registrationOpen ? '' : 'disabled'; ?>
                            >
                                <option value="">-- Pilih Kecamatan --</option>
                            </select>
                            <div class="invalid-feedback" id="error-kecamatan_domisili"></div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="desa_domisili_code" class="form-label fw-bold">Desa/Kelurahan Domisili <span class="text-danger">*</span></label>
                        <select 
                            class="form-select form-select-lg" 
                            id="desa_domisili_code" 
                            name="desa_domisili"
                            required
                            <?= $registrationOpen ? '' : 'disabled'; ?>
                        >
                            <option value="">-- Pilih Desa --</option>
                        </select>
                        <div class="invalid-feedback" id="error-desa_domisili"></div>
                    </div>

                    <!-- Alamat -->
                    <div class="mb-3">
                        <label for="alamat" class="form-label fw-bold">Alamat Lengkap</label>
                        <textarea 
                            class="form-control form-control-lg" 
                            id="alamat" 
                            name="alamat" 
                            rows="3" 
                            placeholder="Jl. ..., RT/RW ..., Kelurahan, Kecamatan, Kota"
                            <?= $registrationOpen ? '' : 'disabled'; ?>
                        ></textarea>
                        <div class="invalid-feedback" id="error-alamat"></div>
                    </div>

                    <!-- Hidden koordinat domisili -->
                    <input type="hidden" id="lat_domisili" name="lat_domisili" value="" />
                    <input type="hidden" id="lon_domisili" name="lon_domisili" value="" />

                    <!-- Peta Interaktif Domisili -->
                    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
                    <div class="mb-3 mt-2">
                        <label class="form-label fw-bold">Lokasi Domisili di Peta</label>
                        <div class="input-group mb-2">
                            <input
                                type="text"
                                id="domisili-map-search"
                                class="form-control form-control-sm"
                                placeholder="Cari alamat / nama tempat..."
                                autocomplete="off"
                                <?= $registrationOpen ? '' : 'disabled'; ?>
                            >
                            <button
                                type="button"
                                class="btn btn-sm btn-outline-secondary"
                                id="domisili-map-search-btn"
                                <?= $registrationOpen ? '' : 'disabled'; ?>
                            >
                                <i class="fas fa-search"></i>
                            </button>
                            <button
                                type="button"
                                class="btn btn-sm btn-outline-info"
                                id="domisili-map-gps-btn"
                                title="Gunakan lokasi GPS"
                                <?= $registrationOpen ? '' : 'disabled'; ?>
                            >
                                <i class="fas fa-crosshairs"></i>
                            </button>
                            <button
                                type="button"
                                class="btn btn-sm btn-outline-primary"
                                id="domisili-map-route-btn"
                                title="Tampilkan rute menuju sekolah"
                                <?= $registrationOpen ? '' : 'disabled'; ?>
                            >
                                <i class="fas fa-route"></i> Rute
                            </button>
                        </div>
                        <div id="domisili-map-dropdown" class="list-group" style="display:none;position:absolute;z-index:9999;max-width:500px;"></div>
                        <div
                            id="domisili-map"
                            data-sekolah-lat="<?= htmlspecialchars((string) ($sekolahLat ?? 0), ENT_QUOTES, 'UTF-8'); ?>"
                            data-sekolah-lon="<?= htmlspecialchars((string) ($sekolahLon ?? 0), ENT_QUOTES, 'UTF-8'); ?>"
                            data-sekolah-nama="<?= htmlspecialchars((string) ($sekolahNama ?? 'Sekolah'), ENT_QUOTES, 'UTF-8'); ?>"
                            style="height:300px;border-radius:8px;border:1px solid #dee2e6;"
                        ></div>
                        <div class="mt-1 d-flex align-items-center gap-2 flex-wrap">
                            <span class="text-muted small">
                                <i class="fas fa-map-pin"></i>
                                Koordinat: <strong id="domisili-coords-display">Belum diatur</strong>
                            </span>
                            <div id="geocode-status" class="form-text" style="display:none"></div>
                        </div>
                        <div id="domisili-route-info" style="display:none;margin-top:6px;padding:6px 10px;background:#eaf4fd;border:1px solid #b8d9f0;border-radius:6px;font-size:13px;"></div>
                        <div class="form-text">Klik peta atau geser marker untuk mengubah koordinat.</div>
                    </div>

                    <!-- No KK -->
                    <div class="mb-3">
                        <label for="no_kk" class="form-label fw-bold">Nomor Kartu Keluarga</label>
                        <input 
                            type="text" 
                            class="form-control form-control-lg" 
                            id="no_kk" 
                            name="no_kk" 
                            placeholder="16 digit nomor KK"
                            <?= $registrationOpen ? '' : 'disabled'; ?>
                        />
                        <div class="invalid-feedback" id="error-no_kk"></div>
                    </div>

                    <hr class="my-4" />

                    <!-- Terms Checkbox -->
                    <div class="form-check mb-4">
                        <input 
                            class="form-check-input" 
                            type="checkbox" 
                            id="setuju" 
                            name="setuju" 
                            required
                            <?= $registrationOpen ? '' : 'disabled'; ?>
                        />
                        <label class="form-check-label" for="setuju">
                            Saya menyetujui <a href="#" target="_blank">syarat dan ketentuan</a> pendaftaran PPDB
                        </label>
                    </div>
                    <div class="invalid-feedback" id="error-setuju"></div>

                    <!-- Submit Button -->
                    <button 
                        type="submit" 
                        class="btn btn-primary btn-lg w-100" 
                        id="btnSubmit"
                        <?= $registrationOpen ? '' : 'disabled'; ?>
                    >
                        <i class="fas fa-pencil-alt"></i> Daftar Sekarang
                    </button>

                    <!-- Login Link -->
                    <p class="text-center mt-3">
                        Sudah terdaftar? <a href="<?= url('/ppdb/login'); ?>">Masuk di sini</a>
                    </p>
                </form>
            </div>
            <?php endif; ?>

            <!-- Info Box -->
            <div class="card card-info mt-4">
                <div class="card-body">
                    <h6 class="card-subtitle mb-2"><i class="fas fa-lightbulb"></i> Informasi Pendaftaran</h6>
                    <?php if ($registrationOpen): ?>
                    <p class="small mb-2">
                        <strong>Periode Pendaftaran:</strong><br>
                        <?= date('d-m-Y', strtotime($seleksi['tanggal_mulai'] ?? '')); ?> 
                        s/d 
                        <?= date('d-m-Y', strtotime($seleksi['tanggal_selesai'] ?? '')); ?>
                    </p>
                    <p class="small mb-2">
                        <strong>Pengumuman Hasil:</strong><br>
                        <?= date('d-m-Y H:i', strtotime($seleksi['tanggal_pengumuman'] ?? '')); ?>
                    </p>
                    <?php endif; ?>
                    <p class="small">
                        <strong>Catatan:</strong> Pastikan data yang anda isi sudah benar. Verifikasi email diperlukan sebelum melanjutkan ke tahap berikutnya.
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>
<style>
/* Form Styling - Standardized Fonts */
#formRegister {
    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
    font-size: 1rem;
    line-height: 1.5;
}

#formRegister .form-label {
    font-weight: 600;
    font-size: 0.95rem;
    margin-bottom: 0.5rem;
    color: #333;
}

#formRegister .form-control,
#formRegister .form-select {
    font-family: inherit;
    font-size: 0.98rem;
    line-height: 1.5;
}

#formRegister .form-control-lg,
#formRegister .form-select-lg {
    font-size: 1rem;
    padding: 0.75rem 1rem;
}

#formRegister .invalid-feedback,
#formRegister .text-muted,
#formRegister .form-text {
    font-size: 0.85rem;
}

#formRegister button {
    font-weight: 600;
    font-size: 1rem;
}

#formRegister a {
    text-decoration: none;
    color: #0066cc;
}

#formRegister a:hover {
    text-decoration: underline;
}
</style>


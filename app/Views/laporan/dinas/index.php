<div class="container mt-4">
    <!-- Header -->
    <div class="mb-4">
        <a href="<?= url('/laporan') ?>" class="btn btn-sm btn-secondary">← Kembali</a>
        <h1 class="h3 d-inline-block ms-2">🏛️ Laporan Dinas Pendidikan</h1>
    </div>

    <div class="alert alert-info mb-4">
        <strong>Informasi:</strong> Halaman ini menyediakan laporan rekap yang diperlukan untuk pelaporan ke Dinas Pendidikan. Data dapat diexport ke <strong>PDF</strong>, <strong>Excel</strong>, maupun <strong>CSV</strong>.
    </div>

    <!-- Cards -->
    <div class="row g-4">

        <!-- Card 1: Rekap Siswa -->
        <div class="col-md-4">
            <div class="card border-primary h-100 shadow-sm">
                <div class="card-body text-center">
                    <div class="fs-1 mb-2">👨‍🎓</div>
                    <h5 class="card-title">Rekap Jumlah Siswa</h5>
                    <p class="card-text text-muted small">
                        Data jumlah siswa laki-laki dan perempuan per kelas,
                        per tingkat, dan total keseluruhan.
                    </p>
                    <a href="<?= url('/laporan/dinas/rekap-siswa') ?>" class="btn btn-primary btn-sm mt-2">
                        📊 Buka Laporan
                    </a>
                </div>
            </div>
        </div>

        <!-- Card 2: Rekap Akademik -->
        <div class="col-md-4">
            <div class="card border-success h-100 shadow-sm">
                <div class="card-body text-center">
                    <div class="fs-1 mb-2">📝</div>
                    <h5 class="card-title">Rekap Akademik</h5>
                    <p class="card-text text-muted small">
                        Rata-rata nilai per kelas, persentase kelulusan,
                        dan ringkasan akademik per semester.
                    </p>
                    <a href="<?= url('/laporan/dinas/rekap-akademik') ?>" class="btn btn-success btn-sm mt-2">
                        📊 Buka Laporan
                    </a>
                </div>
            </div>
        </div>

        <!-- Card 3: Rekap Kehadiran -->
        <div class="col-md-4">
            <div class="card border-warning h-100 shadow-sm">
                <div class="card-body text-center">
                    <div class="fs-1 mb-2">📋</div>
                    <h5 class="card-title">Rekap Kehadiran</h5>
                    <p class="card-text text-muted small">
                        Total kehadiran, sakit, izin, dan alpa per kelas
                        per bulan atau keseluruhan tahun ajaran.
                    </p>
                    <a href="<?= url('/laporan/dinas/rekap-kehadiran') ?>" class="btn btn-warning btn-sm mt-2">
                        📊 Buka Laporan
                    </a>
                </div>
            </div>
        </div>

    </div>
</div>

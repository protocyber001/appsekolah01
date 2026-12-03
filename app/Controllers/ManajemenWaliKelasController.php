<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════════
 * ManajemenWaliKelasController – Kelola Wali Kelas (Homeroom Teacher)
 * ═══════════════════════════════════════════════════════════════════════════════
 * Menangani CRUD operasi wali kelas untuk role admin.
 *
 * ATURAN:
 * ✗ Tidak ada query SQL di file ini
 * ✗ Tidak ada HTML output langsung
 * ✓ Semua query via WaliKelasModel
 * ✓ Semua output via view() atau Response::json()
 * ═══════════════════════════════════════════════════════════════════════════════
 */
class ManajemenWaliKelasController extends Controller
{
    private WaliKelasModel $model;
    private GuruModel $guruModel;
    private KelasModel $kelasModel;
    private TahunAjaranModel $tahunAjaranModel;
    public function __construct()
    {
        $this->model = new WaliKelasModel();
        $this->guruModel = new GuruModel();
        $this->kelasModel = new KelasModel();
        $this->tahunAjaranModel = new TahunAjaranModel();
    }

    private function getGuruDisplayName(array|false $guru, int $guruId = 0): string
    {
        if (is_array($guru)) {
            $name = trim((string) ($guru['nama_lengkap'] ?? $guru['nama'] ?? ''));
            if ($name !== '') {
                return $name;
            }
        }

        if ($guruId > 0) {
            $guruDetail = $this->guruModel->findByIdWithDetail($guruId);
            if ($guruDetail) {
                $name = trim((string) ($guruDetail['nama_lengkap'] ?? $guruDetail['nama'] ?? ''));
                if ($name !== '') {
                    return $name;
                }
            }
        }

        return 'Guru';
    }

    /**
     * Halaman daftar wali kelas
     * Route: GET /manajemen/wali-kelas
     */
    public function index(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        // Get filter params
        $tahunAjaranId = (int) $this->getQuery('tahun_ajaran_id', 0);
        $kelasId = (int) $this->getQuery('kelas_id', 0);
        // Get data
        $filter = [];
        if ($tahunAjaranId > 0) {
            $filter['tahun_ajaran_id'] = $tahunAjaranId;
        }
        if ($kelasId > 0) {
            $filter['kelas_id'] = $kelasId;
        }

        $waliKelasList = $this->model->getAll($filter);
        $tahunAjaranList = $this->tahunAjaranModel->getAll();
        $kelasList = $this->kelasModel->getAll();
        $tahunAjaranAktif = $this->tahunAjaranModel->getAktif();
        $this->view('manajemen/wali-kelas/index', [
            'title' => '📚 Kelola Wali Kelas',
            'waliKelasList' => $waliKelasList,
            'tahunAjaranList' => $tahunAjaranList,
            'kelasList' => $kelasList,
            'tahunAjaranAktif' => $tahunAjaranAktif,
            'filterTahunAjaranId' => $tahunAjaranId,
            'filterKelasId' => $kelasId,
            'flash' => $this->getFlash('success') ?? $this->getFlash('error'),
            'breadcrumbs' => [
                ['label' => 'Kelola Wali Kelas', 'url' => null],
            ],
        ], []);
    }

    /**
     * Halaman form tambah wali kelas
     * Route: GET /manajemen/wali-kelas/tambah
     */
    public function create(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $guruList = $this->guruModel->getAllWithMapel();
        $allKelasList = $this->kelasModel->getAll();
        $tahunAjaranList = $this->tahunAjaranModel->getAll();
        $tahunAjaranAktif = $this->tahunAjaranModel->getAktif();
        $assignedClassIdsByTahunAjaran = $this->model->getAssignedClassIdsByTahunAjaran();
        $selectedTahunAjaranId = (int) ($tahunAjaranAktif['id'] ?? 0);
        $assignedClassIds = $assignedClassIdsByTahunAjaran[$selectedTahunAjaranId] ?? [];
        $kelasList = array_values(
            array_filter(
                $allKelasList,
                static fn (array $kelas): bool => !in_array(
                    (int) $kelas['id'],
                    $assignedClassIds,
                    true
                )
            ),
        );
        $this->view('manajemen/wali-kelas/form', [
            'title' => '📝 Tambah Wali Kelas',
            'mode' => 'create',
            'guruList' => $guruList,
            'kelasList' => $kelasList,
            'allKelasList' => $allKelasList,
            'tahunAjaranList' => $tahunAjaranList,
            'tahunAjaranAktif' => $tahunAjaranAktif,
            'selectedTahunAjaranId' => $selectedTahunAjaranId,
            'assignedClassIdsByTahunAjaran' => $assignedClassIdsByTahunAjaran,
            'breadcrumbs' => [
                ['label' => 'Kelola Wali Kelas', 'url' => url('/manajemen/wali-kelas')],
                ['label' => 'Tambah Wali Kelas', 'url' => null],
            ],
        ], ['wali-kelas-form']);
    }

    /**
     * Proses simpan wali kelas baru
     * Route: POST /manajemen/wali-kelas
     */
    public function store(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $this->validateCsrf();
        // Get form data
        $guruId = (int) ($this->getPost('guru_id') ?? 0);
        $kelasId = (int) ($this->getPost('kelas_id') ?? 0);
        $tahunAjaranId = (int) ($this->getPost('tahun_ajaran_id') ?? 0);
        $mulaiTgl = trim($this->getPost('mulai_tgl', ''));
        // Validasi
        $errors = [];
        if ($guruId <= 0) {
            $errors['guru_id'] = 'Guru wajib dipilih';
        }
        if ($kelasId <= 0) {
            $errors['kelas_id'] = 'Kelas wajib dipilih';
        }
        if ($tahunAjaranId <= 0) {
            $errors['tahun_ajaran_id'] = 'Tahun Ajaran wajib dipilih';
        }
        if (empty($mulaiTgl)) {
            $errors['mulai_tgl'] = 'Tanggal mulai wajib diisi';
        }

        // Check STRICT constraint: 1 guru = 1 wali per tahun
        if (empty($errors)) {
            $conflict = $this->model->checkGuruTahunConflict($guruId, $tahunAjaranId);
            if ($conflict) {
                $guru = $this->guruModel->findById($guruId);
                $errors['guru_id'] = 'Guru {' . $this . '->getGuruDisplayName(' . $guru . ', '
                    . $guruId . ')} sudah menjadi wali kelas ' . $conflict['nama_kelas'] . 'untuk '
                    . 'tahun ini';
            }
        }

        if (empty($errors)) {
            $kelasConflict = $this->model->checkKelasTahunConflict($kelasId, $tahunAjaranId);
            if ($kelasConflict) {
                $errors['kelas_id'] = 'Kelas ' . $kelasConflict['nama_kelas'] . 'sudah memiliki '
                    . 'wali kelas aktif (' . $kelasConflict['guru_nama'] . ') untuk tahun ini';
            }
        }

        if (!empty($errors)) {
            http_response_code(422);
            $this->view('errors/validation', [
                'message' => '❌ Validasi gagal',
                'errors' => $errors,
                'backUrl' => url('/manajemen/wali-kelas/tambah'),
            ]);
            return;
        }

        // Create
        $id = $this->model->create([
            'guru_id' => $guruId,
            'kelas_id' => $kelasId,
            'tahun_ajaran_id' => $tahunAjaranId,
            'mulai_tgl' => $mulaiTgl,
        ]);
        if ($id) {
            $guru = $this->guruModel->findById($guruId);
            $kelas = $this->kelasModel->findById($kelasId);
            $guruName = $this->getGuruDisplayName($guru, $guruId);
            $kelasName = (string) ($kelas['nama_kelas'] ?? 'kelas terpilih');
            $this->setFlash(
                'success',
                "✅ Wali Kelas {$guruName} untuk {$kelasName} berhasil ditambahkan",
            );
            $this->redirect('/manajemen/wali-kelas');
        } else {
            http_response_code(500);
            $this->view('errors/validation', [
                'message' => '❌ Gagal menambahkan Wali Kelas',
                'backUrl' => url('/manajemen/wali-kelas/tambah'),
            ]);
        }
    }

    /**
     * Halaman form edit wali kelas
     * Route: GET /manajemen/wali-kelas/{id}/edit
     */
    public function edit(int $id): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $wali = $this->model->findById($id);
        if (!$wali) {
            http_response_code(404);
            $this->view('errors/404');
            return;
        }

        $guruList = $this->guruModel->getAllWithMapel();
        $kelasList = $this->kelasModel->getAll();
        $tahunAjaranList = $this->tahunAjaranModel->getAll();
        $this->view('manajemen/wali-kelas/form', [
            'title' => '✏️ Edit Wali Kelas',
            'mode' => 'edit',
            'wali' => $wali,
            'guruList' => $guruList,
            'kelasList' => $kelasList,
            'allKelasList' => $kelasList,
            'tahunAjaranList' => $tahunAjaranList,
            'selectedTahunAjaranId' => (int) $wali['tahun_ajaran_id'],
            'assignedClassIdsByTahunAjaran' => $this->model->getAssignedClassIdsByTahunAjaran(),
            'breadcrumbs' => [
                ['label' => 'Kelola Wali Kelas', 'url' => url('/manajemen/wali-kelas')],
                ['label' => 'Edit Wali Kelas', 'url' => null],
            ],
        ], ['wali-kelas-form']);
    }

    /**
     * Proses update wali kelas (ganti guru)
     * Route: POST /manajemen/wali-kelas/{id}/update
     */
    public function update(int $id): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $this->validateCsrf();
        $wali = $this->model->findById($id);
        if (!$wali) {
            http_response_code(404);
            return;
        }

        $guruIdBaru = (int) ($this->getPost('guru_id') ?? 0);
        // Validasi
        if ($guruIdBaru <= 0) {
            http_response_code(422);
            $this->view('errors/validation', [
                'message' => '❌ Guru wajib dipilih',
                'backUrl' => url("/manajemen/wali-kelas/{$id}/edit"),
            ]);
            return;
        }

        // Check conflict with new teacher
        if ($guruIdBaru !== $wali['guru_id']) {
            $conflict = $this->model->checkGuruTahunConflict(
                $guruIdBaru,
                $wali['tahun_ajaran_id'],
                $id,
            );
            if ($conflict) {
                $guru = $this->guruModel->findById($guruIdBaru);
                http_response_code(422);
                $this->view('errors/validation', [
                    'message' => '❌ Guru {' . $this . '->getGuruDisplayName(' . $guru . ', '
                        . $guruIdBaru . ')} sudah menjadi wali kelas ' . $conflict['nama_kelas']
                        . 'untuk tahun ini',
                    'backUrl' => url("/manajemen/wali-kelas/{$id}/edit"),
                ]);
                return;
            }
        }

        // Update
        $success = $this->model->update($id, ['guru_id' => $guruIdBaru]);
        if ($success) {
            $guru = $this->guruModel->findById($guruIdBaru);
            $this->setFlash('success', '✅ Wali Kelas berhasil diganti menjadi {' . $this
                . '->getGuruDisplayName(' . $guru . ', ' . $guruIdBaru . ')}');
            $this->redirect('/manajemen/wali-kelas');
        } else {
            http_response_code(500);
            $this->view('errors/validation', [
                'message' => '❌ Gagal mengubah Wali Kelas',
                'backUrl' => url("/manajemen/wali-kelas/{$id}/edit"),
            ]);
        }
    }

    /**
     * Proses hapus (soft delete) wali kelas
     * Route: POST /manajemen/wali-kelas/{id}/delete
     */
    public function delete(int $id): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $this->validateCsrf();
        $wali = $this->model->findById($id);
        if (!$wali) {
            http_response_code(404);
            return;
        }

        $success = $this->model->delete($id);
        if ($success) {
            $this->setFlash(
                'success',
                "✅ Wali Kelas {$wali['guru_nama']} berhasil dihapus dan disimpan di Gudang",
            );
            $this->redirect('/manajemen/wali-kelas');
        } else {
            http_response_code(500);
            $this->view('errors/validation', [
                'message' => '❌ Gagal menghapus Wali Kelas',
                'backUrl' => url('/manajemen/wali-kelas'),
            ]);
        }
    }

    /**
     * Restore wali kelas dari gudang (recycle bin)
     * Route: POST /manajemen/wali-kelas/{id}/restore
     */
    public function restore(int $id): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $this->validateCsrf();
        // Get from deleted records
        $wali = $this->model->findById($id);
        if (!$wali || $wali['deleted_at'] === null) {
            http_response_code(404);
            return;
        }

        $success = $this->model->restore($id);
        if ($success) {
            $this->setFlash('success', "✅ Wali Kelas {$wali['guru_nama']} berhasil dikembalikan");
            $this->redirect('/manajemen/wali-kelas');
        } else {
            http_response_code(500);
            $this->view('errors/validation', [
                'message' => '❌ Gagal mengembalikan Wali Kelas dari Gudang',
                'backUrl' => url('/manajemen/wali-kelas'),
            ]);
        }
    }
}

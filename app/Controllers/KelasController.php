<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * KelasController — CRUD Data Kelas
 * ═══════════════════════════════════════════════════════════════════════════
 * Menangani semua operasi terkait data kelas untuk role admin.
 *
 * ATURAN:
 * ✗ Tidak ada query SQL di file ini
 * ✗ Tidak ada HTML output langsung
 * ✓ Semua query via KelasModel
 * ✓ Semua output via view() atau Response::json()
 * ═══════════════════════════════════════════════════════════════════════════
*/

class KelasController extends Controller
{
    private KelasModel $model;
    public function __construct()
    {
        $this->model = new KelasModel();
    }

    /**
     * Halaman daftar kelas
     * Route: GET /kelas
*/
    public function index(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
// Ambil tahun ajaran aktif
        $tahunAjaranAktif = $this->model->getTahunAjaranAktif();
        $kelasList = $this->model->getAllWithJumlahSiswa(
            $tahunAjaranAktif ? $tahunAjaranAktif['id'] : null
        );
        $this->view('kelas/index', [
            'title'              => 'Data Kelas',
            'kelas'              => $kelasList,
            'tahun_ajaran_aktif' => $tahunAjaranAktif,
            'flash'              => $this->getFlash('success') ?? $this->getFlash('error'),
            'breadcrumbs'        => [
                ['label' => 'Data Kelas', 'url' => null]
            ],
        ], ['kelas']);
    }

    /**
     * Halaman form tambah kelas
     * Route: GET /kelas/tambah
*/
    public function create(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $this->view('kelas/create', [
            'title' => 'Tambah Kelas Baru',
            'breadcrumbs' => [
                ['label' => 'Data Kelas', 'url' => url('/kelas')],
                ['label' => 'Tambah Kelas', 'url' => null]
            ],
        ], ['kelas']);
    }

    /**
     * Proses simpan kelas baru
     * Route: POST /kelas/tambah
*/
    public function store(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $this->validateCsrf();
// Ambil data dari form
        $namaKelas = trim($this->getPost('nama_kelas', ''));
        $tingkat   = trim($this->getPost('tingkat', ''));
        $jurusan   = trim($this->getPost('jurusan', ''));
        $kapasitas = (int) $this->getPost('kapasitas', 30);
// Validasi server-side
        $errors = $this->validateKelasInput($namaKelas, $tingkat, $kapasitas);
// Cek duplikat nama_kelas + tingkat
        if (empty($errors['nama_kelas']) && empty($errors['tingkat'])) {
            if ($this->model->isDuplicate($namaKelas, $tingkat)) {
                $errors['nama_kelas'] = 'Kelas dengan nama dan tingkat yang sama sudah ada.';
            }
        }

        // Jika ada error
        if (!empty($errors)) {
            if ($this->isAjaxRequest()) {
                Response::error('Validasi gagal.', 422, $errors);
                return;
            }
            $_SESSION['flash_error'] = 'Validasi gagal: ' . implode(', ', $errors);
            $this->redirect('/kelas/tambah');
            return;
        }

        try {
            $kelasId = $this->model->create([
                'nama_kelas' => $namaKelas,
                'tingkat'    => $tingkat,
                'jurusan'    => !empty($jurusan) ? $jurusan : null,
                'kapasitas'  => $kapasitas,
            ]);
// Log kelas creation
            ActivityLogger::created('kelas', $kelasId, [
                'nama_kelas' => $namaKelas,
                'tingkat'    => $tingkat,
                'jurusan'    => $jurusan,
                'kapasitas'  => $kapasitas,
            ]);
            if ($this->isAjaxRequest()) {
                Response::success('Kelas berhasil ditambahkan.', ['id' => $kelasId], 201);
                return;
            }
            $_SESSION['flash_success'] = 'Kelas berhasil ditambahkan.';
            $this->redirect('/kelas');
        } catch (Exception $e) {
            error_log("KelasController::store error: " . $e->getMessage());
            if ($this->isAjaxRequest()) {
                Response::error('Gagal menyimpan data kelas.', 500);
                return;
            }
            $_SESSION['flash_error'] = 'Gagal menyimpan data kelas.';
            $this->redirect('/kelas/tambah');
        }
    }

    /**
     * Halaman detail kelas
     * Route: GET /kelas/{id}
*/
    public function show(int $id): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $kelas = $this->model->findById($id);
        if (!$kelas) {
            $_SESSION['flash_error'] = 'Kelas tidak ditemukan.';
            $this->redirect('/kelas');
            return;
        }

        // Ambil tahun ajaran aktif
        $tahunAjaranAktif = $this->model->getTahunAjaranAktif();
        $tahunAjaranId = $tahunAjaranAktif ? $tahunAjaranAktif['id'] : null;
        // Ambil siswa berdasarkan tahun ajaran aktif
        $siswaList   = $this->model->getSiswaByKelas($id, $tahunAjaranId);
        $jumlahSiswa = count($siswaList);

        // Ambil wali kelas sekarang
        $waliKelas = null;
        if ($tahunAjaranId) {
            $pdo = $this->model->getPdo();
            $stmt = $pdo->prepare("
                SELECT wk.id, wk.guru_id, u.nama_lengkap, u.email, g.no_hp as no_hp_guru
                FROM wali_kelas wk
                JOIN guru g ON g.id = wk.guru_id
                JOIN users u ON u.id = g.user_id
                WHERE wk.kelas_id = :kelas_id
                  AND wk.tahun_ajaran_id = :tahun_ajaran_id
                  AND wk.deleted_at IS NULL
                LIMIT 1
            ");
            $stmt->execute([
                ':kelas_id' => $id,
                ':tahun_ajaran_id' => $tahunAjaranId
            ]);
            $waliKelas = $stmt->fetch();
        }

        $this->view('kelas/show', [
            'title'              => 'Detail Kelas — ' . htmlspecialchars($kelas['nama_kelas']),
            'kelas'              => $kelas,
            'wali_kelas'         => $waliKelas,
            'siswa'              => $siswaList,
            'jumlah_siswa'       => $jumlahSiswa,
            'tahun_ajaran_aktif' => $tahunAjaranAktif,
            'breadcrumbs'        => [
                ['label' => 'Data Kelas', 'url' => url('/kelas')],
                ['label' => htmlspecialchars($kelas['nama_kelas']), 'url' => null]
            ],
        ]);
    }

    /**
     * Halaman form edit kelas
     * Route: GET /kelas/{id}/edit
*/
    public function edit(int $id): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $kelas = $this->model->findById($id);
        if (!$kelas) {
            $_SESSION['flash_error'] = 'Kelas tidak ditemukan.';
            $this->redirect('/kelas');
            return;
        }

        // Ambil tahun ajaran aktif
        $tahunAjaranAktif = $this->model->getTahunAjaranAktif();
        $tahunAjaranId = $tahunAjaranAktif ? $tahunAjaranAktif['id'] : null;
// Count siswa berdasarkan tahun ajaran aktif
        $jumlahSiswa = $this->model->countSiswaPerKelas($id, $tahunAjaranId);
        $this->view('kelas/edit', [
            'title'              => 'Edit Kelas — ' . htmlspecialchars($kelas['nama_kelas']),
            'kelas'              => $kelas,
            'jumlah_siswa'       => $jumlahSiswa,
            'tahun_ajaran_aktif' => $tahunAjaranAktif,
            'breadcrumbs'        => [
                ['label' => 'Data Kelas', 'url' => url('/kelas')],
                ['label' => 'Edit: ' . htmlspecialchars($kelas['nama_kelas']), 'url' => null]
            ],
        ], ['kelas']);
    }

    /**
     * Proses update data kelas
     * Route: POST /kelas/{id}/edit
*/
    public function update(int $id): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $this->validateCsrf();
        $kelas = $this->model->findById($id);
        if (!$kelas) {
            if ($this->isAjaxRequest()) {
                Response::notFound('Kelas tidak ditemukan.');
                return;
            }
            $_SESSION['flash_error'] = 'Kelas tidak ditemukan.';
            $this->redirect('/kelas');
            return;
        }

        // Ambil data dari form
        $namaKelas = trim($this->getPost('nama_kelas', ''));
        $tingkat   = trim($this->getPost('tingkat', ''));
        $jurusan   = trim($this->getPost('jurusan', ''));
        $kapasitas = (int) $this->getPost('kapasitas', 30);
// Validasi
        $errors = $this->validateKelasInput($namaKelas, $tingkat, $kapasitas);
// Cek duplikat skip untuk data sendiri
        if (empty($errors['nama_kelas']) && empty($errors['tingkat'])) {
            if ($this->model->isDuplicate($namaKelas, $tingkat, $id)) {
                $errors['nama_kelas'] = 'Kelas dengan nama dan tingkat yang sama sudah ada.';
            }
        }

        if (!empty($errors)) {
            if ($this->isAjaxRequest()) {
                Response::error('Validasi gagal.', 422, $errors);
                return;
            }
            $_SESSION['flash_error'] = 'Validasi gagal: ' . implode(', ', $errors);
            $this->redirect('/kelas/' . $id . '/edit');
            return;
        }

        try {
// Get old data for audit trail
            $oldKelas = $this->model->findById($id);
            $result = $this->model->update($id, [
                'nama_kelas' => $namaKelas,
                'tingkat'    => $tingkat,
                'jurusan'    => !empty($jurusan) ? $jurusan : null,
                'kapasitas'  => $kapasitas,
            ]);
            if ($result) {
            // Log kelas update
                $updateData = [
                    'nama_kelas' => $namaKelas,
                    'tingkat'    => $tingkat,
                    'jurusan'    => $jurusan,
                    'kapasitas'  => $kapasitas,
                ];
                ActivityLogger::updated('kelas', $id, $oldKelas, $updateData);
                if ($this->isAjaxRequest()) {
                    Response::success('Data kelas berhasil diperbarui.', [
                        'redirect' => url('/kelas/' . $id)
                    ]);
                    return;
                }
                $_SESSION['flash_success'] = 'Data kelas berhasil diperbarui.';
                $this->redirect('/kelas/' . $id);
            }
        } catch (Exception $e) {
            error_log("KelasController::update error: " . $e->getMessage());
            if ($this->isAjaxRequest()) {
                Response::error('Gagal memperbarui data kelas.', 500);
                return;
            }
            $_SESSION['flash_error'] = 'Gagal memperbarui data kelas.';
            $this->redirect('/kelas/' . $id . '/edit');
        }
    }

    /**
     * Soft delete kelas (pindah ke Gudang)
     * Route: POST /kelas/{id}/hapus
*/
    public function destroy(int $id): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $this->validateCsrf();
        try {
            $kelas = $this->model->findById($id);
            if (!$kelas) {
                if ($this->isAjaxRequest()) {
                    Response::notFound('Kelas tidak ditemukan.');
                    return;
                }
                $_SESSION['flash_error'] = 'Kelas tidak ditemukan.';
                $this->redirect('/kelas');
                return;
            }

            // Cek apakah masih ada siswa aktif di kelas ini
            $jumlahSiswa = $this->model->countSiswaPerKelas($id);
            if ($jumlahSiswa > 0) {
                $msg = 'Kelas ' . $kelas['nama_kelas'] . 'masih memiliki ' . $jumlahSiswa . 'siswa '
                    . 'aktif. Pindahkan siswa terlebih dahulu.';
                if ($this->isAjaxRequest()) {
                    Response::error($msg, 422);
                    return;
                }
                $_SESSION['flash_error'] = $msg;
                $this->redirect('/kelas');
                return;
            }

            $namaKelas = $kelas['nama_kelas'];
            $result = $this->model->delete($id);
            if ($result) {
            // Log soft delete to gudang
                        ActivityLogger::deleted('kelas', $id, $namaKelas);
                if ($this->isAjaxRequest()) {
                    Response::success('Kelas ' . $namaKelas . 'dipindahkan ke Gudang. Data dapat '
                        . 'dikembalikan kapan saja.');
                    return;
                }
                $_SESSION['flash_success'] = "Kelas {$namaKelas} dipindahkan ke Gudang.";
                $this->redirect('/kelas');
            } else {
                if ($this->isAjaxRequest()) {
                    Response::error('Gagal memindahkan kelas ke Gudang.', 500);
                    return;
                }
                $_SESSION['flash_error'] = 'Gagal memindahkan kelas ke Gudang.';
                $this->redirect('/kelas');
            }
        } catch (Exception $e) {
            error_log("KelasController::destroy error: " . $e->getMessage());
            if ($this->isAjaxRequest()) {
                Response::error('Gagal memindahkan kelas ke Gudang.', 500);
                return;
            }
            $_SESSION['flash_error'] = 'Gagal memindahkan kelas ke Gudang.';
            $this->redirect('/kelas');
        }
    }

    /**
     * Restore kelas dari Gudang
     * Route: POST /kelas/{id}/restore
*/
    public function restore(int $id): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $this->validateCsrf();
        try {
            $result = $this->model->restore($id);
            if ($result) {
                if ($this->isAjaxRequest()) {
                    Response::success('Kelas berhasil dikembalikan dari Gudang.');
                    return;
                }
                $_SESSION['flash_success'] = 'Kelas berhasil dikembalikan dari Gudang.';
                $this->redirect('/kelas');
            } else {
                if ($this->isAjaxRequest()) {
                    Response::notFound('Kelas tidak ditemukan di Gudang.');
                    return;
                }
                $_SESSION['flash_error'] = 'Kelas tidak ditemukan di Gudang.';
                $this->redirect('/kelas');
            }
        } catch (Exception $e) {
            error_log("KelasController::restore error: " . $e->getMessage());
            if ($this->isAjaxRequest()) {
                Response::error('Gagal mengembalikan kelas.', 500);
                return;
            }
            $_SESSION['flash_error'] = 'Gagal mengembalikan kelas.';
            $this->redirect('/kelas');
        }
    }

    /**
     * API: Daftar kelas (JSON untuk AJAX)
     * Route: GET /api/kelas
*/
    public function apiIndex(): void
    {
        $this->requireAuth();
        try {
            $search  = $this->getQuery('search', '');
            $page    = (int) $this->getQuery('page', 1);
            $perPage = (int) $this->getQuery('per_page', 20);
        // Ambil tahun ajaran aktif
            $tahunAjaranAktif = $this->model->getTahunAjaranAktif();
            $tahunAjaranId = $tahunAjaranAktif ? $tahunAjaranAktif['id'] : null;
        // Query dengan tahun ajaran aktif
            $result = $this->model->paginateWithJumlahSiswa(
                $page,
                $perPage,
                !empty($search) ? $search : null,
                $tahunAjaranId,
            );
            Response::json([
                'success' => true,
                'data'    => $result['data'],
                'tahun_ajaran_aktif' => $tahunAjaranAktif,
                'pagination' => [
                    'current_page' => $result['page'],
                    'per_page'     => $result['per_page'],
                    'total'        => $result['total'],
                    'total_pages'  => $result['last_page'],
                ],
            ]);
        } catch (Exception $e) {
            error_log("KelasController::apiIndex error: " . $e->getMessage());
            Response::error('Gagal memuat data kelas.', 500);
        }
    }

    /**
     * Validasi input kelas (reusable untuk store & update)
     *
     * @param string $nama
     * @param string $tingkat
     * @param string $tahunAjaran
     * @param int $kapasitas
     *
     * @return array Error array (kosong jika valid)
     */
    private function validateKelasInput(string $namaKelas, string $tingkat, int $kapasitas): array
    {
        $errors = [];
        if (empty($namaKelas) || strlen($namaKelas) > 50) {
            $errors['nama_kelas'] = 'Nama kelas wajib diisi (maks 50 karakter).';
        }

        if (empty($tingkat) || !in_array($tingkat, ['10', '11', '12'])) {
            $errors['tingkat'] = 'Tingkat wajib dipilih dan harus 10/11/12.';
        }

        if ($kapasitas < 1 || $kapasitas > 60) {
            $errors['kapasitas'] = 'Kapasitas harus antara 1 — 60.';
        }

        return $errors;
    }
}

<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * MapelController — Controller untuk Mata Pelajaran
 * ═══════════════════════════════════════════════════════════════════════════
 * CRUD lengkap dengan soft delete, toggle aktif, dan validasi penggunaan.
 * Hanya admin yang boleh akses.
 * ═══════════════════════════════════════════════════════════════════════════
 */
class MapelController extends Controller
{
    private MapelModel $model;
    public function __construct()
    {
        $this->model = new MapelModel();
    }

    /**
     * Halaman daftar mata pelajaran
     */
    public function index(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $mapel = $this->model->getAllMapel();
        $this->view('mapel/index', [
            'title' => 'Mata Pelajaran',
            'mapel' => $mapel,
            'breadcrumbs' => [
                ['label' => 'Mata Pelajaran', 'url' => null],
            ],
        ], ['mapel']);
    }

    /**
     * Halaman form tambah mata pelajaran
     */
    public function create(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        // Ambil semua guru dengan mapel yang mereka ampu
        $guru = $this->model->getAllGuruWithMapel();
        $this->view('mapel/create', [
            'title' => 'Tambah Mata Pelajaran',
            'guru' => $guru,
            'breadcrumbs' => [
                ['label' => 'Mata Pelajaran', 'url' => url('/mapel')],
                ['label' => 'Tambah', 'url' => null],
            ],
        ], ['mapel']);
    }

    /**
     * Halaman detail mata pelajaran
     */
    public function show(int $id): void
    {
        $this->requireAuth();
        $this->requireRole('admin');

        $mapel = $this->model->findById($id);
        if (!$mapel) {
            $this->setFlash('error', 'Mata pelajaran tidak ditemukan');
            $this->redirect('/mapel');
            return;
        }

        $pengampu = $this->model->getGuruByMapel($id);
        $usageCount = $this->model->countUsageInJadwal($id);

        $this->view('mapel/show', [
            'title' => 'Detail Mata Pelajaran',
            'mapel' => $mapel,
            'pengampu' => $pengampu,
            'usageCount' => $usageCount,
            'breadcrumbs' => [
                ['label' => 'Mata Pelajaran', 'url' => url('/mapel')],
                ['label' => htmlspecialchars($mapel['nama'] ?? 'Detail'), 'url' => null],
            ],
        ], ['mapel']);
    }

    /**
     * Proses simpan mata pelajaran baru
     */
    public function store(): void
    {
        try {
            $this->requireAuth();
            $this->requireRole('admin');
            $this->validateCsrf();
            // Validasi input
            $validator = Validator::make($_POST, [
                'kode' => 'required|max:10|unique:mapel,kode',
                'nama' => 'required|min:3|max:100',
                'deskripsi' => 'max:500',
            ]);
            if ($validator->fails()) {
                if ($this->isAjaxRequest()) {
                    Response::error('Validasi gagal', 422, $validator->errors());
                } else {
                    $errors = $validator->errors();
                    $this->setFlash('error', 'Validasi gagal: ' . implode(', ', $errors));
                    $this->redirect('/mapel/create');
                }
            }

            // Konversi kode ke uppercase
            $kode = strtoupper(trim($this->getPost('kode', '')));
            $nama = trim($this->getPost('nama', ''));
            $deskripsi = trim($this->getPost('deskripsi', ''));
            $isActive = $this->getPost('is_active') ? 1 : 1;
            // Default aktif

            $data = [
                'kode' => $kode,
                'nama' => $nama,
                'deskripsi' => $deskripsi,
                'is_active' => $isActive,
            ];
            $id = $this->model->create($data);
            if ($id) {
                // Log mapel creation
                ActivityLogger::created('mapel', $id, $data);
                // Simpan guru pengampu jika ada
                $guruIds = $this->getPost('guru_ids', []);
                if (!empty($guruIds)) {
                    // Filter hanya ID yang valid
                    $guruIds = array_filter($guruIds, function ($gid) {

                        return is_numeric($gid) && $gid > 0;
                    });
                    if (!empty($guruIds)) {
                        $this->model->syncGuruPengampu($id, $guruIds);
                    }
                }

                if ($this->isAjaxRequest()) {
                    Response::success('Mata pelajaran berhasil ditambahkan', [
                        'id' => $id,
                        'redirect' => url('/mapel'),
                    ]);
                } else {
                    $this->setFlash('success', 'Mata pelajaran berhasil ditambahkan');
                    $this->redirect('/mapel');
                }
            } else {
                if ($this->isAjaxRequest()) {
                    Response::error('Gagal menyimpan data', 500);
                } else {
                    $this->setFlash('error', 'Gagal menyimpan data');
                    $this->redirect('/mapel/create');
                }
            }
        } catch (Exception $e) {
            error_log('MapelController::store error: ' . $e->getMessage());
            error_log('Stack trace: ' . $e->getTraceAsString());
            if ($this->isAjaxRequest()) {
                Response::error('Error: ' . $e->getMessage(), 500);
            } else {
                $this->setFlash('error', 'Terjadi kesalahan saat menyimpan data');
                $this->redirect('/mapel/create');
            }
        }
    }

    /**
     * Halaman form edit mata pelajaran
     */
    public function edit(int $id): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $mapel = $this->model->findById($id);
        if (!$mapel) {
            $_SESSION['error'] = 'Mata pelajaran tidak ditemukan';
            header('Location: /mapel');
            exit;
        }

        // Cek apakah mapel digunakan di jadwal
        $usageCount = $this->model->countUsageInJadwal($id);
        // Ambil daftar guru yang mengampu mapel ini
        $pengampu = $this->model->getGuruByMapel($id);
        // Ambil ID guru yang sudah terpilih (untuk checked checkbox)
        $pengampuIds = array_column($pengampu, 'id');
        // Ambil semua guru untuk pilihan
        require_once APP_PATH . '/Models/GuruModel.php';
        $guruModel = new GuruModel();
        $allGuru = $guruModel->getAllGuru();
        // Enhance $allGuru dengan mapel_lain untuk setiap guru
        foreach ($allGuru as &$guru) {
            $guru['mapel_lain'] = $this->model->getMapelByGuru($guru['id'], $id);
        }
        unset($guru);
        // Break reference

        $this->view('mapel/edit', [
            'title' => 'Edit Mata Pelajaran',
            'mapel' => $mapel,
            'usageCount' => $usageCount,
            'pengampu' => $pengampu,
            'pengampuIds' => $pengampuIds,
            'allGuru' => $allGuru,
            'breadcrumbs' => [
                ['label' => 'Mata Pelajaran', 'url' => url('/mapel')],
                ['label' => 'Edit: ' . htmlspecialchars($mapel['nama']), 'url' => null],
            ],
        ], ['mapel']);
    }

    /**
     * Proses update mata pelajaran
     */
    public function update(int $id): void
    {
        try {
            $this->requireAuth();
            $this->requireRole('admin');
            $this->validateCsrf();
            $mapel = $this->model->findById($id);
            if (!$mapel) {
                if ($this->isAjaxRequest()) {
                    Response::error('Mata pelajaran tidak ditemukan', 404);
                } else {
                    $this->setFlash('error', 'Mata pelajaran tidak ditemukan');
                    $this->redirect('/mapel');
                }
            }

            // Validasi input (unique kode kecuali ID sendiri)
            $validator = Validator::make($_POST, [
                'kode' => 'required|max:10|unique:mapel,kode,' . $id,
                'nama' => 'required|min:3|max:100',
                'deskripsi' => 'max:500',
            ]);
            if ($validator->fails()) {
                if ($this->isAjaxRequest()) {
                    Response::error('Validasi gagal', 422, $validator->errors());
                } else {
                    $errors = $validator->errors();
                    $this->setFlash('error', 'Validasi gagal: ' . implode(', ', $errors));
                    $this->redirect('/mapel/' . $id . '/edit');
                }
            }

            // Konversi kode ke uppercase
            $kode = strtoupper(trim($this->getPost('kode', '')));
            $nama = trim($this->getPost('nama', ''));
            $deskripsi = trim($this->getPost('deskripsi', ''));
            $isActive = $this->getPost('is_active') ? 1 : 0;
            $data = [
                'kode' => $kode,
                'nama' => $nama,
                'deskripsi' => $deskripsi,
                'is_active' => $isActive,
            ];
            $success = $this->model->update($id, $data);
            if ($success) {
                // Log mapel update
                $oldMapel = $this->model->findById($id);
                ActivityLogger::updated('mapel', $id, $oldMapel ?? [], $data);
                // Sync guru pengampu jika ada di form
                $guruIds = $this->getPost('guru_ids', []);
                if (!is_array($guruIds)) {
                    $guruIds = [];
                }
                // Filter untuk valid numeric IDs
                $guruIds = array_filter(array_map('intval', $guruIds));
                $this->model->syncGuruPengampu($id, $guruIds);
                if ($this->isAjaxRequest()) {
                    Response::success('Mata pelajaran berhasil diupdate', [
                    'redirect' => url('/mapel/' . $id),
                    ]);
                } else {
                    $this->setFlash('success', 'Mata pelajaran berhasil diupdate');
                    $this->redirect('/mapel/' . $id);
                }
            } else {
                if ($this->isAjaxRequest()) {
                    Response::error('Gagal mengupdate data', 500);
                } else {
                    $this->setFlash('error', 'Gagal mengupdate data');
                    $this->redirect('/mapel/' . $id . '/edit');
                }
            }
        } catch (Exception $e) {
            error_log('MapelController::update error: ' . $e->getMessage());
            error_log('Stack trace: ' . $e->getTraceAsString());
            if ($this->isAjaxRequest()) {
                Response::error('Error: ' . $e->getMessage(), 500);
            } else {
                $this->setFlash('error', 'Terjadi kesalahan saat mengupdate data');
                $this->redirect('/mapel/' . $id . '/edit');
            }
        }
    }

    /**
     * Soft delete mata pelajaran (pindah ke gudang)
     */
    public function destroy(int $id): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $this->validateCsrf();
        $mapel = $this->model->findById($id);
        if (!$mapel) {
            Response::error('Mata pelajaran tidak ditemukan', 404);
            return;
        }

        // Cek apakah masih digunakan di jadwal
        if ($this->model->isUsedByJadwal($id)) {
            $count = $this->model->countUsageInJadwal($id);
            Response::error(
                "Mata pelajaran masih digunakan di {$count} jadwal. Tidak bisa dihapus.",
                422,
            );
            return;
        }

        // Soft delete
        try {
            $success = $this->model->delete($id);
            if ($success) {
                // Log soft delete to gudang
                $mapelNama = $mapel['nama'] ?? 'Mapel';
                ActivityLogger::deleted('mapel', $id, $mapelNama);
                Response::success('Mata pelajaran berhasil dipindahkan ke Gudang');
            } else {
                Response::error('Gagal memindahkan ke Gudang', 500);
            }
        } catch (Exception $e) {
            error_log('MapelController::destroy error: ' . $e->getMessage());
            Response::error('Terjadi kesalahan saat menghapus data', 500);
        }
    }

    /**
     * Restore mata pelajaran dari gudang
     */
    public function restore(int $id): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $this->validateCsrf();
        try {
            $success = $this->model->restore($id);
            if ($success) {
                Response::success('Mata pelajaran berhasil dikembalikan');
            } else {
                Response::error('Gagal mengembalikan data', 500);
            }
        } catch (Exception $e) {
            error_log('MapelController::restore error: ' . $e->getMessage());
            Response::error('Terjadi kesalahan saat restore data', 500);
        }
    }

    /**
     * Toggle status aktif/nonaktif
     */
    public function toggleAktif(int $id): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $this->validateCsrf();
        $mapel = $this->model->findById($id);
        if (!$mapel) {
            Response::error('Mata pelajaran tidak ditemukan', 404);
            return;
        }

        try {
            $success = $this->model->toggleAktif($id);
            if ($success) {
                $newStatus = $mapel['is_active'] ? 'Nonaktif' : 'Aktif';
                Response::success("Status berhasil diubah menjadi {$newStatus}");
            } else {
                Response::error('Gagal mengubah status', 500);
            }
        } catch (Exception $e) {
            error_log('MapelController::toggleAktif error: ' . $e->getMessage());
            Response::error('Terjadi kesalahan saat mengubah status', 500);
        }
    }

    /**
     * API: Get all mapel (with search support)
     */
    public function apiIndex(): void
    {
        $this->requireAuth();
        $keyword = $this->getQuery('search', '');
        $aktifSaja = (bool) $this->getQuery('aktif', 0);
        try {
            if (!empty($keyword)) {
                $mapel = $this->model->search($keyword);
            } else {
                $mapel = $this->model->getAllMapel($aktifSaja);
            }

            Response::success('Data berhasil diambil', ['mapel' => $mapel]);
        } catch (Exception $e) {
            error_log('MapelController::apiIndex error: ' . $e->getMessage());
            Response::error('Gagal mengambil data', 500);
        }
    }

    /**
     * API endpoint — Ambil daftar guru yang mengampu mapel tertentu
     * Route: GET /api/mapel/{id}/guru
     */
    public function apiGuruByMapel(int $id): void
    {
        $this->requireAuth();
        try {
            $guru = $this->model->getGuruByMapel($id);
            Response::success('Data guru berhasil diambil', ['guru' => $guru]);
        } catch (Exception $e) {
            error_log('MapelController::apiGuruByMapel error: ' . $e->getMessage());
            Response::error('Gagal mengambil data guru', 500);
        }
    }

    /**
     * Simpan guru pengampu untuk mata pelajaran
     */
    public function saveGuruPengampu(int $id): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $this->validateCsrf();
        $mapel = $this->model->findById($id);
        if (!$mapel) {
            Response::error('Mata pelajaran tidak ditemukan', 404);
            return;
        }

        try {
            // Ambil array guru_ids dari POST
            $guruIds = $this->getPost('guru_ids', []);
            // Jika string (dari form non-AJAX), convert ke array
            if (is_string($guruIds)) {
                $guruIds = !empty($guruIds) ? explode(',', $guruIds) : [];
            }

            // Filter hanya ID yang valid
            $guruIds = array_filter($guruIds, function ($id) {

                return is_numeric($id) && $id > 0;
            });
            // Sync guru pengampu
            $success = $this->model->syncGuruPengampu($id, $guruIds);
            if ($success) {
                $jumlah = count($guruIds);
                $message = $jumlah > 0
                    ? "Berhasil menyimpan {$jumlah} guru pengampu"
                    : 'Berhasil menghapus semua guru pengampu';
                if ($this->isAjaxRequest()) {
                    Response::success($message);
                } else {
                    $this->setFlash('success', $message);
                    $this->redirect('/mapel/' . $id . '/edit');
                }
            } else {
                if ($this->isAjaxRequest()) {
                    Response::error('Gagal menyimpan guru pengampu', 500);
                } else {
                    $this->setFlash('error', 'Gagal menyimpan guru pengampu');
                    $this->redirect('/mapel/' . $id . '/edit');
                }
            }
        } catch (Exception $e) {
            error_log('MapelController::saveGuruPengampu error: ' . $e->getMessage());
            if ($this->isAjaxRequest()) {
                Response::error('Terjadi kesalahan: ' . $e->getMessage(), 500);
            } else {
                $this->setFlash('error', 'Terjadi kesalahan saat menyimpan data');
                $this->redirect('/mapel/' . $id . '/edit');
            }
        }
    }
}

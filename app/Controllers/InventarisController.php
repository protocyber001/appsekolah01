<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * InventarisController — Manajemen Aset & Inventaris Sekolah
 * ═══════════════════════════════════════════════════════════════════════════
 * Akses: Admin only
 *
 * Routes:
 *   GET  /inventaris                → index (daftar semua)
 *   GET  /inventaris/tambah         → create form
 *   POST /inventaris/tambah         → store
 *   GET  /inventaris/{id}           → show detail
 *   GET  /inventaris/{id}/edit      → edit form
 *   POST /inventaris/{id}/edit      → update
 *   POST /inventaris/{id}/hapus     → soft delete
 *   GET  /api/inventaris            → JSON list (AJAX)
 *   GET  /api/inventaris/{id}       → JSON detail
 *   POST /api/inventaris/{id}/kondisi → update kondisi/status (AJAX)
 * ═══════════════════════════════════════════════════════════════════════════
 */

class InventarisController extends Controller
{
    private InventarisModel $model;

    public function __construct()
    {
        $this->model = new InventarisModel();
    }

    // ──────────────────────────────────────────────────────────
    // PAGE: Index — Daftar inventaris
    // ──────────────────────────────────────────────────────────

    public function index(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');

        $statistik         = $this->model->getStatistik();
        $statistikKategori = $this->model->getStatistikPerKategori();

        $this->view('inventaris/index', [
            'title'             => 'Manajemen Inventaris',
            'statistik'         => $statistik,
            'statistikKategori' => $statistikKategori,
            'kategoriList'      => InventarisModel::KATEGORI,
            'kondisiList'       => InventarisModel::KONDISI,
            'statusList'        => InventarisModel::STATUS,
            'breadcrumbs'       => [
                ['label' => 'Inventaris', 'url' => null],
            ],
        ], ['inventaris']);
    }

    // ──────────────────────────────────────────────────────────
    // PAGE: Create — Form tambah
    // ──────────────────────────────────────────────────────────

    public function create(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');

        $kodeOtomatis = $this->model->generateKodeBarang();

        $this->view('inventaris/create', [
            'title'        => 'Tambah Barang / Aset',
            'kodeOtomatis' => $kodeOtomatis,
            'kategoriList' => InventarisModel::KATEGORI,
            'kondisiList'  => InventarisModel::KONDISI,
            'statusList'   => InventarisModel::STATUS,
            'sumberDana'   => InventarisModel::SUMBER_DANA,
            'breadcrumbs'  => [
                ['label' => 'Inventaris',          'url' => url('/inventaris')],
                ['label' => 'Tambah Barang / Aset', 'url' => null],
            ],
        ], ['inventaris']);
    }

    // ──────────────────────────────────────────────────────────
    // ACTION: Store — Simpan inventaris baru
    // ──────────────────────────────────────────────────────────

    public function store(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $this->validateCsrf();

        $data   = $this->collectFormData();
        $errors = $this->validateData($data);

        // Cek duplikat kode barang
        if (
            empty($errors['kode_barang'])
            && $this->model->isKodeBarangExists($data['kode_barang'])
        ) {
            $errors['kode_barang'] = 'Kode barang sudah digunakan.';
        }

        if (!empty($errors)) {
            Response::error('Validasi gagal.', 422, $errors);
            return;
        }

        // Handle upload foto
        $fotoFilename = $this->handleFotoUpload();
        if (is_array($fotoFilename)) {
            Response::error('Validasi gagal.', 422, ['foto' => $fotoFilename['error']]);
            return;
        }

        $data['foto']       = $fotoFilename;
        $data['created_by'] = $_SESSION['user']['id'] ?? null;

        $id = $this->model->createInventaris($data);
        ActivityLogger::created('inventaris', $id, $data);

                Response::json(
                    ['success' => true,
                    'message' => 'Barang berhasil ditambahkan.',
                    'data' => ['id' => $id]],
                    201,
                );
    }

    // ──────────────────────────────────────────────────────────
    // PAGE: Show — Detail inventaris
    // ──────────────────────────────────────────────────────────

    public function show(int $id): void
    {
        $this->requireAuth();
        $this->requireRole('admin');

        $item = $this->model->getDetail($id);
        if (!$item) {
            $this->view('errors/404', ['title' => 'Data Tidak Ditemukan']);
            return;
        }

        $log = $this->model->getKondisiLog($id);

        $this->view('inventaris/show', [
            'title'       => 'Detail: ' . htmlspecialchars($item['nama_barang']),
            'item'        => $item,
            'log'         => $log,
            'kondisiList' => InventarisModel::KONDISI,
            'statusList'  => InventarisModel::STATUS,
            'kategoriList' => InventarisModel::KATEGORI,
            'breadcrumbs' => [
                ['label' => 'Inventaris',                       'url' => url('/inventaris')],
                ['label' => htmlspecialchars($item['nama_barang']), 'url' => null],
            ],
        ], ['inventaris']);
    }

    // ──────────────────────────────────────────────────────────
    // PAGE: Edit — Form edit
    // ──────────────────────────────────────────────────────────

    public function edit(int $id): void
    {
        $this->requireAuth();
        $this->requireRole('admin');

        $item = $this->model->getDetail($id);
        if (!$item) {
            $this->redirect('/inventaris');
            return;
        }

        $this->view('inventaris/edit', [
            'title'        => 'Edit: ' . htmlspecialchars($item['nama_barang']),
            'item'         => $item,
            'kategoriList' => InventarisModel::KATEGORI,
            'kondisiList'  => InventarisModel::KONDISI,
            'statusList'   => InventarisModel::STATUS,
            'sumberDana'   => InventarisModel::SUMBER_DANA,
            'breadcrumbs'  => [
                ['label' => 'Inventaris',                          'url' => url('/inventaris')],
                [
                    'label' => htmlspecialchars($item['nama_barang']),
                    'url' => url('/inventaris/' . $id),
                ],
                ['label' => 'Edit',                                'url' => null],
            ],
        ], ['inventaris']);
    }

    // ──────────────────────────────────────────────────────────
    // ACTION: Update — Simpan perubahan
    // ──────────────────────────────────────────────────────────

    public function update(int $id): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $this->validateCsrf();

        $item = $this->model->getDetail($id);
        if (!$item) {
            Response::error('Data tidak ditemukan.', 404);
            return;
        }

        $data   = $this->collectFormData();
        $errors = $this->validateData($data);

        // Cek duplikat kode (abaikan id sendiri)
        if (
            empty($errors['kode_barang'])
            && $this->model->isKodeBarangExists($data['kode_barang'], $id)
        ) {
            $errors['kode_barang'] = 'Kode barang sudah digunakan.';
        }

        if (!empty($errors)) {
            Response::error('Validasi gagal.', 422, $errors);
            return;
        }

        // Handle upload foto baru
        $fotoFilename = $this->handleFotoUpload();
        if (is_array($fotoFilename)) {
            Response::error('Validasi gagal.', 422, ['foto' => $fotoFilename['error']]);
            return;
        }
        // Jika tidak ada foto baru, tetap pakai yang lama
        $data['foto'] = $fotoFilename ?: $item['foto'];

        $userId = $_SESSION['user']['id'] ?? 0;
        $this->model->updateInventaris($id, $data, $userId);
        ActivityLogger::updated('inventaris', $id, $item, $data);

        Response::json(['success' => true, 'message' => 'Data berhasil diperbarui.']);
    }

    // ──────────────────────────────────────────────────────────
    // ACTION: Destroy — Soft delete
    // ──────────────────────────────────────────────────────────

    public function destroy(int $id): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $this->validateCsrf();

        $item = $this->model->getDetail($id);
        if (!$item) {
            Response::error('Data tidak ditemukan.', 404);
            return;
        }

        $userId = $_SESSION['user']['id'] ?? 0;
        $this->model->softDelete($id, $userId);
        ActivityLogger::deleted('inventaris', $id, $item['nama_barang']);

        Response::json(['success' => true, 'message' => 'Barang dipindahkan ke gudang.']);
    }

    // ──────────────────────────────────────────────────────────
    // Duplicate inventaris item (copy to new item with updated tahun)
    // ──────────────────────────────────────────────────────────

    public function duplicate(int $id): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $this->validateCsrf();

        $original = $this->model->getDetail($id);
        if (!$original) {
            Response::error('Data tidak ditemukan.', 404);
            return;
        }

        // Generate new kode_barang
        $newKode = $this->model->generateKodeBarang();

        // Verify kode is unique (should be, but check anyway)
        if ($this->model->isKodeBarangExists($newKode)) {
            Response::error('Gagal membuat kode barang unik. Coba lagi.', 500);
            return;
        }

        // Prepare data for new record
        $newData = [
            'kode_barang'          => $newKode,
            'nama_barang'          => $original['nama_barang'],
            'kategori'             => $original['kategori'],
            'merk'                 => $original['merk'] ?? '',
            'model'                => $original['model'] ?? '',
            'spesifikasi'          => $original['spesifikasi'] ?? '',
            'tahun_pengadaan'      => (int) date('Y'),  // CRITICAL: Set to current year
            'sumber_dana'          => $original['sumber_dana'] ?? '',
            'harga_perolehan'      => $original['harga_perolehan'] ?? 0,
            'jumlah'               => $original['jumlah'] ?? 1,
            'satuan'               => $original['satuan'] ?? 'unit',
            'kondisi'              => $original['kondisi'] ?? 'baik',
            'status'               => 'tersedia',  // Always set new item as available
            'lokasi'               => $original['lokasi'] ?? '',
            'keterangan'           => $original['keterangan'] ?? '',
            'keterangan_perubahan' => 'Duplikasi dari item ' . $original['kode_barang'],
            'foto'                 => null,  // Do not duplicate foto
            'created_by'           => $_SESSION['user']['id'] ?? null,
        ];

        // Create new inventaris
        $newId = $this->model->createInventaris($newData);
        if (!$newId) {
            Response::error('Gagal membuat duplikat item.', 500);
            return;
        }

        ActivityLogger::created('inventaris', $newId, $newData);

        Response::json([
            'success' => true,
            'message' => 'Barang berhasil diduplikat dengan tahun '  . date('Y') . '.',
            'data'    => ['id' => $newId]
        ], 201);
    }

    // ──────────────────────────────────────────────────────────
    // API: Generate kode barang otomatis
    // ──────────────────────────────────────────────────────────

    public function apiGenKode(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $kode = $this->model->generateKodeBarang();
        Response::json(['success' => true, 'data' => ['kode' => $kode]]);
    }

    // ──────────────────────────────────────────────────────────
    // API: JSON list — untuk AJAX datatable
    // ──────────────────────────────────────────────────────────

    public function apiIndex(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');

        $search   = trim($this->getQuery('search', ''));
        $kategori = $this->getQuery('kategori', '');
        $kondisi  = $this->getQuery('kondisi', '');
        $status   = $this->getQuery('status', '');
        $page     = max(1, (int) $this->getQuery('page', 1));
        $perPage  = min(100, max(5, (int) $this->getQuery('per_page', 15)));

        $result = $this->model->getFiltered($search, $kategori, $kondisi, $status, $page, $perPage);

        Response::json([
            'success'    => true,
            'data'       => $result['data'],
            'total'      => $result['total'],
            'page'       => $page,
            'per_page'   => $perPage,
            'total_pages' => (int) ceil($result['total'] / $perPage),
        ]);
    }

    // ──────────────────────────────────────────────────────────
    // API: Update kondisi/status via AJAX
    // ──────────────────────────────────────────────────────────

    public function updateKondisi(int $id): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $this->validateCsrf();

        $item = $this->model->getDetail($id);
        if (!$item) {
            Response::error('Data tidak ditemukan.', 404);
            return;
        }

        $kondisi    = $this->getPost('kondisi', '');
        $status     = $this->getPost('status', '');
        $keterangan = trim($this->getPost('keterangan', ''));
        $userId     = $_SESSION['user']['id'] ?? 0;

        $validKondisi = array_keys(InventarisModel::KONDISI);
        $validStatus  = array_keys(InventarisModel::STATUS);

        if (!in_array($kondisi, $validKondisi, true)) {
            Response::error('Kondisi tidak valid.', 422);
            return;
        }
        if (!in_array($status, $validStatus, true)) {
            Response::error('Status tidak valid.', 422);
            return;
        }

        $this->model->updateInventaris($id, array_merge((array) $item, [
            'kondisi'               => $kondisi,
            'status'                => $status,
            'keterangan_perubahan'  => $keterangan,
        ]), $userId);

                ActivityLogger::updated(
                    'inventaris',
                    $id,
                    $item,
                    ['kondisi' => $kondisi,
                    'status' => $status],
                );

        Response::json(['success' => true, 'message' => 'Kondisi berhasil diperbarui.']);
    }

    // ──────────────────────────────────────────────────────────
    // PRIVATE HELPERS
    // ──────────────────────────────────────────────────────────

    private function collectFormData(): array
    {
        return [
            'kode_barang'            => trim($this->getPost('kode_barang', '')),
            'nama_barang'            => trim($this->getPost('nama_barang', '')),
            'kategori'               => $this->getPost('kategori', 'lainnya'),
            'merk'                   => trim($this->getPost('merk', '')) ?: null,
            'model'                  => trim($this->getPost('model', '')) ?: null,
            'spesifikasi'            => trim($this->getPost('spesifikasi', '')) ?: null,
            'tahun_pengadaan'        => $this->getPost('tahun_pengadaan', '') ?: null,
            'sumber_dana'            => $this->getPost('sumber_dana', '') ?: null,
                        'harga_perolehan'        => (float) str_replace(
                            ['.',
                            ','],
                            ['',
                            '.'],
                            $this->getPost(
                                'harga_perolehan',
                                '0'
                            ),
                        ),
            'jumlah'                 => max(1, (int) $this->getPost('jumlah', 1)),
            'satuan'                 => trim($this->getPost('satuan', 'unit')) ?: 'unit',
            'kondisi'                => $this->getPost('kondisi', 'baik'),
            'status'                 => $this->getPost('status', 'tersedia'),
            'lokasi'                 => trim($this->getPost('lokasi', '')) ?: null,
            'keterangan'             => trim($this->getPost('keterangan', '')) ?: null,
            'keterangan_perubahan'   => trim($this->getPost('keterangan_perubahan', '')) ?: null,
        ];
    }

    private function validateData(array $data): array
    {
        $errors = [];

        if (empty($data['kode_barang'])) {
            $errors['kode_barang'] = 'Kode barang wajib diisi.';
        } elseif (!preg_match('/^[A-Za-z0-9\-_]{3,50}$/', $data['kode_barang'])) {
            $errors['kode_barang'] = 'Kode barang hanya boleh huruf, angka, strip, '
                . 'underscore (3-50 karakter).';
        }

        if (empty($data['nama_barang']) || strlen($data['nama_barang']) < 3) {
            $errors['nama_barang'] = 'Nama barang minimal 3 karakter.';
        }

        if (!array_key_exists($data['kategori'], InventarisModel::KATEGORI)) {
            $errors['kategori'] = 'Kategori tidak valid.';
        }
        if (!array_key_exists($data['kondisi'], InventarisModel::KONDISI)) {
            $errors['kondisi'] = 'Kondisi tidak valid.';
        }
        if (!array_key_exists($data['status'], InventarisModel::STATUS)) {
            $errors['status'] = 'Status tidak valid.';
        }

        if ($data['jumlah'] < 1) {
            $errors['jumlah'] = 'Jumlah minimal 1.';
        }

        return $errors;
    }

    /**
     * Handle upload foto inventaris
     *
     * @return string|null|array  filename | null (tidak ada) | ['error' => '...']
     */
    private function handleFotoUpload(): string|array|null
    {
        if (!isset($_FILES['foto']) || $_FILES['foto']['error'] === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        if ($_FILES['foto']['error'] !== UPLOAD_ERR_OK) {
            return ['error' => 'Upload gagal, coba lagi.'];
        }

        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
        $finfo        = finfo_open(FILEINFO_MIME_TYPE);
        $mime         = finfo_file($finfo, $_FILES['foto']['tmp_name']);
        finfo_close($finfo);

        if (!in_array($mime, $allowedMimes, true)) {
            return ['error' => 'Format foto tidak valid. Gunakan JPG, PNG, atau WEBP.'];
        }

        if ($_FILES['foto']['size'] > 2 * 1024 * 1024) {
            return ['error' => 'Ukuran foto maksimal 2 MB.'];
        }

        $ext      = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
        $filename = 'inv_' . uniqid() . '.' . strtolower($ext);
        $destDir  = PUBLIC_PATH . '/storage/inventaris';

        if (!is_dir($destDir)) {
            mkdir($destDir, 0755, true);
        }

        if (!move_uploaded_file($_FILES['foto']['tmp_name'], $destDir . '/' . $filename)) {
            return ['error' => 'Gagal menyimpan foto.'];
        }

        return $filename;
    }
}

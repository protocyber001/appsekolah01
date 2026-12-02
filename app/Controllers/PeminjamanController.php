<?php

/**
 * PeminjamanController
 * Mengelola peminjaman dan pengembalian aset inventaris
 */
class PeminjamanController extends Controller
{
    protected PeminjamanModel $model;
    protected SiswaModel $siswaModel;
    protected InventarisModel $inventarisModel;

    public function __construct()
    {
        $this->model = new PeminjamanModel();
        $this->siswaModel = new SiswaModel();
        $this->inventarisModel = new InventarisModel();
    }

    /**
     * GET /peminjaman
     * List semua data peminjaman
     */
    public function index()
    {
        $this->requireAuth();
        $this->requireRole('admin', 'guru');

        $stats = $this->model->getStatistics();

        $this->view('peminjaman/index', [
            'title'       => 'Peminjaman Aset',
            'stats'       => $stats,
            'statusList'  => PeminjamanModel::STATUS,
            'breadcrumbs' => [
                ['label' => 'Sarana & Aset',   'url' => null],
                ['label' => 'Peminjaman Aset', 'url' => null],
            ],
        ]);
    }

    /**
     * GET /peminjaman/tambah
     * Form tambah peminjaman baru
     */
    public function create()
    {
        $this->requireAuth();
        $this->requireRole('admin', 'guru');

        // Ambil list siswa untuk dropdown peminjam
        $siswaRaw = $this->siswaModel->getAllWithKelas();

        // Format siswa data dengan type indicator
        $siswa = array_map(function ($s) {
            return [
                'id' => $s['id'],
                'nama' => $s['nama'],
                'nama_kelas' => $s['nama_kelas'] ?? '-',
                'type' => 'siswa',
            ];
        }, $siswaRaw);

        // Ambil list guru untuk dropdown peminjam
        $guruModel = new GuruModel();
        $guruRaw = $guruModel->getAllGuru();

        // Format guru data dengan type indicator
        $guru = array_map(function ($g) {
            return [
                'id' => $g['id'],
                'nama' => $g['nama_lengkap_gelar'] ?? $g['nama_lengkap'],
                'nama_kelas' => 'Guru',  // Label sebagai "Guru" bukan kelas
                'type' => 'guru',
            ];
        }, $guruRaw);

        // Gabungkan siswa dan guru (siswa prioritas, bisa ubah urutan)
        $peminjam = array_merge($siswa, $guru);

        // Ambil list inventaris
        $inventaris = $this->inventarisModel->getFiltered(page: 1, perPage: 999);

        $this->view('peminjaman/create', [
            'siswa'       => $peminjam,  // Nama var tetap 'siswa' untuk backward compat dengan JS
            'inventaris'  => $inventaris['data'] ?? [],
            'statusList'  => PeminjamanModel::STATUS,
            'breadcrumbs' => [
                ['label' => 'Peminjaman',      'url' => url('/peminjaman')],
                ['label' => 'Tambah Peminjaman', 'url' => null],
            ],
        ]);
    }

    /**
     * POST /peminjaman/tambah
     * Simpan peminjaman baru
     */
    public function store()
    {
        $this->requirePost();
        $this->requireAuth();
        $this->requireRole('admin', 'guru');
        $this->validateCsrf();

        $data = $this->collectFormData([
            'peminjam_id',
            'peminjam_nama',
            'peminjam_keterangan',
            'tanggal_pinjam',
            'tanggal_kembali_direncanakan',
            'keperluan',
            'inventaris_items',
        ]);

        // Validasi
        $errors = $this->validateData([
            'peminjam_id' => 'required|numeric',
            'tanggal_pinjam' => 'required|date',
            'inventaris_items' => 'required',
        ], $data);

        if ($errors) {
            return Response::json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $errors,
            ], 422);
        }

        // Check peminjam exists
        $siswa = $this->siswaModel->findByIdWithDetail((int)$data['peminjam_id']);
        if (!$siswa) {
            return Response::json([
                'success' => false,
                'message' => 'Peminjam (siswa) tidak ditemukan',
            ], 404);
        }

        $data['peminjam_nama']      = $siswa['nama_lengkap'] ?? $data['peminjam_nama'];
        $data['peminjam_keterangan'] = $siswa['nama_kelas'] ?? null;
        $data['created_by']         = $_SESSION['user']['id'];

        try {
            // Parse inventaris items
            $inventarisItems = [];
            if (is_string($data['inventaris_items'])) {
                $inventarisItems = json_decode($data['inventaris_items'], true) ?? [];
            } else {
                $inventarisItems = (array)$data['inventaris_items'];
            }

            if (empty($inventarisItems)) {
                return Response::json([
                    'success' => false,
                    'message' => 'Pilih minimal 1 aset untuk dipinjam',
                ], 422);
            }

            // Create peminjaman record
            $peminjamanId = $this->model->createPeminjaman($data);

            // Add detail items
            foreach ($inventarisItems as $item) {
                $invId = null;

                // Handle both id and inventaris_id keys
                if (is_array($item)) {
                    $invId = $item['inventaris_id'] ?? $item['id'] ?? null;
                } else {
                    $invId = (int)$item;
                }

                if ($invId) {
                    $this->model->addDetailItem($peminjamanId, [
                        'inventaris_id'      => $invId,
                        'kondisi_saat_pinjam' => 'baik',
                    ]);
                }
            }

            return Response::json([
                'success' => true,
                'message' => 'Peminjaman berhasil dibuat',
                'data' => ['id' => $peminjamanId],
            ]);
        } catch (Exception $e) {
            return Response::json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * GET /peminjaman/{id}/show
     * Show detail peminjaman + riwayat
     * Access: Admin/Guru (any), Siswa (only their own)
     */
    public function show($id)
    {
        $this->requireAuth();
        $userRole = $this->authUserRole();

        $detail = $this->model->getDetail((int)$id);

        if (!$detail) {
            http_response_code(404);
            $this->view('errors/404', ['title' => 'Peminjaman tidak ditemukan']);
            return;
        }

        // SISWA: Hanya bisa lihat peminjaman mereka sendiri
        if ($userRole === 'siswa') {
            $siswaModel = new SiswaModel();
            $siswa = $siswaModel->getByUserId($this->authUserId());

            if (!$siswa || (int)$detail['peminjam_id'] !== (int)$siswa['id']) {
                http_response_code(403);
                $this->view('errors/403', [
                    'message' => 'Anda hanya bisa melihat peminjaman Anda sendiri.'
                ]);
                return;
            }
        }
        // ADMIN/GURU: Bisa lihat semua peminjaman

        $items = $this->model->getDetailItems((int)$id);

        $this->view('peminjaman/show', [
            'peminjaman' => $detail,
            'items'      => $items,
            'statusList' => PeminjamanModel::STATUS,
            'user_role'  => $userRole,
            'breadcrumbs' => [
                ['label' => 'Peminjaman',       'url' => url('/peminjaman')],
                ['label' => 'Detail Peminjaman', 'url' => null],
            ],
        ]);
    }

    /**
     * GET /peminjaman/{id}/edit
     * Form edit peminjaman
     */
    public function edit($id)
    {
        $this->requireAuth();
        $this->requireRole('admin', 'operator');  // Only admin/operator can edit

        // Double-check: Prevent guru/siswa from accessing edit form (force protection)
        $userRole = $this->authUserRole();
        if (!in_array($userRole, ['admin', 'operator'])) {
            http_response_code(403);
            echo '<div style="padding: 2rem; background: #f8f9fa; margin: 2rem;">
                    <h2>403 - Akses Ditolak</h2>
                    <p>Hanya admin/operator yang dapat mengedit peminjaman.</p>
                    <a href="' . url('/peminjaman') . '" style="
                    display: inline-block; padding: 0.5rem 1rem; background: #007bff; color: white;
                    text-decoration: none; border-radius: 4px;">← Kembali ke List Peminjaman</a>
                  </div>';
            exit;
        }

        $detail = $this->model->getDetail((int)$id);

        if (!$detail) {
            http_response_code(404);
            echo '<div style="padding: 2rem; background: #f8f9fa; margin: 2rem;">
                    <h2>404 - Peminjaman Tidak Ditemukan</h2>
                    <p>Data peminjaman tidak ada atau sudah dihapus.</p>
                    <a href="' . url('/peminjaman') . '" style="
                    display: inline-block; padding: 0.5rem 1rem; background: #007bff; color: white;
                    text-decoration: none; border-radius: 4px;">← Kembali ke List Peminjaman</a>
                  </div>';
            exit;
        }

        // Prevent editing returned/ lost / detained items
        if (in_array($detail['status'], ['dikembalikan', 'hilang', 'ditahan'])) {
            http_response_code(403);
            echo '<div style="padding: 2rem; background: #f8f9fa; margin: 2rem;">
                    <h2>403 - Tidak Bisa Diedit</h2>
                    <p>Aset sudah '
                        . htmlspecialchars($this->getStatusLabel($detail['status']))
                        . ' dan tidak bisa diedit lagi.</p>
                    <a href="' . url('/peminjaman/' . $detail['id'] . '/show') . '" style="
                    display: inline-block; padding: 0.5rem 1rem; background: #007bff; color: white;
                    text-decoration: none; border-radius: 4px;">← Lihat Detail</a>
                    <a href="' . url('/peminjaman') . '" style="
                    display: inline-block; margin-left: 0.5rem;
                    padding: 0.5rem 1rem; background: #6c757d; color: white;
                    text-decoration: none; border-radius: 4px;">← Kembali ke List</a>
                  </div>';
            exit;
        }

        $items = $this->model->getDetailItems((int)$id);

        // Ambil list siswa untuk dropdown peminjam
        $siswaRaw = $this->siswaModel->getAllWithKelas();

        // Format siswa data dengan type indicator
        $siswa = array_map(function ($s) {
            return [
                'id' => $s['id'],
                'nama' => $s['nama'],
                'nama_kelas' => $s['nama_kelas'] ?? '-',
                'type' => 'siswa',
            ];
        }, $siswaRaw);

        // Ambil list guru untuk dropdown peminjam
        $guruModel = new GuruModel();
        $guruRaw = $guruModel->getAllGuru();

        // Format guru data dengan type indicator
        $guru = array_map(function ($g) {
            return [
                'id' => $g['id'],
                'nama' => $g['nama_lengkap_gelar'] ?? $g['nama_lengkap'],
                'nama_kelas' => 'Guru',
                'type' => 'guru',
            ];
        }, $guruRaw);

        // Gabungkan siswa dan guru
        $peminjam = array_merge($siswa, $guru);

        $inventaris = $this->inventarisModel->getFiltered(page: 1, perPage: 999);

        $this->view('peminjaman/edit', [
            'peminjaman' => $detail,
            'items'      => $items,
            'siswa'      => $peminjam,  // Nama var tetap 'siswa' untuk backward compat
            'inventaris' => $inventaris['data'] ?? [],
            'statusList' => PeminjamanModel::STATUS,
            'breadcrumbs' => [
                ['label' => 'Peminjaman',       'url' => url('/peminjaman')],
                ['label' => 'Edit Peminjaman',  'url' => null],
            ],
        ]);
    }

    /**
     * GET helper to get Indonesian status label
     */
    private function getStatusLabel($status): string
    {
        return match ($status) {
            'dikembalikan' => 'dikembalikan',
            'hilang' => 'hilang',
            'ditahan' => 'ditahan',
            default => 'tidak bisa diedit'
        };
    }

    /**
     * POST /peminjaman/{id}/edit
     * Update peminjaman
     */
    public function update($id)
    {
        $this->requirePost();
        $this->requireAuth();
        $this->requireRole('admin', 'operator');  // Only admin/operator can update
        $this->validateCsrf();

        // Double-check: Prevent guru/siswa from updating (force protection)
        $userRole = $this->authUserRole();
        if (!in_array($userRole, ['admin', 'operator'])) {
            return Response::json([
                'success' => false,
                'message' => 'Hanya admin/operator yang dapat mengubah peminjaman.',
            ], 403);
        }

        $detail = $this->model->getDetail((int)$id);
        if (!$detail) {
            return Response::json([
                'success' => false,
                'message' => 'Peminjaman tidak ditemukan',
            ], 404);
        }

        // Prevent updating returned/ lost / detained items
        if (in_array($detail['status'], ['dikembalikan', 'hilang', 'ditahan'])) {
            return Response::json([
                'success' => false,
                'message' => 'Tidak bisa diedit - aset sudah '
                    . $this->getStatusLabel($detail['status']),
            ], 403);
        }

        $data = $this->collectFormData([
            'peminjam_id',
            'peminjam_type',
            'peminjam_nama',
            'peminjam_keterangan',
            'tanggal_kembali_direncanakan',
            'keperluan',
            'inventaris_items',
        ]);

        $data['updated_by'] = $_SESSION['user']['id'];

        // ALWAYS populate peminjam_nama and peminjam_keterangan from siswa or guru record
        // This ensures data consistency even if existing data was empty
        if (!empty($data['peminjam_id'])) {
            // Lookup peminjam based on type (siswa or guru)
            $peminjam = null;
            if ($data['peminjam_type'] === 'guru') {
                $guruModel = new GuruModel();
                $peminjam = $guruModel->findByIdWithDetail((int)$data['peminjam_id']);
                if ($peminjam) {
                    $data['peminjam_nama']      = $peminjam['nama_lengkap_gelar']
                        ?? $peminjam['nama_lengkap'];
                    $data['peminjam_keterangan'] = 'Guru';
                }
            } else {
                // Default to siswa
                $peminjam = $this->siswaModel->findByIdWithDetail((int)$data['peminjam_id']);
                if ($peminjam) {
                    $data['peminjam_nama']      = $peminjam['nama_lengkap'] ?? null;
                    $data['peminjam_keterangan'] = $peminjam['nama_kelas'] ?? null;
                }
            }

            if (!$peminjam) {
                // If peminjam not found, keep existing values as fallback
                $data['peminjam_nama']      = $data['peminjam_nama'] ?? $detail['peminjam_nama'];
                $data['peminjam_keterangan'] = $data['peminjam_keterangan']
                    ?? $detail['peminjam_keterangan'];
            }
        } else {
            // If no peminjam_id provided, keep existing
            $data['peminjam_nama']      = $data['peminjam_nama'] ?? $detail['peminjam_nama'];
            $data['peminjam_keterangan'] = $data['peminjam_keterangan']
                ?? $detail['peminjam_keterangan'];
        }

        try {
            // Update peminjaman header
            $this->model->updatePeminjaman((int)$id, $data);

            // Update items jika ada perubahan
            if (!empty($data['inventaris_items'])) {
                // Parse items
                $newItems = [];
                if (is_string($data['inventaris_items'])) {
                    $newItems = json_decode($data['inventaris_items'], true) ?? [];
                } else {
                    $newItems = (array)$data['inventaris_items'];
                }

                // Get current items
                $currentItems = $this->model->getDetailItems((int)$id);
                $currentIds = array_column($currentItems, 'inventaris_id');
                $newIds = array_map(function ($item) {
                    return is_array($item)
                        ? ($item['id'] ?? $item['inventaris_id'] ?? 0)
                        : (int)$item;
                }, $newItems);

                // Remove items not in new list
                foreach ($currentItems as $item) {
                    if (!in_array($item['inventaris_id'], $newIds)) {
                        // Soft delete detail item
                        $this->pdo->prepare("
                            UPDATE peminjaman_detail
                            SET deleted_at = NOW()
                            WHERE id = :id
                        ")->execute([':id' => $item['id']]);
                    }
                }

                // Add new items
                foreach ($newIds as $invId) {
                    if (!in_array($invId, $currentIds)) {
                        $this->model->addDetailItem((int)$id, [
                            'inventaris_id' => (int)$invId,
                            'kondisi_saat_pinjam' => 'baik',
                        ]);
                    }
                }
            }

            return Response::json([
                'success' => true,
                'message' => 'Peminjaman berhasil diperbarui',
            ]);
        } catch (Exception $e) {
            return Response::json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * POST /peminjaman/{id}/kembali
     * Mark peminjaman as returned
     */
    public function returnItem($id)
    {
        $this->requirePost();
        $this->requireAuth();
        $this->validateCsrf();

        // PREVENT: Hanya admin/operator yang boleh kembalikan aset
        $userRole = $this->authUserRole();
        if (!in_array($userRole, ['admin', 'operator'])) {
            return Response::json([
                'success' => false,
                'message' => 'Hanya admin/operator yang dapat mengembalikan aset.',
            ], 403);
        }

        $detail = $this->model->getDetail((int)$id);
        if (!$detail) {
            return Response::json([
                'success' => false,
                'message' => 'Peminjaman tidak ditemukan',
            ], 404);
        }

        $data = $this->collectFormData([
            'catatan_pengembalian',
            'kondisi_items',
        ]);

        $data['updated_by'] = $_SESSION['user']['id'];

        try {
            $this->model->markAsReturned((int)$id, $data);

            // Update kondisi items jika ada
            if (!empty($data['kondisi_items'])) {
                $kondisi = is_string($data['kondisi_items'])
                    ? json_decode($data['kondisi_items'], true)
                    : (array)$data['kondisi_items'];

                foreach ($kondisi as $detailId => $itemData) {
                    $this->model->updateDetailCondition((int)$detailId, $itemData);
                }
            }

            return Response::json([
                'success' => true,
                'message' => 'Peminjaman berhasil dikembalikan',
            ]);
        } catch (Exception $e) {
            return Response::json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * POST /peminjaman/{id}/hapus
     * Soft delete peminjaman
     */
    public function destroy($id)
    {
        $this->requirePost();
        $this->requireAuth();
        $this->requireRole('admin', 'operator');  // Only admin/operator can delete
        $this->validateCsrf();

        // Double-check: Prevent guru/siswa from deleting (force protection)
        $userRole = $this->authUserRole();
        if (!in_array($userRole, ['admin', 'operator'])) {
            return Response::json([
                'success' => false,
                'message' => 'Hanya admin/operator yang dapat menghapus peminjaman.',
            ], 403);
        }

        $detail = $this->model->getDetail((int)$id);
        if (!$detail) {
            return Response::json([
                'success' => false,
                'message' => 'Peminjaman tidak ditemukan',
            ], 404);
        }

        try {
            $this->model->softDelete((int)$id, $_SESSION['user']['id']);

            return Response::json([
                'success' => true,
                'message' => 'Peminjaman berhasil dihapus (soft delete)',
            ]);
        } catch (Exception $e) {
            return Response::json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * GET /api/peminjaman
     * API: List peminjaman dengan filter & pagination
     */
    public function apiIndex()
    {
        $this->requireAuth();
        $this->requireRole('admin', 'guru');

        $search = $this->getQuery('search', '');
        $status = $this->getQuery('status', '');
        $page   = max(1, (int)$this->getQuery('page', 1));
        $perPage = (int)$this->getQuery('per_page', 15);

        $result = $this->model->getFiltered($search, $status, $page, $perPage);

        return Response::json([
            'success' => true,
            'data'    => $result['data'],
            'total'   => $result['total'],
            'page'    => $page,
            'per_page' => $perPage,
        ]);
    }

    // ========================================================================
    // HELPER METHODS
    // ========================================================================

    /**
     * Collect form data dari request
     */
    private function collectFormData(array $fields): array
    {
        $allPost = $this->getAllPost();
        $data = [];
        foreach ($fields as $field) {
            $value = $allPost[$field] ?? null;
            $data[$field] = $value === '' ? null : $value;
        }
        return $data;
    }

    /**
     * Validate form data
     */
    private function validateData(array $rules, array $data): array
    {
        $errors = [];

        foreach ($rules as $field => $rule) {
            $value = $data[$field] ?? null;
            $ruleList = explode('|', $rule);

            foreach ($ruleList as $r) {
                $parts = explode(':', $r);
                $ruleName = $parts[0];
                $param = $parts[1] ?? null;

                if ($ruleName === 'required' && empty($value)) {
                    $errors[$field] = ucfirst($field) . ' harus diisi';
                } elseif ($ruleName === 'numeric' && $value && !is_numeric($value)) {
                    $errors[$field] = ucfirst($field) . ' harus berupa angka';
                } elseif ($ruleName === 'date' && $value && !strtotime($value)) {
                    $errors[$field] = ucfirst($field) . ' harus format tanggal yang valid';
                }
            }
        }

        return $errors;
    }
}

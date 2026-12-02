<?php

/**
 * PemeliharaanController — Controller untuk Pemeliharaan & Perbaikan
 *
 * Handles HTTP requests terkait pemeliharaan dan perbaikan inventaris
 */
class PemeliharaanController extends Controller
{
    private PemeliharaanModel $model;
    private InventarisModel $inventarisModel;

    public function __construct()
    {
        $this->model = new PemeliharaanModel();
        $this->inventarisModel = new InventarisModel();
    }

    // ══════════════════════════════════════════════════════════════
    // HTML VIEWS
    // ══════════════════════════════════════════════════════════════

    /**
     * GET /pemeliharaan
     * Dashboard pemeliharaan dengan list & statistik
     */
    public function index()
    {
        $statistik = $this->model->getStatistik();

        return $this->view('pemeliharaan/index', [
            'statistik' => $statistik,
            'tikeList' => PemeliharaanModel::TIPE_PEMELIHARAAN,
            'statusList' => PemeliharaanModel::STATUS,
            'scripts' => ['pemeliharaan'],
        ]);
    }

    /**
     * GET /pemeliharaan/tambah
     * Form tambah pemeliharaan baru
     */
    public function create()
    {
        // Ambil list inventaris untuk dropdown
        $inventaris = $this->inventarisModel->getFiltered(page: 1, perPage: 999);

        return $this->view('pemeliharaan/create', [
            'inventaris' => $inventaris['data'],
            'tipeList' => PemeliharaanModel::TIPE_PEMELIHARAAN,
            'statusList' => PemeliharaanModel::STATUS,
        ]);
    }

    /**
     * POST /pemeliharaan/tambah
     * Process form tambah pemeliharaan
     */
    public function store()
    {
        $this->requirePost();
        $this->requireAuth();
        $this->requireRole('admin');
        $this->validateCsrf();

        $data = $this->collectFormData([
            'inventaris_id',
            'tipe_pemeliharaan',
            'deskripsi',
            'biaya',
            'tanggal_mulai',
            'tanggal_selesai',
            'status',
            'teknisi',
            'suku_cadang_digunakan',
            'catatan',
        ]);

        // Validasi
        $errors = $this->validateData([
            'inventaris_id' => 'required|numeric',
            'tipe_pemeliharaan' => 'required|in:perawatan,perbaikan,servis',
            'deskripsi' => 'required|min:5',
            'tanggal_mulai' => 'required|date',
            'status' => 'in:terjadwal,sedang_dikerjakan,selesai,batal',
        ], $data);

        if ($errors) {
            return Response::json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $errors,
            ], 422);
        }

        // Check inventaris exists
        if (!$this->inventarisModel->getDetail((int)$data['inventaris_id'])) {
            return Response::json([
                'success' => false,
                'message' => 'Inventaris tidak ditemukan',
            ], 404);
        }

        $data['created_by'] = $_SESSION['user']['id'];
                $data['biaya'] = $data['biaya'] ? (float)str_replace(
                    ['.',
                    ','],
                    ['',
                    '.'],
                    $data['biaya'],
                ) : 0;

        try {
            $id = $this->model->createPemeliharaan($data);
            $this->model->addRiwayat(
                $id,
                null,
                $data['status'] ?? 'terjadwal',
                $_SESSION['user']['id'],
                'Pemeliharaan dibuat',
            );

            return Response::json([
                'success' => true,
                'message' => 'Pemeliharaan berhasil ditambahkan',
                'data' => ['id' => $id],
            ]);
        } catch (Exception $e) {
            return Response::json([
                'success' => false,
                'message' => 'Gagal menambahkan pemeliharaan: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * GET /pemeliharaan/{id}
     * Tampilkan detail pemeliharaan + riwayat
     */
    public function show($id)
    {
        $detail = $this->model->getDetail((int)$id);

        if (!$detail) {
            return $this->errorPage(404, 'Pemeliharaan tidak ditemukan');
        }

        $riwayat = $this->model->getRiwayat((int)$id);

        return $this->view('pemeliharaan/show', [
            'pemeliharaan' => $detail,
            'riwayat' => $riwayat,
            'tikeList' => PemeliharaanModel::TIPE_PEMELIHARAAN,
            'statusList' => PemeliharaanModel::STATUS,
        ]);
    }

    /**
     * GET /pemeliharaan/{id}/edit
     * Form edit pemeliharaan
     */
    public function edit($id)
    {
        $detail = $this->model->getDetail((int)$id);

        if (!$detail) {
            return $this->errorPage(404, 'Pemeliharaan tidak ditemukan');
        }

        $inventaris = $this->inventarisModel->getFiltered(page: 1, perPage: 999);

        return $this->view('pemeliharaan/edit', [
            'pemeliharaan' => $detail,
            'inventaris' => $inventaris['data'],
            'tikeList' => PemeliharaanModel::TIPE_PEMELIHARAAN,
            'statusList' => PemeliharaanModel::STATUS,
        ]);
    }

    /**
     * POST /pemeliharaan/{id}/edit
     * Process form edit pemeliharaan
     */
    public function update($id)
    {
        $this->requirePost();
        $this->requireAuth();
        $this->requireRole('admin');
        $this->validateCsrf();

        $detail = $this->model->getDetail((int)$id);
        if (!$detail) {
            return Response::json([
                'success' => false,
                'message' => 'Pemeliharaan tidak ditemukan',
            ], 404);
        }

        $data = $this->collectFormData([
            'tipe_pemeliharaan',
            'deskripsi',
            'biaya',
            'tanggal_mulai',
            'tanggal_selesai',
            'status',
            'teknisi',
            'suku_cadang_digunakan',
            'catatan',
        ]);

        // Validasi
        $errors = $this->validateData([
            'tipe_pemeliharaan' => 'in:perawatan,perbaikan,servis',
            'deskripsi' => 'min:5',
            'tanggal_mulai' => 'date',
            'status' => 'in:terjadwal,sedang_dikerjakan,selesai,batal',
        ], $data);

        if ($errors) {
            return Response::json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $errors,
            ], 422);
        }

        $data['updated_by'] = $_SESSION['user']['id'];
                $data['biaya'] = $data['biaya'] ? (float)str_replace(
                    ['.',
                    ','],
                    ['',
                    '.'],
                    $data['biaya'],
                ) : 0;

        try {
            $this->model->updatePemeliharaan((int)$id, $data);

            return Response::json([
                'success' => true,
                'message' => 'Pemeliharaan berhasil diperbarui',
            ]);
        } catch (Exception $e) {
            return Response::json([
                'success' => false,
                'message' => 'Gagal memperbarui pemeliharaan: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * POST /pemeliharaan/{id}/hapus
     * Soft delete pemeliharaan
     */
    public function destroy($id)
    {
        $this->requirePost();
        $this->requireAuth();
        $this->requireRole('admin');
        $this->validateCsrf();

        $detail = $this->model->getDetail((int)$id);
        if (!$detail) {
            return Response::json([
                'success' => false,
                'message' => 'Pemeliharaan tidak ditemukan',
            ], 404);
        }

        try {
            $this->model->softDelete((int)$id, $_SESSION['user']['id']);

            return Response::json([
                'success' => true,
                'message' => 'Pemeliharaan berhasil dihapus',
            ]);
        } catch (Exception $e) {
            return Response::json([
                'success' => false,
                'message' => 'Gagal menghapus pemeliharaan: ' . $e->getMessage(),
            ], 500);
        }
    }

    // ══════════════════════════════════════════════════════════════
    // API ENDPOINTS (JSON)
    // ══════════════════════════════════════════════════════════════

    /**
     * GET /api/pemeliharaan
     * API endpoint untuk list pemeliharaan dengan filter
     */
    public function apiIndex()
    {
        $search = $_GET['search'] ?? '';
        $status = $_GET['status'] ?? '';
        $tipe = $_GET['tipe'] ?? '';
        $inventarisId = (int)($_GET['inventaris_id'] ?? 0);
        $page = (int)($_GET['page'] ?? 1);
        $perPage = (int)($_GET['per_page'] ?? 15);

        $result = $this->model->getFiltered(
            $search,
            $status,
            $tipe,
            $inventarisId,
            $page,
            $perPage,
        );

        return Response::json([
            'success' => true,
            'data' => $result['data'],
            'total' => $result['total'],
            'page' => $page,
            'per_page' => $perPage,
        ]);
    }

    /**
     * POST /api/pemeliharaan/{id}/status
     * API update status pemeliharaan
     */
    public function updateStatus($id)
    {
        $this->requirePost();
        $this->requireAuth();
        $this->requireRole('admin');
        $this->validateCsrf();

        $detail = $this->model->getDetail((int)$id);
        if (!$detail) {
            return Response::json([
                'success' => false,
                'message' => 'Pemeliharaan tidak ditemukan',
            ], 404);
        }

        $json = json_decode(file_get_contents('php://input'), true);
        $status = $json['status'] ?? null;
        $keterangan = $json['keterangan'] ?? null;

        if (!$status) {
            return Response::json([
                'success' => false,
                'message' => 'Status tidak boleh kosong',
            ], 422);
        }

        if (!array_key_exists($status, PemeliharaanModel::STATUS)) {
            return Response::json([
                'success' => false,
                'message' => 'Status tidak valid',
            ], 422);
        }

        try {
            $this->model->updateStatus((int)$id, $status, $_SESSION['user']['id'], $keterangan);

            return Response::json([
                'success' => true,
                'message' => 'Status berhasil diperbarui',
            ]);
        } catch (Exception $e) {
            return Response::json([
                'success' => false,
                'message' => 'Gagal memperbarui status: ' . $e->getMessage(),
            ], 500);
        }
    }

    // ──────────────────────────────────────────────
    // HELPERS
    // ──────────────────────────────────────────────

    /**
     * Collect form data from POST request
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
                } elseif ($ruleName === 'min' && $value && strlen($value) < (int)$param) {
                    $errors[$field] = ucfirst($field) . ' harus minimal ' . $param . ' karakter';
                } elseif ($ruleName === 'date' && $value && !strtotime($value)) {
                    $errors[$field] = ucfirst($field) . ' harus format tanggal yang valid';
                } elseif ($ruleName === 'in' && $value) {
                    $options = explode(',', $param);
                    if (!in_array($value, $options)) {
                        $errors[$field] = ucfirst($field) . ' harus salah satu dari: ' . $param;
                    }
                }
            }
        }

        return $errors;
    }
}

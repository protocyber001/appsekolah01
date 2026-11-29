<?php

/**
 * PanitiaController
 * Mengelola daftar guru yang ditunjuk sebagai Panitia PPDB
 *
 * Routes:
 * - GET  /admin/ppdb/panitia         → index()   – list panitia
 * - POST /admin/ppdb/panitia         → store()   – tambah panitia
 * - POST /admin/ppdb/panitia/{id}/hapus → destroy() – hapus panitia (soft delete)
 */

class PanitiaController extends Controller
{
    private PanitiaModel $panitiaModel;

    public function __construct()
    {
        $this->panitiaModel = new PanitiaModel();
    }

    /**
     * Daftar Panitia PPDB
     * GET /admin/ppdb/panitia
     */
    public function index(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');

        $panitia      = $this->panitiaModel->getAllWithGuru();
        $guruTersedia = $this->panitiaModel->getGuruTersedia();

        $this->view('ppdb/admin-panitia', [
            'title'        => 'Panitia PPDB',
            'panitia'      => $panitia,
            'guruTersedia' => $guruTersedia,
            'breadcrumbs'  => [
                ['label' => 'PPDB',        'url' => '/admin/ppdb'],
                ['label' => 'Panitia PPDB', 'url' => null],
            ],
        ]);
    }

    /**
     * Tambah Panitia PPDB
     * POST /admin/ppdb/panitia
     */
    public function store(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        header('Content-Type: application/json');

        $this->validateCsrf();

        $userId = (int)($_POST['user_id'] ?? 0);

        if ($userId <= 0) {
            http_response_code(422);
            exit(json_encode(['success' => false, 'message' => 'Pilih guru terlebih dahulu']));
        }

        // Verifikasi user adalah guru aktif
        if (!$this->panitiaModel->isValidGuruUser($userId)) {
            http_response_code(422);
            exit(json_encode(['success' => false, 'message' => 'User bukan seorang guru']));
        }

        // Cek sudah ada belum (aktif)
        if ($this->panitiaModel->isAlreadyPanitia($userId)) {
            http_response_code(422);
            exit(json_encode([
                'success' => false,
                'message' => 'Guru ini sudah menjadi Panitia PPDB',
            ]));
        }

        $authUser = $this->authUser();
        $ok = $this->panitiaModel->addPanitia($userId, (int)$authUser['id']);

        if (!$ok) {
            http_response_code(500);
            exit(json_encode(['success' => false, 'message' => 'Gagal menyimpan data']));
        }

        exit(json_encode([
            'success' => true,
            'message' => 'Guru berhasil ditambahkan sebagai Panitia PPDB',
        ]));
    }

    /**
     * Hapus (soft-delete) Panitia PPDB
     * POST /admin/ppdb/panitia/{id}/hapus
     */
    public function destroy(string $id = ''): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        header('Content-Type: application/json');

        $this->validateCsrf();

        $panitiaId = (int)$id;
        $authUser  = $this->authUser();

        $ok = $this->panitiaModel->removePanitia($panitiaId, (int)$authUser['id']);

        if (!$ok) {
            http_response_code(404);
            exit(json_encode(['success' => false, 'message' => 'Data panitia tidak ditemukan']));
        }

        exit(json_encode(['success' => true, 'message' => 'Panitia PPDB berhasil dihapus']));
    }
}

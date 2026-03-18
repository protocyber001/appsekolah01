<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * JadwalPiketController — Manajemen Jadwal Guru Piket
 * ═══════════════════════════════════════════════════════════════════════════
 * Hanya admin yang boleh mengelola.
 *
 * Routes:
 *   GET  /absensi/jadwal-piket           → index()
 *   POST /api/jadwal-piket               → store()
 *   POST /api/jadwal-piket/{id}          → update()
 *   POST /api/jadwal-piket/{id}/hapus    → destroy()
 *   GET  /api/jadwal-piket               → apiIndex()
 * ═══════════════════════════════════════════════════════════════════════════
*/

require_once APP_PATH . '/Models/JadwalPiketModel.php';
require_once APP_PATH . '/Models/TahunAjaranModel.php';
require_once APP_PATH . '/Models/GuruModel.php';
class JadwalPiketController extends Controller
{
    private JadwalPiketModel $model;
    private TahunAjaranModel $taModel;
    private GuruModel $guruModel;
    public function __construct()
    {
        $this->applyMiddleware([new AuthMiddleware(), new RoleMiddleware('admin')]);
        $this->model     = new JadwalPiketModel();
        $this->taModel   = new TahunAjaranModel();
        $this->guruModel = new GuruModel();
    }

    // ── INDEX ─────────────────────────────────────────────────────────────────

    /**
     * Halaman jadwal piket — tabel + modal CRUD.
     * GET /absensi/jadwal-piket
*/
    public function index(): void
    {
        $tahunAjaran     = $this->taModel->getAktif();
        $tahunAjaranList = $this->taModel->getAllTahunAjaran();
// Ambil filter tahun ajaran dari query string (default: aktif)
        $tahunAjaranId = (int)$this->getQuery('tahun_ajaran_id', $tahunAjaran['id'] ?? 0);
        $jadwal    = $tahunAjaranId ? $this->model->getAllByTahunAjaran($tahunAjaranId) : [];
        $guruList  = $this->guruModel->getAllGuru();
        $this->view('absensi/jadwal-piket/index', [
            'title'           => 'Jadwal Piket Guru',
            'jadwal'          => $jadwal,
            'guruList'        => $guruList,
            'tahunAjaranList' => $tahunAjaranList,
            'tahunAjaranId'   => $tahunAjaranId,
            'tahunAjaran'     => $tahunAjaran,
            'breadcrumbs'     => [
                ['label' => 'Absensi', 'url' => url('/absensi')],
                ['label' => 'Jadwal Piket', 'url' => null],
            ],
        ], ['jadwalPiket']);
    }

    // ── STORE ─────────────────────────────────────────────────────────────────

    /**
     * Tambah jadwal piket baru.
     * POST /api/jadwal-piket
*/
    public function store(): void
    {
        $this->validateCsrf();
        $data = $this->_validateInput();
        if (isset($data['error'])) {
            $this->json(['success' => false, 'message' => $data['error']], 422);
        }

        $id = $this->model->create($data);
        if ($id === 0) {
            $this->json([
                'success' => false,
                'message' => 'Jadwal piket untuk guru, hari, sesi, dan tahun ajaran ini sudah ada.',
            ], 409);
        }

        if (!$id) {
            $this->json(['success' => false, 'message' => 'Gagal menyimpan jadwal.'], 500);
        }

        $jadwal = $this->model->findByIdWithGuru($id);
        $this->json([
            'success' => true,
            'message' => 'Jadwal piket berhasil ditambahkan.',
            'data'    => $jadwal,
        ]);
    }

    // ── UPDATE ────────────────────────────────────────────────────────────────

    /**
     * Update jadwal piket.
     * POST /api/jadwal-piket/{id}
*/
    public function update(int $id): void
    {
        $this->validateCsrf();
        $data = $this->_validateInput();
        if (isset($data['error'])) {
            $this->json(['success' => false, 'message' => $data['error']], 422);
        }

        $existing = $this->model->findById($id);
        if (!$existing) {
            $this->json(['success' => false, 'message' => 'Jadwal tidak ditemukan.'], 404);
        }

        $ok = $this->model->update($id, $data);
        $this->json([
            'success' => $ok,
            'message' => $ok ? 'Jadwal berhasil diperbarui.' : 'Gagal memperbarui jadwal.',
            'data'    => $ok ? $this->model->findByIdWithGuru($id) : null,
        ], $ok ? 200 : 500);
    }

    // ── DESTROY ───────────────────────────────────────────────────────────────

    /**
     * Soft-delete jadwal piket.
     * POST /api/jadwal-piket/{id}/hapus
*/
    public function destroy(int $id): void
    {
        $this->validateCsrf();
        $userId = (int)($_SESSION['user']['id'] ?? 0);
        $ok     = $this->model->softDelete($id, $userId);
        $this->json([
            'success' => $ok,
            'message' => $ok ? 'Jadwal dihapus.' : 'Gagal menghapus jadwal.',
        ], $ok ? 200 : 500);
    }

    // ── API INDEX ─────────────────────────────────────────────────────────────

    /**
     * API: Daftar jadwal per tahun ajaran (AJAX refresh).
     * GET /api/jadwal-piket?tahun_ajaran_id={id}
*/
    public function apiIndex(): void
    {
        $tahunAjaranId = (int)$this->getQuery('tahun_ajaran_id', 0);
        if (!$tahunAjaranId) {
            $ta            = $this->taModel->getAktif();
            $tahunAjaranId = (int)($ta['id'] ?? 0);
        }

        $jadwal = $tahunAjaranId ? $this->model->getAllByTahunAjaran($tahunAjaranId) : [];
        $this->json(['success' => true, 'data' => $jadwal]);
    }

    // ── HELPER ───────────────────────────────────────────────────────────────

    /**
     * Validasi + sanitasi input form jadwal.
     * Return array data atau ['error' => string]
*/
    private function _validateInput(): array
    {
        $guruId        = (int)$this->getPost('guru_id', 0);
        $tahunAjaranId = (int)$this->getPost('tahun_ajaran_id', 0);
        $hari          = trim($this->getPost('hari', ''));
        $sesi          = trim($this->getPost('sesi', 'penuh'));
        $jamMulai      = trim($this->getPost('jam_mulai', '06:30'));
        $jamSelesai    = trim($this->getPost('jam_selesai', '08:00'));
        $isActive      = (int)$this->getPost('is_active', 1);
        $catatan       = trim($this->getPost('catatan', ''));
        if (!$guruId) {
            return ['error' => 'Guru wajib dipilih.'];
        }
        if (!$tahunAjaranId) {
            return ['error' => 'Tahun ajaran wajib dipilih.'];
        }

        $hariValid = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        if (!in_array($hari, $hariValid)) {
            return ['error' => 'Hari tidak valid.'];
        }

        $sesiValid = ['pagi', 'siang', 'penuh'];
        if (!in_array($sesi, $sesiValid)) {
            return ['error' => 'Sesi tidak valid.'];
        }

        return [
            'guru_id'        => $guruId,
            'tahun_ajaran_id' => $tahunAjaranId,
            'hari'           => $hari,
            'sesi'           => $sesi,
            'jam_mulai'      => $jamMulai ?: '06:30:00',
            'jam_selesai'    => $jamSelesai ?: '08:00:00',
            'is_active'      => $isActive,
            'catatan'        => $catatan,
        ];
    }
}

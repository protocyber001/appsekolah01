<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * AbsensiQrController — QR Check-in untuk Absensi
 * ═══════════════════════════════════════════════════════════════════════════
 *
 * Routes:
 * GET  /absensi/qr-scanner — Halaman QR scanner
 * POST /api/absensi/qr-check-in — Process QR scan check-in
 * GET  /api/absensi/qr-generate/{siswa_id} — Generate QR code untuk siswa
 *
 * ═══════════════════════════════════════════════════════════════════════════
*/

require_once __DIR__ . '/../Helpers/QrCodeGenerator.php';
class AbsensiQrController extends Controller
{
    protected $model;
    public function __construct()
    {
        parent::__construct();
        $this->model = new AbsensiModel();
        QrCodeGenerator::init();
    }

    /**
     * Halaman QR Scanner untuk check-in absensi
     * Route: GET /absensi/qr-scanner
     * Untuk: Guru, Siswa (untuk self check-in)
*/
    public function scanner(): void
    {
        $this->requireAuth();
        $user = $this->authUser();
        $userRole = $user['role'];
// Guru bisa scan semua siswa, siswa hanya bisa self check-in
        $data = [
            'title' => 'QR Check-in Absensi',
            'activePage' => 'absensi',
            'pageTitle' => 'QR Scanner Check-in',
            'userRole' => $userRole,
            'userId' => $user['id'],
        ];
        $this->view('absensi/qr-scanner', $data, ['absensiQr']);
    }

    /**
     * API: Process QR scan check-in
     * Route: POST /api/absensi/qr-check-in
     *
     * Body:
     * {
     *   "qr_data": "siswa_12345_2026-03-07"
     * }
     *
     * Response:
     * {
     *   "success": true,
     *   "message": "Check-in berhasil",
     *   "data": {
     *     "siswa_id": 12345,
     *     "nama": "...",
     *     "kelas": "...",
     *     "tanggal": "2026-03-07",
     *     "waktu": "07:30:45",
     *     "status": "Hadir"
     *   }
     * }
*/
    public function apiCheckIn(): void
    {
        $this->requireAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'POST required'], 400);
            return;
        }

        $input = json_decode(file_get_contents('php://input'), true);
        $qrData = $input['qr_data'] ?? null;
        if (!$qrData) {
            $this->json(['success' => false, 'message' => 'QR data required'], 400);
            return;
        }

        // Parse QR data format: siswa_{siswa_id}_{tanggal}
        if (!preg_match('/^siswa_(\d+)_(\d{4}-\d{2}-\d{2})$/', $qrData, $matches)) {
            $this->json(['success' => false, 'message' => 'Format QR tidak valid'], 400);
            return;
        }

        $siswaId = (int)$matches[1];
        $tanggal = $matches[2];
        $user = $this->authUser();
        $userRole = $user['role'];
// Validasi: siswa hanya bisa check-in dirinya sendiri
        if ($userRole === 'siswa') {
            $currentSiswaId = $this->model->getSiswaIdFromUser($user['id'], 'siswa');
            if ($currentSiswaId !== $siswaId) {
                                $this->json(
                                    ['success' => false,
                                    'message' => 'Anda hanya bisa check-in diri sendiri'],
                                    403,
                                );
                return;
            }
        }

        // Cek apakah siswa sudah hadir hari ini
        $existingAbsensi = $this->model->getBySiswaAndTanggal($siswaId, $tanggal);
        if (!empty($existingAbsensi)) {
            $this->json([
                'success' => false,
                'message' => 'Anda sudah melakukan check-in hari ini',
                'data' => $existingAbsensi
            ], 400);
            return;
        }

        // Ambil info siswa dan kelas
        $siswaDetail = $this->model->getSiswaDetailForAbsensi($siswaId);
        if (!$siswaDetail) {
            $this->json(['success' => false, 'message' => 'Data siswa tidak ditemukan'], 404);
            return;
        }

        // Ambil tahun ajaran aktif
        $tahunAjaranModel = new TahunAjaranModel();
        $tahunAjaran = $tahunAjaranModel->getTahunAjaranAktif();
        if (!$tahunAjaran) {
            $this->json(['success' => false, 'message' => 'Tahun ajaran tidak ditemukan'], 500);
            return;
        }

        // Insert absensi record
        $waktuCheckIn = date('H:i:s');
        $absensiData = [
            'siswa_id' => $siswaId,
            'kelas_id' => $siswaDetail['kelas_id'],
            'tahun_ajaran_id' => $tahunAjaran['id'],
            'tanggal' => $tanggal,
            'status' => 'Hadir',
            'waktu_check_in' => $waktuCheckIn,
            'tipe_absensi' => 'qr',
            'keterangan' => 'Check-in via QR code',
        ];
        $inserted = $this->model->insert($absensiData);
        if ($inserted) {
            $this->json([
                'success' => true,
                'message' => 'Check-in berhasil ✓',
                'data' => [
                    'siswa_id' => $siswaId,
                    'nama' => $siswaDetail['nama_lengkap'],
                    'kelas' => $siswaDetail['nama_kelas'],
                    'tanggal' => $tanggal,
                    'waktu' => $waktuCheckIn,
                    'status' => 'Hadir'
                ]
            ]);
        } else {
            $this->json(['success' => false, 'message' => 'Gagal menyimpan absensi'], 500);
        }
    }

    /**
     * API: Generate QR code untuk siswa tertentu
     * Route: GET /api/absensi/qr-generate/{siswa_id}
     *
     * Query string: ?tanggal=2026-03-07 (optional, default hari ini)
     *
     * Response:
     * {
     *   "success": true,
     *   "data": {
     *     "qr_code_url": "/qr-codes/absensi_siswa_123_2026-03-07.png",
     *     "qr_data": "siswa_123_2026-03-07",
     *     "siswa_id": 123,
     *     "tanggal": "2026-03-07"
     *   }
     * }
*/
    public function apiGenerateQr(int $siswaId): void
    {
        $this->requireAuth();
        $this->requireRole('admin', 'guru');
        $tanggal = $_GET['tanggal'] ?? date('Y-m-d');
// Validate tanggal format
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
                        $this->json(
                            ['success' => false,
                            'message' => 'Format tanggal tidak valid (Y-m-d)'],
                            400,
                        );
            return;
        }

        // Cek siswa ada
        $siswaModel = new SiswaModel();
        $siswa = $siswaModel->findById($siswaId);
        if (!$siswa) {
            $this->json(['success' => false, 'message' => 'Siswa tidak ditemukan'], 404);
            return;
        }

        // Generate QR code data
        $qrData = "siswa_{$siswaId}_{$tanggal}";
        $filename = "absensi_siswa_{$siswaId}_{$tanggal}";
        try {
            $result = QrCodeGenerator::generate($qrData, $filename, 300);
            if (isset($result['error'])) {
                $this->json(['success' => false, 'message' => $result['error']], 500);
                return;
            }

            $this->json([
                'success' => true,
                'data' => [
                    'qr_code_url' => $result['url'],
                    'qr_data' => $qrData,
                    'siswa_id' => $siswaId,
                    'nama_siswa' => $siswa['nama_lengkap'],
                    'tanggal' => $tanggal
                ]
            ]);
        } catch (Exception $e) {
            $this->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * API: Get QR codes untuk semua siswa di kelas (untuk bulk print)
     * Route: GET /api/absensi/qr-generate-bulk
     *
     * Query string: ?kelas_id=1&tanggal=2026-03-07&tahun_ajaran_id=1
     *
     * Response: Array of QR codes
*/
    public function apiGenerateQrBulk(): void
    {
        $this->requireAuth();
        $this->requireRole('admin', 'guru');
        $kelasId = (int)($_GET['kelas_id'] ?? 0);
        $tahunAjaranId = (int)($_GET['tahun_ajaran_id'] ?? 0);
        $tanggal = $_GET['tanggal'] ?? date('Y-m-d');
        if (!$kelasId || !$tahunAjaranId) {
                        $this->json(
                            ['success' => false,
                            'message' => 'kelas_id dan tahun_ajaran_id required'],
                            400,
                        );
            return;
        }

        // Ambil semua siswa di kelas
        $siswaList = $this->model->getSiswaByKelas($kelasId, $tahunAjaranId);
        if (empty($siswaList)) {
            $this->json(['success' => false, 'message' => 'Tidak ada siswa di kelas ini'], 404);
            return;
        }

        $qrCodes = [];
        foreach ($siswaList as $siswa) {
            $qrData = "siswa_{$siswa['id']}_{$tanggal}";
            $filename = "absensi_siswa_{$siswa['id']}_{$tanggal}";
            try {
                $result = QrCodeGenerator::generate($qrData, $filename, 250);
                if (!isset($result['error'])) {
                    $qrCodes[] = [
                        'siswa_id' => $siswa['id'],
                        'nama' => $siswa['nama_lengkap'],
                        'nisn' => $siswa['nisn'],
                        'qr_url' => $result['url'],
                    ];
                }
            } catch (Exception $e) {
    // Skip jika gagal
                continue;
            }
        }

        $this->json([
            'success' => true,
            'total' => count($qrCodes),
            'data' => $qrCodes
        ]);
    }

    /**
     * Halaman untuk print QR codes dalam format A4 sheet
     * Route: GET /absensi/qr-print/{kelas_id}
     * Query: ?tanggal=2026-03-07&tahun_ajaran_id=1
*/
    public function printQrCodes(int $kelasId): void
    {
        $this->requireAuth();
        $this->requireRole('admin', 'guru');
        $tahunAjaranId = (int)($_GET['tahun_ajaran_id'] ?? 0);
        $tanggal = $_GET['tanggal'] ?? date('Y-m-d');
        if (!$tahunAjaranId) {
            $this->redirect('/absensi');
            return;
        }

        // Ambil semua siswa di kelas
        $siswaList = $this->model->getSiswaByKelas($kelasId, $tahunAjaranId);
        $kelasModel = new KelasModel();
        $kelas = $kelasModel->findById($kelasId);
// Generate QR codes
        $qrCodes = [];
        foreach ($siswaList as $siswa) {
            $qrData = "siswa_{$siswa['id']}_{$tanggal}";
            $filename = "absensi_siswa_{$siswa['id']}_{$tanggal}";
            try {
                $result = QrCodeGenerator::generate($qrData, $filename, 200);
                if (!isset($result['error'])) {
                    $qrCodes[] = [
                        'siswa_id' => $siswa['id'],
                        'nama' => $siswa['nama_lengkap'],
                        'nisn' => $siswa['nisn'],
                        'qr_url' => $result['url'],
                    ];
                }
            } catch (Exception $e) {
                continue;
            }
        }

        $this->view('absensi/qr-print', [
            'kelas' => $kelas,
            'tanggal' => $tanggal,
            'siswa_list' => $qrCodes,
            'total' => count($qrCodes),
        ]);
    }
}

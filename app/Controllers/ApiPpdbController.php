<?php

require_once __DIR__ . '/../Core/Controller.php';

/**
 * API Controller untuk PPDB
 * Menangani AJAX request dari admin panel dan calon siswa
 */
class ApiPpdbController extends Controller
{
    protected PDO $pdo;
    protected CalonSiswaModel $calonModel;
    protected HasilSeleksiModel $hasilModel;
    protected RegistrasiUlangModel $registrasiModel;
    protected PembayaranPendaftaranModel $pembayaranModel;

    public function __construct()
    {
        $this->calonModel = new CalonSiswaModel();
        $this->hasilModel = new HasilSeleksiModel();
        $this->registrasiModel = new RegistrasiUlangModel();
        $this->pembayaranModel = new PembayaranPendaftaranModel();
        $this->pdo = $this->calonModel->getPdo();
        
        // Require authentication
        $this->requireAuth();
    }

    protected function isPpdbReadOnlyNow(): bool
    {
        try {
            $stmt = $this->pdo->query("\n                SELECT tanggal_pengumuman\n                FROM seleksi_ppdb\n                ORDER BY\n                    CASE\n                        WHEN status = 'aktif' AND DATE(NOW()) BETWEEN tanggal_mulai AND tanggal_selesai THEN 0\n                        WHEN status = 'aktif' THEN 1\n                        ELSE 2\n                    END,\n                    tanggal_mulai DESC,\n                    created_at DESC\n                LIMIT 1\n            ");
            $row = $stmt ? $stmt->fetch(\PDO::FETCH_ASSOC) : false;
            if (!$row) {
                return false;
            }

            $tanggalPengumuman = trim((string)($row['tanggal_pengumuman'] ?? ''));
            if ($tanggalPengumuman === '') {
                return false;
            }

            $pengumumanTs = strtotime($tanggalPengumuman);
            if ($pengumumanTs === false) {
                return false;
            }

            $freezeAt = strtotime(date('Y-m-d 00:00:00', $pengumumanTs));
            if ($freezeAt === false) {
                return false;
            }

            return time() >= $freezeAt;
        } catch (\Throwable $e) {
            return false;
        }
    }

    protected function enforcePpdbWritable()
    {
        if (!$this->isPpdbReadOnlyNow()) {
            return null;
        }

        return $this->errorResponse('Modul PPDB sedang read-only sejak tanggal pengumuman (00:00). Semua proses perubahan data dikunci.', 423);
    }

    /**
     * GET /api/ppdb/calon/{id}
     * Ambil detail calon siswa
     */
    public function getCalonDetail($calonId)
    {
        try {
            $calon = $this->calonModel->findById((int)$calonId);
            
            if (!$calon) {
                return $this->errorResponse('Calon siswa tidak ditemukan', 404);
            }
            
            // Check access: admin atau calon sendiri
            if ($_SESSION['user']['role'] !== 'admin' && $_SESSION['user']['id'] !== $calon['id']) {
                return $this->errorResponse('Akses ditolak', 403);
            }
            
            return $this->successResponse($calon, 'Detail calon siswa');
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * GET /api/ppdb/hasil/{id}
     * Ambil hasil seleksi
     */
    public function getHasilDetail($hasilId)
    {
        try {
            $stmt = $this->pdo->prepare(
                "SELECT
                    hs.*,
                    hs.status_seleksi AS status,
                    hs.nilai_akhir AS nilai_tes,
                    cs.nama_lengkap
                FROM hasil_seleksi hs
                LEFT JOIN calon_siswa cs ON cs.id = hs.calon_id
                WHERE hs.id = :id
                LIMIT 1"
            );
            $stmt->execute([':id' => (int)$hasilId]);
            $hasil = $stmt->fetch(PDO::FETCH_ASSOC) ?: false;
            
            if (!$hasil) {
                return $this->errorResponse('Hasil seleksi tidak ditemukan', 404);
            }
            
            // Check access: admin atau calon yang bersangkutan
            if ($_SESSION['user']['role'] !== 'admin') {
                return $this->errorResponse('Akses ditolak', 403);
            }
            
            return $this->successResponse($hasil, 'Detail hasil seleksi');
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * PUT /api/ppdb/hasil/{id}
     * Update hasil seleksi (admin only)
     */
    public function updateHasil($hasilId)
    {
        try {
            $this->requireRole('admin');
            
            $data = $this->getJsonInput();
            
            // Validate
            $errors = [];
            if (isset($data['status']) && !in_array($data['status'], ['diterima', 'ditolak', 'cadangan'])) {
                $errors['status'] = 'Status tidak valid';
            }
            
            if (!empty($errors)) {
                return $this->errorResponse('Validasi gagal', 422, $errors);
            }
            
            // Update
            $updateData = [];
            if (isset($data['status'])) $updateData['status'] = $data['status'];
            if (isset($data['catatan'])) $updateData['catatan'] = $data['catatan'];
            
            if (empty($updateData)) {
                return $this->errorResponse('Tidak ada data yang diupdate', 400);
            }
            
            $stmt = $this->pdo->prepare("
                UPDATE hasil_seleksi
                SET status_seleksi = :status,
                    catatan = :catatan,
                    updated_at = NOW()
                WHERE id = :id
            ");
            
            $stmt->execute([
                ':id' => (int)$hasilId,
                ':status' => $updateData['status'] ?? null,
                ':catatan' => $updateData['catatan'] ?? null,
            ]);
            
            activity_log('update', 'hasil_seleksi', (int)$hasilId, null, null, $updateData);
            
            return $this->successResponse(null, 'Hasil seleksi berhasil diupdate');
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * POST /api/ppdb/generate-nisn
     * Generate NISN untuk registrasi ulang
     */
    public function generateNisn()
    {
        try {
            $readOnlyResponse = $this->enforcePpdbWritable();
            if ($readOnlyResponse !== null) {
                return $readOnlyResponse;
            }

            $this->requireAuth();
            
            $calonId = $_SESSION['user']['id'] ?? null;
            if (!$calonId) {
                return $this->errorResponse('User tidak valid', 401);
            }
            
            // Get calon data
            $calon = $this->calonModel->findById($calonId);
            if (!$calon) {
                return $this->errorResponse('Calon siswa tidak ditemukan', 404);
            }
            
            // Generate NISN
            $nisn = $this->registrasiModel->generateNISN();
            
            return $this->successResponse(['nisn' => $nisn], 'NISN berhasil dihasilkan');
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * POST /api/ppdb/generate-nis
     * Generate NIS untuk registrasi ulang berdasarkan kelas
     */
    public function generateNis()
    {
        try {
            $readOnlyResponse = $this->enforcePpdbWritable();
            if ($readOnlyResponse !== null) {
                return $readOnlyResponse;
            }

            $this->requireAuth();
            
            $data = $this->getJsonInput();
            $kelasId = $data['kelas_id'] ?? null;
            
            if (!$kelasId) {
                return $this->errorResponse('Kelas harus dipilih', 400);
            }
            
            // Generate NIS berdasarkan kelas
            $nis = $this->registrasiModel->generateNIS((int)$kelasId);
            
            return $this->successResponse(['nis' => $nis], 'NIS berhasil dihasilkan');
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * POST /api/ppdb/pembayaran/process
     * Process pembayaran dengan metode yang dipilih
     */
    public function processPembayaran()
    {
        try {
            $readOnlyResponse = $this->enforcePpdbWritable();
            if ($readOnlyResponse !== null) {
                return $readOnlyResponse;
            }

            $this->requireAuth();
            
            $data = $this->getJsonInput();
            $metode = $data['metode'] ?? null;
            
            if (!$metode || !in_array($metode, ['transfer', 'ewallet', 'card', 'va'])) {
                return $this->errorResponse('Metode pembayaran tidak valid', 400);
            }
            
            $calonId = $_SESSION['user']['id'] ?? null;
            if (!$calonId) {
                return $this->errorResponse('User tidak valid', 401);
            }
            
            // Get pembayaran record
            $pembayaran = $this->pembayaranModel->getByCalon($calonId);
            if (!$pembayaran) {
                return $this->errorResponse('Data pembayaran tidak ditemukan', 404);
            }
            
            // Integrasi dengan gateway pembayaran (Midtrans/iPaymu)
            // Untuk sekarang, return dummy redirect URL
            $redirectUrl = $this->createPaymentUrl($pembayaran, $metode);
            
            return $this->successResponse(
                ['redirect_url' => $redirectUrl],
                'Pembayaran siap diproses'
            );
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Helper: Create payment gateway URL
     */
    protected function createPaymentUrl($pembayaran, $metode)
    {
        // TODO: Integrasi dengan Midtrans / iPaymu
        // Untuk sekarang return dummy URL
        
        $params = [
            'id' => $pembayaran['id'],
            'method' => $metode,
            'amount' => $pembayaran['nominal'],
            'timestamp' => time(),
        ];
        
        // Simulasi: return callback URL
        return url('/callback/pembayaran?' . http_build_query($params));
    }

    /**
     * POST /callback/pembayaran
     * Webhook callback dari payment gateway
     */
    public function paymentCallback()
    {
        try {
            $readOnlyResponse = $this->enforcePpdbWritable();
            if ($readOnlyResponse !== null) {
                return $readOnlyResponse;
            }

            // Get input (bisa dari POST atau JSON)
            $data = $_POST ?: $this->getJsonInput();
            
            $transactionId = $data['transaction_id'] ?? null;
            $status = $data['status'] ?? null;
            $pembayaranId = $data['id'] ?? null;
            
            if (!$pembayaranId || !$status) {
                return $this->errorResponse('Data callback tidak lengkap', 400);
            }
            
            $pembayaran = $this->pembayaranModel->findById((int)$pembayaranId);
            if (!$pembayaran) {
                return $this->errorResponse('Data pembayaran tidak ditemukan', 404);
            }
            
            // Kepemilikan: hanya calon pemilik pembayaran yang boleh memicu callback simulasi ini
            $userId = (int)($_SESSION['user']['id'] ?? 0);
            if ((int)($pembayaran['calon_id'] ?? 0) !== $userId) {
                return $this->errorResponse('Akses ditolak', 403);
            }
            
            // Idempoten: pembayaran yang sudah verified tidak dapat diproses ulang
            if (($pembayaran['status'] ?? '') === 'verified') {
                return $this->successResponse(null, 'Pembayaran sudah diverifikasi sebelumnya');
            }
            
            if ($status === 'success' || $status === 'verified') {
                $stmt = $this->pdo->prepare("
                    UPDATE pembayaran_pendaftaran
                    SET status = 'verified',
                        verified_at = NOW(),
                        transaction_id = :transaction_id,
                        updated_at = NOW()
                    WHERE id = :id
                ");
                $stmt->execute([
                    ':id' => (int)$pembayaranId,
                    ':transaction_id' => $transactionId,
                ]);
                
                activity_log('verify', 'pembayaran_pendaftaran', (int)$pembayaranId, ['status' => 'verified']);
                
                // Update calon status
                $this->calonModel->updateStatusPembayaran((int)$pembayaran['calon_id'], 'verified');
            } elseif ($status === 'failed' || $status === 'expired') {
                $stmt = $this->pdo->prepare("
                    UPDATE pembayaran_pendaftaran
                    SET status = :status,
                        updated_at = NOW()
                    WHERE id = :id
                ");
                $stmt->execute([
                    ':id' => (int)$pembayaranId,
                    ':status' => $status === 'expired' ? 'expired' : 'pending',
                ]);
            } else {
                return $this->errorResponse('Status pembayaran tidak valid', 400);
            }
            
            return $this->successResponse(null, 'Callback berhasil diproses');
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Helper: Require specific role
     */
    protected function requireRole(string ...$roles): void
    {
        $userRole = (string)($_SESSION['user']['role'] ?? '');
        $ppdbRole = (string)($_SESSION['user']['ppdb_role'] ?? '');

        $hasAccess = in_array($userRole, $roles, true)
            || ($ppdbRole !== '' && in_array($ppdbRole, $roles, true));

        if (!$hasAccess) {
            $this->errorResponse('Akses ditolak', 403);
        }
    }

    /**
     * Helper: Get JSON input
     */
    protected function getJsonInput()
    {
        $input = file_get_contents('php://input');
        return json_decode($input, true) ?? [];
    }

    /**
     * Helper: Response sukses JSON dengan format standar proyek
     */
    protected function successResponse($data = null, string $message = 'Berhasil', int $status = 200): never
    {
        $payload = [
            'success' => true,
            'data' => $data,
            'message' => $message,
        ];

        $this->json($payload, $status);
    }

    /**
     * Helper: Response error JSON dengan format standar proyek
     */
    protected function errorResponse(string $message, int $status = 400, array $errors = []): never
    {
        $payload = [
            'success' => false,
            'message' => $message,
            'errors' => (object) $errors,
        ];

        $this->json($payload, $status);
    }
}

<?php

namespace App\Controllers;

use App\Models\CalonSiswaModel;
use App\Models\HasilSeleksiModel;
use App\Models\RegistrasiUlangModel;
use App\Models\PembayaranPendaftaranModel;

/**
 * API Controller untuk PPDB
 * Menangani AJAX request dari admin panel dan calon siswa
 */
class ApiPpdbController extends BaseController
{
    protected CalonSiswaModel $calonModel;
    protected HasilSeleksiModel $hasilModel;
    protected RegistrasiUlangModel $registrasiModel;
    protected PembayaranPendaftaranModel $pembayaranModel;

    public function __construct()
    {
        parent::__construct();
        
        $this->calonModel = new CalonSiswaModel();
        $this->hasilModel = new HasilSeleksiModel();
        $this->registrasiModel = new RegistrasiUlangModel();
        $this->pembayaranModel = new PembayaranPendaftaranModel();
        
        // Require authentication
        $this->requireAuth();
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
            $hasil = $this->hasilModel->findById((int)$hasilId);
            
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
            if (isset($data['nilai_tes'])) $updateData['nilai_tes'] = $data['nilai_tes'];
            if (isset($data['urutan_rangking'])) $updateData['urutan_rangking'] = $data['urutan_rangking'];
            if (isset($data['catatan'])) $updateData['catatan'] = $data['catatan'];
            
            if (empty($updateData)) {
                return $this->errorResponse('Tidak ada data yang diupdate', 400);
            }
            
            $stmt = $this->pdo->prepare("
                UPDATE hasil_seleksi
                SET status = :status,
                    nilai_tes = :nilai_tes,
                    urutan_rangking = :urutan_rangking,
                    catatan = :catatan,
                    updated_at = NOW()
                WHERE id = :id
            ");
            
            $stmt->execute([
                ':id' => (int)$hasilId,
                ':status' => $updateData['status'] ?? null,
                ':nilai_tes' => $updateData['nilai_tes'] ?? null,
                ':urutan_rangking' => $updateData['urutan_rangking'] ?? null,
                ':catatan' => $updateData['catatan'] ?? null,
            ]);
            
            activity_log('update', 'hasil_seleksi', (int)$hasilId, $updateData);
            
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
            // Get input (bisa dari POST atau JSON)
            $data = $_POST ?: $this->getJsonInput();
            
            $transactionId = $data['transaction_id'] ?? null;
            $status = $data['status'] ?? null;
            $pembayaranId = $data['id'] ?? null;
            
            if (!$pembayaranId || !$status) {
                return $this->errorResponse('Data callback tidak lengkap', 400);
            }
            
            // Update pembayaran status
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
                $pembayaran = $this->pembayaranModel->findById((int)$pembayaranId);
                if ($pembayaran) {
                    $this->calonModel->updateStatusPembayaran($pembayaran['calon_id'], 'verified');
                }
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
            }
            
            return $this->successResponse(null, 'Callback berhasil diproses');
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Helper: Require specific role
     */
    protected function requireRole($role)
    {
        if ($_SESSION['user']['role'] !== $role) {
            http_response_code(403);
            exit(json_encode(['success' => false, 'message' => 'Akses ditolak']));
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
}

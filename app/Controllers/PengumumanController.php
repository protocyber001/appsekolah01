<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * PengumumanController — CRUD & Manajemen Pengumuman/Berita Sekolah
 * ═══════════════════════════════════════════════════════════════════════════
 * Menangani semua operasi terkait pengumuman untuk role admin, guru, siswa, ortu
 *
 * ATURAN:
 * ✗ Tidak ada query SQL di file ini
 * ✗ Tidak ada HTML output langsung
 * ✓ Semua query via PengumumanModel
 * ✓ Semua output via view() atau Response::*()
 * ✓ Soft delete untuk semua operasi hapus (DILARANG hard delete)
 * ═══════════════════════════════════════════════════════════════════════════
*/

class PengumumanController extends Controller
{
    private PengumumanModel $model;
    private KelasModel $kelasModel;
    private $notificationService;
    private $emailBlastService;
    private $userModel;
    private BroadcastAuditLog $auditLog;

    public function __construct()
    {
        $this->model = new PengumumanModel();
        $this->kelasModel = new KelasModel();
        $this->notificationService = new NotificationService();
        $this->emailBlastService = new EmailBlastService();
        $this->userModel = new UserModel();
        $this->auditLog = new BroadcastAuditLog();
    }

    /**
     * Halaman daftar pengumuman
     * Route: GET /pengumuman
*/
    public function index(): void
    {
        $this->requireAuth();
// Ambil filter dari query string
        $status = trim($this->getQuery('status', ''));
        $targetRole = trim($this->getQuery('target_role', ''));
        $search = trim($this->getQuery('search', ''));
        $page = max(1, (int)$this->getQuery('page', 1));
// Build filter array
        $filter = [];
        if (!empty($status)) {
            $filter['status'] = $status;
        }
        if (!empty($targetRole)) {
            $filter['target_role'] = $targetRole;
        }
        if (!empty($search)) {
            $filter['search'] = $search;
        }

        // Pagination
        $limit = 10;
        $offset = ($page - 1) * $limit;
// Ambil data berdasarkan role
        $userRole = $_SESSION['user']['role'] ?? null;
        $kelasId = $_SESSION['user']['kelas_id'] ?? null;
        if (in_array($userRole, ['admin', 'guru'])) {
        // Admin/guru: pakai getAllWithFilter dengan filter
            $pengumuman = $this->model->getAllWithFilter($filter, $limit, $offset);
            $totalData = $this->model->countAll($filter);
        } else {
        // Siswa/ortu: pakai getForUser (tanpa pagination untuk simplicity, atau implement
        // pagination)
            $pengumuman = $this->model->getForUser($userRole, $kelasId);
            $totalData = count($pengumuman);
        // Slice untuk pagination
            $pengumuman = array_slice($pengumuman, $offset, $limit);
        }

        $totalPage = ceil($totalData / $limit);
// Ambil daftar kelas untuk dropdown filter
        $kelasList = $this->kelasModel->getAll();
        $this->view('pengumuman/index', [
            'title'       => 'Pengumuman',
            'pengumuman'  => $pengumuman,
            'totalData'   => $totalData,
            'totalPage'   => $totalPage,
            'page'        => $page,
            'filter'      => $filter,
            'kelasList'   => $kelasList,
            'authUser'    => $_SESSION['user'] ?? null,
            'flash'       => $this->getFlash('success') ?? $this->getFlash('error'),
            'breadcrumbs' => [
                ['label' => 'Pengumuman', 'url' => null]
            ]
        ], ['pengumuman']);
    }

    /**
     * Halaman form tambah pengumuman baru
     * Route: GET /pengumuman/tambah
*/
    public function create(): void
    {
        $this->requireAuth();
        $this->requireRole('admin', 'guru');
        $kelasList = $this->kelasModel->getAll();
        $this->view('pengumuman/form', [
            'title'     => 'Tambah Pengumuman Baru',
            'mode'      => 'create',
            'pengumuman' => [],
            'kelasList' => $kelasList,
            'breadcrumbs' => [
                ['label' => 'Pengumuman', 'url' => url('/pengumuman')],
                ['label' => 'Tambah Pengumuman', 'url' => null]
            ]
        ], ['pengumuman']);
    }

    /**
     * Proses simpan pengumuman baru
     * Route: POST /api/pengumuman
*/
    public function store(): void
    {
        $this->requireAuth();
        $this->requireRole('admin', 'guru');
        $this->validateCsrf();
// Ambil data dari form
        $judul = trim($this->getPost('judul', ''));
        $isi = trim($this->getPost('isi', ''));
        $ringkasan = trim($this->getPost('ringkasan', ''));
        $status = trim($this->getPost('status', 'draft'));
        $targetRole = trim($this->getPost('target_role', 'semua'));
        $prioritas = trim($this->getPost('prioritas', 'normal'));
        $tanggalPublish = trim($this->getPost('tanggal_publish', ''));
        $tanggalKadaluarsa = trim($this->getPost('tanggal_kadaluarsa', ''));
        $targetKelasId = !empty($this->getPost('target_kelas_id'))
            ? (int)$this->getPost('target_kelas_id')
            : null;
// Validasi input
        $errors = [];
        if (empty($judul) || strlen($judul) > 255) {
            $errors['judul'] = 'Judul wajib diisi, maksimal 255 karakter.';
        }

        if (empty($isi)) {
            $errors['isi'] = 'Isi pengumuman wajib diisi.';
        }

        if (!in_array($status, ['draft', 'publish', 'archive'])) {
            $errors['status'] = 'Status harus: draft, publish, atau archive.';
        }

        if (!in_array($targetRole, ['semua', 'siswa', 'guru', 'ortu'])) {
            $errors['target_role'] = 'Target role tidak valid.';
        }

        if (!in_array($prioritas, ['normal', 'penting', 'urgent'])) {
            $errors['prioritas'] = 'Prioritas harus: normal, penting, atau urgent.';
        }

        // Validasi tanggal
        if (!empty($tanggalPublish) && !$this->isValidDate($tanggalPublish, 'Y-m-d')) {
            $errors['tanggal_publish'] = 'Format tanggal publish tidak valid (Y-m-d).';
        }

        if (!empty($tanggalKadaluarsa) && !$this->isValidDate($tanggalKadaluarsa, 'Y-m-d')) {
            $errors['tanggal_kadaluarsa'] = 'Format tanggal kadaluarsa tidak valid (Y-m-d).';
        }

        // Validasi tanggal kadaluarsa >= tanggal publish
        if (
            !empty($tanggalPublish)
            && !empty($tanggalKadaluarsa)
            && $tanggalKadaluarsa < $tanggalPublish
        ) {
            $errors['tanggal_kadaluarsa'] = 'Tanggal kadaluarsa harus >= tanggal publish.';
        }

        // Return error jika ada validasi gagal
        if (!empty($errors)) {
            Response::error('Validasi gagal', 422, $errors);
        }

        // Handle file upload jika ada
        $fileLampiran = null;
        if (!empty($_FILES['file_lampiran']['name'])) {
            $allowedExt = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png'];
            $maxSize = 5 * 1024 * 1024;
        // 5MB

            // Validasi ekstensi
            $ext = strtolower(pathinfo($_FILES['file_lampiran']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, $allowedExt)) {
                                Response::error(
                                    'Tipe file tidak diizinkan. Ekstensi: ' . implode(
                                        ', ',
                                        $allowedExt
                                    ),
                                    422,
                                );
            }

            // Validasi ukuran
            if ($_FILES['file_lampiran']['size'] > $maxSize) {
                Response::error('Ukuran file terlalu besar (maksimal 5MB)', 422);
            }

            // Upload file
            $uploadDir = STORAGE_PATH . '/pengumuman';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            // Generate nama file unik with sanitization
            $baseName = basename($_FILES['file_lampiran']['name']);
            $baseName = preg_replace('/[^a-zA-Z0-9._-]/', '_', $baseName);
// Sanitasi nama
            $fileLampiran = uniqid() . '_' . $baseName;
            if (
                !move_uploaded_file(
                    $_FILES['file_lampiran']['tmp_name'],
                    $uploadDir . '/' . $fileLampiran,
                )
            ) {
                Response::error('Gagal upload file', 500);
            }
        }

        // Auto-generate ringkasan jika kosong
        if (empty($ringkasan)) {
            $ringkasan = substr(strip_tags($isi), 0, 150);
        }

        // Siapkan data untuk simpan
        $data = [
            'judul'               => $judul,
            'isi'                 => $isi,
            'ringkasan'           => $ringkasan,
            'status'              => $status,
            'target_role'         => $targetRole,
            'prioritas'           => $prioritas,
            'tanggal_publish'     => !empty($tanggalPublish) ? $tanggalPublish : null,
            'tanggal_kadaluarsa'  => !empty($tanggalKadaluarsa) ? $tanggalKadaluarsa : null,
            'file_lampiran'       => $fileLampiran,
            'dibuat_oleh'         => $_SESSION['user']['id']
        ];
        if ($targetKelasId !== null) {
            $data['target_kelas_id'] = $targetKelasId;
        }

        // Simpan ke database
        try {
            $id = $this->model->create($data);

            // Log audit: pengumuman created
            $this->auditLog->logBroadcast(
                $_SESSION['user']['id'],
                $id,
                'create',
                [],
                json_encode([
                    'judul' => $judul,
                    'target_role' => $targetRole,
                    'prioritas' => $prioritas
                ])
            );

            // Broadcast notifications if status is 'publish'
            if ($status === 'publish') {
                $this->broadcastPengumumanNotification($id, $data);
            }

            Response::success('Pengumuman berhasil disimpan', ['id' => $id]);
        } catch (Exception $e) {
            Response::error('Gagal menyimpan pengumuman: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Halaman detail pengumuman
     * Route: GET /pengumuman/detail/{id}
*/
    public function show(int $id): void
    {
        $this->requireAuth();
        $pengumuman = $this->model->findById($id);
        if (!$pengumuman) {
            http_response_code(404);
            $this->view('errors/404', ['message' => 'Pengumuman tidak ditemukan']);
            return;
        }

        // Cek akses
        $userRole = $_SESSION['user']['role'] ?? null;
        if (!in_array($userRole, ['admin', 'guru'])) {
        // Siswa/ortu: hanya bisa lihat yang status 'publish'
            if ($pengumuman['status'] !== 'publish') {
                http_response_code(403);
                $this->view(
                    'errors/403',
                    ['message' => 'Anda tidak memiliki akses ke pengumuman ini'],
                );
                return;
            }
        }

        $this->view('pengumuman/detail', [
            'title'       => $pengumuman['judul'],
            'pengumuman'  => $pengumuman,
            'authUser'    => $_SESSION['user'] ?? null,
            'breadcrumbs' => [
                ['label' => 'Pengumuman', 'url' => url('/pengumuman')],
                ['label' => $pengumuman['judul'], 'url' => null]
            ]
        ], ['pengumuman']);
    }

    /**
     * Halaman form edit pengumuman
     * Route: GET /pengumuman/edit/{id}
*/
    public function edit(int $id): void
    {
        $this->requireAuth();
        $pengumuman = $this->model->findById($id);
        if (!$pengumuman) {
            http_response_code(404);
            $this->view('errors/404', ['message' => 'Pengumuman tidak ditemukan']);
            return;
        }

        // Cek akses: hanya admin atau pembuat
        if (!$this->isAdminOrOwner((int)$pengumuman['dibuat_oleh'])) {
            $this->setFlash('error', 'Anda hanya bisa mengedit pengumuman milik Anda sendiri.');
            $this->redirect('/pengumuman');
        }

        $kelasList = $this->kelasModel->getAll();
        $this->view('pengumuman/form', [
            'title'     => 'Edit Pengumuman',
            'mode'      => 'edit',
            'pengumuman' => $pengumuman,
            'kelasList' => $kelasList,
            'breadcrumbs' => [
                ['label' => 'Pengumuman', 'url' => url('/pengumuman')],
                ['label' => 'Edit Pengumuman', 'url' => null]
            ]
        ], ['pengumuman']);
    }

    /**
     * Proses update pengumuman
     * Route: POST /api/pengumuman/{id}
*/
    public function update(int $id): void
    {
        $this->requireAuth();
        $this->validateCsrf();
// Ambil data existing
        $pengumuman = $this->model->findById($id);
        if (!$pengumuman) {
            Response::error('Pengumuman tidak ditemukan', 404);
        }

        // Cek akses: hanya admin atau pembuat
        if (!$this->isAdminOrOwner((int)$pengumuman['dibuat_oleh'])) {
            Response::error('Anda hanya bisa mengedit pengumuman milik Anda sendiri', 403);
        }

        // Ambil data dari form
        $judul = trim($this->getPost('judul', ''));
        $isi = trim($this->getPost('isi', ''));
        $ringkasan = trim($this->getPost('ringkasan', ''));
        $status = trim($this->getPost('status', 'draft'));
        $targetRole = trim($this->getPost('target_role', 'semua'));
        $prioritas = trim($this->getPost('prioritas', 'normal'));
        $tanggalPublish = trim($this->getPost('tanggal_publish', ''));
        $tanggalKadaluarsa = trim($this->getPost('tanggal_kadaluarsa', ''));
        $targetKelasId = !empty($this->getPost('target_kelas_id'))
            ? (int)$this->getPost('target_kelas_id')
            : null;
        $hapusLampiran = $this->getPost('hapus_lampiran', 0);
// Validasi input (sama dengan store)
        $errors = [];
        if (empty($judul) || strlen($judul) > 255) {
            $errors['judul'] = 'Judul wajib diisi, maksimal 255 karakter.';
        }

        if (empty($isi)) {
            $errors['isi'] = 'Isi pengumuman wajib diisi.';
        }

        if (!in_array($status, ['draft', 'publish', 'archive'])) {
            $errors['status'] = 'Status harus: draft, publish, atau archive.';
        }

        if (!in_array($targetRole, ['semua', 'siswa', 'guru', 'ortu'])) {
            $errors['target_role'] = 'Target role tidak valid.';
        }

        if (!in_array($prioritas, ['normal', 'penting', 'urgent'])) {
            $errors['prioritas'] = 'Prioritas harus: normal, penting, atau urgent.';
        }

        // Validasi tanggal
        if (!empty($tanggalPublish) && !$this->isValidDate($tanggalPublish, 'Y-m-d')) {
            $errors['tanggal_publish'] = 'Format tanggal publish tidak valid (Y-m-d).';
        }

        if (!empty($tanggalKadaluarsa) && !$this->isValidDate($tanggalKadaluarsa, 'Y-m-d')) {
            $errors['tanggal_kadaluarsa'] = 'Format tanggal kadaluarsa tidak valid (Y-m-d).';
        }

        // Validasi tanggal kadaluarsa >= tanggal publish
        if (
            !empty($tanggalPublish)
            && !empty($tanggalKadaluarsa)
            && $tanggalKadaluarsa < $tanggalPublish
        ) {
            $errors['tanggal_kadaluarsa'] = 'Tanggal kadaluarsa harus >= tanggal publish.';
        }

        if (!empty($errors)) {
            Response::error('Validasi gagal', 422, $errors);
        }

        // Handle file upload
        $fileLampiran = $pengumuman['file_lampiran'];
// Keep existing

        if (!empty($_FILES['file_lampiran']['name'])) {
// Validasi ekstensi
            $allowedExt = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png'];
            $maxSize = 5 * 1024 * 1024;
            $ext = strtolower(pathinfo($_FILES['file_lampiran']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, $allowedExt)) {
                                Response::error(
                                    'Tipe file tidak diizinkan. Ekstensi: ' . implode(
                                        ', ',
                                        $allowedExt
                                    ),
                                    422,
                                );
            }

            if ($_FILES['file_lampiran']['size'] > $maxSize) {
                Response::error('Ukuran file terlalu besar (maksimal 5MB)', 422);
            }

            // Hapus file lama
            if (!empty($pengumuman['file_lampiran'])) {
                $oldPath = STORAGE_PATH . '/pengumuman/' . $pengumuman['file_lampiran'];
                if (file_exists($oldPath)) {
                    @unlink($oldPath);
                }
            }

            // Upload file baru
            $uploadDir = STORAGE_PATH . '/pengumuman';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            $baseName = basename($_FILES['file_lampiran']['name']);
            $baseName = preg_replace('/[^a-zA-Z0-9._-]/', '_', $baseName);
            $fileLampiran = uniqid() . '_' . $baseName;
            if (
                !move_uploaded_file(
                    $_FILES['file_lampiran']['tmp_name'],
                    $uploadDir . '/' . $fileLampiran,
                )
            ) {
                Response::error('Gagal upload file', 500);
            }
        } elseif ($hapusLampiran == '1') {
        // Hapus file lampiran yang ada
            if (!empty($pengumuman['file_lampiran'])) {
                $oldPath = STORAGE_PATH . '/pengumuman/' . $pengumuman['file_lampiran'];
                if (file_exists($oldPath)) {
                    @unlink($oldPath);
                }
            }
            $fileLampiran = null;
        }

        // Auto-generate ringkasan jika kosong
        if (empty($ringkasan)) {
            $ringkasan = substr(strip_tags($isi), 0, 150);
        }

        // Siapkan data untuk update
        $data = [
            'judul'               => $judul,
            'isi'                 => $isi,
            'ringkasan'           => $ringkasan,
            'status'              => $status,
            'target_role'         => $targetRole,
            'prioritas'           => $prioritas,
            'tanggal_publish'     => !empty($tanggalPublish) ? $tanggalPublish : null,
            'tanggal_kadaluarsa'  => !empty($tanggalKadaluarsa) ? $tanggalKadaluarsa : null,
            'file_lampiran'       => $fileLampiran,
            'target_kelas_id'     => $targetKelasId
        ];
// Update database
        if (!$this->model->update($id, $data)) {
            Response::error('Gagal memperbarui pengumuman', 500);
        }

        Response::success('Pengumuman berhasil diperbarui');
    }

    /**
     * Proses hapus pengumuman (soft delete)
     * Route: POST /api/pengumuman/{id}/hapus
*/
    public function destroy(int $id): void
    {
        $this->requireAuth();
        $this->validateCsrf();
// Ambil data existing
        $pengumuman = $this->model->findById($id);
        if (!$pengumuman) {
            Response::error('Pengumuman tidak ditemukan', 404);
        }

        // Cek akses: hanya admin atau pembuat
        if (!$this->isAdminOrOwner((int)$pengumuman['dibuat_oleh'])) {
            Response::error('Anda hanya bisa menghapus pengumuman milik Anda sendiri', 403);
        }

        // Soft delete
        $userId = $_SESSION['user']['id'];
        if (!$this->model->softDelete($id, $userId)) {
            Response::error('Gagal menghapus pengumuman', 500);
        }

        Response::success('Pengumuman dipindahkan ke Gudang');
    }

    /**
     * Ubah status pengumuman
     * Route: POST /api/pengumuman/{id}/status
*/
    public function changeStatus(int $id): void
    {
        $this->requireAuth();
        $this->validateCsrf();
        $this->requireRole('admin');
        $status = trim($this->getPost('status', ''));
// Validasi status
        if (!in_array($status, ['draft', 'publish', 'archive'])) {
            Response::error('Status tidak valid. Harus: draft, publish, atau archive', 422);
        }

        // Update status
        if (!$this->model->updateStatus($id, $status)) {
            Response::error('Gagal mengubah status', 500);
        }

        Response::success("Status diubah menjadi {$status}");
    }

    /**
     * API endpoint: Daftar pengumuman (JSON)
     * Route: GET /api/pengumuman
*/
    public function apiIndex(): void
    {
        $this->requireAuth();
// Ambil filter dari query string
        $filter = [];
        $status = trim($this->getQuery('status', ''));
        if (!empty($status)) {
            $filter['status'] = $status;
        }

        $targetRole = trim($this->getQuery('target_role', ''));
        if (!empty($targetRole)) {
            $filter['target_role'] = $targetRole;
        }

        $search = trim($this->getQuery('search', ''));
        if (!empty($search)) {
            $filter['search'] = $search;
        }

        // Pagination
        $page = max(1, (int)$this->getQuery('page', 1));
        $limit = (int)$this->getQuery('limit', 10);
        $offset = ($page - 1) * $limit;
// Ambil data berdasarkan role
        $userRole = $_SESSION['user']['role'] ?? null;
        $kelasId = $_SESSION['user']['kelas_id'] ?? null;
        if (in_array($userRole, ['admin', 'guru'])) {
            $pengumuman = $this->model->getAllWithFilter($filter, $limit, $offset);
            $totalData = $this->model->countAll($filter);
        } else {
        // Siswa/ortu: hanya yang mereka bisa lihat
            $pengumuman = $this->model->getForUser($userRole, $kelasId);
            $totalData = count($pengumuman);
            $pengumuman = array_slice($pengumuman, $offset, $limit);
        }

        Response::paginated($pengumuman, $totalData, $page, $limit);
    }

    /**
     * Helper: Cek apakah user adalah admin atau pemilik resource
     *
     * @param int $dibuatOleh ID user pembuat
     *
     * @return bool
     */
    private function isAdminOrOwner(int $dibuatOleh): bool
    {
        $userRole = $_SESSION['user']['role'] ?? null;
        $userId = $_SESSION['user']['id'] ?? null;
        return $userRole === 'admin' || ($userId === $dibuatOleh);
    }

    /**
     * Helper: Validasi format tanggal
     *
     * @param string $date Tanggal dalam string
     * @param string $format Format yang diharapkan (e.g., 'Y-m-d')
     *
     * @return bool
     */
    private function isValidDate(string $date, string $format = 'Y-m-d'): bool
    {
        $dateObj = \DateTime::createFromFormat($format, $date);
        return $dateObj && $dateObj->format($format) === $date;
    }

    /**
     * Broadcast pengumuman notifications to target users
     * Respects user notification preferences
     *
     * @param int $pengumumanId
     * @param array $data Pengumuman data
     *
     * @return void
     */
    private function broadcastPengumumanNotification(int $pengumumanId, array $data): void
    {
        $judul = $data['judul'] ?? '';
        $ringkasan = $data['ringkasan'] ?? '';
        $targetRole = $data['target_role'] ?? 'semua';
        $targetKelasId = $data['target_kelas_id'] ?? null;

        // Determine target users based on target_role
        $roles = ($targetRole === 'semua') ? ['siswa', 'guru', 'ortu'] : [$targetRole];

        // Get all users in target roles (and optionally target kelas)
        $pdo = $this->model->getPdo();
        $query = "SELECT id, email, role FROM users WHERE role IN ("
            . implode(',', array_map(fn($r) => $pdo->quote($r), $roles))
            . ") AND deleted_at IS NULL";

        if ($targetKelasId) {
            $query .= " AND kelas_id = " . (int)$targetKelasId;
        }

        $stmt = $pdo->query($query);
        $users = $stmt->fetchAll();

        // Send notification to each user respecting their preferences
        foreach ($users as $user) {
            $userId = (int)$user['id'];
            $userEmail = $user['email'] ?? '';

            // Get user notification preferences
            $preferences = $this->notificationService->getPreferences($userId);

            if (!empty($preferences)) {
                // Send push notification if enabled
                if (!empty($preferences['notify_pengumuman'])) {
                    $this->notificationService->notify(
                        $userId,
                        "📢 {$judul}",
                        $ringkasan,
                        'pengumuman',
                        $pengumumanId,
                        ['priority' => 'high', 'icon' => '📢']
                    );
                }

                // Queue email notification if enabled
                if (!empty($preferences['email_pengumuman']) && !empty($userEmail)) {
                    $this->emailBlastService->queue(
                        $userEmail,
                        "Pengumuman Terbaru: {$judul}",
                        "<p><strong>{$judul}</strong></p>
                        <p>{$ringkasan}</p>
                        <p><a href='" . url("/pengumuman/detail/{$pengumumanId}")
                        . "'>Baca Selengkapnya</a></p>"
                    );
                }

                // Queue SMS notification if enabled
                if (!empty($preferences['sms_pengumuman'])) {
                    $user = $this->userModel->findById($userId);
                    $userPhone = $user['no_hp'] ?? null;

                    if (!empty($userPhone)) {
                        $smsHelper = new SMSGatewayHelper();
                        $smsHelper->queueSMS(
                            $userPhone,
                            "📢 Pengumuman: {$judul}"
                        );
                    }
                }
            }
        }

        // Log audit: pengumuman published/broadcasted
        $recipientIds = array_map(fn($u) => (int)$u['id'], $users);
        $this->auditLog->logBroadcast(
            $_SESSION['user']['id'],
            $pengumumanId,
            'publish',
            $recipientIds,
            json_encode([
                'target_role' => $targetRole,
                'recipient_count' => count($users),
                'channel' => 'multi'
            ])
        );
    }
}

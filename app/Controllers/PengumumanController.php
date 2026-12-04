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
    /**
     * Ekstensi audio yang diizinkan untuk upload
     */
    private const AUDIO_ALLOWED_EXT = ['mp3', 'wav', 'ogg', 'm4a', 'aac'];

    /**
     * Ekstensi video yang diizinkan untuk upload
     */
    private const VIDEO_ALLOWED_EXT = ['mp4', 'webm', 'ogv'];

    /**
     * Ukuran maksimal file audio (20MB)
     */
    private const AUDIO_MAX_BYTES = 20971520;

    /**
     * Ukuran maksimal file video (100MB)
     */
    private const VIDEO_MAX_BYTES = 104857600;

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
        $page = max(1, (int) $this->getQuery('page', 1));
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
            'title' => 'Pengumuman',
            'pengumuman' => $pengumuman,
            'totalData' => $totalData,
            'totalPage' => $totalPage,
            'page' => $page,
            'filter' => $filter,
            'kelasList' => $kelasList,
            'authUser' => $_SESSION['user'] ?? null,
            'flash' => $this->getFlash('success') ?? $this->getFlash('error'),
            'breadcrumbs' => [
                ['label' => 'Pengumuman', 'url' => null],
            ],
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
            'title' => 'Tambah Pengumuman Baru',
            'mode' => 'create',
            'pengumuman' => [],
            'kelasList' => $kelasList,
            'breadcrumbs' => [
                ['label' => 'Pengumuman', 'url' => url('/pengumuman')],
                ['label' => 'Tambah Pengumuman', 'url' => null],
            ],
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
            ? (int) $this->getPost('target_kelas_id')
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

        // Handle upload media (audio/video) — disimpan di storage, bukan public/
        $fileAudio = $this->handleMediaUpload('file_audio', 'audio');
        $fileVideo = $this->handleMediaUpload('file_video', 'video');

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
            'judul' => $judul,
            'isi' => $isi,
            'ringkasan' => $ringkasan,
            'status' => $status,
            'target_role' => $targetRole,
            'prioritas' => $prioritas,
            'tanggal_publish' => !empty($tanggalPublish) ? $tanggalPublish : null,
            'tanggal_kadaluarsa' => !empty($tanggalKadaluarsa) ? $tanggalKadaluarsa : null,
            'file_lampiran' => $fileLampiran,
            'file_audio' => $fileAudio,
            'file_video' => $fileVideo,
            'dibuat_oleh' => $_SESSION['user']['id'],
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
                    'prioritas' => $prioritas,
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
            'title' => $pengumuman['judul'],
            'pengumuman' => $pengumuman,
            'authUser' => $_SESSION['user'] ?? null,
            'breadcrumbs' => [
                ['label' => 'Pengumuman', 'url' => url('/pengumuman')],
                ['label' => $pengumuman['judul'], 'url' => null],
            ],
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
        if (!$this->isAdminOrOwner((int) $pengumuman['dibuat_oleh'])) {
            $this->setFlash('error', 'Anda hanya bisa mengedit pengumuman milik Anda sendiri.');
            $this->redirect('/pengumuman');
        }

        $kelasList = $this->kelasModel->getAll();
        $this->view('pengumuman/form', [
            'title' => 'Edit Pengumuman',
            'mode' => 'edit',
            'pengumuman' => $pengumuman,
            'kelasList' => $kelasList,
            'breadcrumbs' => [
                ['label' => 'Pengumuman', 'url' => url('/pengumuman')],
                ['label' => 'Edit Pengumuman', 'url' => null],
            ],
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
        if (!$this->isAdminOrOwner((int) $pengumuman['dibuat_oleh'])) {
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
            ? (int) $this->getPost('target_kelas_id')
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

        // Handle upload media (audio/video) — ganti atau hapus file lama
        $fileAudio = $pengumuman['file_audio'] ?? null;
        $fileVideo = $pengumuman['file_video'] ?? null;

        $newAudio = $this->handleMediaUpload('file_audio', 'audio');
        if ($newAudio !== null) {
            $this->deleteMediaFile($fileAudio);
            $fileAudio = $newAudio;
        } elseif ($this->getPost('hapus_audio', 0) == '1') {
            $this->deleteMediaFile($fileAudio);
            $fileAudio = null;
        }

        $newVideo = $this->handleMediaUpload('file_video', 'video');
        if ($newVideo !== null) {
            $this->deleteMediaFile($fileVideo);
            $fileVideo = $newVideo;
        } elseif ($this->getPost('hapus_video', 0) == '1') {
            $this->deleteMediaFile($fileVideo);
            $fileVideo = null;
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
            'judul' => $judul,
            'isi' => $isi,
            'ringkasan' => $ringkasan,
            'status' => $status,
            'target_role' => $targetRole,
            'prioritas' => $prioritas,
            'tanggal_publish' => !empty($tanggalPublish) ? $tanggalPublish : null,
            'tanggal_kadaluarsa' => !empty($tanggalKadaluarsa) ? $tanggalKadaluarsa : null,
            'file_lampiran' => $fileLampiran,
            'file_audio' => $fileAudio,
            'file_video' => $fileVideo,
            'target_kelas_id' => $targetKelasId,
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
        if (!$this->isAdminOrOwner((int) $pengumuman['dibuat_oleh'])) {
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
        $page = max(1, (int) $this->getQuery('page', 1));
        $limit = (int) $this->getQuery('limit', 10);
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
     * Validasi & pindahkan file media (audio/video) hasil upload ke storage.
     *
     * File disimpan di STORAGE_PATH/pengumuman/media/ (di luar public/) dengan
     * nama acak — tidak bisa diakses langsung dari web, hanya bisa diputar via
     * endpoint streaming terautentikasi streamMedia().
     *
     * @param string $field Nama input file di $_FILES
     * @param string $kind  'audio' atau 'video'
     *
     * @return string|null Nama file tersimpan, atau null jika tidak ada upload
     */
    private function handleMediaUpload(string $field, string $kind): ?string
    {
        if (empty($_FILES[$field]['name'])) {
            return null;
        }

        $tmpPath = (string) ($_FILES[$field]['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            Response::error('Upload media tidak valid', 400);
        }

        $allowedExt = $kind === 'audio'
            ? self::AUDIO_ALLOWED_EXT
            : self::VIDEO_ALLOWED_EXT;
        $maxBytes = $kind === 'audio'
            ? self::AUDIO_MAX_BYTES
            : self::VIDEO_MAX_BYTES;
        $label = $kind === 'audio' ? 'Audio' : 'Video';

        $ext = strtolower(pathinfo((string) $_FILES[$field]['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowedExt, true)) {
            Response::error(
                $label . ': tipe file tidak diizinkan. Ekstensi yang diizinkan: '
                . implode(', ', $allowedExt),
                422,
            );
        }

        if ((int) $_FILES[$field]['size'] > $maxBytes) {
            Response::error(
                $label . ': ukuran file melebihi batas maksimal '
                . (int) ($maxBytes / 1048576) . 'MB',
                422,
            );
        }

        // Validasi MIME asli via finfo — ekstensi palsu akan ditolak
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string) ($finfo->file($tmpPath) ?: '');
        $expectedPrefix = $kind === 'audio' ? 'audio/' : 'video/';
        if (strpos($mime, $expectedPrefix) !== 0) {
            Response::error($label . ': isi file bukan media yang valid', 422);
        }

        $uploadDir = STORAGE_PATH . '/pengumuman/media';
        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
            Response::error('Gagal menyiapkan direktori media', 500);
        }

        // Nama file acak: nama asli tidak disimpan (memperkuat proteksi unduh)
        $safeName = uniqid('', true) . '_' . $kind . '_' . time() . '.' . $ext;
        if (!move_uploaded_file($tmpPath, $uploadDir . '/' . $safeName)) {
            Response::error('Gagal menyimpan file ' . strtolower($label), 500);
        }

        return $safeName;
    }

    /**
     * Hapus file media dari storage (aman terhadap path traversal)
     *
     * @param string|null $filename Nama file di kolom file_audio/file_video
     */
    private function deleteMediaFile(?string $filename): void
    {
        if ($filename === null || $filename === '') {
            return;
        }

        $path = STORAGE_PATH . '/pengumuman/media/' . basename($filename);
        if (is_file($path)) {
            @unlink($path);
        }
    }

    /**
     * Streaming file media pengumuman (audio/video) dengan dukungan HTTP Range.
     * Route: GET /pengumuman/media/{id}/{any}
     *
     * Proteksi anti-unduh:
     * - File fisik tidak berada di public/ (tidak punya URL langsung)
     * - Hanya user yang login & berhak melihat pengumuman yang bisa memutar
     * - Content-Disposition: inline + Cache-Control: no-store (tidak masuk cache)
     * - Nama file asli tidak pernah dikirim ke browser
     * - HTML player memakai controlsList=nodownload + disable context menu
     *
     * Catatan: sekali media diputar di browser, pihak yang bertanggung jawab
     * atas device tetap bisa merekam/meng-capture — ini batas teknis semua
     * streaming web. Yang bisa dijamin: tidak ada tautan unduh & tidak ada
     * akses bagi user tanpa hak akses.
     */
    public function streamMedia(int $id, string $type): void
    {
        $this->requireAuth();

        if (!in_array($type, ['audio', 'video'], true)) {
            http_response_code(404);
            $this->view('errors/404', ['message' => 'Media tidak ditemukan']);
            return;
        }

        $pengumuman = $this->model->findById($id);
        if (!$pengumuman) {
            http_response_code(404);
            $this->view('errors/404', ['message' => 'Pengumuman tidak ditemukan']);
            return;
        }

        // Akses konsisten dengan show(): siswa/ortu hanya pengumuman publish
        $userRole = $_SESSION['user']['role'] ?? null;
        $isStaff = in_array($userRole, ['admin', 'guru'], true);
        if (!$isStaff && ($pengumuman['status'] ?? '') !== 'publish') {
            http_response_code(403);
            $this->view(
                'errors/403',
                ['message' => 'Anda tidak memiliki akses ke pengumuman ini'],
            );
            return;
        }

        $filename = $type === 'audio'
            ? ($pengumuman['file_audio'] ?? null)
            : ($pengumuman['file_video'] ?? null);
        if ($filename === null || $filename === '') {
            http_response_code(404);
            $this->view('errors/404', ['message' => 'Media tidak ditemukan']);
            return;
        }

        $filePath = STORAGE_PATH . '/pengumuman/media/' . basename($filename);
        if (!is_file($filePath) || !is_readable($filePath)) {
            http_response_code(404);
            $this->view('errors/404', ['message' => 'File media tidak ditemukan']);
            return;
        }

        $mimeMap = $type === 'audio'
            ? [
                'mp3' => 'audio/mpeg',
                'wav' => 'audio/wav',
                'ogg' => 'audio/ogg',
                'm4a' => 'audio/mp4',
                'aac' => 'audio/aac',
            ]
            : [
                'mp4' => 'video/mp4',
                'webm' => 'video/webm',
                'ogv' => 'video/ogg',
            ];
        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $mime = $mimeMap[$ext] ?? 'application/octet-stream';
        $fileSize = (int) filesize($filePath);

        // Parse header Range (dipakai browser untuk seek audio/video).
        // Via getallheaders(), bukan $_SERVER (lihat catatan analisis statis).
        $rangeHeader = '';
        if (function_exists('getallheaders')) {
            foreach (getallheaders() as $headerName => $headerValue) {
                if (strcasecmp((string) $headerName, 'Range') === 0) {
                    $rangeHeader = trim((string) $headerValue);
                    break;
                }
            }
        }

        $start = 0;
        $end = $fileSize - 1;
        $isPartial = false;

        if ($rangeHeader !== '' && preg_match('/^bytes=(\d*)-(\d*)$/', $rangeHeader, $m) === 1) {
            if ($m[1] !== '') {
                $start = (int) $m[1];
                if ($m[2] !== '') {
                    $end = min((int) $m[2], $fileSize - 1);
                }
            } elseif ($m[2] !== '') {
                $start = max(0, $fileSize - (int) $m[2]);
            }

            if ($start > $end || $start >= $fileSize) {
                http_response_code(416);
                header('Content-Range: bytes */' . $fileSize);
                exit;
            }
            $isPartial = true;
        }

        $length = $end - $start + 1;

        http_response_code($isPartial ? 206 : 200);
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . $length);
        header('Accept-Ranges: bytes');
        if ($isPartial) {
            header('Content-Range: bytes ' . $start . '-' . $end . '/' . $fileSize);
        }
        // inline = diputar di browser (bukan unduhan); no-store = tidak masuk cache
        header('Content-Disposition: inline; filename="media.' . $ext . '"');
        header('Cache-Control: private, no-store');
        header('X-Content-Type-Options: nosniff');

        $handle = fopen($filePath, 'rb');
        if ($handle === false) {
            http_response_code(500);
            exit;
        }

        fseek($handle, $start);
        $bytesRemaining = $length;
        while ($bytesRemaining > 0 && !feof($handle)) {
            $chunk = fread($handle, (int) min(8192, $bytesRemaining));
            if ($chunk === false) {
                break;
            }
            echo $chunk;
            $bytesRemaining -= strlen($chunk);
            flush();
        }
        fclose($handle);
        exit;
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
        $query = 'SELECT id, email, role FROM users WHERE role IN ('
            . implode(',', array_map(fn ($r) => $pdo->quote($r), $roles))
            . ') AND deleted_at IS NULL';

        if ($targetKelasId) {
            $query .= ' AND kelas_id = ' . (int) $targetKelasId;
        }

        $stmt = $pdo->query($query);
        $users = $stmt->fetchAll();

        // Send notification to each user respecting their preferences
        foreach ($users as $user) {
            $userId = (int) $user['id'];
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
        $recipientIds = array_map(fn ($u) => (int) $u['id'], $users);
        $this->auditLog->logBroadcast(
            $_SESSION['user']['id'],
            $pengumumanId,
            'publish',
            $recipientIds,
            json_encode([
                'target_role' => $targetRole,
                'recipient_count' => count($users),
                'channel' => 'multi',
            ])
        );
    }
}

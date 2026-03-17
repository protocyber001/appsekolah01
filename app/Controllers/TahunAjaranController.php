<?php
/**
 * ═══════════════════════════════════════════════════════════════════════════
 * TahunAjaranController — Kelola Tahun Ajaran
 * ═══════════════════════════════════════════════════════════════════════════
 * Admin hanya yang bisa manage tahun ajaran
 * ═══════════════════════════════════════════════════════════════════════════
 */

class TahunAjaranController extends Controller
{
    private $model;

    public function __construct()
    {
        $this->model = new TahunAjaranModel();
    }

    /**
     * Halaman list tahun ajaran
     */
    public function index(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');

        $data = $this->model->getAllTahunAjaran();

        // Ambil usage info untuk setiap tahun ajaran
        foreach ($data as &$item) {
            $item['usage'] = $this->model->isUsed($item['id']);
        }

        $this->view('tahun_ajaran/index', [
            'activePage'    => 'tahun_ajaran',
            'pageTitle'     => 'Tahun Ajaran',
            'tahunAjaran'   => $data,
            'scripts'       => ['tahun_ajaran'],
            'breadcrumbs'   => [
                ['label' => 'Tahun Ajaran', 'url' => null]
            ]
        ]);
    }

    /**
     * Halaman tambah tahun ajaran
     */
    public function create(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');

        $this->view('tahun_ajaran/create', [
            'activePage' => 'tahun_ajaran',
            'pageTitle'  => 'Tambah Tahun Ajaran',
            'scripts'    => ['tahun_ajaran'],
            'breadcrumbs' => [
                ['label' => 'Tahun Ajaran', 'url' => url('/tahun-ajaran')],
                ['label' => 'Tambah Tahun Ajaran', 'url' => null]
            ]
        ]);
    }

    /**
     * Proses simpan tahun ajaran baru
     */
    public function store(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $this->validateCsrf();

        // Ambil input
        $tahun = trim($this->getPost('tahun', ''));
        $semester = trim($this->getPost('semester', ''));
        $tanggalMulai = trim($this->getPost('tanggal_mulai', ''));
        $tanggalSelesai = trim($this->getPost('tanggal_selesai', ''));

        // Validasi
        $errors = [];

        if (empty($tahun)) {
            $errors['tahun'] = 'Tahun wajib diisi';
        } elseif (!preg_match('/^\d{4}\/\d{4}$/', $tahun)) {
            $errors['tahun'] = 'Format tahun harus YYYY/YYYY (contoh: 2025/2026)';
        }

        if (empty($semester)) {
            $errors['semester'] = 'Semester wajib diisi';
        } elseif (!in_array($semester, ['1', '2'])) {
            $errors['semester'] = 'Semester harus 1 atau 2';
        }

        if (empty($tanggalMulai)) {
            $errors['tanggal_mulai'] = 'Tanggal mulai wajib diisi';
        } elseif (!strtotime($tanggalMulai)) {
            $errors['tanggal_mulai'] = 'Format tanggal tidak valid';
        }

        if (empty($tanggalSelesai)) {
            $errors['tanggal_selesai'] = 'Tanggal selesai wajib diisi';
        } elseif (!strtotime($tanggalSelesai)) {
            $errors['tanggal_selesai'] = 'Format tanggal tidak valid';
        }

        if (!empty($errors)) {
            Response::error('Validasi gagal', 422, $errors);
            return;
        }

        // Cek unique tahun + semester
        if (!$this->model->isUnique($tahun, $semester)) {
            Response::error('Tahun ajaran dan semester sudah ada', 422);
            return;
        }

        try {
            $taData = [
                'tahun'           => $tahun,
                'semester'        => $semester,
                'tanggal_mulai'   => $tanggalMulai,
                'tanggal_selesai' => $tanggalSelesai
            ];
            $this->model->insertTahunAjaran($taData);
            
            // Log tahun ajaran creation
            $taId = $this->model->findIdByTahunSemester($tahun, $semester);
            if ($taId) {
                ActivityLogger::created('tahun_ajaran', $taId, $taData);
            }

            Response::success('Tahun Ajaran berhasil ditambahkan');
        } catch (\Exception $e) {
            Response::error('Gagal menyimpan: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Halaman edit tahun ajaran
     */
    public function edit($id = 0): void
    {
        $this->requireAuth();
        $this->requireRole('admin');

        $id = (int) $id;
        if (!$id) {
            $this->redirect('/tahun-ajaran');
            return;
        }

        $data = $this->model->findById($id);
        if (!$data) {
            $this->redirect('/tahun-ajaran');
            return;
        }

        $data['usage'] = $this->model->isUsed($id);

        $this->view('tahun_ajaran/edit', [
            'activePage'   => 'tahun_ajaran',
            'pageTitle'    => 'Edit Tahun Ajaran',
            'tahunAjaran'  => $data,
            'scripts'      => ['tahun_ajaran'],
            'breadcrumbs'  => [
                ['label' => 'Tahun Ajaran', 'url' => url('/tahun-ajaran')],
                ['label' => 'Edit Tahun Ajaran', 'url' => null]
            ]
        ]);
    }

    /**
     * Proses update tahun ajaran
     */
    public function update($id = 0): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $this->validateCsrf();

        $id = (int) $id;
        if (!$id) {
            Response::error('ID tidak valid', 422);
            return;
        }

        // Ambil input
        $tahun = trim($this->getPost('tahun', ''));
        $semester = trim($this->getPost('semester', ''));
        $tanggalMulai = trim($this->getPost('tanggal_mulai', ''));
        $tanggalSelesai = trim($this->getPost('tanggal_selesai', ''));
        $isActive = (int) ($this->getPost('is_active', 0));

        // Validasi
        $errors = [];

        if (empty($tahun)) {
            $errors['tahun'] = 'Tahun wajib diisi';
        } elseif (!preg_match('/^\d{4}\/\d{4}$/', $tahun)) {
            $errors['tahun'] = 'Format tahun harus YYYY/YYYY (contoh: 2025/2026)';
        }

        if (empty($semester)) {
            $errors['semester'] = 'Semester wajib diisi';
        } elseif (!in_array($semester, ['1', '2'])) {
            $errors['semester'] = 'Semester harus 1 atau 2';
        }

        if (empty($tanggalMulai)) {
            $errors['tanggal_mulai'] = 'Tanggal mulai wajib diisi';
        } elseif (!strtotime($tanggalMulai)) {
            $errors['tanggal_mulai'] = 'Format tanggal tidak valid';
        }

        if (empty($tanggalSelesai)) {
            $errors['tanggal_selesai'] = 'Tanggal selesai wajib diisi';
        } elseif (!strtotime($tanggalSelesai)) {
            $errors['tanggal_selesai'] = 'Format tanggal tidak valid';
        }

        if (!empty($errors)) {
            Response::error('Validasi gagal', 422, $errors);
            return;
        }

        // Cek unique tahun + semester (exclude id saat ini)
        if (!$this->model->isUnique($tahun, $semester, $id)) {
            Response::error('Tahun ajaran dan semester sudah ada', 422);
            return;
        }

        try {
            // Get old data for audit trail
            $oldData = $this->model->findById($id);
            
            $updateData = [
                'tahun'           => $tahun,
                'semester'        => $semester,
                'tanggal_mulai'   => $tanggalMulai,
                'tanggal_selesai' => $tanggalSelesai
            ];
            $this->model->updateTahunAjaran($id, $updateData);
            
            // Log tahun ajaran update
            ActivityLogger::updated('tahun_ajaran', $id, $oldData ?? [], $updateData);

            // Handle is_active — jika checkbox dicentang
            if ($isActive == 1) {
                $this->model->setAktif($id);
            }

            Response::success('Tahun Ajaran berhasil diupdate');
        } catch (\Exception $e) {
            Response::error('Gagal update: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Proses hapus tahun ajaran
     */
    public function destroy($id = 0): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $this->validateCsrf();

        $id = (int) $id;
        if (!$id) {
            Response::error('ID tidak valid', 422);
            return;
        }

        // Cek apakah aktif
        $data = $this->model->findById($id);
        if ($data && $data['is_active'] == 1) {
            Response::error('Tidak bisa hapus tahun ajaran yang sedang aktif', 422);
            return;
        }

        // Cek apakah dipakai
        $used = $this->model->isUsed($id);
        if ($used['total'] > 0) {
            $msg = "Tidak bisa dihapus. Sudah digunakan di: ";
            $parts = [];
            if ($used['spp'] > 0) $parts[] = "SPP ({$used['spp']})";
            if ($used['nilai'] > 0) $parts[] = "Nilai ({$used['nilai']})";
            if ($used['absensi'] > 0) $parts[] = "Absensi ({$used['absensi']})";
            if ($used['jadwal'] > 0) $parts[] = "Jadwal ({$used['jadwal']})";
            $msg .= implode(', ', $parts);

            Response::error($msg, 422);
            return;
        }

        try {
            $tahunAjaranLabel = $data['tahun'] . ' Semester ' . $data['semester'];
            $this->model->deleteTahunAjaran($id);
            
            // Log tahun ajaran delete
            ActivityLogger::deleted('tahun_ajaran', $id, $tahunAjaranLabel);
            Response::success('Tahun Ajaran berhasil dihapus');
        } catch (\Exception $e) {
            Response::error('Gagal menghapus: ' . $e->getMessage(), 500);
        }
    }
}

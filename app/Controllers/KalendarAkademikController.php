<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * KalendarAkademikController — Kelola kalender akademik & hari libur
 * ═══════════════════════════════════════════════════════════════════════════
 * Access: Admin only
 * ═══════════════════════════════════════════════════════════════════════════
*/

class KalendarAkademikController extends Controller
{
    private $kalendarModel;
    private $hariLiburModel;
    private $tahunAjaranModel;
    public function __construct()
    {
        $this->kalendarModel = new KalendarAkademikModel();
        $this->hariLiburModel = new HariLiburModel();
        $this->tahunAjaranModel = new TahunAjaranModel();
    }

    /**
     * Tampilkan kalender akademik
*/
    public function index(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $tahunAjaranAktif = $this->tahunAjaranModel->getAktif();
        $tahunAjaranId = $tahunAjaranAktif['id'] ?? 0;
// Ambil tahun ajaran list
        $daftarTahunAjaran = $this->tahunAjaranModel->getAllTahunAjaran();
// Ambil events
        $events = $this->kalendarModel->getByTahunAjaran($tahunAjaranId);
        $daftarLibur = $this->hariLiburModel->getByTahunAjaran($tahunAjaranId);
        $this->view('kalender-akademik/index', [
            'tahunAjaranAktif' => $tahunAjaranAktif,
            'tahunAjaranId' => $tahunAjaranId,
            'daftarTahunAjaran' => $daftarTahunAjaran,
            'events' => $events,
            'daftarLibur' => $daftarLibur,
            'breadcrumbs' => [
                ['label' => 'Kalender Akademik', 'url' => null]
            ]
        ]);
    }

    /**
     * Form tambah event
*/
    public function tambah(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $tahunAjaranAktif = $this->tahunAjaranModel->getAktif();
        $daftarTahunAjaran = $this->tahunAjaranModel->getAllTahunAjaran();
        $this->view('kalender-akademik/form', [
            'action' => 'add',
            'tahunAjaranAktif' => $tahunAjaranAktif,
            'daftarTahunAjaran' => $daftarTahunAjaran,
            'event' => null,
            'breadcrumbs' => [
                ['label' => 'Kalender Akademik', 'url' => url('/kalender-akademik')],
                ['label' => 'Tambah Event', 'url' => null]
            ]
        ]);
    }

    /**
     * Simpan event baru
*/
    public function simpan(): void
    {
        // Clear output buffer to ensure clean JSON
        if (ob_get_level() > 0) {
            ob_clean();
        }
        header('Content-Type: application/json; charset=utf-8');
        try {
            $this->requireAuth();
            $this->requireRole('admin');
            $this->requirePost();
            $tahunAjaranId = (int) $this->getPost('tahun_ajaran_id', 0);
            $judul = trim($this->getPost('judul', ''));
            $tanggalMulai = $this->getPost('tanggal_mulai', '');
            $tanggalSelesai = $this->getPost('tanggal_selesai', '');
            $tipe = $this->getPost('tipe', 'kegiatan');
            $warna = $this->getPost('warna', '#007bff');
            $deskripsi = trim($this->getPost('deskripsi', ''));
        // Validasi
            if (!$tahunAjaranId || !$judul || !$tanggalMulai || !$tanggalSelesai) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Data tidak lengkap']);
                exit;
            }

            if (strtotime($tanggalMulai) > strtotime($tanggalSelesai)) {
                http_response_code(400);
                                echo json_encode(
                                    ['success' => false,
                                    'message' => 'Tanggal mulai harus lebih awal '
                                    . 'dari tanggal selesai'],
                                );
                exit;
            }

            $eventId = $this->kalendarModel->createEvent([
                'tahun_ajaran_id' => $tahunAjaranId,
                'judul' => $judul,
                'tanggal_mulai' => $tanggalMulai,
                'tanggal_selesai' => $tanggalSelesai,
                'tipe' => $tipe,
                'warna' => $warna,
                'deskripsi' => $deskripsi
            ], $_SESSION['user']['id']);
            echo json_encode([
                        'success' => true,
                        'message' => 'Event berhasil ditambahkan',
                        'id' => $eventId
            ]);
        } catch (\PDOException $e) {
            if (ob_get_level() > 0) {
                ob_clean();
            }
            // Handle duplicate entry (constraint violation)
            if (
                strpos($e->getMessage(), '1062') !== false
                || strpos($e->getMessage(), 'Duplicate') !== false
            ) {
                http_response_code(409);
                                echo json_encode(
                                    ['success' => false,
                                    'message' => 'Event dengan data yang sama sudah ada'],
                                );
            } else {
                http_response_code(500);
                                echo json_encode(
                                    ['success' => false,
                                    'message' => 'Terjadi kesalahan database: ' . $e->getMessage()],
                                );
            }
        } catch (\Exception $e) {
            if (ob_get_level() > 0) {
                ob_clean();
            }
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    /**
     * Form edit event
*/
    public function edit(int $id): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $event = $this->kalendarModel->findById($id);
        if (!$event) {
            http_response_code(404);
            exit('Event tidak ditemukan');
        }

        $tahunAjaranAktif = $this->tahunAjaranModel->findById($event['tahun_ajaran_id']);
        $daftarTahunAjaran = $this->tahunAjaranModel->getAll();
        $this->view('kalender-akademik/form', [
            'action' => 'edit',
            'tahunAjaranAktif' => $tahunAjaranAktif,
            'daftarTahunAjaran' => $daftarTahunAjaran,
            'event' => $event,
            'breadcrumbs' => [
                ['label' => 'Kalender Akademik', 'url' => url('/kalender-akademik')],
                ['label' => 'Edit Event', 'url' => null]
            ]
        ]);
    }

    /**
     * Update event
*/
    public function update(int $id): void
    {
        // Clear output buffer to ensure clean JSON
        if (ob_get_level() > 0) {
            ob_clean();
        }
        header('Content-Type: application/json; charset=utf-8');
        try {
            $this->requireAuth();
            $this->requireRole('admin');
            $this->requirePost();
            $event = $this->kalendarModel->findById($id);
            if (!$event) {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Event tidak ditemukan']);
                exit;
            }

            $judul = trim($this->getPost('judul', ''));
            $tanggalMulai = $this->getPost('tanggal_mulai', '');
            $tanggalSelesai = $this->getPost('tanggal_selesai', '');
            $tipe = $this->getPost('tipe', 'kegiatan');
            $warna = $this->getPost('warna', '#007bff');
            $deskripsi = trim($this->getPost('deskripsi', ''));
            if (!$judul || !$tanggalMulai || !$tanggalSelesai) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Data tidak lengkap']);
                exit;
            }

            if (strtotime($tanggalMulai) > strtotime($tanggalSelesai)) {
                http_response_code(400);
                                echo json_encode(
                                    ['success' => false,
                                    'message' => 'Tanggal mulai harus lebih awal '
                                    . 'dari tanggal selesai'],
                                );
                exit;
            }

            $this->kalendarModel->updateEvent($id, [
                'judul' => $judul,
                'tanggal_mulai' => $tanggalMulai,
                'tanggal_selesai' => $tanggalSelesai,
                'tipe' => $tipe,
                'warna' => $warna,
                'deskripsi' => $deskripsi
            ]);
            echo json_encode(['success' => true, 'message' => 'Event berhasil diupdate']);
        } catch (\PDOException $e) {
            if (ob_get_level() > 0) {
                ob_clean();
            }
            // Handle duplicate entry (constraint violation)
            if (
                strpos($e->getMessage(), '1062') !== false
                || strpos($e->getMessage(), 'Duplicate') !== false
            ) {
                http_response_code(409);
                                echo json_encode(
                                    ['success' => false,
                                    'message' => 'Event dengan data yang sama sudah ada'],
                                );
            } else {
                http_response_code(500);
                                echo json_encode(
                                    ['success' => false,
                                    'message' => 'Terjadi kesalahan database: ' . $e->getMessage()],
                                );
            }
        } catch (\Exception $e) {
            if (ob_get_level() > 0) {
                ob_clean();
            }
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    /**
     * Hapus event
*/
    public function hapus(int $id): void
    {
        // Clear output buffer to ensure clean JSON
        if (ob_get_level() > 0) {
            ob_clean();
        }
        header('Content-Type: application/json; charset=utf-8');
        try {
            $this->requireAuth();
            $this->requireRole('admin');
            $this->requirePost();
            $event = $this->kalendarModel->findById($id);
            if (!$event) {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Event tidak ditemukan']);
                exit;
            }

            $this->kalendarModel->deleteEvent($id, $_SESSION['user']['id']);
            echo json_encode(['success' => true, 'message' => 'Event berhasil dihapus']);
        } catch (\Exception $e) {
            if (ob_get_level() > 0) {
                ob_clean();
            }
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    /**
     * API: Get events JSON (untuk fullcalendar)
*/
    public function apiEvents(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        try {
            $this->requireAuth();
            $tahunAjaranId = (int) $this->getQuery('tahun_ajaran_id', 0);
            $start = $this->getQuery('start', date('Y-01-01'));
            $end = $this->getQuery('end', date('Y-12-31'));
        // Jika tahun ajaran belum dipilih, kembalikan array kosong
            if ($tahunAjaranId <= 0) {
                echo json_encode([]);
                exit;
            }

            // Parse ISO format datetime ke YYYY-MM-DD
            // Input: 2026-03-01T00:00:00+07:00 atau 2026-03-01
            $startDate = substr($start, 0, 10);
        // Ambil first 10 chars (YYYY-MM-DD)
            $endDate = substr($end, 0, 10);
            error_log('DEBUG: apiEvents called with tahunAjaranId=' . $tahunAjaranId . ', '
                . 'startDate=' . $startDate . ', endDate=' . $endDate);
            $events = $this->kalendarModel->getEventsByDateRange(
                $tahunAjaranId,
                $startDate,
                $endDate,
            );
            error_log("DEBUG: getEventsByDateRange returned " . count($events) . " events");
        // Format untuk fullcalendar
            $formatted = array_map(function ($event) {

                return [
                    'id' => (int)$event['id'],
                    'title' => htmlspecialchars($event['title'], ENT_QUOTES, 'UTF-8'),
                    'start' => $event['start_date'],
                    'end' => $event['end_date'],
                    'backgroundColor' => $event['color'],
                    'borderColor' => $event['color'],
                    'extendedProps' => [
                        'type' => $event['event_type'],
                        'tipe' => $event['tipe'],
                        'description' => htmlspecialchars(
                            $event['description'] ?? '',
                            ENT_QUOTES,
                            'UTF-8',
                        )
                    ]
                ];
            }, $events);
            echo json_encode($formatted);
        } catch (\Exception $e) {
            http_response_code(500);
            error_log("ERROR in apiEvents: " . $e->getMessage() . "\n" . $e->getTraceAsString());
            echo json_encode([
                'error' => $e->getMessage(),
                'code' => $e->getCode()
            ]);
        }
    }

    /**
     * Halaman hari libur
*/
    public function daftarLibur(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $tahunAjaranAktif = $this->tahunAjaranModel->getAktif();
        $tahunAjaranId = $tahunAjaranAktif['id'] ?? 0;
        $daftarTahunAjaran = $this->tahunAjaranModel->getAllTahunAjaran();
        $daftarLibur = $this->hariLiburModel->getByTahunAjaran($tahunAjaranId);
// Group by jenis
        $liburByJenis = [];
        foreach ($daftarLibur as $libur) {
            $jenis = $libur['jenis'];
            if (!isset($liburByJenis[$jenis])) {
                $liburByJenis[$jenis] = [];
            }
            $liburByJenis[$jenis][] = $libur;
        }

        $this->view('kalender-akademik/daftar-libur', [
            'tahunAjaranAktif' => $tahunAjaranAktif,
            'tahunAjaranId' => $tahunAjaranId,
            'daftarTahunAjaran' => $daftarTahunAjaran,
            'daftarLibur' => $daftarLibur,
            'liburByJenis' => $liburByJenis,
            'breadcrumbs' => [
                ['label' => 'Kalender Akademik', 'url' => url('/kalender-akademik')],
                ['label' => 'Daftar Hari Libur', 'url' => null]
            ]
        ]);
    }

    /**
     * Tambah hari libur
*/
    public function tambahLibur(): void
    {
        // Clear output buffer to ensure clean JSON
        if (ob_get_level() > 0) {
            ob_clean();
        }
        header('Content-Type: application/json; charset=utf-8');
        try {
            $this->requireAuth();
            $this->requireRole('admin');
            $this->requirePost();
            $tahunAjaranId = (int) $this->getPost('tahun_ajaran_id', 0);
            $nama = trim($this->getPost('nama', ''));
            $tanggal = $this->getPost('tanggal', '');
            $jenis = $this->getPost('jenis', 'nasional');
            $keterangan = trim($this->getPost('keterangan', ''));
            if (!$tahunAjaranId || !$nama || !$tanggal) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Data tidak lengkap']);
                exit;
            }

            $liburId = $this->hariLiburModel->createLibur([
                'tahun_ajaran_id' => $tahunAjaranId,
                'nama' => $nama,
                'tanggal' => $tanggal,
                'jenis' => $jenis,
                'keterangan' => $keterangan
            ], $_SESSION['user']['id']);
            echo json_encode([
                        'success' => true,
                        'message' => 'Hari libur berhasil ditambahkan',
                        'id' => $liburId
            ]);
        } catch (\PDOException $e) {
            if (ob_get_level() > 0) {
                ob_clean();
            }
            // Handle duplicate entry (constraint violation)
            if (
                strpos($e->getMessage(), '1062') !== false
                || strpos($e->getMessage(), 'Duplicate') !== false
            ) {
                http_response_code(409);
                                echo json_encode(
                                    ['success' => false,
                                    'message' => 'Hari libur pada tanggal tersebut sudah ada'],
                                );
            } else {
                http_response_code(500);
                                echo json_encode(
                                    ['success' => false,
                                    'message' => 'Terjadi kesalahan database: ' . $e->getMessage()],
                                );
            }
        } catch (\Exception $e) {
            if (ob_get_level() > 0) {
                ob_clean();
            }
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    /**
     * Update hari libur
*/
    public function updateLibur(int $id): void
    {
        // Clear output buffer to ensure clean JSON
        if (ob_get_level() > 0) {
            ob_clean();
        }
        header('Content-Type: application/json; charset=utf-8');
        try {
            $this->requireAuth();
            $this->requireRole('admin');
            $this->requirePost();
            $nama = trim($this->getPost('nama', ''));
            $tanggal = $this->getPost('tanggal', '');
            $jenis = $this->getPost('jenis', 'nasional');
            $keterangan = trim($this->getPost('keterangan', ''));
            if (!$nama || !$tanggal) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Data tidak lengkap']);
                exit;
            }

            $this->hariLiburModel->updateLibur($id, [
                'nama' => $nama,
                'tanggal' => $tanggal,
                'jenis' => $jenis,
                'keterangan' => $keterangan
            ]);
            echo json_encode(['success' => true, 'message' => 'Hari libur berhasil diupdate']);
        } catch (\PDOException $e) {
            if (ob_get_level() > 0) {
                ob_clean();
            }
            // Handle duplicate entry (constraint violation)
            if (
                strpos($e->getMessage(), '1062') !== false
                || strpos($e->getMessage(), 'Duplicate') !== false
            ) {
                http_response_code(409);
                                echo json_encode(
                                    ['success' => false,
                                    'message' => 'Hari libur pada tanggal tersebut sudah ada'],
                                );
            } else {
                http_response_code(500);
                                echo json_encode(
                                    ['success' => false,
                                    'message' => 'Terjadi kesalahan database: ' . $e->getMessage()],
                                );
            }
        } catch (\Exception $e) {
            if (ob_get_level() > 0) {
                ob_clean();
            }
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    /**
     * Hapus hari libur
*/
    public function hapusLibur(int $id): void
    {
        // Clear output buffer to ensure clean JSON
        if (ob_get_level() > 0) {
            ob_clean();
        }
        header('Content-Type: application/json; charset=utf-8');
        try {
            $this->requireAuth();
            $this->requireRole('admin');
            $this->requirePost();
            $this->hariLiburModel->deleteLibur($id, $_SESSION['user']['id']);
            echo json_encode(['success' => true, 'message' => 'Hari libur berhasil dihapus']);
        } catch (\Exception $e) {
            if (ob_get_level() > 0) {
                ob_clean();
            }
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }
}

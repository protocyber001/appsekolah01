<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * DashboardModel — Dashboard Data Layer
 * ═══════════════════════════════════════════════════════════════════════════
 * Menangani semua query dan business logic untuk dashboard berbagai role
 * ═══════════════════════════════════════════════════════════════════════════
 */
class DashboardModel extends Model
{
    /**
     * Dashboard model tidak langsung query tabel tertentu,
     * tapi mengagregasi data dari multiple models
     */
    protected string $table = 'dashboard';
    /**
     * Get dashboard data untuk Admin
     *
     * @param string|null $tahunAjaranId Tahun ajaran ID untuk filter
     *
     * @return array Dashboard data dengan statistik lengkap
     */
    public function getAdminDashboard(?string $tahunAjaranId = null): array
    {
        $today = date('Y-m-d');
        // Get models
        $siswaModel = new SiswaModel();
        $guruModel = new GuruModel();
        $kelasModel = new KelasModel();
        $absensiModel = new AbsensiModel();
        $nilaiModel = new NilaiModel();
        $sppModel = new SppModel();
        // Get active tahun ajaran if not specified
        if (!$tahunAjaranId) {
            $tahunAjaran = $kelasModel->getTahunAjaranAktif();
            $tahunAjaranId = $tahunAjaran ? $tahunAjaran['id'] : null;
        }

        // Basic statistics
        $data = [
            'total_siswa' => $siswaModel->countAktifSiswa(),
            'total_guru' => $guruModel->countAktifGuru(),
            'total_kelas' => $kelasModel->countAktifKelas(),
        ];
        // Attendance statistics for today
        if ($tahunAjaranId) {
            $statistikPerKelas = $absensiModel->getStatistikHariIniPerKelas($today, $tahunAjaranId);
            $totalHadir = 0;
            $totalSakit = 0;
            $totalIzin = 0;
            $totalAlpa = 0;
            foreach ($statistikPerKelas as $stat) {
                $totalHadir += $stat['hadir'];
                $totalSakit += $stat['sakit'];
                $totalIzin += $stat['izin'];
                $totalAlpa += $stat['alpa'];
            }

            $data['siswa_hadir_hari_ini'] = $totalHadir;
            $data['siswa_sakit_hari_ini'] = $totalSakit;
            $data['siswa_izin_hari_ini'] = $totalIzin;
            $data['siswa_alpa_hari_ini'] = $totalAlpa;
        } else {
            $data['siswa_hadir_hari_ini'] = 0;
            $data['siswa_sakit_hari_ini'] = 0;
            $data['siswa_izin_hari_ini'] = 0;
            $data['siswa_alpa_hari_ini'] = 0;
        }

        return $data;
    }

    /**
     * Get analytics data untuk admin dashboard
     *
     * @param string|null $tahunAjaranId Tahun ajaran ID untuk filter
     *
     * @return array Analytics data (grades, attendance, performance, etc)
     */
    public function getAdminAnalytics(?string $tahunAjaranId = null): array
    {
        if (!$tahunAjaranId) {
            $kelasModel = new KelasModel();
            $tahunAjaran = $kelasModel->getTahunAjaranAktif();
            $tahunAjaranId = $tahunAjaran ? $tahunAjaran['id'] : null;
        }

        $nilaiModel = new NilaiModel();
        $absensiModel = new AbsensiModel();
        $sppModel = new SppModel();
        $data = [];
        if ($tahunAjaranId) {
            // Academic analytics
            $data['nilaiPerKelas'] = $nilaiModel->getRataRataNilaiPerKelas($tahunAjaranId);
            $data['distribusiGrade'] = $nilaiModel->getDistribusiGradePerKelas($tahunAjaranId);
            $data['kehadiranPerKelas'] = $absensiModel->getRataRataKehadiranPerKelas(
                $tahunAjaranId
            );
            $data['trenAbsensi'] = $absensiModel->getTrenAbsensiPerBulan(
                $tahunAjaranId,
                (int) date('Y')
            );
            $data['topPerformers'] = $nilaiModel->getTopPerformers($tahunAjaranId, 5);
            $data['bottomPerformers'] = $nilaiModel->getBottomPerformers($tahunAjaranId, 5);
            $data['siswaWithHighestAbsensi'] = $absensiModel->getSiswaWithHighestAbsensi(
                $tahunAjaranId,
                5
            );
            // SPP analytics
            $data['sppPerKelas'] = $sppModel->getStatistikSppPerKelas($tahunAjaranId);
            $data['siswaArrears'] = $sppModel->countSiswaWithArrears($tahunAjaranId);
            $data['totalArrears'] = $sppModel->getTotalArrears($tahunAjaranId);
            $data['siswaWithHighestArrears'] = $sppModel->getSiswaWithHighestArrears(
                $tahunAjaranId,
                5
            );
        } else {
            // Empty arrays if no active tahun ajaran
            $data['nilaiPerKelas'] = [];
            $data['distribusiGrade'] = [];
            $data['kehadiranPerKelas'] = [];
            $data['trenAbsensi'] = [];
            $data['topPerformers'] = [];
            $data['bottomPerformers'] = [];
            $data['siswaWithHighestAbsensi'] = [];
            $data['sppPerKelas'] = [];
            $data['siswaArrears'] = 0;
            $data['totalArrears'] = 0;
            $data['siswaWithHighestArrears'] = [];
        }

        // Add new analytics: Sarana & Aset, E-Learning, Forum, Google Classroom, Account Activity
        $data['assetAnalytics'] = $this->getAssetAnalytics($tahunAjaranId);
        $data['elearningAnalytics'] = $this->getElearningAnalytics($tahunAjaranId);
        $data['forumAnalytics'] = $this->getForumAnalytics($tahunAjaranId);
        $data['googleClassroomAnalytics'] = $this->getGoogleClassroomAnalytics($tahunAjaranId);
        $data['accountActivityAnalytics'] = $this->getAkunActivityAnalytics();

        return $data;
    }

    /**
     * Get asset/sarana analytics
     *
     * @param string|null $tahunAjaranId Tahun ajaran ID untuk filter
     *
     * @return array Asset analytics data
     */
    public function getAssetAnalytics(?string $tahunAjaranId = null): array
    {
        $data = [
            'total_inventaris' => 0,
            'inventaris_tersedia' => 0,
            'inventaris_dipinjam' => 0,
            'inventaris_perbaikan' => 0,
            'inventaris_rusak' => 0,
            'total_peminjaman_aktif' => 0,
            'total_pemeliharaan_pending' => 0,
            'kategori_breakdown' => [],
            'top_borrowed_items' => [],
            'maintenance_status' => [],
        ];

        try {
            // Total inventaris stats
            $stmt = $this->pdo->prepare("
                SELECT
                    COUNT(*) as total,
                    SUM(CASE WHEN status = 'tersedia' THEN 1 ELSE 0 END) as tersedia,
                    SUM(CASE WHEN status = 'dipinjam' THEN 1 ELSE 0 END) as dipinjam,
                    SUM(CASE WHEN status = 'perbaikan' THEN 1 ELSE 0 END) as perbaikan,
                    SUM(CASE WHEN kondisi = 'rusak_ringan' OR kondisi = 'rusak_berat'
                        THEN 1 ELSE 0 END) as rusak
                FROM inventaris
                WHERE deleted_at IS NULL
            ");
            $stmt->execute();
            $stats = $stmt->fetch(PDO::FETCH_ASSOC);
            $data['total_inventaris'] = (int) ($stats['total'] ?? 0);
            $data['inventaris_tersedia'] = (int) ($stats['tersedia'] ?? 0);
            $data['inventaris_dipinjam'] = (int) ($stats['dipinjam'] ?? 0);
            $data['inventaris_perbaikan'] = (int) ($stats['perbaikan'] ?? 0);
            $data['inventaris_rusak'] = (int) ($stats['rusak'] ?? 0);

            // Active peminjaman
            $stmt = $this->pdo->query("
                SELECT COUNT(DISTINCT p.id) as active_count
                FROM peminjaman p
                WHERE p.status = 'dipinjam'
                AND p.deleted_at IS NULL
            ");
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $data['total_peminjaman_aktif'] = (int) ($result['active_count'] ?? 0);

            // Pending maintenance
            $stmt = $this->pdo->query("
                SELECT COUNT(*) as pending_count
                FROM pemeliharaan
                WHERE status IN ('terjadwal', 'sedang_dikerjakan')
                AND deleted_at IS NULL
            ");
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $data['total_pemeliharaan_pending'] = (int) ($result['pending_count'] ?? 0);

            // Breakdown by kategori
            $stmt = $this->pdo->query("
                SELECT
                    kategori,
                    COUNT(*) as count,
                    SUM(CASE WHEN status = 'tersedia' THEN 1 ELSE 0 END) as tersedia,
                    SUM(CASE WHEN status = 'dipinjam' THEN 1 ELSE 0 END) as dipinjam
                FROM inventaris
                WHERE deleted_at IS NULL
                GROUP BY kategori
                ORDER BY count DESC
            ");
            $data['kategori_breakdown'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Top borrowed items
            $stmt = $this->pdo->query('
                SELECT
                    i.nama_barang,
                    i.kode_barang,
                    COUNT(d.id) as jumlah_peminjaman
                FROM peminjaman_detail d
                JOIN inventaris i ON d.inventaris_id = i.id
                JOIN peminjaman p ON d.peminjaman_id = p.id
                WHERE p.deleted_at IS NULL
                GROUP BY d.inventaris_id
                ORDER BY jumlah_peminjaman DESC
                LIMIT 5
            ');
            $data['top_borrowed_items'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Maintenance status breakdown
            $stmt = $this->pdo->query('
                SELECT
                    status,
                    COUNT(*) as count
                FROM pemeliharaan
                WHERE deleted_at IS NULL
                GROUP BY status
            ');
            $data['maintenance_status'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            // Log error jika ada, tapi jangan crash
            error_log('[DashboardModel] Asset Analytics Error: ' . $e->getMessage());
        }

        return $data;
    }

    /**
     * Get e-learning analytics
     *
     * @param string|null $tahunAjaranId Tahun ajaran ID untuk filter
     *
     * @return array E-learning analytics data
     */
    public function getElearningAnalytics(?string $tahunAjaranId = null): array
    {
        $data = [
            'total_materi' => 0,
            'materi_published' => 0,
            'materi_draft' => 0,
            'materi_by_type' => [],
            'materi_by_guru' => [],
            'total_submissions' => 0,
            'submissions_pending' => 0,
            'submissions_graded' => 0,
            'materi_dengan_deadline_soon' => [],
        ];

        try {
            // Total materi stats
            $stmt = $this->pdo->query('
                SELECT
                    COUNT(*) as total,
                    SUM(CASE WHEN is_published = 1 THEN 1 ELSE 0 END) as published,
                    SUM(CASE WHEN is_published = 0 THEN 1 ELSE 0 END) as draft
                FROM materi
                WHERE deleted_at IS NULL
            ');
            $stats = $stmt->fetch(PDO::FETCH_ASSOC);
            $data['total_materi'] = (int) ($stats['total'] ?? 0);
            $data['materi_published'] = (int) ($stats['published'] ?? 0);
            $data['materi_draft'] = (int) ($stats['draft'] ?? 0);

            // Breakdown by type
            $stmt = $this->pdo->query('
                SELECT
                    tipe,
                    COUNT(*) as count,
                    SUM(CASE WHEN is_published = 1 THEN 1 ELSE 0 END) as published
                FROM materi
                WHERE deleted_at IS NULL
                GROUP BY tipe
            ');
            $data['materi_by_type'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Top guru by materi count
            $stmt = $this->pdo->query('
                SELECT
                    g.nama as guru_nama,
                    COUNT(m.id) as materi_count,
                    SUM(CASE WHEN m.is_published = 1 THEN 1 ELSE 0 END) as published
                FROM materi m
                JOIN guru g ON m.guru_id = g.id
                WHERE m.deleted_at IS NULL
                GROUP BY m.guru_id
                ORDER BY materi_count DESC
                LIMIT 5
            ');
            $data['materi_by_guru'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Submissions stats
            $stmt = $this->pdo->query("
                SELECT
                    COUNT(*) as total,
                    SUM(CASE WHEN status = 'submitted' THEN 1 ELSE 0 END) as pending,
                    SUM(CASE WHEN status = 'graded' THEN 1 ELSE 0 END) as graded
                FROM submissions
            ");
            $stats = $stmt->fetch(PDO::FETCH_ASSOC);
            $data['total_submissions'] = (int) ($stats['total'] ?? 0);
            $data['submissions_pending'] = (int) ($stats['pending'] ?? 0);
            $data['submissions_graded'] = (int) ($stats['graded'] ?? 0);

            // Materi dengan deadline yang sudah dekat (3 hari ke depan)
            $stmt = $this->pdo->query('
                SELECT
                    m.judul,
                    m.deadline,
                    g.nama as guru_nama,
                    k.nama_kelas
                FROM materi m
                JOIN guru g ON m.guru_id = g.id
                JOIN kelas k ON m.kelas_id = k.id
                WHERE m.deleted_at IS NULL
                AND m.deadline IS NOT NULL
                AND m.deadline > NOW()
                AND m.deadline <= DATE_ADD(NOW(), INTERVAL 3 DAY)
                ORDER BY m.deadline ASC
                LIMIT 5
            ');
            $data['materi_dengan_deadline_soon'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log('[DashboardModel] E-Learning Analytics Error: ' . $e->getMessage());
        }

        return $data;
    }

    /**
     * Get forum analytics
     *
     * @param string|null $tahunAjaranId Tahun ajaran ID untuk filter
     *
     * @return array Forum analytics data
     */
    public function getForumAnalytics(?string $tahunAjaranId = null): array
    {
        $data = [
            'total_diskusi' => 0,
            'diskusi_open' => 0,
            'diskusi_closed' => 0,
            'total_komentar' => 0,
            'komentar_pending_approval' => 0,
            'diskusi_by_kelas' => [],
            'most_active_diskusi' => [],
            'top_contributor_user' => [],
            'diskusi_pinned' => [],
        ];

        try {
            // Total forum stats
            $stmt = $this->pdo->query("
                SELECT
                    COUNT(*) as total,
                    SUM(CASE WHEN status = 'open' THEN 1 ELSE 0 END) as open,
                    SUM(CASE WHEN status = 'closed' THEN 1 ELSE 0 END) as closed
                FROM forum_diskusi
                WHERE deleted_at IS NULL
            ");
            $stats = $stmt->fetch(PDO::FETCH_ASSOC);
            $data['total_diskusi'] = (int) ($stats['total'] ?? 0);
            $data['diskusi_open'] = (int) ($stats['open'] ?? 0);
            $data['diskusi_closed'] = (int) ($stats['closed'] ?? 0);

            // Total komentar
            $stmt = $this->pdo->query('
                SELECT
                    COUNT(*) as total,
                    SUM(CASE WHEN is_approved = 0 THEN 1 ELSE 0 END) as pending
                FROM forum_komentar
                WHERE deleted_at IS NULL
            ');
            $stats = $stmt->fetch(PDO::FETCH_ASSOC);
            $data['total_komentar'] = (int) ($stats['total'] ?? 0);
            $data['komentar_pending_approval'] = (int) ($stats['pending'] ?? 0);

            // Diskusi by kelas
            $stmt = $this->pdo->query('
                SELECT
                    k.nama_kelas,
                    COUNT(fd.id) as diskusi_count,
                    SUM(CASE WHEN fd.is_pinned = 1 THEN 1 ELSE 0 END) as pinned
                FROM forum_diskusi fd
                JOIN kelas k ON fd.kelas_id = k.id
                WHERE fd.deleted_at IS NULL
                GROUP BY fd.kelas_id
                ORDER BY diskusi_count DESC
            ');
            $data['diskusi_by_kelas'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Most active diskusi (by comment count)
            $stmt = $this->pdo->query('
                SELECT
                    fd.id,
                    fd.judul,
                    k.nama_kelas,
                    COUNT(fk.id) as komentar_count,
                    fd.created_at
                FROM forum_diskusi fd
                LEFT JOIN forum_komentar fk ON fd.id = fk.forum_id AND fk.deleted_at IS NULL
                JOIN kelas k ON fd.kelas_id = k.id
                WHERE fd.deleted_at IS NULL
                GROUP BY fd.id
                ORDER BY komentar_count DESC
                LIMIT 5
            ');
            $data['most_active_diskusi'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Top contributor users
            $stmt = $this->pdo->query('
                SELECT
                    u.nama,
                    u.email,
                    COUNT(fk.id) as komentar_count
                FROM forum_komentar fk
                JOIN users u ON fk.user_id = u.id
                WHERE fk.deleted_at IS NULL
                GROUP BY fk.user_id
                ORDER BY komentar_count DESC
                LIMIT 10
            ');
            $data['top_contributor_user'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Pinned diskusi
            $stmt = $this->pdo->query('
                SELECT
                    fd.id,
                    fd.judul,
                    k.nama_kelas,
                    fd.created_at
                FROM forum_diskusi fd
                JOIN kelas k ON fd.kelas_id = k.id
                WHERE fd.deleted_at IS NULL
                AND fd.is_pinned = 1
                ORDER BY fd.created_at DESC
            ');
            $data['diskusi_pinned'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log('[DashboardModel] Forum Analytics Error: ' . $e->getMessage());
        }

        return $data;
    }

    /**
     * Get Google Classroom analytics
     *
     * @param string|null $tahunAjaranId Tahun ajaran ID untuk filter
     *
     * @return array Google Classroom analytics data
     */
    public function getGoogleClassroomAnalytics(?string $tahunAjaranId = null): array
    {
        $data = [
            'total_mapping' => 0,
            'mapping_synced' => 0,
            'mapping_pending' => 0,
            'mapping_error' => 0,
            'total_gc_works' => 0,
            'total_submissions' => 0,
            'submissions_graded' => 0,
            'kelas_with_mapping' => [],
            'sync_status_breakdown' => [],
            'gc_works_by_status' => [],
            'recent_sync_logs' => [],
        ];

        try {
            // Mapping stats
            $stmt = $this->pdo->query("
                SELECT
                    COUNT(*) as total,
                    SUM(CASE WHEN sync_status = 'synced' THEN 1 ELSE 0 END) as synced,
                    SUM(CASE WHEN sync_status = 'pending' THEN 1 ELSE 0 END) as pending,
                    SUM(CASE WHEN sync_status = 'error' THEN 1 ELSE 0 END) as error
                FROM google_classroom_mapping
                WHERE deleted_at IS NULL
            ");
            $stats = $stmt->fetch(PDO::FETCH_ASSOC);
            $data['total_mapping'] = (int) ($stats['total'] ?? 0);
            $data['mapping_synced'] = (int) ($stats['synced'] ?? 0);
            $data['mapping_pending'] = (int) ($stats['pending'] ?? 0);
            $data['mapping_error'] = (int) ($stats['error'] ?? 0);

            // GC Works stats
            $stmt = $this->pdo->query('
                SELECT
                    COUNT(*) as total
                FROM google_classroom_works
                WHERE deleted_at IS NULL
            ');
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $data['total_gc_works'] = (int) ($result['total'] ?? 0);

            // GC Submissions stats
            $stmt = $this->pdo->query('
                SELECT
                    COUNT(*) as total,
                    SUM(CASE WHEN assigned_grade IS NOT NULL THEN 1 ELSE 0 END) as graded
                FROM google_classroom_submissions
            ');
            $stats = $stmt->fetch(PDO::FETCH_ASSOC);
            $data['total_submissions'] = (int) ($stats['total'] ?? 0);
            $data['submissions_graded'] = (int) ($stats['graded'] ?? 0);

            // Kelas with mapping
            $stmt = $this->pdo->query('
                SELECT
                    k.nama_kelas,
                    gcm.sync_status,
                    gcm.last_sync_at,
                    COUNT(DISTINCT gcs.id) as student_count
                FROM google_classroom_mapping gcm
                JOIN kelas k ON gcm.kelas_id = k.id
                LEFT JOIN google_classroom_students gcs ON gcm.id = gcs.google_classroom_mapping_id
                WHERE gcm.deleted_at IS NULL
                GROUP BY gcm.id
                ORDER BY k.nama_kelas ASC
            ');
            $data['kelas_with_mapping'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Sync status breakdown
            $stmt = $this->pdo->query('
                SELECT
                    sync_status,
                    COUNT(*) as count
                FROM google_classroom_mapping
                WHERE deleted_at IS NULL
                GROUP BY sync_status
            ');
            $data['sync_status_breakdown'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // GC Works by status
            $stmt = $this->pdo->query('
                SELECT
                    state,
                    COUNT(*) as count
                FROM google_classroom_works
                WHERE deleted_at IS NULL
                GROUP BY state
            ');
            $data['gc_works_by_status'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Recent sync logs
            $stmt = $this->pdo->query('
                SELECT
                    gsl.action,
                    gsl.status,
                    gsl.message,
                    gsl.records_processed,
                    gsl.records_failed,
                    gsl.created_at,
                    k.nama_kelas
                FROM google_classroom_sync_logs gsl
                JOIN google_classroom_mapping gcm ON gsl.google_classroom_mapping_id = gcm.id
                JOIN kelas k ON gcm.kelas_id = k.id
                ORDER BY gsl.created_at DESC
                LIMIT 10
            ');
            $data['recent_sync_logs'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log('[DashboardModel] Google Classroom Analytics Error: ' . $e->getMessage());
        }

        return $data;
    }

    /**
     * Get account activity analytics
     *
     * @return array Account activity analytics data
     */
    public function getAkunActivityAnalytics(): array
    {
        $data = [
            'total_activities' => 0,
            'activity_by_action' => [],
            'activity_by_modul' => [],
            'top_active_user' => [],
            'user_login_count' => 0,
            'user_logout_count' => 0,
            'create_actions_count' => 0,
            'update_actions_count' => 0,
            'soft_delete_actions_count' => 0,
            'activity_last_7_days' => [],
            'login_attempts_failed' => 0,
        ];

        try {
            // Total activities
            $stmt = $this->pdo->query('
                SELECT COUNT(*) as total
                FROM activity_log
            ');
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $data['total_activities'] = (int) ($result['total'] ?? 0);

            // Activity by action type
            $stmt = $this->pdo->query('
                SELECT
                    aksi,
                    COUNT(*) as count
                FROM activity_log
                GROUP BY aksi
            ');
            $data['activity_by_action'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Activity by module
            $stmt = $this->pdo->query('
                SELECT
                    modul,
                    COUNT(*) as count
                FROM activity_log
                GROUP BY modul
                ORDER BY count DESC
                LIMIT 10
            ');
            $data['activity_by_modul'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Top active users
            $stmt = $this->pdo->query('
                SELECT
                    val.user_name,
                    val.user_email,
                    val.user_role,
                    COUNT(val.id) as activity_count
                FROM v_activity_log val
                GROUP BY val.user_id
                ORDER BY activity_count DESC
                LIMIT 10
            ');
            $data['top_active_user'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Specific action counts
            $stmt = $this->pdo->prepare('
                SELECT COUNT(*) as count FROM activity_log WHERE aksi = ?
            ');
            $stmt->execute(['login']);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $data['user_login_count'] = (int) ($result['count'] ?? 0);

            $stmt->execute(['logout']);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $data['user_logout_count'] = (int) ($result['count'] ?? 0);

            $stmt->execute(['create']);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $data['create_actions_count'] = (int) ($result['count'] ?? 0);

            $stmt->execute(['update']);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $data['update_actions_count'] = (int) ($result['count'] ?? 0);

            $stmt->execute(['soft_delete']);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $data['soft_delete_actions_count'] = (int) ($result['count'] ?? 0);

            // Activities in last 7 days (by day)
            $stmt = $this->pdo->query('
                SELECT
                    DATE(created_at) as tanggal,
                    COUNT(*) as count
                FROM activity_log
                WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                GROUP BY DATE(created_at)
                ORDER BY tanggal DESC
            ');
            $data['activity_last_7_days'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Failed login attempts (dari login_attempts tabel)
            $stmt = $this->pdo->query('
                SELECT COUNT(*) as count
                FROM login_attempts
                WHERE success = 0
                AND attempt_time > DATE_SUB(NOW(), INTERVAL 24 HOUR)
            ');
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $data['login_attempts_failed'] = (int) ($result['count'] ?? 0);
        } catch (Exception $e) {
            error_log('[DashboardModel] Account Activity Analytics Error: ' . $e->getMessage());
        }

        return $data;
    }

    /**
     * Get dashboard data untuk Guru
     *
     * @param int $guruId ID guru
     * @param string|null $date Tanggal untuk filter (default hari ini)
     *
     * @return array Dashboard data guru
     */
    public function getGuruDashboard(int $userId, ?string $date = null): array
    {
        if (!$date) {
            $date = date('Y-m-d');
        }

        $guruModel = new GuruModel();
        $jadwalModel = new JadwalModel();
        $waliKelasModel = new WaliKelasModel();
        // Get guru data including ID
        $guru = $guruModel->getByUserId($userId);
        $jadwalHariIni = [];
        $waliKelas = null;
        if ($guru) {
            // Get current day name in Indonesian
            $dayNum = date('w', strtotime($date));
            // 0=Sunday, 1=Monday, ..., 6=Saturday
            $daysId = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
            $hari = $daysId[$dayNum];
            // Get active school year
            $tahunAjaranAktif = $jadwalModel->getTahunAjaranAktif();
            if ($tahunAjaranAktif) {
                $jadwalHariIni = $jadwalModel->getByGuruDanHari(
                    $guru['id'],
                    $hari,
                    $tahunAjaranAktif['id']
                );
                // Get wali kelas if guru is homeroom teacher in active year
                $waliKelas = $waliKelasModel->getWaliKelasForGuru(
                    $guru['id'],
                    $tahunAjaranAktif['id']
                );
                // If guru is a homeroom teacher, get student count for their class
                if ($waliKelas) {
                    $siswaModel = new SiswaModel();
                    $waliKelas['jumlah_siswa'] = $siswaModel->countSiswaByKelas(
                        $waliKelas['kelas_id']
                    );
                }

                // --- Nilai kosong alerts ---
                $nilaiModel = new NilaiModel();
                // List siswa di kelas wali kelas yang ada nilai kosong (any mapel)
                if ($waliKelas) {
                    $nilaiKosongWaliKelas = $nilaiModel->getSiswaKelasNilaiKosong(
                        (int) $waliKelas['kelas_id'],
                        (int) $tahunAjaranAktif['id']
                    );
                }

                // List siswa mapel yang diampu guru masih kosong (all classes guru teaches)
                $nilaiKosongMapelGuru = $nilaiModel->getSiswaMapelGuruNilaiKosong(
                    (int) $guru['id'],
                    (int) $tahunAjaranAktif['id']
                );
            }
        }

        // Get borrowed inventaris
        $peminjamanAktif = $this->getBorrowedInventarisByGuru($userId);

        return [
            'jadwal_hari_ini' => $jadwalHariIni,
            'kelas_diampu' => [],    // TODO: GuruMapelModel::getKelasByGuru($guruId)
            'waliKelas' => $waliKelas,           // Wali kelas data (if any)
            'nilaiKosongWaliKelas' => $nilaiKosongWaliKelas ?? [], // nilai kosong kelas wali
            'nilaiKosongMapelGuru' => $nilaiKosongMapelGuru ?? [], // nilai kosong mapel guru
            'peminjaman_aktif' => $peminjamanAktif,     // Aset yang sedang dipinjam
        ];
    }

    /**
     * Get borrowed inventaris for a siswa
     *
     * @param int $siswaId ID siswa
     *
     * @return array List of borrowed aset
     */
    public function getBorrowedInventarisBySiswa(int $siswaId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT
                p.id,
                p.peminjam_nama,
                p.peminjam_keterangan,
                p.status,
                p.tanggal_pinjam,
                p.tanggal_kembali_direncanakan,
                COUNT(d.id) as jumlah_aset
            FROM peminjaman p
            LEFT JOIN peminjaman_detail d ON p.id = d.peminjaman_id
            WHERE p.peminjam_id = :siswa_id
            AND p.deleted_at IS NULL
            AND p.status = 'dipinjam'
            GROUP BY p.id
            ORDER BY p.tanggal_pinjam DESC
            LIMIT 5
        ");

        $stmt->execute([':siswa_id' => $siswaId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get borrowed inventaris for a guru (by user_id)
     *
     * @param int $userId User ID (guru)
     *
     * @return array List of borrowed aset
     */
    public function getBorrowedInventarisByGuru(int $userId): array
    {
        // Get guru by user_id first
        $guruModel = new GuruModel();
        $guru = $guruModel->getByUserId($userId);

        if (!$guru) {
            return [];
        }

        // Guru lihat peminjaman dimana GURU adalah peminjam (bukan pembuat data)
        $stmt = $this->pdo->prepare("
            SELECT
                p.id,
                p.peminjam_nama,
                p.peminjam_keterangan,
                p.status,
                p.tanggal_pinjam,
                p.tanggal_kembali_direncanakan,
                COUNT(d.id) as jumlah_aset
            FROM peminjaman p
            LEFT JOIN peminjaman_detail d ON p.id = d.peminjaman_id
            WHERE p.peminjam_id = :guru_id
            AND p.peminjam_type = 'guru'
            AND p.deleted_at IS NULL
            AND p.status = 'dipinjam'
            GROUP BY p.id
            ORDER BY p.tanggal_pinjam DESC
            LIMIT 5
        ");

        $stmt->execute([':guru_id' => (int) $guru['id']]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get dashboard data untuk Siswa
     *
     * @param int $siswaId ID siswa
     * @param string|null $date Tanggal untuk filter (default hari ini)
     *
     * @return array Dashboard data siswa
     */
    public function getSiswaDashboard(int $siswaId, ?string $date = null): array
    {
        if (!$date) {
            $date = date('Y-m-d');
        }

        $siswaModel = new SiswaModel();
        $jadwalModel = new JadwalModel();

        // Get student data including class
        $siswa = $siswaModel->getByUserId($siswaId);
        $jadwalHariIni = [];
        if ($siswa && !empty($siswa['kelas_id'])) {
            // Get current day name in Indonesian
            $dayNum = date('w', strtotime($date));
            // 0=Sunday, 1=Monday, ..., 6=Saturday
            $daysId = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
            $hari = $daysId[$dayNum];

            // Get active school year
            $tahunAjaranAktif = $jadwalModel->getTahunAjaranAktif();
            if ($tahunAjaranAktif) {
                $jadwalHariIni = $jadwalModel->getByKelasDanHari(
                    $siswa['kelas_id'],
                    $hari,
                    $tahunAjaranAktif['id']
                );
            }
        }

        // Get borrowed inventaris if siswa exists
        $peminjamanAnaktif = [];
        if ($siswa) {
            $peminjamanAnaktif = $this->getBorrowedInventarisBySiswa((int) $siswa['id']);
        }

        return [
            'jadwal_hari_ini' => $jadwalHariIni,
            'nilai_terbaru' => [],   // TODO: NilaiModel::getLatestBySiswa($siswaId)
            'tagihan_spp' => 0,      // TODO: SppModel::getTagihanBySiswa($siswaId)
            'peminjaman_aktif' => $peminjamanAnaktif,
        ];
    }

    /**
     * Get dashboard data untuk Orang Tua
     *
     * @param int $ortuId ID orang tua
     *
     * @return array Dashboard data orang tua
     */
    public function getOrtuDashboard(int $ortuId): array
    {
        return [
            'data_anak' => [],       // TODO: SiswaModel::getByOrangTua($ortuId)
            'tagihan_spp' => 0,      // TODO: SppModel::getTagihanByOrangTua($ortuId)
        ];
    }

    /**
     * Get summary statistics data
     *
     * @param string|null $tahunAjaranId Tahun ajaran ID untuk filter
     *
     * @return array Summary data (siswa, guru, kelas counts)
     */
    public function getSummaryStatistics(?string $tahunAjaranId = null): array
    {
        $siswaModel = new SiswaModel();
        $guruModel = new GuruModel();
        $kelasModel = new KelasModel();
        return [
            'total_siswa' => $siswaModel->countAktifSiswa(),
            'total_guru' => $guruModel->countAktifGuru(),
            'total_kelas' => $kelasModel->countAktifKelas(),
        ];
    }
}

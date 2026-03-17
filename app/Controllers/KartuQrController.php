<?php

require_once __DIR__ . '/../Core/Controller.php';
require_once __DIR__ . '/../Models/KelasModel.php';
require_once __DIR__ . '/../Models/SiswaModel.php';
require_once __DIR__ . '/../Models/PengaturanModel.php';
require_once __DIR__ . '/../Middleware/AuthMiddleware.php';
require_once __DIR__ . '/../Middleware/RoleMiddleware.php';
require_once __DIR__ . '/../Helpers/Response.php';

class KartuQrController extends Controller
{
    public function __construct()
    {
        $this->applyMiddleware([new AuthMiddleware(), new RoleMiddleware('admin')]);
    }

    public function index(): void
    {
        $kelasModel      = new KelasModel();
        $pengaturanModel = new PengaturanModel();

        $tahunAjaranList  = $kelasModel->getTahunAjaranList();
        $tahunAjaranAktif = $kelasModel->getTahunAjaranAktif();

        $selectedTa    = (int)($_GET['tahun_ajaran_id'] ?? ($tahunAjaranAktif['id'] ?? 0));
        $selectedKelas = (int)($_GET['kelas_id'] ?? 0);

        $kelasList = $kelasModel->getAllWithJumlahSiswa($selectedTa ?: null);
        $siswaList = [];
        $kelasInfo = null;

        if ($selectedKelas > 0 && $selectedTa > 0) {
            $siswaModel = new SiswaModel();
            $siswaList  = $siswaModel->getSiswaForKartuQr($selectedKelas, $selectedTa);

            foreach ($kelasList as $k) {
                if ((int)$k['id'] === $selectedKelas) {
                    $kelasInfo = $k;
                    break;
                }
            }
        }

        $pengaturan  = $pengaturanModel->getAllPengaturan();
        $namaSekolah = $pengaturan['nama_sekolah'] ?? 'Nama Sekolah';

        $this->view('absensi/kartu-qr/index', [
            'title'            => 'Cetak Kartu QR Siswa',
            'tahunAjaranList'  => $tahunAjaranList,
            'tahunAjaranAktif' => $tahunAjaranAktif,
            'selectedTa'       => $selectedTa,
            'selectedKelas'    => $selectedKelas,
            'kelasList'        => $kelasList,
            'siswaList'        => $siswaList,
            'kelasInfo'        => $kelasInfo,
            'namaSekolah'      => $namaSekolah,
            'scripts'          => ['kartuQr'],
            'extraScripts'     => ['https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js'],
        ]);
    }
}

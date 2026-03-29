<?php

/**
 * InventarisSeeder — Data sample untuk inventaris
 * Menambahkan contoh data untuk semua kategori
 */

// Define paths
define('ROOT_PATH', dirname(__DIR__, 2));
define('APP_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'app');

// Load config
require_once APP_PATH . '/Config/app.php';
require_once APP_PATH . '/Config/database.php';

$pdo = getDbConnection();

// Reset table
$pdo->exec("DELETE FROM inventaris WHERE 1=1");

$dummyData = [
    // ════════════════════════════════════════════════════
    // 1. MEBEL
    // ════════════════════════════════════════════════════
    [
        'kode_barang'          => 'INV-2024-0001',
        'nama_barang'          => 'Kursi Guru Kantor',
        'kategori'             => 'mebel',
        'merk'                 => 'Indachi',
        'model'                => 'Executive Chair',
        'spesifikasi'          => 'Nyaman, dengan sandaran kepala, warna merah',
        'tahun_pengadaan'      => '2023',
        'sumber_dana'          => 'apbn',
        'harga_perolehan'      => 1500000,
        'jumlah'               => 5,
        'satuan'               => 'buah',
        'kondisi'              => 'baik',
        'status'               => 'tersedia',
        'lokasi'               => 'Ruang Kantor Kepala Sekolah',
        'keterangan'           => 'Kursi standar untuk kantor kepala sekolah',
        'created_by'           => 1,
        'created_at'           => date('Y-m-d H:i:s'),
    ],
    [
        'kode_barang'          => 'INV-2024-0002',
        'nama_barang'          => 'Meja Belajar Siswa',
        'kategori'             => 'mebel',
        'merk'                 => 'PT Mebel Indonesia',
        'model'                => 'Standard Desk',
        'spesifikasi'          => 'Panjang 70cm, lebar 40cm, tinggi 65cm, kayu jati',
        'tahun_pengadaan'      => '2022',
        'sumber_dana'          => 'apbd',
        'harga_perolehan'      => 850000,
        'jumlah'               => 30,
        'satuan'               => 'buah',
        'kondisi'              => 'baik',
        'status'               => 'tersedia',
        'lokasi'               => 'Ruang Kelas 1A',
        'keterangan'           => 'Meja belajar standar untuk siswa',
        'created_by'           => 1,
        'created_at'           => date('Y-m-d H:i:s'),
    ],
    [
        'kode_barang'          => 'INV-2024-0003',
        'nama_barang'          => 'Lemari Penyimpanan',
        'kategori'             => 'mebel',
        'merk'                 => 'Megafurniture',
        'model'                => 'Storage Cabinet',
        'spesifikasi'          => 'Tinggi 180cm, 4 pintu, dengan kunci, kayu mahoni',
        'tahun_pengadaan'      => '2021',
        'sumber_dana'          => 'komite',
        'harga_perolehan'      => 3000000,
        'jumlah'               => 2,
        'satuan'               => 'buah',
        'kondisi'              => 'rusak_ringan',
        'status'               => 'perbaikan',
        'lokasi'               => 'Ruang Kantor TU',
        'keterangan'           => 'Pintu kanan bawah susah dibuka',
        'created_by'           => 1,
        'created_at'           => date('Y-m-d H:i:s'),
    ],

    // ════════════════════════════════════════════════════
    // 2. ELEKTRONIK
    // ════════════════════════════════════════════════════
    [
        'kode_barang'          => 'INV-2024-0004',
        'nama_barang'          => 'Laptop / Komputer',
        'kategori'             => 'elektronik',
        'merk'                 => 'Dell',
        'model'                => 'Inspiron 15',
        'spesifikasi'          => 'Intel Core i5, RAM 8GB, SSD 512GB, Windows 11',
        'tahun_pengadaan'      => '2023',
        'sumber_dana'          => 'bos',
        'harga_perolehan'      => 6500000,
        'jumlah'               => 3,
        'satuan'               => 'unit',
        'kondisi'              => 'baik',
        'status'               => 'tersedia',
        'lokasi'               => 'Laboratorium Komputer',
        'keterangan'           => 'Laptop untuk keperluan administrasi',
        'created_by'           => 1,
        'created_at'           => date('Y-m-d H:i:s'),
    ],
    [
        'kode_barang'          => 'INV-2024-0005',
        'nama_barang'          => 'Proyektor',
        'kategori'             => 'elektronik',
        'merk'                 => 'Epson',
        'model'                => 'EB-W04',
        'spesifikasi'          => '3000 Lumens, resolusi WXGA 1280x800, LED',
        'tahun_pengadaan'      => '2022',
        'sumber_dana'          => 'hibah',
        'harga_perolehan'      => 4500000,
        'jumlah'               => 2,
        'satuan'               => 'unit',
        'kondisi'              => 'baik',
        'status'               => 'tersedia',
        'lokasi'               => 'Ruang Multimedia',
        'keterangan'           => 'Untuk keperluan pembelajaran multimedia',
        'created_by'           => 1,
        'created_at'           => date('Y-m-d H:i:s'),
    ],
    [
        'kode_barang'          => 'INV-2024-0006',
        'nama_barang'          => 'Printer / Fotokopi',
        'kategori'             => 'elektronik',
        'merk'                 => 'Canon',
        'model'                => 'imageRUNNER 2520',
        'spesifikasi'          => 'Kecepatan 25 ppm, copy/print/scan, A3/A4, toner hitam',
        'tahun_pengadaan'      => '2020',
        'sumber_dana'          => 'apbn',
        'harga_perolehan'      => 18000000,
        'jumlah'               => 1,
        'satuan'               => 'unit',
        'kondisi'              => 'rusak_ringan',
        'status'               => 'tersedia',
        'lokasi'               => 'Ruang Kantor TU',
        'keterangan'           => 'Nampan kertas atas sering tersangkut',
        'created_by'           => 1,
        'created_at'           => date('Y-m-d H:i:s'),
    ],
    [
        'kode_barang'          => 'INV-2024-0007',
        'nama_barang'          => 'AC / Pendingin Ruangan',
        'kategori'             => 'elektronik',
        'merk'                 => 'Daikin',
        'model'                => 'FTYN25AXV14-W',
        'spesifikasi'          => 'Kapasitas 2.5 PK, inverter, hemat listrik',
        'tahun_pengadaan'      => '2023',
        'sumber_dana'          => 'apbd',
        'harga_perolehan'      => 8500000,
        'jumlah'               => 4,
        'satuan'               => 'unit',
        'kondisi'              => 'baik',
        'status'               => 'tersedia',
        'lokasi'               => 'Ruang Kantor Kepala Sekolah',
        'keterangan'           => 'AC baru tahun 2023',
        'created_by'           => 1,
        'created_at'           => date('Y-m-d H:i:s'),
    ],

    // ════════════════════════════════════════════════════
    // 3. PERALATAN OLAHRAGA
    // ════════════════════════════════════════════════════
    [
        'kode_barang'          => 'INV-2024-0008',
        'nama_barang'          => 'Bola Basket',
        'kategori'             => 'olahraga',
        'merk'                 => 'Spalding',
        'model'                => 'NBA Official',
        'spesifikasi'          => 'Ukuran 7, kulit sintetis, berat 600g',
        'tahun_pengadaan'      => '2023',
        'sumber_dana'          => 'komite',
        'harga_perolehan'      => 450000,
        'jumlah'               => 6,
        'satuan'               => 'buah',
        'kondisi'              => 'baik',
        'status'               => 'tersedia',
        'lokasi'               => 'Gudang Olahraga',
        'keterangan'           => 'Standar pertandingan sekolah',
        'created_by'           => 1,
        'created_at'           => date('Y-m-d H:i:s'),
    ],
    [
        'kode_barang'          => 'INV-2024-0009',
        'nama_barang'          => 'Matras Senam',
        'kategori'             => 'olahraga',
        'merk'                 => 'Homesports',
        'model'                => 'Yoga Mat Premium',
        'spesifikasi'          => 'Panjang 180cm, tebal 8mm, warna biru',
        'tahun_pengadaan'      => '2022',
        'sumber_dana'          => 'bos',
        'harga_perolehan'      => 350000,
        'jumlah'               => 15,
        'satuan'               => 'buah',
        'kondisi'              => 'baik',
        'status'               => 'tersedia',
        'lokasi'               => 'Ruang Olahraga Dalam',
        'keterangan'           => 'Matras untuk senam dan yoga',
        'created_by'           => 1,
        'created_at'           => date('Y-m-d H:i:s'),
    ],
    [
        'kode_barang'          => 'INV-2024-0010',
        'nama_barang'          => 'Meja Pingpong',
        'kategori'             => 'olahraga',
        'merk'                 => 'Butterfly',
        'model'                => 'Centrefold 25',
        'spesifikasi'          => 'Ukuran standar internasional, kayu tebal 25mm',
        'tahun_pengadaan'      => '2020',
        'sumber_dana'          => 'hibah',
        'harga_perolehan'      => 5000000,
        'jumlah'               => 2,
        'satuan'               => 'buah',
        'kondisi'              => 'rusak_berat',
        'status'               => 'perbaikan',
        'lokasi'               => 'Gudang Olahraga',
        'keterangan'           => 'Permukaan rusak dan perlu pengecatan ulang',
        'created_by'           => 1,
        'created_at'           => date('Y-m-d H:i:s'),
    ],

    // ════════════════════════════════════════════════════
    // 4. PERPUSTAKAAN
    // ════════════════════════════════════════════════════
    [
        'kode_barang'          => 'INV-2024-0011',
        'nama_barang'          => 'Buku Pelajaran',
        'kategori'             => 'perpustakaan',
        'merk'                 => 'Kemendikbud',
        'model'                => 'Kurikulum Merdeka',
        'spesifikasi'          => 'Buku paket kelas 7-9, hardcover',
        'tahun_pengadaan'      => '2023',
        'sumber_dana'          => 'apbn',
        'harga_perolehan'      => 5000000,
        'jumlah'               => 100,
        'satuan'               => 'set',
        'kondisi'              => 'baik',
        'status'               => 'tersedia',
        'lokasi'               => 'Perpustakaan Sekolah',
        'keterangan'           => 'Buku paket untuk semua mata pelajaran kurikulum merdeka',
        'created_by'           => 1,
        'created_at'           => date('Y-m-d H:i:s'),
    ],
    [
        'kode_barang'          => 'INV-2024-0012',
        'nama_barang'          => 'Rak Buku Perpustakaan',
        'kategori'             => 'perpustakaan',
        'merk'                 => 'PT Mobiliti',
        'model'                => 'Bookshelf 5 Tier',
        'spesifikasi'          => 'Tinggi 180cm, lebar 90cm, kapasitas 200 buku, besi+kayu',
        'tahun_pengadaan'      => '2022',
        'sumber_dana'          => 'apbd',
        'harga_perolehan'      => 1200000,
        'jumlah'               => 8,
        'satuan'               => 'buah',
        'kondisi'              => 'baik',
        'status'               => 'tersedia',
        'lokasi'               => 'Perpustakaan Sekolah',
        'keterangan'           => 'Untuk penyimpanan buku pelajaran dan referensi',
        'created_by'           => 1,
        'created_at'           => date('Y-m-d H:i:s'),
    ],

    // ════════════════════════════════════════════════════
    // 5. LABORATORIUM
    // ════════════════════════════════════════════════════
    [
        'kode_barang'          => 'INV-2024-0013',
        'nama_barang'          => 'Mikroskop Binokuler',
        'kategori'             => 'laboratorium',
        'merk'                 => 'Nikon',
        'model'                => 'Eclipse E200',
        'spesifikasi'          => 'Perbesaran 40x-1000x, dengan lampu LED, built-in kabin',
        'tahun_pengadaan'      => '2023',
        'sumber_dana'          => 'bos',
        'harga_perolehan'      => 8000000,
        'jumlah'               => 2,
        'satuan'               => 'unit',
        'kondisi'              => 'baik',
        'status'               => 'tersedia',
        'lokasi'               => 'Laboratorium IPA',
        'keterangan'           => 'Untuk praktik biologi dan pengamatan objek',
        'created_by'           => 1,
        'created_at'           => date('Y-m-d H:i:s'),
    ],
    [
        'kode_barang'          => 'INV-2024-0014',
        'nama_barang'          => 'Peralatan Kimia Lab',
        'kategori'             => 'laboratorium',
        'merk'                 => 'Pyrex',
        'model'                => 'Laboratory Glassware Set',
        'spesifikasi'          => 'Set lengkap gelas kimia, pipet, buret, corong, gelas ukur',
        'tahun_pengadaan'      => '2022',
        'sumber_dana'          => 'apbn',
        'harga_perolehan'      => 3000000,
        'jumlah'               => 1,
        'satuan'               => 'set',
        'kondisi'              => 'baik',
        'status'               => 'tersedia',
        'lokasi'               => 'Laboratorium IPA',
        'keterangan'           => 'Set lengkap peralatan untuk praktik kimia',
        'created_by'           => 1,
        'created_at'           => date('Y-m-d H:i:s'),
    ],

    // ════════════════════════════════════════════════════
    // 6. KEBERSIHAN
    // ════════════════════════════════════════════════════
    [
        'kode_barang'          => 'INV-2024-0015',
        'nama_barang'          => 'Sapu & Alat Pembersih',
        'kategori'             => 'kebersihan',
        'merk'                 => 'Lokal',
        'model'                => 'Sapu Lidi Ijuk',
        'spesifikasi'          => 'Sapu dari lidi ijuk alami, tahan lama',
        'tahun_pengadaan'      => '2024',
        'sumber_dana'          => 'lainnya',
        'harga_perolehan'      => 150000,
        'jumlah'               => 20,
        'satuan'               => 'buah',
        'kondisi'              => 'baik',
        'status'               => 'tersedia',
        'lokasi'               => 'Gudang Kebersihan',
        'keterangan'           => 'Sapu untuk pembersihan sehari-hari',
        'created_by'           => 1,
        'created_at'           => date('Y-m-d H:i:s'),
    ],
    [
        'kode_barang'          => 'INV-2024-0016',
        'nama_barang'          => 'Ember Plastik',
        'kategori'             => 'kebersihan',
        'merk'                 => 'Bekas',
        'model'                => 'Ember Standar 20L',
        'spesifikasi'          => 'Kapasitas 20 liter, warna merah, plastik food grade',
        'tahun_pengadaan'      => '2023',
        'sumber_dana'          => 'komite',
        'harga_perolehan'      => 80000,
        'jumlah'               => 25,
        'satuan'               => 'buah',
        'kondisi'              => 'baik',
        'status'               => 'tersedia',
        'lokasi'               => 'Gudang Kebersihan',
        'keterangan'           => 'Untuk keperluan pembersihan dan pengisian air',
        'created_by'           => 1,
        'created_at'           => date('Y-m-d H:i:s'),
    ],

    // ════════════════════════════════════════════════════
    // 7. ALAT TULIS KANTOR
    // ════════════════════════════════════════════════════
    [
        'kode_barang'          => 'INV-2024-0017',
        'nama_barang'          => 'Kertas HVS',
        'kategori'             => 'alat_tulis',
        'merk'                 => 'Sinar Dunia',
        'model'                => 'Copy Paper 80gsm',
        'spesifikasi'          => 'Ukuran A4 (210x297mm), 1 rim = 500 lembar',
        'tahun_pengadaan'      => '2024',
        'sumber_dana'          => 'bos',
        'harga_perolehan'      => 400000,
        'jumlah'               => 20,
        'satuan'               => 'rim',
        'kondisi'              => 'baik',
        'status'               => 'tersedia',
        'lokasi'               => 'Ruang Kantor TU',
        'keterangan'           => 'Untuk keperluan administrasi harian',
        'created_by'           => 1,
        'created_at'           => date('Y-m-d H:i:s'),
    ],
    [
        'kode_barang'          => 'INV-2024-0018',
        'nama_barang'          => 'Ballpoint / Pulpen',
        'kategori'             => 'alat_tulis',
        'merk'                 => 'Pilot G2',
        'model'                => 'Gel Pen 0.7mm',
        'spesifikasi'          => 'Warna hitam, tinta gel halus, 1 box = 12 pcs',
        'tahun_pengadaan'      => '2024',
        'sumber_dana'          => 'apbn',
        'harga_perolehan'      => 90000,
        'jumlah'               => 10,
        'satuan'               => 'box',
        'kondisi'              => 'baik',
        'status'               => 'tersedia',
        'lokasi'               => 'Ruang Kantor TU',
        'keterangan'           => 'Untuk keperluan penulisan resmi',
        'created_by'           => 1,
        'created_at'           => date('Y-m-d H:i:s'),
    ],

    // ════════════════════════════════════════════════════
    // 8. KENDARAAN
    // ════════════════════════════════════════════════════
    [
        'kode_barang'          => 'INV-2024-0019',
        'nama_barang'          => 'Mobil Operasional',
        'kategori'             => 'kendaraan',
        'merk'                 => 'Toyota',
        'model'                => 'Avanza 1.3 MT',
        'spesifikasi'          => 'Manual, warna silver, 7 seater, STNK masuk 2024',
        'tahun_pengadaan'      => '2015',
        'sumber_dana'          => 'apbn',
        'harga_perolehan'      => 120000000,
        'jumlah'               => 1,
        'satuan'               => 'unit',
        'kondisi'              => 'baik',
        'status'               => 'tersedia',
        'lokasi'               => 'Garasi Sekolah',
        'keterangan'           => 'Untuk keperluan operasional sekolah',
        'created_by'           => 1,
        'created_at'           => date('Y-m-d H:i:s'),
    ],
    [
        'kode_barang'          => 'INV-2024-0020',
        'nama_barang'          => 'Sepeda Motor',
        'kategori'             => 'kendaraan',
        'merk'                 => 'Honda',
        'model'                => 'Beat Fi',
        'spesifikasi'          => 'Matic, warna biru, 110cc, kapasitas bensin 4.5L',
        'tahun_pengadaan'      => '2021',
        'sumber_dana'          => 'komite',
        'harga_perolehan'      => 12000000,
        'jumlah'               => 2,
        'satuan'               => 'unit',
        'kondisi'              => 'baik',
        'status'               => 'tersedia',
        'lokasi'               => 'Garasi Sekolah',
        'keterangan'           => 'Untuk keperluan pengurusan beasiswa siswa',
        'created_by'           => 1,
        'created_at'           => date('Y-m-d H:i:s'),
    ],

    // ════════════════════════════════════════════════════
    // 9. BANGUNAN / INFRASTRUKTUR
    // ════════════════════════════════════════════════════
    [
        'kode_barang'          => 'INV-2024-0021',
        'nama_barang'          => 'Ruang Kelas',
        'kategori'             => 'bangunan',
        'merk'                 => 'Bangunan Permanen',
        'model'                => 'Gedung 2 Lantai',
        'spesifikasi'          => 'Luas 7x9 meter, genteng keramik, dinding bata, lantai keramik',
        'tahun_pengadaan'      => '2010',
        'sumber_dana'          => 'apbn',
        'harga_perolehan'      => 500000000,
        'jumlah'               => 12,
        'satuan'               => 'ruang',
        'kondisi'              => 'baik',
        'status'               => 'tersedia',
        'lokasi'               => 'Lokasi Sekolah',
        'keterangan'           => 'Ruang kelas untuk kegiatan belajar mengajar',
        'created_by'           => 1,
        'created_at'           => date('Y-m-d H:i:s'),
    ],
    [
        'kode_barang'          => 'INV-2024-0022',
        'nama_barang'          => 'Atap Bangunan',
        'kategori'             => 'bangunan',
        'merk'                 => 'Genteng Keramik',
        'model'                => 'Genteng Kodok',
        'spesifikasi'          => 'Genteng keramik merah standar, daya tahan 50 tahun',
        'tahun_pengadaan'      => '2010',
        'sumber_dana'          => 'apbn',
        'harga_perolehan'      => 200000000,
        'jumlah'               => 1,
        'satuan'               => 'set',
        'kondisi'              => 'rusak_ringan',
        'status'               => 'tersedia',
        'lokasi'               => 'Lokasi Sekolah',
        'keterangan'           => 'Beberapa genteng retak akibat cuaca ekstrem desember 2025',
        'created_by'           => 1,
        'created_at'           => date('Y-m-d H:i:s'),
    ],

    // ════════════════════════════════════════════════════
    // 10. LAINNYA
    // ════════════════════════════════════════════════════
    [
        'kode_barang'          => 'INV-2024-0023',
        'nama_barang'          => 'Bendera Merah Putih',
        'kategori'             => 'lainnya',
        'merk'                 => 'PTS Indonesia',
        'model'                => 'Bendera Standar Upacara',
        'spesifikasi'          => 'Bahan kain sutra, ukuran 150x100cm, dengan tiang',
        'tahun_pengadaan'      => '2022',
        'sumber_dana'          => 'hibah',
        'harga_perolehan'      => 500000,
        'jumlah'               => 1,
        'satuan'               => 'set',
        'kondisi'              => 'baik',
        'status'               => 'tersedia',
        'lokasi'               => 'Ruang Kepala Sekolah',
        'keterangan'           => 'Untuk keperluan upacara bendera',
        'created_by'           => 1,
        'created_at'           => date('Y-m-d H:i:s'),
    ],
    [
        'kode_barang'          => 'INV-2024-0024',
        'nama_barang'          => 'Etalase Penghargaan',
        'kategori'             => 'lainnya',
        'merk'                 => 'Acrylic Premium',
        'model'                => 'Display Showcase',
        'spesifikasi'          => 'Akrilik tembus pandang, dengan pencahayaan LED, 5 rak',
        'tahun_pengadaan'      => '2023',
        'sumber_dana'          => 'apbd',
        'harga_perolehan'      => 2000000,
        'jumlah'               => 1,
        'satuan'               => 'buah',
        'kondisi'              => 'baik',
        'status'               => 'tersedia',
        'lokasi'               => 'Halaman Depan Sekolah',
        'keterangan'           => 'Untuk memamerkan penghargaan prestasi siswa',
        'created_by'           => 1,
        'created_at'           => date('Y-m-d H:i:s'),
    ],
];

// ══════════════════════════════════════════════════════════════
// INSERT DATA
// ══════════════════════════════════════════════════════════════

try {
    $sql = "
        INSERT INTO inventaris (
            kode_barang, nama_barang, kategori, merk, model, spesifikasi,
            tahun_pengadaan, sumber_dana, harga_perolehan, jumlah, satuan,
            kondisi, status, lokasi, keterangan, created_by, created_at
        ) VALUES (
            :kode_barang, :nama_barang, :kategori, :merk, :model, :spesifikasi,
            :tahun_pengadaan, :sumber_dana, :harga_perolehan, :jumlah, :satuan,
            :kondisi, :status, :lokasi, :keterangan, :created_by, :created_at
        )
    ";
    $stmt = $pdo->prepare($sql);

    foreach ($dummyData as $row) {
        $stmt->execute($row);
    }

    echo "✅ BERHASIL!\n\n";
    echo "Data inventaris berhasil ditambahkan:\n";
    echo "─────────────────────────────────────────────────\n";

    // Statistik per kategori
    $categoryLabels = [
        'mebel'        => '🪑 Mebel / Furnitur',
        'elektronik'   => '💻 Elektronik',
        'olahraga'     => '⚽ Peralatan Olahraga',
        'perpustakaan' => '📚 Perpustakaan',
        'laboratorium' => '🔬 Laboratorium',
        'kebersihan'   => '🧹 Kebersihan',
        'alat_tulis'   => '✏️ Alat Tulis Kantor',
        'kendaraan'    => '🚗 Kendaraan',
        'bangunan'     => '🏫 Bangunan / Infrastruktur',
        'lainnya'      => '📦 Lainnya',
    ];

    foreach ($categoryLabels as $code => $label) {
        $res = $pdo->query("SELECT COUNT(*) as cnt, SUM(harga_perolehan * jumlah) as total_nilai FROM inventaris WHERE kategori = '{$code}' AND deleted_at IS NULL");
        $row = $res->fetch(PDO::FETCH_ASSOC);
        $count = $row['cnt'] ?? 0;
        $nilai = (int)($row['total_nilai'] ?? 0);
        echo "{$label}: {$count} item, Rp " . number_format($nilai, 0, ',', '.') . "\n";
    }

    echo "─────────────────────────────────────────────────\n";
    $res = $pdo->query("SELECT COUNT(*) as cnt, SUM(harga_perolehan * jumlah) as total_nilai FROM inventaris WHERE deleted_at IS NULL");
    $row = $res->fetch(PDO::FETCH_ASSOC);
    echo "TOTAL: {$row['cnt']} item, Rp " . number_format((int)($row['total_nilai'] ?? 0), 0, ',', '.') . "\n";
} catch (Exception $e) {
    echo "❌ ERROR: " . $e->getMessage() . "\n";
    exit(1);
}

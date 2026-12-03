<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * PdfHelper — Helper untuk generate dan download PDF laporan
 * ═══════════════════════════════════════════════════════════════════════════
 * Menggunakan library Dompdf untuk convert HTML → PDF
 *
 * Fitur:
 * - Download langsung ke browser (force download)
 * - Preview di tab baru (display di browser)
 * - Template standar dengan header sekolah
 * - Inline CSS untuk kompatibilitas Dompdf
 * ═══════════════════════════════════════════════════════════════════════════
 */
class PdfHelper
{
    /**
     * Download file PDF
     * Menampilkan dialog download ke user
     *
     * @param string $html HTML content untuk di-convert ke PDF
     * @param string $filename Nama file tanpa .pdf extension
     * @param string $orientation 'portrait' or 'landscape'
     * @param string $size Ukuran kertas: 'A4', 'Letter', etc
     *
     * @return void
     */
    public static function download(
        string $html,
        string $filename,
        string $orientation = 'portrait',
        string $size = 'A4',
    ): void {
        $options = new \Dompdf\Options();
        $options->setIsHtml5ParserEnabled(true);
        $options->setIsRemoteEnabled(false);
        $options->setDefaultFont('DejaVu Sans');
        $dompdf = new \Dompdf\Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper($size, $orientation);
        $dompdf->render();
        $filenameSafe = self::sanitizeFilename($filename);
        $dompdf->stream($filenameSafe . '.pdf', ['Attachment' => true]);
        exit;
    }

    /**
     * Preview PDF di browser (tidak download)
     *
     * @param string $html HTML content
     * @param string $filename Nama file tanpa .pdf
     * @param string $orientation 'portrait' or 'landscape'
     * @param string $size Ukuran kertas
     *
     * @return void
     */
    public static function preview(
        string $html,
        string $filename,
        string $orientation = 'portrait',
        string $size = 'A4',
    ): void {
        $options = new \Dompdf\Options();
        $options->setIsHtml5ParserEnabled(true);
        $options->setIsRemoteEnabled(false);
        $options->setDefaultFont('DejaVu Sans');
        $dompdf = new \Dompdf\Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper($size, $orientation);
        $dompdf->render();
        $filenameSafe = self::sanitizeFilename($filename);
        $dompdf->stream($filenameSafe . '.pdf', ['Attachment' => false]);
        exit;
    }

    /**
     * Build HTML template untuk laporan dengan header standar
     *
     * @param string $title Judul laporan
     * @param string $content HTML content tabel laporan
     * @param array $meta Metadata ['sekolah', 'dicetak_oleh', 'tanggal_cetak', etc]
     *
     * @return string HTML lengkap siap di-convert PDF
     */
    public static function buildTemplate(
        string $title,
        string $content,
        array $meta = [],
        string $orientation = 'portrait'
    ): string
    {
        $sekolah = $meta['sekolah'] ?? APP_NAME ?? 'Sekolah';
        $dicetakOleh = $meta['dicetak_oleh'] ?? 'Admin';
        $tanggalCetak = $meta['tanggal_cetak'] ?? date('d F Y H:i');
        $alamatSekolah = $meta['alamat'] ?? '';
        $html = <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>{$title} - {$sekolah}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
        }
        
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 11px;
            line-height: 1.4;
            color: #333;
        }
        
        @page {
            margin: 15mm;
            size: A4 {\$orientation};
        }
        
        .header-sekolah {
            text-align: center;
            margin-bottom: 10px;
            border-bottom: 2px solid #2c3e50;
            padding-bottom: 8px;
        }
        
        .header-sekolah .nama-sekolah {
            font-size: 14px;
            font-weight: bold;
            color: #2c3e50;
        }
        
        .header-sekolah .alamat-sekolah {
            font-size: 9px;
            color: #666;
            margin-top: 2px;
        }
        
        .title-laporan {
            font-size: 13px;
            font-weight: bold;
            text-align: center;
            margin: 10px 0;
            color: #2c3e50;
        }
        
        .meta-info {
            font-size: 9px;
            text-align: center;
            margin: 8px 0;
            color: #666;
        }
        
        .divider {
            border-bottom: 1px solid #ddd;
            margin: 8px 0;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            table-layout: fixed;
        }
        
        thead {
            background-color: #2c3e50;
            color: white;
        }
        
        th {
            padding: 6px 4px;
            text-align: left;
            font-weight: bold;
            border: 1px solid #2c3e50;
            font-size: 10px;
            word-wrap: break-word;
            overflow-wrap: break-word;
            hyphens: auto;
        }
        
        td {
            padding: 4px 4px;
            border: 1px solid #ccc;
            font-size: 10px;
            word-wrap: break-word;
            overflow-wrap: break-word;
            hyphens: auto;
        }
        
        tbody tr:nth-child(even) {
            background-color: #f8f9fa;
        }
        
        tbody tr:hover {
            background-color: #f0f0f0;
        }
        
        .text-center {
            text-align: center;
        }
        
        .text-right {
            text-align: right;
        }
        
        .badge {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 9px;
            font-weight: bold;
            color: white;
        }
        
        .badge-success {
            background-color: #28a745;
        }
        
        .badge-danger {
            background-color: #dc3545;
        }
        
        .badge-warning {
            background-color: #ffc107;
            color: #333;
        }
        
        .badge-info {
            background-color: #17a2b8;
        }
        
        .footer {
            margin-top: 20px;
            text-align: right;
            font-size: 9px;
            color: #999;
            border-top: 1px solid #ddd;
            padding-top: 10px;
        }
    </style>
</head>
<body>
    <div class="header-sekolah">
        <div class="nama-sekolah">{$sekolah}</div>
        <div class="alamat-sekolah">{$alamatSekolah}</div>
    </div>
    
    <div class="title-laporan">{$title}</div>
    
    <div class="meta-info">
        Tahun Ajaran: {$meta['tahun']} | Dicetak oleh: {$dicetakOleh} | {$tanggalCetak}
    </div>
    
    <div class="divider"></div>
    
    {$content}
    
    <div class="footer">
        Halaman <span style="float: right;">Generated PDF - {$tanggalCetak}</span>
    </div>
</body>
</html>
HTML;
        return $html;
    }

    /**
     * Sanitize filename untuk keamanan
     * Lowercase, ganti spasi & karakter dengan dash, tambah timestamp
     *
     * @param string $filename
     *
     * @return string Filename yang aman
     */
    private static function sanitizeFilename(string $filename): string
    {
        // Lowercase
        $filename = strtolower($filename);
        // Ganti karakter non-alphanumeric dengan dash
        $filename = preg_replace('/[^a-z0-9-_]/', '-', $filename);
        // Hilangkan dash berturut-turut
        $filename = preg_replace('/-+/', '-', $filename);
        // Trim dash di awal dan akhir
        $filename = trim($filename, '-');
        // Tambah timestamp
        $timestamp = date('Ymd_His');
        $filename = $filename . '_' . $timestamp;
        return $filename;
    }
}

<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * ExcelHelper — Helper untuk generate dan download Excel & CSV laporan
 * ═══════════════════════════════════════════════════════════════════════════
 * Menggunakan library PhpSpreadsheet untuk Excel (.xlsx)
 * Pure PHP untuk CSV (.csv)
 *
 * Fitur:
 * - Generate file Excel dengan styling
 * - Header freeze, auto-size kolom, border
 * - Export CSV dengan BOM UTF-8 (kompatibel Excel)
 * - Formatter khusus untuk setiap jenis laporan
 * ═══════════════════════════════════════════════════════════════════════════
 */

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

class ExcelHelper
{
    /**
     * Download file Excel (.xlsx)
     *
     * @param array $headers Daftar header kolom
     * @param array $rows Array of arrays: data baris
     * @param string $filename Nama file tanpa .xlsx
     * @param string $title Judul laporan
     * @param array $meta Metadata untuk header
     *
     * @return void
     */
    public static function download(
        array $headers,
        array $rows,
        string $filename,
        string $title = 'Laporan',
        array $meta = [],
    ): void {
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        // Set properties
        $spreadsheet->getProperties()
            ->setTitle($title)
            ->setCreator(APP_NAME ?? 'Sekolah')
            ->setDescription($title);
        // Calculate last column letter based on header count
        $lastCol = Coordinate::stringFromColumnIndex(
            count($headers)
        );
        // ─────────────────────────────────────────────────────────
        // Row 1: Nama sekolah (merged A1:lastCol)
        // ─────────────────────────────────────────────────────────
        $sekolah = $meta['sekolah'] ?? APP_NAME ?? 'Sekolah';
        $sheet->setCellValue('A1', $sekolah);
        $sheet->mergeCells('A1:' . $lastCol . '1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal('center');
        $sheet->getStyle('A1')->getFill()->setFillType(
            \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID
        )
            ->getStartColor()->setARGB('FF2C3E50');
        $sheet->getStyle('A1')->getFont()->getColor()->setARGB('FFFFFFFF');
        $sheet->getRowDimension(1)->setRowHeight(18);
        // ─────────────────────────────────────────────────────────
        // Row 2: Judul laporan (merged)
        // ─────────────────────────────────────────────────────────
        $sheet->setCellValue('A2', $title);
        $sheet->mergeCells('A2:' . $lastCol . '2');
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(12);
        $sheet->getStyle('A2')->getAlignment()->setHorizontal('center');
        $sheet->getRowDimension(2)->setRowHeight(16);
        // ─────────────────────────────────────────────────────────
        // Row 3: Metadata (Tahun Ajaran, Dicetak, dll)
        // ─────────────────────────────────────────────────────────
        $dicetakOleh = $meta['dicetak_oleh'] ?? 'Admin';
        $tanggalCetak = $meta['tanggal_cetak'] ?? date('d F Y H:i');
        $tahun = $meta['tahun'] ?? '';
        $metaText = "Tahun Ajaran: {$tahun} | Dicetak oleh: {$dicetakOleh} | {$tanggalCetak}";
        $sheet->setCellValue('A3', $metaText);
        $sheet->mergeCells('A3:' . $lastCol . '3');
        $sheet->getStyle('A3')->getFont()->setSize(9)->getColor()->setARGB('FF666666');
        $sheet->getStyle('A3')->getAlignment()->setHorizontal('center');
        $sheet->getRowDimension(3)->setRowHeight(14);
        // ─────────────────────────────────────────────────────────
        // Row 4: Kosong (spacer)
        // ─────────────────────────────────────────────────────────
        $sheet->getRowDimension(4)->setRowHeight(5);
        // ─────────────────────────────────────────────────────────
        // Row 5: Header kolom
        // ─────────────────────────────────────────────────────────
        $headerRow = 5;
        foreach ($headers as $col => $header) {
            $colLetter = Coordinate::stringFromColumnIndex($col + 1);
            $sheet->setCellValue($colLetter . $headerRow, $header);
            $sheet->getStyle($colLetter . $headerRow)->getFont()->setBold(true)->setColor(
                new \PhpOffice\PhpSpreadsheet\Style\Color('FFFFFFFF')
            );
            $sheet->getStyle(
                $colLetter . $headerRow
            )->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FF2C3E50');
            $sheet->getStyle(
                $colLetter . $headerRow
            )->getAlignment()->setHorizontal('center')->setWrapText(true)->setVertical('center');
            // Add border to header cells
            $sheet->getStyle($colLetter . $headerRow)->getBorders()->getAllBorders()
                ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN)
                ->getColor()->setARGB('FF1a252f');
        }
        $sheet->getRowDimension($headerRow)->setRowHeight(18);
        // ─────────────────────────────────────────────────────────
        // Data rows (row 6+)
        // ─────────────────────────────────────────────────────────
        foreach ($rows as $rowIdx => $rowData) {
            $excelRow = $headerRow + 1 + $rowIdx;
            foreach ($rowData as $col => $value) {
                $colLetter = Coordinate::stringFromColumnIndex($col + 1);
                $sheet->setCellValue($colLetter . $excelRow, $value);
                // Alternating row colors
                if ($rowIdx % 2 === 0) {
                    $sheet->getStyle(
                        $colLetter . $excelRow
                    )->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                        ->getStartColor()->setARGB('FFF8F9FA');
                }

                // Border
                $sheet->getStyle($colLetter . $excelRow)->getBorders()->getAllBorders()
                    ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN)
                    ->getColor()->setARGB('FFCCCCCC');
                // Alignment - left align untuk text columns
                $sheet->getStyle($colLetter
                    . $excelRow)->getAlignment()->setHorizontal('left')->setVertical('top');
            }
        }

        // ─────────────────────────────────────────────────────────
        // Auto-size columns dengan constraint width
        // ─────────────────────────────────────────────────────────
        foreach ($headers as $col => $header) {
            $colLetter = Coordinate::stringFromColumnIndex($col + 1);
            // Set wrap text untuk semua cell di kolom ini
            $sheet->getStyle($colLetter . ':' . $colLetter)->getAlignment()->setWrapText(true);
            // Calculate minimum width based on header length
            $headerLen = strlen($header);
            $minWidth = max($headerLen + 2, 12);
            // Header length + 2 for padding, minimum 12

            // Auto-size dengan batasan
            $sheet->getColumnDimension($colLetter)->setAutoSize(true);
            // Get current width and apply constraints
            $width = $sheet->getColumnDimension($colLetter)->getWidth();
            $calculatedWidth = $width ?: $minWidth;
            // Cap maximum width untuk mencegah column terlalu lebar (wrapping akan handle overflow)
            if ($calculatedWidth < $minWidth) {
                $sheet->getColumnDimension($colLetter)->setWidth($minWidth);
            } elseif ($calculatedWidth > 45) {
                $sheet->getColumnDimension($colLetter)->setWidth(45);
                // Enable wrap untuk wide content
                $sheet->getStyle($colLetter . ':' . $colLetter)->getAlignment()->setWrapText(true);
            } else {
                $sheet->getColumnDimension($colLetter)->setWidth($calculatedWidth);
            }

            // Alignment untuk header: center
            $sheet->getStyle($colLetter
                . $headerRow)->getAlignment()->setHorizontal('center')->setVertical('center');
        }

        // Adjust row heights untuk wrapped text
        for ($r = 6; $r <= $headerRow + count($rows); $r++) {
            $sheet->getRowDimension($r)->setRowHeight(-1);
            // Auto-adjust untuk wrap text
        }

        // ─────────────────────────────────────────────────────────
        // Freeze panes (header row)
        // ─────────────────────────────────────────────────────────
        $sheet->freezePane('A6');
        // ─────────────────────────────────────────────────────────
        // Output
        // ─────────────────────────────────────────────────────────
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="'
            . self::sanitizeFilename($filename)
            . '.xlsx"');
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }

    /**
     * Download file CSV dengan BOM UTF-8
     *
     * @param array $headers Daftar header kolom
     * @param array $rows Array of arrays: data baris
     * @param string $filename Nama file tanpa .csv
     *
     * @return void
     */
    public static function downloadCsv(array $headers, array $rows, string $filename): void
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="'
            . self::sanitizeFilename($filename)
            . '.csv"');
        $output = fopen('php://output', 'w');
        // BOM UTF-8 — agar Excel baca encoding dengan benar
        fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));
        // Header row
        fputcsv($output, $headers);
        // Data rows
        foreach ($rows as $row) {
            // Sanitize newlines dalam cell
            $sanitizedRow = array_map(function ($cell) {

                return str_replace(["\r\n", "\r", "\n"], ' ', (string) $cell);
            }, $row);
            fputcsv($output, $sanitizedRow);
        }

        fclose($output);
        exit;
    }

    // ═════════════════════════════════════════════════════════════════════════
    // FORMATTERS — Convert data model ke format array untuk Excel
    // ═════════════════════════════════════════════════════════════════════════

    /**
     * Format data siswa untuk Excel
     *
     * @param array $data Hasil dari LaporanModel::getSiswaReport()
     *
     * @return array Array of arrays untuk Excel
     */
    public static function formatSiswaRows(array $data): array
    {
        $rows = [];
        foreach ($data as $idx => $item) {
            $rows[] = [
                $idx + 1,
                $item['nis'] ?? '',
                $item['nama_lengkap'] ?? '',
                $item['nama_kelas'] ?? '',
                $item['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan',
                self::formatDate($item['tanggal_lahir'] ?? null, 'd/m/Y'),
                $item['alamat'] ?? '',
                $item['no_hp_ortu'] ?? '',
            ];
        }
        return $rows;
    }

    /**
     * Format rekap absensi untuk Excel
     *
     * @param array $data Hasil dari LaporanModel::getAbsensiRekap()
     *
     * @return array
     */
    public static function formatAbsensiRekapRows(array $data): array
    {
        $rows = [];
        foreach ($data as $idx => $item) {
            $rows[] = [
                $idx + 1,
                $item['nis'] ?? '',
                $item['nama_lengkap'] ?? '',
                $item['nama_kelas'] ?? '',
                $item['jml_hadir'] ?? 0,
                $item['jml_sakit'] ?? 0,
                $item['jml_izin'] ?? 0,
                $item['jml_alpha'] ?? 0,
                $item['total_hari'] ?? 0,
                ($item['persen_hadir'] ?? 0) . '%',
            ];
        }
        return $rows;
    }

    /**
     * Format data nilai untuk Excel (pivoted)
     *
     * @param array $data Hasil dari LaporanModel::getNilaiReportPivoted()
     *
     * @return array
     */
    public static function formatNilaiRows(array $data): array
    {
        $rows = [];
        foreach ($data as $idx => $item) {
            $status = ($item['lulus'] ?? false) ? 'Lulus' : 'Tidak Lulus';
            $rows[] = [
                $idx + 1,
                $item['nis'] ?? '',
                $item['nama_lengkap'] ?? '',
                $item['nama_kelas'] ?? '',
                $item['nama_mapel'] ?? '',
                $item['nilai_uh'] > 0 ? number_format((float) $item['nilai_uh'], 2, ',', '.') : '-',
                $item['nilai_uts'] > 0
                    ? number_format((float) $item['nilai_uts'], 2, ',', '.')
                    : '-',
                $item['nilai_uas'] > 0
                    ? number_format((float) $item['nilai_uas'], 2, ',', '.')
                    : '-',
                $item['nilai_tugas'] > 0
                    ? number_format((float) $item['nilai_tugas'], 2, ',', '.')
                    : '-',
                $item['nilai_praktik'] > 0
                    ? number_format((float) $item['nilai_praktik'], 2, ',', '.')
                    : '-',
                number_format((float) ($item['nilai_rata'] ?? 0), 1, ',', '.'),
                $status,
            ];
        }
        return $rows;
    }

    /**
     * Format data SPP untuk Excel
     *
     * @param array $data Hasil dari LaporanModel::getSppReport()
     *
     * @return array
     */
    public static function formatSppRows(array $data): array
    {
        $rows = [];
        foreach ($data as $idx => $item) {
            $bulanTahun = self::formatDate($item['bulan'] ?? null, 'm/Y');
            $nominal = 'Rp ' . number_format((int) ($item['jumlah'] ?? 0), 0, ',', '.');
            $tglBayar = self::formatDate($item['tgl_bayar'] ?? null, 'd/m/Y');
            $rows[] = [
                $idx + 1,
                $item['nis'] ?? '',
                $item['nama_lengkap'] ?? '',
                $item['nama_kelas'] ?? '',
                $bulanTahun,
                $nominal,
                ucfirst($item['status'] ?? ''),
                $tglBayar,
                $item['no_kwitansi'] ?? '-',
            ];
        }
        return $rows;
    }

    // ═════════════════════════════════════════════════════════════════════════
    // PRIVATE HELPER
    // ═════════════════════════════════════════════════════════════════════════

    /**
     * Sanitize filename untuk keamanan
     *
     * @param string $filename
     *
     * @return string
     */
    /**
     * Format tanggal aman untuk export.
     *
     * Fungsi date_create() mengembalikan false untuk input kosong/invalid — akses
     * ->format() langsung pada false adalah fatal error. Helper ini aman:
     * '-' untuk kosong, tanggal terformat jika valid, nilai asli jika
     * tidak dapat diparse (data tidak hilang).
     *
     * @param string|null $value Tanggal mentah dari DB (boleh null/kosong)
     * @param string      $format Format keluaran (mis. 'd/m/Y')
     *
     * @return string
     */
    private static function formatDate(?string $value, string $format): string
    {
        if ($value === null || trim($value) === '') {
            return '-';
        }

        $date = date_create($value);

        return $date instanceof DateTimeInterface ? $date->format($format) : $value;
    }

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

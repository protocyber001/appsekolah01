<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * LocationHelper — Manajemen Data Wilayah (Provinsi, Kabupaten, Kecamatan, Desa)
 * ═══════════════════════════════════════════════════════════════════════════
 * Load data dari CSV di folder .archive
 * Cache di memory untuk performa
 * ═══════════════════════════════════════════════════════════════════════════
 */
class LocationHelper
{
    private static ?array $provinsi = null;
    private static ?array $kabupaten = null;
    private static ?array $kecamatan = null;
    private static ?array $desa = null;

    private static string $archivePath = '';

    /**
     * Initialize: set path ke folder .archive
     */
    public static function init(): void
    {
        if (empty(self::$archivePath)) {
            self::$archivePath = dirname(
                __DIR__,
                2,
            ) . DIRECTORY_SEPARATOR . '.archive' . DIRECTORY_SEPARATOR;
        }
    }

    /**
     * Load CSV data dengan caching
     */
    private static function loadData(string $type): array
    {
        self::init();

        $property = $type;

        // Return jika sudah di-cache
        if (self::$$property !== null) {
            return self::$$property;
        }

        $filePath = self::$archivePath . $type . '.csv';

        if (!file_exists($filePath)) {
            return [];
        }

        $data = [];
        $handle = fopen($filePath, 'r');

        if ($handle === false) {
            return [];
        }

        // Skip header
        fgetcsv($handle);

        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) >= 3) {
                $data[] = [
                    'code' => trim($row[0]),
                    'parent_code' => trim($row[1]),
                    'name' => trim($row[2]),
                ];
            }
        }

        fclose($handle);

        self::$$property = $data;
        return $data;
    }

    /**
     * Get all provinsi
     */
    public static function getProvinsi(): array
    {
        $data = self::loadData('provinsi');
        return array_filter($data, fn ($item) => $item['parent_code'] === '0');
    }

    /**
     * Get kabupaten by provinsi code
     */
    public static function getKabupaten(string $provinsiCode): array
    {
        $data = self::loadData('kabupaten');
        return array_filter($data, fn ($item) => $item['parent_code'] === $provinsiCode);
    }

    /**
     * Get kecamatan by kabupaten code
     */
    public static function getKecamatan(string $kabupatenCode): array
    {
        $data = self::loadData('kecamatan');
        return array_filter($data, fn ($item) => $item['parent_code'] === $kabupatenCode);
    }

    /**
     * Get desa by kecamatan code
     */
    public static function getDesa(string $kecamatanCode): array
    {
        $data = self::loadData('desa');
        return array_filter($data, fn ($item) => $item['parent_code'] === $kecamatanCode);
    }

    /**
     * Search any location by name (partial match, case-insensitive)
     */
    public static function search(string $query, ?string $type = null): array
    {
        $query = strtoupper(trim($query));
        $results = [];

        if ($type === null || $type === 'provinsi') {
            $provinsi = self::loadData('provinsi');
            foreach ($provinsi as $item) {
                if (strpos(strtoupper($item['name']), $query) !== false) {
                    $results[] = array_merge($item, ['level' => 'provinsi']);
                }
            }
        }

        if ($type === null || $type === 'kabupaten') {
            $kabupaten = self::loadData('kabupaten');
            foreach ($kabupaten as $item) {
                if (strpos(strtoupper($item['name']), $query) !== false) {
                    $results[] = array_merge($item, ['level' => 'kabupaten']);
                }
            }
        }

        if ($type === null || $type === 'kecamatan') {
            $kecamatan = self::loadData('kecamatan');
            foreach ($kecamatan as $item) {
                if (strpos(strtoupper($item['name']), $query) !== false) {
                    $results[] = array_merge($item, ['level' => 'kecamatan']);
                }
            }
        }

        if ($type === null || $type === 'desa') {
            $desa = self::loadData('desa');
            foreach ($desa as $item) {
                if (strpos(strtoupper($item['name']), $query) !== false) {
                    $results[] = array_merge($item, ['level' => 'desa']);
                }
            }
        }

        return $results;
    }

    /**
     * Get nama lokasi dari code
     */
    public static function getNameByCode(string $code): ?string
    {
        $allData = [
            ...self::loadData('provinsi'),
            ...self::loadData('kabupaten'),
            ...self::loadData('kecamatan'),
            ...self::loadData('desa'),
        ];

        foreach ($allData as $item) {
            if ($item['code'] === $code) {
                return $item['name'];
            }
        }

        return null;
    }

    /**
     * Get full hierarchy dari code (provinsi > kabupaten > kecamatan > desa)
     */
    public static function getHierarchy(string $code): array
    {
        $hierarchy = [];
        $currentCode = $code;
        $maxDepth = 4; // Cegah infinite loop
        $depth = 0;

        while (!empty($currentCode) && $depth < $maxDepth) {
            // Search semua data untuk find item dengan code ini
            $allData = [
                ...self::loadData('provinsi'),
                ...self::loadData('kabupaten'),
                ...self::loadData('kecamatan'),
                ...self::loadData('desa'),
            ];

            $found = false;
            foreach ($allData as $item) {
                if ($item['code'] === $currentCode) {
                    array_unshift($hierarchy, $item);
                    $currentCode = $item['parent_code'] === '0' ? '' : $item['parent_code'];
                    $found = true;
                    break;
                }
            }

            if (!$found) {
                break;
            }

            $depth++;
        }

        return $hierarchy;
    }
}

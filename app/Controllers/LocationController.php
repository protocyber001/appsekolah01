<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * LocationController — API untuk Wilayah (Provinces, Districts, etc.)
 * ═══════════════════════════════════════════════════════════════════════════
 * Ini adalah API endpoint yang serve location data untuk autosuggest
 * ═══════════════════════════════════════════════════════════════════════════
 */
class LocationController extends Controller
{
    public function __construct()
    {
        // No model dependency
    }

    /**
     * Get semua provinsi
     * Route: GET /api/locations/provinsi
     * Response: { "success": true, "data": [...] }
     */
    public function provinsi(): void
    {
        $data = LocationHelper::getProvinsi();

        // Urutkan by name
        usort($data, fn ($a, $b) => strcmp($a['name'], $b['name']));

        Response::json([
            'success' => true,
            'data' => $data,
        ]);
    }

    /**
     * Get kabupaten by provinsi code
     * Route: GET /api/locations/kabupaten/{provinsi_code}
     * Response: { "success": true, "data": [...] }
     */
    public function kabupaten(string $provinsiCode): void
    {
        $provinsiCode = trim($provinsiCode);

        if (empty($provinsiCode)) {
            Response::json([
                'success' => false,
                'message' => 'Provinsi code diperlukan',
            ], 400);
            return;
        }

        $data = LocationHelper::getKabupaten($provinsiCode);

        // Urutkan by name
        usort($data, fn ($a, $b) => strcmp($a['name'], $b['name']));

        Response::json([
            'success' => true,
            'data' => $data,
        ]);
    }

    /**
     * Get kecamatan by kabupaten code
     * Route: GET /api/locations/kecamatan/{kabupaten_code}
     * Response: { "success": true, "data": [...] }
     */
    public function kecamatan(string $kabupatenCode): void
    {
        $kabupatenCode = trim($kabupatenCode);

        if (empty($kabupatenCode)) {
            Response::json([
                'success' => false,
                'message' => 'Kabupaten code diperlukan',
            ], 400);
            return;
        }

        $data = LocationHelper::getKecamatan($kabupatenCode);

        // Urutkan by name
        usort($data, fn ($a, $b) => strcmp($a['name'], $b['name']));

        Response::json([
            'success' => true,
            'data' => $data,
        ]);
    }

    /**
     * Get desa by kecamatan code
     * Route: GET /api/locations/desa/{kecamatan_code}
     * Response: { "success": true, "data": [...] }
     */
    public function desa(string $kecamatanCode): void
    {
        $kecamatanCode = trim($kecamatanCode);

        if (empty($kecamatanCode)) {
            Response::json([
                'success' => false,
                'message' => 'Kecamatan code diperlukan',
            ], 400);
            return;
        }

        $data = LocationHelper::getDesa($kecamatanCode);

        // Urutkan by name
        usort($data, fn ($a, $b) => strcmp($a['name'], $b['name']));

        Response::json([
            'success' => true,
            'data' => $data,
        ]);
    }

    /**
     * Search location by query (auto search semua level)
     * Route: GET /api/locations/search?q=query&type=provinsi|kabupaten|kecamatan|desa|null
     * Response: { "success": true, "data": [...], "total": N }
     */
    public function search(): void
    {
        $query = trim($this->getQuery('q', ''));
        $type = trim($this->getQuery('type', null));

        if (empty($query) || strlen($query) < 2) {
            Response::json([
                'success' => false,
                'message' => 'Query minimal 2 karakter',
                'data' => [],
            ], 400);
            return;
        }

        $results = LocationHelper::search($query, $type);

        // Limit results ke 50
        $results = array_slice($results, 0, 50);

        Response::json([
            'success' => true,
            'data' => $results,
            'total' => count($results),
        ]);
    }

    /**
     * Geocode alamat via proxy server (hindari CORS dari browser)
     * Route: GET /api/locations/geocode?q=alamat
     * Response: { "success": true, "data": { "lat": "...", "lon": "...", "display_name": "..." } }
     */
    public function geocode(): void
    {
        $query = trim((string) $this->getQuery('q', ''));

        if ($query === '' || mb_strlen($query) < 3) {
            Response::json([
                'success' => false,
                'message' => 'Query minimal 3 karakter',
            ], 400);
            return;
        }

        $url = 'https://nominatim.openstreetmap.org/search?'
             . http_build_query([
                 'q' => $query,
                 'format' => 'json',
                 'limit' => 1,
                 'countrycodes' => 'id',
             ]);

        $responseBody = false;
        $statusCode = 0;

        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_TIMEOUT => 10,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_ENCODING => '',
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_SSL_VERIFYHOST => false,
                CURLOPT_HTTPHEADER => [
                    'Accept: application/json',
                    'Accept-Language: id',
                    'User-Agent: app-manajemen-sekolah/1.0 (admin geocode proxy)',
                ],
            ]);
            $responseBody = curl_exec($ch);
            $statusCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
        } else {
            $context = stream_context_create([
                'http' => [
                    'method' => 'GET',
                    'timeout' => 10,
                    'header' => "Accept: application/json\r\n"
                              . "Accept-Language: id\r\n"
                              . "User-Agent: app-manajemen-sekolah/1.0 (admin geocode proxy)\r\n",
                ],
            ]);
            $responseBody = @file_get_contents($url, false, $context);
            $statusCode = $responseBody === false ? 0 : 200;
        }

        if ($responseBody === false || $statusCode >= 400 || $statusCode === 0) {
            $message = ($statusCode === 429)
                ? 'Layanan geocode sedang sibuk (rate limit). Coba lagi beberapa saat.'
                : 'Gagal menghubungi layanan geocode.';

            Response::json([
                'success' => false,
                'message' => $message,
            ]);
            return;
        }

        $decoded = json_decode((string) $responseBody, true);
        if (!is_array($decoded) || empty($decoded)) {
            Response::json([
                'success' => false,
                'message' => 'Lokasi tidak ditemukan',
            ]);
            return;
        }

        $first = $decoded[0] ?? null;
        if (!is_array($first) || !isset($first['lat'], $first['lon'])) {
            Response::json([
                'success' => false,
                'message' => 'Respons geocode tidak valid',
            ]);
            return;
        }

        Response::json([
            'success' => true,
            'data' => [
                'lat' => (string) $first['lat'],
                'lon' => (string) $first['lon'],
                'display_name' => (string) ($first['display_name'] ?? ''),
            ],
        ]);
    }

    /**
     * Get hierarchy dari lokasi (untuk show full path)
     * Route: GET /api/locations/hierarchy/{code}
     * Response: { "success": true, "data": [provinsi, kabupaten, kecamatan, desa] }
     */
    public function hierarchy(string $code): void
    {
        $code = trim($code);

        if (empty($code)) {
            Response::json([
                'success' => false,
                'message' => 'Code diperlukan',
            ], 400);
            return;
        }

        $hierarchy = LocationHelper::getHierarchy($code);

        Response::json([
            'success' => true,
            'data' => $hierarchy,
        ]);
    }

    /**
     * Cek apakah code valid dan return nama lengkap
     * Route: GET /api/locations/verify/{code}
     */
    public function verify(string $code): void
    {
        $code = trim($code);

        if (empty($code)) {
            Response::json([
                'success' => false,
                'message' => 'Code diperlukan',
            ], 400);
            return;
        }

        $name = LocationHelper::getNameByCode($code);

        if ($name === null) {
            Response::json([
                'success' => false,
                'message' => 'Code tidak ditemukan',
            ], 404);
            return;
        }

        Response::json([
            'success' => true,
            'data' => [
                'code' => $code,
                'name' => $name,
            ],
        ]);
    }
}

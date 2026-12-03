<?php

/**
 * DIAGNOSTIK SEMENTARA (batch 5) — hapus setelah dipakai.
 * assertType dievaluasi phpstan saat analisis; mismatch dilaporkan sebagai error.
 */

use PHPStan\Testing\assertType;

class TmpDiagController extends Controller
{
    public function probe(): void
    {
        assertType('bool', $this->isAjaxRequest());
        assertType('bool', function_exists('getallheaders'));
        $headers = function_exists('getallheaders') ? (array) getallheaders() : [];
        assertType('array<string, mixed>', $headers);
        $requestedWith = (string) ($headers['x-requested-with'] ?? '');
        assertType('string', $requestedWith);
        assertType('bool', strtolower(trim($requestedWith)) === 'xmlhttprequest');
    }

    public function probeCatch(): void
    {
        try {
            throw new Exception('probe');
        } catch (Exception $e) {
            assertType('bool', $this->isAjaxRequest());
            error_log('probe: ' . $e->getMessage());
            assertType('bool', $this->isAjaxRequest());
        }
    }
}

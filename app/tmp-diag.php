<?php

/**
 * DIAGNOSTIK SEMENTARA (batch 5) — hapus setelah dipakai.
 * Memanggil method palsu pada hasil isAjaxRequest() agar pesan error phpstan
 * membocorkan tipe hasil inferensinya.
 */

class TmpDiagController extends Controller
{
    public function probe(): void
    {
        $r = $this->isAjaxRequest();
        $r->nope();
    }

    public function probeCatch(): void
    {
        try {
            throw new Exception('probe');
        } catch (Exception $e) {
            error_log('probe: ' . $e->getMessage());
            $r2 = $this->isAjaxRequest();
            $r2->nope();
        }
    }
}

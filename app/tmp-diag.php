<?php

/**
 * DIAGNOSTIK SEMENTARA (batch 5) — hapus setelah dipakai.
 * Biseksui pola "If condition is always false" di catch block.
 */

class TmpDiagController extends Controller
{
    // A: catch + if + Response::error saja
    public function probeA(): void
    {
        try {
            throw new Exception('probe');
        } catch (Exception $e) {
            if ($this->isAjaxRequest()) {
                Response::error('x');
            }
        }
    }

    // B: catch + if + echo (body biasa)
    public function probeB(): void
    {
        try {
            throw new Exception('probe');
        } catch (Exception $e) {
            if ($this->isAjaxRequest()) {
                echo 'x';
            }
        }
    }

    // C: catch + if kosong
    public function probeC(): void
    {
        try {
            throw new Exception('probe');
        } catch (Exception $e) {
            if ($this->isAjaxRequest()) {
            }
        }
    }

    // D: TANPA catch — if + Response::error
    public function probeD(): void
    {
        if ($this->isAjaxRequest()) {
            Response::error('x');
        }
    }

    // E: replika persis pola asli (error_log + if + Response::error + session + redirect)
    public function probeE(): void
    {
        try {
            throw new Exception('probe');
        } catch (Exception $e) {
            error_log('probe: ' . $e->getMessage());
            if ($this->isAjaxRequest()) {
                Response::error('x');
            }
            $_SESSION['flash_error'] = 'y';
            $this->redirect('/x');
        }
    }

    // F: catch + error_log lalu if tanpa Response::error (pakai echo)
    public function probeF(): void
    {
        try {
            throw new Exception('probe');
        } catch (Exception $e) {
            error_log('probe: ' . $e->getMessage());
            if ($this->isAjaxRequest()) {
                echo 'x';
            }
            $_SESSION['flash_error'] = 'y';
        }
    }
}

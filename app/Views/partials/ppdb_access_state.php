<?php

/**
 * Partial: PPDB Access State
 * Path: app/Views/partials/ppdb_access_state.php
 *
 * Menyediakan state akses PPDB yang reusable untuk view/partial lain.
 *
 * Optional input vars (bila sudah dihitung sebelumnya oleh pemanggil):
 * - $_ppdbAccessIsPanitia: bool
 *
 * Output vars:
 * - $_ppdbAccessRole: string
 * - $_ppdbAccessPpdbRole: string
 * - $_ppdbAccessIsPanitia: bool
 * - $_ppdbAccessIsGuruNonPanitia: bool
 * - $_ppdbAccessLockTitle: string
 * - $_ppdbAccessInfoText: string
 */
$_ppdbAccessRole = (string) ($_SESSION['user']['role'] ?? '');
$_ppdbAccessPpdbRole = (string) ($_SESSION['user']['ppdb_role'] ?? '');

if (!isset($_ppdbAccessIsPanitia)) {
    $_ppdbAccessIsPanitia = (
        $_ppdbAccessRole === 'admin'
        || $_ppdbAccessRole === 'panitia_ppdb'
        || $_ppdbAccessPpdbRole === 'panitia_ppdb'
    );
}

$_ppdbAccessIsPanitia = (bool) $_ppdbAccessIsPanitia;
$_ppdbAccessIsGuruNonPanitia = $_ppdbAccessRole === 'guru' && !$_ppdbAccessIsPanitia;
$_ppdbAccessLockTitle = 'Akses menu ini khusus Admin/Panitia PPDB.';
$_ppdbAccessInfoText = 'Akses PPDB penuh hanya untuk guru panitia.';

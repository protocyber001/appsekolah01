<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * Layout Header — HTML Head + Navigation
 * ═══════════════════════════════════════════════════════════════════════════
 * Di-include di semua halaman via Controller->view()
 * Menyediakan meta tags, CSS, dan sidebar navigation
 * ═══════════════════════════════════════════════════════════════════════════
 */

// Set default title jika belum ada
$pageTitle = $title ?? APP_NAME;
$user = $_SESSION['user'] ?? null;
$isLoggedIn = isset($_SESSION['user_id']);
$isImpersonating = isset($_SESSION['original_user']) && isset($_SESSION['user']);

// Deteksi base URL berdasarkan request origin (support LAN IP access)
// Format: https://host:port atau https://host
$scheme = $_SERVER['REQUEST_SCHEME'] ?? 'https';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost:8903';
$dynamicBaseUrl = "{$scheme}://{$host}";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    
    <!-- Meta untuk JavaScript -->
    <meta name="base-url" content="<?= htmlspecialchars($dynamicBaseUrl, ENT_QUOTES, 'UTF-8'); ?>">
    <meta name="csrf-token" content="<?= $_SESSION['csrf_token'] ?? ''; ?>">
    <meta name="user" content="<?= htmlspecialchars(json_encode($user), ENT_QUOTES, 'UTF-8'); ?>">
    <meta name="user-role" content="<?= htmlspecialchars($user['role'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
    <meta name="session-expired-url" content="<?= ($user['role'] ?? '') === 'calon_siswa' ? '/ppdb/logout' : '/login'; ?>">
    
    <!-- PWA -->
    <meta name="theme-color" content="#007bff">
    <link rel="manifest" href="/manifest.json">
    
    <!-- Title -->
    <title><?= htmlspecialchars($pageTitle); ?> — <?= htmlspecialchars($siteSettings['nama_sekolah'] ?? APP_NAME, ENT_QUOTES); ?></title>
    
    <!-- CSS: Bootstrap (Local + CDN Fallback) -->
    <link href="<?= asset('vendor/bootstrap/css/bootstrap.min.css'); ?>" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" 
          onerror="console.warn('⚠️ Bootstrap CDN fallback failed - check for offline mode')">
    
    <!-- Font Awesome 6 Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"
          onerror="console.warn('⚠️ Font Awesome CDN fallback failed - check for offline mode')">
    
    <link rel="stylesheet" href="<?= asset('css/app.css'); ?>">
    <link rel="stylesheet" href="<?= asset('css/components.css'); ?>">
    
    <!-- Favicon -->
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="alternate icon" href="/favicon.ico" type="image/x-icon">
</head>
<body class="<?= $isImpersonating ? 'is-impersonating' : ''; ?>">
    <?php if ($isImpersonating) : ?>
        <div class="impersonation-banner">
            <div class="container-fluid">
                <i class="fas fa-user-secret"></i>
                Anda sedang login sebagai <strong><?= htmlspecialchars($_SESSION['user']['nama']); ?></strong> (Peran: <?= htmlspecialchars(ucfirst($_SESSION['user']['role'])); ?>).
                <a href="/admin/return" class="btn btn-sm btn-light ms-3">
                    <i class="fas fa-sign-out-alt"></i> Kembali ke Akun Admin
                </a>
            </div>
        </div>
    <?php endif; ?>

    <div id="wrapper">
        <?php if ($isLoggedIn) : ?>
            <!-- Mobile Toggle Button - FIXED position outside sidebar so it's always visible -->
            <button class="sidebar-toggle" id="sidebarToggle" aria-label="Toggle Sidebar">
                <span></span>
                <span></span>
                <span></span>
            </button>
            
            <?php require_once __DIR__ . '/sidebar.php'; ?>
        <?php endif; ?>
        
        <main id="content" class="<?= $isLoggedIn ? 'with-sidebar' : 'full-width'; ?>">
            <!-- Flash Messages -->
            <?php if (isset($_SESSION['flash_success'])) : ?>
                <div class="alert alert-success">
                    <?= htmlspecialchars($_SESSION['flash_success']); ?>
                    <?php unset($_SESSION['flash_success']); ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['flash_error'])) : ?>
                <div class="alert alert-error">
                    <?= htmlspecialchars($_SESSION['flash_error']); ?>
                    <?php unset($_SESSION['flash_error']); ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['flash_warning'])) : ?>
                <div class="alert alert-warning">
                    <?= htmlspecialchars($_SESSION['flash_warning']); ?>
                    <?php unset($_SESSION['flash_warning']); ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['flash_info'])) : ?>
                <div class="alert alert-info">
                    <?= htmlspecialchars($_SESSION['flash_info']); ?>
                    <?php unset($_SESSION['flash_info']); ?>
                </div>
            <?php endif; ?>

            <!-- Breadcrumb Navigation -->
            <?php if (!empty($breadcrumbs)) : ?>
                <?php include APP_PATH . '/Views/partials/breadcrumb.php'; ?>
            <?php endif; ?>

            <!-- Page Content akan di-render di sini -->

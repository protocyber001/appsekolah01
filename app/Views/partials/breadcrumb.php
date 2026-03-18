<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * Breadcrumb Navigation Component
 * ═══════════════════════════════════════════════════════════════════════════
 * Menampilkan breadcrumb trail (E-Learning > Materi > Detail > Edit, dll)
 *
 * Usage di view:
 * $breadcrumbs = [
 *     ['label' => 'E-Learning', 'url' => url('/e-learning')],
 *     ['label' => 'Materi', 'url' => null],  // null = tidak ada link (current page)
 * ];
 * include APP_PATH . '/Views/partials/breadcrumb.php';
 * ═══════════════════════════════════════════════════════════════════════════
*/

// Siapkan breadcrumbs dengan default
$breadcrumbs = $breadcrumbs ?? [];

// Jika ada breadcrumbs, render
if (!empty($breadcrumbs)) :
    ?>
<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb" style="font-size: 0.95rem; background-color: #f8f9fa; border-radius: 0.375rem;">
        <!-- Home link -->
        <li class="breadcrumb-item">
            <a href="<?= url('/dashboard') ?>" class="text-decoration-none">
                <i class="fas fa-home"></i> Dashboard
            </a>
        </li>

        <!-- Dynamic breadcrumbs -->
        <?php foreach ($breadcrumbs as $index => $crumb) :
            ?>
            <li class="breadcrumb-item <?= $crumb['url'] === null ? 'active' : '' ?>">
                <?php if ($crumb['url'] !== null) :
                    ?>
                    <a href="<?= htmlspecialchars($crumb['url']) ?>" class="text-decoration-none">
                        <?= htmlspecialchars($crumb['label']) ?>
                    </a>
                    <?php
                else :
                    ?>
                    <span><?= htmlspecialchars($crumb['label']) ?></span>
                    <?php
                endif; ?>
            </li>
            <?php
        endforeach; ?>
    </ol>
</nav>
    <?php
endif; ?>

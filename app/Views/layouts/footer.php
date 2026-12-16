<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * Layout Footer — JavaScript & Closing Tags
 * ═══════════════════════════════════════════════════════════════════════════
 * Di-include di akhir semua halaman via Controller->view()
 * Load global JS dan module JS yang spesifik untuk halaman
 * ═══════════════════════════════════════════════════════════════════════════
 */
?>
        </main>
    </div>
    
    <?php if ($isLoggedIn) : ?>
    <footer class="app-footer">
        <div class="container">
            <p>&copy; <?= date('Y'); ?> <?= htmlspecialchars($siteSettings['nama_sekolah'] ?? APP_NAME, ENT_QUOTES); ?>. All rights reserved.</p>
            <p class="footer-meta">
                <span>Version 1.0.0</span> | 
                <span>PHP <?= PHP_VERSION; ?></span>
            </p>
        </div>
    </footer>
    <?php endif; ?>
    
    <!-- Bootstrap JS: CDN (untuk tabs, modals, dropdowns, tooltips) -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Global JavaScript (URUTAN PENTING - dimuat di SEMUA halaman) -->
    <script src="<?= asset('js/global/app.js'); ?>"></script>
    <script src="<?= asset('js/global/api.js'); ?>"></script>
    <script src="<?= asset('js/global/ui.js'); ?>"></script>
    <script src="<?= asset('js/global/utils.js'); ?>"></script>
    <script src="<?= asset('js/global/notifications.js'); ?>"></script>
    <script src="<?= asset('js/global/zoom.js'); ?>"></script>
    
    <!-- Module JavaScript (dimuat HANYA jika Controller set $scripts) -->
    <?php if (!empty($scripts)) : ?>
        <?php foreach ($scripts as $module) : ?>
            <script src="<?= asset('js/modules/' . htmlspecialchars($module, ENT_QUOTES, 'UTF-8') . '.js'); ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>

    <!-- Extra Scripts (CDN libs per-halaman, di-set via $extraScripts di view atau controller) -->
    <?php if (!empty($extraScripts)) : ?>
        <?php foreach ($extraScripts as $src) : ?>
            <script src="<?= htmlspecialchars($src, ENT_QUOTES); ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
    
    <!-- Module Initialization -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize loaded modules
            if (typeof ForumModule !== 'undefined' && ForumModule.init) {
                ForumModule.init();
            }
            if (typeof ChatModule !== 'undefined' && ChatModule.init) {
                ChatModule.init();
            }
            if (typeof SiswaModule !== 'undefined' && SiswaModule.init) {
                SiswaModule.init();
            }
            if (typeof NotificationSystem !== 'undefined' && NotificationSystem.init) {
                NotificationSystem.init();
            }
            if (typeof GoogleClassroomModule !== 'undefined' && GoogleClassroomModule.init) {
                GoogleClassroomModule.init();
            }
            if (typeof InventarisModule !== 'undefined' && InventarisModule.init) {
                InventarisModule.init();
            }
            if (typeof PemeliharaanModule !== 'undefined' && PemeliharaanModule.init) {
                PemeliharaanModule.init();
            }
        });
    </script>
</body>
</html>

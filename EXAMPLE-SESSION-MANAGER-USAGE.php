<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * Example: Using SessionManager in Controller & View
 * ═══════════════════════════════════════════════════════════════════════════
 * 
 * Contoh bagaimana menggunakan SessionManager di controller dan view
 * untuk menampilkan informasi session dan device.
 * 
 * ═══════════════════════════════════════════════════════════════════════════
 */

// ═══════════════════════════════════════════════════════════════════════════
// EXAMPLE 1: In Controller
// ═══════════════════════════════════════════════════════════════════════════

class DashboardController extends Controller
{
    public function show(): void
    {
        // Get session info
        $sessionInfo = SessionManager::getSessionInfo();
        $deviceType = SessionManager::getDeviceType();
        $isSmartphone = SessionManager::isSmartphone();
        $timeoutFormatted = SessionManager::getSessionTimeoutFormatted();
        $timeRemaining = SessionManager::getSessionTimeRemainingFormatted();

        // Pass ke view
        $this->view('dashboard', [
            'title' => 'Dashboard',
            'sessionInfo' => $sessionInfo,
            'deviceType' => $deviceType,
            'isSmartphone' => $isSmartphone,
            'timeoutFormatted' => $timeoutFormatted,
            'timeRemaining' => $timeRemaining,
        ], ['dashboard']);
    }
}

// ═══════════════════════════════════════════════════════════════════════════
// EXAMPLE 2: In View (dashboard.php)
// ═══════════════════════════════════════════════════════════════════════════

?>
<div class="container mt-4">
    <div class="row">
        <!-- Session Info Card -->
        <div class="col-md-6">
            <div class="card">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0">📱 Device & Session Info</h5>
                </div>
                <div class="card-body">
                    <dl class="row">
                        <dt class="col-sm-5">Device Type:</dt>
                        <dd class="col-sm-7">
                            <?= $isSmartphone ? '📱 Smartphone' : '💻 ' . ucfirst($deviceType) ?>
                        </dd>

                        <dt class="col-sm-5">Session Timeout:</dt>
                        <dd class="col-sm-7">
                            <strong><?= htmlspecialchars($timeoutFormatted) ?></strong>
                        </dd>

                        <dt class="col-sm-5">Time Remaining:</dt>
                        <dd class="col-sm-7">
                            <span class="badge badge-success">
                                <?= htmlspecialchars($timeRemaining) ?>
                            </span>
                        </dd>

                        <dt class="col-sm-5">Expires At:</dt>
                        <dd class="col-sm-7">
                            <?= htmlspecialchars($sessionInfo['session_expiry'] ?? '-') ?>
                        </dd>

                        <dt class="col-sm-5">OS:</dt>
                        <dd class="col-sm-7">
                            <?= htmlspecialchars($sessionInfo['device_info']['os'] ?? 'Unknown') ?>
                        </dd>

                        <dt class="col-sm-5">Browser:</dt>
                        <dd class="col-sm-7">
                            <?= htmlspecialchars($sessionInfo['device_info']['browser'] ?? 'Unknown') ?>
                        </dd>
                    </dl>

                    <!-- Alert jika session hampir expire -->
                    <?php if ($sessionInfo['session_time_remaining'] < 600): ?>
                        <div class="alert alert-warning mt-3">
                            ⚠️ Session Anda akan berakhir dalam
                            <strong><?= htmlspecialchars($timeRemaining) ?></strong>.
                            Terima kasih telah menggunakan aplikasi!
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Session Timeline -->
        <div class="col-md-6">
            <div class="card">
                <div class="card-header bg-secondary text-white">
                    <h5 class="mb-0">⏱️ Session Timeline</h5>
                </div>
                <div class="card-body">
                    <div class="timeline">
                        <div class="timeline-item">
                            <div class="timeline-marker bg-success"></div>
                            <div class="timeline-content">
                                <h6>Login Time</h6>
                                <p class="text-muted text-sm">
                                    <?= date('H:i:s', $_SESSION['last_activity'] ?? time()) ?>
                                </p>
                            </div>
                        </div>

                        <div class="timeline-item">
                            <div class="timeline-marker bg-info"></div>
                            <div class="timeline-content">
                                <h6>Session Duration</h6>
                                <p class="text-muted text-sm">
                                    <?= htmlspecialchars($timeoutFormatted) ?>
                                </p>
                            </div>
                        </div>

                        <div class="timeline-item">
                            <div class="timeline-marker bg-warning"></div>
                            <div class="timeline-content">
                                <h6>Expiry Time</h6>
                                <p class="text-muted text-sm">
                                    <?= htmlspecialchars($sessionInfo['session_expiry'] ?? '-') ?>
                                </p>
                            </div>
                        </div>

                        <div class="timeline-item">
                            <div class="timeline-marker bg-danger"></div>
                            <div class="timeline-content">
                                <h6>Time Remaining</h6>
                                <p class="text-muted text-sm">
                                    <strong class="badge badge-danger">
                                        <?= htmlspecialchars($timeRemaining) ?>
                                    </strong>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Device Details (Dev Info) -->
    <div class="row mt-4">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header bg-dark text-white">
                    <h5 class="mb-0">🔧 Device Details (Dev Info)</h5>
                </div>
                <div class="card-body">
                    <pre><code><?= htmlspecialchars(json_encode($sessionInfo, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), ENT_QUOTES) ?></code></pre>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.timeline {
    position: relative;
    max-width: 100%;
}

.timeline-item {
    padding: 20px 0 20px 40px;
    position: relative;
    border-left: 2px solid #ddd;
}

.timeline-item:first-child {
    padding-top: 0;
}

.timeline-item:last-child {
    border-left: none;
}

.timeline-marker {
    content: '';
    position: absolute;
    left: -10px;
    top: 0;
    width: 16px;
    height: 16px;
    border-radius: 50%;
    border: 3px solid white;
}

.timeline-content h6 {
    margin: 0 0 5px 0;
    font-weight: 600;
}

.timeline-content p {
    margin: 0;
    color: #666;
}
</style>

<?php

// ═══════════════════════════════════════════════════════════════════════════
// EXAMPLE 3: Using SessionManager in JavaScript (for real-time updates)
// ═══════════════════════════════════════════════════════════════════════════

// Di View atau JavaScript modul:
?>

<script>
// Option 1: Pass session data via data attributes
const sessionData = {
    deviceType: <?= json_encode(SessionManager::getDeviceType()) ?>,
    isSmartphone: <?= json_encode(SessionManager::isSmartphone()) ?>,
    sessionTimeout: <?= SessionManager::getSessionTimeout() ?>,
    sessionTimeRemaining: <?= SessionManager::getSessionTimeRemaining() ?>,
};

console.log('Session Info:', sessionData);

// Option 2: Update session time remaining every second
setInterval(() => {
    const remaining = sessionData.sessionTimeRemaining - 1;
    const hours = Math.floor(remaining / 3600);
    const minutes = Math.floor((remaining % 3600) / 60);
    const seconds = remaining % 60;

    const formattedTime = 
        hours > 0 ? `${hours}h ${minutes}m` : `${minutes}m ${seconds}s`;

    document.getElementById('sessionTimeRemaining').textContent = formattedTime;
    
    // Update badge color based on remaining time
    const badge = document.getElementById('sessionBadge');
    if (remaining < 300) { // 5 minutes
        badge.className = 'badge badge-danger';
    } else if (remaining < 600) { // 10 minutes
        badge.className = 'badge badge-warning';
    }

    sessionData.sessionTimeRemaining = remaining;
}, 1000);
</script>

<?php

// ═══════════════════════════════════════════════════════════════════════════
// EXAMPLE 4: Using SessionManager for API Response
// ═══════════════════════════════════════════════════════════════════════════

class ApiController extends Controller
{
    public function getSessionStatus(): void
    {
        $sessionInfo = SessionManager::getSessionInfo();
        
        $this->json([
            'success' => true,
            'data' => [
                'is_authenticated' => !empty($_SESSION['user']),
                'user_id' => $_SESSION['user']['id'] ?? null,
                'device_type' => $sessionInfo['device_type'],
                'is_smartphone' => $sessionInfo['is_smartphone'],
                'session_timeout' => $sessionInfo['session_timeout'],
                'session_timeout_formatted' => $sessionInfo['session_timeout_formatted'],
                'session_time_remaining' => $sessionInfo['session_time_remaining'],
                'session_time_remaining_formatted' => $sessionInfo['session_time_remaining_formatted'],
                'session_expiry' => $sessionInfo['session_expiry'],
            ]
        ]);
    }
}

// API Response Example:
// {
//   "success": true,
//   "data": {
//     "is_authenticated": true,
//     "user_id": 1,
//     "device_type": "smartphone",
//     "is_smartphone": true,
//     "session_timeout": 21600,
//     "session_timeout_formatted": "6 jam",
//     "session_time_remaining": 20000,
//     "session_time_remaining_formatted": "5 jam 33 menit",
//     "session_expiry": "2026-03-21 15:30:45"
//   }
// }

?>

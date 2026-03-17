<?php require_once ROOT_PATH . '/app/Views/layouts/header.php'; ?>

<div id="absensi-qr-app" class="container-fluid">
    
    <!-- Header -->
    <div class="page-header">
        <h1>📱 QR Check-in Absensi</h1>
        <p class="text-muted">Scan QR code siswa untuk melakukan check-in otomatis</p>
    </div>

    <!-- Scanner Area -->
    <div class="qr-scanner-container">
        <div class="scanner-box">
            <div id="qr-reader" style="width: 100%; max-width: 500px;"></div>
            <p style="margin-top: 1rem; text-align: center; color: #666;">
                <small>Arahkan kamera ke QR code siswa</small>
            </p>
        </div>

        <!-- Status Box -->
        <div id="status-container" style="display: none; margin-top: 2rem;">
            <div id="status-message" class="alert"></div>
        </div>
    </div>

    <!-- Last Check-ins -->
    <div class="recent-checkins">
        <h3 style="margin-top: 2rem; margin-bottom: 1rem;">✓ Check-in Terakhir Hari Ini</h3>
        <div id="checkins-list" style="max-height: 400px; overflow-y: auto;">
            <p style="color: #999; text-align: center;">Belum ada check-in</p>
        </div>
    </div>

</div>

<style>
    .qr-scanner-container {
        background: white;
        border-radius: 8px;
        padding: 2rem;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        text-align: center;
    }

    .scanner-box {
        display: flex;
        justify-content: center;
        align-items: center;
    }

    #qr-reader {
        border: 2px solid #007bff;
        border-radius: 8px;
        overflow: hidden;
        background: #f8f9fa;
    }

    .recent-checkins {
        background: white;
        border-radius: 8px;
        padding: 2rem;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    }

    .checkin-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 1rem;
        border-bottom: 1px solid #eee;
        animation: slideIn 0.3s ease-out;
    }

    .checkin-item:last-child {
        border-bottom: none;
    }

    @keyframes slideIn {
        from {
            opacity: 0;
            transform: translateY(-10px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .checkin-info h4 {
        margin: 0 0 0.25rem 0;
        color: #333;
    }

    .checkin-info p {
        margin: 0;
        color: #666;
        font-size: 0.9rem;
    }

    .checkin-time {
        text-align: right;
    }

    .checkin-time .time {
        font-size: 1.1rem;
        font-weight: bold;
        color: #28a745;
    }

    .checkin-time .date {
        font-size: 0.8rem;
        color: #999;
    }

    .alert {
        padding: 1rem;
        border-radius: 4px;
        text-align: center;
    }

    .alert-success {
        background-color: #d4edda;
        color: #155724;
        border: 1px solid #c3e6cb;
    }

    .alert-danger {
        background-color: #f8d7da;
        color: #721c24;
        border: 1px solid #f5c6cb;
    }

    .alert-info {
        background-color: #d1ecf1;
        color: #0c5460;
        border: 1px solid #bee5eb;
    }
</style>

<!-- html5-qrcode library -->
<script src="https://unpkg.com/html5-qrcode"></script>

<script>
const AbsensiQrModule = {
    scanner: null,
    checkins: [],
    
    init: function() {
        this.setupScanner();
        this.loadTodayCheckins();
    },

    setupScanner: function() {
        const self = this;
        
        // Initialize QR code scanner
        this.scanner = new Html5Qrcode("qr-reader");
        
        const config = {
            fps: 10,
            qrbox: { width: 250, height: 250 }
        };

        this.scanner.start(
            { facingMode: "environment" },
            config,
            (decodedText, decodedResult) => {
                self.onScanSuccess(decodedText);
            },
            (errorMessage) => {
                // Handle error silently
            }
        );
    },

    onScanSuccess: function(qrData) {
        // Validate QR format: siswa_{siswa_id}_{tanggal}
        if (!qrData.match(/^siswa_\d+_\d{4}-\d{2}-\d{2}$/)) {
            this.showStatus('QR code tidak valid untuk check-in absensi', 'danger');
            return;
        }

        // Stop scanner to prevent multiple scans
        this.scanner.pause();

        // Send to server
        this.checkIn(qrData);
    },

    checkIn: function(qrData) {
        const self = this;
        
        fetch('/api/absensi/qr-check-in', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ qr_data: qrData })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                self.showStatus(
                    `✓ ${data.data.nama} (${data.data.kelas}) - Check-in Berhasil`,
                    'success'
                );
                self.addCheckinItem(data.data);
                self.checkins.push(data.data);
                
                // Resume scanner after 2 seconds
                setTimeout(() => {
                    self.scanner.resume();
                }, 2000);
            } else {
                self.showStatus(data.message, 'danger');
                // Resume scanner
                setTimeout(() => {
                    self.scanner.resume();
                }, 2000);
            }
        })
        .catch(error => {
            self.showStatus('Error: ' + error.message, 'danger');
            self.scanner.resume();
        });
    },

    showStatus: function(message, type = 'info') {
        const container = document.getElementById('status-container');
        const messageEl = document.getElementById('status-message');
        
        messageEl.className = 'alert alert-' + type;
        messageEl.textContent = message;
        container.style.display = 'block';

        // Hide after 3 seconds
        setTimeout(() => {
            container.style.display = 'none';
        }, 3000);
    },

    addCheckinItem: function(data) {
        const list = document.getElementById('checkins-list');
        
        // Clear "no data" message
        if (list.querySelector('p')) {
            list.innerHTML = '';
        }

        const item = document.createElement('div');
        item.className = 'checkin-item';
        item.innerHTML = `
            <div class="checkin-info">
                <h4>${data.nama}</h4>
                <p>Kelas: ${data.kelas}</p>
            </div>
            <div class="checkin-time">
                <div class="time">${data.waktu}</div>
                <div class="date">${data.tanggal}</div>
            </div>
        `;
        
        list.insertBefore(item, list.firstChild);
    },

    loadTodayCheckins: function() {
        const self = this;
        // TODO: Load today's check-ins from API
        // GET /api/absensi/today-checkins
    }
};

document.addEventListener('DOMContentLoaded', function() {
    AbsensiQrModule.init();
});
</script>

<?php require_once ROOT_PATH . '/app/Views/layouts/footer.php'; ?>

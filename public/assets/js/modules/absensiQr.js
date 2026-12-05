/**
 * ═══════════════════════════════════════════════════════════════════════════
 * AbsensiQr Module — QR Check-in untuk Absensi
 * ═══════════════════════════════════════════════════════════════════════════
 * Menangani scanner QR code dan proses check-in real-time
 * Menggunakan html5-qrcode library
 */

const AbsensiQrModule = {
    scanner: null,
    checkins: [],
    isScanning: false,

    /**
     * Initialize scanner dan setup event listeners
     */
    init: function() {
        console.log('Initializing AbsensiQr Module...');
        this.setupScanner();
        this.loadTodayCheckins();
    },

    /**
     * Setup QR code scanner dengan html5-qrcode
     */
    setupScanner: function() {
        const self = this;

        // Check if camera is available
        Html5Qrcode.getCameras().then(devices => {
            if (devices && devices.length) {
                console.log('Available cameras:', devices);
                
                this.scanner = new Html5Qrcode("qr-reader");

                const config = {
                    fps: 10,
                    qrbox: { width: 250, height: 250 },
                    rememberLastUsedCamera: true,
                    showTorchButtonIfSupported: true,
                };

                // Start scanner with rear camera
                const cameraId = devices[devices.length - 1].id; // Prefer rear camera

                this.scanner.start(
                    cameraId,
                    config,
                    (decodedText, decodedResult) => {
                        self.onScanSuccess(decodedText);
                    },
                    (errorMessage) => {
                        // Silent error handling
                        console.log('Scanner error:', errorMessage);
                    }
                );

                this.isScanning = true;
            } else {
                this.showStatus('Kamera tidak ditemukan. Silahkan gunakan device dengan kamera.', 'danger');
            }
        }).catch(err => {
            this.showStatus('Error mengakses kamera: ' + err, 'danger');
        });
    },

    /**
     * Handle successful QR scan
     */
    onScanSuccess: function(qrData) {
        // Validate QR format: siswa_{siswa_id}_{tanggal}
        if (!qrData.match(/^siswa_\d+_\d{4}-\d{2}-\d{2}$/)) {
            this.showStatus('⚠️ Format QR tidak valid. Pastikan scan QR siswa.', 'warning');
            return;
        }

        // Prevent duplicate scans
        if (this.checkins.some(item => item.qr_data === qrData)) {
            this.showStatus('ℹ️ Siswa sudah check-in hari ini.', 'info');
            return;
        }

        // Pause scanner to prevent multiple scans at once
        this.scanner.pause();

        // Send to server
        this.checkIn(qrData);
    },

    /**
     * Send check-in request to server
     */
    checkIn: function(qrData) {
        const self = this;

        fetch('/api/absensi/qr-check-in', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': (App && App.CSRF_TOKEN) ||
                    document.querySelector('meta[name="csrf-token"]')?.content || '',
            },
            body: JSON.stringify({ qr_data: qrData })
        })
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                // Show success message
                self.showStatus(
                    `✓ ${data.data.nama} (${data.data.kelas}) - Check-in Berhasil!`,
                    'success'
                );

                // Add to list
                self.addCheckinItem(data.data);
                self.checkins.push({ qr_data: qrData, ...data.data });

                // Play success sound (optional)
                self.playSuccessSound();

                // Resume scanner after delay
                setTimeout(() => {
                    if (self.isScanning) {
                        self.scanner.resume();
                    }
                }, 2000);
            } else {
                // Show error message
                self.showStatus('❌ ' + data.message, 'danger');

                // Resume scanner
                setTimeout(() => {
                    if (self.isScanning) {
                        self.scanner.resume();
                    }
                }, 2000);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            self.showStatus('Error: ' + error.message, 'danger');
            if (self.isScanning) {
                self.scanner.resume();
            }
        });
    },

    /**
     * Display status message
     */
    showStatus: function(message, type = 'info') {
        const container = document.getElementById('status-container');
        const messageEl = document.getElementById('status-message');

        if (!container || !messageEl) return;

        messageEl.className = 'alert alert-' + type;
        messageEl.textContent = message;
        container.style.display = 'block';

        // Hide after 4 seconds
        setTimeout(() => {
            container.style.display = 'none';
        }, 4000);
    },

    /**
     * Add check-in item to list
     */
    addCheckinItem: function(data) {
        const list = document.getElementById('checkins-list');

        if (!list) return;

        // Clear "no data" message
        const noDataMsg = list.querySelector('p');
        if (noDataMsg && noDataMsg.textContent.includes('Belum ada')) {
            list.innerHTML = '';
        }

        // Create item element
        const item = document.createElement('div');
        item.className = 'checkin-item';
        item.innerHTML = `
            <div class="checkin-info">
                <h4>✓ ${this.escapeHtml(data.nama)}</h4>
                <p>Kelas: ${this.escapeHtml(data.kelas)}</p>
            </div>
            <div class="checkin-time">
                <div class="time">${data.waktu}</div>
                <div class="date">${data.tanggal}</div>
            </div>
        `;

        // Insert at top
        list.insertBefore(item, list.firstChild);

        // Keep only last 20 items
        while (list.children.length > 20) {
            list.removeChild(list.lastChild);
        }
    },

    /**
     * Load today's check-ins from API
     */
    loadTodayCheckins: function() {
        const self = this;
        const today = new Date().toISOString().split('T')[0];

        // TODO: Implement API endpoint to get today's check-ins
        // fetch(`/api/absensi/today-checkins?tanggal=${today}`)
    },

    /**
     * Play success sound
     */
    playSuccessSound: function() {
        // Create simple beep sound using Web Audio API
        try {
            const audioContext = new (window.AudioContext || window.webkitAudioContext)();
            const oscillator = audioContext.createOscillator();
            const gain = audioContext.createGain();

            oscillator.connect(gain);
            gain.connect(audioContext.destination);

            oscillator.frequency.value = 800;
            gain.gain.setValueAtTime(0.3, audioContext.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.1);

            oscillator.start(audioContext.currentTime);
            oscillator.stop(audioContext.currentTime + 0.1);
        } catch (e) {
            // Web Audio API not supported, silent fail
            console.log('Web Audio API not available');
        }
    },

    /**
     * Escape HTML special characters
     */
    escapeHtml: function(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    },

    /**
     * Stop scanner
     */
    stop: function() {
        if (this.scanner && this.isScanning) {
            this.scanner.stop();
            this.isScanning = false;
        }
    },

    /**
     * Resume scanner
     */
    resume: function() {
        if (this.scanner && !this.isScanning) {
            this.scanner.resume();
            this.isScanning = true;
        }
    }
};

// Auto-initialize when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    if (window.AbsensiQrModule) {
        AbsensiQrModule.init();
    }
});

// Cleanup on page unload
window.addEventListener('beforeunload', function() {
    if (window.AbsensiQrModule) {
        AbsensiQrModule.stop();
    }
});

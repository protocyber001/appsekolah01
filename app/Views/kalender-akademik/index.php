<?php

/**
 * kalender-akademik/index.php — Kalender akademik dengan FullCalendar
 * Variables: $tahunAjaranAktif, $tahunAjaranId, $daftarTahunAjaran, $events, $daftarLibur
 */
?>

<div class="container-fluid mt-4">
    <!-- Header -->
    <div class="row mb-4">
        <div class="col-md-8">
            <h3>📅 Kalender Akademik</h3>
            <p class="text-muted">Kelola jadwal kegiatan, ujian, dan hari libur</p>
        </div>
        <div class="col-md-4 text-end">
            <a href="/kalender-akademik/tambah" class="btn btn-primary">
                ➕ Event Baru
            </a>
            <a href="/kalender-akademik/libur" class="btn btn-secondary">
                🗓️ Hari Libur
            </a>
        </div>
    </div>

    <!-- Filter Tahun Ajaran -->
    <div class="row mb-3">
        <div class="col-md-3">
            <select id="tahunAjaranFilter" class="form-control" onchange="filterByTahunAjaran()">
                <?php foreach ($daftarTahunAjaran as $ta) :
                    ?>
                <option value="<?= $ta['id']; ?>" <?= $ta['id'] == $tahunAjaranId ? 'selected' : ''; ?>>
                    <?= htmlspecialchars($ta['tahun'], ENT_QUOTES); ?> 
                    (Semester <?= htmlspecialchars($ta['semester'], ENT_QUOTES); ?>)
                </option>
                    <?php
                endforeach; ?>
            </select>
        </div>
    </div>

    <!-- FullCalendar -->
    <div class="card shadow-sm">
        <div class="card-body p-0">
            <div id="calendar"></div>
        </div>
    </div>

    <!-- Info Box -->
    <div class="row mt-4">
        <div class="col-md-4">
            <div class="alert alert-info">
                <strong>📚 Ujian</strong><br>
                <small class="text-muted">Periode ujian, UAS, remedial</small>
            </div>
        </div>
        <div class="col-md-4">
            <div class="alert alert-warning">
                <strong>🎉 Kegiatan</strong><br>
                <small class="text-muted">Acara sekolah, field trip, dsb</small>
            </div>
        </div>
        <div class="col-md-4">
            <div class="alert alert-danger">
                <strong>🚫 Hari Libur</strong><br>
                <small class="text-muted">Libur nasional, lokal, cuti sekolah</small>
            </div>
        </div>
    </div>
</div>

<!-- Modal Edit Event -->
<div class="modal fade" id="eventModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="eventModalTitle">Detail Event</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="eventModalBody">
                <!-- Loaded by JS -->
            </div>
        </div>
    </div>
</div>

<!-- FullCalendar CSS & JS -->
<link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.js"></script>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const calendarEl = document.getElementById('calendar');
        const tahunAjaranId = <?= (int) $tahunAjaranId; ?>;

        const calendar = new FullCalendar.Calendar(calendarEl, {
            initialView: 'dayGridMonth',
            headerToolbar: {
                left: 'prev,next today',
                center: 'title',
                right: 'dayGridMonth,dayGridWeek,listMonth'
            },
            locale: 'id',
            events: function(info, successCallback, failureCallback) {
                fetch(`/api/kalender-akademik/events?tahun_ajaran_id=${tahunAjaranId}`, {
                    method: 'GET',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    credentials: 'include'
                })
                .then(response => {
                    if (!response.ok) {
                        return response.text().then(text => {
                            console.error('API Error Response:', text);
                            throw new Error(`API returned ${response.status}: ${text}`);
                        });
                    }
                    return response.json();
                })
                .then(data => {
                    console.log('Calendar events loaded:', data);
                    successCallback(data);
                })
                .catch(error => {
                    console.error('Failed to load calendar events:', error);
                    failureCallback(error);
                });
            },
            eventClick: function(info) {
                showEventDetail(info.event);
            },
            dateClick: function(info) {
                // Redirect ke form tambah dengan date pre-filled
                const dateStr = info.dateStr;
                window.location.href = `/kalender-akademik/tambah?date=${dateStr}`;
            },
            eventMouseEnter: function(info) {
                info.el.style.cursor = 'pointer';
            }
        });

        calendar.render();

        // Store calendar for filter function
        window.calendar = calendar;
    });

    function filterByTahunAjaran() {
        const tahunAjaranId = document.getElementById('tahunAjaranFilter').value;
        window.location.href = `/kalender-akademik?tahun_ajaran_id=${tahunAjaranId}`;
    }

    function showEventDetail(event) {
        const modal = new bootstrap.Modal(document.getElementById('eventModal'));
        const html = `
            <div class="row">
                <div class="col-md-8">
                    <h5>${event.title}</h5>
                    <p class="text-muted">
                        ${event.extendedProps.type === 'kalender' ? '📅' : '🚫'} 
                        ${formatDate(event.start)} 
                        ${event.end ? ' - ' + formatDate(event.end) : ''}
                    </p>
                    ${event.extendedProps.description ? 
                        `<p>${event.extendedProps.description}</p>` : ''}
                </div>
                <div class="col-md-4 text-end">
                    ${event.extendedProps.type === 'kalender' ? `
                        <a href="/kalender-akademik/${event.id}/edit" class="btn btn-sm btn-primary">Edit</a>
                        <button class="btn btn-sm btn-danger" onclick="deleteEvent(${event.id})">Hapus</button>
                    ` : ''}
                </div>
            </div>
        `;
        document.getElementById('eventModalBody').innerHTML = html;
        modal.show();
    }

    function formatDate(date) {
        if (!date) return '';
        const d = new Date(date);
        const days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        const months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 
                       'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        return days[d.getDay()] + ', ' + d.getDate() + ' ' + months[d.getMonth()] + ' ' + d.getFullYear();
    }

    function deleteEvent(id) {
        if (confirm('Hapus event ini?')) {
            fetch(`/kalender-akademik/${id}/hapus`, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.content || '',
                },
            })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert(data.message);
                    }
                });
        }
    }
</script>

<style>
    #calendar {
        font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
    }
    .fc {
        --fc-border-color: #e3e6f0;
        --fc-button-bg-color: #007bff;
        --fc-button-border-color: #007bff;
        --fc-button-hover-bg-color: #0056b3;
        --fc-button-hover-border-color: #0056b3;
        --fc-button-active-bg-color: #0056b3;
        --fc-button-active-border-color: #0056b3;
    }
    .fc-daygrid-day-frame {
        min-height: 100px;
    }
    .fc-event {
        border-radius: 4px;
        padding: 2px 4px;
    }
</style>

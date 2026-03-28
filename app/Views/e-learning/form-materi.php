<?php

/**
 * E-Learning Material Form
 * Views: /app/Views/e-learning/form-materi.php
 * For adding and editing materials (Guru only)
 */

?>


<div class="container-fluid mt-4">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0"><i class="fas fa-plus-circle"></i> <?= htmlspecialchars($page_title) ?></h4>
                </div>

                <div class="card-body">
                    <form action="<?= $is_edit ? url("/e-learning/{$materi['id']}/update") : url('/e-learning/create') ?>" 
                          method="POST" enctype="multipart/form-data" id="form-materi">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

                        <!-- Judul -->
                        <div class="mb-3">
                            <label for="judul" class="form-label">Judul Materi <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="judul" name="judul" 
                                   value="<?= htmlspecialchars($materi['judul'] ?? '') ?>" 
                                   placeholder="Contoh: Photosynthesis Process"
                                   required>
                        </div>

                        <!-- Deskripsi -->
                        <div class="mb-3">
                            <label for="deskripsi" class="form-label">Deskripsi <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="deskripsi" name="deskripsi" rows="3"
                                      placeholder="Jelaskan ringkas materi ini..."
                                      required><?= htmlspecialchars($materi['deskripsi'] ?? '') ?></textarea>
                        </div>

                        <!-- Mata Pelajaran - GURU HANYA LIHAT YANG DIAMPU -->
                        <div class="mb-3">
                            <label class="form-label">Mata Pelajaran <span class="text-danger">*</span></label>
                            
                            <?php if (empty($mapel_list)) :
                                ?>
                                <div class="alert alert-warning">
                                    📌 Anda belum memiliki mata pelajaran yang diampu. Hubungi admin untuk mengatur mata pelajaran Anda.
                                </div>
                                <input type="hidden" name="mapel_id" value="">
                            
                                <?php
                            elseif (count($mapel_list) === 1) :
                                ?>
                                <!-- Jika hanya 1 mapel, langsung tampilkan (tidak ada dropdown) -->
                                <div class="alert alert-info">
                                    <strong><?= htmlspecialchars($mapel_list[0]['nama']) ?></strong>
                                </div>
                                <input type="hidden" name="mapel_id" value="<?= $mapel_list[0]['id'] ?>">
                            
                                <?php
                            else :
                                ?>
                                <!-- Jika > 1 mapel, tampilkan sebagai radio buttons (bukan dropdown) -->
                                <div class="border rounded p-3 bg-light">
                                    <?php foreach ($mapel_list as $m) :
                                        ?>
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="mapel_id" id="mapel_<?= $m['id'] ?>" 
                                                   value="<?= $m['id'] ?>"
                                                   <?= (isset($materi['mapel_id']) && $materi['mapel_id'] == $m['id']) ? 'checked' : '' ?>>
                                            <label class="form-check-label" for="mapel_<?= $m['id'] ?>">
                                                <?= htmlspecialchars($m['nama']) ?>
                                            </label>
                                        </div>
                                        <?php
                                    endforeach; ?>
                                </div>
                                <?php
                            endif; ?>
                        </div>

                        <!-- Kelas -->
                        <div class="mb-3">
                            <label for="kelas_id" class="form-label">Kelas <span class="text-danger">*</span></label>
                            <select class="form-control" id="kelas_id" name="kelas_id" required>
                                <option value="">-- Pilih Kelas --</option>
                                <?php foreach ($kelas_list ?? [] as $k) :
                                    ?>
                                    <option value="<?= $k['id'] ?>" 
                                            <?= (isset($materi['kelas_id']) && $materi['kelas_id'] == $k['id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($k['nama_kelas']) ?>
                                    </option>
                                    <?php
                                endforeach; ?>
                            </select>
                        </div>

                        <!-- Tipe Materi -->
                        <div class="mb-3">
                            <label for="tipe" class="form-label">Tipe Materi <span class="text-danger">*</span></label>
                            <select class="form-control" id="tipe" name="tipe" required onchange="updateMaterialFields()">
                                <option value="">-- Pilih Tipe --</option>
                                <option value="dokumen" <?= (isset($materi['tipe']) && $materi['tipe'] === 'dokumen') ? 'selected' : '' ?>>
                                    📄 Dokumen (PDF/Word/PPT)
                                </option>
                                <option value="video" <?= (isset($materi['tipe']) && $materi['tipe'] === 'video') ? 'selected' : '' ?>>
                                    🎬 Video
                                </option>
                                <option value="kuis" <?= (isset($materi['tipe']) && $materi['tipe'] === 'kuis') ? 'selected' : '' ?>>
                                    ✅ Kuis
                                </option>
                                <option value="tugas" <?= (isset($materi['tipe']) && $materi['tipe'] === 'tugas') ? 'selected' : '' ?>>
                                    📝 Tugas
                                </option>
                            </select>
                            <small class="text-muted d-block mt-1">
                                Pilih tipe materi sesuai konten yang ingin dibagikan
                            </small>
                        </div>

                        <!-- Material-specific fields -->
                        <div id="material-fields"></div>

                        <!-- Konten/Penjelasan -->
                        <div class="mb-3" id="konten-field">
                            <label for="konten" class="form-label">Konten / Penjelasan Tambahan</label>
                            <textarea class="form-control" id="konten" name="konten" rows="4"
                                      placeholder="Konten tambahan atau instruksi untuk materi ini..."><?= htmlspecialchars($materi['konten'] ?? '') ?></textarea>
                            <small class="text-muted d-block mt-1">
                                Opsional: Gunakan untuk instruksi kuis atau detail tambahan tugas
                            </small>

                            <!-- JSON Format Spoiler for Quiz -->
                            <details class="mt-3 p-3 bg-light border rounded" style="cursor: pointer;">
                                <summary style="font-weight: 600; color: #0d6efd;">
                                    📋 Format JSON untuk Kuis (Klik untuk lihat)
                                </summary>
                                <div class="mt-3" style="overflow-x: auto;">
                                    <pre style="background: #f8f9fa; padding: 12px; border-radius: 4px; font-size: 13px;"><code>{
  "questions": [
    {
      "text": "Ibukota Indonesia?",
      "type": "multiple_choice",
      "options": ["Jakarta", "Bandung", "Medan", "Yogyakarta"],
      "correct": 0,
      "points": 10
    },
    {
      "text": "Jelaskan siklus air!",
      "type": "essay",
      "points": 25
    },
    {
      "text": "Indonesia adalah negara kepulauan",
      "type": "true_false",
      "correct": 0,
      "points": 10
    }
  ]
}</code></pre>
                                </div>
                                <small class="text-muted d-block mt-2">
                                    💡 <strong>Penjelasan:</strong>
                                    <ul style="margin-top: 8px; margin-bottom: 0;">
                                        <li><code>text</code>: Pertanyaan/soal</li>
                                        <li><code>type</code>: Jenis soal (multiple_choice, essay, true_false)</li>
                                        <li><code>options</code>: Pilihan jawaban (untuk multiple_choice & true_false)</li>
                                        <li><code>correct</code>: Index jawaban benar (0=A, 1=B, 2=C, dll)</li>
                                        <li><code>points</code>: Nilai/bobot soal</li>
                                    </ul>
                                </small>
                            </details>
                        </div>

                        <!-- Scheduled Publish Date (Tanggal Publikasi) -->
                        <div class="mb-3">
                            <label for="scheduled_publish_date" class="form-label">Jadwalkan Publikasi <span class="text-info" title="Materi akan terlihat pada tanggal dan waktu ini">ℹ️</span></label>
                            <input type="datetime-local" class="form-control" id="scheduled_publish_date" name="scheduled_publish_date"
                                   value="<?= !empty($materi['scheduled_publish_date']) ? date('Y-m-d\TH:i', strtotime($materi['scheduled_publish_date'])) : '' ?>">
                            <small class="text-muted d-block mt-1">
                                Kosongkan untuk publikasi langsung. Atau set tanggal untuk publikasi terjadwal.
                            </small>
                        </div>

                        <!-- Deadline -->
                        <div class="mb-3">
                            <label for="deadline" class="form-label">Deadline Pengumpulan</label>
                            <input type="datetime-local" class="form-control" id="deadline" name="deadline"
                                   value="<?= isset($materi['deadline']) ? date('Y-m-d\TH:i', strtotime($materi['deadline'])) : '' ?>">
                            <small class="text-muted d-block mt-1">
                                Kosongkan jika tidak ada deadline (hanya untuk tugas & kuis)
                            </small>
                        </div>

                        <!-- Publish Status -->
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="is_published" 
                                       name="is_published" value="1"
                                       <?= (isset($materi['is_published']) && $materi['is_published']) ? 'checked' : '' ?>>
                                <label class="form-check-label" for="is_published">
                                    <strong>Publikasikan untuk Siswa</strong>
                                    <small class="d-block text-muted">Materi akan terlihat oleh siswa setelah dipublikasikan</small>
                                </label>
                            </div>
                        </div>

                        <!-- Submit Button -->
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary flex-grow-1" id="btn-submit">
                                <i class="fas fa-save"></i> 
                                <?= $is_edit ? 'Perbarui' : 'Simpan' ?>
                            </button>
                            <a href="<?= url('/e-learning') ?>" class="btn btn-secondary">
                                <i class="fas fa-times"></i> Batal
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const materiForm = document.getElementById('form-materi');
const tipeField = document.getElementById('tipe');
const materialFieldsDiv = document.getElementById('material-fields');
// Store original konten value untuk digunakan saat kuis
const materiKonten = <?= json_encode($materi['konten'] ?? '') ?>;

function updateMaterialFields() {
    const tipe = tipeField.value;
    materialFieldsDiv.innerHTML = '';

    // Hide konten field for kuis type, show for others
    const kontenField = document.getElementById('konten-field');
    if (kontenField) {
        kontenField.style.display = tipe === 'kuis' ? 'none' : 'block';
    }

    if (tipe === 'dokumen') {
        let fileSection = `
            <div class="mb-3">
                <label for="file" class="form-label">Upload Dokumen <span class="text-danger">*</span></label>
                <input type="file" class="form-control" id="file" name="file" accept=".pdf,.doc,.docx,.ppt,.pptx">
                <small class="text-muted d-block mt-1">Format: PDF, Word, PowerPoint | Maks: 50MB</small>`;
        
        // Jika edit dan sudah ada file
        const isEdit = <?= $is_edit ? 'true' : 'false' ?>;
        const currentFile = <?= $is_edit && !empty($materi['file_path']) ? "'" . htmlspecialchars($materi['file_path']) . "'" : "''" ?>;
        
        if (isEdit && currentFile) {
            const fileName = currentFile.split('/').pop();
            fileSection += `<small class="text-success d-block mt-2">
                <i class="fas fa-check-circle"></i> File saat ini: <strong>${fileName}</strong> 
                <a href="${currentFile}" target="_blank" class="ms-2">Lihat File</a>
            </small>
            <small class="text-info d-block mt-1">
                Unggah file baru jika ingin mengganti, kosongkan jika ingin tetap menggunakan file ini
            </small>`;
        } else if (!isEdit) {
            fileSection += `<small class="text-warning d-block mt-1">* Wajib diisi untuk materi baru</small>`;
        }
        
        fileSection += `</div>`;
        materialFieldsDiv.innerHTML = fileSection;
        
        // Set required hanya jika create (baru), bukan edit
        if (!isEdit) {
            setTimeout(() => {
                const fileInput = document.querySelector('input[name="file"]');
                if (fileInput) fileInput.required = true;
            }, 0);
        }
    } else if (tipe === 'video') {
        materialFieldsDiv.innerHTML = `
            <div class="mb-3">
                <label for="video_url" class="form-label">URL Video <span class="text-danger">*</span></label>
                <input type="url" class="form-control" id="video_url" name="video_url" 
                       value="${document.getElementById('video_url')?.value || ''}"
                       placeholder="https://www.youtube.com/embed/VIDEO_ID"
                       required>
                <small class="text-muted d-block mt-1">Gunakan URL embed dari YouTube atau platform video lainnya</small>
            </div>
            <div class="mb-3">
                <label for="durasi_menit" class="form-label">Durasi Video (Menit)</label>
                <input type="number" class="form-control" id="durasi_menit" name="durasi_menit" 
                       value="${document.getElementById('durasi_menit')?.value || ''}"
                       min="1" placeholder="Contoh: 30">
            </div>
        `;
    } else if (tipe === 'kuis') {
        materialFieldsDiv.innerHTML = `
            <div class="alert alert-info">
                <i class="fas fa-graduation-cap"></i> <strong>Input Soal Kuis (JSON Format)</strong><br>
                <small>Dukung 3 tipe: <strong>pilihan_ganda</strong>, <strong>benar_salah</strong>, <strong>essay</strong></small>
            </div>
            <div class="mb-3">
                <label for="quiz_json" class="form-label">Data Kuis (JSON Array) <span class="text-danger">*</span></label>
                <textarea class="form-control" id="quiz_json" name="quiz_json" rows="8"
                         placeholder='[{"pertanyaan":"...","tipe":"pilihan_ganda","pilihan":[],"jawaban_benar":0}]'
                         required>${materiKonten}</textarea>
                
                <!-- Format Guide -->
                <div class="mt-3 p-3 bg-light rounded border-start border-3" style="border-color: #0d6efd;">
                    <strong style="font-size: 14px; color: #0d6efd;">📝 Format JSON yang Didukung:</strong>
                    
                    <div class="mt-2">
                        <p style="margin: 0; font-weight: 600; color: #333;">1️⃣ Pilihan Ganda (pilihan_ganda)</p>
                        <code style="background: #f8f9fa; padding: 8px; border-radius: 3px; display: block; margin-top: 4px; overflow-x: auto;">
{
  "pertanyaan": "Apa ibukota Indonesia?",
  "tipe": "pilihan_ganda",
  "pilihan": ["Jakarta", "Bandung", "Medan", "Yogyakarta"],
  "jawaban_benar": 0
}
                        </code>
                    </div>

                    <div class="mt-3">
                        <p style="margin: 0; font-weight: 600; color: #333;">2️⃣ Benar-Salah (benar_salah)</p>
                        <code style="background: #f8f9fa; padding: 8px; border-radius: 3px; display: block; margin-top: 4px; overflow-x: auto;">
{
  "pertanyaan": "Indonesia adalah negara kepulauan",
  "tipe": "benar_salah",
  "jawaban_benar": 1
}
                        </code>
                        <small class="text-muted">jawaban_benar: 1=Benar, 0=Salah</small>
                    </div>

                    <div class="mt-3">
                        <p style="margin: 0; font-weight: 600; color: #333;">3️⃣ Essay (essay)</p>
                        <code style="background: #f8f9fa; padding: 8px; border-radius: 3px; display: block; margin-top: 4px; overflow-x: auto;">
{
  "pertanyaan": "Jelaskan siklus air dalam hidup!",
  "tipe": "essay",
  "explanation": "(Opsional) Penjelasan jawaban untuk guru"
}
                        </code>
                        <small class="text-muted">Essay tidak perlu jawaban_benar, akan di-grade manual oleh guru</small>
                    </div>

                    <small class="d-block mt-3 text-muted">
                        ℹ️ Format baru: gunakan <code>pertanyaan</code>, <code>pilihan</code>, <code>jawaban_benar</code><br>
                        ℹ️ Format lama: gunakan <code>text</code>, <code>options</code>, <code>correct</code> (masih didukung)
                    </small>
                </div>

                <div id="quiz_preview" class="mt-3" style="display:none; padding: 12px; background: #f0f8ff; border-left: 3px solid #007bff; border-radius: 4px;">
                    <strong>Preview Soal:</strong>
                    <div id="preview_content"></div>
                </div>
            </div>
        `;
        
        // Real-time preview
        setTimeout(() => {
            const quizTextarea = document.getElementById('quiz_json');
            if (quizTextarea) {
                // Trigger preview on load if has content
                if (quizTextarea.value.trim()) {
                    quizTextarea.dispatchEvent(new Event('change'));
                }
                
                quizTextarea.addEventListener('change', () => {
                    try {
                        const soal = JSON.parse(quizTextarea.value);
                        const preview = document.getElementById('quiz_preview');
                        const previewContent = document.getElementById('preview_content');
                        
                        previewContent.innerHTML = soal.map((s, i) => {
                            let html = `<div style="margin-bottom: 12px; padding: 8px; background: white; border-radius: 3px; border-left: 3px solid #ddd;">
                                <strong>${i + 1}. ${s.pertanyaan || s.text || '(tanpa pertanyaan)'}</strong><br>
                                <small style="color: #666;">Tipe: ${s.tipe || s.type || 'pilihan_ganda'}</small>`;
                            
                            // Pilihan Ganda
                            if ((s.tipe === 'pilihan_ganda' || s.type === 'multiple_choice') && Array.isArray(s.pilihan || s.options)) {
                                const opts = s.pilihan || s.options;
                                const correct = s.jawaban_benar !== undefined ? s.jawaban_benar : s.correct;
                                html += opts.map((p, idx) => `
                                    <div style="margin-top: 4px; padding-left: 16px;">
                                        <input type="radio" disabled ${correct === idx ? 'checked' : ''}>
                                        ${p} ${correct === idx ? '<span style="color:green;">✓</span>' : ''}
                                    </div>
                                `).join('');
                            } 
                            // Benar-Salah
                            else if (s.tipe === 'benar_salah' || s.type === 'true_false') {
                                const correct = s.jawaban_benar !== undefined ? s.jawaban_benar : s.correct;
                                html += `
                                    <div style="margin-top: 4px; padding-left: 16px;">
                                        <input type="radio" disabled ${correct === 1 ? 'checked' : ''}>
                                        Benar ${correct === 1 ? '<span style="color:green;">✓</span>' : ''}
                                    </div>
                                    <div style="margin-top: 4px; padding-left: 16px;">
                                        <input type="radio" disabled ${correct === 0 ? 'checked' : ''}>
                                        Salah ${correct === 0 ? '<span style="color:green;">✓</span>' : ''}
                                    </div>
                                `;
                            }
                            // Essay / Jawaban Singkat
                            else if (s.tipe === 'essay' || s.tipe === 'jawaban_singkat' || s.type === 'essay') {
                                html += `
                                    <div style="margin-top: 8px; padding: 8px; background: #f8f9fa; border-radius: 3px; border-left: 2px solid #0d6efd;">
                                        <small style="color: #666;">
                                            📝 ${s.tipe === 'essay' ? 'Jawaban essay (panjang)' : 'Jawaban singkat'}
                                            ${s.explanation ? '<br>Penjelasan: ' + s.explanation : ''}
                                        </small>
                                    </div>
                                `;
                            }
                            
                            html += '</div>';
                            return html;
                        }).join('');
                        
                        preview.style.display = 'block';
                    } catch (e) {
                        document.getElementById('quiz_preview').style.display = 'none';
                    }
                });
            }
        }, 100);
    } else if (tipe === 'tugas') {
        const currentTipePengumpulan = <?= json_encode($materi['tipe_pengumpulan'] ?? 'file') ?>;
        materialFieldsDiv.innerHTML = `
            <div class="alert alert-success">
                <i class="fas fa-tasks"></i> <strong>Pengaturan Tugas</strong><br>
                <small>Siswa akan mengumpulkan jawaban sesuai tipe pengumpulan yang dipilih.</small>
            </div>
            <div class="mb-3">
                <label for="tipe_tugas" class="form-label">Tipe Pengumpulan <span class="text-danger">*</span></label>
                <select class="form-control" id="tipe_tugas" name="tipe_tugas" required>
                    <option value="file" ${currentTipePengumpulan === 'file' ? 'selected' : ''}>📎 File (PDF, Word, PPT, maks 50MB)</option>
                    <option value="text" ${currentTipePengumpulan === 'text' ? 'selected' : ''}>📝 Teks/Essay (jawaban langsung di kolom teks)</option>
                    <option value="link" ${currentTipePengumpulan === 'link' ? 'selected' : ''}>🌐 Link Online (Google Docs, Slide, dll)</option>
                </select>
            </div>
            <div class="mb-3">
                <label for="max_file_size" class="form-label">Ukuran File Maksimal (MB)</label>
                <input type="number" class="form-control" id="max_file_size" name="max_file_size" 
                       value="10" min="1" max="100">
                <small class="text-muted d-block mt-1">Default: 10 MB (berlaku hanya untuk tipe file)</small>
            </div>
        `;
    }
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    updateMaterialFields();
    
    materiForm.addEventListener('submit', function(e) {
        e.preventDefault();
        
        const submitBtn = document.getElementById('btn-submit');
        const originalText = submitBtn.innerHTML;
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menyimpan...';

        const formData = new FormData(this);
        
        // Remove konten field if tipe is kuis (quiz_json will be sent instead)
        const tipe = document.getElementById('tipe')?.value;
        if (tipe === 'kuis') {
            formData.delete('konten');
        }
        
        fetch(this.action, {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                window.location.href = data.redirect || '<?= url('/e-learning') ?>';
            } else {
                alert(data.message || 'Terjadi kesalahan');
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
            }
        })
        .catch(err => {
            alert('Terjadi kesalahan: ' + err.message);
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;
        });
    });
});
</script>

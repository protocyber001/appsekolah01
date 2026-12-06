<?php

/**
 * ════════════════════════════════════════════════════════════════════════════
 * View: struktur_organisasi/tampil.php — Bagan Struktur Organisasi Sekolah
 * Ditampilkan per tingkat (Pimpinan → Wakil/Bidang → Koordinator → Staf).
 * ════════════════════════════════════════════════════════════════════════════
 */

require_once __DIR__ . '/../layouts/header.php';

$struktur = $struktur ?? [];
$tingkatLabel = $tingkatLabel ?? [];

// Kelompokkan per tingkat
$perTingkat = [];
foreach ($struktur as $s) {
    $perTingkat[(int) $s['tingkat']][] = $s;
}
$isAdmin = ($_SESSION['user']['role'] ?? '') === 'admin';

// Nama pegawai: gelar+nama (user) → nama manual → '-'
$namaPegawai = static function (array $s): string {
    $gelar = trim((string) ($s['nama_gelar'] ?? ''));
    if ($gelar !== '') {
        return $gelar;
    }
    $userNama = trim((string) ($s['user_nama'] ?? ''));
    if ($userNama !== '') {
        return $userNama;
    }

    return trim((string) ($s['nama_pegawai'] ?? '')) ?: '—';
};
$inisial = static function (string $nama): string {
    $parts = preg_split('/\s+/', trim($nama)) ?: [];
    $ini = '';
    foreach (array_slice($parts, 0, 2) as $p) {
        $ini .= mb_strtoupper(mb_substr($p, 0, 1));
    }

    return $ini ?: '?';
};
?>

<style>
    .so-bagan { max-width: 1100px; margin: 0 auto; }
    .so-level { display: flex; flex-wrap: wrap; justify-content: center; gap: 14px; margin-bottom: 8px; }
    .so-connector { text-align: center; color: #9db4d0; font-size: 20px; line-height: 1; margin-bottom: 8px; }
    .so-card {
        background: #fff; border: 1px solid #d7e3f4; border-radius: 12px;
        padding: 14px 18px; min-width: 200px; max-width: 260px; text-align: center;
        box-shadow: 0 2px 6px rgba(30, 70, 140, .08);
    }
    .so-card.so-puncak { border-color: #2c6ecb; border-width: 2px; background: #f2f7ff; }
    .so-foto { width: 72px; height: 72px; border-radius: 50%; object-fit: cover; margin-bottom: 8px; border: 2px solid #cfe0f5; }
    .so-ava {
        width: 72px; height: 72px; border-radius: 50%; margin: 0 auto 8px;
        background: #2c6ecb; color: #fff; font-size: 24px; font-weight: 600;
        display: flex; align-items: center; justify-content: center;
    }
    .so-jabatan { font-weight: 700; color: #1c3d6e; font-size: 15px; }
    .so-nama { font-size: 14px; color: #333; margin-top: 2px; }
    .so-desk { font-size: 12px; color: #7a8ba3; margin-top: 4px; }
    .so-tingkat-title {
        text-align: center; font-size: 12px; letter-spacing: 1px;
        color: #7a8ba3; text-transform: uppercase; margin: 6px 0 10px;
    }
</style>

<div class="page-header">
    <div class="page-header-left">
        <h1>Struktur Organisasi</h1>
        <p>Jabatan &amp; pegawai dalam organisasi sekolah</p>
    </div>
    <div class="page-header-right">
        <?php if ($isAdmin) : ?>
            <a class="btn btn-primary" href="/struktur-organisasi/kelola">⚙️ Kelola Struktur</a>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <div class="card-body so-bagan">
        <?php if ($struktur === []) : ?>
            <div class="text-center text-muted py-5">
                <div style="font-size: 40px;">🏛️</div>
                Struktur organisasi belum diisi.
                <?php if ($isAdmin) : ?>
                    <div class="mt-2">
                        <a class="btn btn-primary" href="/struktur-organisasi/kelola">Tambah jabatan pertama</a>
                    </div>
                <?php endif; ?>
            </div>
        <?php else : ?>
            <?php $tingkatAktif = array_keys($perTingkat); ?>
            <?php foreach ($tingkatAktif as $idx => $tingkat) : ?>
                <?php if ($idx > 0) : ?>
                    <div class="so-connector">│<br>▼</div>
                <?php endif; ?>
                <div class="so-tingkat-title">
                    <?= htmlspecialchars((string) ($tingkatLabel[$tingkat] ?? 'Tingkat ' . $tingkat), ENT_QUOTES, 'UTF-8'); ?>
                </div>
                <div class="so-level">
                    <?php foreach ($perTingkat[$tingkat] as $s) : ?>
                        <?php
                            $nama = $namaPegawai($s);
                            $foto = fotoUrl(trim((string) ($s['foto_pegawai'] ?? '')), 'guru');
                            $guruFoto = fotoUrl(trim((string) ($s['guru_foto'] ?? '')), 'guru');
                        ?>
                        <div class="so-card <?= $tingkat === 1 ? 'so-puncak' : ''; ?>">
                            <?php if ($foto !== '') : ?>
                                <img class="so-foto" src="<?= htmlspecialchars($foto, ENT_QUOTES, 'UTF-8'); ?>"
                                     alt="<?= htmlspecialchars($nama, ENT_QUOTES, 'UTF-8'); ?>">
                            <?php elseif ($guruFoto !== '') : ?>
                                <img class="so-foto" src="<?= htmlspecialchars($guruFoto, ENT_QUOTES, 'UTF-8'); ?>"
                                     alt="<?= htmlspecialchars($nama, ENT_QUOTES, 'UTF-8'); ?>">
                            <?php else : ?>
                                <div class="so-ava"><?= htmlspecialchars($inisial($nama), ENT_QUOTES, 'UTF-8'); ?></div>
                            <?php endif; ?>
                            <div class="so-jabatan">
                                <?= htmlspecialchars((string) $s['nama_jabatan'], ENT_QUOTES, 'UTF-8'); ?>
                            </div>
                            <div class="so-nama"><?= htmlspecialchars($nama, ENT_QUOTES, 'UTF-8'); ?></div>
                            <?php if (!empty($s['deskripsi'])) : ?>
                                <div class="so-desk">
                                    <?= htmlspecialchars((string) $s['deskripsi'], ENT_QUOTES, 'UTF-8'); ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>

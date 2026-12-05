<?php
// halaman "materi & soal": modul praktikum yg bisa diunduh, plus soal LP & LA yg dikirim aslab buat tiap matkul yg diikuti mahasiswa 
require_once '../includes/auth_check.php';
proteksi_role(['mahasiswa']);
require_once '../config/database.php';

$base = '../';
$page_title = 'Materi & Soal - LabSI';
$active_page = 'modul';
$page_heading = 'Materi & Soal';
$user_id = $_SESSION['user_id'];

$stmt = $pdo->prepare("SELECT m.*, mk.nama_matkul FROM modul m
    JOIN mata_kuliah mk ON mk.id = m.mata_kuliah_id
    JOIN enrollments e ON e.mata_kuliah_id = m.mata_kuliah_id
    WHERE e.user_id = :uid
    ORDER BY m.tanggal_upload DESC");
$stmt->execute(['uid' => $user_id]);
$daftar_modul = $stmt->fetchAll();

/* soal LP & LA (PDF) dari aslab, buat matkul yg diikuti DAN kelas mahasiswa ini sendiri (LP/LA beda per kelas, beda sama modul yg sama buat semua kelas di tingkat yg sama, makanya query modul di atas ga difilter kelas) */

$stmt = $pdo->prepare("SELECT s.*, mk.nama_matkul FROM soal_lp_la s
    JOIN mata_kuliah mk ON mk.id = s.mata_kuliah_id
    JOIN enrollments e ON e.mata_kuliah_id = s.mata_kuliah_id
    WHERE e.user_id = :uid AND s.kelas = :kelas
    ORDER BY mk.nama_matkul, s.kategori, s.tanggal_upload DESC");
$stmt->execute(['uid' => $user_id, 'kelas' => $_SESSION['kelas'] ?? '']);
$daftar_soal_lp_la = $stmt->fetchAll();

$label_kategori = ['lp' => 'Laporan Pendahuluan', 'la' => 'Laporan Akhir'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <?php include '../includes/head.php'; ?>
</head>
<body class="bg-[#f6f5fb]">
<div class="flex min-h-screen">
    <?php include '../includes/sidebar.php'; ?>

    <div class="flex-1 flex flex-col min-w-0">
        <?php include '../includes/topbar_app.php'; ?>

        <main class="flex-1 p-5 fade-in space-y-5">
            <?php flash_tampil(); ?>
            <div class="bg-white rounded-2xl border border-gray-100 p-5">
                <p class="font-semibold text-gray-800 mb-3">Modul Praktikum</p>
                <div class="divide-y divide-gray-50">
                    <?php foreach ($daftar_modul as $item_modul): ?>
                        <div class="py-4 flex items-center gap-4">
                            <div class="h-10 w-10 rounded-xl bg-labsi-50 flex items-center justify-center shrink-0 text-lg">📘</div>
                            <div class="flex-1">
                                <p class="font-semibold text-gray-800 text-sm"><?= htmlspecialchars($item_modul['nama_matkul']) ?></p>
                                <p class="text-xs text-gray-500"><?= htmlspecialchars($item_modul['pertemuan']) ?></p>
                                <p class="text-[11px] text-gray-400"><?= date('d M Y', strtotime($item_modul['tanggal_upload'])) ?></p>
                            </div>
                            <a href="<?= $base . htmlspecialchars($item_modul['file_path'] ?? '#') ?>" download
                               class="h-9 w-9 rounded-lg bg-labsi-100 text-labsi-700 flex items-center justify-center hover:bg-labsi-700 hover:text-white transition">⬇️</a>
                        </div>
                    <?php endforeach; ?>

                    <?php if (empty($daftar_modul)): ?>
                        <p class="py-4 text-sm text-gray-400 text-center">Belum ada modul tersedia.</p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-gray-100 p-5">
                <p class="font-semibold text-gray-800 mb-1">Soal Laporan Pendahuluan & Laporan Akhir</p>
                <p class="text-xs text-gray-400 mb-4">Soal PDF dari aslab untuk bahan LP/LA praktikum kamu.</p>

                <div class="divide-y divide-gray-50">
                    <?php foreach ($daftar_soal_lp_la as $item_soal): ?>
                        <div class="py-4 flex items-center gap-4">
                            <div class="h-10 w-10 rounded-xl bg-labsi-50 flex items-center justify-center shrink-0 text-lg">📄</div>
                            <div class="flex-1">
                                <p class="text-xs font-semibold text-labsi-700 mb-1">
                                    <?= htmlspecialchars($item_soal['nama_matkul']) ?> · <?= $label_kategori[$item_soal['kategori']] ?>
                                </p>
                                <p class="font-medium text-gray-800 text-sm"><?= htmlspecialchars($item_soal['judul']) ?></p>
                                <p class="text-[11px] text-gray-400"><?= htmlspecialchars($item_soal['pertemuan'] ?? '-') ?> · <?= date('d M Y', strtotime($item_soal['tanggal_upload'])) ?></p>
                            </div>
                            <a href="<?= $base . htmlspecialchars($item_soal['file_path'] ?? '#') ?>" download
                               class="h-9 w-9 rounded-lg bg-labsi-100 text-labsi-700 flex items-center justify-center hover:bg-labsi-700 hover:text-white transition">⬇️</a>
                        </div>
                    <?php endforeach; ?>

                    <?php if (empty($daftar_soal_lp_la)): ?>
                        <p class="py-4 text-sm text-gray-400 text-center">Belum ada soal LP/LA yang dikirim aslab.</p>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
</div>
<?php include '../includes/footer_app.php'; ?>
</body>
</html>
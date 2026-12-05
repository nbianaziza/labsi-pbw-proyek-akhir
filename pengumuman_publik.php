<?php
/*Versi publik dari pengumuman.php - bisa dilihat siapa saja TANPA login,
 dibuka lewat tombol "Selengkapnya" di halaman utama (index.php). Tidak pakai sidebar/topbar karena tidak butuh session login.
 */
require_once 'config/database.php';

$base = '';
$page_title = 'Pengumuman - LabSI';

$daftar_pengumuman = $pdo->query('SELECT * FROM pengumuman ORDER BY tanggal DESC')->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <?php include 'includes/head.php'; ?>
</head>
<body class="bg-[#f6f5fb] min-h-screen">

    <nav class="flex items-center justify-between px-6 lg:px-14 py-4 border-b border-gray-100 bg-white sticky top-0 z-30">
        <a href="index.php" class="flex items-center gap-3">
            <img src="assets/img/logo-gunadarma.png" alt="Logo Universitas Gunadarma" class="logo-gunadarma">
            <div class="leading-tight">
                <p class="font-bold text-labsi-900">LabSI</p>
                <p class="text-[11px] text-gray-400">Laboratorium Sistem Informasi</p>
            </div>
        </a>
        <a href="index.php" class="text-sm font-medium text-labsi-700 hover:text-labsi-800">&larr; Kembali ke Beranda</a>
    </nav>

    <main class="max-w-3xl mx-auto px-6 py-10">
        <h1 class="text-2xl font-bold text-labsi-900 mb-1">Pengumuman</h1>
        <p class="text-gray-500 text-sm mb-6">Informasi terbaru seputar praktikum dan lab.</p>

        <div class="flex gap-2 mb-5">
            <button data-filter="semua" class="bg-labsi-700 text-white text-xs font-semibold px-4 py-1.5 rounded-full">Semua</button>
            <button data-filter="penting" class="bg-labsi-50 text-labsi-700 text-xs font-semibold px-4 py-1.5 rounded-full">Penting</button>
            <button data-filter="informasi" class="bg-labsi-50 text-labsi-700 text-xs font-semibold px-4 py-1.5 rounded-full">Informasi</button>
        </div>

        <div class="bg-white rounded-2xl border border-gray-100 divide-y divide-gray-50">
            <?php foreach ($daftar_pengumuman as $item_pengumuman): ?>
                <div data-kategori="<?= strtolower($item_pengumuman['kategori']) ?>" class="p-5 flex items-start gap-4">
                    <div class="h-10 w-10 rounded-xl bg-labsi-50 flex items-center justify-center shrink-0 text-lg">📌</div>
                    <div class="flex-1">
                        <p class="font-semibold text-gray-800 text-sm mb-1"><?= htmlspecialchars($item_pengumuman['judul']) ?></p>
                        <p class="text-xs text-gray-500 mb-2"><?= htmlspecialchars($item_pengumuman['isi']) ?></p>
                        <p class="text-[11px] text-gray-400"><?= date('d M Y', strtotime($item_pengumuman['tanggal'])) ?></p>
                    </div>
                    <span class="badge badge-<?= strtolower($item_pengumuman['kategori']) ?> shrink-0"><?= $item_pengumuman['kategori'] ?></span>
                </div>
            <?php endforeach; ?>

            <?php if (empty($daftar_pengumuman)): ?>
                <p class="p-5 text-sm text-gray-400 text-center">Belum ada pengumuman.</p>
            <?php endif; ?>
        </div>

        <p class="text-xs text-gray-400 text-center mt-8">
            Login untuk melihat pengumuman lain sesuai mata kuliah yang kamu ambil.
            <a href="login.php" class="text-labsi-700 font-semibold">Masuk ke Akun</a>
        </p>
    </main>

    <script src="js/main.js"></script>
</body>
</html>

<?php
// Menampilkan seluruh pengumuman dengan filter kategori (Semua/Penting/Informasi)
 
require_once '../includes/auth_check.php';
proteksi_role(['mahasiswa']);
require_once '../config/database.php';

$base = '../';
$page_title = 'Pengumuman - LabSI';
$active_page = 'pengumuman';
$page_heading = 'Pengumuman';

$daftar_pengumuman = $pdo->query('SELECT * FROM pengumuman ORDER BY tanggal DESC')->fetchAll();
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

        <main class="flex-1 p-5 fade-in">
            <?php flash_tampil(); ?>
            <p class="text-gray-500 text-sm mb-4">Informasi terbaru seputar praktikum dan lab.</p>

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
        </main>
    </div>
</div>
<?php include '../includes/footer_app.php'; ?>
</body>
</html>

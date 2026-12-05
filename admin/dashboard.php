<?php
// halaman dashboard admin, isinya ringkasan data doang
// cuma admin yg boleh akses
require_once '../includes/auth_check.php';
proteksi_role(['admin']);
require_once '../config/database.php';

$base = '../';
$page_title = 'Dashboard Admin - LabSI';
$active_page = 'dashboard';
$page_heading = 'Dashboard Admin';

// ambil data buat kartu statistik di atas
$total_mahasiswa   = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'mahasiswa'")->fetchColumn();
$total_praktikum   = $pdo->query('SELECT COUNT(*) FROM mata_kuliah')->fetchColumn();
$pengulangan_pending = $pdo->query("SELECT COUNT(*) FROM pengulangan WHERE status = 'Pending'")->fetchColumn();
$total_aslab       = $pdo->query('SELECT COUNT(*) FROM data_aslab')->fetchColumn();

// pengumuman ambil 3 paling baru aja
$pengumuman_terbaru = $pdo->query('SELECT * FROM pengumuman ORDER BY tanggal DESC LIMIT 3')->fetchAll();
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
            <p class="text-gray-500 text-sm mb-5">Selamat datang, Admin LabSI 👋</p>

            <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
                <?php
                // data buat looping kartu2 statistik, biar ga nulis html berkali2
                $stat_cards = [
                    ['icon' => '🧑‍🎓', 'label' => 'Total Mahasiswa', 'value' => $total_mahasiswa, 'link' => 'kelola_mahasiswa.php'],
                    ['icon' => '🧪', 'label' => 'Total Praktikum', 'value' => $total_praktikum, 'link' => 'kelola_modul.php'],
                    ['icon' => '🔁', 'label' => 'Pengulangan Pending', 'value' => $pengulangan_pending, 'link' => 'kelola_pengulangan.php'],
                    ['icon' => '🧑‍🏫', 'label' => 'Total Aslab', 'value' => $total_aslab, 'link' => 'kelola_aslab.php'],
                ];
                foreach ($stat_cards as $kartu_statistik): ?>
                    <div class="card-hover bg-white rounded-2xl p-5 border border-gray-100">
                        <div class="h-9 w-9 rounded-lg bg-labsi-100 flex items-center justify-center mb-3"><?= $kartu_statistik['icon'] ?></div>
                        <p class="text-2xl font-bold text-gray-800"><?= (int)$kartu_statistik['value'] ?></p>
                        <p class="text-xs text-gray-500 mb-2"><?= $kartu_statistik['label'] ?></p>
                        <a href="<?= $kartu_statistik['link'] ?>" class="text-xs font-semibold text-labsi-700">Lihat selengkapnya →</a>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="bg-white rounded-2xl border border-gray-100 p-5">
                <div class="flex items-center justify-between mb-4">
                    <p class="font-semibold text-gray-800">Pengumuman Terbaru</p>
                    <a href="kelola_pengumuman.php" class="text-xs font-semibold text-labsi-700">Kelola pengumuman →</a>
                </div>
                <div class="divide-y divide-gray-50">
                    <?php foreach ($pengumuman_terbaru as $item_pengumuman): ?>
                        <div class="py-3 flex items-start gap-3">
                            <div class="h-8 w-8 rounded-lg bg-labsi-50 flex items-center justify-center shrink-0">📌</div>
                            <div class="flex-1">
                                <p class="text-sm font-medium text-gray-700"><?= htmlspecialchars($item_pengumuman['judul']) ?></p>
                                <p class="text-xs text-gray-400"><?= date('d M Y', strtotime($item_pengumuman['tanggal'])) ?></p>
                            </div>
                            <span class="badge badge-<?= strtolower($item_pengumuman['kategori']) ?>"><?= $item_pengumuman['kategori'] ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </main>
    </div>
</div>
<?php include '../includes/footer_app.php'; ?>
</body>
</html>
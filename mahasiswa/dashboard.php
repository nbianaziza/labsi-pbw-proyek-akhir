<?php
// dashboard utama mahasiswa setelah login 
require_once '../includes/auth_check.php';
proteksi_role(['mahasiswa']);
require_once '../config/database.php';

$base = '../';
$page_title = 'Dashboard - LabSI';
$active_page = 'dashboard';
$page_heading = 'Dashboard';
$user_id = $_SESSION['user_id'];

// statistik ringkas 
$total_pengumuman = $pdo->query('SELECT COUNT(*) FROM pengumuman')->fetchColumn();

// jadwal & materi yg lagi aktif buat kelas mahasiswa ini 
$stmt = $pdo->prepare('SELECT kelas FROM users WHERE npm = :npm');
$stmt->execute(['npm' => $user_id]);
$kelas_saya = $stmt->fetchColumn();

$slot_jadwal = null;
$praktikum_aktif = null;
if ($kelas_saya) {
    $stmt = $pdo->prepare('SELECT * FROM jadwal_kelas WHERE kelas = :kelas');
    $stmt->execute(['kelas' => $kelas_saya]);
    $slot_jadwal = $stmt->fetch();

    $tingkat = deteksi_tingkat($kelas_saya);
    $materi_sekarang = materi_aktif($pdo, $tingkat, minggu_semester_ini());
    if ($materi_sekarang) {
        $praktikum_aktif = ['nama_matkul' => $materi_sekarang['nama_matkul']];
    }
}

// 1 kelas cuma punya 1 hari lab per minggu, jadi tinggal cocokin hari ini sama hari di jadwal_kelas 
$nama_hari_ini_list = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
$hari_ini = $nama_hari_ini_list[date('w')];
$jadwal_hari_ini = ($slot_jadwal && $slot_jadwal['hari'] === $hari_ini) ? 1 : 0;

$stmt = $pdo->prepare("SELECT COUNT(*) FROM modul m
    JOIN enrollments e ON e.mata_kuliah_id = m.mata_kuliah_id
    WHERE e.user_id = :uid");
$stmt->execute(['uid' => $user_id]);
$total_modul = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM pengulangan WHERE user_id = :uid AND status = 'Pending'");
$stmt->execute(['uid' => $user_id]);
$pengulangan_pending = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM hasil_latihan WHERE user_id = :uid");
$stmt->execute(['uid' => $user_id]);
$total_latihan_selesai = $stmt->fetchColumn();

// pengumuman terbaru 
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

            <?php if ($praktikum_aktif): ?>
            <div class="bg-labsi-700 rounded-2xl p-6 text-white mb-6">
                <p class="text-xs uppercase tracking-wide text-labsi-100 mb-1">Praktikum yang sedang kamu ikuti</p>
                <h2 class="text-xl font-bold mb-2"><?= htmlspecialchars($praktikum_aktif['nama_matkul']) ?></h2>
            </div>
            <?php endif; ?>

            <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
                <?php
                /* data kartu statistik, di-loop biar ga nulis html berulang */
                $stat_cards = [
                    ['icon' => '📢', 'label' => 'Pengumuman Terbaru', 'value' => $total_pengumuman, 'link' => 'pengumuman.php'],
                    ['icon' => '📅', 'label' => 'Jadwal Praktikum Hari Ini', 'value' => $jadwal_hari_ini, 'link' => 'jadwal.php'],
                    ['icon' => '📖', 'label' => 'Modul & Materi', 'value' => $total_modul, 'link' => 'modul.php'],
                    ['icon' => '📝', 'label' => 'Latihan Soal Diselesaikan', 'value' => $total_latihan_selesai, 'link' => 'latihan.php'],
                    ['icon' => '🔁', 'label' => 'Pengulangan (Menunggu Persetujuan)', 'value' => $pengulangan_pending, 'link' => 'pengulangan.php'],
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
                    <a href="pengumuman.php" class="text-xs font-semibold text-labsi-700">Lihat semua →</a>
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
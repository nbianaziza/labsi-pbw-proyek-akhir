<?php
/* jadwal praktikum kelas mahasiswa. 1 kelas cuma punya 1 slot hari+jam+lab tetap sepanjang semester, yg berubah cuma materinya, gantian tiap 3 minggu (tingkat 1 = 4 minggu) sesuai urutan mata_kuliah. mahasiswa cuma bisa liat jadwal kelasnya sendiri */
    
require_once '../includes/auth_check.php';
proteksi_role(['mahasiswa']);
require_once '../config/database.php';

$base = '../';
$page_title = 'Jadwal Praktikum - LabSI';
$active_page = 'jadwal';
$page_heading = 'Jadwal Praktikum';
$user_id = $_SESSION['user_id'];

$stmt = $pdo->prepare('SELECT kelas FROM users WHERE npm = :npm');
$stmt->execute(['npm' => $user_id]);
$kelas_saya = $stmt->fetchColumn();

$slot_jadwal = null;
$daftar_rotasi = [];
$minggu_sekarang = minggu_semester_ini();

if ($kelas_saya) {
    $stmt = $pdo->prepare('SELECT * FROM jadwal_kelas WHERE kelas = :kelas');
    $stmt->execute(['kelas' => $kelas_saya]);
    $slot_jadwal = $stmt->fetch();

    $tingkat = deteksi_tingkat($kelas_saya);
    $stmt = $pdo->prepare("SELECT mk.*, pm.aslab_npm, a.nama AS nama_aslab
        FROM mata_kuliah mk
        LEFT JOIN pengajar_materi pm ON pm.mata_kuliah_id = mk.id AND pm.kelas = :kelas
        LEFT JOIN data_aslab a ON a.npm = pm.aslab_npm
        WHERE mk.tingkat = :tingkat
        ORDER BY mk.urutan");
    $stmt->execute(['kelas' => $kelas_saya, 'tingkat' => $tingkat]);
    $daftar_rotasi = $stmt->fetchAll();
}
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
            <?php if (!$slot_jadwal): ?>
                <p class="text-sm text-gray-400">Jadwal buat kelas kamu belum diatur admin.</p>
            <?php else: ?>
                <p class="text-gray-500 text-sm mb-1">
                    Kelas <?= htmlspecialchars($kelas_saya) ?> - praktikum tiap
                    <strong><?= htmlspecialchars($slot_jadwal['hari']) ?></strong>,
                    <strong><?= htmlspecialchars($slot_jadwal['waktu']) ?></strong>,
                    di <strong><?= htmlspecialchars($slot_jadwal['lab']) ?></strong>.
                </p>
                <p class="text-gray-400 text-xs mb-4">Materinya gantian tiap <?= minggu_per_materi($tingkat) ?> minggu sesuai rotasi di bawah ini.</p>

                <div class="bg-white rounded-2xl border border-gray-100 overflow-x-auto">
                    <table class="w-full text-sm min-w-[650px]">
                        <thead>
                            <tr class="text-left text-gray-400 text-xs uppercase border-b border-gray-100">
                                <th class="px-5 py-3">Materi</th>
                                <th class="px-5 py-3">Minggu Ke-</th>
                                <th class="px-5 py-3">Aslab</th>
                                <th class="px-5 py-3">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50">
                            <?php foreach ($daftar_rotasi as $item_rotasi):
                                [$minggu_awal, $minggu_akhir] = rentang_minggu_materi($tingkat, (int)$item_rotasi['urutan']);
                                $sedang_berjalan = $minggu_sekarang >= $minggu_awal && $minggu_sekarang <= $minggu_akhir;
                            ?>
                                <tr class="<?= $sedang_berjalan ? 'bg-labsi-50/50' : '' ?>">
                                    <td class="px-5 py-3 font-medium text-gray-700"><?= htmlspecialchars($item_rotasi['nama_matkul']) ?></td>
                                    <td class="px-5 py-3 text-gray-500">Minggu <?= $minggu_awal ?>-<?= $minggu_akhir ?></td>
                                    <td class="px-5 py-3 text-gray-500"><?= htmlspecialchars($item_rotasi['nama_aslab'] ?? '-') ?></td>
                                    <td class="px-5 py-3">
                                        <?php if ($sedang_berjalan): ?>
                                            <span class="badge badge-disetujui">Sedang Berjalan</span>
                                        <?php elseif ($minggu_sekarang > $minggu_akhir): ?>
                                            <span class="text-xs text-gray-400">Selesai</span>
                                        <?php else: ?>
                                            <span class="text-xs text-gray-400">Belum Mulai</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>

                            <?php if (empty($daftar_rotasi)): ?>
                                <tr><td colspan="4" class="text-center text-gray-400 py-6">Belum ada rotasi materi buat tingkat ini.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </main>
    </div>
</div>
<?php include '../includes/footer_app.php'; ?>
</body>
</html>
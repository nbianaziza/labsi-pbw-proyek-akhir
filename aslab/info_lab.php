<?php
/* info ruang lab & akun wifi kampus buat keperluan aslab */
require_once '../includes/auth_check.php';
proteksi_role(['aslab']);

$base = '../';
$page_title = 'Info Lab - LabSI Aslab';
$active_page = 'infolab';
$page_heading = 'Info Lab';

/* data ruang lab & wifi ditulis langsung di sini (belum dari database) */
$ruang_lab = [
    ['nama' => 'Ruang 123', 'kapasitas' => '40 unit komputer'],
    ['nama' => 'Ruang 165', 'kapasitas' => '35 unit komputer'],
    ['nama' => 'Ruang 163', 'kapasitas' => '35 unit komputer'],
];

$akun_wifi = [
    ['ssid' => 'Gunadarma-Lab1', 'password' => 'labsi2026a'],
    ['ssid' => 'Gunadarma-Lab2', 'password' => 'labsi2026b'],
    ['ssid' => 'Gunadarma-Staff', 'password' => 'staffgunadarma26'],
];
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
                <p class="font-semibold text-gray-800 mb-3">Ruang Lab</p>
                <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    <?php foreach ($ruang_lab as $item_ruang): ?>
                        <div class="border border-gray-100 rounded-xl p-4 text-center">
                            <p class="text-2xl mb-2">🖥️</p>
                            <p class="text-sm font-semibold text-gray-700"><?= htmlspecialchars($item_ruang['nama']) ?></p>
                            <p class="text-xs text-gray-400"><?= htmlspecialchars($item_ruang['kapasitas']) ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-gray-100 p-5">
                <p class="font-semibold text-gray-800 mb-3">WiFi Kampus</p>
                <div class="bg-white rounded-2xl border border-gray-100 overflow-x-auto">
                    <table class="w-full text-sm min-w-[400px]">
                        <thead>
                            <tr class="text-left text-gray-400 text-xs uppercase border-b border-gray-100">
                                <th class="px-5 py-3">Nama WiFi (SSID)</th>
                                <th class="px-5 py-3">Password</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50">
                            <?php foreach ($akun_wifi as $item_wifi): ?>
                                <tr>
                                    <td class="px-5 py-3 font-medium text-gray-700"><?= htmlspecialchars($item_wifi['ssid']) ?></td>
                                    <td class="px-5 py-3 text-gray-500 font-mono"><?= htmlspecialchars($item_wifi['password']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</div>
<?php include '../includes/footer_app.php'; ?>
</body>
</html>
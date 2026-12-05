<?php
/* jadwal mengajar aslab. 1 kelas = 1 slot hari+jam+lab tetap, materi di slot itu gantian tiap 3 minggu (tingkat 1 = 4 minggu), dan aslab yg ngajar tiap materi bisa beda per kelas (liat pengajar_materi). karena semua aslab share 1 akun, halaman ini nampilin semua jadwal ngajar yg ada, dikelompokkan per aslab */
    
require_once '../includes/auth_check.php';
proteksi_role(['aslab']);
require_once '../config/database.php';

$base = '../';
$page_title = 'Jadwal Mengajar - LabSI Aslab';
$active_page = 'jadwal';
$page_heading = 'Jadwal Mengajar';

$minggu_sekarang = minggu_semester_ini();

/* kata kunci pencarian (aslab / kelas / materi / hari / lab) */
$cari = trim($_GET['cari'] ?? '');

$sql_pengajaran = "SELECT jk.kelas, jk.hari, jk.waktu, jk.lab,
        mk.nama_matkul, mk.urutan, mk.tingkat, a.nama AS nama_aslab
    FROM pengajar_materi pm
    JOIN jadwal_kelas jk ON jk.kelas = pm.kelas
    JOIN mata_kuliah mk ON mk.id = pm.mata_kuliah_id
    LEFT JOIN data_aslab a ON a.npm = pm.aslab_npm";

$parameter_cari = [];
if ($cari !== '') {
    $sql_pengajaran .= " WHERE a.nama LIKE :cari1
        OR jk.kelas LIKE :cari2
        OR mk.nama_matkul LIKE :cari3
        OR jk.hari LIKE :cari4
        OR jk.lab LIKE :cari5";
    $kata_kunci = '%' . $cari . '%';
    $parameter_cari = [
        'cari1' => $kata_kunci, 'cari2' => $kata_kunci, 'cari3' => $kata_kunci,
        'cari4' => $kata_kunci, 'cari5' => $kata_kunci,
    ];
}
$sql_pengajaran .= " ORDER BY a.nama, jk.kelas, mk.urutan";

$stmt_pengajaran = $pdo->prepare($sql_pengajaran);
$stmt_pengajaran->execute($parameter_cari);
$daftar_pengajaran = $stmt_pengajaran->fetchAll();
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
            <p class="text-gray-500 text-sm mb-4">
                Semua jadwal mengajar aslab. Minggu semester berjalan: <strong>minggu ke-<?= $minggu_sekarang ?></strong>.
            </p>

            <div class="bg-white rounded-2xl border border-gray-100 p-4 mb-4">
                <form method="GET" class="flex flex-wrap items-center gap-3">
                    <div class="flex-1 min-w-[220px]">
                        <label class="text-xs font-medium text-gray-500 block mb-1">Cari Jadwal</label>
                        <input type="text" name="cari" value="<?= htmlspecialchars($cari) ?>"
                               placeholder="Ketik nama aslab, kelas, materi, hari, atau lab..."
                               class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm">
                    </div>
                    <button type="submit" class="bg-labsi-700 hover:bg-labsi-800 text-white text-sm font-semibold px-5 py-2 rounded-lg mt-5">Cari</button>
                    <?php if ($cari !== ''): ?>
                        <a href="jadwal.php" class="text-sm text-gray-400 mt-5">Reset</a>
                    <?php endif; ?>
                </form>
            </div>

            <div class="bg-white rounded-2xl border border-gray-100 overflow-x-auto">
                <table class="w-full text-sm min-w-[850px]">
                    <thead>
                        <tr class="text-left text-gray-400 text-xs uppercase border-b border-gray-100">
                            <th class="px-5 py-3">Aslab</th>
                            <th class="px-5 py-3">Kelas</th>
                            <th class="px-5 py-3">Materi</th>
                            <th class="px-5 py-3">Minggu Ke-</th>
                            <th class="px-5 py-3">Hari</th>
                            <th class="px-5 py-3">Waktu</th>
                            <th class="px-5 py-3">Lab</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        <?php foreach ($daftar_pengajaran as $item_ajar):
                            [$minggu_awal, $minggu_akhir] = rentang_minggu_materi((int)$item_ajar['tingkat'], (int)$item_ajar['urutan']);
                            $sedang_berjalan = $minggu_sekarang >= $minggu_awal && $minggu_sekarang <= $minggu_akhir;
                        ?>
                            <tr class="<?= $sedang_berjalan ? 'bg-labsi-50/50' : '' ?>">
                                <td class="px-5 py-3 font-medium text-gray-700"><?= htmlspecialchars($item_ajar['nama_aslab'] ?? '-') ?></td>
                                <td class="px-5 py-3 text-gray-500"><?= htmlspecialchars($item_ajar['kelas']) ?></td>
                                <td class="px-5 py-3 text-gray-500"><?= htmlspecialchars($item_ajar['nama_matkul']) ?></td>
                                <td class="px-5 py-3 text-gray-500">
                                    Minggu <?= $minggu_awal ?>-<?= $minggu_akhir ?>
                                    <?php if ($sedang_berjalan): ?><span class="badge badge-disetujui ml-1">Aktif</span><?php endif; ?>
                                </td>
                                <td class="px-5 py-3 text-gray-500"><?= htmlspecialchars($item_ajar['hari']) ?></td>
                                <td class="px-5 py-3 text-gray-500"><?= htmlspecialchars($item_ajar['waktu']) ?></td>
                                <td class="px-5 py-3 text-gray-500"><?= htmlspecialchars($item_ajar['lab']) ?></td>
                            </tr>
                        <?php endforeach; ?>

                        <?php if (empty($daftar_pengajaran)): ?>
                            <tr><td colspan="7" class="text-center text-gray-400 py-6">
                                <?= $cari !== '' ? 'Nggak ada jadwal yang cocok sama kata kunci "' . htmlspecialchars($cari) . '".' : 'Belum ada jadwal mengajar.' ?>
                            </td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
</div>
<?php include '../includes/footer_app.php'; ?>
</body>
</html>
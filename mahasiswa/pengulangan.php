<?php
/* halaman pengulangan mahasiswa:
   - nampilin daftar pengajuan pengulangan
   - form buat ngajuin pengulangan baru
   data submit form diproses pengulangan_process.php */
require_once '../includes/auth_check.php';
proteksi_role(['mahasiswa']);
require_once '../config/database.php';

$base = '../';
$page_title = 'Pengulangan Praktikum - LabSI';
$active_page = 'pengulangan';
$page_heading = 'Pengulangan Praktikum';
$user_id = $_SESSION['user_id'];

// begitu mahasiswa buka halaman ini, semua notif status pengulangan miliknya dianggap udah dilihat (lonceng di topbar/sidebar bersih lagi) 
tandai_dibaca_pengulangan_mahasiswa($pdo, $user_id);

// ambil kelas mahasiswa -> deteksi tingkat (misal 3KA32 = tingkat 3), terus tampilin cuma matkul di tingkat itu biar ga salah pilih 
$stmt = $pdo->prepare('SELECT kelas FROM users WHERE npm = :npm');
$stmt->execute(['npm' => $user_id]);
$kelas_saya = $stmt->fetchColumn();
$tingkat_saya = deteksi_tingkat($kelas_saya ?: null);

if ($tingkat_saya > 0) {
    $stmt = $pdo->prepare('SELECT * FROM mata_kuliah WHERE tingkat = :tingkat ORDER BY nama_matkul');
    $stmt->execute(['tingkat' => $tingkat_saya]);
    $mata_kuliah = $stmt->fetchAll();
} else {
    //kelas belum terisi -> tingkat ga bisa dideteksi, tampilin semua 
    $mata_kuliah = $pdo->query('SELECT * FROM mata_kuliah ORDER BY nama_matkul')->fetchAll();
}

// kelas pengulangan diisi admin pas menyetujui. hari, waktu & lab-nya otomatis diambil dari jadwal_kelas sesuai kelas yg dipilih admin 
$stmt = $pdo->prepare("SELECT p.*, mk.nama_matkul,
        jk.hari AS jadwal_hari, jk.waktu AS jadwal_waktu, jk.lab AS jadwal_lab
    FROM pengulangan p
    JOIN mata_kuliah mk ON mk.id = p.mata_kuliah_id
    LEFT JOIN jadwal_kelas jk ON jk.kelas = p.kelas_pengulangan
    WHERE p.user_id = :uid
    ORDER BY p.tanggal_pengajuan DESC");
$stmt->execute(['uid' => $user_id]);
$daftar_pengulangan = $stmt->fetchAll();

$sukses = $_SESSION['pengulangan_sukses'] ?? '';
unset($_SESSION['pengulangan_sukses']);

// pisahin jadi "daftar pengulangan" (pending / disetujui = masih jalan) & "riwayat" (selesai / ditolak) 
$pengulangan_aktif = [];
$pengulangan_riwayat = [];
foreach ($daftar_pengulangan as $item) {
    if (in_array(strtolower($item['status']), ['pending', 'disetujui'], true)) {
        $pengulangan_aktif[] = $item;
    } else {
        $pengulangan_riwayat[] = $item;
    }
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
            <p class="text-gray-500 text-sm mb-4">Daftar pengulangan praktikum sesuai ketentuan yang berlaku.</p>

            <?php if ($sukses): ?>
                <div class="bg-green-50 text-green-600 text-sm rounded-lg px-4 py-2 mb-4"><?= htmlspecialchars($sukses) ?></div>
            <?php endif; ?>

            <div class="flex items-center justify-between mb-4 flex-wrap gap-3">
                <div class="flex gap-2 text-xs font-semibold">
                    <button type="button" data-tab="aktif" class="bg-labsi-700 text-white px-4 py-1.5 rounded-full">Daftar Pengulangan</button>
                    <button type="button" data-tab="riwayat" class="bg-labsi-50 text-labsi-700 px-4 py-1.5 rounded-full">Riwayat</button>
                </div>
                <button type="button" data-dropdown-toggle="formPengulangan" class="bg-labsi-700 text-white text-xs font-semibold px-4 py-2 rounded-lg">
                    + Daftar Pengulangan
                </button>
            </div>

            <!-- form pengajuan (disembunyiin, dibuka lewat tombol di atas) -->
            <div id="formPengulangan" class="dropdown-menu hidden bg-white rounded-2xl border border-gray-100 p-5 mb-5">
                <p class="font-semibold text-gray-800 text-sm mb-3">Form Pengajuan Pengulangan</p>
                <form action="pengulangan_process.php" method="POST" class="grid sm:grid-cols-2 gap-4">
<?= csrf_field() ?>
                    <div>
                        <label class="text-xs font-medium text-gray-500">Mata Kuliah</label>
                        <select name="mata_kuliah_id" required class="w-full mt-1 border border-gray-200 rounded-lg px-3 py-2 text-sm">
                            <?php foreach ($mata_kuliah as $matkul): ?>
                                <option value="<?= $matkul['id'] ?>"><?= htmlspecialchars($matkul['nama_matkul']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php if ($tingkat_saya > 0): ?>
                            <p class="text-[11px] text-gray-400 mt-1">Menampilkan mata kuliah tingkat <?= $tingkat_saya ?> sesuai kelas kamu (<?= htmlspecialchars($kelas_saya) ?>).</p>
                        <?php endif; ?>
                    </div>
                    <div>
                        <label class="text-xs font-medium text-gray-500">Sesi / Pertemuan Ke-</label>
                        <input type="number" name="sesi" min="1" max="10" required
                               class="w-full mt-1 border border-gray-200 rounded-lg px-3 py-2 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="text-xs font-medium text-gray-500">Alasan</label>
                        <input type="text" name="alasan" required maxlength="255"
                               class="w-full mt-1 border border-gray-200 rounded-lg px-3 py-2 text-sm"
                               placeholder="Contoh: Izin sakit">
                    </div>
                    <div class="sm:col-span-2">
                        <button type="submit" class="bg-labsi-700 hover:bg-labsi-800 text-white text-sm font-semibold px-5 py-2 rounded-lg">
                            Ajukan Pengulangan
                        </button>
                    </div>
                </form>
            </div>

            <!-- tab daftar pengulangan (yg masih pending / diproses) -->
            <div data-tab-panel="aktif" class="bg-white rounded-2xl border border-gray-100 overflow-x-auto">
                <table class="w-full text-sm min-w-[900px]">
                    <thead>
                        <tr class="text-left text-gray-400 text-xs uppercase border-b border-gray-100">
                            <th class="px-5 py-3">No</th>
                            <th class="px-5 py-3">Mata Kuliah</th>
                            <th class="px-5 py-3">Sesi</th>
                            <th class="px-5 py-3">Alasan</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3">Dilakukan Bareng Kelas</th>
                            <th class="px-5 py-3">Jadwal Pengulangan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        <?php foreach ($pengulangan_aktif as $index => $item_pengulangan): ?>
                            <tr>
                                <td class="px-5 py-3 text-gray-500"><?= $index + 1 ?></td>
                                <td class="px-5 py-3 font-medium text-gray-700"><?= htmlspecialchars($item_pengulangan['nama_matkul']) ?></td>
                                <td class="px-5 py-3 text-gray-500">Sesi <?= $item_pengulangan['sesi'] ?></td>
                                <td class="px-5 py-3 text-gray-500"><?= htmlspecialchars($item_pengulangan['alasan']) ?></td>
                                <td class="px-5 py-3">
                                    <span class="badge badge-<?= strtolower($item_pengulangan['status']) ?>"><?= $item_pengulangan['status'] ?></span>
                                </td>
                                <td class="px-5 py-3 font-medium text-gray-700">
                                    <?php if ($item_pengulangan['kelas_pengulangan']): ?>
                                        <?= htmlspecialchars($item_pengulangan['kelas_pengulangan']) ?>
                                    <?php else: ?>
                                        <span class="text-gray-300 font-normal">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-5 py-3 text-gray-500">
                                    <?php if ($item_pengulangan['kelas_pengulangan'] && $item_pengulangan['jadwal_hari']): ?>
                                        <?= htmlspecialchars($item_pengulangan['jadwal_hari']) ?>, <?= htmlspecialchars($item_pengulangan['jadwal_waktu']) ?>
                                        <span class="block text-[11px] text-gray-400"><?= htmlspecialchars($item_pengulangan['jadwal_lab']) ?></span>
                                    <?php else: ?>
                                        <span class="text-gray-300">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <?php if (empty($pengulangan_aktif)): ?>
                            <tr><td colspan="7" class="text-center text-gray-400 py-6">Belum ada pengajuan pengulangan.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- tab riwayat (yg udah selesai / ditolak) -->
            <div data-tab-panel="riwayat" class="hidden bg-white rounded-2xl border border-gray-100 overflow-x-auto">
                <table class="w-full text-sm min-w-[900px]">
                    <thead>
                        <tr class="text-left text-gray-400 text-xs uppercase border-b border-gray-100">
                            <th class="px-5 py-3">No</th>
                            <th class="px-5 py-3">Mata Kuliah</th>
                            <th class="px-5 py-3">Sesi</th>
                            <th class="px-5 py-3">Alasan</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3">Dilakukan Bareng Kelas</th>
                            <th class="px-5 py-3">Jadwal Pengulangan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        <?php foreach ($pengulangan_riwayat as $index => $item_pengulangan): ?>
                            <tr>
                                <td class="px-5 py-3 text-gray-500"><?= $index + 1 ?></td>
                                <td class="px-5 py-3 font-medium text-gray-700"><?= htmlspecialchars($item_pengulangan['nama_matkul']) ?></td>
                                <td class="px-5 py-3 text-gray-500">Sesi <?= $item_pengulangan['sesi'] ?></td>
                                <td class="px-5 py-3 text-gray-500"><?= htmlspecialchars($item_pengulangan['alasan']) ?></td>
                                <td class="px-5 py-3">
                                    <span class="badge badge-<?= strtolower($item_pengulangan['status']) ?>"><?= $item_pengulangan['status'] ?></span>
                                </td>
                                <td class="px-5 py-3 font-medium text-gray-700">
                                    <?php if ($item_pengulangan['kelas_pengulangan']): ?>
                                        <?= htmlspecialchars($item_pengulangan['kelas_pengulangan']) ?>
                                    <?php else: ?>
                                        <span class="text-gray-300 font-normal">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-5 py-3 text-gray-500">
                                    <?php if ($item_pengulangan['kelas_pengulangan'] && $item_pengulangan['jadwal_hari']): ?>
                                        <?= htmlspecialchars($item_pengulangan['jadwal_hari']) ?>, <?= htmlspecialchars($item_pengulangan['jadwal_waktu']) ?>
                                        <span class="block text-[11px] text-gray-400"><?= htmlspecialchars($item_pengulangan['jadwal_lab']) ?></span>
                                    <?php else: ?>
                                        <span class="text-gray-300">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <?php if (empty($pengulangan_riwayat)): ?>
                            <tr><td colspan="7" class="text-center text-gray-400 py-6">Anda tidak memiliki riwayat pengulangan.</td></tr>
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
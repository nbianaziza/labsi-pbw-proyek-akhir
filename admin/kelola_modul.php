<?php
/* sekarang upload modul & soal LP/LA dilakukan aslab (liat
   aslab/materi.php & aslab/kelola_soal.php), bukan admin lagi.
   halaman ini jadi tempat admin liat & download semua modul + soal
   LP/LA yg udah diupload aslab, dari semua tingkat & semua kelas
   sekaligus (beda sama mahasiswa yg cuma liat punya kelas/matkul
   dia sendiri lewat modul.php). ada filter tingkat biar daftarnya
   ga kepanjangan */
require_once '../includes/auth_check.php';
proteksi_role(['admin']);
require_once '../config/database.php';

$base = '../';
$page_title = 'Modul & Soal LP/LA - LabSI Admin';
$active_page = 'modul';
$page_heading = 'Modul & Soal LP/LA';

$tingkat_filter = isset($_GET['tingkat']) ? (int)$_GET['tingkat'] : 0;

$sql_modul = "SELECT m.*, mk.nama_matkul, mk.tingkat FROM modul m
    JOIN mata_kuliah mk ON mk.id = m.mata_kuliah_id";
$sql_soal = "SELECT s.*, mk.nama_matkul, mk.tingkat FROM soal_lp_la s
    JOIN mata_kuliah mk ON mk.id = s.mata_kuliah_id";

if ($tingkat_filter > 0) {
    $stmt = $pdo->prepare($sql_modul . " WHERE mk.tingkat = :tingkat ORDER BY m.tanggal_upload DESC");
    $stmt->execute(['tingkat' => $tingkat_filter]);
    $daftar_modul = $stmt->fetchAll();

    $stmt = $pdo->prepare($sql_soal . " WHERE mk.tingkat = :tingkat ORDER BY s.tanggal_upload DESC");
    $stmt->execute(['tingkat' => $tingkat_filter]);
    $daftar_soal_lp_la = $stmt->fetchAll();
} else {
    $daftar_modul = $pdo->query($sql_modul . " ORDER BY m.tanggal_upload DESC")->fetchAll();
    $daftar_soal_lp_la = $pdo->query($sql_soal . " ORDER BY s.tanggal_upload DESC")->fetchAll();
}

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
                <p class="text-sm text-gray-500 mb-3">
                    Modul dan soal LP/LA diupload oleh aslab. Admin bisa lihat & download semuanya
                    dari semua tingkat dan semua kelas di sini.
                </p>
                <form method="GET" class="flex items-center gap-2">
                    <label class="text-xs font-medium text-gray-500">Filter Tingkat:</label>
                    <select name="tingkat" onchange="this.form.submit()" class="border border-gray-200 rounded-lg px-3 py-2 text-sm">
                        <option value="0" <?= $tingkat_filter === 0 ? 'selected' : '' ?>>Semua Tingkat</option>
                        <option value="1" <?= $tingkat_filter === 1 ? 'selected' : '' ?>>Tingkat 1</option>
                        <option value="2" <?= $tingkat_filter === 2 ? 'selected' : '' ?>>Tingkat 2</option>
                        <option value="3" <?= $tingkat_filter === 3 ? 'selected' : '' ?>>Tingkat 3</option>
                    </select>
                </form>
            </div>

            <div class="bg-white rounded-2xl border border-gray-100 divide-y divide-gray-50">
                <p class="font-semibold text-gray-800 p-5 pb-0">📘 Modul Praktikum</p>
                <?php foreach ($daftar_modul as $item_modul): ?>
                    <div class="p-5 flex items-center gap-4">
                        <div class="h-10 w-10 rounded-xl bg-labsi-50 flex items-center justify-center shrink-0 text-lg">📘</div>
                        <div class="flex-1">
                            <p class="text-xs font-semibold text-labsi-700 mb-1">Tingkat <?= $item_modul['tingkat'] ?> · <?= htmlspecialchars($item_modul['nama_matkul']) ?></p>
                            <p class="font-medium text-gray-800 text-sm"><?= htmlspecialchars($item_modul['judul']) ?></p>
                            <p class="text-xs text-gray-500"><?= htmlspecialchars($item_modul['pertemuan']) ?></p>
                            <p class="text-[11px] text-gray-400"><?= date('d M Y', strtotime($item_modul['tanggal_upload'])) ?></p>
                        </div>
                        <a href="<?= $base . htmlspecialchars($item_modul['file_path'] ?? '#') ?>" download
                           class="h-9 w-9 rounded-lg bg-labsi-100 text-labsi-700 flex items-center justify-center hover:bg-labsi-700 hover:text-white transition shrink-0">⬇️</a>
                    </div>
                <?php endforeach; ?>

                <?php if (empty($daftar_modul)): ?>
                    <p class="p-5 text-sm text-gray-400 text-center">Belum ada modul yang diupload aslab.</p>
                <?php endif; ?>
            </div>

            <div class="bg-white rounded-2xl border border-gray-100 divide-y divide-gray-50">
                <p class="font-semibold text-gray-800 p-5 pb-0">📄 Soal Laporan Pendahuluan & Laporan Akhir</p>
                <?php foreach ($daftar_soal_lp_la as $item_soal): ?>
                    <div class="p-5 flex items-center gap-4">
                        <div class="h-10 w-10 rounded-xl bg-labsi-50 flex items-center justify-center shrink-0 text-lg">📄</div>
                        <div class="flex-1">
                            <p class="text-xs font-semibold text-labsi-700 mb-1">
                                Tingkat <?= $item_soal['tingkat'] ?> · Kelas <?= htmlspecialchars($item_soal['kelas'] ?? '-') ?> ·
                                <?= htmlspecialchars($item_soal['nama_matkul']) ?> · <?= $label_kategori[$item_soal['kategori']] ?>
                            </p>
                            <p class="font-medium text-gray-800 text-sm"><?= htmlspecialchars($item_soal['judul']) ?></p>
                            <p class="text-[11px] text-gray-400"><?= htmlspecialchars($item_soal['pertemuan'] ?? '-') ?> · <?= date('d M Y', strtotime($item_soal['tanggal_upload'])) ?></p>
                        </div>
                        <a href="<?= $base . htmlspecialchars($item_soal['file_path'] ?? '#') ?>" download
                           class="h-9 w-9 rounded-lg bg-labsi-100 text-labsi-700 flex items-center justify-center hover:bg-labsi-700 hover:text-white transition shrink-0">⬇️</a>
                    </div>
                <?php endforeach; ?>

                <?php if (empty($daftar_soal_lp_la)): ?>
                    <p class="p-5 text-sm text-gray-400 text-center">Belum ada soal LP/LA yang dikirim aslab.</p>
                <?php endif; ?>
            </div>
        </main>
    </div>
</div>
<?php include '../includes/footer_app.php'; ?>
</body>
</html>
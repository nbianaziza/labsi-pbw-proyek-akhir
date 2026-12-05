<?php
/* admin pilih kelas -> sistem deteksi tingkat dari nama kelas (misal 3KA32 = tingkat 3) -> tampil daftar mahasiswa kelas itu dengan kolom npm, nama, rata-rata (dari semua materi di tingkatnya, otomatis), status, dan selengkapnya (tabel nilai per materi). admin cuma bisa liat - yg bisa tambah/edit nilai adalah aslab
 (liat aslab/nilai.php) */
    
require_once '../includes/auth_check.php';
proteksi_role(['admin']);
require_once '../config/database.php';

$base = '../';
$page_title = 'Rekap Nilai - LabSI Admin';
$active_page = 'nilai';
$page_heading = 'Rekap Nilai Praktikum';

$daftar_kelas = $pdo->query("SELECT DISTINCT kelas FROM users
    WHERE kelas IS NOT NULL AND kelas != '' ORDER BY kelas")->fetchAll(PDO::FETCH_COLUMN);

$kelas_dipilih = $_GET['kelas'] ?? '';
$tingkat_terdeteksi = $kelas_dipilih !== '' ? deteksi_tingkat($kelas_dipilih) : 0;

$daftar_mahasiswa = [];
if ($kelas_dipilih !== '') {
    $stmt = $pdo->prepare("SELECT npm, nama FROM users
        WHERE kelas = :kelas AND role = 'mahasiswa' ORDER BY nama");
    $stmt->execute(['kelas' => $kelas_dipilih]);
    $daftar_mahasiswa = $stmt->fetchAll();
}

$url_detail = 'rekap_nilai_detail.php';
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
                <form method="GET" class="flex flex-wrap items-center gap-3">
                    <div>
                        <label class="text-xs font-medium text-gray-500 block mb-1">Kelas</label>
                        <select name="kelas" onchange="this.form.submit()" class="border border-gray-200 rounded-lg px-3 py-2 text-sm">
                            <option value="">-- Pilih Kelas --</option>
                            <?php foreach ($daftar_kelas as $item_kelas): ?>
                                <option value="<?= htmlspecialchars($item_kelas) ?>" <?= $item_kelas === $kelas_dipilih ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($item_kelas) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php if ($tingkat_terdeteksi > 0): ?>
                        <p class="text-xs text-gray-400 self-end pb-2">Tingkat <?= $tingkat_terdeteksi ?> terdeteksi dari nama kelas.</p>
                    <?php endif; ?>
                    <?php if ($kelas_dipilih !== '' && !empty($daftar_mahasiswa)): ?>
                        <a href="rekap_nilai_export.php?kelas=<?= urlencode($kelas_dipilih) ?>"
                           class="self-end mb-[1px] bg-labsi-50 hover:bg-labsi-100 text-labsi-700 text-xs font-semibold px-4 py-2.5 rounded-lg">
                            ⬇️ Export CSV (Excel)
                        </a>
                    <?php endif; ?>
                </form>
            </div>

            <?php if ($kelas_dipilih === ''): ?>
                <p class="text-sm text-gray-400">Pilih kelas dulu buat lihat nilai mahasiswanya.</p>
            <?php elseif (empty($daftar_mahasiswa)): ?>
                <div class="bg-white rounded-2xl border border-gray-100 p-8 text-center">
                    <p class="text-sm font-semibold text-gray-500">Mahasiswa tidak tersedia</p>
                    <p class="text-xs text-gray-400 mt-1">Belum ada mahasiswa kelas <?= htmlspecialchars($kelas_dipilih) ?>.</p>
                </div>
            <?php else: ?>
                <p class="text-xs text-gray-400">
                    Rata-rata dihitung otomatis dari semua materi di tingkat ini, berdasarkan nilai yang sudah diinput aslab.
                    Klik <strong>Selengkapnya</strong> buat lihat nilai per materi.
                </p>
                <?php include '../includes/nilai_daftar_tabel.php'; ?>
            <?php endif; ?>
        </main>
    </div>
</div>
<?php include '../includes/footer_app.php'; ?>
</body>
</html>
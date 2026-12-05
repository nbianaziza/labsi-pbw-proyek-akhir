<?php
/* form tambah/edit nilai 1 mahasiswa buat 1 materi di 1 pertemuan (minggu). kolom yg muncul tergantung pertemuannya, sesuai pola_nilai_mingguan() di config/database.php, misal tingkat 3: minggu 1 -> LP (+ quiz otomatis) | minggu 2 -> LP, LA | minggu 3 -> LA, ujian. disimpan di tabel nilai_pertemuan pake 
INSERT ... ON DUPLICATE KEY
UPDATE, jadi aman buat nilai baru maupun edit nilai lama */
    
require_once '../includes/auth_check.php';
proteksi_role(['aslab']);
require_once '../config/database.php';

$base = '../';
$page_title = 'Form Nilai - LabSI Aslab';
$active_page = 'nilai';
$page_heading = 'Tambah / Edit Nilai';

$npm    = $_GET['npm'] ?? $_POST['npm'] ?? '';
$mk     = $_GET['matkul'] ?? $_POST['matkul'] ?? '';
$minggu = (int)($_GET['minggu'] ?? $_POST['minggu'] ?? 0);
$kelas  = $_GET['kelas'] ?? $_POST['kelas'] ?? '';

$url_detail = 'nilai_detail.php?npm=' . urlencode($npm) . '&kelas=' . urlencode($kelas);

if ($npm === '' || $mk === '' || $minggu < 1) {
    header('Location: nilai.php');
    exit;
}

/* validasi: mahasiswa ada, materi sesuai tingkatnya, minggu valid */
$stmt = $pdo->prepare("SELECT npm, nama, kelas FROM users WHERE npm = :npm AND role = 'mahasiswa'");
$stmt->execute(['npm' => $npm]);
$mahasiswa = $stmt->fetch();

$tingkat_mahasiswa = $mahasiswa ? deteksi_tingkat($mahasiswa['kelas']) : 0;

$stmt = $pdo->prepare('SELECT * FROM mata_kuliah WHERE id = :id AND tingkat = :tingkat');
$stmt->execute(['id' => $mk, 'tingkat' => $tingkat_mahasiswa]);
$matkul = $stmt->fetch();

$pola = pola_nilai_mingguan($tingkat_mahasiswa);

if (!$mahasiswa || !$matkul || !isset($pola[$minggu])) {
    header('Location: nilai.php');
    exit;
}

// komponen yg diinput aslab di pertemuan ini (LP minggu 1 dikecualiin, otomatis dari Latihan Soal)
$jenis_input = array_values(array_filter($pola[$minggu], fn($j) => !komponen_otomatis($minggu, $j)));
$ada_lp_otomatis = in_array('lp', $pola[$minggu], true) && komponen_otomatis($minggu, 'lp');
$label_jenis = ['lp' => 'Laporan Pendahuluan', 'la' => 'Laporan Akhir', 'ujian' => 'Ujian'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        /* semua komponen nilai disimpan dalam 1 transaksi: kalau salah satu gagal, tidak ada yang tersimpan setengah-setengah */
        $pdo->beginTransaction();
        $stmt = $pdo->prepare('INSERT INTO nilai_pertemuan (id, user_id, mata_kuliah_id, minggu_materi, jenis, nilai)
            VALUES (:id, :user_id, :mk, :minggu, :jenis, :nilai)
            ON DUPLICATE KEY UPDATE nilai = :nilai2');

        foreach ($jenis_input as $jenis) {
            /* nilai dibatasi 0-100 */
            $nilai = max(0, min(100, (int)($_POST[$jenis] ?? 0)));
            $stmt->execute([
                'id'      => buat_id_baru($pdo, 'nilai_pertemuan', 'NP'),
                'user_id' => $npm,
                'mk'      => $mk,
                'minggu'  => $minggu,
                'jenis'   => $jenis,
                'nilai'   => $nilai,
                'nilai2'  => $nilai,
            ]);
        }
        $pdo->commit();
        flash_set('sukses', 'Nilai berhasil disimpan.');
        header('Location: ' . $url_detail);
        exit;
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash_set('galat', pesan_galat_db($e, 'Nilai gagal disimpan. Silakan coba lagi.'));
        header('Location: nilai_form.php?npm=' . urlencode($npm) . '&matkul=' . urlencode($mk) . '&minggu=' . $minggu . '&kelas=' . urlencode($kelas));
        exit;
    }
}

// nilai yg udah tersimpan (buat isi form pas edit) 
$stmt = $pdo->prepare('SELECT jenis, nilai FROM nilai_pertemuan
    WHERE user_id = :npm AND mata_kuliah_id = :mk AND minggu_materi = :minggu');
$stmt->execute(['npm' => $npm, 'mk' => $mk, 'minggu' => $minggu]);
$nilai_sekarang = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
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
            <div class="bg-white rounded-2xl border border-gray-100 p-6 max-w-lg">
                <p class="font-semibold text-gray-800 mb-1"><?= htmlspecialchars($mahasiswa['nama']) ?></p>
                <p class="text-xs text-gray-400 mb-5">
                    NPM <?= htmlspecialchars($npm) ?> · <?= htmlspecialchars($matkul['nama_matkul']) ?> · Minggu <?= $minggu ?>
                </p>

                <form method="POST" class="grid sm:grid-cols-2 gap-4">
<?= csrf_field() ?>
                    <input type="hidden" name="npm" value="<?= htmlspecialchars($npm) ?>">
                    <input type="hidden" name="matkul" value="<?= htmlspecialchars($mk) ?>">
                    <input type="hidden" name="minggu" value="<?= $minggu ?>">
                    <input type="hidden" name="kelas" value="<?= htmlspecialchars($kelas) ?>">

                    <?php foreach ($jenis_input as $jenis): ?>
                        <div>
                            <label class="text-xs font-medium text-gray-500"><?= $label_jenis[$jenis] ?></label>
                            <input type="number" min="0" max="100" name="<?= $jenis ?>" required
                                   value="<?= isset($nilai_sekarang[$jenis]) ? (int)$nilai_sekarang[$jenis] : '' ?>"
                                   class="w-full mt-1 border border-gray-200 rounded-lg px-3 py-2 text-sm">
                        </div>
                    <?php endforeach; ?>

                    <?php if ($ada_lp_otomatis): ?>
                        <div>
                            <label class="text-xs font-medium text-gray-500">Laporan Pendahuluan (otomatis)</label>
                            <?php $lp_tampil = nilai_lp_otomatis($pdo, $npm, $mk); ?>
                            <input type="text" readonly
                                   value="<?= $lp_tampil !== null ? (int)$lp_tampil : 'Belum mengerjakan latihan soal' ?>"
                                   class="w-full mt-1 border border-gray-200 bg-gray-50 text-gray-500 rounded-lg px-3 py-2 text-sm cursor-not-allowed">
                            <p class="text-[11px] text-gray-400 mt-1">Diambil otomatis dari hasil Latihan Soal mahasiswa.</p>
                        </div>
                    <?php endif; ?>

                    <div class="sm:col-span-2 flex gap-3">
                        <button type="submit" class="bg-labsi-700 hover:bg-labsi-800 text-white text-sm font-semibold px-5 py-2 rounded-lg">
                            Simpan Nilai
                        </button>
                        <a href="<?= $url_detail ?>" class="text-sm text-gray-400 self-center">Batal</a>
                    </div>
                </form>
            </div>
        </main>
    </div>
</div>
<?php include '../includes/footer_app.php'; ?>
</body>
</html>
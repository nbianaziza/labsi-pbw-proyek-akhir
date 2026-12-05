<?php
/* halaman latihan soal mahasiswa.
   - tanpa parameter: tampil daftar matkul buat latihan + riwayat skor
   - dengan ?mulai=ID: tampil soal-soal latihan matkul itu
   jawaban dikirim (POST) ke latihan_process.php buat dinilai */
require_once '../includes/auth_check.php';
proteksi_role(['mahasiswa']);
require_once '../config/database.php';

$base = '../';
$page_title = 'Latihan Soal - LabSI';
$active_page = 'latihan';
$page_heading = 'Latihan Soal';
$user_id = $_SESSION['user_id'];

$hasil_flash = $_SESSION['latihan_hasil'] ?? null;
unset($_SESSION['latihan_hasil']);

$mulai_id = trim($_GET['mulai'] ?? '');

if ($mulai_id !== '') {
    // pastiin mahasiswa terdaftar di matkul ini 
    $stmt = $pdo->prepare("SELECT mk.* FROM mata_kuliah mk
        JOIN enrollments e ON e.mata_kuliah_id = mk.id
        WHERE mk.id = :mk AND e.user_id = :uid");
    $stmt->execute(['mk' => $mulai_id, 'uid' => $user_id]);
    $matkul_dipilih = $stmt->fetch();

    /* latihan cuma boleh dikerjakan 1 kali per mata kuliah. kalau sudah ada hasilnya, form tidak dibuka (dicek di server, bukan cuma disembunyikan tombolnya) */
    if ($matkul_dipilih) {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM hasil_latihan WHERE user_id = :uid AND mata_kuliah_id = :mk');
        $stmt->execute(['uid' => $user_id, 'mk' => $mulai_id]);
        if ((int)$stmt->fetchColumn() > 0) {
            flash_set('galat', 'Latihan ' . $matkul_dipilih['nama_matkul'] . ' sudah pernah kamu kerjakan dan hanya bisa dikerjakan satu kali. Kalau perlu mengulang, hubungi aslab.');
            header('Location: latihan.php');
            exit;
        }
        $stmt = $pdo->prepare('SELECT * FROM soal WHERE mata_kuliah_id = :mk ORDER BY id');
        $stmt->execute(['mk' => $mulai_id]);
        $daftar_soal = $stmt->fetchAll();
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

            <?php if ($hasil_flash): ?>
                <div class="bg-labsi-700 text-white rounded-2xl p-5 mb-5">
                    <p class="text-sm text-labsi-100 mb-1">Hasil Latihan - <?= htmlspecialchars($hasil_flash['nama_matkul']) ?></p>
                    <p class="text-2xl font-bold mb-3">Skor: <?= $hasil_flash['skor'] ?> / <?= $hasil_flash['total'] ?></p>
                    <div class="flex flex-wrap gap-3 text-sm">
                        <span class="bg-white/15 rounded-lg px-3 py-1.5">✅ Benar: <strong><?= $hasil_flash['skor'] ?></strong></span>
                        <span class="bg-white/15 rounded-lg px-3 py-1.5">❌ Salah: <strong><?= $hasil_flash['salah'] ?? ($hasil_flash['total'] - $hasil_flash['skor']) ?></strong></span>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($mulai_id !== '' && !empty($matkul_dipilih)): ?>

                <!-- form pengerjaan soal -->
                <p class="text-gray-500 text-sm mb-4">Latihan Soal - <?= htmlspecialchars($matkul_dipilih['nama_matkul']) ?></p>

                <?php if (empty($daftar_soal)): ?>
                    <div class="bg-white rounded-2xl border border-gray-100 p-5 text-sm text-gray-400 text-center">
                        Belum ada soal latihan untuk mata kuliah ini.
                    </div>
                <?php else: ?>
                    <!-- novalidate + data-latihan-form: cek soal yg belum dijawab
                         ditangani js/main.js (otomatis loncat ke soal kosong pertama) -->
                    <form action="latihan_process.php" method="POST" class="space-y-4" novalidate data-latihan-form>
<?= csrf_field() ?>
                        <input type="hidden" name="mata_kuliah_id" value="<?= $matkul_dipilih['id'] ?>">

                        <?php foreach ($daftar_soal as $index => $soal): ?>
                            <div class="bg-white rounded-2xl border border-gray-100 p-5" data-soal-card>
                                <p class="font-medium text-gray-800 text-sm mb-3">
                                    <?= $index + 1 ?>. <?= htmlspecialchars($soal['pertanyaan']) ?>
                                </p>
                                <div class="space-y-2">
                                    <?php foreach (['A', 'B', 'C', 'D'] as $opsi): ?>
                                        <label class="block">
                                            <input type="radio" name="jawaban[<?= $soal['id'] ?>]" value="<?= $opsi ?>"
                                                   class="opsi-input">
                                            <span class="opsi-box">
                                                <span class="opsi-huruf"><?= $opsi ?></span>
                                                <span><?= htmlspecialchars($soal['pilihan_' . strtolower($opsi)]) ?></span>
                                            </span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                                <p class="hidden text-xs font-semibold text-red-500 mt-3" data-soal-peringatan>Soal ini belum dijawab.</p>
                            </div>
                        <?php endforeach; ?>

                        <p class="hidden text-sm font-semibold text-red-500" data-latihan-pesan></p>

                        <button type="submit"
                                class="bg-labsi-700 hover:bg-labsi-800 text-white text-sm font-semibold px-6 py-2.5 rounded-lg">
                            Kumpulkan Jawaban
                        </button>
                        <a href="latihan.php" class="text-sm text-gray-400 ml-3">Batal</a>
                    </form>
                <?php endif; ?>

            <?php else: ?>

                <!-- daftar matkul latihan -->
                <p class="text-gray-500 text-sm mb-4">Pilih mata kuliah untuk mulai latihan soal. Tiap mata kuliah hanya bisa dikerjakan satu kali.</p>

                <?php
                $stmt = $pdo->prepare("SELECT mk.*,
                        (SELECT COUNT(*) FROM soal s WHERE s.mata_kuliah_id = mk.id) AS jumlah_soal,
                        (SELECT CONCAT(hl.skor, ' / ', hl.total_soal) FROM hasil_latihan hl WHERE hl.mata_kuliah_id = mk.id AND hl.user_id = :uid2 ORDER BY hl.tanggal DESC, hl.id DESC LIMIT 1) AS hasil_sebelumnya
                    FROM mata_kuliah mk
                    JOIN enrollments e ON e.mata_kuliah_id = mk.id
                    WHERE e.user_id = :uid");
                $stmt->execute(['uid' => $user_id, 'uid2' => $user_id]);
                $daftar_matkul = $stmt->fetchAll();
                ?>
                <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
                    <?php foreach ($daftar_matkul as $matkul): ?>
                        <div class="card-hover bg-white rounded-2xl p-5 border border-gray-100">
                            <div class="h-9 w-9 rounded-lg bg-labsi-100 flex items-center justify-center mb-3">📝</div>
                            <p class="font-semibold text-gray-800 text-sm mb-1"><?= htmlspecialchars($matkul['nama_matkul']) ?></p>
                            <p class="text-xs text-gray-400 mb-3"><?= (int)$matkul['jumlah_soal'] ?> soal tersedia</p>
                            <?php if ($matkul['hasil_sebelumnya'] !== null): ?>
                                <span class="inline-block bg-gray-100 text-gray-500 text-xs font-semibold px-4 py-2 rounded-lg">
                                    Sudah dikerjakan - skor <?= htmlspecialchars($matkul['hasil_sebelumnya']) ?>
                                </span>
                            <?php else: ?>
                                <a href="latihan.php?mulai=<?= $matkul['id'] ?>"
                                   class="inline-block bg-labsi-700 hover:bg-labsi-800 text-white text-xs font-semibold px-4 py-2 rounded-lg">
                                    Mulai Latihan
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>

                    <?php if (empty($daftar_matkul)): ?>
                        <p class="text-sm text-gray-400">Belum ada mata kuliah yang bisa dilatih.</p>
                    <?php endif; ?>
                </div>

                <div class="bg-white rounded-2xl border border-gray-100 p-5">
                    <p class="font-semibold text-gray-800 mb-3">Riwayat Latihan</p>
                    <?php
                    $stmt = $pdo->prepare("SELECT hl.*, mk.nama_matkul FROM hasil_latihan hl
                        JOIN mata_kuliah mk ON mk.id = hl.mata_kuliah_id
                        WHERE hl.user_id = :uid ORDER BY hl.tanggal DESC");
                    $stmt->execute(['uid' => $user_id]);
                    $riwayat = $stmt->fetchAll();
                    ?>
                    <div class="divide-y divide-gray-50">
                        <?php foreach ($riwayat as $item_riwayat): ?>
                            <div class="py-3 flex items-center justify-between">
                                <div>
                                    <p class="text-sm font-medium text-gray-700"><?= htmlspecialchars($item_riwayat['nama_matkul']) ?></p>
                                    <p class="text-xs text-gray-400"><?= date('d M Y H:i', strtotime($item_riwayat['tanggal'])) ?></p>
                                </div>
                                <span class="text-sm font-bold text-labsi-700"><?= $item_riwayat['skor'] ?> / <?= $item_riwayat['total_soal'] ?></span>
                            </div>
                        <?php endforeach; ?>

                        <?php if (empty($riwayat)): ?>
                            <p class="text-sm text-gray-400 text-center py-3">Belum ada riwayat latihan.</p>
                        <?php endif; ?>
                    </div>
                </div>

            <?php endif; ?>
        </main>
    </div>
</div>
<?php include '../includes/footer_app.php'; ?>
</body>
</html>
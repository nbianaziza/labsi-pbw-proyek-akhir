<?php
/* "selengkapnya" nilai satu mahasiswa: satu tabel per materi (sesuai tingkatnya), isinya baris per minggu + rata-rata materi di bawahnya.aslab input nilai lewat tombol tambah/edit nilai di tiap baris (buka aslab/nilai_form.php). kolom quiz keisi otomatis */
    
require_once '../includes/auth_check.php';
proteksi_role(['aslab']);
require_once '../config/database.php';

$base = '../';
$page_title = 'Detail Nilai - LabSI Aslab';
$active_page = 'nilai';
$page_heading = 'Detail Nilai Mahasiswa';

$npm = $_GET['npm'] ?? '';
$kelas_dipilih = $_GET['kelas'] ?? '';

$stmt = $pdo->prepare("SELECT npm, nama, kelas FROM users WHERE npm = :npm AND role = 'mahasiswa'");
$stmt->execute(['npm' => $npm]);
$mahasiswa = $stmt->fetch();

if (!$mahasiswa) {
    header('Location: nilai.php');
    exit;
}

$tingkat_mahasiswa = deteksi_tingkat($mahasiswa['kelas']);
$detail = ambil_detail_nilai($pdo, $mahasiswa['npm'], $tingkat_mahasiswa);

$bisa_edit = true;
$url_form = 'nilai_form.php?npm=' . urlencode($mahasiswa['npm']) . '&kelas=' . urlencode($kelas_dipilih);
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
            <a href="nilai.php?kelas=<?= urlencode($kelas_dipilih) ?>" class="text-xs font-semibold text-labsi-700">← Kembali ke daftar mahasiswa</a>

            <div class="bg-white rounded-2xl border border-gray-100 p-5 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="font-semibold text-gray-800"><?= htmlspecialchars($mahasiswa['nama']) ?></p>
                    <p class="text-xs text-gray-400">NPM <?= htmlspecialchars($mahasiswa['npm']) ?> · Kelas <?= htmlspecialchars($mahasiswa['kelas'] ?? '-') ?> · Tingkat <?= $tingkat_mahasiswa ?></p>
                </div>
                <div class="text-right">
                    <p class="text-xs text-gray-400">Rata-rata semua materi</p>
                    <p class="text-xl font-bold text-labsi-700"><?= $detail['rata_semua'] !== null ? $detail['rata_semua'] : '-' ?></p>
                    <?php if ($detail['status']): ?>
                        <span class="badge <?= $detail['status']['lulus'] ? 'badge-lulus' : 'badge-tidak-lulus' ?>"><?= $detail['status']['label'] ?></span>
                    <?php endif; ?>
                </div>
            </div>

            <p class="text-xs text-gray-400">
                Tanda <strong>-</strong> = nilai belum masuk. Kotak abu-abu = komponen itu tidak dinilai di minggu tersebut.
                Nilai <strong>Laporan Pendahuluan minggu 1</strong> terisi otomatis dari hasil Latihan Soal terakhir mahasiswa, jadi aslab cukup menginput komponen lainnya.
            </p>

            <?php include '../includes/nilai_detail_tabel.php'; ?>
        </main>
    </div>
</div>
<?php include '../includes/footer_app.php'; ?>
</body>
</html>
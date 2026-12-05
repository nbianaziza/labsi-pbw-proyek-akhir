<?php
/* reset latihan soal 1 mahasiswa untuk 1 mata kuliah (hapus hasilnya supaya bisa dikerjakan ulang satu kali lagi).
   cuma lewat POST + token CSRF, khusus aslab. nilai LP minggu 1 otomatis kembali kosong sampai mahasiswa mengerjakan lagi */
require_once '../includes/auth_check.php';
proteksi_role(['aslab']);
require_once '../config/database.php';

$npm    = trim($_POST['npm'] ?? '');
$kelas  = trim($_POST['kelas'] ?? '');
$matkul = trim($_POST['matkul'] ?? '');
$balik  = 'nilai_detail.php?npm=' . urlencode($npm) . '&kelas=' . urlencode($kelas);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || $npm === '' || $matkul === '') {
    header('Location: nilai.php');
    exit;
}

try {
    $stmt = $pdo->prepare('DELETE FROM hasil_latihan WHERE user_id = :npm AND mata_kuliah_id = :mk');
    $stmt->execute(['npm' => $npm, 'mk' => $matkul]);
    if ($stmt->rowCount() > 0) {
        flash_set('sukses', 'Latihan berhasil direset. Mahasiswa bisa mengerjakannya lagi satu kali.');
    } else {
        flash_set('galat', 'Mahasiswa ini belum mengerjakan latihan tersebut.');
    }
} catch (PDOException $e) {
    flash_set('galat', pesan_galat_db($e, 'Latihan gagal direset. Silakan coba lagi.'));
}
header('Location: ' . $balik);
exit;

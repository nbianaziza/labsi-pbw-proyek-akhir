<?php
// Menyimpan pengajuan pengulangan praktikum baru ke database.

require_once '../includes/auth_check.php';
proteksi_role(['mahasiswa']);
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: pengulangan.php');
    exit;
}

$user_id        = $_SESSION['user_id'];
$mata_kuliah_id = trim($_POST['mata_kuliah_id'] ?? '');
$sesi           = (int)($_POST['sesi'] ?? 0);
$alasan         = trim($_POST['alasan'] ?? '');

try {
    // Pastikan mata kuliah yang dipilih memang sesuai tingkat mahasiswa
    // (jaga-jaga kalau form diakali). Kalau tingkat tidak terdeteksi, dilewati.
    $stmt = $pdo->prepare('SELECT kelas FROM users WHERE npm = :npm');
    $stmt->execute(['npm' => $user_id]);
    $tingkat_saya = deteksi_tingkat($stmt->fetchColumn() ?: null);

    $matkul_sesuai_tingkat = true;
    if ($tingkat_saya > 0) {
        $stmt = $pdo->prepare('SELECT 1 FROM mata_kuliah WHERE id = :id AND tingkat = :tingkat');
        $stmt->execute(['id' => $mata_kuliah_id, 'tingkat' => $tingkat_saya]);
        $matkul_sesuai_tingkat = (bool)$stmt->fetchColumn();
    }

    if ($matkul_sesuai_tingkat && $mata_kuliah_id !== '' && $sesi > 0 && $alasan !== '') {
        $stmt = $pdo->prepare("INSERT INTO pengulangan (id, user_id, mata_kuliah_id, sesi, alasan, status, tanggal_pengajuan)
            VALUES (:id, :user_id, :mata_kuliah_id, :sesi, :alasan, 'Pending', CURDATE())");
        $stmt->execute([
            'id'             => buat_id_baru($pdo, 'pengulangan', 'PG'),
            'user_id'        => $user_id,
            'mata_kuliah_id' => $mata_kuliah_id,
            'sesi'           => $sesi,
            'alasan'         => $alasan,
        ]);
        $_SESSION['pengulangan_sukses'] = 'Pengajuan pengulangan berhasil dikirim, menunggu persetujuan aslab/admin.';
    } else {
        flash_set('galat', 'Pengajuan tidak valid. Pastikan mata kuliah, sesi, dan alasan sudah diisi dengan benar.');
    }
} catch (PDOException $e) {
    flash_set('galat', pesan_galat_db($e, 'Pengajuan pengulangan gagal dikirim. Silakan coba lagi.'));
}

header('Location: pengulangan.php');
exit;

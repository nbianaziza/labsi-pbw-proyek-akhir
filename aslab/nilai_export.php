<?php
/* download rekap nilai satu kelas (npm, nama, rata-rata, status) dalam bentuk CSV, bisa langsung dibuka di excel / google sheets. datanya sama kayak tabel di aslab/nilai.php, cuma dikirim jadi file. ini versi aslab dari admin/rekap_nilai_export.php, beda di proteksi role doang */
    
require_once '../includes/auth_check.php';
proteksi_role(['aslab']);
require_once '../config/database.php';

$kelas_dipilih = $_GET['kelas'] ?? '';
if ($kelas_dipilih === '') {
    header('Location: nilai.php');
    exit;
}

$tingkat_terdeteksi = deteksi_tingkat($kelas_dipilih);

$stmt = $pdo->prepare("SELECT npm, nama FROM users
    WHERE kelas = :kelas AND role = 'mahasiswa' ORDER BY nama");
$stmt->execute(['kelas' => $kelas_dipilih]);
$daftar_mahasiswa = $stmt->fetchAll();

if (empty($daftar_mahasiswa)) {
    header('Location: nilai.php?kelas=' . urlencode($kelas_dipilih));
    exit;
}

unduh_csv_rekap_nilai($pdo, $kelas_dipilih, $tingkat_terdeteksi, $daftar_mahasiswa);
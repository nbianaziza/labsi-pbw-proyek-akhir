<?php
/*Download rekap nilai satu kelas (NPM, Nama, Rata-rata, Status) dalam format CSV yang bisa langsung dibuka di Excel/Google Sheets.
Datanya sama persis dengan yang tampil di tabel admin/rekap_nilai.php, cuma dikirim jadi file, bukan HTML. */
require_once '../includes/auth_check.php';
proteksi_role(['admin']);
require_once '../config/database.php';

$kelas_dipilih = $_GET['kelas'] ?? '';
if ($kelas_dipilih === '') {
    header('Location: rekap_nilai.php');
    exit;
}

$tingkat_terdeteksi = deteksi_tingkat($kelas_dipilih);

$stmt = $pdo->prepare("SELECT npm, nama FROM users
    WHERE kelas = :kelas AND role = 'mahasiswa' ORDER BY nama");
$stmt->execute(['kelas' => $kelas_dipilih]);
$daftar_mahasiswa = $stmt->fetchAll();

if (empty($daftar_mahasiswa)) {
    header('Location: rekap_nilai.php?kelas=' . urlencode($kelas_dipilih));
    exit;
}

unduh_csv_rekap_nilai($pdo, $kelas_dipilih, $tingkat_terdeteksi, $daftar_mahasiswa);

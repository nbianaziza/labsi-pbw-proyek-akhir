<?php
/* nilai jawaban latihan soal yg dikirim dari latihan.php: cocokin jawaban mahasiswa sama kunci jawaban di database, simpan skor ke tabel hasil_latihan, terus hasilnya ditampilin lewat flash session di latihan.php */
require_once '../includes/auth_check.php';
proteksi_role(['mahasiswa']);
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: latihan.php');
    exit;
}

$user_id        = $_SESSION['user_id'];
$mata_kuliah_id = trim($_POST['mata_kuliah_id'] ?? '');
$jawaban_user   = $_POST['jawaban'] ?? [];

try {
    // pastiin mahasiswa terdaftar di matkul ini
    $stmt = $pdo->prepare("SELECT mk.nama_matkul FROM mata_kuliah mk
        JOIN enrollments e ON e.mata_kuliah_id = mk.id
        WHERE mk.id = :mk AND e.user_id = :uid");
    $stmt->execute(['mk' => $mata_kuliah_id, 'uid' => $user_id]);
    $matkul = $stmt->fetch();

    if (!$matkul) {
        header('Location: latihan.php');
        exit;
    }

    /* 1 kali saja per mata kuliah: tolak kalau hasilnya sudah ada */
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM hasil_latihan WHERE user_id = :uid AND mata_kuliah_id = :mk');
    $stmt->execute(['uid' => $user_id, 'mk' => $mata_kuliah_id]);
    if ((int)$stmt->fetchColumn() > 0) {
        redirect_flash('latihan.php', 'galat', 'Latihan ini sudah pernah kamu kerjakan dan hanya bisa dikerjakan satu kali.');
    }

    $stmt = $pdo->prepare('SELECT id, jawaban_benar FROM soal WHERE mata_kuliah_id = :mk');
    $stmt->execute(['mk' => $mata_kuliah_id]);
    $soal_list = $stmt->fetchAll();

    $skor = 0;
    $total = count($soal_list);

    foreach ($soal_list as $soal) {
        $jawaban_dipilih = $jawaban_user[$soal['id']] ?? null;
        if ($jawaban_dipilih === $soal['jawaban_benar']) {
            $skor++;
        }
    }

    $stmt = $pdo->prepare("INSERT INTO hasil_latihan (id, user_id, mata_kuliah_id, skor, total_soal)
        VALUES (:id, :uid, :mk, :skor, :total)");
    $stmt->execute([
        'id'    => buat_id_baru($pdo, 'hasil_latihan', 'HL'),
        'uid'   => $user_id,
        'mk'    => $mata_kuliah_id,
        'skor'  => $skor,
        'total' => $total,
    ]);
} catch (PDOException $e) {
    flash_set('galat', pesan_galat_db($e, 'Jawaban belum berhasil disimpan. Silakan coba kumpulkan lagi.'));
    header('Location: latihan.php');
    exit;
}

/* nilai Laporan Pendahuluan minggu 1 ga perlu disimpan terpisah, langsung dibaca dari hasil_latihan terakhir (liat nilai_lp_otomatis() di config/database.php). jadi begitu baris di atas kesimpen, nilainya otomatis muncul di tabel nilai aslab & admin */

$_SESSION['latihan_hasil'] = [
    'nama_matkul' => $matkul['nama_matkul'],
    'skor'        => $skor,
    'total'       => $total,
    'salah'       => $total - $skor,
];

header('Location: latihan.php');
exit;
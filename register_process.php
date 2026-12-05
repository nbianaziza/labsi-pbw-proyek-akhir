<?php
/* validasi & simpan pendaftaran akun mahasiswa baru:
   - NIM wajib diisi, cuma boleh angka, dan belum terdaftar
   - nama wajib diisi
   - email opsional, tapi kalau diisi harus format email valid
   - password minimal 8 karakter dan harus sama dengan konfirmasi
   kalau ada yg salah, balik ke register.php bareng pesan error per field dan input yg udah diisi (kecuali password). abis akun jadi, mahasiswa otomatis di-enroll (masuk tabel enrollments) ke semua matkul di tingkat kelasnya, biar langsung bisa liat jadwal/modul/latihan tanpa di-enroll manual sama admin */
require_once __DIR__ . '/includes/helpers.php'; // sekaligus menjalankan session + cek CSRF
require_once 'config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: register.php');
    exit;
}

$nim_nip             = trim($_POST['nim_nip'] ?? '');
$nama                = trim($_POST['nama'] ?? '');
$email               = trim($_POST['email'] ?? '');
$no_telp             = trim($_POST['no_telp'] ?? '');
$kelas               = trim($_POST['kelas'] ?? '');
$password            = $_POST['password'] ?? '';
$konfirmasi_password = $_POST['konfirmasi_password'] ?? '';

$errors = [];

/* validasi NIM */
if ($nim_nip === '') {
    $errors['nim_nip'] = 'NIM wajib diisi.';
} elseif (!ctype_digit($nim_nip)) {
    $errors['nim_nip'] = 'NIM hanya boleh berisi angka.';
} else {
    $stmt = $pdo->prepare('SELECT npm FROM users WHERE npm = :npm LIMIT 1');
    $stmt->execute(['npm' => $nim_nip]);
    if ($stmt->fetch()) {
        $errors['nim_nip'] = 'NIM ini sudah terdaftar. Silakan login atau gunakan NIM lain.';
    }
}

// validasi nama 
if ($nama === '') {
    $errors['nama'] = 'Nama lengkap wajib diisi.';
}

// validasi email (opsional) 
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = 'Format email tidak valid.';
}

// validasi no. telepon 
if ($no_telp === '') {
    $errors['no_telp'] = 'No. telepon wajib diisi.';
} elseif (!preg_match('/^[0-9+ -]{8,20}$/', $no_telp)) {
    $errors['no_telp'] = 'Format no. telepon tidak valid.';
}


// validasi password 
if ($password === '') {
    $errors['password'] = 'Password wajib diisi.';
} elseif (strlen($password) < 8) {
    $errors['password'] = 'Password minimal 8 karakter.';
}

if ($konfirmasi_password === '') {
    $errors['konfirmasi_password'] = 'Konfirmasi password wajib diisi.';
} elseif ($password !== '' && $password !== $konfirmasi_password) {
    $errors['konfirmasi_password'] = 'Konfirmasi password tidak sama dengan password.';
}

// kalau ada error, balik ke form 
if (!empty($errors)) {
    $_SESSION['register_errors'] = $errors;
    $_SESSION['register_old'] = [
        'nim_nip' => $nim_nip,
        'nama'    => $nama,
        'email'   => $email,
        'no_telp' => $no_telp,
        'kelas'   => $kelas,
    ];
    header('Location: register.php');
    exit;
}

// simpan akun baru + enroll otomatis dalam 1 transaksi: kalau salah satu gagal, semuanya dibatalkan (rollback) supaya tidak ada akun setengah jadi.
// npm jadi primary key tabel users, jadi diisi langsung dari NIM yg diketik (bukan auto-increment)
try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("INSERT INTO users (npm, nama, email, no_telp, password, role, kelas)
        VALUES (:npm, :nama, :email, :no_telp, :password, 'mahasiswa', :kelas)");
    $stmt->execute([
        'npm'     => $nim_nip,
        'nama'    => $nama,
        'email'   => $email !== '' ? $email : null,
        'no_telp' => $no_telp,
        'password'=> password_hash($password, PASSWORD_DEFAULT),
        'kelas'   => $kelas !== '' ? $kelas : null,
    ]);

    /* auto-enroll ke semua matkul di tingkat kelas ini. kelas nentuin tingkat (misal 3KA32 = tingkat 3), dan semua mahasiswa di tingkat yg sama ikut matkul yg sama (materinya gantian tiap 3 minggu, liat pengajar_materi & jadwal_kelas) */
    if ($kelas !== '') {
        $tingkat = deteksi_tingkat($kelas);
        $stmt = $pdo->prepare('SELECT id FROM mata_kuliah WHERE tingkat = :tingkat');
        $stmt->execute(['tingkat' => $tingkat]);
        $daftar_mata_kuliah_id = $stmt->fetchAll(PDO::FETCH_COLUMN);

        $stmt_enroll = $pdo->prepare('INSERT INTO enrollments (id, user_id, mata_kuliah_id) VALUES (:id, :user_id, :mata_kuliah_id)');
        foreach ($daftar_mata_kuliah_id as $mata_kuliah_id) {
            $stmt_enroll->execute([
                'id'             => buat_id_baru($pdo, 'enrollments', 'EN'),
                'user_id'        => $nim_nip,
                'mata_kuliah_id' => $mata_kuliah_id,
            ]);
        }
    }

    $pdo->commit();
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $pesan = pesan_galat_db($e, 'Pendaftaran gagal karena kendala database. Silakan coba lagi.', 'NIM ini sudah terdaftar. Silakan login atau gunakan NIM lain.');
    $_SESSION['register_old'] = ['nim_nip' => $nim_nip, 'nama' => $nama, 'email' => $email, 'no_telp' => $no_telp, 'kelas' => $kelas];
    if ((int)($e->errorInfo[1] ?? 0) === 1062) {
        $_SESSION['register_errors'] = ['nim_nip' => $pesan];
    } else {
        flash_set('galat', $pesan);
    }
    header('Location: register.php');
    exit;
}

$_SESSION['login_success'] = 'Pendaftaran berhasil! Silakan login menggunakan NIM dan password kamu.';
header('Location: login.php');
exit;
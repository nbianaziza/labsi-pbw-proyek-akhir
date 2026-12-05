<?php
// proses submit form login.php: validasi input, cek npm & password ke database (mysql via PDO), kalau berhasil bikin session terus redirect sesuai role 
    
require_once __DIR__ . '/includes/helpers.php'; // sekaligus menjalankan session + cek CSRF
require_once 'config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php');
    exit;
}

$nim_nip  = trim($_POST['nim_nip'] ?? '');
$password = $_POST['password'] ?? '';

if ($nim_nip === '' || $password === '') {
    $_SESSION['login_error'] = 'NIM/Username dan password wajib diisi.';
    header('Location: login.php');
    exit;
}

try {
    $stmt = $pdo->prepare('SELECT * FROM users WHERE npm = :npm LIMIT 1');
    $stmt->execute(['npm' => $nim_nip]);
    $user = $stmt->fetch();
} catch (PDOException $e) {
    $_SESSION['login_error'] = pesan_galat_db($e, 'Login gagal karena kendala database. Silakan coba lagi.');
    header('Location: login.php');
    exit;
}

if (!$user || !password_verify($password, $user['password'])) {
    $_SESSION['login_error'] = 'NIM/Username atau password salah.';
    header('Location: login.php');
    exit;
}

// login berhasil: ganti ID session (cegah session fixation), lalu simpan data penting ke session 
session_regenerate_id(true);
$_SESSION['user_id'] = $user['npm'];
$_SESSION['nama']    = $user['nama'];
$_SESSION['role']    = $user['role'];
$_SESSION['kelas']   = $user['kelas'];

if ($user['role'] === 'admin') {
    header('Location: admin/dashboard.php');
} elseif ($user['role'] === 'aslab') {
    header('Location: aslab/dashboard.php');
} else {
    header('Location: mahasiswa/dashboard.php');
}
exit;
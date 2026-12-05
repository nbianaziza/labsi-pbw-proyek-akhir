<?php
/* proses submit form lupa_password.php, 2 langkah:
- langkah 1: cek npm & email cocok satu baris di tabel users. kalau cocok, simpan npm & nama ke session terus redirect ke langkah selanjutnya. kalau ga cocok, 	      tampil pesan error generik (sengaja ga dibedain "npm ga ada" vs "email salah", biar orang ga bisa nebak email siapa aja yg terdaftar)
- langkah 2: validasi password baru, terus update ke database. cuma jalan kalau session reset_npm dari langkah 1 masih ada, jadi ga bisa langsung akses langkah 2 tanpa lolos verifikasi dulu */
require_once __DIR__ . '/includes/helpers.php'; // sekaligus menjalankan session + cek CSRF
require_once 'config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: lupa_password.php');
    exit;
}

$langkah = $_POST['langkah'] ?? '1';

/* langkah 1: verifikasi npm + email */
if ($langkah === '1') {
    $nim_nip = trim($_POST['nim_nip'] ?? '');
    $email   = trim($_POST['email'] ?? '');

    if ($nim_nip === '' || $email === '') {
        $_SESSION['reset_error'] = 'NIM/Username dan email wajib diisi.';
        header('Location: lupa_password.php');
        exit;
    }

    try {
        $stmt = $pdo->prepare('SELECT npm, nama, email FROM users WHERE npm = :npm LIMIT 1');
        $stmt->execute(['npm' => $nim_nip]);
        $user = $stmt->fetch();
    } catch (PDOException $e) {
        $_SESSION['reset_error'] = pesan_galat_db($e, 'Verifikasi gagal karena kendala database. Silakan coba lagi.');
        header('Location: lupa_password.php');
        exit;
    }

    /* email dicocokin tanpa peduli huruf besar/kecil */
    if (!$user || $user['email'] === null || strcasecmp(trim($user['email']), $email) !== 0) {
        $_SESSION['reset_error'] = 'NIM/Username dan email tidak cocok dengan data kami. Hubungi admin kalau butuh bantuan lebih lanjut.';
        header('Location: lupa_password.php');
        exit;
    }

    $_SESSION['reset_npm']  = $user['npm'];
    $_SESSION['reset_nama'] = $user['nama'];
    header('Location: lupa_password.php?step=2');
    exit;
}

/* langkah 2: simpan password baru */
if ($langkah === '2') {
    if (!isset($_SESSION['reset_npm'])) {
        header('Location: lupa_password.php');
        exit;
    }

    $password_baru       = $_POST['password_baru'] ?? '';
    $konfirmasi_password = $_POST['konfirmasi_password'] ?? '';

    if (strlen($password_baru) < 8) {
        $_SESSION['reset_error'] = 'Password baru minimal 8 karakter.';
        header('Location: lupa_password.php?step=2');
        exit;
    }
    if ($password_baru !== $konfirmasi_password) {
        $_SESSION['reset_error'] = 'Konfirmasi password tidak sama dengan password baru.';
        header('Location: lupa_password.php?step=2');
        exit;
    }

    try {
        $stmt = $pdo->prepare('UPDATE users SET password = :password WHERE npm = :npm');
        $stmt->execute([
            'password' => password_hash($password_baru, PASSWORD_DEFAULT),
            'npm'      => $_SESSION['reset_npm'],
        ]);
    } catch (PDOException $e) {
        $_SESSION['reset_error'] = pesan_galat_db($e, 'Password gagal diganti karena kendala database. Silakan coba lagi.');
        header('Location: lupa_password.php?step=2');
        exit;
    }

    /* bersihin session reset biar ga bisa dipake ulang */
    unset($_SESSION['reset_npm'], $_SESSION['reset_nama']);

    $_SESSION['login_success'] = 'Password berhasil diganti. Silakan login dengan password barumu.';
    header('Location: login.php');
    exit;
}

header('Location: lupa_password.php');
exit;
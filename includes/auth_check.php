<?php
/* includes/auth_check.php dipanggil di awal tiap halaman yg butuh login: mastiin session udah jalan, redirect ke login.php kalau belum login, dan bisa batasi
akses per role lewat proteksi_role(). cara pake: require_once __DIR__ . '/includes/auth_check.php'; khusus admin: tambah proteksi_role(['admin']); di bawahnya */

require_once __DIR__ . '/helpers.php'; // session, flash, CSRF, penanganan galat

/* awalan path ke root aplikasi: '../' kalau halaman ada di folder admin/, aslab/, atau mahasiswa/ */
$awalan_root = in_array(basename(dirname($_SERVER['SCRIPT_NAME'])), ['admin', 'aslab', 'mahasiswa'], true) ? '../' : '';

if (!isset($_SESSION['user_id'])) {
    header('Location: ' . $awalan_root . 'login.php');
    exit;
}

// batasi halaman cuma buat role tertentu, contoh: ['admin'] atau ['aslab', 'admin'] 
function proteksi_role(array $allowed_roles)
{
    global $awalan_root;
    if (!in_array($_SESSION['role'], $allowed_roles)) {
        // arahkan ke beranda sesuai role-nya sendiri
        header('Location: ' . $awalan_root . ($_SESSION['role'] ?? 'mahasiswa') . '/dashboard.php');
        exit;
    }
}
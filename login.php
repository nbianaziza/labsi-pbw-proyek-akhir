<?php
// halaman form login. proses verifikasinya ada di auth_process.php 
require_once __DIR__ . '/includes/helpers.php'; // sekaligus menjalankan session + cek CSRF
if (isset($_SESSION['user_id'])) {
    header('Location: ' . ($_SESSION['role'] === 'admin' ? 'admin/dashboard.php' : 'mahasiswa/dashboard.php'));
    exit;
}

$base = '';
$page_title = 'Login - LabSI';
$error = $_SESSION['login_error'] ?? '';
$sukses = $_SESSION['login_success'] ?? '';
unset($_SESSION['login_error'], $_SESSION['login_success']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <?php include 'includes/head.php'; ?>
</head>
<body class="bg-labsi-50 min-h-screen flex items-center justify-center px-4">

    <div class="w-full max-w-4xl grid lg:grid-cols-2 bg-white rounded-3xl shadow-xl overflow-hidden">

        <!-- sisi kiri: dekorasi -->
        <div class="hidden lg:flex flex-col bg-labsi-800 text-white p-10 relative">
            <!-- logo di tengah panel, ukuran besar, tanpa kotak putih -->
            <div class="flex-1 flex items-center justify-center">
                <img src="assets/img/logo-gunadarma.png" alt="Universitas Gunadarma" class="w-72 h-auto drop-shadow-xl">
            </div>
            <div>
                <h3 class="text-xl font-semibold mb-2">Bersama Membangun</h3>
                <p class="text-labsi-100 text-sm">Sistem Informasi yang Lebih Baik</p>
            </div>
        </div>

        <!-- sisi kanan: form -->
        <div class="p-8 sm:p-10">
            <div class="flex items-center gap-2 mb-6">
                <div class="h-9 w-9 rounded-lg bg-labsi-700 flex items-center justify-center text-white font-bold">L</div>
                <div>
                    <p class="font-bold text-labsi-900 leading-none">LabSI</p>
                    <p class="text-[10px] text-gray-400">Laboratorium Sistem Informasi</p>
                </div>
            </div>

            <h1 class="text-xl font-bold text-gray-800 mb-1">Masuk ke Akun</h1>
            <p class="text-sm text-gray-400 mb-6">Gunakan akun UG untuk mengakses sistem LabSI.</p>

            <?php if ($sukses): ?>
                <div class="bg-green-50 text-green-600 text-sm rounded-lg px-4 py-2 mb-4">
                    <?= htmlspecialchars($sukses) ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="bg-red-50 text-red-600 text-sm rounded-lg px-4 py-2 mb-4">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <?php flash_tampil(); ?>

            <form action="auth_process.php" method="POST" class="space-y-4">
<?= csrf_field() ?>
                <div>
                    <label class="text-xs font-medium text-gray-500">NIM / Username</label>
                    <input type="text" name="nim_nip" required autocomplete="off" data-no-autofill
                           class="w-full mt-1 border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-labsi-400"
                           placeholder="Masukkan NIM / Username">
                </div>
                <div class="relative">
                    <label class="text-xs font-medium text-gray-500">Password</label>
                    <input type="password" id="password" name="password" required autocomplete="new-password" data-no-autofill
                           class="w-full mt-1 border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-labsi-400"
                           placeholder="Masukkan Password">
                    <button type="button" data-toggle-password="password" aria-label="Tampilkan/sembunyikan password" class="absolute right-3 top-[38px] text-gray-400 hover:text-labsi-700"><svg class="ikon-mata-buka w-5 h-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg><svg class="ikon-mata-coret w-5 h-5 hidden" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.6-7 10-7c2 0 3.8.6 5.3 1.5M22 12s-3.6 7-10 7c-2 0-3.8-.6-5.3-1.5"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/><path d="M3 3l18 18"/></svg></button>
                </div>

                <div class="text-right -mt-2">
                    <a href="lupa_password.php" class="text-xs font-semibold text-labsi-700">Lupa password?</a>
                </div>

                <button type="submit"
                        class="w-full bg-labsi-700 hover:bg-labsi-800 text-white font-semibold py-2.5 rounded-lg transition">
                    Login
                </button>
            </form>

            <p class="text-xs text-gray-400 text-center mt-5">
                Belum punya akun? <a href="register.php" class="text-labsi-700 font-semibold">Daftar di sini</a>
            </p>
        </div>
    </div>

    <script src="js/main.js"></script>
</body>
</html>
<?php
/*Menampilkan form pendaftaran akun mahasiswa baru.
 - NIM wajib berupa angka
 - Password minimal 8 karakter
 Proses validasi & penyimpanan ada di register_process.php */
require_once __DIR__ . '/includes/helpers.php'; // sekaligus menjalankan session + cek CSRF
if (isset($_SESSION['user_id'])) {
    header('Location: ' . ($_SESSION['role'] === 'admin' ? 'admin/dashboard.php' : 'mahasiswa/dashboard.php'));
    exit;
}

$base = '';
$page_title = 'Daftar Akun - LabSI';

// Ambil error & input lama (jika ada) dari percobaan submit sebelumnya
$errors = $_SESSION['register_errors'] ?? [];
$old    = $_SESSION['register_old'] ?? [];
unset($_SESSION['register_errors'], $_SESSION['register_old']);

function old_val($old, $key) {
    return htmlspecialchars($old[$key] ?? '');
}
function field_error($errors, $key) {
    if (!empty($errors[$key])) {
        return '<p class="text-xs text-red-500 mt-1">' . htmlspecialchars($errors[$key]) . '</p>';
    }
    return '';
}
function field_class($errors, $key) {
    $base = 'w-full mt-1 border rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 ';
    return $base . (!empty($errors[$key])
        ? 'border-red-300 focus:ring-red-300'
        : 'border-gray-200 focus:ring-labsi-400');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <?php include 'includes/head.php'; ?>
</head>
<body class="bg-labsi-50 min-h-screen flex items-center justify-center px-4 py-8">

    <div class="w-full max-w-4xl grid lg:grid-cols-2 bg-white rounded-3xl shadow-xl overflow-hidden">

        <!-- Sisi kiri: dekorasi -->
        <div class="hidden lg:flex flex-col bg-labsi-800 text-white p-10 relative">
            <!-- Logo diletakkan di tengah panel dengan ukuran besar (tanpa kotak putih) -->
            <div class="flex-1 flex items-center justify-center">
                <img src="assets/img/logo-gunadarma.png" alt="Universitas Gunadarma" class="w-72 h-auto drop-shadow-xl">
            </div>
            <div>
                <h3 class="text-xl font-semibold mb-2">Bergabung dengan LabSI</h3>
                <p class="text-labsi-100 text-sm">Daftar sekarang untuk mengakses jadwal praktikum, modul, dan latihan soal.</p>
            </div>
        </div>

        <!-- Sisi kanan: form -->
        <div class="p-8 sm:p-10">
            <div class="flex items-center gap-2 mb-6">
                <div class="h-9 w-9 rounded-lg bg-labsi-700 flex items-center justify-center text-white font-bold">L</div>
                <div>
                    <p class="font-bold text-labsi-900 leading-none">LabSI</p>
                    <p class="text-[10px] text-gray-400">Laboratorium Sistem Informasi</p>
                </div>
            </div>

            <h1 class="text-xl font-bold text-gray-800 mb-1">Daftar Akun</h1>
            <p class="text-sm text-gray-400 mb-6">Buat akun mahasiswa untuk mengakses sistem LabSI.</p>

            <?php if (!empty($errors['umum'])): ?>
                <div class="bg-red-50 text-red-600 text-sm rounded-lg px-4 py-2 mb-4">
                    <?= htmlspecialchars($errors['umum']) ?>
                </div>
            <?php endif; ?>

            <?php flash_tampil(); ?>

            <form action="register_process.php" method="POST" class="space-y-4" novalidate>
<?= csrf_field() ?>
                <div>
                    <label class="text-xs font-medium text-gray-500">NIM</label>
                    <input type="text" name="nim_nip" inputmode="numeric" pattern="[0-9]*"
                           value="<?= old_val($old, 'nim_nip') ?>"
                           class="<?= field_class($errors, 'nim_nip') ?>"
                           placeholder="Contoh: 50421001">
                    <?= field_error($errors, 'nim_nip') ?>
                </div>

                <div>
                    <label class="text-xs font-medium text-gray-500">Nama Lengkap</label>
                    <input type="text" name="nama" value="<?= old_val($old, 'nama') ?>"
                           class="<?= field_class($errors, 'nama') ?>"
                           placeholder="Nama lengkap kamu">
                    <?= field_error($errors, 'nama') ?>
                </div>

                <div>
                    <label class="text-xs font-medium text-gray-500">Email</label>
                    <input type="text" name="email" autocomplete="off" data-no-autofill value="<?= old_val($old, 'email') ?>"
                           class="<?= field_class($errors, 'email') ?>"
                           placeholder="nama@student.gunadarma.ac.id">
                    <?= field_error($errors, 'email') ?>
                </div>

                <div>
                    <label class="text-xs font-medium text-gray-500">No. Telepon</label>
                    <input type="text" name="no_telp" inputmode="numeric" value="<?= old_val($old, 'no_telp') ?>"
                           class="<?= field_class($errors, 'no_telp') ?>"
                           placeholder="Contoh: 081234567890">
                    <?= field_error($errors, 'no_telp') ?>
                </div>

                <div>
                    <label class="text-xs font-medium text-gray-500">Kelas</label>
                    <input type="text" name="kelas" value="<?= old_val($old, 'kelas') ?>"
                           class="<?= field_class($errors, 'kelas') ?>"
                           placeholder="Contoh: 3IA01">
                    <?= field_error($errors, 'kelas') ?>
                </div>

                <div class="relative">
                    <label class="text-xs font-medium text-gray-500">Password</label>
                    <input type="password" id="password" name="password" autocomplete="new-password" data-no-autofill
                           class="<?= field_class($errors, 'password') ?>"
                           placeholder="Minimal 8 karakter">
                    <button type="button" data-toggle-password="password" aria-label="Tampilkan/sembunyikan password" class="absolute right-3 top-[38px] text-gray-400 hover:text-labsi-700"><svg class="ikon-mata-buka w-5 h-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg><svg class="ikon-mata-coret w-5 h-5 hidden" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.6-7 10-7c2 0 3.8.6 5.3 1.5M22 12s-3.6 7-10 7c-2 0-3.8-.6-5.3-1.5"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/><path d="M3 3l18 18"/></svg></button>
                    <?= field_error($errors, 'password') ?>
                </div>

                <div class="relative">
                    <label class="text-xs font-medium text-gray-500">Konfirmasi Password</label>
                    <input type="password" id="konfirmasi_password" name="konfirmasi_password" autocomplete="new-password" data-no-autofill
                           class="<?= field_class($errors, 'konfirmasi_password') ?>"
                           placeholder="Ulangi password">
                    <button type="button" data-toggle-password="konfirmasi_password" aria-label="Tampilkan/sembunyikan password" class="absolute right-3 top-[38px] text-gray-400 hover:text-labsi-700"><svg class="ikon-mata-buka w-5 h-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg><svg class="ikon-mata-coret w-5 h-5 hidden" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.6-7 10-7c2 0 3.8.6 5.3 1.5M22 12s-3.6 7-10 7c-2 0-3.8-.6-5.3-1.5"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/><path d="M3 3l18 18"/></svg></button>
                    <?= field_error($errors, 'konfirmasi_password') ?>
                </div>

                <button type="submit"
                        class="w-full bg-labsi-700 hover:bg-labsi-800 text-white font-semibold py-2.5 rounded-lg transition">
                    Daftar Akun
                </button>
            </form>

            <p class="text-xs text-gray-400 text-center mt-5">
                Sudah punya akun? <a href="login.php" class="text-labsi-700 font-semibold">Masuk di sini</a>
            </p>
        </div>
    </div>

    <script src="js/main.js"></script>
</body>
</html>

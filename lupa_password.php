<?php
/* fitur "lupa password" tanpa server email (belum pasang SMTP), jadi verifikasinya pake npm + email yg cocok sama data di database, bukan link reset lewat email.
alurnya 2 langkah, disimpan di session:
   - langkah 1 (step=1, default): isi npm & email. kalau cocok,
     $_SESSION['reset_npm'] diisi terus lanjut ke langkah 2
   - langkah 2 (step=2): isi password baru & konfirmasi, diproses
     lupa_password_process.php
   catatan: kalau nanti udah ada server SMTP, sebaiknya diganti kirim
   link reset + token sekali pakai ke email, biar orang yg kebetulan
   tau npm+email seseorang ga bisa reset password akunnya */
require_once __DIR__ . '/includes/helpers.php'; // sekaligus menjalankan session + cek CSRF
require_once 'config/database.php';

if (isset($_SESSION['user_id'])) {
    header('Location: mahasiswa/dashboard.php');
    exit;
}

$base = '';
$page_title = 'Lupa Password - LabSI';
$error = $_SESSION['reset_error'] ?? '';
unset($_SESSION['reset_error']);

// langkah 2 cuma boleh tampil kalau langkah 1 udah berhasil (ada di session) 
$step = (isset($_SESSION['reset_npm']) && ($_GET['step'] ?? '') === '2') ? 2 : 1;

$nama_untuk_step2 = $_SESSION['reset_nama'] ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <?php include 'includes/head.php'; ?>
</head>
<body class="bg-labsi-50 min-h-screen flex items-center justify-center px-4">

    <div class="w-full max-w-md bg-white rounded-3xl shadow-xl overflow-hidden p-8 sm:p-10">
        <div class="flex items-center gap-2 mb-6">
            <div class="h-9 w-9 rounded-lg bg-labsi-700 flex items-center justify-center text-white font-bold">L</div>
            <div>
                <p class="font-bold text-labsi-900 leading-none">LabSI</p>
                <p class="text-[10px] text-gray-400">Laboratorium Sistem Informasi</p>
            </div>
        </div>

        <?php if ($step === 1): ?>
            <h1 class="text-xl font-bold text-gray-800 mb-1">Lupa Password</h1>
            <p class="text-sm text-gray-400 mb-6">
                Masukkan NIM/Username dan email yang terdaftar. Kalau cocok,
                kamu bisa langsung membuat password baru.
            </p>

            <?php if ($error): ?>
                <div class="bg-red-50 text-red-600 text-sm rounded-lg px-4 py-2 mb-4"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <?php flash_tampil(); ?>

            <form action="lupa_password_process.php" method="POST" class="space-y-4">
<?= csrf_field() ?>
                <input type="hidden" name="langkah" value="1">
                <div>
                    <label class="text-xs font-medium text-gray-500">NIM / Username</label>
                    <input type="text" name="nim_nip" required
                           class="w-full mt-1 border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-labsi-400"
                           placeholder="Masukkan NIM / Username">
                </div>
                <div>
                    <label class="text-xs font-medium text-gray-500">Email Terdaftar</label>
                    <input type="email" name="email" required
                           class="w-full mt-1 border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-labsi-400"
                           placeholder="Masukkan email yang didaftarkan">
                </div>
                <button type="submit"
                        class="w-full bg-labsi-700 hover:bg-labsi-800 text-white font-semibold py-2.5 rounded-lg transition">
                    Verifikasi
                </button>
            </form>
        <?php else: ?>
            <h1 class="text-xl font-bold text-gray-800 mb-1">Buat Password Baru</h1>
            <p class="text-sm text-gray-400 mb-6">
                Halo <strong><?= htmlspecialchars($nama_untuk_step2) ?></strong>, silakan masukkan password baru untuk akunmu.
            </p>

            <?php if ($error): ?>
                <div class="bg-red-50 text-red-600 text-sm rounded-lg px-4 py-2 mb-4"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <?php flash_tampil(); ?>

            <form action="lupa_password_process.php" method="POST" class="space-y-4">
<?= csrf_field() ?>
                <input type="hidden" name="langkah" value="2">
                <div class="relative">
                    <label class="text-xs font-medium text-gray-500">Password Baru</label>
                    <input type="password" id="password_baru" name="password_baru" required minlength="8"
                           class="w-full mt-1 border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-labsi-400"
                           placeholder="Minimal 8 karakter">
                    <button type="button" data-toggle-password="password_baru" aria-label="Tampilkan/sembunyikan password" class="absolute right-3 top-[38px] text-gray-400 hover:text-labsi-700"><svg class="ikon-mata-buka w-5 h-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg><svg class="ikon-mata-coret w-5 h-5 hidden" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.6-7 10-7c2 0 3.8.6 5.3 1.5M22 12s-3.6 7-10 7c-2 0-3.8-.6-5.3-1.5"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/><path d="M3 3l18 18"/></svg></button>
                </div>
                <div class="relative">
                    <label class="text-xs font-medium text-gray-500">Konfirmasi Password Baru</label>
                    <input type="password" id="konfirmasi_password" name="konfirmasi_password" required minlength="8"
                           class="w-full mt-1 border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-labsi-400"
                           placeholder="Ulangi password baru">
                    <button type="button" data-toggle-password="konfirmasi_password" aria-label="Tampilkan/sembunyikan password" class="absolute right-3 top-[38px] text-gray-400 hover:text-labsi-700"><svg class="ikon-mata-buka w-5 h-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg><svg class="ikon-mata-coret w-5 h-5 hidden" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.6-7 10-7c2 0 3.8.6 5.3 1.5M22 12s-3.6 7-10 7c-2 0-3.8-.6-5.3-1.5"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/><path d="M3 3l18 18"/></svg></button>
                </div>
                <button type="submit"
                        class="w-full bg-labsi-700 hover:bg-labsi-800 text-white font-semibold py-2.5 rounded-lg transition">
                    Simpan Password Baru
                </button>
            </form>
        <?php endif; ?>

        <p class="text-xs text-gray-400 text-center mt-5">
            <a href="login.php" class="text-labsi-700 font-semibold">← Kembali ke halaman login</a>
        </p>
    </div>

    <script src="js/main.js"></script>
</body>
</html>
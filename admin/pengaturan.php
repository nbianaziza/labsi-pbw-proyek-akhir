<?php
// Admin dapat mengubah password akunnya sendiri 
require_once '../includes/auth_check.php';
proteksi_role(['admin']);
require_once '../config/database.php';

$base = '../';
$page_title = 'Pengaturan - LabSI Admin';
$active_page = 'pengaturan';
$page_heading = 'Pengaturan Akun';

$pesan = '';
$pesan_sukses = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password_lama       = $_POST['password_lama'] ?? '';
    $password_baru       = $_POST['password_baru'] ?? '';
    $konfirmasi_password = $_POST['konfirmasi_password'] ?? '';

    try {
    // Ambil hash password yang sekarang buat dicocokin
    $stmt = $pdo->prepare('SELECT password FROM users WHERE npm = :npm');
    $stmt->execute(['npm' => $_SESSION['user_id']]);
    $hash_sekarang = $stmt->fetchColumn();

    if (!password_verify($password_lama, $hash_sekarang)) {
        $pesan = 'Password lama salah.';
    } elseif (strlen($password_baru) < 6) {
        $pesan = 'Password baru minimal 6 karakter.';
    } elseif ($password_baru !== $konfirmasi_password) {
        $pesan = 'Konfirmasi password nggak sama dengan password baru.';
    } elseif ($password_baru === $password_lama) {
        $pesan = 'Password baru nggak boleh sama dengan password lama.';
    } else {
        $stmt = $pdo->prepare('UPDATE users SET password = :password WHERE npm = :npm');
        $stmt->execute([
            'password' => password_hash($password_baru, PASSWORD_DEFAULT),
            'npm'      => $_SESSION['user_id'],
        ]);
        $pesan = 'Password berhasil diperbarui.';
        $pesan_sukses = true;
    }
    } catch (PDOException $e) {
        $pesan = pesan_galat_db($e, 'Password gagal diperbarui karena kendala database. Silakan coba lagi.');
        $pesan_sukses = false;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <?php include '../includes/head.php'; ?>
</head>
<body class="bg-[#f6f5fb]">
<div class="flex min-h-screen">
    <?php include '../includes/sidebar.php'; ?>

    <div class="flex-1 flex flex-col min-w-0">
        <?php include '../includes/topbar_app.php'; ?>

        <main class="flex-1 p-5 fade-in">
            <?php flash_tampil(); ?>
            <div class="bg-white rounded-2xl border border-gray-100 p-6 max-w-md">
                <p class="font-semibold text-gray-800 mb-4">Ubah Password</p>

                <?php if ($pesan): ?>
                    <div class="<?= $pesan_sukses ? 'bg-labsi-50 text-labsi-700' : 'bg-red-50 text-red-600' ?> text-sm rounded-lg px-4 py-2 mb-4">
                        <?= htmlspecialchars($pesan) ?>
                    </div>
                <?php endif; ?>

                <form method="POST" class="space-y-4">
<?= csrf_field() ?>
                    <div class="relative">
                        <label class="text-xs font-medium text-gray-500">Password Lama</label>
                        <input type="password" id="passwordLama" name="password_lama" required
                               placeholder="Masukkan password sekarang"
                               class="w-full mt-1 border border-gray-200 rounded-lg px-3 py-2 pr-10 text-sm">
                        <button type="button" data-toggle-password="passwordLama" aria-label="Tampilkan/sembunyikan password" class="absolute right-3 top-[34px] text-gray-400 hover:text-labsi-700"><svg class="ikon-mata-buka w-5 h-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg><svg class="ikon-mata-coret w-5 h-5 hidden" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.6-7 10-7c2 0 3.8.6 5.3 1.5M22 12s-3.6 7-10 7c-2 0-3.8-.6-5.3-1.5"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/><path d="M3 3l18 18"/></svg></button>
                    </div>
                    <div class="relative">
                        <label class="text-xs font-medium text-gray-500">Password Baru</label>
                        <input type="password" id="passwordBaru" name="password_baru" required minlength="6"
                               placeholder="Minimal 6 karakter"
                               class="w-full mt-1 border border-gray-200 rounded-lg px-3 py-2 pr-10 text-sm">
                        <button type="button" data-toggle-password="passwordBaru" aria-label="Tampilkan/sembunyikan password" class="absolute right-3 top-[34px] text-gray-400 hover:text-labsi-700"><svg class="ikon-mata-buka w-5 h-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg><svg class="ikon-mata-coret w-5 h-5 hidden" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.6-7 10-7c2 0 3.8.6 5.3 1.5M22 12s-3.6 7-10 7c-2 0-3.8-.6-5.3-1.5"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/><path d="M3 3l18 18"/></svg></button>
                    </div>
                    <div class="relative">
                        <label class="text-xs font-medium text-gray-500">Konfirmasi Password</label>
                        <input type="password" id="konfirmasiPassword" name="konfirmasi_password" required minlength="6"
                               placeholder="Ulangi password baru"
                               class="w-full mt-1 border border-gray-200 rounded-lg px-3 py-2 pr-10 text-sm">
                        <button type="button" data-toggle-password="konfirmasiPassword" aria-label="Tampilkan/sembunyikan password" class="absolute right-3 top-[34px] text-gray-400 hover:text-labsi-700"><svg class="ikon-mata-buka w-5 h-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg><svg class="ikon-mata-coret w-5 h-5 hidden" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.6-7 10-7c2 0 3.8.6 5.3 1.5M22 12s-3.6 7-10 7c-2 0-3.8-.6-5.3-1.5"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/><path d="M3 3l18 18"/></svg></button>
                    </div>
                    <button type="submit" class="bg-labsi-700 hover:bg-labsi-800 text-white text-sm font-semibold px-5 py-2 rounded-lg">
                        Simpan Perubahan
                    </button>
                </form>
            </div>
        </main>
    </div>
</div>
<?php include '../includes/footer_app.php'; ?>
</body>
</html>

<?php
/* halaman admin buat tambah akun mahasiswa baru & liat daftarnya beserta no telp (diisi mahasiswa sendiri pas daftar akun).
   status kelulusan per matkul udah pindah ke halaman Rekap Nilai (admin/rekap_nilai.php), bukan di sini lagi */
    
require_once '../includes/auth_check.php';
proteksi_role(['admin']);
require_once '../config/database.php';

$base = '../';
$page_title = 'Kelola Mahasiswa - LabSI Admin';
$active_page = 'mahasiswa';
$page_heading = 'Kelola Data Mahasiswa';

/* hapus akun mahasiswa (POST + CSRF). data terkait (enrollment, nilai, dll) ikut terhapus lewat ON DELETE CASCADE */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hapus'])) {
    try {
        $stmt = $pdo->prepare("DELETE FROM users WHERE npm = :npm AND role = 'mahasiswa'");
        $stmt->execute(['npm' => $_POST['hapus']]);
        flash_set('sukses', 'Akun mahasiswa berhasil dihapus.');
    } catch (PDOException $e) {
        flash_set('galat', pesan_galat_db($e, 'Akun mahasiswa gagal dihapus. Silakan coba lagi.'));
    }
    header('Location: kelola_mahasiswa.php');
    exit;
}

/* tambah / ubah akun. npm_lama terisi = mode edit (UPDATE), kosong = tambah baru (INSERT) */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan'])) {
    $npm_lama = trim($_POST['npm_lama'] ?? '');
    $npm      = $npm_lama !== '' ? $npm_lama : trim($_POST['nim_nip'] ?? '');
    $nama     = trim($_POST['nama'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $no_telp  = trim($_POST['no_telp'] ?? '');
    $kelas    = trim($_POST['kelas'] ?? '');
    $password = $_POST['password'] ?? '';

    /* validasi sisi server */
    $error = '';
    if ($npm === '' || !ctype_digit($npm)) {
        $error = 'NPM wajib diisi dan hanya boleh berisi angka.';
    } elseif ($nama === '') {
        $error = 'Nama lengkap wajib diisi.';
    } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } elseif ($no_telp !== '' && !preg_match('/^[0-9+ -]{8,20}$/', $no_telp)) {
        $error = 'Format no. telepon tidak valid.';
    } elseif ($npm_lama === '' && strlen($password) < 8) {
        $error = 'Password awal minimal 8 karakter.';
    } elseif ($npm_lama !== '' && $password !== '' && strlen($password) < 8) {
        $error = 'Password baru minimal 8 karakter.';
    }
    if ($error !== '') {
        flash_set('galat', $error);
        header('Location: kelola_mahasiswa.php' . ($npm_lama !== '' ? '?edit=' . urlencode($npm_lama) : ''));
        exit;
    }

    try {
        $pdo->beginTransaction();

        if ($npm_lama !== '') {
            /* mode edit: password cuma diganti kalau kolomnya diisi */
            $stmt = $pdo->prepare("SELECT kelas FROM users WHERE npm = :npm AND role = 'mahasiswa'");
            $stmt->execute(['npm' => $npm]);
            $data_lama = $stmt->fetch();
            if (!$data_lama) {
                throw new RuntimeException('tidak ditemukan');
            }

            $sql = "UPDATE users SET nama = :nama, email = :email, no_telp = :no_telp, kelas = :kelas"
                 . ($password !== '' ? ", password = :password" : "")
                 . " WHERE npm = :npm AND role = 'mahasiswa'";
            $param = [
                'nama'    => $nama,
                'email'   => $email !== '' ? $email : null,
                'no_telp' => $no_telp !== '' ? $no_telp : null,
                'kelas'   => $kelas !== '' ? $kelas : null,
                'npm'     => $npm,
            ];
            if ($password !== '') {
                $param['password'] = password_hash($password, PASSWORD_DEFAULT);
            }
            $pdo->prepare($sql)->execute($param);

            /* kalau kelas pindah tingkat, matkul yang diikuti ikut disesuaikan */
            if (deteksi_tingkat($data_lama['kelas']) !== deteksi_tingkat($kelas)) {
                sinkron_enrollment($pdo, $npm, $kelas);
            }
            $pesan_ok = 'Data mahasiswa berhasil diperbarui.';
        } else {
            $stmt = $pdo->prepare("INSERT INTO users (npm, nama, email, no_telp, password, role, kelas)
                VALUES (:npm, :nama, :email, :no_telp, :password, 'mahasiswa', :kelas)");
            $stmt->execute([
                'npm'      => $npm,
                'nama'     => $nama,
                'email'    => $email !== '' ? $email : null,
                'no_telp'  => $no_telp !== '' ? $no_telp : null,
                'password' => password_hash($password, PASSWORD_DEFAULT),
                'kelas'    => $kelas !== '' ? $kelas : null,
            ]);
            sinkron_enrollment($pdo, $npm, $kelas);
            $pesan_ok = 'Akun mahasiswa berhasil ditambahkan.';
        }

        $pdo->commit();
        flash_set('sukses', $pesan_ok);
    } catch (PDOException $e) {
        /* PDOException harus ditangkap lebih dulu, karena dia turunan RuntimeException */
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        flash_set('galat', pesan_galat_db($e, 'Data mahasiswa gagal disimpan. Silakan coba lagi.', 'NPM tersebut sudah terdaftar. Gunakan NPM lain.'));
    } catch (RuntimeException $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        flash_set('galat', 'Data mahasiswa tidak ditemukan.');
    }
    header('Location: kelola_mahasiswa.php');
    exit;
}

/* klik tombol Edit -> ambil datanya buat diisi ulang di form */
$mahasiswa_diedit = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE npm = :npm AND role = 'mahasiswa'");
    $stmt->execute(['npm' => $_GET['edit']]);
    $mahasiswa_diedit = $stmt->fetch() ?: null;
}

$daftar_mahasiswa = $pdo->query("SELECT * FROM users WHERE role = 'mahasiswa' ORDER BY nama")->fetchAll();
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

        <main class="flex-1 p-5 fade-in space-y-5">
            <?php flash_tampil(); ?>
            <div class="bg-white rounded-2xl border border-gray-100 p-5">
                <p class="font-semibold text-gray-800 mb-3"><?= $mahasiswa_diedit ? 'Edit Akun Mahasiswa' : 'Tambah Akun Mahasiswa' ?></p>
                <?php if ($mahasiswa_diedit): ?>
                    <p class="text-xs text-gray-400 mb-3">
                        Lagi ngedit akun <strong><?= htmlspecialchars($mahasiswa_diedit['nama']) ?></strong>.
                        NPM tidak bisa diubah karena dipakai sebagai kunci data lain. Kosongkan password kalau tidak ingin menggantinya.
                    </p>
                <?php endif; ?>
                <form method="POST" action="kelola_mahasiswa.php" class="grid sm:grid-cols-2 gap-4">
                    <?= csrf_field() ?>
                    <?php if ($mahasiswa_diedit): ?>
                        <input type="hidden" name="npm_lama" value="<?= htmlspecialchars($mahasiswa_diedit['npm']) ?>">
                    <?php endif; ?>
                    <div>
                        <label class="text-xs font-medium text-gray-500">NPM</label>
                        <input type="text" name="nim_nip" <?= $mahasiswa_diedit ? 'readonly' : 'required' ?>
                               value="<?= htmlspecialchars($mahasiswa_diedit['npm'] ?? '') ?>"
                               class="w-full mt-1 border border-gray-200 rounded-lg px-3 py-2 text-sm <?= $mahasiswa_diedit ? 'bg-gray-50 text-gray-500 cursor-not-allowed' : '' ?>">
                    </div>
                    <div>
                        <label class="text-xs font-medium text-gray-500">Nama Lengkap</label>
                        <input type="text" name="nama" required value="<?= htmlspecialchars($mahasiswa_diedit['nama'] ?? '') ?>"
                               class="w-full mt-1 border border-gray-200 rounded-lg px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="text-xs font-medium text-gray-500">Email</label>
                        <input type="email" name="email" value="<?= htmlspecialchars($mahasiswa_diedit['email'] ?? '') ?>"
                               class="w-full mt-1 border border-gray-200 rounded-lg px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="text-xs font-medium text-gray-500">No. Telepon</label>
                        <input type="text" name="no_telp" value="<?= htmlspecialchars($mahasiswa_diedit['no_telp'] ?? '') ?>"
                               class="w-full mt-1 border border-gray-200 rounded-lg px-3 py-2 text-sm" placeholder="081234567890">
                    </div>
                    <div>
                        <label class="text-xs font-medium text-gray-500">Kelas</label>
                        <input type="text" name="kelas" value="<?= htmlspecialchars($mahasiswa_diedit['kelas'] ?? '') ?>"
                               class="w-full mt-1 border border-gray-200 rounded-lg px-3 py-2 text-sm" placeholder="3KA32">
                    </div>
                    <div>
                        <label class="text-xs font-medium text-gray-500"><?= $mahasiswa_diedit ? 'Password Baru (opsional)' : 'Password Awal' ?></label>
                        <input type="password" name="password" <?= $mahasiswa_diedit ? '' : 'required' ?> autocomplete="new-password"
                               class="w-full mt-1 border border-gray-200 rounded-lg px-3 py-2 text-sm">
                    </div>
                    <div class="sm:col-span-2 flex items-center gap-3">
                        <button type="submit" name="simpan" value="1" class="bg-labsi-700 hover:bg-labsi-800 text-white text-sm font-semibold px-5 py-2 rounded-lg">
                            <?= $mahasiswa_diedit ? 'Simpan Perubahan' : 'Simpan Akun' ?>
                        </button>
                        <?php if ($mahasiswa_diedit): ?>
                            <a href="kelola_mahasiswa.php" class="text-sm text-gray-400">Batal</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <div class="bg-white rounded-2xl border border-gray-100 overflow-x-auto">
                <table class="w-full text-sm min-w-[800px]">
                    <thead>
                        <tr class="text-left text-gray-400 text-xs uppercase border-b border-gray-100">
                            <th class="px-5 py-3">NPM</th>
                            <th class="px-5 py-3">Nama</th>
                            <th class="px-5 py-3">Kelas</th>
                            <th class="px-5 py-3">Email</th>
                            <th class="px-5 py-3">No. Telepon</th>
                            <th class="px-5 py-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        <?php foreach ($daftar_mahasiswa as $item_mahasiswa): ?>
                            <tr>
                                <td class="px-5 py-3 text-gray-500"><?= htmlspecialchars($item_mahasiswa['npm']) ?></td>
                                <td class="px-5 py-3 font-medium text-gray-700"><?= htmlspecialchars($item_mahasiswa['nama']) ?></td>
                                <td class="px-5 py-3 text-gray-500"><?= htmlspecialchars($item_mahasiswa['kelas'] ?? '-') ?></td>
                                <td class="px-5 py-3 text-gray-500"><?= htmlspecialchars($item_mahasiswa['email'] ?? '-') ?></td>
                                <td class="px-5 py-3 text-gray-500"><?= htmlspecialchars($item_mahasiswa['no_telp'] ?? '-') ?></td>
                                <td class="px-5 py-3">
                                    <a href="?edit=<?= urlencode($item_mahasiswa['npm']) ?>" class="text-xs font-semibold text-labsi-700 mr-3">Edit</a>
                                    <form method="POST" class="inline-flex shrink-0" onsubmit="return confirm('Hapus akun mahasiswa ini?');"><?= csrf_field() ?><button type="submit" name="hapus" value="<?= htmlspecialchars((string)$item_mahasiswa['npm']) ?>" class="text-xs font-semibold text-red-500">Hapus</button></form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
</div>
<?php include '../includes/footer_app.php'; ?>
</body>
</html>
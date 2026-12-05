<?php
/* halaman admin untuk mengelola data aslab (NPM, nama, dan kelas yang dipegang)catatan: data aslab di sini hanya untuk pendataan.
   bukan untuk akun login, karena semua aslab memakai 1 akun login yang sama.*/
    
require_once '../includes/auth_check.php';
proteksi_role(['admin']);
require_once '../config/database.php';

$base = '../';
$page_title = 'Kelola Aslab - LabSI Admin';
$active_page = 'aslab';
$page_heading = 'Kelola Data Aslab';

/* hapus data aslab (POST + CSRF) */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hapus'])) {
    try {
        $pdo->prepare('DELETE FROM data_aslab WHERE npm = :npm')->execute(['npm' => $_POST['hapus']]);
        flash_set('sukses', 'Data aslab berhasil dihapus.');
    } catch (PDOException $e) {
        flash_set('galat', pesan_galat_db($e, 'Data aslab gagal dihapus. Silakan coba lagi.'));
    }
    header('Location: kelola_aslab.php');
    exit;
}

/* tambah / ubah data aslab. ada npm_lama = mode edit, kosong = tambah baru.
   kelas yang diajar TIDAK disimpan di tabel ini (biar nggak dobel), tapi dihitung dari tabel pengajar_materi lewat menu Kelola Jadwal */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan'])) {
    $npm_lama = trim($_POST['npm_lama'] ?? '');
    $nama     = trim($_POST['nama'] ?? '');
    $npm_baru = trim($_POST['npm'] ?? '');

    if ($nama === '' || ($npm_lama === '' && $npm_baru === '')) {
        flash_set('galat', 'NPM dan nama aslab wajib diisi.');
        header('Location: kelola_aslab.php' . ($npm_lama !== '' ? '?edit=' . urlencode($npm_lama) : ''));
        exit;
    }

    try {
        if ($npm_lama !== '') {
            $stmt = $pdo->prepare('UPDATE data_aslab SET nama = :nama WHERE npm = :npm');
            $stmt->execute(['nama' => $nama, 'npm' => $npm_lama]);
            flash_set('sukses', 'Data aslab berhasil diperbarui.');
        } else {
            $stmt = $pdo->prepare('INSERT INTO data_aslab (npm, id_aslab, nama) VALUES (:npm, :id_aslab, :nama)');
            $stmt->execute([
                'npm'      => $npm_baru,
                'id_aslab' => buat_id_baru($pdo, 'data_aslab', 'A', 3, 'id_aslab'),
                'nama'     => $nama,
            ]);
            flash_set('sukses', 'Data aslab berhasil ditambahkan.');
        }
    } catch (PDOException $e) {
        flash_set('galat', pesan_galat_db($e, 'Data aslab gagal disimpan. Silakan coba lagi.', 'NPM aslab tersebut sudah terdaftar.'));
    }
    header('Location: kelola_aslab.php');
    exit;
}

/* klik tombol edit -> ambil data buat diisi ulang di form */
$aslab_diedit = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM data_aslab WHERE npm = :npm');
    $stmt->execute(['npm' => $_GET['edit']]);
    $aslab_diedit = $stmt->fetch() ?: null;
}

/* kelas yang diajar tiap aslab dihitung dari pengajar_materi (bukan kolom di data_aslab) */
$daftar_aslab = $pdo->query("SELECT a.*, GROUP_CONCAT(DISTINCT pm.kelas ORDER BY pm.kelas SEPARATOR ', ') AS kelas_diajar
    FROM data_aslab a
    LEFT JOIN pengajar_materi pm ON pm.aslab_npm = a.npm
    GROUP BY a.npm, a.id_aslab, a.nama
    ORDER BY a.nama")->fetchAll();

/* jadwal ngajar tiap aslab (minggu, materi, kelas, hari, jam, lab) sama kaya yg aslab liat sendiri di aslab/jadwal.php, biar admin
   juga bisa mantau dari sini */

$minggu_sekarang = minggu_semester_ini();
$daftar_pengajaran = $pdo->query("SELECT jk.kelas, jk.hari, jk.waktu, jk.lab,
        mk.nama_matkul, mk.urutan, mk.tingkat, a.nama AS nama_aslab
    FROM pengajar_materi pm
    JOIN jadwal_kelas jk ON jk.kelas = pm.kelas
    JOIN mata_kuliah mk ON mk.id = pm.mata_kuliah_id
    LEFT JOIN data_aslab a ON a.npm = pm.aslab_npm
    ORDER BY a.nama, jk.kelas, mk.urutan")->fetchAll();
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
                <p class="font-semibold text-gray-800 mb-3">
                    <?= $aslab_diedit ? 'Edit Data Aslab' : 'Tambah Data Aslab' ?>
                </p>
                <p class="text-xs text-gray-400 mb-3">
                    <?php if ($aslab_diedit): ?>
                        Lagi ngedit data <strong><?= htmlspecialchars($aslab_diedit['nama']) ?></strong>.
                        NPM nggak bisa diubah karena dipakai sebagai kunci di jadwal pengajar.
                        Kalau NPM-nya salah, hapus datanya lalu tambah ulang.
                    <?php else: ?>
                        Semua aslab login pakai 1 akun bersama. Data di sini cuma buat pendataan
                        siapa aja yang jadi aslab. Kelas yang diajar otomatis diambil dari menu Kelola Jadwal (pengajar materi).
                    <?php endif; ?>
                </p>
                <form method="POST" action="kelola_aslab.php" class="grid sm:grid-cols-2 gap-4">
                    <?= csrf_field() ?>
                    <?php if ($aslab_diedit): ?>
                        <input type="hidden" name="npm_lama" value="<?= htmlspecialchars($aslab_diedit['npm']) ?>">
                    <?php endif; ?>
                    <div>
                        <label class="text-xs font-medium text-gray-500">NPM Aslab</label>
                        <input type="text" name="npm" <?= $aslab_diedit ? 'readonly' : 'required' ?>
                               value="<?= htmlspecialchars($aslab_diedit['npm'] ?? '') ?>"
                               class="w-full mt-1 border border-gray-200 rounded-lg px-3 py-2 text-sm <?= $aslab_diedit ? 'bg-gray-50 text-gray-500 cursor-not-allowed' : '' ?>">
                    </div>
                    <div>
                        <label class="text-xs font-medium text-gray-500">Nama</label>
                        <input type="text" name="nama" required
                               value="<?= htmlspecialchars($aslab_diedit['nama'] ?? '') ?>"
                               class="w-full mt-1 border border-gray-200 rounded-lg px-3 py-2 text-sm">
                    </div>
                    <div class="sm:col-span-2 flex items-center gap-3">
                        <button type="submit" name="simpan" value="1" class="bg-labsi-700 hover:bg-labsi-800 text-white text-sm font-semibold px-5 py-2 rounded-lg">
                            <?= $aslab_diedit ? 'Simpan Perubahan' : 'Simpan' ?>
                        </button>
                        <?php if ($aslab_diedit): ?>
                            <a href="kelola_aslab.php" class="text-sm text-gray-400">Batal</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <div class="bg-white rounded-2xl border border-gray-100 overflow-x-auto">
                <table class="w-full text-sm min-w-[680px]">
                    <thead>
                        <tr class="text-left text-gray-400 text-xs uppercase border-b border-gray-100">
                            <th class="px-5 py-3">ID Aslab</th>
                            <th class="px-5 py-3">NPM</th>
                            <th class="px-5 py-3">Nama</th>
                            <th class="px-5 py-3">Kelas yang Diajar</th>
                            <th class="px-5 py-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        <?php foreach ($daftar_aslab as $item_aslab): ?>
                            <tr>
                                <td class="px-5 py-3 text-gray-500 font-mono text-xs"><?= htmlspecialchars($item_aslab['id_aslab'] ?? '-') ?></td>
                                <td class="px-5 py-3 text-gray-500"><?= htmlspecialchars($item_aslab['npm']) ?></td>
                                <td class="px-5 py-3 font-medium text-gray-700"><?= htmlspecialchars($item_aslab['nama']) ?></td>
                                <td class="px-5 py-3 text-gray-500"><?= htmlspecialchars($item_aslab['kelas_diajar'] ?? '-') ?></td>
                                <td class="px-5 py-3">
                                    <div class="flex items-center gap-3">
                                        <a href="?edit=<?= urlencode($item_aslab['npm']) ?>" class="text-xs font-semibold text-labsi-700">Edit</a>
                                        <form method="POST" class="inline-flex shrink-0" onsubmit="return confirm('Hapus data aslab ini?');"><?= csrf_field() ?><button type="submit" name="hapus" value="<?= htmlspecialchars((string)$item_aslab['npm']) ?>" class="text-xs font-semibold text-red-500">Hapus</button></form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <?php if (empty($daftar_aslab)): ?>
                            <tr><td colspan="5" class="text-center text-gray-400 py-6">Belum ada data aslab.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- tabel jadwal ngajar tiap aslab, sama kaya yg aslab liat di halaman mereka sendiri (ada badge "Aktif" juga kalau lagi jalan) -->
            
            <div class="bg-white rounded-2xl border border-gray-100 p-5">
                <p class="font-semibold text-gray-800 mb-1">Jadwal Mengajar Aslab</p>
                <p class="text-xs text-gray-400 mb-4">
                    Minggu semester berjalan: <strong>minggu ke-<?= $minggu_sekarang ?></strong>.
                </p>
                <div class="overflow-x-auto -mx-5">
                    <table class="w-full text-sm min-w-[850px]">
                        <thead>
                            <tr class="text-left text-gray-400 text-xs uppercase border-b border-gray-100">
                                <th class="px-5 py-3">Aslab</th>
                                <th class="px-5 py-3">Kelas</th>
                                <th class="px-5 py-3">Materi</th>
                                <th class="px-5 py-3">Minggu Ke-</th>
                                <th class="px-5 py-3">Hari</th>
                                <th class="px-5 py-3">Waktu</th>
                                <th class="px-5 py-3">Lab</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50">
                            <?php foreach ($daftar_pengajaran as $item_ajar):
                                [$minggu_awal, $minggu_akhir] = rentang_minggu_materi((int)$item_ajar['tingkat'], (int)$item_ajar['urutan']);
                                $sedang_berjalan = $minggu_sekarang >= $minggu_awal && $minggu_sekarang <= $minggu_akhir;
                            ?>
                                <tr class="<?= $sedang_berjalan ? 'bg-labsi-50/50' : '' ?>">
                                    <td class="px-5 py-3 font-medium text-gray-700"><?= htmlspecialchars($item_ajar['nama_aslab'] ?? '-') ?></td>
                                    <td class="px-5 py-3 text-gray-500"><?= htmlspecialchars($item_ajar['kelas']) ?></td>
                                    <td class="px-5 py-3 text-gray-500"><?= htmlspecialchars($item_ajar['nama_matkul']) ?></td>
                                    <td class="px-5 py-3 text-gray-500">
                                        Minggu <?= $minggu_awal ?>-<?= $minggu_akhir ?>
                                        <?php if ($sedang_berjalan): ?><span class="badge badge-disetujui ml-1">Aktif</span><?php endif; ?>
                                    </td>
                                    <td class="px-5 py-3 text-gray-500"><?= htmlspecialchars($item_ajar['hari']) ?></td>
                                    <td class="px-5 py-3 text-gray-500"><?= htmlspecialchars($item_ajar['waktu']) ?></td>
                                    <td class="px-5 py-3 text-gray-500"><?= htmlspecialchars($item_ajar['lab']) ?></td>
                                </tr>
                            <?php endforeach; ?>

                            <?php if (empty($daftar_pengajaran)): ?>
                                <tr><td colspan="7" class="text-center text-gray-400 py-6">Belum ada jadwal mengajar.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</div>
<?php include '../includes/footer_app.php'; ?>
</body>
</html>
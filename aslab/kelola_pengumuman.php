<?php
/* versi aslab dari admin/kelola_pengumuman.php. sekarang aslab juga bisa bikin pengumuman sendiri, sama kayak admin (tambah + hapus + liat semua pengumuman).
pengumuman dari aslab masuk ke tabel `pengumuman` yg sama dengan punya admin (kolom dibuat_oleh diisi npm aslab yg bikin), jadi otomatis muncul juga di halaman pengumuman.php (mahasiswa) dan dashboard, ga perlu ubah skema database */
    
require_once '../includes/auth_check.php';
proteksi_role(['aslab']);
require_once '../config/database.php';

$base = '../';
$page_title = 'Kelola Pengumuman - LabSI Aslab';
$active_page = 'pengumuman';
$page_heading = 'Kelola Pengumuman';

/* hapus pengumuman (lewat POST + token CSRF, bukan link GET lagi) */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hapus'])) {
    try {
        $stmt = $pdo->prepare('DELETE FROM pengumuman WHERE id = :id');
        $stmt->execute(['id' => $_POST['hapus']]);
        flash_set('sukses', 'Pengumuman berhasil dihapus.');
    } catch (PDOException $e) {
        flash_set('galat', pesan_galat_db($e, 'Pengumuman gagal dihapus. Silakan coba lagi.'));
    }
    header('Location: kelola_pengumuman.php');
    exit;
}

/* tambah / ubah pengumuman. id_edit terisi = mode edit (UPDATE), kosong = tambah baru (INSERT) */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan'])) {
    $id_edit  = trim($_POST['id_edit'] ?? '');
    $judul    = trim($_POST['judul'] ?? '');
    $isi      = trim($_POST['isi'] ?? '');
    $kategori = ($_POST['kategori'] ?? 'Informasi') === 'Penting' ? 'Penting' : 'Informasi';

    if ($judul === '' || $isi === '') {
        flash_set('galat', 'Judul dan isi pengumuman wajib diisi.');
        header('Location: kelola_pengumuman.php' . ($id_edit !== '' ? '?edit=' . urlencode($id_edit) : ''));
        exit;
    }

    try {
        if ($id_edit !== '') {
            $stmt = $pdo->prepare('UPDATE pengumuman SET judul = :judul, isi = :isi, kategori = :kategori WHERE id = :id');
            $stmt->execute(['judul' => $judul, 'isi' => $isi, 'kategori' => $kategori, 'id' => $id_edit]);
            flash_set('sukses', 'Pengumuman berhasil diperbarui.');
        } else {
            $stmt = $pdo->prepare("INSERT INTO pengumuman (id, judul, isi, kategori, tanggal, dibuat_oleh)
                VALUES (:id, :judul, :isi, :kategori, CURDATE(), :uid)");
            $stmt->execute([
                'id'       => buat_id_baru($pdo, 'pengumuman', 'PU'),
                'judul'    => $judul,
                'isi'      => $isi,
                'kategori' => $kategori,
                'uid'      => $_SESSION['user_id'],
            ]);
            flash_set('sukses', 'Pengumuman berhasil ditambahkan.');
        }
    } catch (PDOException $e) {
        flash_set('galat', pesan_galat_db($e, 'Pengumuman gagal disimpan. Silakan coba lagi.'));
    }
    header('Location: kelola_pengumuman.php');
    exit;
}

/* klik tombol Edit -> ambil datanya buat diisi ulang di form */
$pengumuman_diedit = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM pengumuman WHERE id = :id');
    $stmt->execute(['id' => $_GET['edit']]);
    $pengumuman_diedit = $stmt->fetch() ?: null;
}

// sekalian ambil nama pembuatnya (admin / aslab), soalnya sekarang lebih dari satu role yg bisa nulis pengumuman di sini 
$daftar_pengumuman = $pdo->query("SELECT p.*, u.nama AS nama_pembuat, u.role AS role_pembuat
    FROM pengumuman p
    LEFT JOIN users u ON u.npm = p.dibuat_oleh
    ORDER BY p.tanggal DESC")->fetchAll();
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
                <p class="font-semibold text-gray-800 mb-3"><?= $pengumuman_diedit ? 'Edit Pengumuman' : 'Tambah Pengumuman Baru' ?></p>
                <form method="POST" action="kelola_pengumuman.php" class="grid sm:grid-cols-2 gap-4">
                    <?= csrf_field() ?>
                    <?php if ($pengumuman_diedit): ?>
                        <input type="hidden" name="id_edit" value="<?= htmlspecialchars($pengumuman_diedit['id']) ?>">
                    <?php endif; ?>
                    <div class="sm:col-span-2">
                        <label class="text-xs font-medium text-gray-500">Judul</label>
                        <input type="text" name="judul" required maxlength="200"
                               value="<?= htmlspecialchars($pengumuman_diedit['judul'] ?? '') ?>"
                               class="w-full mt-1 border border-gray-200 rounded-lg px-3 py-2 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="text-xs font-medium text-gray-500">Isi Pengumuman</label>
                        <textarea name="isi" rows="3" required
                                  class="w-full mt-1 border border-gray-200 rounded-lg px-3 py-2 text-sm"><?= htmlspecialchars($pengumuman_diedit['isi'] ?? '') ?></textarea>
                    </div>
                    <div>
                        <label class="text-xs font-medium text-gray-500">Kategori</label>
                        <select name="kategori" class="w-full mt-1 border border-gray-200 rounded-lg px-3 py-2 text-sm">
                            <option value="Informasi" <?= ($pengumuman_diedit['kategori'] ?? '') === 'Informasi' ? 'selected' : '' ?>>Informasi</option>
                            <option value="Penting" <?= ($pengumuman_diedit['kategori'] ?? '') === 'Penting' ? 'selected' : '' ?>>Penting</option>
                        </select>
                    </div>
                    <div class="flex items-end gap-3">
                        <button type="submit" name="simpan" value="1"
                                class="bg-labsi-700 hover:bg-labsi-800 text-white text-sm font-semibold px-5 py-2 rounded-lg">
                            <?= $pengumuman_diedit ? 'Simpan Perubahan' : 'Simpan Pengumuman' ?>
                        </button>
                        <?php if ($pengumuman_diedit): ?>
                            <a href="kelola_pengumuman.php" class="text-sm text-gray-400 py-2">Batal</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <div class="bg-white rounded-2xl border border-gray-100 divide-y divide-gray-50">
                <?php foreach ($daftar_pengumuman as $item_pengumuman): ?>
                    <div class="p-5 flex items-start gap-4">
                        <div class="h-10 w-10 rounded-xl bg-labsi-50 flex items-center justify-center shrink-0 text-lg">📌</div>
                        <div class="flex-1">
                            <p class="font-semibold text-gray-800 text-sm mb-1"><?= htmlspecialchars($item_pengumuman['judul']) ?></p>
                            <p class="text-xs text-gray-500 mb-2"><?= htmlspecialchars($item_pengumuman['isi']) ?></p>
                            <p class="text-[11px] text-gray-400">
                                <?= date('d M Y', strtotime($item_pengumuman['tanggal'])) ?>
                                <?php if (!empty($item_pengumuman['nama_pembuat'])): ?>
                                    · oleh <?= htmlspecialchars($item_pengumuman['nama_pembuat']) ?>
                                    <?= $item_pengumuman['role_pembuat'] === 'admin' ? '(Admin)' : '(Aslab)' ?>
                                <?php endif; ?>
                            </p>
                        </div>
                        <span class="badge badge-<?= strtolower($item_pengumuman['kategori']) ?> shrink-0"><?= $item_pengumuman['kategori'] ?></span>
                        <a href="?edit=<?= urlencode($item_pengumuman['id']) ?>" class="text-xs font-semibold text-labsi-700 shrink-0">Edit</a>
                        <form method="POST" class="inline-flex shrink-0" onsubmit="return confirm('Hapus pengumuman ini?');"><?= csrf_field() ?><button type="submit" name="hapus" value="<?= htmlspecialchars((string)$item_pengumuman['id']) ?>" class="text-xs font-semibold text-red-500 shrink-0">Hapus</button></form>
                    </div>
                <?php endforeach; ?>

                <?php if (empty($daftar_pengumuman)): ?>
                    <p class="p-5 text-sm text-gray-400 text-center">Belum ada pengumuman.</p>
                <?php endif; ?>
            </div>
        </main>
    </div>
</div>
<?php include '../includes/footer_app.php'; ?>
</body>
</html>
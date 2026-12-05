<?php
/* halaman ini dipake aslab buat upload modul. file dipilih langsung dari komputer, terus disimpen ke folder uploads/modul/.
   alurnya: pilih tingkat dulu, baru pilih matkul, isi pertemuan dan judul, terus pilih file yang mau diupload.
   modul ga perlu dipilih berdasarkan kelas, karena modul yang sama bisa diliat dan dipake semua kelas yang mengambil matkul itu.
   aslab juga bisa liat dan hapus modul dari semua matkul.
*/
    
require_once '../includes/auth_check.php';
proteksi_role(['aslab']);
require_once '../config/database.php';

$base = '../';
$page_title = 'Kelola Modul - LabSI Aslab';
$active_page = 'materi';
$page_heading = 'Kelola Modul';

$pesan_error = '';
$tingkat_dipilih = isset($_GET['tingkat']) ? (int)$_GET['tingkat'] : 0;

/* hapus modul (POST + CSRF): baris database dan file fisiknya */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hapus'])) {
    try {
        $stmt = $pdo->prepare('SELECT file_path FROM modul WHERE id = :id');
        $stmt->execute(['id' => $_POST['hapus']]);
        $modul_dihapus = $stmt->fetch();

        $pdo->prepare('DELETE FROM modul WHERE id = :id')->execute(['id' => $_POST['hapus']]);

        if ($modul_dihapus) {
            hapus_file_praktikum($modul_dihapus['file_path']);
        }
        flash_set('sukses', 'Modul berhasil dihapus.');
    } catch (PDOException $e) {
        flash_set('galat', pesan_galat_db($e, 'Modul gagal dihapus. Silakan coba lagi.'));
    }
    header('Location: materi.php');
    exit;
}

/* simpan perubahan modul (judul, pertemuan, mata kuliah, dan file kalau diganti). semua hasilnya redirect + pesan flash */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_perubahan'])) {
    $id_edit   = trim($_POST['id_edit'] ?? '');
    $mk        = trim($_POST['mata_kuliah_id'] ?? '');
    $pertemuan = trim($_POST['pertemuan'] ?? '');
    $judul     = trim($_POST['judul'] ?? '');
    $url_balik = 'materi.php?edit=' . urlencode($id_edit);

    if ($id_edit === '' || $mk === '' || $pertemuan === '' || $judul === '') {
        redirect_flash($url_balik, 'galat', 'Mata kuliah, pertemuan, dan judul modul wajib diisi.');
    }

    /* file baru itu opsional: kalau kolom file dikosongkan, file lama dipertahankan */
    $file_baru = null;
    if (isset($_FILES['file_modul']) && $_FILES['file_modul']['error'] !== UPLOAD_ERR_NO_FILE) {
        $hasil_upload = unggah_file_praktikum('file_modul', 'modul', ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'zip', 'rar']);
        if (!$hasil_upload['sukses']) {
            redirect_flash($url_balik, 'galat', $hasil_upload['pesan']);
        }
        $file_baru = $hasil_upload['path'];
    }

    try {
        $stmt = $pdo->prepare('SELECT file_path FROM modul WHERE id = :id');
        $stmt->execute(['id' => $id_edit]);
        $modul_lama = $stmt->fetch();
        if (!$modul_lama) {
            hapus_file_praktikum($file_baru);
            redirect_flash('materi.php', 'galat', 'Modul tidak ditemukan.');
        }

        $sql = 'UPDATE modul SET mata_kuliah_id = :mk, judul = :judul, pertemuan = :pertemuan'
             . ($file_baru !== null ? ', file_path = :file_path, tanggal_upload = CURDATE()' : '')
             . ' WHERE id = :id';
        $param = ['mk' => $mk, 'judul' => $judul, 'pertemuan' => $pertemuan, 'id' => $id_edit];
        if ($file_baru !== null) {
            $param['file_path'] = $file_baru;
        }
        $pdo->prepare($sql)->execute($param);

        /* database sudah berhasil diubah, baru file lamanya dibuang */
        if ($file_baru !== null) {
            hapus_file_praktikum($modul_lama['file_path']);
        }
        flash_set('sukses', 'Modul berhasil diperbarui.');
        header('Location: materi.php');
        exit;
    } catch (PDOException $e) {
        hapus_file_praktikum($file_baru);
        redirect_flash($url_balik, 'galat', pesan_galat_db($e, 'Modul gagal diperbarui. Silakan coba lagi.'));
    }
}

/* upload modul baru */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $hasil_upload = unggah_file_praktikum('file_modul', 'modul', ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'zip', 'rar']);

    // biar form tetap nyambung ke tingkat yg lagi dipilih kalau upload gagal (aslab ga perlu pilih ulang dari awal) 
    $tingkat_dipilih = (int)($_POST['tingkat_terpilih'] ?? 0);

    if (!$hasil_upload['sukses']) {
        $pesan_error = $hasil_upload['pesan'];
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO modul (id, mata_kuliah_id, judul, pertemuan, file_path, tanggal_upload)
                VALUES (:id, :mk, :judul, :pertemuan, :file_path, CURDATE())");
            $stmt->execute([
                'id'        => buat_id_baru($pdo, 'modul', 'MD'),
                'mk'        => $_POST['mata_kuliah_id'] ?? '',
                'judul'     => trim($_POST['judul'] ?? ''),
                'pertemuan' => trim($_POST['pertemuan'] ?? ''),
                'file_path' => $hasil_upload['path'],
            ]);
            flash_set('sukses', 'Modul berhasil diupload.');
            header('Location: materi.php?tingkat=' . $tingkat_dipilih);
            exit;
        } catch (PDOException $e) {
            /* data gagal masuk database -> file yang sudah terlanjur diupload dibuang lagi biar tidak numpuk */
            hapus_file_praktikum($hasil_upload['path']);
            $pesan_error = pesan_galat_db($e, 'Modul gagal disimpan ke database. Silakan coba lagi.');
        }
    }
}

/* klik tombol Edit -> ambil datanya buat diisi ulang di form. tingkat ikut diset otomatis biar dropdown matkul-nya sesuai */
$modul_diedit = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT m.*, mk.tingkat FROM modul m JOIN mata_kuliah mk ON mk.id = m.mata_kuliah_id WHERE m.id = :id');
    $stmt->execute(['id' => $_GET['edit']]);
    $modul_diedit = $stmt->fetch() ?: null;
    if ($modul_diedit) {
        $tingkat_dipilih = (int)$modul_diedit['tingkat'];
    }
}

// matkul di tingkat yg dipilih (buat dropdown step ke-2) 
$daftar_matkul = [];
if ($tingkat_dipilih > 0) {
    $stmt = $pdo->prepare('SELECT * FROM mata_kuliah WHERE tingkat = :tingkat ORDER BY urutan');
    $stmt->execute(['tingkat' => $tingkat_dipilih]);
    $daftar_matkul = $stmt->fetchAll();
}

$daftar_modul = $pdo->query("SELECT m.*, mk.nama_matkul, mk.tingkat FROM modul m
    JOIN mata_kuliah mk ON mk.id = m.mata_kuliah_id
    ORDER BY m.tanggal_upload DESC")->fetchAll();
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
            <?php if ($modul_diedit): ?>
            <div class="bg-white rounded-2xl border border-gray-100 p-5">
                <p class="font-semibold text-gray-800 mb-3">Edit Modul</p>
                <?php if ($pesan_error): ?>
                    <div class="bg-red-50 text-red-600 text-sm rounded-lg px-4 py-2 mb-4"><?= htmlspecialchars($pesan_error) ?></div>
                <?php endif; ?>
                <form method="POST" action="materi.php" enctype="multipart/form-data" class="grid sm:grid-cols-2 gap-4">
<?= csrf_field() ?>
                    <input type="hidden" name="id_edit" value="<?= htmlspecialchars($modul_diedit['id']) ?>">
                    <div>
                        <label class="text-xs font-medium text-gray-500">Mata Kuliah (Tingkat <?= $tingkat_dipilih ?>)</label>
                        <select name="mata_kuliah_id" required class="w-full mt-1 border border-gray-200 rounded-lg px-3 py-2 text-sm">
                            <?php foreach ($daftar_matkul as $matkul): ?>
                                <option value="<?= $matkul['id'] ?>" <?= $modul_diedit['mata_kuliah_id'] === $matkul['id'] ? 'selected' : '' ?>><?= htmlspecialchars($matkul['nama_matkul']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="text-xs font-medium text-gray-500">Pertemuan</label>
                        <input type="text" name="pertemuan" required value="<?= htmlspecialchars($modul_diedit['pertemuan']) ?>"
                               class="w-full mt-1 border border-gray-200 rounded-lg px-3 py-2 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="text-xs font-medium text-gray-500">Judul Modul</label>
                        <input type="text" name="judul" required value="<?= htmlspecialchars($modul_diedit['judul']) ?>"
                               class="w-full mt-1 border border-gray-200 rounded-lg px-3 py-2 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="text-xs font-medium text-gray-500">Ganti File Modul (opsional)</label>
                        <input type="file" name="file_modul" accept=".pdf,.doc,.docx,.ppt,.pptx,.zip,.rar"
                               class="w-full mt-1 border border-gray-200 rounded-lg px-3 py-2 text-sm bg-white file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-labsi-50 file:text-labsi-700 file:text-xs file:font-semibold">
                        <p class="text-[11px] text-gray-400 mt-1">
                            File saat ini: <?= htmlspecialchars(basename($modul_diedit['file_path'] ?? '-')) ?>. Kosongkan kalau file tidak ingin diganti. Maks 20MB.
                        </p>
                    </div>
                    <div class="sm:col-span-2 flex items-center gap-3">
                        <button type="submit" name="simpan_perubahan" value="1" class="bg-labsi-700 hover:bg-labsi-800 text-white text-sm font-semibold px-5 py-2 rounded-lg">Simpan Perubahan</button>
                        <a href="materi.php" class="text-sm text-gray-400">Batal</a>
                    </div>
                </form>
            </div>
            <?php else: ?>
            <div class="bg-white rounded-2xl border border-gray-100 p-5">
                <p class="font-semibold text-gray-800 mb-3">Upload Modul Baru</p>

                <?php if ($pesan_error): ?>
                    <div class="bg-red-50 text-red-600 text-sm rounded-lg px-4 py-2 mb-4"><?= htmlspecialchars($pesan_error) ?></div>
                <?php endif; ?>

                <form method="GET" class="mb-4">
                    <label class="text-xs font-medium text-gray-500 block mb-1">1. Pilih Tingkat</label>
                    <select name="tingkat" onchange="this.form.submit()" class="w-full sm:w-1/2 border border-gray-200 rounded-lg px-3 py-2 text-sm">
                        <option value="0">-- Pilih Tingkat --</option>
                        <option value="1" <?= $tingkat_dipilih === 1 ? 'selected' : '' ?>>Tingkat 1</option>
                        <option value="2" <?= $tingkat_dipilih === 2 ? 'selected' : '' ?>>Tingkat 2</option>
                        <option value="3" <?= $tingkat_dipilih === 3 ? 'selected' : '' ?>>Tingkat 3</option>
                    </select>
                </form>

                <?php if ($tingkat_dipilih > 0): ?>
                    <form method="POST" enctype="multipart/form-data" class="grid sm:grid-cols-2 gap-4 pt-4 border-t border-gray-100">
<?= csrf_field() ?>
                        <input type="hidden" name="tingkat_terpilih" value="<?= $tingkat_dipilih ?>">
                        <div>
                            <label class="text-xs font-medium text-gray-500">2. Mata Kuliah</label>
                            <select name="mata_kuliah_id" required class="w-full mt-1 border border-gray-200 rounded-lg px-3 py-2 text-sm">
                                <?php foreach ($daftar_matkul as $matkul): ?>
                                    <option value="<?= $matkul['id'] ?>"><?= htmlspecialchars($matkul['nama_matkul']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="text-xs font-medium text-gray-500">Pertemuan</label>
                            <input type="text" name="pertemuan" required class="w-full mt-1 border border-gray-200 rounded-lg px-3 py-2 text-sm" placeholder="Modul Pertemuan 1 - 6">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="text-xs font-medium text-gray-500">Judul Modul</label>
                            <input type="text" name="judul" required class="w-full mt-1 border border-gray-200 rounded-lg px-3 py-2 text-sm">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="text-xs font-medium text-gray-500">File Modul</label>
                            <input type="file" name="file_modul" required accept=".pdf,.doc,.docx,.ppt,.pptx,.zip,.rar"
                                   class="w-full mt-1 border border-gray-200 rounded-lg px-3 py-2 text-sm bg-white file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-labsi-50 file:text-labsi-700 file:text-xs file:font-semibold">
                            <p class="text-[11px] text-gray-400 mt-1">Format: PDF, Word, PowerPoint, atau ZIP/RAR. Maks 20MB.</p>
                        </div>
                        <div class="sm:col-span-2">
                            <button type="submit" class="bg-labsi-700 hover:bg-labsi-800 text-white text-sm font-semibold px-5 py-2 rounded-lg">Upload Modul</button>
                        </div>
                    </form>
                <?php else: ?>
                    <p class="text-sm text-gray-400">Pilih tingkat dulu buat mulai upload modul.</p>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <div class="bg-white rounded-2xl border border-gray-100 divide-y divide-gray-50">
                <p class="font-semibold text-gray-800 p-5 pb-0">Modul yang Sudah Diupload</p>
                <?php foreach ($daftar_modul as $item_modul): ?>
                    <div class="p-5 flex items-center gap-4">
                        <div class="h-10 w-10 rounded-xl bg-labsi-50 flex items-center justify-center shrink-0 text-lg">📘</div>
                        <div class="flex-1">
                            <p class="text-xs font-semibold text-labsi-700 mb-1">Tingkat <?= $item_modul['tingkat'] ?> · <?= htmlspecialchars($item_modul['nama_matkul']) ?></p>
                            <p class="font-medium text-gray-800 text-sm"><?= htmlspecialchars($item_modul['judul']) ?></p>
                            <p class="text-xs text-gray-500"><?= htmlspecialchars($item_modul['pertemuan']) ?></p>
                            <p class="text-[11px] text-gray-400"><?= date('d M Y', strtotime($item_modul['tanggal_upload'])) ?></p>
                        </div>
                        <a href="?edit=<?= urlencode($item_modul['id']) ?>" class="text-xs font-semibold text-labsi-700 shrink-0">Edit</a>
                        <a href="<?= $base . htmlspecialchars($item_modul['file_path'] ?? '#') ?>" download
                           class="h-9 w-9 rounded-lg bg-labsi-100 text-labsi-700 flex items-center justify-center hover:bg-labsi-700 hover:text-white transition shrink-0">⬇️</a>
                        <form method="POST" class="inline-flex shrink-0" onsubmit="return confirm('Hapus modul ini? File-nya juga akan dihapus dari server.');"><?= csrf_field() ?><button type="submit" name="hapus" value="<?= htmlspecialchars((string)$item_modul['id']) ?>" class="text-xs font-semibold text-red-500 shrink-0">Hapus</button></form>
                    </div>
                <?php endforeach; ?>

                <?php if (empty($daftar_modul)): ?>
                    <p class="p-5 text-sm text-gray-400 text-center">Belum ada modul yang diupload.</p>
                <?php endif; ?>
            </div>
        </main>
    </div>
</div>
<?php include '../includes/footer_app.php'; ?>
</body>
</html>
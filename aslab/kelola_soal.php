<?php
/* alur kirim soal LP/LA: pilih tingkat -> pilih kelas (khusus kelas di tingkat itu) -> baru isi matkul, pertemuan, kategori (LP/LA), judul, dan choose file (PDF).
beda sama modul: soal LP/LA di-scope per kelas (kolom `kelas`), soalnya tiap kelas dipegang aslab yg beda, jadi soal yg dikirim bisa beda walau tingkat & matkulnya sama. modul tetap sama buat semua kelas di tingkat yg sama (liat aslab/materi.php). upload PDF-nya beneran pake unggah_file_praktikum(), bukan ketik path/url manual */
    
require_once '../includes/auth_check.php';
proteksi_role(['aslab']);
require_once '../config/database.php';

$base = '../';
$page_title = 'Kirim Soal LP/LA - LabSI Aslab';
$active_page = 'soal';
$page_heading = 'Kirim Soal LP & LA (PDF)';

$pesan_error = '';
$tingkat_dipilih = isset($_GET['tingkat']) ? (int)$_GET['tingkat'] : 0;
$kelas_dipilih   = trim($_GET['kelas'] ?? '');

/* hapus soal (POST + CSRF): baris database dan file fisiknya */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hapus'])) {
    try {
        $stmt = $pdo->prepare('SELECT file_path FROM soal_lp_la WHERE id = :id');
        $stmt->execute(['id' => $_POST['hapus']]);
        $soal_dihapus = $stmt->fetch();

        $pdo->prepare('DELETE FROM soal_lp_la WHERE id = :id')->execute(['id' => $_POST['hapus']]);

        if ($soal_dihapus) {
            hapus_file_praktikum($soal_dihapus['file_path']);
        }
        flash_set('sukses', 'Soal berhasil dihapus.');
    } catch (PDOException $e) {
        flash_set('galat', pesan_galat_db($e, 'Soal gagal dihapus. Silakan coba lagi.'));
    }
    header('Location: kelola_soal.php');
    exit;
}

/* simpan perubahan soal (mata kuliah, kelas, kategori, pertemuan, judul, dan file PDF kalau diganti) */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_perubahan'])) {
    $id_edit   = trim($_POST['id_edit'] ?? '');
    $mk        = trim($_POST['mata_kuliah_id'] ?? '');
    $kelas     = trim($_POST['kelas'] ?? '');
    $kategori  = in_array($_POST['kategori'] ?? '', ['lp', 'la'], true) ? $_POST['kategori'] : 'lp';
    $pertemuan = trim($_POST['pertemuan'] ?? '');
    $judul     = trim($_POST['judul'] ?? '');
    $url_balik = 'kelola_soal.php?edit=' . urlencode($id_edit);

    if ($id_edit === '' || $mk === '' || $kelas === '' || $pertemuan === '' || $judul === '') {
        redirect_flash($url_balik, 'galat', 'Mata kuliah, kelas, pertemuan, dan judul soal wajib diisi.');
    }

    /* file baru itu opsional: kalau kolom file dikosongkan, file lama dipertahankan */
    $file_baru = null;
    if (isset($_FILES['file_soal']) && $_FILES['file_soal']['error'] !== UPLOAD_ERR_NO_FILE) {
        $hasil_upload = unggah_file_praktikum('file_soal', 'soal_lp_la', ['pdf']);
        if (!$hasil_upload['sukses']) {
            redirect_flash($url_balik, 'galat', $hasil_upload['pesan']);
        }
        $file_baru = $hasil_upload['path'];
    }

    try {
        $stmt = $pdo->prepare('SELECT file_path FROM soal_lp_la WHERE id = :id');
        $stmt->execute(['id' => $id_edit]);
        $soal_lama = $stmt->fetch();
        if (!$soal_lama) {
            hapus_file_praktikum($file_baru);
            redirect_flash('kelola_soal.php', 'galat', 'Soal tidak ditemukan.');
        }

        $sql = 'UPDATE soal_lp_la SET mata_kuliah_id = :mk, kelas = :kelas, kategori = :kategori, pertemuan = :pertemuan, judul = :judul'
             . ($file_baru !== null ? ', file_path = :file_path, tanggal_upload = CURDATE()' : '')
             . ' WHERE id = :id';
        $param = ['mk' => $mk, 'kelas' => $kelas, 'kategori' => $kategori, 'pertemuan' => $pertemuan, 'judul' => $judul, 'id' => $id_edit];
        if ($file_baru !== null) {
            $param['file_path'] = $file_baru;
        }
        $pdo->prepare($sql)->execute($param);

        if ($file_baru !== null) {
            hapus_file_praktikum($soal_lama['file_path']);
        }
        flash_set('sukses', 'Soal berhasil diperbarui.');
        header('Location: kelola_soal.php');
        exit;
    } catch (PDOException $e) {
        hapus_file_praktikum($file_baru);
        redirect_flash($url_balik, 'galat', pesan_galat_db($e, 'Soal gagal diperbarui. Silakan coba lagi.'));
    }
}

/* kirim soal baru */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $hasil_upload = unggah_file_praktikum('file_soal', 'soal_lp_la', ['pdf']);

    /* biar form tetap nyambung ke tingkat & kelas yg lagi dipilih
       kalau upload gagal (aslab ga perlu pilih ulang dari awal) */
    $tingkat_dipilih = (int)($_POST['tingkat_terpilih'] ?? 0);
    $kelas_dipilih   = trim($_POST['kelas_terpilih'] ?? '');

    if (!$hasil_upload['sukses']) {
        $pesan_error = $hasil_upload['pesan'];
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO soal_lp_la (id, mata_kuliah_id, kelas, kategori, pertemuan, judul, file_path, tanggal_upload)
                VALUES (:id, :mk, :kelas, :kategori, :pertemuan, :judul, :file_path, CURDATE())");
            $stmt->execute([
                'id'        => buat_id_baru($pdo, 'soal_lp_la', 'SP'),
                'mk'        => $_POST['mata_kuliah_id'] ?? '',
                'kelas'     => $kelas_dipilih !== '' ? $kelas_dipilih : null,
                'kategori'  => in_array($_POST['kategori'] ?? '', ['lp', 'la'], true) ? $_POST['kategori'] : 'lp',
                'pertemuan' => trim($_POST['pertemuan'] ?? ''),
                'judul'     => trim($_POST['judul'] ?? ''),
                'file_path' => $hasil_upload['path'],
            ]);
            flash_set('sukses', 'Soal berhasil dikirim.');
            header('Location: kelola_soal.php?tingkat=' . $tingkat_dipilih . '&kelas=' . urlencode($kelas_dipilih));
            exit;
        } catch (PDOException $e) {
            hapus_file_praktikum($hasil_upload['path']);
            $pesan_error = pesan_galat_db($e, 'Soal gagal disimpan ke database. Silakan coba lagi.');
        }
    }
}

/* klik tombol Edit -> ambil datanya buat diisi ulang di form. tingkat dan kelas ikut diset otomatis biar dropdown-nya sesuai */
$soal_diedit = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT s.*, mk.tingkat FROM soal_lp_la s JOIN mata_kuliah mk ON mk.id = s.mata_kuliah_id WHERE s.id = :id');
    $stmt->execute(['id' => $_GET['edit']]);
    $soal_diedit = $stmt->fetch() ?: null;
    if ($soal_diedit) {
        $tingkat_dipilih = (int)$soal_diedit['tingkat'];
        $kelas_dipilih   = (string)($soal_diedit['kelas'] ?? '');
    }
}

// daftar kelas di tingkat yg dipilih (angka pertama nama kelas = tingkat, liat fungsi deteksi_tingkat() di config/database.php) 

$daftar_kelas = [];
if ($tingkat_dipilih > 0) {
    $stmt = $pdo->prepare("SELECT * FROM jadwal_kelas WHERE LEFT(kelas, 1) = :tingkat ORDER BY kelas");
    $stmt->execute(['tingkat' => $tingkat_dipilih]);
    $daftar_kelas = $stmt->fetchAll();
}

// matkul di tingkat yg dipilih (buat dropdown di step terakhir) 
$daftar_matkul = [];
if ($tingkat_dipilih > 0) {
    $stmt = $pdo->prepare('SELECT * FROM mata_kuliah WHERE tingkat = :tingkat ORDER BY urutan');
    $stmt->execute(['tingkat' => $tingkat_dipilih]);
    $daftar_matkul = $stmt->fetchAll();
}

$daftar_soal = $pdo->query("SELECT s.*, mk.nama_matkul, mk.tingkat FROM soal_lp_la s
    JOIN mata_kuliah mk ON mk.id = s.mata_kuliah_id
    ORDER BY mk.tingkat, s.kelas, mk.urutan, s.kategori")->fetchAll();

$label_kategori = ['lp' => 'Laporan Pendahuluan', 'la' => 'Laporan Akhir'];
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
            <?php if ($soal_diedit): ?>
            <div class="bg-white rounded-2xl border border-gray-100 p-5">
                <p class="font-semibold text-gray-800 mb-3">Edit Soal LP/LA</p>
                <form method="POST" action="kelola_soal.php" enctype="multipart/form-data" class="grid sm:grid-cols-2 gap-4">
<?= csrf_field() ?>
                    <input type="hidden" name="id_edit" value="<?= htmlspecialchars($soal_diedit['id']) ?>">
                    <div>
                        <label class="text-xs font-medium text-gray-500">Kelas (Tingkat <?= $tingkat_dipilih ?>)</label>
                        <select name="kelas" required class="w-full mt-1 border border-gray-200 rounded-lg px-3 py-2 text-sm">
                            <?php foreach ($daftar_kelas as $item_kelas): ?>
                                <option value="<?= htmlspecialchars($item_kelas['kelas']) ?>" <?= $kelas_dipilih === $item_kelas['kelas'] ? 'selected' : '' ?>><?= htmlspecialchars($item_kelas['kelas']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="text-xs font-medium text-gray-500">Mata Kuliah</label>
                        <select name="mata_kuliah_id" required class="w-full mt-1 border border-gray-200 rounded-lg px-3 py-2 text-sm">
                            <?php foreach ($daftar_matkul as $item_matkul): ?>
                                <option value="<?= $item_matkul['id'] ?>" <?= $soal_diedit['mata_kuliah_id'] === $item_matkul['id'] ? 'selected' : '' ?>><?= htmlspecialchars($item_matkul['nama_matkul']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="text-xs font-medium text-gray-500">Pertemuan</label>
                        <input type="text" name="pertemuan" required value="<?= htmlspecialchars($soal_diedit['pertemuan'] ?? '') ?>"
                               class="w-full mt-1 border border-gray-200 rounded-lg px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="text-xs font-medium text-gray-500">Kategori</label>
                        <select name="kategori" required class="w-full mt-1 border border-gray-200 rounded-lg px-3 py-2 text-sm">
                            <option value="lp" <?= $soal_diedit['kategori'] === 'lp' ? 'selected' : '' ?>>Laporan Pendahuluan</option>
                            <option value="la" <?= $soal_diedit['kategori'] === 'la' ? 'selected' : '' ?>>Laporan Akhir</option>
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="text-xs font-medium text-gray-500">Judul Soal</label>
                        <input type="text" name="judul" required value="<?= htmlspecialchars($soal_diedit['judul']) ?>"
                               class="w-full mt-1 border border-gray-200 rounded-lg px-3 py-2 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="text-xs font-medium text-gray-500">Ganti File Soal (PDF, opsional)</label>
                        <input type="file" name="file_soal" accept=".pdf"
                               class="w-full mt-1 border border-gray-200 rounded-lg px-3 py-2 text-sm bg-white file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-labsi-50 file:text-labsi-700 file:text-xs file:font-semibold">
                        <p class="text-[11px] text-gray-400 mt-1">
                            File saat ini: <?= htmlspecialchars(basename($soal_diedit['file_path'] ?? '-')) ?>. Kosongkan kalau file tidak ingin diganti. Maks 20MB.
                        </p>
                    </div>
                    <div class="sm:col-span-2 flex items-center gap-3">
                        <button type="submit" name="simpan_perubahan" value="1" class="bg-labsi-700 hover:bg-labsi-800 text-white text-sm font-semibold px-5 py-2 rounded-lg">Simpan Perubahan</button>
                        <a href="kelola_soal.php" class="text-sm text-gray-400">Batal</a>
                    </div>
                </form>
            </div>
            <?php else: ?>
            <div class="bg-white rounded-2xl border border-gray-100 p-5">
                <p class="font-semibold text-gray-800 mb-3">Kirim Soal Baru (PDF)</p>

                <?php if ($pesan_error): ?>
                    <div class="bg-red-50 text-red-600 text-sm rounded-lg px-4 py-2 mb-4"><?= htmlspecialchars($pesan_error) ?></div>
                <?php endif; ?>

                <form method="GET" class="grid sm:grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="text-xs font-medium text-gray-500 block mb-1">1. Pilih Tingkat</label>
                        <select name="tingkat" onchange="this.form.submit()" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm">
                            <option value="0">-- Pilih Tingkat --</option>
                            <option value="1" <?= $tingkat_dipilih === 1 ? 'selected' : '' ?>>Tingkat 1</option>
                            <option value="2" <?= $tingkat_dipilih === 2 ? 'selected' : '' ?>>Tingkat 2</option>
                            <option value="3" <?= $tingkat_dipilih === 3 ? 'selected' : '' ?>>Tingkat 3</option>
                        </select>
                    </div>
                    <div>
                        <label class="text-xs font-medium text-gray-500 block mb-1">2. Pilih Kelas</label>
                        <select name="kelas" onchange="this.form.submit()" <?= $tingkat_dipilih === 0 ? 'disabled' : '' ?>
                                class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm disabled:bg-gray-50 disabled:text-gray-400">
                            <option value="">-- Pilih Kelas --</option>
                            <?php foreach ($daftar_kelas as $item_kelas): ?>
                                <option value="<?= htmlspecialchars($item_kelas['kelas']) ?>" <?= $kelas_dipilih === $item_kelas['kelas'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($item_kelas['kelas']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if ($tingkat_dipilih > 0): ?>
                            <input type="hidden" name="tingkat" value="<?= $tingkat_dipilih ?>">
                        <?php endif; ?>
                    </div>
                </form>

                <?php if ($tingkat_dipilih > 0 && $kelas_dipilih !== ''): ?>
                    <form method="POST" enctype="multipart/form-data" class="grid sm:grid-cols-2 gap-4 pt-4 border-t border-gray-100">
<?= csrf_field() ?>
                        <input type="hidden" name="tingkat_terpilih" value="<?= $tingkat_dipilih ?>">
                        <input type="hidden" name="kelas_terpilih" value="<?= htmlspecialchars($kelas_dipilih) ?>">
                        <div class="sm:col-span-2 text-xs text-labsi-700 font-semibold bg-labsi-50 rounded-lg px-3 py-2">
                            Mengirim soal untuk kelas <?= htmlspecialchars($kelas_dipilih) ?> (Tingkat <?= $tingkat_dipilih ?>)
                        </div>
                        <div>
                            <label class="text-xs font-medium text-gray-500">Mata Kuliah</label>
                            <select name="mata_kuliah_id" required class="w-full mt-1 border border-gray-200 rounded-lg px-3 py-2 text-sm">
                                <?php foreach ($daftar_matkul as $item_matkul): ?>
                                    <option value="<?= $item_matkul['id'] ?>"><?= htmlspecialchars($item_matkul['nama_matkul']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="text-xs font-medium text-gray-500">Pertemuan</label>
                            <input type="text" name="pertemuan" required class="w-full mt-1 border border-gray-200 rounded-lg px-3 py-2 text-sm" placeholder="Minggu 1">
                        </div>
                        <div>
                            <label class="text-xs font-medium text-gray-500">Kategori</label>
                            <select name="kategori" required class="w-full mt-1 border border-gray-200 rounded-lg px-3 py-2 text-sm">
                                <option value="lp">Laporan Pendahuluan</option>
                                <option value="la">Laporan Akhir</option>
                            </select>
                        </div>
                        <div>
                            <label class="text-xs font-medium text-gray-500">Judul Soal</label>
                            <input type="text" name="judul" required class="w-full mt-1 border border-gray-200 rounded-lg px-3 py-2 text-sm" placeholder="Soal LP Prolog - Minggu 1">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="text-xs font-medium text-gray-500">File Soal (PDF)</label>
                            <input type="file" name="file_soal" required accept=".pdf"
                                   class="w-full mt-1 border border-gray-200 rounded-lg px-3 py-2 text-sm bg-white file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-labsi-50 file:text-labsi-700 file:text-xs file:font-semibold">
                            <p class="text-[11px] text-gray-400 mt-1">Format: PDF saja. Maks 20MB.</p>
                        </div>
                        <div class="sm:col-span-2">
                            <button type="submit" class="bg-labsi-700 hover:bg-labsi-800 text-white text-sm font-semibold px-5 py-2 rounded-lg">Kirim Soal</button>
                        </div>
                    </form>
                <?php elseif ($tingkat_dipilih > 0): ?>
                    <p class="text-sm text-gray-400 pt-2 border-t border-gray-100">Pilih kelas dulu buat lanjut kirim soal.</p>
                <?php else: ?>
                    <p class="text-sm text-gray-400">Pilih tingkat dulu buat mulai kirim soal.</p>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <div class="bg-white rounded-2xl border border-gray-100 divide-y divide-gray-50">
                <p class="font-semibold text-gray-800 p-5 pb-0">Soal yang Sudah Dikirim</p>
                <?php foreach ($daftar_soal as $item_soal): ?>
                    <div class="p-5 flex items-center gap-4">
                        <div class="h-10 w-10 rounded-xl bg-labsi-50 flex items-center justify-center shrink-0 text-lg">📄</div>
                        <div class="flex-1">
                            <p class="text-xs font-semibold text-labsi-700 mb-1">
                                Tingkat <?= $item_soal['tingkat'] ?> · Kelas <?= htmlspecialchars($item_soal['kelas'] ?? '-') ?> ·
                                <?= htmlspecialchars($item_soal['nama_matkul']) ?> · <?= $label_kategori[$item_soal['kategori']] ?>
                            </p>
                            <p class="text-sm text-gray-700"><?= htmlspecialchars($item_soal['judul']) ?></p>
                            <p class="text-[11px] text-gray-400"><?= htmlspecialchars($item_soal['pertemuan'] ?? '-') ?> · <?= date('d M Y', strtotime($item_soal['tanggal_upload'])) ?></p>
                        </div>
                        <a href="?edit=<?= urlencode($item_soal['id']) ?>" class="text-xs font-semibold text-labsi-700 shrink-0">Edit</a>
                        <a href="<?= $base . htmlspecialchars($item_soal['file_path'] ?? '#') ?>" download
                           class="h-9 w-9 rounded-lg bg-labsi-100 text-labsi-700 flex items-center justify-center hover:bg-labsi-700 hover:text-white transition shrink-0">⬇️</a>
                        <form method="POST" class="inline-flex shrink-0" onsubmit="return confirm('Hapus soal ini? File-nya juga akan dihapus dari server.');"><?= csrf_field() ?><button type="submit" name="hapus" value="<?= htmlspecialchars((string)$item_soal['id']) ?>" class="text-xs font-semibold text-red-500 shrink-0">Hapus</button></form>
                    </div>
                <?php endforeach; ?>

                <?php if (empty($daftar_soal)): ?>
                    <p class="p-5 text-sm text-gray-400 text-center">Belum ada soal LP/LA yang dikirim.</p>
                <?php endif; ?>
            </div>
        </main>
    </div>
</div>
<?php include '../includes/footer_app.php'; ?>
</body>
</html>
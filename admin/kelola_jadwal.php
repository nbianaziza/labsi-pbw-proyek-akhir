<?php
/* halaman admin buat atur 2 hal:
   1. jadwal kelas - slot hari+jam+lab tetap per kelas (1 kelas = 1 slot)
   2. pengajar materi - aslab yg ngajar tiap matkul di tiap kelas
      (materi & minggunya sama se-tingkat, cuma aslabnya beda per kelas) */
require_once '../includes/auth_check.php';
proteksi_role(['admin']);
require_once '../config/database.php';

$base = '../';
$page_title = 'Kelola Jadwal - LabSI Admin';
$active_page = 'jadwal';
$page_heading = 'Kelola Jadwal Praktikum';

/* simpan / update slot jadwal kelas */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_jadwal_kelas'])) {
    $kelas = trim($_POST['kelas'] ?? '');
    $hari  = trim($_POST['hari'] ?? '');
    $waktu = trim($_POST['waktu'] ?? '');
    $lab   = trim($_POST['lab'] ?? '');

    if ($kelas === '' || $hari === '' || $waktu === '' || $lab === '') {
        flash_set('galat', 'Kelas, hari, waktu, dan lab wajib diisi.');
    } else {
        try {
            $ada = $pdo->prepare('SELECT id FROM jadwal_kelas WHERE kelas = :kelas');
            $ada->execute(['kelas' => $kelas]);
            $id_ada = $ada->fetchColumn();

            if ($id_ada) {
                $stmt = $pdo->prepare('UPDATE jadwal_kelas SET hari = :hari, waktu = :waktu, lab = :lab WHERE id = :id');
                $stmt->execute(['hari' => $hari, 'waktu' => $waktu, 'lab' => $lab, 'id' => $id_ada]);
                flash_set('sukses', 'Jadwal kelas ' . $kelas . ' berhasil diperbarui.');
            } else {
                $stmt = $pdo->prepare('INSERT INTO jadwal_kelas (id, kelas, hari, waktu, lab) VALUES (:id, :kelas, :hari, :waktu, :lab)');
                $stmt->execute([
                    'id'    => buat_id_baru($pdo, 'jadwal_kelas', 'JK'),
                    'kelas' => $kelas,
                    'hari'  => $hari,
                    'waktu' => $waktu,
                    'lab'   => $lab,
                ]);
                flash_set('sukses', 'Jadwal kelas ' . $kelas . ' berhasil ditambahkan.');
            }
        } catch (PDOException $e) {
            flash_set('galat', pesan_galat_db($e, 'Jadwal kelas gagal disimpan. Silakan coba lagi.'));
        }
    }
    header('Location: kelola_jadwal.php');
    exit;
}

/* simpan / update pengajar materi */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_pengajar'])) {
    $kelas = trim($_POST['kelas_pengajar'] ?? '');
    $mk    = trim($_POST['mata_kuliah_id'] ?? '');
    $aslab = ($_POST['aslab_npm'] ?? '') !== '' ? $_POST['aslab_npm'] : null;

    try {
        $cek_kelas = $pdo->prepare('SELECT 1 FROM jadwal_kelas WHERE kelas = :kelas');
        $cek_kelas->execute(['kelas' => $kelas]);

        if ($kelas === '' || $mk === '') {
            flash_set('galat', 'Kelas dan mata kuliah wajib diisi.');
        } elseif (!$cek_kelas->fetchColumn()) {
            flash_set('galat', 'Kelas ' . $kelas . ' belum punya jadwal. Tambahkan dulu di bagian "1. Jadwal Kelas".');
        } else {
            $ada = $pdo->prepare('SELECT id FROM pengajar_materi WHERE kelas = :kelas AND mata_kuliah_id = :mk');
            $ada->execute(['kelas' => $kelas, 'mk' => $mk]);
            $id_ada = $ada->fetchColumn();

            if ($id_ada) {
                $stmt = $pdo->prepare('UPDATE pengajar_materi SET aslab_npm = :aslab WHERE id = :id');
                $stmt->execute(['aslab' => $aslab, 'id' => $id_ada]);
            } else {
                $stmt = $pdo->prepare('INSERT INTO pengajar_materi (id, kelas, mata_kuliah_id, aslab_npm) VALUES (:id, :kelas, :mk, :aslab)');
                $stmt->execute([
                    'id'    => buat_id_baru($pdo, 'pengajar_materi', 'PM'),
                    'kelas' => $kelas,
                    'mk'    => $mk,
                    'aslab' => $aslab,
                ]);
            }
            flash_set('sukses', 'Pengajar materi untuk kelas ' . $kelas . ' berhasil disimpan.');
        }
    } catch (PDOException $e) {
        flash_set('galat', pesan_galat_db($e, 'Pengajar materi gagal disimpan. Silakan coba lagi.'));
    }
    header('Location: kelola_jadwal.php');
    exit;
}

/* hapus slot jadwal kelas (POST + CSRF). pengajar materi kelas itu ikut terhapus (ON DELETE CASCADE) */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hapus_kelas'])) {
    try {
        $pdo->prepare('DELETE FROM jadwal_kelas WHERE id = :id')->execute(['id' => $_POST['hapus_kelas']]);
        flash_set('sukses', 'Slot jadwal kelas berhasil dihapus.');
    } catch (PDOException $e) {
        flash_set('galat', pesan_galat_db($e, 'Slot jadwal gagal dihapus. Silakan coba lagi.'));
    }
    header('Location: kelola_jadwal.php');
    exit;
}

/* klik Edit di tabel slot kelas -> ambil datanya buat diisi ulang di form 1 */
$jadwal_diedit = null;
if (isset($_GET['edit_kelas'])) {
    $stmt = $pdo->prepare('SELECT * FROM jadwal_kelas WHERE id = :id');
    $stmt->execute(['id' => $_GET['edit_kelas']]);
    $jadwal_diedit = $stmt->fetch() ?: null;
}

/* klik Edit di tabel jadwal lengkap -> isi form 2 (pengajar materi) dengan kelas + materi itu. yang bisa diubah cuma aslab-nya */
$pengajar_diedit = null;
if (isset($_GET['edit_pengajar'], $_GET['mk'])) {
    $stmt = $pdo->prepare('SELECT jk.kelas, mk.id AS mata_kuliah_id, mk.nama_matkul, pm.aslab_npm
        FROM jadwal_kelas jk
        JOIN mata_kuliah mk ON mk.id = :mk
        LEFT JOIN pengajar_materi pm ON pm.kelas = jk.kelas AND pm.mata_kuliah_id = mk.id
        WHERE jk.kelas = :kelas');
    $stmt->execute(['mk' => $_GET['mk'], 'kelas' => $_GET['edit_pengajar']]);
    $pengajar_diedit = $stmt->fetch() ?: null;
}

$daftar_aslab = $pdo->query('SELECT * FROM data_aslab ORDER BY nama')->fetchAll();
$mata_kuliah  = $pdo->query('SELECT * FROM mata_kuliah ORDER BY tingkat, urutan')->fetchAll();

$daftar_jadwal_kelas = $pdo->query('SELECT * FROM jadwal_kelas ORDER BY kelas')->fetchAll();

/* kata kunci pencarian buat tabel "Jadwal Lengkap per Kelas" */
$cari = trim($_GET['cari'] ?? '');

$sql_pengajaran = "SELECT jk.kelas, jk.hari, jk.waktu, jk.lab,
        mk.nama_matkul, mk.urutan, mk.tingkat, mk.id AS mata_kuliah_id, pm.aslab_npm, a.nama AS nama_aslab
    FROM jadwal_kelas jk
    JOIN mata_kuliah mk ON mk.tingkat = (CASE WHEN jk.kelas REGEXP '^[0-9]' THEN CAST(LEFT(jk.kelas, 1) AS UNSIGNED) ELSE 0 END)
    LEFT JOIN pengajar_materi pm ON pm.kelas = jk.kelas AND pm.mata_kuliah_id = mk.id
    LEFT JOIN data_aslab a ON a.npm = pm.aslab_npm";

$parameter_cari = [];
if ($cari !== '') {
    $sql_pengajaran .= " WHERE jk.kelas LIKE :cari1
        OR mk.nama_matkul LIKE :cari2
        OR a.nama LIKE :cari3
        OR jk.hari LIKE :cari4
        OR jk.lab LIKE :cari5";
    $kata_kunci = '%' . $cari . '%';
    $parameter_cari = [
        'cari1' => $kata_kunci, 'cari2' => $kata_kunci, 'cari3' => $kata_kunci,
        'cari4' => $kata_kunci, 'cari5' => $kata_kunci,
    ];
}
$sql_pengajaran .= " ORDER BY jk.kelas, mk.urutan";

$stmt_pengajaran = $pdo->prepare($sql_pengajaran);
$stmt_pengajaran->execute($parameter_cari);
$daftar_pengajaran = $stmt_pengajaran->fetchAll();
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
                <p class="font-semibold text-gray-800 mb-1"><?= $jadwal_diedit ? '1. Edit Jadwal Kelas ' . htmlspecialchars($jadwal_diedit['kelas']) : '1. Jadwal Kelas' ?></p>
                <p class="text-xs text-gray-400 mb-3">
                    <?= $jadwal_diedit
                        ? 'Nama kelas tidak bisa diubah (dipakai sebagai kunci data lain). Ubah hari, waktu, atau lab lalu simpan.'
                        : '1 kelas cuma punya 1 slot hari+jam+lab, tetap sepanjang semester. Klik Edit di tabel bawah buat ngubah slot yang sudah ada.' ?>
                </p>
                <form method="POST" action="kelola_jadwal.php" class="grid sm:grid-cols-4 gap-4">
<?= csrf_field() ?>
                    <div>
                        <label class="text-xs font-medium text-gray-500">Kelas</label>
                        <input type="text" name="kelas" required <?= $jadwal_diedit ? 'readonly' : '' ?>
                               value="<?= htmlspecialchars($jadwal_diedit['kelas'] ?? '') ?>"
                               class="w-full mt-1 border border-gray-200 rounded-lg px-3 py-2 text-sm <?= $jadwal_diedit ? 'bg-gray-50 text-gray-500 cursor-not-allowed' : '' ?>" placeholder="3KA32">
                    </div>
                    <div>
                        <label class="text-xs font-medium text-gray-500">Hari</label>
                        <select name="hari" required class="w-full mt-1 border border-gray-200 rounded-lg px-3 py-2 text-sm">
                            <?php foreach (['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'] as $opsi_hari): ?>
                                <option value="<?= $opsi_hari ?>" <?= ($jadwal_diedit['hari'] ?? '') === $opsi_hari ? 'selected' : '' ?>><?= $opsi_hari ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="text-xs font-medium text-gray-500">Waktu</label>
                        <input type="text" name="waktu" required value="<?= htmlspecialchars($jadwal_diedit['waktu'] ?? '') ?>"
                               class="w-full mt-1 border border-gray-200 rounded-lg px-3 py-2 text-sm" placeholder="08:00 - 10:30">
                    </div>
                    <div>
                        <label class="text-xs font-medium text-gray-500">Lab</label>
                        <input type="text" name="lab" required value="<?= htmlspecialchars($jadwal_diedit['lab'] ?? '') ?>"
                               class="w-full mt-1 border border-gray-200 rounded-lg px-3 py-2 text-sm" placeholder="Lab 3">
                    </div>
                    <div class="sm:col-span-4 flex items-center gap-3">
                        <button type="submit" name="simpan_jadwal_kelas" value="1" class="bg-labsi-700 hover:bg-labsi-800 text-white text-sm font-semibold px-5 py-2 rounded-lg">
                            <?= $jadwal_diedit ? 'Simpan Perubahan' : 'Simpan Slot Kelas' ?>
                        </button>
                        <?php if ($jadwal_diedit): ?>
                            <a href="kelola_jadwal.php" class="text-sm text-gray-400">Batal</a>
                        <?php endif; ?>
                    </div>
                </form>

                <div class="mt-5 overflow-x-auto">
                    <table class="w-full text-sm min-w-[500px]">
                        <thead>
                            <tr class="text-left text-gray-400 text-xs uppercase border-b border-gray-100">
                                <th class="px-3 py-2">Kelas</th>
                                <th class="px-3 py-2">Hari</th>
                                <th class="px-3 py-2">Waktu</th>
                                <th class="px-3 py-2">Lab</th>
                                <th class="px-3 py-2">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50">
                            <?php foreach ($daftar_jadwal_kelas as $item_jk): ?>
                                <tr>
                                    <td class="px-3 py-2 font-medium text-gray-700"><?= htmlspecialchars($item_jk['kelas']) ?></td>
                                    <td class="px-3 py-2 text-gray-500"><?= htmlspecialchars($item_jk['hari']) ?></td>
                                    <td class="px-3 py-2 text-gray-500"><?= htmlspecialchars($item_jk['waktu']) ?></td>
                                    <td class="px-3 py-2 text-gray-500"><?= htmlspecialchars($item_jk['lab']) ?></td>
                                    <td class="px-3 py-2 whitespace-nowrap">
                                        <a href="?edit_kelas=<?= urlencode((string)$item_jk['id']) ?>" class="text-xs font-semibold text-labsi-700 mr-3">Edit</a>
                                        <form method="POST" class="inline-flex shrink-0" onsubmit="return confirm('Hapus slot kelas ini?');"><?= csrf_field() ?><button type="submit" name="hapus_kelas" value="<?= htmlspecialchars((string)$item_jk['id']) ?>" class="text-xs font-semibold text-red-500">Hapus</button></form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-gray-100 p-5">
                <p class="font-semibold text-gray-800 mb-1">
                    <?= $pengajar_diedit ? '2. Edit Pengajar Materi - ' . htmlspecialchars($pengajar_diedit['kelas']) : '2. Pengajar Materi' ?>
                </p>
                <p class="text-xs text-gray-400 mb-3">
                    <?= $pengajar_diedit
                        ? 'Kelas dan materi dikunci, yang bisa diganti cuma aslab yang mengajar.'
                        : 'Tentuin aslab yang ngajar tiap materi di tiap kelas. Materi & minggunya udah otomatis sesuai urutan tingkat - yang beda antar kelas cuma aslab-nya. Klik Edit di tabel jadwal lengkap buat ganti aslab.' ?>
                </p>
                <form method="POST" action="kelola_jadwal.php" class="grid sm:grid-cols-3 gap-4">
<?= csrf_field() ?>
                    <div>
                        <label class="text-xs font-medium text-gray-500">Kelas</label>
                        <input type="text" name="kelas_pengajar" required list="daftarKelas" <?= $pengajar_diedit ? 'readonly' : '' ?>
                               value="<?= htmlspecialchars($pengajar_diedit['kelas'] ?? '') ?>"
                               class="w-full mt-1 border border-gray-200 rounded-lg px-3 py-2 text-sm <?= $pengajar_diedit ? 'bg-gray-50 text-gray-500 cursor-not-allowed' : '' ?>" placeholder="3KA32">
                        <datalist id="daftarKelas">
                            <?php foreach ($daftar_jadwal_kelas as $item_jk): ?>
                                <option value="<?= htmlspecialchars($item_jk['kelas']) ?>">
                            <?php endforeach; ?>
                        </datalist>
                    </div>
                    <div>
                        <label class="text-xs font-medium text-gray-500">Mata Kuliah</label>
                        <?php if ($pengajar_diedit): ?>
                            <input type="hidden" name="mata_kuliah_id" value="<?= htmlspecialchars($pengajar_diedit['mata_kuliah_id']) ?>">
                        <?php endif; ?>
                        <select name="mata_kuliah_id" required <?= $pengajar_diedit ? 'disabled' : '' ?>
                                class="w-full mt-1 border border-gray-200 rounded-lg px-3 py-2 text-sm <?= $pengajar_diedit ? 'bg-gray-50 text-gray-500 cursor-not-allowed' : '' ?>">
                            <?php foreach ($mata_kuliah as $item_matkul): ?>
                                <?php [$minggu_awal, $minggu_akhir] = rentang_minggu_materi((int)$item_matkul['tingkat'], (int)$item_matkul['urutan']); ?>
                                <option value="<?= $item_matkul['id'] ?>" <?= ($pengajar_diedit['mata_kuliah_id'] ?? '') === $item_matkul['id'] ? 'selected' : '' ?>>
                                    T<?= $item_matkul['tingkat'] ?> - <?= htmlspecialchars($item_matkul['nama_matkul']) ?> (minggu <?= $minggu_awal ?>-<?= $minggu_akhir ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="text-xs font-medium text-gray-500">Aslab</label>
                        <select name="aslab_npm" class="w-full mt-1 border border-gray-200 rounded-lg px-3 py-2 text-sm">
                            <option value="">-- Belum Ditentukan --</option>
                            <?php foreach ($daftar_aslab as $item_aslab): ?>
                                <option value="<?= htmlspecialchars($item_aslab['npm']) ?>" <?= ($pengajar_diedit['aslab_npm'] ?? '') === $item_aslab['npm'] ? 'selected' : '' ?>><?= htmlspecialchars($item_aslab['nama']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="sm:col-span-3 flex items-center gap-3">
                        <button type="submit" name="simpan_pengajar" value="1" class="bg-labsi-700 hover:bg-labsi-800 text-white text-sm font-semibold px-5 py-2 rounded-lg">
                            <?= $pengajar_diedit ? 'Simpan Perubahan' : 'Simpan Pengajar' ?>
                        </button>
                        <?php if ($pengajar_diedit): ?>
                            <a href="kelola_jadwal.php" class="text-sm text-gray-400">Batal</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <div class="bg-white rounded-2xl border border-gray-100 overflow-x-auto">
                <div class="flex flex-wrap items-end justify-between gap-3 p-5 pb-0">
                    <p class="font-semibold text-gray-800">Jadwal Lengkap per Kelas</p>
                    <form method="GET" class="flex items-center gap-2">
                        <input type="text" name="cari" value="<?= htmlspecialchars($cari) ?>"
                               placeholder="Cari kelas, materi, aslab, hari, lab..."
                               class="border border-gray-200 rounded-lg px-3 py-2 text-sm w-64 max-w-full">
                        <button type="submit" class="bg-labsi-700 hover:bg-labsi-800 text-white text-sm font-semibold px-4 py-2 rounded-lg">Cari</button>
                        <?php if ($cari !== ''): ?>
                            <a href="kelola_jadwal.php" class="text-sm text-gray-400">Reset</a>
                        <?php endif; ?>
                    </form>
                </div>
                <table class="w-full text-sm min-w-[900px] mt-3">
                    <thead>
                        <tr class="text-left text-gray-400 text-xs uppercase border-b border-gray-100">
                            <th class="px-5 py-3">Kelas</th>
                            <th class="px-5 py-3">Hari</th>
                            <th class="px-5 py-3">Waktu</th>
                            <th class="px-5 py-3">Lab</th>
                            <th class="px-5 py-3">Materi</th>
                            <th class="px-5 py-3">Minggu Ke-</th>
                            <th class="px-5 py-3">Aslab</th>
                            <th class="px-5 py-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        <?php foreach ($daftar_pengajaran as $item_ajar): ?>
                            <tr>
                                <td class="px-5 py-3 font-medium text-gray-700"><?= htmlspecialchars($item_ajar['kelas']) ?></td>
                                <td class="px-5 py-3 text-gray-500"><?= htmlspecialchars($item_ajar['hari']) ?></td>
                                <td class="px-5 py-3 text-gray-500"><?= htmlspecialchars($item_ajar['waktu']) ?></td>
                                <td class="px-5 py-3 text-gray-500"><?= htmlspecialchars($item_ajar['lab']) ?></td>
                                <td class="px-5 py-3 text-gray-500"><?= htmlspecialchars($item_ajar['nama_matkul']) ?></td>
                                <?php [$minggu_awal, $minggu_akhir] = rentang_minggu_materi((int)$item_ajar['tingkat'], (int)$item_ajar['urutan']); ?>
                                <td class="px-5 py-3 text-gray-500">Minggu <?= $minggu_awal ?>-<?= $minggu_akhir ?></td>
                                <td class="px-5 py-3 text-gray-500"><?= htmlspecialchars($item_ajar['nama_aslab'] ?? '-') ?></td>
                                <td class="px-5 py-3">
                                    <a href="?edit_pengajar=<?= urlencode($item_ajar['kelas']) ?>&mk=<?= urlencode($item_ajar['mata_kuliah_id']) ?>" class="text-xs font-semibold text-labsi-700">Edit</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <?php if (empty($daftar_pengajaran)): ?>
                            <tr><td colspan="8" class="text-center text-gray-400 py-6">
                                <?= $cari !== '' ? 'Nggak ada jadwal yang cocok sama kata kunci "' . htmlspecialchars($cari) . '".' : 'Belum ada jadwal kelas.' ?>
                            </td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
</div>
<?php include '../includes/footer_app.php'; ?>
</body>
</html>
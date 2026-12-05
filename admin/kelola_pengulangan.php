<?php
/* admin proses pengajuan pengulangan praktikum dari mahasiswa:
   - tolak -> status langsung jadi ditolak
   - setujui -> admin wajib pilih kelas lain buat mahasiswa mengulang.
     hari/jam/lab otomatis diambil dari jadwal_kelas, mahasiswa
     tinggal liat di halaman pengulangan miliknya
   - ubah kelas -> ganti kelas pengulangan yg udah disetujui
   - tandai selesai -> pengulangan udah dijalanin mahasiswa */
    
require_once '../includes/auth_check.php';
proteksi_role(['admin']);
require_once '../config/database.php';

$base = '../';
$page_title = 'Kelola Pengulangan - LabSI Admin';
$active_page = 'pengulangan';
$page_heading = 'Kelola Pengulangan';

/* pesan sukses / error, dibawa lewat session setelah redirect */
$pesan_sukses = $_SESSION['pengulangan_admin_sukses'] ?? '';
$pesan_error  = $_SESSION['pengulangan_admin_error'] ?? '';
unset($_SESSION['pengulangan_admin_sukses'], $_SESSION['pengulangan_admin_error']);

/* 1. simpan persetujuan + kelas pengulangan (dari form) */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_persetujuan'])) {
    $id_pengulangan = trim($_POST['id'] ?? '');
    $kelas_pilihan  = trim($_POST['kelas_pengulangan'] ?? '');

    try {
        $stmt = $pdo->prepare('SELECT p.id, u.kelas AS kelas_asal
            FROM pengulangan p
            JOIN users u ON u.npm = p.user_id
            WHERE p.id = :id');
        $stmt->execute(['id' => $id_pengulangan]);
        $data_pengajuan = $stmt->fetch();

        $cek_kelas = $pdo->prepare('SELECT 1 FROM jadwal_kelas WHERE kelas = :kelas');
        $cek_kelas->execute(['kelas' => $kelas_pilihan]);
        $kelas_ada_jadwal = (bool)$cek_kelas->fetchColumn();

        $error = '';
        if (!$data_pengajuan) {
            $error = 'Data pengajuan tidak ditemukan.';
        } elseif ($kelas_pilihan === '') {
            $error = 'Pilih dulu kelas tempat mahasiswa mengulang.';
        } elseif (!$kelas_ada_jadwal) {
            $error = 'Kelas yang dipilih belum punya jadwal. Atur dulu di menu Kelola Jadwal.';
        } elseif ($kelas_pilihan === $data_pengajuan['kelas_asal']) {
            $error = 'Kelas pengulangan harus kelas lain, bukan kelas asal mahasiswa.';
        }

        if ($error !== '') {
            $_SESSION['pengulangan_admin_error'] = $error;
            header('Location: kelola_pengulangan.php?setujui=' . urlencode($id_pengulangan));
            exit;
        }

        /* dibaca_mahasiswa direset ke 0 biar lonceng notifikasi mahasiswa yg bersangkutan nyala lagi (dia belum liat status terbarunya) */
        $stmt = $pdo->prepare("UPDATE pengulangan SET status = 'Disetujui', kelas_pengulangan = :kelas, dibaca_mahasiswa = 0 WHERE id = :id");
        $stmt->execute(['kelas' => $kelas_pilihan, 'id' => $id_pengulangan]);

        $_SESSION['pengulangan_admin_sukses'] = 'Pengulangan disetujui. Mahasiswa akan mengulang bareng kelas ' . $kelas_pilihan . ' dan jadwalnya otomatis tampil di halaman mahasiswa.';
    } catch (PDOException $e) {
        $_SESSION['pengulangan_admin_error'] = pesan_galat_db($e, 'Persetujuan gagal disimpan. Silakan coba lagi.');
    }
    header('Location: kelola_pengulangan.php');
    exit;
}

/* 2. tolak / tandai selesai / kembalikan ke pending (lewat POST + CSRF; status "disetujui" ga lewat sini, harus lewat form pilih kelas di atas) */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'], $_POST['ubah_status'])) {
    $status_baru = $_POST['ubah_status'];
    $id_ubah     = trim($_POST['id']);

    try {
        if ($status_baru === 'Selesai') {
            /* cuma pengulangan yg udah disetujui yg bisa ditandai selesai. dibaca_mahasiswa direset biar mahasiswa dapat notif baru */
            $stmt = $pdo->prepare("UPDATE pengulangan SET status = 'Selesai', dibaca_mahasiswa = 0 WHERE id = :id AND status = 'Disetujui'");
            $stmt->execute(['id' => $id_ubah]);
            $_SESSION['pengulangan_admin_sukses'] = 'Pengulangan ditandai selesai.';
        } elseif ($status_baru === 'Ditolak') {
            /* ditolak -> kelas pengulangan dikosongin lagi, mahasiswa perlu dikasih tau (dibaca_mahasiswa direset) */
            $stmt = $pdo->prepare("UPDATE pengulangan SET status = 'Ditolak', kelas_pengulangan = NULL, dibaca_mahasiswa = 0 WHERE id = :id");
            $stmt->execute(['id' => $id_ubah]);
            $_SESSION['pengulangan_admin_sukses'] = 'Pengajuan pengulangan ditolak.';
        } elseif ($status_baru === 'Pending') {
            /* dikembalikan ke pending -> kelas pengulangan dikosongin lagi, ga perlu notif khusus (mahasiswa tau ini masih diproses) */
            $stmt = $pdo->prepare("UPDATE pengulangan SET status = 'Pending', kelas_pengulangan = NULL WHERE id = :id");
            $stmt->execute(['id' => $id_ubah]);
            $_SESSION['pengulangan_admin_sukses'] = 'Pengajuan dikembalikan ke status Pending.';
        } else {
            $_SESSION['pengulangan_admin_error'] = 'Status yang dipilih tidak valid.';
        }
    } catch (PDOException $e) {
        $_SESSION['pengulangan_admin_error'] = pesan_galat_db($e, 'Status pengajuan gagal diubah. Silakan coba lagi.');
    }
    header('Location: kelola_pengulangan.php');
    exit;
}

/* 3. form pilih kelas (muncul kalau admin klik setujui / ubah kelas) */
$form_pengajuan = null;
$pilihan_kelas = [];
if (!empty($_GET['setujui'])) {
    $stmt = $pdo->prepare('SELECT p.*, mk.nama_matkul, u.nama AS nama_mahasiswa, u.npm, u.kelas AS kelas_asal
        FROM pengulangan p
        JOIN mata_kuliah mk ON mk.id = p.mata_kuliah_id
        JOIN users u ON u.npm = p.user_id
        WHERE p.id = :id');
    $stmt->execute(['id' => $_GET['setujui']]);
    $form_pengajuan = $stmt->fetch() ?: null;

    if ($form_pengajuan) {
        /* kelas yg boleh dipilih: semua kelas yg punya jadwal, kecuali kelas asal mahasiswa itu sendiri */
        $stmt = $pdo->prepare('SELECT kelas, hari, waktu, lab FROM jadwal_kelas WHERE kelas <> :asal ORDER BY kelas');
        $stmt->execute(['asal' => $form_pengajuan['kelas_asal'] ?? '']);
        $pilihan_kelas = $stmt->fetchAll();
    }
}

/* 4. daftar semua pengajuan */
$daftar = $pdo->query("SELECT p.*, mk.nama_matkul, u.nama AS nama_mahasiswa, u.npm, u.kelas AS kelas_asal,
        jk.hari AS jadwal_hari, jk.waktu AS jadwal_waktu, jk.lab AS jadwal_lab
    FROM pengulangan p
    JOIN mata_kuliah mk ON mk.id = p.mata_kuliah_id
    JOIN users u ON u.npm = p.user_id
    LEFT JOIN jadwal_kelas jk ON jk.kelas = p.kelas_pengulangan
    ORDER BY p.tanggal_pengajuan DESC")->fetchAll();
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

            <?php if ($pesan_sukses): ?>
                <div class="bg-green-50 text-green-600 text-sm rounded-lg px-4 py-2 mb-4"><?= htmlspecialchars($pesan_sukses) ?></div>
            <?php endif; ?>
            <?php if ($pesan_error): ?>
                <div class="bg-red-50 text-red-600 text-sm rounded-lg px-4 py-2 mb-4"><?= htmlspecialchars($pesan_error) ?></div>
            <?php endif; ?>

            <!-- form pilih kelas tempat mahasiswa mengulang -->
            <?php if ($form_pengajuan): ?>
                <div class="bg-white rounded-2xl border border-labsi-100 p-5 mb-5">
                    <p class="font-semibold text-gray-800 text-sm mb-1">
                        <?= $form_pengajuan['status'] === 'Disetujui' ? 'Ubah Kelas Pengulangan' : 'Setujui Pengulangan' ?>
                    </p>
                    <p class="text-xs text-gray-500 mb-4">
                        <strong><?= htmlspecialchars($form_pengajuan['nama_mahasiswa']) ?></strong>
                        (<?= htmlspecialchars($form_pengajuan['npm']) ?>
                        <?= $form_pengajuan['kelas_asal'] ? ' - kelas ' . htmlspecialchars($form_pengajuan['kelas_asal']) : '' ?>)
                        mengulang <strong><?= htmlspecialchars($form_pengajuan['nama_matkul']) ?></strong>,
                        Sesi <?= (int)$form_pengajuan['sesi'] ?>.
                        Pilih kelas lain yang akan dipakai mahasiswa ini untuk mengulang.
                    </p>

                    <?php if (empty($pilihan_kelas)): ?>
                        <p class="text-sm text-red-500 mb-3">
                            Belum ada kelas lain yang punya jadwal.
                            Atur dulu jadwalnya di menu <a href="kelola_jadwal.php" class="underline font-semibold">Kelola Jadwal</a>.
                        </p>
                        <a href="kelola_pengulangan.php" class="text-xs font-semibold text-gray-500">Kembali</a>
                    <?php else: ?>
                        <form action="kelola_pengulangan.php" method="POST" class="grid sm:grid-cols-2 gap-4">
<?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= htmlspecialchars($form_pengajuan['id']) ?>">
                            <div>
                                <label class="text-xs font-medium text-gray-500">Dilakukan bareng kelas</label>
                                <select name="kelas_pengulangan" required
                                        data-preview-jadwal="previewJadwalKelas"
                                        class="w-full mt-1 border border-gray-200 rounded-lg px-3 py-2 text-sm">
                                    <option value="">-- Pilih kelas --</option>
                                    <?php foreach ($pilihan_kelas as $baris_kelas): ?>
                                        <option value="<?= htmlspecialchars($baris_kelas['kelas']) ?>"
                                                data-hari="<?= htmlspecialchars($baris_kelas['hari']) ?>"
                                                data-waktu="<?= htmlspecialchars($baris_kelas['waktu']) ?>"
                                                data-lab="<?= htmlspecialchars($baris_kelas['lab']) ?>"
                                                <?= $baris_kelas['kelas'] === $form_pengajuan['kelas_pengulangan'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($baris_kelas['kelas']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- preview jadwal otomatis, berubah sesuai kelas yg dipilih -->
                            <div id="previewJadwalKelas" class="hidden bg-labsi-50 rounded-lg px-4 py-2 text-xs text-gray-600">
                                <p class="font-semibold text-labsi-800 mb-1">Jadwal yang akan diterima mahasiswa:</p>
                                <p>Hari: <strong data-preview="hari"></strong></p>
                                <p>Waktu: <strong data-preview="waktu"></strong></p>
                                <p>Ruang Lab: <strong data-preview="lab"></strong></p>
                            </div>

                            <div class="sm:col-span-2 flex items-center gap-3">
                                <button type="submit" name="simpan_persetujuan" value="1"
                                        class="bg-labsi-700 hover:bg-labsi-800 text-white text-sm font-semibold px-5 py-2 rounded-lg">
                                    Simpan &amp; Kirim ke Mahasiswa
                                </button>
                                <a href="kelola_pengulangan.php" class="text-xs font-semibold text-gray-500">Batal</a>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <!-- tabel semua pengajuan -->
            <div class="bg-white rounded-2xl border border-gray-100 overflow-x-auto">
                <table class="w-full text-sm min-w-[1000px]">
                    <thead>
                        <tr class="text-left text-gray-400 text-xs uppercase border-b border-gray-100">
                            <th class="px-5 py-3">Mahasiswa</th>
                            <th class="px-5 py-3">Mata Kuliah</th>
                            <th class="px-5 py-3">Sesi</th>
                            <th class="px-5 py-3">Alasan</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3">Kelas Pengulangan</th>
                            <th class="px-5 py-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        <?php foreach ($daftar as $item_pengulangan): ?>
                            <tr>
                                <td class="px-5 py-3 text-gray-700 font-medium">
                                    <?= htmlspecialchars($item_pengulangan['nama_mahasiswa']) ?>
                                    <span class="block text-[11px] text-gray-400">
                                        <?= htmlspecialchars($item_pengulangan['npm']) ?>
                                        <?= $item_pengulangan['kelas_asal'] ? ' · ' . htmlspecialchars($item_pengulangan['kelas_asal']) : '' ?>
                                    </span>
                                </td>
                                <td class="px-5 py-3 text-gray-500"><?= htmlspecialchars($item_pengulangan['nama_matkul']) ?></td>
                                <td class="px-5 py-3 text-gray-500">Sesi <?= $item_pengulangan['sesi'] ?></td>
                                <td class="px-5 py-3 text-gray-500"><?= htmlspecialchars($item_pengulangan['alasan']) ?></td>
                                <td class="px-5 py-3">
                                    <span class="badge badge-<?= strtolower($item_pengulangan['status']) ?>"><?= $item_pengulangan['status'] ?></span>
                                </td>
                                <td class="px-5 py-3 text-gray-500">
                                    <?php if ($item_pengulangan['kelas_pengulangan']): ?>
                                        <span class="font-medium text-gray-700"><?= htmlspecialchars($item_pengulangan['kelas_pengulangan']) ?></span>
                                        <span class="block text-[11px] text-gray-400">
                                            <?= htmlspecialchars($item_pengulangan['jadwal_hari']) ?>,
                                            <?= htmlspecialchars($item_pengulangan['jadwal_waktu']) ?> ·
                                            <?= htmlspecialchars($item_pengulangan['jadwal_lab']) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-gray-300">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-5 py-3 space-x-2 whitespace-nowrap">
                                    <?php if ($item_pengulangan['status'] === 'Pending'): ?>
                                        <a href="?setujui=<?= urlencode($item_pengulangan['id']) ?>" class="text-xs font-semibold text-green-600">Setujui</a>
                                        <form method="POST" action="kelola_pengulangan.php" class="inline" onsubmit="return confirm('Tolak pengajuan ini?');"><?= csrf_field() ?><input type="hidden" name="id" value="<?= htmlspecialchars($item_pengulangan['id']) ?>"><button type="submit" name="ubah_status" value="Ditolak" class="text-xs font-semibold text-red-500">Tolak</button></form>
                                    <?php elseif ($item_pengulangan['status'] === 'Disetujui'): ?>
                                        <a href="?setujui=<?= urlencode($item_pengulangan['id']) ?>" class="text-xs font-semibold text-labsi-700">Ubah Kelas</a>
                                        <form method="POST" action="kelola_pengulangan.php" class="inline" onsubmit="return confirm('Tandai pengulangan ini sudah selesai?');"><?= csrf_field() ?><input type="hidden" name="id" value="<?= htmlspecialchars($item_pengulangan['id']) ?>"><button type="submit" name="ubah_status" value="Selesai" class="text-xs font-semibold text-green-600">Tandai Selesai</button></form>
                                    <?php elseif ($item_pengulangan['status'] === 'Ditolak'): ?>
                                        <a href="?setujui=<?= urlencode($item_pengulangan['id']) ?>" class="text-xs font-semibold text-green-600">Setujui</a>
                                    <?php else: ?>
                                        <span class="text-gray-300 text-xs">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <?php if (empty($daftar)): ?>
                            <tr><td colspan="7" class="text-center text-gray-400 py-6">Belum ada pengajuan pengulangan.</td></tr>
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
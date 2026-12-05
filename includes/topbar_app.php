<?php
/* topbar bareng buat semua role. variabel yg perlu disiapin sebelum include:
   - $page_heading -> judul yg tampil di topbar, misal 'Dashboard'
   khusus admin: ada lonceng yg nampilin pengajuan pengulangan yg masih pending (angka merah = jumlahnya).
   khusus mahasiswa: ada lonceng yg nampilin pengajuan pengulangan miliknya yg statusnya baru diubah admin & belum dia liat */

$notif_admin = null;
if (($_SESSION['role'] ?? '') === 'admin' && isset($pdo)) {
    $notif_admin = $notif_pengulangan ?? ambil_notif_pengulangan($pdo);
}

$notif_mhs = null;
if (($_SESSION['role'] ?? '') === 'mahasiswa' && isset($pdo) && isset($_SESSION['user_id'])) {
    $notif_mhs = $notif_pengulangan_mhs ?? ambil_notif_pengulangan_mahasiswa($pdo, $_SESSION['user_id']);
}

$label_status_mhs = [
    'Disetujui' => ['ikon' => '✅', 'teks' => 'disetujui'],
    'Ditolak'   => ['ikon' => '❌', 'teks' => 'ditolak'],
    'Selesai'   => ['ikon' => '🎉', 'teks' => 'ditandai selesai'],
];
?>
<header class="flex items-center justify-between bg-white border-b border-gray-100 px-5 py-4">
    <div class="flex items-center gap-3">
        <button id="sidebarToggle" class="lg:hidden text-gray-500 text-2xl leading-none">&#9776;</button>
        <h1 class="text-lg font-semibold text-gray-800"><?= htmlspecialchars($page_heading ?? '') ?></h1>
    </div>

    <div class="flex items-center gap-4">
        <?php if ($notif_admin !== null): ?>
            <!-- lonceng notif admin: pengajuan pengulangan baru -->
            <div class="relative">
                <button type="button" data-dropdown-toggle="notifMenu" aria-label="Notifikasi"
                        class="relative h-9 w-9 rounded-full bg-labsi-50 hover:bg-labsi-100 flex items-center justify-center text-lg">
                    🔔
                    <?php if ($notif_admin['jumlah'] > 0): ?>
                        <span class="absolute -top-1 -right-1 bg-red-500 text-white text-[10px] font-bold rounded-full min-w-[18px] h-[18px] px-1 flex items-center justify-center">
                            <?= (int)$notif_admin['jumlah'] ?>
                        </span>
                    <?php endif; ?>
                </button>
                <div id="notifMenu" class="dropdown-menu hidden absolute right-0 mt-2 w-72 max-w-[calc(100vw-2.5rem)] bg-white rounded-xl shadow-lg border border-gray-100 z-20 overflow-hidden">
                    <p class="px-4 py-3 text-sm font-semibold text-gray-800 border-b border-gray-100">Notifikasi</p>

                    <?php if ($notif_admin['jumlah'] === 0): ?>
                        <p class="px-4 py-4 text-xs text-gray-400">Tidak ada pengajuan pengulangan baru.</p>
                    <?php else: ?>
                        <?php foreach ($notif_admin['daftar'] as $notif): ?>
                            <a href="<?= ($base ?? '') ?>admin/kelola_pengulangan.php"
                               class="block px-4 py-3 hover:bg-labsi-50 border-b border-gray-50">
                                <p class="text-xs font-semibold text-gray-700">
                                    🔁 <?= htmlspecialchars($notif['nama_mahasiswa']) ?> mengajukan pengulangan
                                </p>
                                <p class="text-[11px] text-gray-400">
                                    <?= htmlspecialchars($notif['nama_matkul']) ?> · Sesi <?= (int)$notif['sesi'] ?>
                                    · <?= date('d/m/Y', strtotime($notif['tanggal_pengajuan'])) ?>
                                </p>
                            </a>
                        <?php endforeach; ?>
                        <a href="<?= ($base ?? '') ?>admin/kelola_pengulangan.php"
                           class="block px-4 py-2.5 text-xs font-semibold text-labsi-700 text-center hover:bg-labsi-50">
                            Lihat semua (<?= (int)$notif_admin['jumlah'] ?> menunggu)
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($notif_mhs !== null): ?>
            <!-- lonceng notif mahasiswa: status pengulangan yg baru diproses admin -->
            <div class="relative">
                <button type="button" data-dropdown-toggle="notifMenuMhs" aria-label="Notifikasi"
                        class="relative h-9 w-9 rounded-full bg-labsi-50 hover:bg-labsi-100 flex items-center justify-center text-lg">
                    🔔
                    <?php if ($notif_mhs['jumlah'] > 0): ?>
                        <span class="absolute -top-1 -right-1 bg-red-500 text-white text-[10px] font-bold rounded-full min-w-[18px] h-[18px] px-1 flex items-center justify-center">
                            <?= (int)$notif_mhs['jumlah'] ?>
                        </span>
                    <?php endif; ?>
                </button>
                <div id="notifMenuMhs" class="dropdown-menu hidden absolute right-0 mt-2 w-72 max-w-[calc(100vw-2.5rem)] bg-white rounded-xl shadow-lg border border-gray-100 z-20 overflow-hidden">
                    <p class="px-4 py-3 text-sm font-semibold text-gray-800 border-b border-gray-100">Notifikasi</p>

                    <?php if ($notif_mhs['jumlah'] === 0): ?>
                        <p class="px-4 py-4 text-xs text-gray-400">Belum ada update baru untuk pengajuan pengulanganmu.</p>
                    <?php else: ?>
                        <?php foreach ($notif_mhs['daftar'] as $notif): ?>
                            <?php $info = $label_status_mhs[$notif['status']] ?? ['ikon' => '🔁', 'teks' => strtolower($notif['status'])]; ?>
                            <a href="<?= ($base ?? '') ?>mahasiswa/pengulangan.php"
                               class="block px-4 py-3 hover:bg-labsi-50 border-b border-gray-50">
                                <p class="text-xs font-semibold text-gray-700">
                                    <?= $info['ikon'] ?> Pengulangan <?= $info['teks'] ?>
                                </p>
                                <p class="text-[11px] text-gray-400">
                                    <?= htmlspecialchars($notif['nama_matkul']) ?> · Sesi <?= (int)$notif['sesi'] ?>
                                </p>
                            </a>
                        <?php endforeach; ?>
                        <a href="<?= ($base ?? '') ?>mahasiswa/pengulangan.php"
                           class="block px-4 py-2.5 text-xs font-semibold text-labsi-700 text-center hover:bg-labsi-50">
                            Lihat semua pengajuan
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="relative">
            <button data-dropdown-toggle="profileMenu" class="h-9 w-9 rounded-full bg-labsi-700 text-white flex items-center justify-center font-semibold text-sm">
                <?= strtoupper(substr($_SESSION['nama'] ?? 'U', 0, 2)) ?>
            </button>
            <div id="profileMenu" class="dropdown-menu hidden absolute right-0 mt-2 w-44 bg-white rounded-xl shadow-lg border border-gray-100 py-2 z-20">
                <a href="<?= ($base ?? '') ?>profil.php" class="block px-4 py-2 text-sm text-gray-600 hover:bg-labsi-50">Profil Saya</a>
                <a id="logoutLink" href="<?= ($base ?? '') ?>logout.php" class="block px-4 py-2 text-sm text-red-500 hover:bg-red-50">Keluar</a>
            </div>
        </div>
    </div>
</header>
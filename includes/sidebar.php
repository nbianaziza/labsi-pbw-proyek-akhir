<?php
/* sidebar bareng buat semua role. variabel yg perlu disiapin sebelum include:
   - $base        -> '' kalau di root, '../' kalau di folder admin/aslab
   - $active_page -> nama halaman aktif, misal 'dashboard', 'pengumuman'
   pake $_SESSION['role'] dan $_SESSION['nama'] */
$role = $_SESSION['role'] ?? 'mahasiswa';

$menu_mahasiswa = [
    ['key' => 'dashboard',    'label' => 'Beranda',           'icon' => '🏠', 'href' => $base . 'mahasiswa/dashboard.php'],
    ['key' => 'pengumuman',   'label' => 'Pengumuman',        'icon' => '📢', 'href' => $base . 'mahasiswa/pengumuman.php'],
    ['key' => 'jadwal',       'label' => 'Jadwal Praktikum',  'icon' => '📅', 'href' => $base . 'mahasiswa/jadwal.php'],
    ['key' => 'modul',        'label' => 'Materi & Soal',     'icon' => '📖', 'href' => $base . 'mahasiswa/modul.php'],
    ['key' => 'latihan',      'label' => 'Latihan Soal',      'icon' => '📝', 'href' => $base . 'mahasiswa/latihan.php'],
    ['key' => 'pengulangan',  'label' => 'Pengulangan',       'icon' => '🔁', 'href' => $base . 'mahasiswa/pengulangan.php'],
    ['key' => 'infolab',      'label' => 'Tata Tertib Lab',   'icon' => 'ℹ️', 'href' => $base . 'mahasiswa/info_lab.php'],
    ['key' => 'profil',       'label' => 'Profil',            'icon' => '👤', 'href' => $base . 'profil.php'],
];

$menu_aslab = [
    ['key' => 'dashboard',    'label' => 'Beranda',           'icon' => '🏠', 'href' => $base . 'aslab/dashboard.php'],
    ['key' => 'pengumuman',   'label' => 'Kelola Pengumuman', 'icon' => '📢', 'href' => $base . 'aslab/kelola_pengumuman.php'],
    ['key' => 'nilai',        'label' => 'Nilai Mahasiswa',   'icon' => '🗂️', 'href' => $base . 'aslab/nilai.php'],
    ['key' => 'jadwal',       'label' => 'Jadwal Mengajar',   'icon' => '📅', 'href' => $base . 'aslab/jadwal.php'],
    ['key' => 'materi',       'label' => 'Kelola Modul',      'icon' => '📖', 'href' => $base . 'aslab/materi.php'],
    ['key' => 'soal',         'label' => 'Kirim Soal LP/LA',  'icon' => '📝', 'href' => $base . 'aslab/kelola_soal.php'],
    ['key' => 'infolab',      'label' => 'Info Lab',          'icon' => 'ℹ️', 'href' => $base . 'aslab/info_lab.php'],
    ['key' => 'profil',       'label' => 'Profil',            'icon' => '👤', 'href' => $base . 'profil.php'],
];

$menu_admin = [
    ['key' => 'dashboard',    'label' => 'Dashboard',           'icon' => '📊', 'href' => $base . 'admin/dashboard.php'],
    ['key' => 'pengumuman',   'label' => 'Kelola Pengumuman',   'icon' => '📢', 'href' => $base . 'admin/kelola_pengumuman.php'],
    ['key' => 'jadwal',       'label' => 'Kelola Jadwal',       'icon' => '📅', 'href' => $base . 'admin/kelola_jadwal.php'],
    ['key' => 'modul',        'label' => 'Modul & Soal LP/LA',  'icon' => '📖', 'href' => $base . 'admin/kelola_modul.php'],
    ['key' => 'pengulangan',  'label' => 'Kelola Pengulangan',  'icon' => '🔁', 'href' => $base . 'admin/kelola_pengulangan.php'],
    ['key' => 'mahasiswa',    'label' => 'Kelola Data Mahasiswa','icon' => '🧑‍🎓', 'href' => $base . 'admin/kelola_mahasiswa.php'],
    ['key' => 'aslab',        'label' => 'Kelola Aslab',        'icon' => '🧑‍🏫', 'href' => $base . 'admin/kelola_aslab.php'],
    ['key' => 'nilai',        'label' => 'Rekap Nilai',         'icon' => '🗂️', 'href' => $base . 'admin/rekap_nilai.php'],
    ['key' => 'pengaturan',   'label' => 'Pengaturan',          'icon' => '⚙️', 'href' => $base . 'admin/pengaturan.php'],
];

if ($role === 'admin') {
    $menu = $menu_admin;
} elseif ($role === 'aslab') {
    $menu = $menu_aslab;
} else {
    $menu = $menu_mahasiswa;
}

// notif admin: jumlah pengajuan pengulangan yg belum diproses 
$notif_pengulangan = null;
if ($role === 'admin' && isset($pdo)) {
    $notif_pengulangan = ambil_notif_pengulangan($pdo);
}

// notif mahasiswa: pengajuan pengulangan miliknya yg statusnya baru diubah admin & belum dia buka halamannya 
$notif_pengulangan_mhs = null;
if ($role === 'mahasiswa' && isset($pdo) && isset($_SESSION['user_id'])) {
    $notif_pengulangan_mhs = ambil_notif_pengulangan_mahasiswa($pdo, $_SESSION['user_id']);
}
?>
<div id="sidebarOverlay" class="hidden fixed inset-0 bg-black/40 z-30 lg:hidden"></div>

<aside id="sidebar" class="w-64 bg-white border-r border-gray-100 flex flex-col shrink-0">
    <div class="flex items-center gap-3 px-5 py-5 border-b border-gray-100">
        <div class="h-10 w-10 rounded-xl bg-labsi-700 flex items-center justify-center text-white text-lg font-bold">L</div>
        <div>
            <p class="font-bold text-labsi-900 leading-none">LabSI</p>
            <p class="text-[11px] text-gray-400">Laboratorium Sistem Informasi</p>
        </div>
    </div>

    <div class="flex items-center gap-3 px-5 py-4">
        <div class="h-10 w-10 rounded-full bg-labsi-100 flex items-center justify-center text-labsi-700 font-semibold">
            <?= strtoupper(substr($_SESSION['nama'] ?? 'U', 0, 1)) ?>
        </div>
        <div class="overflow-hidden">
            <p class="text-sm font-semibold text-gray-800 truncate">Halo, <?= htmlspecialchars($_SESSION['nama'] ?? '') ?></p>
            <p class="text-xs text-gray-400 capitalize"><?= htmlspecialchars($role) ?></p>
        </div>
    </div>

    <nav class="flex-1 px-3 space-y-1 overflow-y-auto pb-4">
        <?php foreach ($menu as $item): ?>
            <a href="<?= $item['href'] ?>"
               class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium text-gray-600 <?= ($active_page ?? '') === $item['key'] ? 'active' : '' ?>">
                <span class="text-base"><?= $item['icon'] ?></span>
                <span><?= $item['label'] ?></span>
                <?php if ($role === 'admin' && $item['key'] === 'pengulangan' && !empty($notif_pengulangan['jumlah'])): ?>
                    <span class="ml-auto bg-red-500 text-white text-[10px] font-bold rounded-full min-w-[18px] h-[18px] px-1.5 flex items-center justify-center">
                        <?= (int)$notif_pengulangan['jumlah'] ?>
                    </span>
                <?php endif; ?>
                <?php if ($role === 'mahasiswa' && $item['key'] === 'pengulangan' && !empty($notif_pengulangan_mhs['jumlah'])): ?>
                    <span class="ml-auto bg-red-500 text-white text-[10px] font-bold rounded-full min-w-[18px] h-[18px] px-1.5 flex items-center justify-center">
                        <?= (int)$notif_pengulangan_mhs['jumlah'] ?>
                    </span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="px-3 py-4 border-t border-gray-100">
        <a id="logoutLink" href="<?= $base ?>logout.php"
           class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium text-red-500 hover:bg-red-50">
            <span class="text-base">🚪</span>
            <span>Keluar</span>
        </a>
    </div>
</aside>
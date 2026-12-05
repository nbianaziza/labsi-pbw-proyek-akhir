<?php
// halaman beranda publik LabSI 
$base = '';
$page_title = 'LabSI - Laboratorium Sistem Informasi';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <?php include 'includes/head.php'; ?>
</head>
<body class="bg-white text-gray-700">

    <!-- navbar -->
    <nav class="flex items-center justify-between px-6 lg:px-14 py-4 border-b border-gray-100 sticky top-0 bg-white/90 backdrop-blur z-30">
        <div class="flex items-center gap-3">
            <img src="assets/img/logo-gunadarma.png" alt="Logo Universitas Gunadarma" class="logo-gunadarma">
            <div class="leading-tight">
                <p class="font-bold text-labsi-900">LabSI</p>
                <p class="text-[11px] text-gray-400">Laboratorium Sistem Informasi</p>
            </div>
        </div>

        <div id="navPublikLinks" class="hidden md:flex items-center gap-8 text-sm font-medium text-gray-500">
            <a href="#beranda" data-nav-publik class="nav-publik-link">Beranda</a>
            <a href="#pengumuman-publik" data-nav-publik class="nav-publik-link">Pengumuman</a>
            <a href="#infolab-publik" data-nav-publik class="nav-publik-link">Info Lab</a>
            <a href="#tentang" data-nav-publik class="nav-publik-link">Tentang</a>
        </div>

        <div class="flex items-center gap-3">
            <a href="login.php" class="bg-labsi-700 hover:bg-labsi-800 text-white text-sm font-semibold px-5 py-2 rounded-full transition">
                Login
            </a>
            <button id="navPublikToggle" class="md:hidden text-gray-500 text-2xl leading-none" aria-label="Buka menu">&#9776;</button>
        </div>
    </nav>

    <!-- menu mobile, dropdown di bawah navbar (default disembunyiin) -->
    <div id="navPublikMobile" class="hidden md:hidden flex-col px-6 py-3 gap-1 border-b border-gray-100 bg-white text-sm font-medium text-gray-500">
        <a href="#beranda" data-nav-publik class="nav-publik-link py-2">Beranda</a>
        <a href="#pengumuman-publik" data-nav-publik class="nav-publik-link py-2">Pengumuman</a>
        <a href="#infolab-publik" data-nav-publik class="nav-publik-link py-2">Info Lab</a>
        <a href="#tentang" data-nav-publik class="nav-publik-link py-2">Tentang</a>
    </div>

    <!-- hero -->
    <section id="beranda" class="scroll-mt-20 px-6 lg:px-14 py-14 grid lg:grid-cols-2 gap-10 items-center bg-gradient-to-b from-labsi-50 to-white">
        <div>
            <p class="text-gray-500 mb-2">Selamat Datang di</p>
            <h1 class="text-4xl lg:text-5xl font-bold text-labsi-900 leading-tight">LabSI</h1>
            <h2 class="text-2xl lg:text-3xl font-semibold text-labsi-700 mb-4">Laboratorium Sistem Informasi</h2>
            <p class="text-gray-500 max-w-md mb-6">
                Pusat informasi dan layanan praktikum mahasiswa Sistem Informasi Universitas Gunadarma.
            </p>
            <div class="flex gap-3">
                <a href="login.php" class="bg-labsi-700 hover:bg-labsi-800 text-white font-semibold px-6 py-3 rounded-xl transition">Masuk ke Akun</a>
            </div>
        </div>
        <div class="flex justify-center items-center">
            <img src="assets/img/logo-gunadarma.png" alt="Universitas Gunadarma" class="h-32 w-auto">
        </div>
    </section>

    <!-- fitur -->
    <section class="px-6 lg:px-14 py-12 grid sm:grid-cols-2 gap-5 max-w-3xl mx-auto">
        <div id="pengumuman-publik" class="scroll-mt-20 card-hover border border-gray-100 rounded-2xl p-5 bg-white shadow-sm">
            <div class="h-10 w-10 rounded-xl bg-labsi-100 flex items-center justify-center text-lg mb-3">📢</div>
            <p class="font-semibold text-gray-800 mb-1">Pengumuman</p>
            <p class="text-xs text-gray-500 mb-3">Informasi terbaru seputar praktikum dan lab.</p>
            <a href="pengumuman_publik.php" class="text-xs font-semibold text-labsi-700 hover:text-labsi-800">Selengkapnya &rarr;</a>
        </div>
        <div id="infolab-publik" class="scroll-mt-20 card-hover border border-gray-100 rounded-2xl p-5 bg-white shadow-sm">
            <div class="h-10 w-10 rounded-xl bg-labsi-100 flex items-center justify-center text-lg mb-3">ℹ️</div>
            <p class="font-semibold text-gray-800 mb-1">Info Lab</p>
            <p class="text-xs text-gray-500 mb-3">Tata tertib, fasilitas, dan panduan lab.</p>
            <a href="info_lab_publik.php" class="text-xs font-semibold text-labsi-700 hover:text-labsi-800">Selengkapnya &rarr;</a>
        </div>
    </section>

    <!-- tentang -->
    <section id="tentang" class="scroll-mt-20 px-6 lg:px-14 py-14 bg-labsi-900 text-white grid lg:grid-cols-2 gap-8 items-center">
        <div>
            <h3 class="text-2xl font-bold mb-3">Bersama Membangun Sistem Informasi yang Lebih Baik</h3>
            <p class="text-labsi-100 text-sm max-w-md">
                LabSI hadir sebagai pusat kegiatan praktikum, tempat mahasiswa Sistem Informasi Universitas Gunadarma
                mengembangkan kompetensi melalui pembelajaran praktik langsung, didampingi asisten laboratorium.
            </p>
        </div>
        <div class="flex justify-end">
            <img src="assets/img/logo-gunadarma.png" alt="Universitas Gunadarma" class="h-28 w-auto opacity-90">
        </div>
    </section>

    <script src="js/main.js"></script>
</body>
</html>
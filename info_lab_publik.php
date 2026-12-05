<?php
// Versi publik dari info_lab.php - bisa dilihat siapa saja TANPA login, dibuka lewat tombol "Selengkapnya" di halaman utama (index.php).

$base = '';
$page_title = 'Info Lab - LabSI';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <?php include 'includes/head.php'; ?>
</head>
<body class="bg-[#f6f5fb] min-h-screen">

    <nav class="flex items-center justify-between px-6 lg:px-14 py-4 border-b border-gray-100 bg-white sticky top-0 z-30">
        <a href="index.php" class="flex items-center gap-3">
            <img src="assets/img/logo-gunadarma.png" alt="Logo Universitas Gunadarma" class="logo-gunadarma">
            <div class="leading-tight">
                <p class="font-bold text-labsi-900">LabSI</p>
                <p class="text-[11px] text-gray-400">Laboratorium Sistem Informasi</p>
            </div>
        </a>
        <a href="index.php" class="text-sm font-medium text-labsi-700 hover:text-labsi-800">&larr; Kembali ke Beranda</a>
    </nav>

    <main class="max-w-3xl mx-auto px-6 py-10">
        <h1 class="text-2xl font-bold text-labsi-900 mb-1">Info Lab</h1>
        <p class="text-gray-500 text-sm mb-6">Tata tertib, fasilitas, dan panduan penggunaan laboratorium.</p>

        <div class="bg-white rounded-2xl border border-gray-100 p-5">
            <p class="font-semibold text-gray-800 mb-3">Tata Tertib Laboratorium</p>
            <ul class="list-disc list-inside text-sm text-gray-500 space-y-1">
                <li>Hadir tepat waktu sesuai jadwal praktikum yang telah ditentukan.</li>
                <li>Menjaga kebersihan dan ketertiban selama berada di dalam laboratorium.</li>
                <li>Dilarang membawa makanan dan minuman ke dalam ruang lab.</li>
                <li>Penggunaan lab di luar jadwal wajib mendapat izin dari aslab atau admin.</li>
                <li>Melapor kepada aslab apabila terjadi kerusakan perangkat.</li>
                <li>Dilarang menginstal atau menghapus aplikasi apa pun tanpa izin aslab.</li>
                <li>Wajib menyimpan pekerjaan dan logout akun sebelum meninggalkan ruangan.</li>
            </ul>
        </div>

        <p class="text-xs text-gray-400 text-center mt-8">
            Login untuk melihat info ruang & jadwal lab sesuai kelasmu.
            <a href="login.php" class="text-labsi-700 font-semibold">Masuk ke Akun</a>
        </p>
    </main>

</body>
</html>

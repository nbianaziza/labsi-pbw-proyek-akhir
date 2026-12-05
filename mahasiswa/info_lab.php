<?php
// halaman tata tertib lab buat mahasiswa. (info ruang lab & wifi ada di sisi aslab, liat aslab/info_lab.php) 
require_once '../includes/auth_check.php';
proteksi_role(['mahasiswa']);

$base = '../';
$page_title = 'Tata Tertib Lab - LabSI';
$active_page = 'infolab';
$page_heading = 'Tata Tertib Lab';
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
        </main>
    </div>
</div>
<?php include '../includes/footer_app.php'; ?>
</body>
</html>
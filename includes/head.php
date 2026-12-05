<?php
/* head bareng buat semua halaman. variabel yg perlu disiapin sebelum include:
   - $page_title -> judul tab browser
   - $base       -> '' kalau di root, '../' kalau di folder admin/aslab */
if (!isset($base)) { $base = ''; }
if (!isset($page_title)) { $page_title = 'LabSI - Laboratorium Sistem Informasi'; }
?>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($page_title) ?></title>

<!-- tailwind css + font Poppins versi lokal (tanpa CDN), jadi aplikasi tetap tampil benar walau tidak ada internet.
     css/tailwind.css dibuat dari tools/tailwind (liat README.md kalau mau rebuild setelah ngubah class) -->
<link rel="stylesheet" href="<?= $base ?>css/tailwind.css">
<link rel="stylesheet" href="<?= $base ?>css/fonts.css">

<!-- css kustom labsi -->
<link rel="stylesheet" href="<?= $base ?>css/style.css">

<link rel="icon" href="<?= $base ?>assets/img/logo-gunadarma.png" type="image/png">
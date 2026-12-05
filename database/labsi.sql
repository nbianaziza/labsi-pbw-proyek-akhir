-- LabSI - database lokal (XAMPP / phpMyAdmin)
-- file ini otomatis membuat database `labsi` lalu mengisi struktur tabel + data contoh (dummy).
-- aman diimpor ulang: tabel lama di database labsi dihapus dulu lalu dibuat ulang.
CREATE DATABASE IF NOT EXISTS `labsi` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `labsi`;

SET FOREIGN_KEY_CHECKS = 0;

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";

-- database labsi

-- --------------------------------------------------------

-- tabel data_aslab

DROP TABLE IF EXISTS `data_aslab`;
CREATE TABLE `data_aslab` (
  `npm` varchar(20) NOT NULL,
  `id_aslab` varchar(10) DEFAULT NULL,
  `nama` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- isi tabel data_aslab

INSERT INTO `data_aslab` (`npm`, `id_aslab`, `nama`) VALUES
('60421001', 'A001', 'Dimas Prasetyo'),
('60421002', 'A002', 'Citra Anggraini'),
('60421003', 'A003', 'Bagas Nugroho'),
('60421004', 'A004', 'Hana Permata');


-- tabel enrollments

DROP TABLE IF EXISTS `enrollments`;
CREATE TABLE `enrollments` (
  `id` varchar(10) NOT NULL,
  `user_id` varchar(20) NOT NULL,
  `mata_kuliah_id` varchar(10) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- isi tabel enrollments

INSERT INTO `enrollments` (`id`, `user_id`, `mata_kuliah_id`) VALUES
('EN001', '50421001', 'MK008'),
('EN002', '50421001', 'MK007'),
('EN003', '50421001', 'MK005'),
('EN004', '50421001', 'MK006'),
('EN005', '50421002', 'MK008'),
('EN006', '50421002', 'MK007'),
('EN007', '50421002', 'MK005'),
('EN008', '50421002', 'MK006'),
('EN009', '50421003', 'MK005'),
('EN010', '50421003', 'MK006'),
('EN011', '50421003', 'MK007'),
('EN012', '50421003', 'MK008'),
('EN013', '50421006', 'MK002'),
('EN014', '50421006', 'MK003'),
('EN015', '50421006', 'MK004'),
('EN016', '50421004', 'MK005'),
('EN017', '50421004', 'MK006'),
('EN018', '50421004', 'MK007'),
('EN019', '50421004', 'MK008'),
('EN020', '50421005', 'MK002'),
('EN021', '50421005', 'MK003'),
('EN022', '50421005', 'MK004');

-- tabel hasil_latihan

DROP TABLE IF EXISTS `hasil_latihan`;
CREATE TABLE `hasil_latihan` (
  `id` varchar(10) NOT NULL,
  `user_id` varchar(20) NOT NULL,
  `mata_kuliah_id` varchar(10) NOT NULL,
  `skor` int(11) NOT NULL,
  `total_soal` int(11) NOT NULL,
  `tanggal` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- isi tabel hasil_latihan

INSERT INTO `hasil_latihan` (`id`, `user_id`, `mata_kuliah_id`, `skor`, `total_soal`, `tanggal`) VALUES
('HL001', '50421001', 'MK008', 12, 15, '2026-09-26 09:21:28'),
('HL002', '50421003', 'MK005', 3, 15, '2026-09-26 09:59:10'),
('HL003', '50421003', 'MK006', 1, 15, '2026-09-28 12:19:54'),
('HL004', '50421004', 'MK005', 4, 15, '2026-09-29 08:50:58'),
('HL005', '50421004', 'MK006', 9, 15, '2026-09-29 08:54:12'),
('HL006', '50421003', 'MK007', 10, 15, '2026-09-29 09:56:34'),
('HL007', '50421003', 'MK008', 6, 15, '2026-09-29 10:01:07');


-- tabel jadwal_kelas

DROP TABLE IF EXISTS `jadwal_kelas`;
CREATE TABLE `jadwal_kelas` (
  `id` varchar(10) NOT NULL,
  `kelas` varchar(20) NOT NULL,
  `hari` varchar(10) NOT NULL,
  `waktu` varchar(30) NOT NULL,
  `lab` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- isi tabel jadwal_kelas

INSERT INTO `jadwal_kelas` (`id`, `kelas`, `hari`, `waktu`, `lab`) VALUES
('JK002', '3KA29', 'Senin', '13:00 - 15:30', 'Lab 3'),
('JK003', '3KA30', 'Selasa', '08:00 - 10:30', 'Lab 2'),
('JK004', '3KA33', 'Selasa', '13:00 - 15:30', 'Lab 2'),
('JK005', '2KA30', 'Senin', '08.00 - 10.30', 'lab 1'),
('JK006', '3KA32', 'Selasa', '08.00 - 10.30', 'lab 1');


-- tabel mata_kuliah

DROP TABLE IF EXISTS `mata_kuliah`;
CREATE TABLE `mata_kuliah` (
  `id` varchar(10) NOT NULL,
  `nama_matkul` varchar(100) NOT NULL,
  `tingkat` int(11) NOT NULL,
  `urutan` int(11) NOT NULL DEFAULT 1,
  `semester` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- isi tabel mata_kuliah

INSERT INTO `mata_kuliah` (`id`, `nama_matkul`, `tingkat`, `urutan`, `semester`) VALUES
('MK001', 'Lazarus', 1, 1, 'Ganjil 2025/2026'),
('MK002', 'R Programming', 2, 1, 'Ganjil 2025/2026'),
('MK003', 'Oracle', 2, 2, 'Ganjil 2025/2026'),
('MK004', 'Bahasa C', 2, 3, 'Ganjil 2025/2026'),
('MK005', 'Inkscape', 3, 3, 'Ganjil 2025/2026'),
('MK006', 'Umbrello', 3, 4, 'Ganjil 2025/2026'),
('MK007', 'Power BI', 3, 2, 'Ganjil 2025/2026'),
('MK008', 'Prolog', 3, 1, 'Ganjil 2025/2026'),
('MK009', 'VB.NET', 1, 2, 'Ganjil 2025/2026');


-- tabel modul

DROP TABLE IF EXISTS `modul`;
CREATE TABLE `modul` (
  `id` varchar(10) NOT NULL,
  `mata_kuliah_id` varchar(10) NOT NULL,
  `judul` varchar(150) NOT NULL,
  `pertemuan` varchar(50) NOT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `tanggal_upload` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- isi tabel modul

INSERT INTO `modul` (`id`, `mata_kuliah_id`, `judul`, `pertemuan`, `file_path`, `tanggal_upload`) VALUES
('MD001', 'MK001', 'Rangkuman Praktikum Pemrograman Pascal', 'pert 1 - 3', 'uploads/modul/20260929_051250_Rangkuman_Lazarus.pdf', '2026-09-29'),
('MD002', 'MK002', 'Rangkuman Praktikum Statistika dengan R-Programming', 'pert 1 - 3', 'uploads/modul/20260929_051341_Rangkuman_Pemrograman_R.pdf', '2026-09-29'),
('MD003', 'MK002', 'Rangkuman Praktikum Oracle Database (SQL)', 'pert 4 - 6', 'uploads/modul/20260929_051425_Rangkuman_Oracle.pdf', '2026-09-29'),
('MD004', 'MK005', 'Rangkuman Praktikum Inkscape (Desain Grafis Vektor)', 'pert 1 - 3', 'uploads/modul/20260929_051509_Rangkuman_Inkscape.pdf', '2026-09-29'),
('MD005', 'MK008', 'Rangkuman Praktikum Prolog', 'pert 4 - 6', 'uploads/modul/20260929_051624_Rangkuman_Prolog.pdf', '2026-09-29');


-- tabel nilai_pertemuan

DROP TABLE IF EXISTS `nilai_pertemuan`;
CREATE TABLE `nilai_pertemuan` (
  `id` varchar(10) NOT NULL,
  `user_id` varchar(20) NOT NULL,
  `mata_kuliah_id` varchar(10) NOT NULL,
  `minggu_materi` int(11) NOT NULL,
  `jenis` enum('lp','la','ujian') NOT NULL,
  `nilai` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- isi tabel nilai_pertemuan

INSERT INTO `nilai_pertemuan` (`id`, `user_id`, `mata_kuliah_id`, `minggu_materi`, `jenis`, `nilai`) VALUES
('NP001', '50421001', 'MK008', 1, 'la', 80),
('NP002', '50421001', 'MK008', 2, 'lp', 85),
('NP003', '50421001', 'MK008', 2, 'la', 82),
('NP004', '50421001', 'MK008', 3, 'la', 88),
('NP005', '50421001', 'MK008', 3, 'ujian', 90),
('NP006', '50421001', 'MK007', 1, 'la', 75),
('NP007', '50421003', 'MK005', 1, 'la', 90),
('NP008', '50421003', 'MK005', 2, 'lp', 80),
('NP009', '50421003', 'MK005', 2, 'la', 80),
('NP010', '50421003', 'MK005', 3, 'la', 100),
('NP011', '50421003', 'MK005', 3, 'ujian', 80),
('NP012', '50421003', 'MK006', 1, 'la', 98),
('NP013', '50421003', 'MK006', 2, 'lp', 89),
('NP014', '50421003', 'MK006', 2, 'la', 78),
('NP015', '50421003', 'MK006', 3, 'la', 96),
('NP016', '50421003', 'MK006', 3, 'ujian', 89),
('NP017', '50421003', 'MK008', 1, 'la', 100),
('NP018', '50421003', 'MK008', 2, 'lp', 90),
('NP019', '50421003', 'MK008', 2, 'la', 95),
('NP020', '50421003', 'MK008', 3, 'la', 95),
('NP021', '50421003', 'MK008', 3, 'ujian', 85),
('NP022', '50421003', 'MK007', 1, 'la', 100),
('NP023', '50421003', 'MK007', 2, 'lp', 95),
('NP024', '50421003', 'MK007', 2, 'la', 90);


-- tabel pengajar_materi

DROP TABLE IF EXISTS `pengajar_materi`;
CREATE TABLE `pengajar_materi` (
  `id` varchar(10) NOT NULL,
  `kelas` varchar(20) NOT NULL,
  `mata_kuliah_id` varchar(10) NOT NULL,
  `aslab_npm` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- isi tabel pengajar_materi

INSERT INTO `pengajar_materi` (`id`, `kelas`, `mata_kuliah_id`, `aslab_npm`) VALUES
('PM001', '3KA32', 'MK008', '60421001'),
('PM002', '3KA32', 'MK007', '60421002'),
('PM003', '3KA32', 'MK005', '60421003'),
('PM004', '3KA32', 'MK006', '60421004'),
('PM005', '3KA29', 'MK008', '60421003'),
('PM006', '3KA29', 'MK007', '60421001'),
('PM007', '3KA29', 'MK005', '60421002'),
('PM008', '3KA29', 'MK006', '60421004'),
('PM009', '3KA30', 'MK008', '60421004'),
('PM010', '3KA30', 'MK007', '60421001'),
('PM011', '3KA30', 'MK005', '60421002'),
('PM012', '3KA30', 'MK006', '60421003'),
('PM013', '3KA33', 'MK008', '60421002'),
('PM014', '3KA33', 'MK007', '60421003'),
('PM015', '3KA33', 'MK005', '60421004'),
('PM016', '3KA33', 'MK006', '60421001');


-- tabel pengulangan

DROP TABLE IF EXISTS `pengulangan`;
CREATE TABLE `pengulangan` (
  `id` varchar(10) NOT NULL,
  `user_id` varchar(20) NOT NULL,
  `mata_kuliah_id` varchar(10) NOT NULL,
  `sesi` int(11) NOT NULL,
  `alasan` varchar(255) NOT NULL,
  `status` enum('Pending','Disetujui','Ditolak','Selesai') NOT NULL DEFAULT 'Pending',
  `dibaca_mahasiswa` tinyint(1) NOT NULL DEFAULT 1,
  `kelas_pengulangan` varchar(20) DEFAULT NULL,
  `tanggal_pengajuan` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- isi tabel pengulangan

INSERT INTO `pengulangan` (`id`, `user_id`, `mata_kuliah_id`, `sesi`, `alasan`, `status`, `dibaca_mahasiswa`, `kelas_pengulangan`, `tanggal_pengajuan`) VALUES
('PG001', '50421001', 'MK007', 2, 'Izin sakit', 'Pending', 1, NULL, '2026-09-13'),
('PG002', '50421001', 'MK008', 1, 'Kendala jaringan', 'Ditolak', 1, NULL, '2026-09-09'),
('PG003', '50421001', 'MK005', 1, 'Tidak hadir', 'Selesai', 1, '3KA29', '2026-09-06'),
('PG004', '50421001', 'MK006', 3, 'Bentrok jadwal kuliah', 'Disetujui', 1, '3KA30', '2026-09-11'),
('PG005', '50421003', 'MK008', 2, 'Izin keperluan keluarga', 'Disetujui', 1, '3KA30', '2026-09-26');


-- tabel pengumuman

DROP TABLE IF EXISTS `pengumuman`;
CREATE TABLE `pengumuman` (
  `id` varchar(10) NOT NULL,
  `judul` varchar(200) NOT NULL,
  `isi` text NOT NULL,
  `kategori` enum('Penting','Informasi') NOT NULL DEFAULT 'Informasi',
  `tanggal` date NOT NULL,
  `dibuat_oleh` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- isi tabel pengumuman

INSERT INTO `pengumuman` (`id`, `judul`, `isi`, `kategori`, `tanggal`, `dibuat_oleh`) VALUES
('PU001', 'Perubahan Jadwal Praktikum', 'Slot jadwal kelas 3KA32 dipindah, silakan cek halaman jadwal untuk info lengkapnya.', 'Penting', '2026-09-10', 'ADMIN001'),
('PU002', 'Pengumuman Ruang Laboratorium', 'Mulai minggu depan, praktikum kelas 3KA32 dilaksanakan di Lab 3.', 'Informasi', '2026-09-08', 'ADMIN001'),
('PU003', 'Penggunaan Lab di Luar Jadwal', 'Penggunaan lab di luar jadwal praktikum harus melalui izin aslab atau admin.', 'Penting', '2026-09-05', 'ADMIN001'),
('PU004', 'Rotasi Materi Tingkat 3', 'Materi tingkat 3 berputar tiap 3 minggu: Prolog, Power BI, Inkscape, Umbrello.', 'Informasi', '2026-09-03', 'ADMIN001'),
('PU005', 'Pengingat Praktikum Minggu Ini', 'Praktikum minggu ini tetap berjalan sesuai jadwal. Harap membawa laporan pendahuluan.', 'Informasi', '2026-09-26', 'ASLAB001');


-- tabel soal

DROP TABLE IF EXISTS `soal`;
CREATE TABLE `soal` (
  `id` varchar(10) NOT NULL,
  `mata_kuliah_id` varchar(10) NOT NULL,
  `pertanyaan` text NOT NULL,
  `pilihan_a` varchar(255) NOT NULL,
  `pilihan_b` varchar(255) NOT NULL,
  `pilihan_c` varchar(255) NOT NULL,
  `pilihan_d` varchar(255) NOT NULL,
  `jawaban_benar` enum('A','B','C','D') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- isi tabel soal

INSERT INTO `soal` (`id`, `mata_kuliah_id`, `pertanyaan`, `pilihan_a`, `pilihan_b`, `pilihan_c`, `pilihan_d`, `jawaban_benar`) VALUES
('SL001', 'MK001', 'Lazarus adalah IDE yang menggunakan bahasa pemrograman apa?', 'Java', 'Pascal', 'Python', 'C++', 'B'),
('SL002', 'MK001', 'Ekstensi file unit kode sumber Object Pascal di Lazarus adalah?', '.pas', '.java', '.cpp', '.lzr', 'A'),
('SL003', 'MK001', 'Komponen visual untuk menampilkan teks statis pada form Lazarus disebut?', 'Label', 'Button', 'CheckBox', 'Timer', 'A'),
('SL004', 'MK001', 'Untuk menjalankan aplikasi yang sedang dibuat di Lazarus, tombol yang biasa ditekan adalah?', 'F5', 'F9', 'Ctrl+S', 'Alt+F4', 'B'),
('SL005', 'MK001', 'File project utama Lazarus berekstensi?', '.lpi', '.exe', '.pdf', '.doc', 'A'),
('SL006', 'MK001', 'Untuk menampilkan kotak dialog pesan sederhana di Lazarus digunakan prosedur?', 'ShowMessage', 'PrintMessage', 'WriteLine', 'Echo', 'A'),
('SL007', 'MK001', 'Komponen untuk memasukkan teks satu baris pada form Lazarus adalah?', 'Memo', 'Edit', 'ListBox', 'ComboBox', 'B'),
('SL008', 'MK001', 'Blok kode utama program Pascal diawali dengan kata kunci?', 'start', 'begin', 'main', 'function', 'B'),
('SL009', 'MK001', 'Struktur perulangan yang mengecek kondisi di akhir pada Pascal adalah?', 'for', 'while', 'repeat...until', 'if', 'C'),
('SL010', 'MK001', 'Palet komponen berisi tombol, label, checkbox, dan sejenisnya di Lazarus disebut?', 'Component Palette', 'Object Inspector', 'Code Editor', 'Project Manager', 'A'),
('SL011', 'MK001', 'Jendela untuk mengubah properti komponen (misal Caption, Name) disebut?', 'Form Designer', 'Object Inspector', 'Message Window', 'Watch List', 'B'),
('SL012', 'MK001', 'Tipe data untuk menyimpan bilangan bulat pada Pascal adalah?', 'String', 'Integer', 'Boolean', 'Char', 'B'),
('SL013', 'MK001', 'Simbol yang digunakan untuk mengakhiri setiap pernyataan (statement) di Pascal adalah?', 'Titik (.)', 'Titik koma (;)', 'Koma (,)', 'Titik dua (:)', 'B'),
('SL014', 'MK001', 'Event yang dijalankan ketika sebuah tombol (TButton) diklik disebut?', 'OnCreate', 'OnClick', 'OnShow', 'OnClose', 'B'),
('SL015', 'MK001', 'Lazarus bersifat cross-platform, artinya aplikasi yang dibuat bisa dikompilasi untuk berjalan di?', 'Hanya Windows', 'Hanya Linux', 'Beberapa sistem operasi berbeda', 'Hanya di browser', 'C'),
('SL016', 'MK002', 'R adalah bahasa pemrograman yang banyak digunakan untuk?', 'Pengembangan game', 'Analisis statistik dan data', 'Desain grafis', 'Sistem operasi', 'B'),
('SL017', 'MK002', 'Operator untuk melakukan assignment (penugasan nilai) yang umum dipakai di R adalah?', '= saja', '<-', '::', '-> saja', 'B'),
('SL018', 'MK002', 'Fungsi untuk menampilkan isi variabel ke konsol R adalah?', 'print()', 'echo()', 'display()', 'show()', 'A'),
('SL019', 'MK002', 'Struktur data R yang menyimpan kumpulan data dengan tipe berbeda dalam bentuk tabel disebut?', 'Vector', 'Matrix', 'Data Frame', 'List sederhana', 'C'),
('SL020', 'MK002', 'Fungsi/ekspresi untuk membuat vektor berisi urutan angka 1 sampai 10 di R adalah?', '1:10', 'seq(10)', 'range(1,10)', 'vec(1-10)', 'A'),
('SL021', 'MK002', 'IDE yang paling umum digunakan untuk menulis kode R adalah?', 'NetBeans', 'RStudio', 'Eclipse', 'Xcode', 'B'),
('SL022', 'MK002', 'Fungsi untuk menghitung rata-rata sekumpulan data numerik di R adalah?', 'avg()', 'mean()', 'total()', 'sum()/n saja', 'B'),
('SL023', 'MK002', 'Package (paket) tambahan di R diinstal menggunakan perintah?', 'install.packages()', 'import.package()', 'add.library()', 'get.package()', 'A'),
('SL024', 'MK002', 'Fungsi untuk melihat struktur singkat sebuah data frame di R adalah?', 'head() saja', 'str()', 'type()', 'class() saja', 'B'),
('SL025', 'MK002', 'Simbol # pada baris kode R digunakan untuk?', 'Operasi matematika', 'Komentar', 'Perulangan', 'Pengulangan kondisi', 'B'),
('SL026', 'MK002', 'Fungsi untuk membaca file CSV ke dalam R adalah?', 'read.csv()', 'load.csv()', 'open.csv()', 'import.csv()', 'A'),
('SL027', 'MK002', 'Tipe data logika (benar/salah) di R disebut?', 'character', 'logical', 'numeric', 'factor', 'B'),
('SL028', 'MK002', 'Untuk mengetahui jumlah baris dan kolom suatu data frame digunakan fungsi?', 'length()', 'dim()', 'size()', 'count()', 'B'),
('SL029', 'MK002', 'Library populer di R untuk visualisasi data berbasis grammar of graphics adalah?', 'ggplot2', 'matplotlib', 'seaborn', 'numpy', 'A'),
('SL030', 'MK002', 'Nilai yang hilang atau tidak diketahui pada data di R direpresentasikan dengan?', 'null', 'NA', 'undefined', 'none', 'B'),
('SL031', 'MK003', 'Oracle adalah salah satu jenis perangkat lunak?', 'Sistem operasi', 'Sistem manajemen basis data (DBMS)', 'Bahasa pemrograman web', 'Aplikasi pengolah kata', 'B'),
('SL032', 'MK003', 'Perintah SQL untuk mengambil data dari tabel adalah?', 'GET', 'SELECT', 'FETCH', 'SHOW', 'B'),
('SL033', 'MK003', 'Perintah untuk menambahkan baris data baru ke tabel adalah?', 'INSERT INTO', 'ADD ROW', 'CREATE ROW', 'NEW DATA', 'A'),
('SL034', 'MK003', 'Perintah untuk mengubah struktur tabel (misal menambah kolom) adalah?', 'UPDATE TABLE', 'ALTER TABLE', 'MODIFY TABLE', 'CHANGE TABLE', 'B'),
('SL035', 'MK003', 'Klausa yang digunakan untuk menyaring baris berdasarkan kondisi tertentu adalah?', 'WHERE', 'HAVING saja', 'ORDER BY', 'GROUP', 'A'),
('SL036', 'MK003', 'Perintah untuk menghapus seluruh baris data namun tetap mempertahankan struktur tabel adalah?', 'DROP TABLE', 'DELETE TABLE', 'TRUNCATE TABLE', 'REMOVE TABLE', 'C'),
('SL037', 'MK003', 'Objek database Oracle berisi kumpulan perintah SQL/PL-SQL yang dapat dipanggil berulang disebut?', 'Trigger', 'Stored Procedure', 'Index', 'View', 'B'),
('SL038', 'MK003', 'Kunci yang menjamin setiap baris pada tabel memiliki nilai unik dan tidak boleh NULL disebut?', 'Foreign Key', 'Primary Key', 'Candidate Key', 'Composite Key', 'B'),
('SL039', 'MK003', 'Bahasa prosedural milik Oracle yang menggabungkan SQL dengan struktur kontrol seperti IF dan LOOP disebut?', 'T-SQL', 'PL/SQL', 'JSON-SQL', 'NoSQL', 'B'),
('SL040', 'MK003', 'Objek yang otomatis dijalankan ketika terjadi event tertentu (INSERT/UPDATE/DELETE) pada tabel disebut?', 'Trigger', 'Sequence', 'Synonym', 'Cursor', 'A'),
('SL041', 'MK003', 'Perintah untuk mengurutkan hasil query berdasarkan kolom tertentu adalah?', 'SORT BY', 'ORDER BY', 'GROUP BY', 'ARRANGE BY', 'B'),
('SL042', 'MK003', 'Objek Oracle untuk menghasilkan deretan angka unik otomatis (misalnya untuk primary key) disebut?', 'Trigger', 'Sequence', 'Index', 'Package', 'B'),
('SL043', 'MK003', 'Fungsi agregat untuk menghitung jumlah baris hasil query adalah?', 'SUM()', 'COUNT()', 'TOTAL()', 'NUM()', 'B'),
('SL044', 'MK003', 'Perintah untuk menggabungkan data dari dua tabel berdasarkan kolom yang berelasi disebut?', 'MERGE ONLY', 'JOIN', 'UNION saja', 'LINK', 'B'),
('SL045', 'MK003', 'Struktur yang digunakan untuk mengambil data baris per baris dalam PL/SQL disebut?', 'Cursor', 'Array', 'Pointer', 'Stack', 'A'),
('SL046', 'MK004', 'Fungsi yang wajib ada sebagai titik awal eksekusi program C adalah?', 'start()', 'main()', 'begin()', 'run()', 'B'),
('SL047', 'MK004', 'Header file yang berisi fungsi input/output standar seperti printf dan scanf adalah?', 'stdio.h', 'stdlib.h', 'string.h', 'math.h', 'A'),
('SL048', 'MK004', 'Fungsi untuk menampilkan output ke layar pada bahasa C adalah?', 'print()', 'printf()', 'cout', 'echo()', 'B'),
('SL049', 'MK004', 'Fungsi untuk membaca input dari keyboard pada bahasa C adalah?', 'scanf()', 'readline()', 'input()', 'getchar() saja', 'A'),
('SL050', 'MK004', 'Tipe data untuk menyimpan satu karakter pada bahasa C adalah?', 'int', 'char', 'float', 'void', 'B'),
('SL051', 'MK004', 'Operator modulus (sisa bagi) pada bahasa C dilambangkan dengan?', '//', '%', 'mod', '\\', 'B'),
('SL052', 'MK004', 'Struktur perulangan yang mengecek kondisi terlebih dahulu sebelum menjalankan blok kode adalah?', 'do...while', 'for tanpa syarat', 'while', 'goto', 'C'),
('SL053', 'MK004', 'Simbol yang digunakan untuk mengakhiri setiap pernyataan (statement) pada bahasa C adalah?', 'Titik (.)', 'Titik koma (;)', 'Koma (,)', 'Tanda seru (!)', 'B'),
('SL054', 'MK004', 'Array pada bahasa C memiliki indeks yang dimulai dari?', '1', '0', '-1', 'Tergantung compiler', 'B'),
('SL055', 'MK004', 'Fungsi untuk mengalokasikan memori secara dinamis pada bahasa C adalah?', 'malloc()', 'new()', 'alloc()', 'create()', 'A'),
('SL056', 'MK004', 'Variabel yang dideklarasikan di luar semua fungsi disebut variabel?', 'Lokal', 'Global', 'Statis saja', 'Konstan saja', 'B'),
('SL057', 'MK004', 'Operator untuk mengambil alamat memori sebuah variabel pada bahasa C adalah?', '&', '*', '#', '@', 'A'),
('SL058', 'MK004', 'Pernyataan untuk memilih salah satu dari banyak kondisi berdasarkan nilai suatu variabel disebut?', 'if-else', 'switch-case', 'while', 'for', 'B'),
('SL059', 'MK004', 'File hasil kompilasi program C yang siap dijalankan disebut file?', 'Source', 'Object saja', 'Executable', 'Header', 'C'),
('SL060', 'MK004', 'Preprocessor directive yang digunakan untuk menyertakan (include) file header pada bahasa C adalah?', '#include', '#import', '#define saja', '#use', 'A'),
('SL061', 'MK008', 'Prolog termasuk dalam paradigma pemrograman?', 'Prosedural', 'Berorientasi objek', 'Logika (deklaratif)', 'Fungsional murni', 'C'),
('SL062', 'MK008', 'Kepanjangan dari Prolog adalah?', 'Programming in Logic', 'Process Logic Language', 'Program Logical Grid', 'Prolog Object Language', 'A'),
('SL063', 'MK008', 'Dua komponen utama dalam basis pengetahuan Prolog adalah fakta dan?', 'Variabel', 'Aturan (rule)', 'Fungsi', 'Array', 'B'),
('SL064', 'MK008', 'Simbol yang digunakan untuk mendefinisikan sebuah aturan (rule) di Prolog adalah?', '=', ':-', '->', '::', 'B'),
('SL065', 'MK008', 'Untuk mengajukan pertanyaan (query) kepada program Prolog, pengguna mengetik query di?', 'Editor kode', 'File terpisah', 'Prompt/konsol interpreter', 'Baris komentar', 'C'),
('SL066', 'MK008', 'Proses pencarian solusi di Prolog dengan mencoba kemungkinan lain ketika gagal disebut?', 'Recursion', 'Backtracking', 'Looping', 'Branching', 'B'),
('SL067', 'MK008', 'Simbol yang digunakan untuk operasi AND (dan) antar goal dalam satu aturan Prolog adalah?', ';', ',', '&', '+', 'B'),
('SL068', 'MK008', 'Simbol yang digunakan untuk operasi OR (atau) antar goal dalam Prolog adalah?', ';', ',', '| tanpa arti', '!', 'A'),
('SL069', 'MK008', 'Predikat bawaan Prolog untuk memeriksa apakah suatu argumen adalah angka disebut?', 'number/1', 'is_num/1', 'check_digit/1', 'numeric_only/1', 'A'),
('SL070', 'MK008', 'Fakta dalam Prolog dituliskan tanpa memerlukan?', 'Tanda titik di akhir', 'Aturan (body)', 'Nama predikat', 'Argumen', 'B'),
('SL071', 'MK008', 'Tanda titik (.) pada akhir setiap klausa (fakta/aturan) di Prolog berfungsi untuk?', 'Menandai komentar', 'Mengakhiri klausa', 'Operator perkalian', 'Memisahkan file', 'B'),
('SL072', 'MK008', 'Predikat \"cut\" pada Prolog dilambangkan dengan simbol?', '#', '!', '@', '&', 'B'),
('SL073', 'MK008', 'Variabel dalam Prolog ditulis diawali dengan?', 'Huruf kecil', 'Huruf kapital atau garis bawah', 'Angka', 'Simbol khusus wajib', 'B'),
('SL074', 'MK008', 'Prolog banyak digunakan dalam pengembangan aplikasi bidang?', 'Grafis 3D', 'Kecerdasan buatan (AI)', 'Jaringan komputer', 'Basis data relasional', 'B'),
('SL075', 'MK008', 'Query di Prolog akan menghasilkan jawaban \"yes/true\" jika?', 'Terjadi error sintaks', 'Goal berhasil dibuktikan dari basis pengetahuan', 'File tidak ditemukan', 'Program dijalankan ulang', 'B'),
('SL076', 'MK007', 'Power BI adalah alat (tool) yang digunakan untuk?', 'Pengolah kata', 'Visualisasi dan analisis data (business intelligence)', 'Desain UI aplikasi mobile', 'Kompilasi program', 'B'),
('SL077', 'MK007', 'Power BI dikembangkan oleh perusahaan?', 'Google', 'Microsoft', 'Oracle', 'IBM', 'B'),
('SL078', 'MK007', 'Area kerja di Power BI Desktop tempat membuat visualisasi grafik/chart disebut?', 'Report View', 'Data View', 'Model View', 'Query Editor saja', 'A'),
('SL079', 'MK007', 'Fitur di Power BI untuk membersihkan dan mengubah bentuk data sebelum dianalisis disebut?', 'Power Query', 'Power Pivot saja', 'Power Map', 'Power Automate', 'A'),
('SL080', 'MK007', 'Bahasa formula yang digunakan Power BI untuk membuat kolom dan pengukuran (measure) khusus adalah?', 'DAX', 'SQL saja', 'VBA', 'Python murni', 'A'),
('SL081', 'MK007', 'Hubungan antar tabel data di Power BI diatur pada tampilan?', 'Report View', 'Model View', 'Data View', 'Query Editor', 'B'),
('SL082', 'MK007', 'Jenis visual di Power BI yang cocok menampilkan perbandingan nilai antar kategori adalah?', 'Bar/Column Chart', 'Card saja', 'Slicer', 'Text Box', 'A'),
('SL083', 'MK007', 'Visual di Power BI yang digunakan sebagai filter interaktif pada laporan disebut?', 'Matrix', 'Slicer', 'Table', 'KPI', 'B'),
('SL084', 'MK007', 'File project Power BI Desktop disimpan dengan ekstensi?', '.pbix', '.pptx', '.xls', '.pdf', 'A'),
('SL085', 'MK007', 'Untuk mempublikasikan laporan Power BI Desktop ke layanan cloud, digunakan tombol?', 'Export', 'Publish', 'Share saja', 'Save As', 'B'),
('SL086', 'MK007', 'Measure di Power BI umumnya digunakan untuk melakukan?', 'Penyimpanan gambar', 'Perhitungan agregasi dinamis seperti SUM, AVERAGE', 'Pengaturan warna tema', 'Koneksi jaringan', 'B'),
('SL087', 'MK007', 'Fitur Power BI yang memungkinkan pengguna \"menembus\" detail dari ringkasan ke data lebih rinci disebut?', 'Drill Down', 'Bookmark saja', 'Tooltip', 'Theme', 'A'),
('SL088', 'MK007', 'Sumber data yang TIDAK umum dihubungkan ke Power BI adalah?', 'Excel', 'SQL Server', 'File audio MP3', 'Web/API', 'C'),
('SL089', 'MK007', 'Panel di Power BI Desktop yang menampilkan daftar tabel dan kolom data disebut panel?', 'Filters', 'Fields', 'Visualizations', 'Bookmarks', 'B'),
('SL090', 'MK007', 'Bookmark pada Power BI digunakan untuk?', 'Menyimpan tampilan/state laporan tertentu untuk dipanggil kembali', 'Mengoreksi ejaan otomatis', 'Mengunci file dari edit', 'Menghitung total baris', 'A'),
('SL091', 'MK005', 'Inkscape adalah perangkat lunak untuk mengolah grafis berbasis?', 'Bitmap/raster', 'Vektor', 'Suara', 'Video', 'B'),
('SL092', 'MK005', 'Format file asli (native) Inkscape adalah?', '.psd', '.svg', '.ai', '.cdr', 'B'),
('SL093', 'MK005', 'Alat (tool) untuk menggambar bentuk bebas/kurva pada Inkscape disebut?', 'Bezier/Pen Tool', 'Text Tool', 'Eyedropper', 'Zoom Tool', 'A'),
('SL094', 'MK005', 'Untuk menggabungkan dua atau lebih objek menjadi satu bentuk baru di Inkscape digunakan fitur?', 'Union (Path > Union)', 'Duplicate saja', 'Group tanpa combine', 'Ungroup', 'A'),
('SL095', 'MK005', 'Fitur untuk mengunci beberapa objek agar bergerak/berubah bersamaan tanpa menggabungkan bentuknya disebut?', 'Union', 'Group', 'Difference', 'Intersection', 'B'),
('SL096', 'MK005', 'Alat untuk mengambil sampel warna dari suatu objek di Inkscape disebut?', 'Eyedropper/Dropper Tool', 'Pen Tool', 'Node Tool', 'Text Tool', 'A'),
('SL097', 'MK005', 'Panel yang digunakan untuk mengatur susunan lapisan objek di Inkscape disebut?', 'Layers', 'Swatches', 'Align & Distribute saja', 'XML Editor', 'A'),
('SL098', 'MK005', 'Untuk mengubah bentuk lengkung/anchor point pada sebuah path digunakan?', 'Node Tool', 'Rectangle Tool', 'Star Tool', 'Spray Tool', 'A'),
('SL099', 'MK005', 'Fitur Path > Difference pada Inkscape berfungsi untuk?', 'Menggabungkan semua objek', 'Memotong (mengurangi) bentuk objek atas dari objek bawah', 'Menduplikasi objek', 'Mengubah warna', 'B'),
('SL100', 'MK005', 'Karena berbasis vektor, gambar hasil Inkscape memiliki keunggulan?', 'Ukuran file selalu lebih kecil dari raster', 'Bisa diperbesar tanpa kehilangan kualitas/pecah', 'Hanya bisa hitam putih', 'Tidak bisa diedit ulang', 'B'),
('SL101', 'MK005', 'Shortcut umum untuk menggabungkan (group) objek terpilih di Inkscape adalah?', 'Ctrl+G', 'Ctrl+U', 'Ctrl+D', 'Ctrl+K', 'A'),
('SL102', 'MK005', 'Alat untuk membuat teks pada kanvas Inkscape adalah?', 'Text Tool', 'Calligraphy Tool', 'Gradient Tool', 'Spray Tool', 'A'),
('SL103', 'MK005', 'Fitur Align & Distribute pada Inkscape digunakan untuk?', 'Mengatur posisi/perataan antar objek', 'Mengubah resolusi gambar', 'Mengekspor file', 'Memberi efek gradasi', 'A'),
('SL104', 'MK005', 'Untuk mengekspor hasil desain Inkscape menjadi gambar bitmap (misal PNG), digunakan menu?', 'File > Import', 'File > Export PNG Image', 'Edit > Paste', 'Path > Union', 'B'),
('SL105', 'MK005', 'Alat untuk memberi efek gradasi warna pada objek di Inkscape adalah?', 'Gradient Tool', 'Node Tool', 'Zoom Tool', 'Selector Tool', 'A'),
('SL106', 'MK006', 'Umbrello adalah perangkat lunak yang digunakan untuk membuat?', 'Animasi 3D', 'Diagram UML (Unified Modeling Language)', 'Basis data relasional', 'Halaman web', 'B'),
('SL107', 'MK006', 'Diagram UML yang menggambarkan interaksi antara aktor dan sistem disebut?', 'Class Diagram', 'Use Case Diagram', 'Deployment Diagram', 'Component Diagram', 'B'),
('SL108', 'MK006', 'Diagram UML yang menggambarkan struktur kelas beserta atribut dan metodenya disebut?', 'Use Case Diagram', 'Class Diagram', 'Sequence Diagram', 'Activity Diagram', 'B'),
('SL109', 'MK006', 'Diagram UML yang menampilkan urutan pesan/interaksi antar objek berdasarkan waktu disebut?', 'Sequence Diagram', 'Class Diagram', 'State Diagram', 'Deployment Diagram', 'A'),
('SL110', 'MK006', 'Simbol berbentuk oval pada Use Case Diagram merepresentasikan?', 'Aktor', 'Use case (fungsi/proses)', 'Kelas', 'Relasi', 'B'),
('SL111', 'MK006', 'Simbol berbentuk \"stick figure\" (orang) pada Use Case Diagram merepresentasikan?', 'Aktor (pengguna/sistem eksternal)', 'Use case', 'Package', 'Note', 'A'),
('SL112', 'MK006', 'Relasi pada Use Case Diagram yang menunjukkan satu use case memanggil use case lain yang wajib dijalankan disebut?', 'Extend', 'Include', 'Generalization saja', 'Association biasa', 'B'),
('SL113', 'MK006', 'Relasi antar kelas yang menggambarkan hubungan \"bagian dari\" tetapi objek bagian tetap bisa berdiri sendiri disebut?', 'Association', 'Aggregation', 'Inheritance saja', 'Dependency', 'B'),
('SL114', 'MK006', 'Relasi antar kelas yang menggambarkan pewarisan sifat (parent-child) disebut?', 'Association', 'Aggregation', 'Generalization/Inheritance', 'Realization', 'C'),
('SL115', 'MK006', 'Diagram UML yang menggambarkan alur kerja atau urutan aktivitas suatu proses disebut?', 'Activity Diagram', 'Component Diagram', 'Deployment Diagram', 'Object Diagram', 'A'),
('SL116', 'MK006', 'Bagian dalam simbol kelas UML yang berisi daftar variabel/data anggota kelas disebut?', 'Nama kelas', 'Atribut', 'Metode/operasi', 'Interface', 'B'),
('SL117', 'MK006', 'Bagian dalam simbol kelas UML yang berisi daftar fungsi/perilaku kelas disebut?', 'Atribut', 'Metode/operasi', 'Nama kelas', 'Package', 'B'),
('SL118', 'MK006', 'Umbrello merupakan perangkat lunak UML modeler yang umumnya berjalan pada lingkungan?', 'Khusus Windows saja', 'Khusus macOS saja', 'KDE/Linux (dan platform lain yang didukung)', 'Hanya browser', 'C'),
('SL119', 'MK006', 'Tanda panah dengan kepala segitiga terbuka pada UML biasanya menunjukkan relasi?', 'Generalization/Inheritance', 'Association biasa', 'Dependency', 'Note', 'A'),
('SL120', 'MK006', 'Fungsi utama pembuatan diagram UML dalam rekayasa perangkat lunak adalah untuk?', 'Mengganti kebutuhan dokumentasi kode', 'Memodelkan dan merancang sistem sebelum/selama implementasi', 'Mengkompilasi program', 'Menghosting aplikasi', 'B'),
('SL121', 'MK009', 'VB.NET dikembangkan oleh perusahaan?', 'Google', 'Microsoft', 'Oracle', 'Apple', 'B'),
('SL122', 'MK009', 'VB.NET berjalan di atas platform/kerangka kerja apa?', '.NET', 'JVM (Java Virtual Machine)', 'Node.js', 'Flutter', 'A'),
('SL123', 'MK009', 'Ekstensi file kode sumber VB.NET adalah?', '.cs', '.java', '.vb', '.pas', 'C'),
('SL124', 'MK009', 'Kata kunci untuk mendeklarasikan variabel di VB.NET adalah?', 'Var', 'Dim', 'Let', 'Def', 'B'),
('SL125', 'MK009', 'Kontrol untuk menampilkan teks statis pada form Windows Forms VB.NET disebut?', 'Label', 'TextBox', 'Button', 'ListBox', 'A'),
('SL126', 'MK009', 'Kontrol yang digunakan pengguna untuk mengetikkan teks pada form adalah?', 'Label', 'Button', 'TextBox', 'ProgressBar', 'C');
INSERT INTO `soal` (`id`, `mata_kuliah_id`, `pertanyaan`, `pilihan_a`, `pilihan_b`, `pilihan_c`, `pilihan_d`, `jawaban_benar`) VALUES
('SL127', 'MK009', 'Event yang dijalankan ketika sebuah Button diklik adalah?', 'Load', 'Click', 'Resize', 'Paint', 'B'),
('SL128', 'MK009', 'Perintah untuk menampilkan kotak dialog pesan sederhana di VB.NET adalah?', 'MessageBox.Show()', 'Console.Input()', 'Print()', 'Alert()', 'A'),
('SL129', 'MK009', 'Tipe data yang hanya bernilai True atau False adalah?', 'Integer', 'String', 'Double', 'Boolean', 'D'),
('SL130', 'MK009', 'Properti kontrol yang dipakai untuk mengubah tulisan yang tampil pada Button atau Label adalah?', 'Name', 'Text', 'Tag', 'Size', 'B'),
('SL131', 'MK009', 'Operator yang digunakan untuk menggabungkan dua string di VB.NET adalah?', '&', '#', '@', '%', 'A'),
('SL132', 'MK009', 'Struktur perulangan dengan jumlah iterasi yang sudah ditentukan di VB.NET adalah?', 'If...Then', 'Select Case', 'For...Next', 'Try...Catch', 'C'),
('SL133', 'MK009', 'Struktur untuk memilih salah satu dari banyak kemungkinan nilai suatu variabel di VB.NET adalah?', 'For Each', 'Select Case', 'Do While', 'With...End With', 'B'),
('SL134', 'MK009', 'Blok yang digunakan untuk menangani error (exception) pada VB.NET adalah?', 'Try...Catch', 'If...Else', 'For...Next', 'Sub...End Sub', 'A'),
('SL135', 'MK009', 'Tanda yang digunakan untuk menulis komentar satu baris di VB.NET adalah?', '// (garis miring ganda)', '# (pagar)', '-- (dua strip)', 'Tanda petik satu (apostrof)', 'D');


-- tabel soal_lp_la

DROP TABLE IF EXISTS `soal_lp_la`;
CREATE TABLE `soal_lp_la` (
  `id` varchar(10) NOT NULL,
  `mata_kuliah_id` varchar(10) NOT NULL,
  `kelas` varchar(20) DEFAULT NULL,
  `kategori` enum('lp','la') NOT NULL,
  `pertemuan` varchar(50) DEFAULT NULL,
  `judul` varchar(150) NOT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `tanggal_upload` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- isi tabel soal_lp_la

INSERT INTO `soal_lp_la` (`id`, `mata_kuliah_id`, `kelas`, `kategori`, `pertemuan`, `judul`, `file_path`, `tanggal_upload`) VALUES
('SP001', 'MK008', NULL, 'lp', 'Minggu 1', 'Soal LP Prolog - Minggu 1', 'soal/lp_prolog_1.pdf', '2026-09-12'),
('SP002', 'MK008', NULL, 'la', 'Minggu 3', 'Soal LA Prolog - Minggu 3', 'soal/la_prolog_3.pdf', '2026-09-14');


-- tabel users

DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `npm` varchar(20) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `no_telp` varchar(20) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('mahasiswa','aslab','admin') NOT NULL DEFAULT 'mahasiswa',
  `kelas` varchar(20) DEFAULT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- isi tabel users

INSERT INTO `users` (`npm`, `nama`, `email`, `no_telp`, `password`, `role`, `kelas`, `foto`, `created_at`) VALUES
('50421001', 'Rina Aulia', 'rina.aulia@example.com', '081200000001', '$2y$10$5UW4JpjY1Dz6NmtBCLro2e6hDiseF6V0k/K8h9rNhz6QiBocZL57m', 'mahasiswa', '3KA32', NULL, '2026-09-26 09:21:28'),
('50421002', 'Aditya Rahman', 'aditya.rahman@example.com', '081200000002', '$2y$10$5UW4JpjY1Dz6NmtBCLro2e6hDiseF6V0k/K8h9rNhz6QiBocZL57m', 'mahasiswa', '3KA29', NULL, '2026-09-26 09:21:28'),
('50421003', 'Siti Rahmawati', 'siti.rahmawati@example.com', '081200000003', '$2y$10$5UW4JpjY1Dz6NmtBCLro2e6hDiseF6V0k/K8h9rNhz6QiBocZL57m', 'mahasiswa', '3KA32', NULL, '2026-09-26 09:57:26'),
('50421004', 'Budi Santoso', 'budi.santoso@example.com', '081200000004', '$2y$10$5UW4JpjY1Dz6NmtBCLro2e6hDiseF6V0k/K8h9rNhz6QiBocZL57m', 'mahasiswa', '3KA32', NULL, '2026-09-29 08:49:27'),
('50421005', 'Dewi Lestari', 'dewi.lestari@example.com', '081200000005', '$2y$10$5UW4JpjY1Dz6NmtBCLro2e6hDiseF6V0k/K8h9rNhz6QiBocZL57m', 'mahasiswa', '2KA30', NULL, '2026-09-29 11:06:14'),
('50421006', 'Rizky Pratama', 'rizky.pratama@example.com', '081200000006', '$2y$10$5UW4JpjY1Dz6NmtBCLro2e6hDiseF6V0k/K8h9rNhz6QiBocZL57m', 'mahasiswa', '2KA30', NULL, '2026-09-29 08:37:16'),
('ADMIN001', 'Admin LabSI', 'admin@example.com', '081200000100', '$2y$10$5UW4JpjY1Dz6NmtBCLro2e6hDiseF6V0k/K8h9rNhz6QiBocZL57m', 'admin', NULL, NULL, '2026-09-26 09:21:28'),
('ASLAB001', 'Aslab LabSI', 'aslab@example.com', '081200000101', '$2y$10$5UW4JpjY1Dz6NmtBCLro2e6hDiseF6V0k/K8h9rNhz6QiBocZL57m', 'aslab', NULL, NULL, '2026-09-26 09:21:28');

-- index (primary key, unique, dll)

-- index tabel data_aslab
ALTER TABLE `data_aslab`
  ADD PRIMARY KEY (`npm`),
  ADD UNIQUE KEY `id_aslab` (`id_aslab`);

-- index tabel enrollments
ALTER TABLE `enrollments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unik_enrollment` (`user_id`,`mata_kuliah_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `mata_kuliah_id` (`mata_kuliah_id`);

-- index tabel hasil_latihan
ALTER TABLE `hasil_latihan`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `mata_kuliah_id` (`mata_kuliah_id`);

-- index tabel jadwal_kelas
ALTER TABLE `jadwal_kelas`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kelas` (`kelas`);

-- index tabel mata_kuliah
ALTER TABLE `mata_kuliah`
  ADD PRIMARY KEY (`id`);

-- index tabel modul
ALTER TABLE `modul`
  ADD PRIMARY KEY (`id`),
  ADD KEY `mata_kuliah_id` (`mata_kuliah_id`);

-- index tabel nilai_pertemuan
ALTER TABLE `nilai_pertemuan`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unik_nilai_pertemuan` (`user_id`,`mata_kuliah_id`,`minggu_materi`,`jenis`),
  ADD KEY `mata_kuliah_id` (`mata_kuliah_id`);

-- index tabel pengajar_materi
ALTER TABLE `pengajar_materi`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unik_pengajar` (`kelas`,`mata_kuliah_id`),
  ADD KEY `mata_kuliah_id` (`mata_kuliah_id`),
  ADD KEY `aslab_npm` (`aslab_npm`);

-- index tabel pengulangan
ALTER TABLE `pengulangan`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `mata_kuliah_id` (`mata_kuliah_id`),
  ADD KEY `kelas_pengulangan` (`kelas_pengulangan`);

-- index tabel pengumuman
ALTER TABLE `pengumuman`
  ADD PRIMARY KEY (`id`),
  ADD KEY `dibuat_oleh` (`dibuat_oleh`);

-- index tabel soal
ALTER TABLE `soal`
  ADD PRIMARY KEY (`id`),
  ADD KEY `mata_kuliah_id` (`mata_kuliah_id`);

-- index tabel soal_lp_la
ALTER TABLE `soal_lp_la`
  ADD PRIMARY KEY (`id`),
  ADD KEY `mata_kuliah_id` (`mata_kuliah_id`),
  ADD KEY `kelas` (`kelas`);

-- index tabel users
ALTER TABLE `users`
  ADD PRIMARY KEY (`npm`);

-- relasi antar tabel (foreign key)

-- foreign key tabel enrollments
ALTER TABLE `enrollments`
  ADD CONSTRAINT `enrollments_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`npm`) ON DELETE CASCADE,
  ADD CONSTRAINT `enrollments_ibfk_2` FOREIGN KEY (`mata_kuliah_id`) REFERENCES `mata_kuliah` (`id`) ON DELETE CASCADE;

-- foreign key tabel hasil_latihan
ALTER TABLE `hasil_latihan`
  ADD CONSTRAINT `hasil_latihan_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`npm`) ON DELETE CASCADE,
  ADD CONSTRAINT `hasil_latihan_ibfk_2` FOREIGN KEY (`mata_kuliah_id`) REFERENCES `mata_kuliah` (`id`) ON DELETE CASCADE;

-- foreign key tabel modul
ALTER TABLE `modul`
  ADD CONSTRAINT `modul_ibfk_1` FOREIGN KEY (`mata_kuliah_id`) REFERENCES `mata_kuliah` (`id`) ON DELETE CASCADE;

-- foreign key tabel nilai_pertemuan
ALTER TABLE `nilai_pertemuan`
  ADD CONSTRAINT `nilai_pertemuan_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`npm`) ON DELETE CASCADE,
  ADD CONSTRAINT `nilai_pertemuan_ibfk_2` FOREIGN KEY (`mata_kuliah_id`) REFERENCES `mata_kuliah` (`id`) ON DELETE CASCADE;

-- foreign key tabel pengajar_materi
ALTER TABLE `pengajar_materi`
  ADD CONSTRAINT `pengajar_materi_ibfk_1` FOREIGN KEY (`mata_kuliah_id`) REFERENCES `mata_kuliah` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `pengajar_materi_ibfk_2` FOREIGN KEY (`aslab_npm`) REFERENCES `data_aslab` (`npm`) ON DELETE SET NULL,
  ADD CONSTRAINT `pengajar_materi_ibfk_3` FOREIGN KEY (`kelas`) REFERENCES `jadwal_kelas` (`kelas`) ON DELETE CASCADE ON UPDATE CASCADE;

-- foreign key tabel pengulangan
ALTER TABLE `pengulangan`
  ADD CONSTRAINT `pengulangan_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`npm`) ON DELETE CASCADE,
  ADD CONSTRAINT `pengulangan_ibfk_2` FOREIGN KEY (`mata_kuliah_id`) REFERENCES `mata_kuliah` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `pengulangan_ibfk_3` FOREIGN KEY (`kelas_pengulangan`) REFERENCES `jadwal_kelas` (`kelas`) ON DELETE SET NULL ON UPDATE CASCADE;

-- foreign key tabel pengumuman
ALTER TABLE `pengumuman`
  ADD CONSTRAINT `pengumuman_ibfk_1` FOREIGN KEY (`dibuat_oleh`) REFERENCES `users` (`npm`) ON DELETE SET NULL;

-- foreign key tabel soal
ALTER TABLE `soal`
  ADD CONSTRAINT `soal_ibfk_1` FOREIGN KEY (`mata_kuliah_id`) REFERENCES `mata_kuliah` (`id`) ON DELETE CASCADE;

-- foreign key tabel soal_lp_la
ALTER TABLE `soal_lp_la`
  ADD CONSTRAINT `soal_lp_la_ibfk_1` FOREIGN KEY (`mata_kuliah_id`) REFERENCES `mata_kuliah` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `soal_lp_la_ibfk_2` FOREIGN KEY (`kelas`) REFERENCES `jadwal_kelas` (`kelas`) ON DELETE SET NULL ON UPDATE CASCADE;
COMMIT;

SET FOREIGN_KEY_CHECKS = 1;

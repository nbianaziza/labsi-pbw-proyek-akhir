# LabSI One - Platform Pengelolaan Laboratorium Sistem Informasi

Aplikasi web dinamis berbasis PHP Native (PDO) + MySQL/MariaDB + Tailwind CSS untuk pengelolaan praktikum:
jadwal, modul, soal LP/LA, latihan soal, nilai, pengajuan pengulangan, dan pengumuman.
Ada 3 peran: **mahasiswa**, **aslab**, dan **admin**.

Proyek ini dijalankan **secara lokal (localhost)** memakai XAMPP / Laragon dan tidak butuh internet
(Tailwind CSS dan font Poppins sudah disertakan secara lokal).

## Cara menjalankan di XAMPP

1. Download proyek: klik tombol hijau **Code** -> **Download ZIP** di halaman GitHub, lalu ekstrak.
2. Ubah nama folder hasil ekstrak (`labsi-pbw-proyek-akhir-main`) menjadi labsi, lalu salin ke `C:\xampp\htdocs\` sehingga hasilnya `C:\xampp\htdocs\labsi`.
   Pastikan di dalamnya langsung ada folder `admin`, `aslab`, `config`, dan seterusnya.
3. Buka XAMPP Control Panel, jalankan **Apache** dan **MySQL**.
4. Buka `http://localhost/phpmyadmin`, pilih tab **Import**, pilih file `database/labsi.sql`, lalu klik **Go**.
   File ini otomatis membuat database `labsi`, seluruh tabel, relasi (FK), dan data contoh (dummy).
5. Buka `http://localhost/labsi/` lalu login memakai akun demo di bawah..

Catatan: kalau nama folder tidak diubah menjadi `labsi`, aplikasi tetap jalan, tetapi alamatnya mengikuti nama folder (misalnya `http://localhost/labsi-pbw-proyek-akhir-main/`).

Koneksi database ada di `config/database.php` (default XAMPP: host `localhost`, user `root`, password kosong, database `labsi`). Kalau MySQL kamu memakai password, ubah `DB_PASS` di file itu.

Laporan proyek (dokumentasi SDLC) ada di folder `laporan/`.


## Akun demo (semua password: `password123`)

| Peran     | NPM / ID   | Keterangan                      |
|-----------|------------|---------------------------------|
| Admin     | `ADMIN001` | kelola seluruh data             |
| Aslab     | `ASLAB001` | modul, soal, nilai, pengumuman  |
| Mahasiswa | `50421001` | contoh akun mahasiswa (3KA32)   |

Akun mahasiswa dummy lain: `50421001` sampai `50421006`.

Catatan: Chrome/Edge kadang mengisi otomatis kolom login dari password yang pernah kamu simpan di browser.
Itu fitur browser, bukan dari kode. Hapus lewat `chrome://settings/passwords` (cari `localhost`) kalau mengganggu.

Nilai praktikum: Laporan Pendahuluan (LP) minggu 1 terisi otomatis dari skor latihan soal mahasiswa.
Aslab menginput LA minggu 1, LP + LA minggu 2, dan LP + LA + ujian di minggu terakhir.

Latihan soal hanya bisa dikerjakan satu kali per mata kuliah. Aslab bisa membuka kesempatan lagi lewat tombol
**Reset Latihan** di halaman Detail Nilai mahasiswa.

## Struktur folder

```
labsi/
  config/database.php     koneksi PDO + konfigurasi (dipisah dari halaman)
  includes/helpers.php    session, pesan flash, token CSRF, penanganan galat
  includes/               potongan tampilan (head, sidebar, topbar, footer, cek login/role)
  admin/ aslab/ mahasiswa/ halaman per peran (mahasiswa: beranda, jadwal, modul, latihan, pengulangan, ...)
  *.php (di root)         halaman umum (login, daftar, publik), profil, dan proses login/daftar
  database/labsi.sql      struktur tabel + data contoh
  css/ js/ assets/        tampilan (Tailwind hasil build, font Poppins lokal)
  uploads/                file modul dan soal yang diunggah
  tools/tailwind/         konfigurasi untuk membangun ulang css/tailwind.css
```

## Fitur CRUD per modul

| Modul                     | Create | Read | Update | Delete |
|---------------------------|:------:|:----:|:------:|:------:|
| Pengumuman (admin, aslab) |   ✔    |  ✔   |   ✔    |   ✔    |
| Data mahasiswa (admin)    |   ✔    |  ✔   |   ✔    |   ✔    |
| Data aslab (admin)        |   ✔    |  ✔   |   ✔    |   ✔    |
| Jadwal kelas (admin)      |   ✔    |  ✔   |   ✔    |   ✔    |
| Modul dan soal (aslab)    |   ✔    |  ✔   |   ✔    |   ✔    |

## Keamanan dan penanganan galat

- Semua kueri memakai prepared statement (PDO), password di-hash (`password_hash`), halaman dijaga per peran.
- Semua form POST memakai token CSRF (dicek otomatis di `includes/helpers.php`).
- Aksi hapus dan ubah status memakai form POST, bukan link GET.
- Proses tulis ke database dibungkus `try/catch`. User hanya melihat pesan ramah
  (misalnya "NPM tersebut sudah terdaftar"), detail teknis dicatat ke log PHP
  (XAMPP: `C:\xampp\php\logs\php_error_log`).
- Proses yang menyentuh beberapa tabel (daftar akun + enroll, simpan nilai) memakai transaksi + rollback.
- Mode debug ada di `APP_DEBUG` pada `config/database.php`. Biarkan `false` saat demo.

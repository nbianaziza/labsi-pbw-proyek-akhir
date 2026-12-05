<?php
// config/database.php koneksi ke database mysql pake PDO. file lain cukup require file ini buat dapetin objek koneksi ($pdo)
//
// SETTING LOKAL (XAMPP / Laragon): default XAMPP user = root, password kosong. kalau MySQL kamu pakai password, ganti DB_PASS di bawah.
// import dulu database/labsi.sql lewat phpMyAdmin (database `labsi` otomatis dibuat).

define('DB_HOST', 'localhost');
define('DB_NAME', 'labsi');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

/* mode debug: false = galat teknis cuma masuk log, user lihat pesan ramah (pakai ini buat demo). true = pesan galat asli ditampilkan, hanya buat debugging di komputer sendiri */
define('APP_DEBUG', false);
ini_set('display_errors', APP_DEBUG ? '1' : '0');
ini_set('log_errors', '1');

// fungsi bantu bareng (session, flash, CSRF, penanganan galat)
require_once __DIR__ . '/../includes/helpers.php';

// tanggal mulai semester, dipakai buat hitung lagi minggu ke berapa (liat minggu_semester_ini() di bawah)
define('TANGGAL_MULAI_SEMESTER', '2026-09-07');

$dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $exception) {
    // detail error (host, user, dll) cuma masuk log, TIDAK ditampilkan ke layar
    error_log('[LabSI] Koneksi database gagal: ' . $exception->getMessage());
    tampilkan_halaman_galat(
        'Koneksi Database Gagal',
        'Aplikasi tidak bisa terhubung ke database. Pastikan MySQL di XAMPP sudah dijalankan dan database "labsi" sudah diimpor.'
    );
    exit;
}

/* bikin id baru berformat kode (misal MK09, JP05, PU12) buat tabel yg primary key-nya VARCHAR. caranya hitung jumlah baris, coba prefix + nomor berikutnya, kalau udah kepake naikin terus sampai ketemu yg kosong */
function buat_id_baru(PDO $pdo, string $tabel, string $prefix, int $panjang_digit = 3, string $kolom_id = 'id'): string
{
    $jumlah = (int)$pdo->query("SELECT COUNT(*) FROM `$tabel`")->fetchColumn();
    do {
        $jumlah++;
        $id_baru = $prefix . str_pad((string)$jumlah, $panjang_digit, '0', STR_PAD_LEFT);
        $cek = $pdo->prepare("SELECT 1 FROM `$tabel` WHERE `$kolom_id` = :id");
        $cek->execute(['id' => $id_baru]);
    } while ($cek->fetch());
    return $id_baru;
}

/* samakan matkul yang diikuti mahasiswa dengan tingkat kelasnya (3KA32 -> tingkat 3): enrollment di tingkat lain dihapus, matkul tingkat ini yang belum ada ditambahkan. dipanggil admin pas tambah akun / pindah kelas. harus dipanggil di dalam try/catch pemanggilnya */
function sinkron_enrollment(PDO $pdo, string $npm, ?string $kelas): void
{
    $tingkat = deteksi_tingkat($kelas);

    $stmt = $pdo->prepare('DELETE e FROM enrollments e
        JOIN mata_kuliah mk ON mk.id = e.mata_kuliah_id
        WHERE e.user_id = :npm AND mk.tingkat <> :tingkat');
    $stmt->execute(['npm' => $npm, 'tingkat' => $tingkat]);

    if ($tingkat > 0) {
        $stmt = $pdo->prepare('SELECT id FROM mata_kuliah
            WHERE tingkat = :tingkat
              AND id NOT IN (SELECT mata_kuliah_id FROM enrollments WHERE user_id = :npm)');
        $stmt->execute(['tingkat' => $tingkat, 'npm' => $npm]);
        $belum = $stmt->fetchAll(PDO::FETCH_COLUMN);

        $tambah = $pdo->prepare('INSERT INTO enrollments (id, user_id, mata_kuliah_id) VALUES (:id, :user_id, :mk)');
        foreach ($belum as $mk_id) {
            $tambah->execute(['id' => buat_id_baru($pdo, 'enrollments', 'EN'), 'user_id' => $npm, 'mk' => $mk_id]);
        }
    }
}

// deteksi tingkat dari nama kelas, misal "3KA32" -> 3 (digit pertama) 
function deteksi_tingkat(?string $kelas): int
{
    if ($kelas !== null && $kelas !== '' && ctype_digit($kelas[0])) {
        return (int)$kelas[0];
    }
    return 0;
}

// hitung sekarang minggu ke berapa di semester, berdasarkan TANGGAL_MULAI_SEMESTER (minggu 1 mulai di tanggal itu). minimal 1 
function minggu_semester_ini(): int
{
    $mulai = new DateTime(TANGGAL_MULAI_SEMESTER);
    $sekarang = new DateTime('today');
    $selisih_hari = (int)$mulai->diff($sekarang)->format('%r%a');
    $minggu = intdiv($selisih_hari, 7) + 1;
    return max(1, $minggu);
}

/* lama 1 materi berjalan: tingkat 1 = 4 minggu, tingkat 2 & 3 = 3 minggu. semua yg butuh rentang minggu ambil dari sini, jadi kalau aturan berubah cukup ubah di sini */
function minggu_per_materi(int $tingkat): int
{
    return $tingkat === 1 ? 4 : 3;
}

/* rentang minggu sebuah materi dari tingkat & urutannya. contoh tingkat 3 urutan 2 -> [4, 6], tingkat 1 urutan 2 -> [5, 8]
   return: [minggu_awal, minggu_akhir] */
function rentang_minggu_materi(int $tingkat, int $urutan): array
{
    $panjang = minggu_per_materi($tingkat);
    $awal = ($urutan - 1) * $panjang + 1;
    return [$awal, $awal + $panjang - 1];
}

// cari matkul yg lagi aktif di suatu tingkat pada minggu tertentu. return null kalau minggunya udah lewat semua urutan yg ada 
function materi_aktif(PDO $pdo, int $tingkat, int $minggu_ke): ?array
{
    $blok_ke = (int)ceil($minggu_ke / minggu_per_materi($tingkat));
    $stmt = $pdo->prepare('SELECT * FROM mata_kuliah WHERE tingkat = :tingkat AND urutan = :urutan LIMIT 1');
    $stmt->execute(['tingkat' => $tingkat, 'urutan' => $blok_ke]);
    $matkul = $stmt->fetch();
    return $matkul ?: null;
}

/* nilai Laporan Pendahuluan (LP) minggu 1 diambil OTOMATIS dari Latihan Soal mahasiswa (latihan soal menggantikan tes pendahuluan).
   sumbernya hasil latihan terakhir di tabel hasil_latihan, skornya dikonversi ke skala 0-100. return null kalau belum pernah ngerjain */
function nilai_lp_otomatis(PDO $pdo, string $npm, string $mata_kuliah_id): ?int
{
    $stmt = $pdo->prepare('SELECT skor, total_soal FROM hasil_latihan
        WHERE user_id = :npm AND mata_kuliah_id = :mk
        ORDER BY tanggal DESC, id DESC
        LIMIT 1');
    $stmt->execute(['npm' => $npm, 'mk' => $mata_kuliah_id]);
    $hasil = $stmt->fetch();

    if (!$hasil || (int)$hasil['total_soal'] <= 0) {
        return null;
    }
    return (int)round((int)$hasil['skor'] / (int)$hasil['total_soal'] * 100);
}

/* komponen mana yang nilainya otomatis (tidak diinput aslab): cuma LP di minggu 1 */
function komponen_otomatis(int $minggu, string $jenis): bool
{
    return $minggu === 1 && $jenis === 'lp';
}

// rata-rata minimal segini biar statusnya lulus 
define('BATAS_LULUS', 70);

/* pola penilaian per minggu dalam satu materi (lp = laporan pendahuluan, la = laporan akhir).
   LP minggu 1 otomatis dari Latihan Soal (liat nilai_lp_otomatis), sisanya diinput aslab.
   tingkat 2 & 3: minggu 1 = LP (otomatis) + LA | minggu 2 = LP + LA | minggu 3 = LP + LA + ujian
   tingkat 1 (4 minggu): minggu 1-3 = LP + LA, minggu 4 = LP + LA + ujian. mau ubah aturan? ubah array di bawah */
function pola_nilai_mingguan(int $tingkat): array
{
    if ($tingkat === 1) {
        return [
            1 => ['lp', 'la'],
            2 => ['lp', 'la'],
            3 => ['lp', 'la'],
            4 => ['lp', 'la', 'ujian'],
        ];
    }
    return [
        1 => ['lp', 'la'],
        2 => ['lp', 'la'],
        3 => ['lp', 'la', 'ujian'],
    ];
}

// status lulus dari rata-rata: >= BATAS_LULUS = lulus. return null kalau belum ada nilai sama sekali 
function status_kelulusan(?int $rata): ?array
{
    if ($rata === null) {
        return null;
    }
    $lulus = $rata >= BATAS_LULUS;
    return ['lulus' => $lulus, 'label' => $lulus ? 'Lulus' : 'Tidak Lulus'];
}

/* ambil semua nilai mahasiswa per materi di tingkatnya + rata-ratanya. yg dihitung cuma nilai yg udah masuk (yg kosong tampil "-", bukan 0):
   - rata-rata per materi = jumlah nilai yg masuk / banyaknya nilai itu
   - rata-rata keseluruhan = rata-rata dari rata-rata per materi yg udah punya nilai (pake angka yg udah dibulatin biar bisa dicek manual)
   return:
   'materi'     = list per materi (matkul, rentang, baris per minggu, rata, jumlah_nilai)
   'rata_semua' = rata-rata keseluruhan (int|null)
   'status'     = hasil status_kelulusan() */
function ambil_detail_nilai(PDO $pdo, string $npm, int $tingkat): array
{
    $pola = pola_nilai_mingguan($tingkat);

    $stmt = $pdo->prepare('SELECT * FROM mata_kuliah WHERE tingkat = :tingkat ORDER BY urutan');
    $stmt->execute(['tingkat' => $tingkat]);
    $daftar_matkul = $stmt->fetchAll();

    /* nilai input aslab -> $tersimpan[id_matkul][minggu][jenis] = nilai */
    $stmt = $pdo->prepare('SELECT mata_kuliah_id, minggu_materi, jenis, nilai
        FROM nilai_pertemuan WHERE user_id = :npm');
    $stmt->execute(['npm' => $npm]);
    $tersimpan = [];
    foreach ($stmt->fetchAll() as $baris_nilai) {
        $tersimpan[$baris_nilai['mata_kuliah_id']][(int)$baris_nilai['minggu_materi']][$baris_nilai['jenis']] = (int)$baris_nilai['nilai'];
    }

    $hasil_materi = [];
    $rata_tiap_materi = [];

    foreach ($daftar_matkul as $matkul) {
        $lp_otomatis = nilai_lp_otomatis($pdo, $npm, $matkul['id']);
        $baris_minggu = [];
        $nilai_masuk = [];

        foreach ($pola as $minggu => $jenis_berlaku) {
            $sel = [];
            $sudah_diinput = false; /* ada nilai input aslab di minggu ini? */

            foreach (['lp', 'la', 'ujian'] as $jenis) {
                if (!in_array($jenis, $jenis_berlaku, true)) {
                    $sel[$jenis] = ['berlaku' => false, 'nilai' => null, 'otomatis' => false];
                    continue;
                }
                $otomatis = komponen_otomatis($minggu, $jenis);
                $nilai = $otomatis ? $lp_otomatis : ($tersimpan[$matkul['id']][$minggu][$jenis] ?? null);
                if ($nilai !== null) {
                    $nilai_masuk[] = $nilai;
                    if (!$otomatis) {
                        $sudah_diinput = true;
                    }
                }
                $sel[$jenis] = ['berlaku' => true, 'nilai' => $nilai, 'otomatis' => $otomatis];
            }
            $baris_minggu[] = ['minggu' => $minggu, 'sel' => $sel, 'sudah_diinput' => $sudah_diinput];
        }

        $rata_materi = count($nilai_masuk) > 0
            ? (int)round(array_sum($nilai_masuk) / count($nilai_masuk))
            : null;
        if ($rata_materi !== null) {
            $rata_tiap_materi[] = $rata_materi;
        }

        $hasil_materi[] = [
            'matkul'       => $matkul,
            'rentang'      => rentang_minggu_materi($tingkat, (int)$matkul['urutan']),
            'baris'        => $baris_minggu,
            'rata'         => $rata_materi,
            'jumlah_nilai' => count($nilai_masuk),
            'ada_latihan'  => $lp_otomatis !== null,
        ];
    }

    $rata_semua = count($rata_tiap_materi) > 0
        ? (int)round(array_sum($rata_tiap_materi) / count($rata_tiap_materi))
        : null;

    return [
        'materi'     => $hasil_materi,
        'rata_semua' => $rata_semua,
        'status'     => status_kelulusan($rata_semua),
    ];
}


/* notif buat admin: pengajuan pengulangan yg masih pending. dipakai di
   sidebar (badge angka) & topbar (lonceng + daftar singkat).
   return: ['jumlah' => total pending, 'daftar' => $batas pengajuan terbaru] */
function ambil_notif_pengulangan(PDO $pdo, int $batas = 5): array
{
    $jumlah = (int)$pdo->query("SELECT COUNT(*) FROM pengulangan WHERE status = 'Pending'")->fetchColumn();

    $batas = max(1, $batas);
    $daftar = $pdo->query("SELECT p.id, p.sesi, p.tanggal_pengajuan, mk.nama_matkul,
            u.nama AS nama_mahasiswa, u.npm
        FROM pengulangan p
        JOIN mata_kuliah mk ON mk.id = p.mata_kuliah_id
        JOIN users u ON u.npm = p.user_id
        WHERE p.status = 'Pending'
        ORDER BY p.tanggal_pengajuan DESC, p.id DESC
        LIMIT $batas")->fetchAll();

    return ['jumlah' => $jumlah, 'daftar' => $daftar];
}

/* notif buat mahasiswa: pengajuan pengulangan miliknya yg statusnya baru diubah admin (disetujui/ditolak/selesai) & belum dia liat (dibaca_mahasiswa = 0, liat tandai_dibaca_pengulangan_mahasiswa()).dipakai di sidebar & topbar, sama kayak punya admin.
return: ['jumlah' => total belum dilihat, 'daftar' => $batas terbaru] */
function ambil_notif_pengulangan_mahasiswa(PDO $pdo, string $npm, int $batas = 5): array
{
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM pengulangan
        WHERE user_id = :npm AND status <> 'Pending' AND dibaca_mahasiswa = 0");
    $stmt->execute(['npm' => $npm]);
    $jumlah = (int)$stmt->fetchColumn();

    $batas = max(1, $batas);
    $stmt = $pdo->prepare("SELECT p.id, p.status, p.sesi, mk.nama_matkul
        FROM pengulangan p
        JOIN mata_kuliah mk ON mk.id = p.mata_kuliah_id
        WHERE p.user_id = :npm AND p.status <> 'Pending' AND p.dibaca_mahasiswa = 0
        ORDER BY p.id DESC
        LIMIT $batas");
    $stmt->execute(['npm' => $npm]);
    $daftar = $stmt->fetchAll();

    return ['jumlah' => $jumlah, 'daftar' => $daftar];
}

// tandai semua notif pengulangan satu mahasiswa jadi sudah dibaca. dipanggil di awal pengulangan.php biar lonceng bersih lagi pas dibuka 
function tandai_dibaca_pengulangan_mahasiswa(PDO $pdo, string $npm): void
{
    $stmt = $pdo->prepare("UPDATE pengulangan SET dibaca_mahasiswa = 1
        WHERE user_id = :npm AND dibaca_mahasiswa = 0");
    $stmt->execute(['npm' => $npm]);
}

/* ekspor rekap nilai satu kelas jadi CSV (bisa dibuka di excel / google sheets), langsung ke-download browser, terus exit. dipakai bareng sama admin/rekap_nilai_export.php & aslab/nilai_export.php. kolom: npm, nama, kelas, rata-rata, status, sama kayak tabel di nilai_daftar_tabel.php */
function unduh_csv_rekap_nilai(PDO $pdo, string $kelas, int $tingkat, array $daftar_mahasiswa): void
{
    $nama_file = 'rekap_nilai_' . preg_replace('/[^A-Za-z0-9_-]/', '', $kelas) . '_' . date('Ymd') . '.csv';

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $nama_file . '"');

    $output = fopen('php://output', 'w');
    /* BOM UTF-8 biar karakter tampil bener di excel */
    fwrite($output, "\xEF\xBB\xBF");
    
 /* baris "sep=," bikin Excel pake koma sebagai pemisah kolom, walaupun setting Windows-nya pake titik koma (misalnya Indonesia). tanpa baris ini, data bisa nyatu jadi satu kolom pas file dibuka.*/
    fwrite($output, "sep=,\n");
    fputcsv($output, ['NPM', 'Nama', 'Kelas', 'Rata-rata', 'Status']);

    foreach ($daftar_mahasiswa as $item_mahasiswa) {
        $ringkasan = ambil_detail_nilai($pdo, $item_mahasiswa['npm'], $tingkat);
        fputcsv($output, [
            $item_mahasiswa['npm'],
            $item_mahasiswa['nama'],
            $kelas,
            $ringkasan['rata_semua'] !== null ? $ringkasan['rata_semua'] : '-',
            $ringkasan['status'] ? $ringkasan['status']['label'] : '-',
        ]);
    }

    fclose($output);
    exit;
}

/* upload file fisik (modul / soal LP-LA) ke folder uploads/<subfolder>/,
   nama file dibikin unik (timestamp + nama asli) biar ga saling nimpa.
   dipakai aslab/materi.php & aslab/kelola_soal.php.
   $field_name         -> nama input file di form (misal 'file_modul')
   $subfolder          -> 'modul' atau 'soal_lp_la'
   $ekstensi_diizinkan -> misal ['pdf'] atau ['pdf','doc','docx','ppt','pptx','zip']
   $ukuran_maks_mb     -> batas ukuran file (MB)
   return: ['sukses' => bool, 'path' => string|null, 'pesan' => string|null]
   - sukses=true  -> kalau sukses, 'path' berisi lokasi file buat disimpan ke database
   - sukses=false -> 'pesan' = alasan gagal, buat ditampilin ke aslab */
function unggah_file_praktikum(string $field_name, string $subfolder, array $ekstensi_diizinkan, int $ukuran_maks_mb = 20): array
{
    if (!isset($_FILES[$field_name]) || $_FILES[$field_name]['error'] === UPLOAD_ERR_NO_FILE) {
        return ['sukses' => false, 'path' => null, 'pesan' => 'Belum ada file yang dipilih.'];
    }
    if ($_FILES[$field_name]['error'] !== UPLOAD_ERR_OK) {
        return ['sukses' => false, 'path' => null, 'pesan' => 'Upload gagal, coba lagi (kode error: ' . $_FILES[$field_name]['error'] . ').'];
    }

    $ukuran_maks_byte = $ukuran_maks_mb * 1024 * 1024;
    if ($_FILES[$field_name]['size'] > $ukuran_maks_byte) {
        return ['sukses' => false, 'path' => null, 'pesan' => "Ukuran file maksimal {$ukuran_maks_mb}MB."];
    }

    $nama_asli = $_FILES[$field_name]['name'];
    $ekstensi = strtolower(pathinfo($nama_asli, PATHINFO_EXTENSION));
    if (!in_array($ekstensi, $ekstensi_diizinkan, true)) {
        $daftar_ekstensi = strtoupper(implode(', ', $ekstensi_diizinkan));
        return ['sukses' => false, 'path' => null, 'pesan' => "Format file harus salah satu dari: {$daftar_ekstensi}."];
    }

    $nama_file_bersih = preg_replace('/[^A-Za-z0-9_-]/', '_', pathinfo($nama_asli, PATHINFO_FILENAME));
    $nama_unik = date('Ymd_His') . '_' . substr($nama_file_bersih, 0, 60) . '.' . $ekstensi;

    $folder_absolut = __DIR__ . '/../uploads/' . $subfolder . '/';
    if (!is_dir($folder_absolut)) {
        mkdir($folder_absolut, 0755, true);
    }

    if (!move_uploaded_file($_FILES[$field_name]['tmp_name'], $folder_absolut . $nama_unik)) {
        return ['sukses' => false, 'path' => null, 'pesan' => 'Gagal menyimpan file ke server. Coba lagi.'];
    }

    return ['sukses' => true, 'path' => 'uploads/' . $subfolder . '/' . $nama_unik, 'pesan' => null];
}

/* hapus file fisik di uploads/ sesuai path relatif di kolom file_path. dipanggil bareng pas baris modul/soal dihapus dari database, biar file
ga numpuk di server. aman dipanggil walau file udah ga ada / path NULL */
function hapus_file_praktikum(?string $path_relatif): void
{
    if (!$path_relatif) {
        return;
    }
    $file_absolut = __DIR__ . '/../' . $path_relatif;
    if (is_file($file_absolut)) {
        @unlink($file_absolut);
    }
}
<?php
/* includes/helpers.php - fungsi bantu yang dipakai bareng di seluruh aplikasi:
   1. session
   2. pesan flash (notifikasi sukses / gagal setelah redirect)
   3. proteksi CSRF (token di tiap form POST, dicek otomatis di bawah)
   4. penanganan galat database (pesan ramah ke user, detail teknis ke log)
   file ini otomatis dimuat oleh config/database.php, jadi halaman cukup require config. */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* ---------- galat ---------- */

/* halaman galat sederhana buat error yang nggak tertangani (koneksi DB gagal, exception tak terduga). detail teknis TIDAK ditampilkan ke user, cuma dicatat di log PHP (error_log). */
function tampilkan_halaman_galat(string $judul, string $pesan, int $status = 500): void
{
    if (!headers_sent()) {
        http_response_code($status);
        header('Content-Type: text/html; charset=UTF-8');
    }
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">'
        . '<title>' . htmlspecialchars($judul) . ' - LabSI</title>'
        . '<style>body{font-family:Poppins,"Segoe UI",sans-serif;background:#f6f5fb;color:#374151;margin:0;display:flex;align-items:center;justify-content:center;min-height:100vh;padding:16px}'
        . '.kotak{background:#fff;border:1px solid #ede9fe;border-radius:16px;padding:32px;max-width:460px;text-align:center}'
        . 'h1{font-size:20px;color:#4c1d95;margin:0 0 8px}p{font-size:14px;color:#6b7280;margin:0 0 20px}'
        . 'a{display:inline-block;background:#6d28d9;color:#fff;text-decoration:none;font-size:14px;font-weight:600;padding:8px 20px;border-radius:8px}</style>'
        . '</head><body><div class="kotak"><h1>' . htmlspecialchars($judul) . '</h1><p>' . htmlspecialchars($pesan) . '</p>'
        . '<a href="javascript:history.back()">Kembali</a></div></body></html>';
}

/* ubah PDOException jadi pesan yang aman & ramah buat user. detail aslinya dicatat ke error_log (bukan ditampilkan).
   - kode MySQL 1062 = data duplikat (misal NPM sudah ada)
   - 1451 = data masih dipakai tabel lain (gagal dihapus)
   - 1452 = data induk (FK) tidak ditemukan */
function pesan_galat_db(PDOException $e, string $default = 'Terjadi kesalahan pada database. Silakan coba lagi.', string $pesan_duplikat = ''): string
{
    error_log('[LabSI] ' . get_class($e) . ': ' . $e->getMessage());

    $kode = (int)($e->errorInfo[1] ?? 0);
    if ($kode === 1062) {
        return $pesan_duplikat !== '' ? $pesan_duplikat : 'Data tersebut sudah ada (duplikat). Periksa kembali isian Anda.';
    }
    if ($kode === 1451) {
        return 'Data tidak bisa dihapus karena masih dipakai oleh data lain.';
    }
    if ($kode === 1452) {
        return 'Data yang dipilih tidak valid atau sudah tidak ada.';
    }
    return $default;
}

/* jaring pengaman terakhir: exception yang lolos dari try/catch di halaman tidak akan memunculkan stack trace ke user */
set_exception_handler(function (Throwable $e) {
    error_log('[LabSI] Uncaught ' . get_class($e) . ': ' . $e->getMessage() . ' di ' . $e->getFile() . ':' . $e->getLine());
    if (defined('APP_DEBUG') && APP_DEBUG) {
        tampilkan_halaman_galat('Galat (mode debug)', $e->getMessage());
    } else {
        tampilkan_halaman_galat('Terjadi Kesalahan', 'Maaf, terjadi kesalahan pada sistem. Silakan coba lagi atau hubungi admin.');
    }
});

/* ---------- pesan flash ---------- */

function flash_set(string $tipe, string $pesan): void
{
    $_SESSION['flash'] = ['tipe' => $tipe === 'sukses' ? 'sukses' : 'galat', 'pesan' => $pesan];
}

/* tampilkan (dan hapus) pesan flash. dipanggil di dalam <main> tiap halaman */
function flash_tampil(): void
{
    if (empty($_SESSION['flash'])) {
        return;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);

    $kelas = $flash['tipe'] === 'sukses'
        ? 'bg-green-50 border-green-200 text-green-700'
        : 'bg-red-50 border-red-200 text-red-600';
    echo '<div role="alert" class="mb-5 rounded-xl border px-4 py-3 text-sm ' . $kelas . '">'
        . htmlspecialchars($flash['pesan']) . '</div>';
}

/* redirect setelah aksi: simpan flash dulu, lalu pindah halaman */
function redirect_flash(string $url, string $tipe, string $pesan): void
{
    flash_set($tipe, $pesan);
    header('Location: ' . $url);
    exit;
}

/* ---------- CSRF ---------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/* taruh di dalam setiap <form method="POST">: <?= csrf_field() ?> */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token()) . '">';
}

/* semua request POST wajib bawa token yang sama dengan token di session. kalau tidak cocok (form kedaluwarsa / request palsu dari situs lain), request ditolak */
function csrf_verifikasi(): void
{
    $dikirim = $_POST['csrf_token'] ?? '';
    if (is_string($dikirim) && $dikirim !== '' && hash_equals(csrf_token(), $dikirim)) {
        return;
    }

    /* upload yang melebihi post_max_size bikin $_POST kosong total, jadi bukan salah token */
    if (empty($_POST) && empty($_FILES) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        $pesan_besar = 'Ukuran data yang dikirim melebihi batas server. Gunakan file yang lebih kecil.';
        $ref = $_SERVER['HTTP_REFERER'] ?? '';
        if ($ref !== '' && parse_url($ref, PHP_URL_HOST) === parse_url('//' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST)) {
            redirect_flash($ref, 'galat', $pesan_besar);
        }
        tampilkan_halaman_galat('Ukuran Terlalu Besar', $pesan_besar, 413);
        exit;
    }

    error_log('[LabSI] CSRF token tidak valid dari ' . ($_SERVER['REMOTE_ADDR'] ?? '-') . ' ke ' . ($_SERVER['REQUEST_URI'] ?? '-'));

    /* balik ke halaman asal kalau referer-nya masih satu host, biar user langsung lihat pesannya */
    $referer = $_SERVER['HTTP_REFERER'] ?? '';
    $host_referer = $referer !== '' ? parse_url($referer, PHP_URL_HOST) : null;
    $host_saya = parse_url('//' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST);
    if ($host_referer !== null && $host_referer === $host_saya) {
        redirect_flash($referer, 'galat', 'Formulir sudah kedaluwarsa atau tidak valid. Silakan ulangi.');
    }
    tampilkan_halaman_galat('Permintaan Ditolak', 'Formulir sudah kedaluwarsa atau tidak valid. Silakan kembali dan ulangi.', 419);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    csrf_verifikasi();
}

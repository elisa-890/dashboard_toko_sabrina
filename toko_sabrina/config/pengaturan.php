<?php
/**
 * config/pengaturan.php
 * -----------------------------------------------------------------
 * Pengaturan umum aplikasi: session, zona waktu, path python, dsb.
 * 
 * PERBAIKAN (27 Juli 2026):
 * - Tambahan: Session timeout configuration untuk keamanan
 * - Tambahan: Session validation middleware untuk mengecek timeout
 * - Tambahan: Tracking last activity time user
 * -----------------------------------------------------------------
 */

if (session_status() === PHP_SESSION_NONE) {
    // Konfigurasi session sebelum session_start()
    ini_set('session.gc_maxlifetime', '1800');        // 30 menit (dalam detik)
    ini_set('session.cookie_lifetime', '0');          // Cookie dihapus saat browser ditutup
    ini_set('session.cookie_httponly', '1');          // Cookie hanya accessible via HTTP (tidak JS)
    ini_set('session.cookie_secure', isset($_SERVER['HTTPS']) ? '1' : '0');  // HTTPS only jika available
    ini_set('session.cookie_samesite', 'Lax');        // Proteksi CSRF
    ini_set('session.use_strict_mode', '1');          // Mode strict untuk session ID
    ini_set('session.use_only_cookies', '1');         // Jangan terima session ID dari GET/POST
    
    session_start();
}

date_default_timezone_set('Asia/Jakarta');

// ===================================================================
// MIDDLEWARE VALIDASI SESSION TIMEOUT (BARU)
// ===================================================================
// Pastikan user login masih aktif, jika tidak timeout
// dipanggil di awal setiap halaman yang butuh login melalui wajib_login()
function validasi_session_timeout(): void
{
    $SESSION_TIMEOUT = 1800;  // 30 menit dalam detik (sesuai session.gc_maxlifetime)
    $GRACE_PERIOD = 60;       // 1 menit extra grace period
    
    // Jika user sudah login (ada session id_pengguna)
    if (!empty($_SESSION['id_pengguna'])) {
        $waktu_sekarang = time();
        $waktu_aktivitas_terakhir = $_SESSION['waktu_aktivitas_terakhir'] ?? null;
        
        if ($waktu_aktivitas_terakhir === null) {
            // Pertama kali login, set waktu aktivitas
            $_SESSION['waktu_aktivitas_terakhir'] = $waktu_sekarang;
        } else {
            $selisih_waktu = $waktu_sekarang - $waktu_aktivitas_terakhir;
            
            // Jika sudah melampaui timeout, logout user
            if ($selisih_waktu > ($SESSION_TIMEOUT + $GRACE_PERIOD)) {
                // Hapus semua session
                $_SESSION = [];
                
                if (ini_get('session.use_cookies')) {
                    $param = session_get_cookie_params();
                    setcookie(session_name(), '', time() - 42000,
                        $param['path'], $param['domain'],
                        $param['secure'], $param['httponly']
                    );
                }
                
                session_destroy();
                
                // Arahkan ke login dengan pesan
                $_SESSION = [];  // Reset untuk sebelum redirect
                header('Location: ../login.php?pesan=sesi_kedaluwarsa');
                exit;
            }
            
            // Update waktu aktivitas terakhir setiap kali user akses halaman
            $_SESSION['waktu_aktivitas_terakhir'] = $waktu_sekarang;
        }
    }
}

// ===================================================================
// ERROR HANDLING GLOBAL
// ===================================================================
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

if (!function_exists('permintaan_ajax')) {
    function permintaan_ajax(): bool
    {
        return str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/php/');
    }
}

if (!function_exists('tampilkan_halaman_error')) {
    function tampilkan_halaman_error(string $pesan): void
    {
        if (!headers_sent()) {
            http_response_code(500);
        }
        $ke_root = str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/halaman/') ? '../' : '';
        echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1.0">'
            . '<title>Terjadi Kesalahan — Dashboard Toko Sabrina</title>'
            . '<style>body{font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;background:#f7f5f2;'
            . 'color:#3f3a35;display:flex;min-height:100vh;align-items:center;justify-content:center;margin:0;padding:24px;}'
            . '.kotak{max-width:460px;background:#fff;border-radius:16px;padding:32px 28px;box-shadow:0 8px 24px rgba(27,67,50,0.12);text-align:center;}'
            . '.kotak h1{font-size:1.2rem;color:#b3261e;margin:0 0 10px;}'
            . '.kotak p{font-size:0.92rem;line-height:1.6;margin:0 0 18px;}'
            . '.kotak a{display:inline-block;background:#2d6a4f;color:#fff;padding:11px 20px;border-radius:10px;text-decoration:none;font-weight:600;font-size:0.9rem;margin:4px;}'
            . '.kotak a.kedua{background:#eaf3ee;color:#2d6a4f;}</style></head><body>'
            . '<div class="kotak"><h1>⚠️ Terjadi Kesalahan</h1><p>' . htmlspecialchars($pesan, ENT_QUOTES, 'UTF-8') . '</p>'
            . '<a href="' . $ke_root . 'index.php">Kembali ke Beranda</a>'
            . '<a class="kedua" href="' . $ke_root . 'cek_sistem.php">Cek Sistem</a>'
            . '</div></body></html>';
    }
}

register_shutdown_function(function () {
    $error = error_get_last();
    if ($error === null || !in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        return;
    }

    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    if (permintaan_ajax()) {
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
            http_response_code(500);
        }
        echo json_encode([
            'status' => 'gagal',
            'pesan'  => 'Terjadi kesalahan pada server. Silakan coba lagi, atau buka halaman "Cek Sistem" untuk melihat penyebabnya.',
        ]);
        return;
    }

    tampilkan_halaman_error('Terjadi kesalahan tak terduga pada server. Tim toko dapat membuka halaman "Cek Sistem" untuk melihat detail teknisnya.');
});

define('NAMA_APLIKASI', 'Dashboard Toko Sabrina');
define('BASE_PATH', dirname(__DIR__));

/**
 * Menentukan perintah Python yang dipakai server secara OTOMATIS.
 * -----------------------------------------------------------------
 * Sebelumnya PYTHON_BIN ditulis manual sebagai path Windows milik satu
 * komputer tertentu (mis. "C:\Users\NAMA_LAIN\...\python.exe"), yang
 * PASTI tidak ada di komputer lain -> setiap fitur Latih Ulang & Prediksi
 * selalu gagal ("Tidak bisa terhubung ke server") di komputer manapun
 * selain milik penulis kode aslinya.
 *
 * Fungsi ini mencoba beberapa kemungkinan perintah python yang umum
 * dipakai (baik di Windows/XAMPP maupun Linux/Mac), dan memilih yang
 * pertama benar-benar bisa dijalankan. Hasilnya di-cache ke file kecil
 * (python/.python_bin_cache) supaya tidak perlu mengecek ulang di setiap
 * permintaan (lebih cepat).
 *
 * Bisa DIPAKSA memakai path tertentu dengan cara membuat file bernama
 * "python/python_bin.txt" berisi SATU BARIS path lengkap python.exe —
 * berguna kalau deteksi otomatis salah pilih di server tertentu.
 */
function deteksi_python_bin(): string
{
    static $hasil_cache = null;
    if ($hasil_cache !== null) {
        return $hasil_cache;
    }

    $path_override = BASE_PATH . '/python/python_bin.txt';
    if (is_file($path_override)) {
        $isi = trim((string)file_get_contents($path_override));
        if ($isi !== '') {
            return $hasil_cache = $isi;
        }
    }

    $path_cache = BASE_PATH . '/python/.python_bin_cache';
    if (is_file($path_cache)) {
        $isi = trim((string)file_get_contents($path_cache));
        if ($isi !== '' && str_contains((string)@shell_exec(escapeshellarg_bin($isi) . ' --version 2>&1'), 'Python')) {
            return $hasil_cache = $isi;
        }
    }

    $kandidat = stripos(PHP_OS, 'WIN') === 0
        ? ['python', 'py -3', 'python3', 'C:\\xampp\\python\\python.exe']
        : ['python3', 'python'];

    foreach ($kandidat as $cmd) {
        $tes = @shell_exec(escapeshellarg_bin($cmd) . ' --version 2>&1');
        if (is_string($tes) && stripos($tes, 'Python') !== false) {
            @file_put_contents($path_cache, $cmd);
            return $hasil_cache = $cmd;
        }
    }

    // Tidak ada yang terdeteksi -> tetap kembalikan sesuatu yang masuk akal
    // agar pesan error di cek_sistem.php & fitur Latih/Prediksi tetap jelas.
    return $hasil_cache = (stripos(PHP_OS, 'WIN') === 0 ? 'python' : 'python3');
}

/**
 * Escape aman untuk NAMA PERINTAH python (bukan argumen skrip), karena
 * bisa berupa nama polos ("python3") ATAU perintah dengan spasi/flag
 * ("py -3"). escapeshellcmd() biasa akan merusak "py -3" jadi tidak
 * jalan, jadi kita hanya bungkus dengan tanda kutip per-kata.
 */
function escapeshellarg_bin(string $perintah): string
{
    $bagian = preg_split('/\s+/', trim($perintah));
    return implode(' ', array_map('escapeshellarg', $bagian));
}

define('PYTHON_BIN', deteksi_python_bin());

// Path folder python & model
define('PATH_PYTHON', BASE_PATH . '/python');
define('PATH_MODELS', BASE_PATH . '/models');

/**
 * Pastikan pengguna sudah login DAN session masih berlaku (tidak timeout).
 * Panggil di awal setiap halaman terproteksi.
 */
function wajib_login(): void
{
    // Validasi session timeout terlebih dahulu
    validasi_session_timeout();
    
    // Setelah validasi, cek apakah user terdaftar di session
    if (empty($_SESSION['id_pengguna'])) {
        header('Location: ../login.php');
        exit;
    }
}

/**
 * Helper output aman ke HTML (mencegah XSS)
 */
function aman(string $teks): string
{
    return htmlspecialchars($teks, ENT_QUOTES, 'UTF-8');
}

// ---------------------------------------------------------------------
// Aturan satuan produk & konversi otomatis ke kilogram (kg)
// Dipakai saat menambah/mengedit produk (dropdown pilihan satuan) dan
// saat menampilkan hasil prediksi (kolom "Setara kg").
// ---------------------------------------------------------------------
const SATUAN_DIIZINKAN = ['kg', 'bungkus', 'sak'];

/**
 * Faktor konversi 1 satuan ke kilogram.
 * 1 sak = 50 kg, 1 bungkus = 1 kg, 1 kg = 1 kg.
 * Mengembalikan null jika satuan tidak dikenali (mis. data lama hasil
 * impor Excel yang satuannya di luar 3 pilihan standar, seperti "botol"
 * atau "ikat") — di kasus itu, konversi ke kg tidak bisa dipastikan
 * otomatis dan sebaiknya ditampilkan apa adanya tanpa konversi.
 */
function faktor_konversi_kg(string $satuan): ?float
{
    $peta = ['kg' => 1.0, 'bungkus' => 1.0, 'sak' => 50.0];
    return $peta[strtolower(trim($satuan))] ?? null;
}

/**
 * Membuat kode produk otomatis & unik, mis. "PAK-001" untuk kategori
 * "Pakan Ayam". Dipakai saat menambah produk baru (manual maupun lewat
 * impor Excel) jika pengguna tidak mengisi kode sendiri.
 */
function hasilkan_kode_produk(PDO $koneksi, string $kategori): string
{
    $prefiks = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $kategori) ?: 'PRD', 0, 3));
    if ($prefiks === '') {
        $prefiks = 'PRD';
    }
    $nomor = 1;
    do {
        $kode_coba = $prefiks . '-' . str_pad((string)$nomor, 3, '0', STR_PAD_LEFT);
        $cek = $koneksi->prepare('SELECT 1 FROM produk WHERE kode_produk = :k');
        $cek->execute(['k' => $kode_coba]);
        $nomor++;
    } while ($cek->fetch());
    return $kode_coba;
}

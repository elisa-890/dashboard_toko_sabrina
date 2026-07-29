<?php
/**
 * php/ambil_hasil.php
 * -----------------------------------------------------------------
 * Dipanggil lewat AJAX (fetch) dari halaman/hasil_prediksi.php.
 * Menjalankan python/prediksi.py dan mengembalikan hasilnya sebagai JSON.
 * -----------------------------------------------------------------
 */

require_once __DIR__ . '/../config/pengaturan.php';
wajib_login();

// Catatan: display_errors SENGAJA tidak diaktifkan di sini (beda dari versi
// sebelumnya) karena endpoint ini WAJIB selalu mengembalikan JSON murni ke
// JavaScript. Kalau ada warning/notice PHP ikut tercetak ke output, hasilnya
// jadi teks campuran yang GAGAL di-parse sebagai JSON oleh browser -> muncul
// pesan "Tidak bisa terhubung ke server" padahal sebenarnya cuma warning kecil.
// Error tetap dicatat ke log server (lihat config/pengaturan.php).

header('Content-Type: application/json; charset=utf-8');

// Ambil parameter
$id_produk   = $_REQUEST['id_produk'] ?? 'semua';
$jumlah_hari = filter_var($_REQUEST['jumlah_hari'] ?? 7, FILTER_VALIDATE_INT);

// Validasi jumlah hari
if ($jumlah_hari === false || $jumlah_hari < 1 || $jumlah_hari > 60) {
    echo json_encode(['status' => 'gagal', 'pesan' => 'Jumlah hari harus antara 1 dan 60.']);
    exit;
}

// Validasi id_produk
if ($id_produk !== 'semua' && !ctype_digit((string)$id_produk)) {
    echo json_encode(['status' => 'gagal', 'pesan' => 'ID produk tidak valid.']);
    exit;
}

// Susun perintah Python
$python_bin   = escapeshellarg_bin(PYTHON_BIN);
$script_py    = escapeshellarg(PATH_PYTHON . '/prediksi.py');
$id_arg       = escapeshellarg((string)$id_produk);
$hari_arg     = escapeshellarg((string)$jumlah_hari);

$perintah = $python_bin . ' ' . $script_py . ' ' . $id_arg . ' ' . $hari_arg . ' 2>&1';

// Jalankan Python
$keluaran = shell_exec($perintah);

if ($keluaran === null) {
    echo json_encode([
        'status' => 'gagal',
        'pesan'  => 'Gagal menjalankan proses Python. Periksa apakah shell_exec diizinkan di server.',
        'perintah' => $perintah
    ]);
    exit;
}

// Ambil baris terakhir output Python
$baris_baris    = array_filter(array_map('trim', explode("\n", trim($keluaran))));
$baris_terakhir = end($baris_baris);

// Decode JSON
$hasil_decode = json_decode($baris_terakhir, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    // Jika gagal decode, kirim output mentah Python untuk debug
    echo json_encode([
        'status'   => 'gagal',
        'pesan'    => 'Output Python bukan JSON valid.',
        'detail'   => $keluaran,
        'perintah' => $perintah
    ]);
    exit;
}

// Jika sukses, kirim hasil JSON
echo json_encode($hasil_decode);

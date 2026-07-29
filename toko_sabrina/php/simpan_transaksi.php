<?php
require_once __DIR__ . '/../config/pengaturan.php';
require_once __DIR__ . '/../config/koneksi_db.php';
wajib_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php?hal=input_transaksi');
    exit;
}

function kembali_dengan_error(string $pesan): void
{
    $_SESSION['pesan_transaksi_error'] = $pesan;
    header('Location: ../index.php?hal=input_transaksi');
    exit;
}

$id_produk         = filter_input(INPUT_POST, 'id_produk', FILTER_VALIDATE_INT);
$jumlah            = filter_input(INPUT_POST, 'jumlah', FILTER_VALIDATE_FLOAT);
$satuan_transaksi  = strtolower(trim($_POST['satuan_transaksi'] ?? ''));
$tanggal_transaksi = $_POST['tanggal_transaksi'] ?? '';
$harga_satuan      = filter_input(INPUT_POST, 'harga_satuan', FILTER_VALIDATE_FLOAT) ?: 0;
$catatan           = trim($_POST['catatan'] ?? '');

if (!$id_produk || !$jumlah || $jumlah <= 0 || $tanggal_transaksi === '') {
    kembali_dengan_error('Mohon lengkapi semua data wajib dengan benar.');
}

if (!in_array($satuan_transaksi, SATUAN_DIIZINKAN, true)) {
    kembali_dengan_error('Satuan tidak valid. Pilih salah satu: ' . implode(', ', SATUAN_DIIZINKAN) . '.');
}

$tanggal_valid = DateTime::createFromFormat('Y-m-d', $tanggal_transaksi);
if (!$tanggal_valid) {
    kembali_dengan_error('Format tanggal tidak valid.');
}

$cek_produk = $koneksi->prepare('SELECT id_produk FROM produk WHERE id_produk = :id');
$cek_produk->execute(['id' => $id_produk]);
if (!$cek_produk->fetch()) {
    kembali_dengan_error('Produk tidak ditemukan.');
}

$total_penjualan = $jumlah * $harga_satuan;
$jumlah_kg       = $jumlah * (faktor_konversi_kg($satuan_transaksi) ?? 1.0);

$pernyataan = $koneksi->prepare(
    'INSERT INTO transaksi
        (id_produk, tanggal_transaksi, jumlah, satuan_transaksi, jumlah_kg, harga_satuan, total_penjualan, catatan, id_pengguna)
     VALUES
        (:id_produk, :tanggal, :jumlah, :satuan_transaksi, :jumlah_kg, :harga_satuan, :total_penjualan, :catatan, :id_pengguna)'
);

try {
    $pernyataan->execute([
        'id_produk'        => $id_produk,
        'tanggal'          => $tanggal_transaksi,
        'jumlah'           => $jumlah,
        'satuan_transaksi' => $satuan_transaksi,
        'jumlah_kg'        => $jumlah_kg,
        'harga_satuan'     => $harga_satuan,
        'total_penjualan'  => $total_penjualan,
        'catatan'          => $catatan !== '' ? $catatan : null,
        'id_pengguna'      => $_SESSION['id_pengguna'],
    ]);
} catch (PDOException $e) {
    kembali_dengan_error('Gagal menyimpan transaksi. Coba lagi.');
}

$_SESSION['pesan_transaksi_sukses'] = 'Transaksi berhasil disimpan (' . number_format($jumlah, 2) . ' ' . $satuan_transaksi . ').';
header('Location: ../index.php?hal=input_transaksi');
exit;

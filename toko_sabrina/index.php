<?php
require_once __DIR__ . '/config/pengaturan.php';
wajib_login();

// Router halaman sederhana lewat parameter ?hal=
$halaman_diizinkan = [
    'beranda'         => 'halaman/beranda.php',
    'input_transaksi' => 'halaman/input_transaksi.php',
    'kelola_produk'   => 'halaman/kelola_produk.php',
    'impor_data'      => 'halaman/impor_data.php',
    'kelola_data'     => 'halaman/kelola_data.php',
    'riwayat'         => 'halaman/riwayat.php',
    'laporan'         => 'halaman/laporan.php',
    'edit_transaksi'  => 'halaman/edit_transaksi.php',
    'hasil_prediksi'  => 'halaman/hasil_prediksi.php',
    'latih_ulang'     => 'halaman/latih_ulang.php',
];

$hal_diminta = $_GET['hal'] ?? 'beranda';
if (!array_key_exists($hal_diminta, $halaman_diizinkan)) {
    $hal_diminta = 'beranda';
}
$berkas_halaman = $halaman_diizinkan[$hal_diminta];

// Muat konten halaman dengan aman: kalau ada error di satu halaman,
// tampilkan pesan yang rapi tanpa merusak seluruh tampilan (header,
// menu navigasi, dsb tetap tampil normal).
ob_start();
try {
    require __DIR__ . '/' . $berkas_halaman;
    $konten_halaman = ob_get_clean();
} catch (Throwable $e) {
    ob_end_clean();
    error_log('[Dashboard Toko Sabrina] ' . $e->getMessage());
    $konten_halaman = '<div class="pesan pesan-error">⚠️ Terjadi kesalahan saat memuat halaman ini. '
        . '<a href="cek_sistem.php" style="text-decoration:underline;color:inherit;">Cek Sistem</a> untuk melihat penyebabnya.</div>';
}

$judul_halaman = [
    'beranda'         => 'Beranda',
    'input_transaksi' => 'Input Transaksi',
    'kelola_produk'   => 'Kelola Produk',
    'impor_data'      => 'Impor Data Excel',
    'kelola_data'     => 'Kelola Data',
    'riwayat'         => 'Riwayat Transaksi',
    'laporan'         => 'Laporan',
    'edit_transaksi'  => 'Edit Transaksi',
    'hasil_prediksi'  => 'Hasil Prediksi',
    'latih_ulang'     => 'Latih Ulang Model',
][$hal_diminta];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<title><?= aman($judul_halaman) ?> — <?= aman(NAMA_APLIKASI) ?></title>
<link rel="manifest" href="assets/manifest.json">
<meta name="theme-color" content="#10203f">
<link rel="icon" type="image/png" href="assets/icons/icon-192.png">
<link rel="apple-touch-icon" href="assets/icons/icon-192.png">
<link rel="stylesheet" href="assets/css/style.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
</head>
<body>

<?php
$item_menu = [
    ['kunci' => 'beranda',         'url' => 'beranda',         'ikon' => '🏠', 'label' => 'Beranda'],
    ['kunci' => 'input_transaksi', 'url' => 'input_transaksi', 'ikon' => '➕', 'label' => 'Input Transaksi'],
    ['kunci' => 'kelola_produk',   'url' => 'kelola_produk',   'ikon' => '📦', 'label' => 'Kelola Produk'],
    ['kunci' => 'impor_data',      'url' => 'impor_data',      'ikon' => '📥', 'label' => 'Impor Data'],
    ['kunci' => 'riwayat',         'url' => 'riwayat',         'ikon' => '📋', 'label' => 'Riwayat'],
    ['kunci' => 'laporan',         'url' => 'laporan',         'ikon' => '📊', 'label' => 'Laporan'],
    ['kunci' => 'hasil_prediksi',  'url' => 'hasil_prediksi',  'ikon' => '🔮', 'label' => 'Prediksi'],
    ['kunci' => 'latih_ulang',     'url' => 'latih_ulang',     'ikon' => '🧠', 'label' => 'Latih Model'],
];
$item_menu_bawah = ['beranda', 'input_transaksi', 'impor_data', 'riwayat', 'laporan', 'hasil_prediksi', 'latih_ulang'];
?>

<div class="app-shell">

    <aside class="sidebar" id="sidebarAplikasi">
        <div class="sidebar-brand">
            <img src="assets/icons/icon-192.png" alt="Logo Toko Sabrina" class="lingkaran-logo lingkaran-logo-kecil">
            <div>
                <p class="sidebar-brand-nama">Toko Sabrina</p>
                <p class="sidebar-brand-sub">Dashboard Penjualan</p>
            </div>
        </div>

        <nav class="sidebar-menu">
            <?php foreach ($item_menu as $m): ?>
                <a href="?hal=<?= $m['url'] ?>" class="sidebar-link <?= $hal_diminta === $m['kunci'] ? 'aktif' : '' ?>">
                    <span class="sidebar-link-ikon"><?= $m['ikon'] ?></span>
                    <span><?= $m['label'] ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="sidebar-footer">
            <a href="php/logout.php" class="sidebar-link sidebar-link-keluar">
                <span class="sidebar-link-ikon">⏻</span><span>Keluar</span>
            </a>
        </div>
    </aside>

    <div class="app-utama">
        <header class="header-atas">
            <button type="button" class="tombol-hamburger" id="tombolHamburger" aria-label="Buka menu">☰</button>
            <div class="header-judul">
                <h1 class="judul-app"><?= aman($judul_halaman) ?></h1>
                <p class="subjudul-app">Toko Pakan Ternak Sabrina</p>
            </div>
            <div class="header-kanan">
                <span class="nama-pengguna-aktif"><?= aman($_SESSION['nama_lengkap']) ?></span>
                <a href="php/logout.php" class="tombol-keluar" title="Keluar">⏻</a>
            </div>
        </header>

        <main class="konten-utama">
            <?= $konten_halaman ?>
        </main>

        <footer class="footer-app">
            <p>&copy; <?= date('Y') ?> Toko Pakan Ternak Sabrina — Desa Nagasaribu V, Kec. Lintongnihuta, Kab. Humbang Hasundutan</p>
        </footer>
    </div>
</div>

<nav class="navigasi-bawah">
    <?php foreach ($item_menu as $m): if (!in_array($m['kunci'], $item_menu_bawah, true)) continue; ?>
        <a href="?hal=<?= $m['url'] ?>" class="item-nav <?= $hal_diminta === $m['kunci'] ? 'aktif' : '' ?>">
            <span class="ikon-nav"><?= $m['ikon'] ?></span><span><?= $m['label'] === 'Input Transaksi' ? 'Input' : ($m['label'] === 'Impor Data' ? 'Impor' : ($m['label'] === 'Latih Model' ? 'Latih' : $m['label'])) ?></span>
        </a>
    <?php endforeach; ?>
</nav>

<div class="overlay-sidebar" id="overlaySidebar"></div>

<script src="assets/js/script.js"></script>
<script>
(function () {
    const sidebar = document.getElementById('sidebarAplikasi');
    const overlay = document.getElementById('overlaySidebar');
    const tombol = document.getElementById('tombolHamburger');
    if (!sidebar || !overlay || !tombol) return;
    const buka = () => { sidebar.classList.add('terbuka'); overlay.classList.add('terlihat'); };
    const tutup = () => { sidebar.classList.remove('terbuka'); overlay.classList.remove('terlihat'); };
    tombol.addEventListener('click', () => sidebar.classList.contains('terbuka') ? tutup() : buka());
    overlay.addEventListener('click', tutup);
})();
</script>
</body>
</html>

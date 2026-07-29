<?php
ob_start();
require_once __DIR__ . '/../config/pengaturan.php';
require_once __DIR__ . '/../config/koneksi_db.php';

wajib_login();

$format = strtolower($_GET['format'] ?? 'pdf');
$produk_filter = filter_input(INPUT_GET, 'produk', FILTER_VALIDATE_INT) ?: null;
$dari_filter = $_GET['dari'] ?? '';
$sampai_filter = $_GET['sampai'] ?? '';

$klausa = [];
$params = [];
if ($produk_filter) {
    $klausa[] = 't.id_produk = :id_produk';
    $params['id_produk'] = $produk_filter;
}
if ($dari_filter) {
    $klausa[] = 't.tanggal_transaksi >= :dari';
    $params['dari'] = $dari_filter;
}
if ($sampai_filter) {
    $klausa[] = 't.tanggal_transaksi <= :sampai';
    $params['sampai'] = $sampai_filter;
}
$where_sql = $klausa ? ('WHERE ' . implode(' AND ', $klausa)) : '';

$ringkasan_stmt = $koneksi->prepare(
    "SELECT COUNT(*) AS jumlah_transaksi,
            COALESCE(SUM(t.total_penjualan), 0) AS omzet,
            COALESCE(SUM(t.jumlah_kg), 0) AS total_qty
     FROM transaksi t
     JOIN produk p ON p.id_produk = t.id_produk
     $where_sql"
);
$ringkasan_stmt->execute($params);
$ringkasan = $ringkasan_stmt->fetch();

$produk_klausa = ['p.aktif = 1'];
if ($produk_filter) {
    $produk_klausa[] = 'p.id_produk = :id_produk';
}
if ($dari_filter) {
    $produk_klausa[] = 't.tanggal_transaksi >= :dari';
}
if ($sampai_filter) {
    $produk_klausa[] = 't.tanggal_transaksi <= :sampai';
}
$produk_where_sql = 'WHERE ' . implode(' AND ', $produk_klausa);

$produk_stmt = $koneksi->prepare(
    "SELECT p.kode_produk, p.nama_produk, p.satuan,
            COUNT(t.id_transaksi) AS jumlah_transaksi,
            COALESCE(SUM(t.jumlah_kg), 0) AS total_jumlah,
            COALESCE(SUM(t.total_penjualan), 0) AS omzet
     FROM produk p
     LEFT JOIN transaksi t ON t.id_produk = p.id_produk
     $produk_where_sql
     GROUP BY p.id_produk
     ORDER BY omzet DESC, total_jumlah DESC, p.nama_produk ASC"
);
$produk_stmt->execute($params);
$daftar_laporan_produk = $produk_stmt->fetchAll();

function escape_pdf_text(string $text): string
{
    $text = str_replace('\\', '\\\\', $text);
    $text = str_replace('(', '\\(', $text);
    $text = str_replace(')', '\\)', $text);
    $text = str_replace("\r", '', $text);
    return $text;
}

function konversi_ke_latin1(string $text): string
{
    if (function_exists('iconv')) {
        $hasil = @iconv('UTF-8', 'windows-1252//TRANSLIT', $text);
        if ($hasil !== false) {
            return $hasil;
        }
    }

    if (function_exists('mb_convert_encoding')) {
        $hasil = @mb_convert_encoding($text, 'Windows-1252', 'UTF-8');
        if ($hasil !== false) {
            return $hasil;
        }
    }

    return $text;
}

function logo_data_uri(): string
{
    $logo_path = __DIR__ . '/../assets/icons/icon-192.png';
    if (!is_readable($logo_path)) {
        return '';
    }

    $data = @file_get_contents($logo_path);
    if ($data === false) {
        return '';
    }

    return 'data:image/png;base64,' . base64_encode($data);
}

function buat_pdf_laporan(array $baris, string $logo_path = ''): string
{
    $baris_per_halaman = 36;
    $halaman = [];
    $buffer = [];

    foreach ($baris as $baris_teks) {
        $buffer[] = $baris_teks;
        if (count($buffer) >= $baris_per_halaman) {
            $halaman[] = $buffer;
            $buffer = [];
        }
    }

    if (!empty($buffer)) {
        $halaman[] = $buffer;
    }

    if (empty($halaman)) {
        $halaman[] = ['Laporan kosong.'];
    }

    $objects = [];
    $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
    $objects[2] = '<< /Type /Pages /Count ' . count($halaman) . ' /Kids [';
    $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>';
    $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Courier >>';
    $objects[5] = '<< /Type /Font /Subtype /Type1 /BaseFont /Courier-Bold >>';

    $obj_counter = 5;
    $page_ids = [];
    $image_obj_id = null;

    if ($logo_path && is_readable($logo_path) && function_exists('imagecreatefrompng')) {
        $image = @imagecreatefrompng($logo_path);
        if ($image !== false) {
            $img_w = imagesx($image);
            $img_h = imagesy($image);
            $raw = '';
            for ($y = 0; $y < $img_h; $y++) {
                for ($x = 0; $x < $img_w; $x++) {
                    $rgb = imagecolorat($image, $x, $y);
                    $raw .= chr(($rgb >> 16) & 0xFF) . chr(($rgb >> 8) & 0xFF) . chr($rgb & 0xFF);
                }
            }
            imagedestroy($image);
            $compressed = gzcompress($raw);
            $image_obj_id = ++$obj_counter;
            $objects[$image_obj_id] = '<< /Type /XObject /Subtype /Image /Width ' . $img_w . ' /Height ' . $img_h . ' /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /FlateDecode /Length ' . strlen($compressed) . ' >>' . "\nstream\n" . $compressed . "\nendstream";
        }
    }

    foreach ($halaman as $index => $baris_halaman) {
        $page_obj_id = ++$obj_counter;
        $content_obj_id = ++$obj_counter;
        $page_ids[] = $page_obj_id;

        $isi_stream = "BT\n";
        if ($image_obj_id !== null) {
            $isi_stream .= "q\n88 0 0 88 72 688 cm\n/Im1 Do\nQ\n";
            $isi_stream .= "/F3 18 Tf\n72 660 Td\n24 TL\n";
        } else {
            $isi_stream .= "/F3 18 Tf\n72 760 Td\n24 TL\n";
        }

        foreach ($baris_halaman as $baris_teks) {
            $teks = trim((string)$baris_teks);
            if ($teks === '') {
                $isi_stream .= "T*\n";
                continue;
            }

            if (str_starts_with($teks, 'Laporan Penjualan')) {
                $isi_stream .= "/F3 18 Tf\n";
            } elseif (str_starts_with($teks, 'Periode:') || str_starts_with($teks, 'Dicetak pada:')) {
                $isi_stream .= "/F4 10 Tf\n";
            } elseif (str_starts_with($teks, 'Total Omzet:') || str_starts_with($teks, 'Jumlah Transaksi:') || str_starts_with($teks, 'Total Terjual') || str_starts_with($teks, 'Produk Terlaris:')) {
                $isi_stream .= "/F4 11 Tf\n";
            } elseif (str_starts_with($teks, 'Produk |')) {
                $isi_stream .= "/F5 10 Tf\n";
            } elseif (str_starts_with($teks, 'Dicetak dari')) {
                $isi_stream .= "/F4 9 Tf\n";
            } else {
                $isi_stream .= "/F4 10 Tf\n";
            }

            $teks = escape_pdf_text(konversi_ke_latin1($teks));
            $isi_stream .= "($teks) Tj\nT*\n";
        }

        $footer_text = 'Halaman ' . ($index + 1) . ' dari ' . count($halaman);
        $isi_stream .= "/F4 9 Tf\n";
        $isi_stream .= "(\n) Tj\n";
        $isi_stream .= "($footer_text) Tj\n";
        $isi_stream .= "ET";

        $resources = '<< /Font << /F3 3 0 R /F4 4 0 R /F5 5 0 R >>';
        if ($image_obj_id !== null) {
            $resources .= ' /XObject << /Im1 ' . $image_obj_id . ' 0 R >>';
        }
        $resources .= ' >>';
        $objects[$page_obj_id] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources ' . $resources . ' /Contents ' . $content_obj_id . ' 0 R >>';
        $objects[$content_obj_id] = '<< /Length ' . strlen($isi_stream) . ' >>' . "\nstream\n" . $isi_stream . "\nendstream";
    }

    $objects[2] = '<< /Type /Pages /Count ' . count($halaman) . ' /Kids [' . implode(' ', array_map(static fn($id) => $id . ' 0 R', $page_ids)) . '] >>';

    $pdf = "%PDF-1.4\n";
    $offsets = [];
    $offset = strlen($pdf);
    $obj_ids = array_keys($objects);
    sort($obj_ids, SORT_NUMERIC);

    foreach ($obj_ids as $obj_id) {
        $offsets[$obj_id] = $offset;
        $pdf .= $obj_id . ' 0 obj' . "\n" . $objects[$obj_id] . "\nendobj\n";
        $offset = strlen($pdf);
    }

    $xref_offset = strlen($pdf);
    $pdf .= "xref\n0 " . (count($objects) + 1) . "\n";
    $pdf .= "0000000000 65535 f\n";
    foreach ($obj_ids as $obj_id) {
        $pdf .= sprintf("%010d 00000 n\n", $offsets[$obj_id]);
    }
    $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n" . $xref_offset . "\n%%EOF";

    return $pdf;
}

$judul = 'Laporan Penjualan Toko Sabrina';
$periode = ($dari_filter || $sampai_filter) ? 'Periode ' . ($dari_filter ?: '-') . ' s/d ' . ($sampai_filter ?: '-') : 'Seluruh data';

$logo_src = logo_data_uri();
$html = '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><title>' . htmlspecialchars($judul, ENT_QUOTES, 'UTF-8') . '</title><style>body{font-family:Inter,system-ui,Segoe UI,Arial,sans-serif;color:#10203f;background:#f4f6fb;padding:24px;} .laporan-kartu{background:#ffffff;border-radius:28px;box-shadow:0 26px 90px rgba(16,32,63,0.12);padding:32px;max-width:1180px;margin:auto;} .laporan-banner{display:flex;align-items:center;gap:18px;flex-wrap:wrap;border-bottom:1px solid #e4e8f1;padding-bottom:22px;margin-bottom:28px;} .laporan-logo{width:88px;height:88px;border-radius:24px;display:flex;align-items:center;justify-content:center;background:#eaf0fb;box-shadow:0 12px 30px rgba(16,32,63,0.10);} .laporan-logo img{width:58px;height:58px;object-fit:contain;} .laporan-info{min-width:260px;flex:1;} .laporan-info h1{font-size:34px;margin:0;color:#0b1526;} .laporan-info p{margin:10px 0 0;color:#667085;font-size:0.95rem;line-height:1.75;} .laporan-meta{color:#667085;font-size:0.95rem;text-align:right;min-width:220px;} .label-tag{display:inline-block;background:#faf3e3;color:#8a6a24;font-size:0.78rem;font-weight:700;padding:7px 14px;border-radius:999px;text-transform:uppercase;letter-spacing:.08em;margin-top:12px;} .ringkasan{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:18px;margin-top:10px;} .ringkasan .item{background:linear-gradient(135deg,#eaf0fb,#f7f9fd);border:1px solid #e4e8f1;border-radius:20px;padding:22px;} .ringkasan .item .label{font-size:0.82rem;color:#667085;margin-bottom:10px;text-transform:uppercase;letter-spacing:.08em;} .ringkasan .item .nilai{font-size:1.5rem;font-weight:800;color:#10203f;} .tabel-laporan{width:100%;border-collapse:collapse;margin-top:32px;background:#ffffff;border-radius:20px;overflow:hidden;box-shadow:0 18px 48px rgba(16,32,63,0.08);border:1px solid #e4e8f1;} .tabel-laporan th,.tabel-laporan td{padding:16px 18px;font-size:13px;text-align:left;border:1px solid #eceff5;} .tabel-laporan th{background:#eaf0fb;color:#10203f;font-weight:700;text-transform:uppercase;letter-spacing:.04em;} .tabel-laporan tbody tr:nth-child(even){background:#f8f9fc;} .tabel-laporan tbody tr:hover{background:#eef1f7;} .footer-meta{margin-top:28px;color:#667085;font-size:0.95rem;line-height:1.75;}</style></head><body>';
$html .= '<div class="laporan-kartu">';
$html .= '<div class="laporan-banner">';
if ($logo_src) {
    $html .= '<div class="laporan-logo"><img src="' . $logo_src . '" alt="Logo Toko Sabrina"></div>';
}
$html .= '<div class="laporan-info"><h1>' . htmlspecialchars($judul, ENT_QUOTES, 'UTF-8') . '</h1><p>' . htmlspecialchars($periode, ENT_QUOTES, 'UTF-8') . '<br>Dicetak pada: ' . date('d-m-Y H:i') . '</p><p class="label-tag">Laporan Premium</p></div>';
$html .= '<div class="laporan-meta"><strong>Dashboard Toko Sabrina</strong><br>Ringkas, elegan, siap disimpan.</div>';
$html .= '</div>';
$html .= '<div class="ringkasan">';
$html .= '<div class="item"><p class="label">Total Omzet</p><p class="nilai">Rp ' . number_format((float)$ringkasan['omzet'], 0, ',', '.') . '</p></div>';
$html .= '<div class="item"><p class="label">Jumlah Transaksi</p><p class="nilai">' . number_format((int)$ringkasan['jumlah_transaksi'], 0, ',', '.') . '</p></div>';
$html .= '<div class="item"><p class="label">Total Terjual</p><p class="nilai">' . number_format((float)$ringkasan['total_qty'], 2, ',', '.') . ' kg</p></div>';
$html .= '<div class="item"><p class="label">Produk Terlaris</p><p class="nilai">' . (!empty($daftar_laporan_produk[0]) ? htmlspecialchars($daftar_laporan_produk[0]['nama_produk'], ENT_QUOTES, 'UTF-8') : '—') . '</p></div>';
$html .= '</div>';
$html .= '<table class="tabel-laporan"><thead><tr><th>Produk</th><th>Kode</th><th>Jumlah Transaksi</th><th>Total Terjual (kg)</th><th>Omzet</th></tr></thead><tbody>';

foreach ($daftar_laporan_produk as $item) {
    $html .= '<tr><td>' . htmlspecialchars($item['nama_produk'], ENT_QUOTES, 'UTF-8') . '</td><td>' . htmlspecialchars($item['kode_produk'], ENT_QUOTES, 'UTF-8') . '</td><td>' . number_format((int)$item['jumlah_transaksi'], 0, ',', '.') . '</td><td>' . number_format((float)$item['total_jumlah'], 2, ',', '.') . ' kg</td><td>Rp ' . number_format((float)$item['omzet'], 0, ',', '.') . '</td></tr>';
}

$html .= '</tbody></table><p style="margin-top:24px;color:#667085;font-size:0.95rem;">Dicetak dari Dashboard Toko Sabrina</p></div></body></html>';

if ($format === 'doc') {
    $filename = 'laporan_penjualan.doc';
    header('Content-Type: application/msword');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    echo $html;
    exit;
}

$filename = 'laporan_penjualan.pdf';
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$baris_pdf = [];
$baris_pdf[] = 'Toko Sabrina — Laporan Premium';
$baris_pdf[] = 'Ringkasan resmi untuk arsip dan presentasi';
$baris_pdf[] = str_repeat('=', 92);
$baris_pdf[] = 'Periode: ' . $periode;
$baris_pdf[] = 'Dicetak pada: ' . date('d-m-Y H:i');
$baris_pdf[] = '';
$baris_pdf[] = 'Total Omzet: Rp ' . number_format((float)$ringkasan['omzet'], 0, ',', '.');
$baris_pdf[] = 'Jumlah Transaksi: ' . number_format((int)$ringkasan['jumlah_transaksi'], 0, ',', '.');
$baris_pdf[] = 'Total Terjual (kg): ' . number_format((float)$ringkasan['total_qty'], 2, ',', '.') . ' kg';
$baris_pdf[] = '';
$baris_pdf[] = str_repeat('-', 92);
$baris_pdf[] = str_pad('Produk', 24) . str_pad('Kode', 12) . str_pad('Trx', 8, ' ', STR_PAD_LEFT) . str_pad('Terjual (kg)', 16, ' ', STR_PAD_LEFT) . str_pad('Omzet', 24, ' ', STR_PAD_LEFT);
$baris_pdf[] = str_repeat('=', 92);

foreach ($daftar_laporan_produk as $item) {
    $produk = mb_substr($item['nama_produk'], 0, 24);
    $kode = mb_substr($item['kode_produk'], 0, 12);
    $qty = number_format((float)$item['total_jumlah'], 2, ',', '.');
    $omzet = 'Rp ' . number_format((float)$item['omzet'], 0, ',', '.');
    $baris_pdf[] = str_pad($produk, 24) . str_pad($kode, 12) . str_pad(number_format((int)$item['jumlah_transaksi'], 0, ',', '.'), 8, ' ', STR_PAD_LEFT) . str_pad($qty . ' kg', 16, ' ', STR_PAD_LEFT) . str_pad($omzet, 24, ' ', STR_PAD_LEFT);
}

$baris_pdf[] = str_repeat('=', 92);
$baris_pdf[] = '';
$baris_pdf[] = 'Dicetak dari Dashboard Toko Sabrina';

$pdf_bytes = buat_pdf_laporan($baris_pdf, __DIR__ . '/../assets/icons/icon-192.png');
if ($pdf_bytes !== '') {
    ob_end_clean();
    echo $pdf_bytes;
} else {
    ob_end_clean();
    echo $html;
}
exit;

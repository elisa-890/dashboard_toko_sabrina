<?php
session_start();
$_GET['format'] = 'pdf';
$_GET['produk'] = '';
$_GET['dari'] = '';
$_GET['sampai'] = '';
$_SESSION['id_pengguna'] = 1;
ob_start();
include 'php/unduh_laporan.php';
$data = ob_get_clean();
file_put_contents('pdf_test_output.pdf', $data);
file_put_contents('pdf_test_log.txt', 'LENGTH=' . strlen($data) . "\nHEAD=" . substr($data,0,16) . "\n");
echo 'DONE';

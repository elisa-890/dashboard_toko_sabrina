=======================================================================
DASHBOARD PREDIKSI PENJUALAN TOKO SABRINA — PANDUAN INSTALASI
Versi: SQLite (zero-config, tanpa perlu setup MySQL/phpMyAdmin)
=======================================================================

CATATAN PERBAIKAN (dibaca dulu kalau sebelumnya pernah pakai versi lama)
-----------------------------------------------------------------------
Versi ini memperbaiki beberapa bug yang menyebabkan menu Prediksi &
Latih Ulang gagal ("Tidak bisa terhubung ke server...") dan data hasil
impor Excel tersimpan kosong:

1. PYTHON_BIN dulu ditulis manual ke path Python komputer lain
   (C:\Users\simbo\...), sehingga PASTI gagal di komputer manapun
   selain itu. Sekarang perintah Python terdeteksi OTOMATIS.
2. Pembaca file .xlsx (php/PembacaXlsx.php) salah membaca sel bertipe
   "inlineStr" (dipakai template bawaan aplikasi ini) → kolom teks
   seperti nama produk, tanggal, satuan, dan catatan selalu tersimpan
   KOSONG saat impor, walau kolom angka tetap terbaca. Sudah diperbaiki
   dan diuji ulang dengan template resmi (3/3 baris contoh berhasil
   terbaca dengan benar).
3. cek_sistem.php sekarang juga memeriksa ekstensi PHP "SimpleXML"
   (dipakai pembaca Excel di atas) yang sebelumnya tidak dicek sama
   sekali walau dibutuhkan.
4. Metodologi python/latih_model.py disamakan dengan BAB IV skripsi:
   XGBoost memakai objective "reg:squarederror" (bukan "count:poisson"),
   dan model terbaik dipilih berdasarkan siapa yang unggul di MINIMAL
   2 dari 3 metrik (MAE, RMSE, MAPE) — bukan RMSE saja.

Catatan penting soal ANGKA hasil evaluasi (MAE/RMSE/MAPE): angka pada
Tabel 4.3 skripsi (MAE ±1.173 kg dst.) dihasilkan dari data MINGGUAN
gabungan seluruh toko di Google Colab, sedangkan aplikasi ini memprediksi
HARIAN per produk. Karena granularitas & skala datanya berbeda, angka
metrik TIDAK akan pernah sama persis — yang sudah disamakan adalah
metodologinya (algoritma, fungsi objektif, cara evaluasi & pemilihan
model terbaik), bukan angka mentahnya. Ini wajar dan sesuai praktik
data science: metrik evaluasi selalu bergantung pada data itu sendiri.


RINGKASAN
-----------------------------------------------------------------------
Aplikasi web (PWA) untuk toko pakan ternak: mencatat transaksi
penjualan dan memprediksi penjualan ke depan memakai model GLM Poisson
(model utama, sesuai hasil penelitian) dan XGBoost sebagai pembanding.
Database memakai SQLite — satu file portable (database.db), tidak
perlu instalasi/konfigurasi database server terpisah.


KEBUTUHAN SERVER
-----------------------------------------------------------------------
- PHP 8.0+ dengan ekstensi: pdo_sqlite, zip (keduanya biasanya sudah
  aktif secara default di XAMPP/PHP standar, tidak perlu instalasi
  tambahan)
- Python 3.9+ dengan pustaka: pandas, statsmodels, xgboost,
  scikit-learn (TIDAK perlu mysql-connector-python lagi)
- Akses shell_exec() aktif di PHP (dipakai untuk menjalankan skrip
  Python dari menu Latih & Prediksi)


LANGKAH INSTALASI (SANGAT SINGKAT)
-----------------------------------------------------------------------
1. Taruh folder dashboard_toko_sabrina ini di dalam htdocs XAMPP:
       C:\xampp\htdocs\dashboard_toko_sabrina\

2. Pasang pustaka Python (jalankan di Command Prompt/terminal):
       pip install pandas statsmodels xgboost scikit-learn
   (atau, jika di Windows memakai Python Launcher seperti sebelumnya:
       py -3.9 -m pip install pandas statsmodels xgboost scikit-learn )

3. TIDAK PERLU mengatur PYTHON_BIN secara manual lagi. Sejak versi ini,
   sistem mendeteksi OTOMATIS perintah Python yang tersedia di server
   (mencoba "python", "py -3", "python3", dst) dan menyimpan hasilnya
   supaya tidak perlu dicek ulang setiap kali. Kalau deteksi otomatis
   salah pilih (jarang terjadi), buat file baru bernama
       python/python_bin.txt
   berisi SATU BARIS path lengkap ke python.exe yang benar, misalnya:
       C:\Users\NamaAnda\AppData\Local\Programs\Python\Python312\python.exe
   Sistem akan selalu memakai isi file ini jika ada.

4. TIDAK PERLU membuat database secara manual. Cukup buka aplikasi
   lewat browser:
       http://localhost/dashboard_toko_sabrina/login.php
   Saat pertama kali diakses, file database.db akan dibuat otomatis
   beserta akun awal:
       nama pengguna : pemilik
       kata sandi    : sabrina2026

5. SELESAI. Login, lalu mulai pakai aplikasinya.

Catatan: tidak perlu menyalakan MySQL di XAMPP sama sekali untuk
aplikasi ini — cukup modul Apache saja yang aktif.


CARA MENGIMPOR DATA TRANSAKSI HISTORIS (2024–2026)
-----------------------------------------------------------------------
Buka menu "Impor" di aplikasi, lalu unggah file Excel (.xlsx). Sistem
otomatis mendeteksi salah satu dari dua format kolom berikut:

  Format 1 (template bawaan aplikasi — bisa diunduh dari menu Impor):
      nama_produk | tanggal | jumlah | satuan | harga_satuan | catatan

  Format 2 (format laporan toko, seperti sheet "Data Lengkap
  Penjualan" pada rekap penjualan pakan ternak):
      Tanggal | Jenis Pakan | Nama Produk | Harga Satuan (Rp) |
      Jumlah Terjual (contoh isi: "15 sak") | Total Penjualan (Rp)

Produk yang belum terdaftar akan OTOMATIS DIBUAT saat impor (memakai
kolom "Jenis Pakan" sebagai kategori, dan satuan yang terbaca dari
kolom "Jumlah Terjual", misalnya "sak" pada "15 sak"). Jadi untuk
dataset besar berisi puluhan produk, Anda tidak perlu mendaftarkan
produk satu-satu terlebih dahulu.

Data yang sama (kombinasi produk + tanggal + jumlah persis sama) tidak
akan tersimpan dobel walau file yang sama diunggah berulang kali saat
menguji coba.

Setelah impor selesai, cek/atur produk lewat menu "Kelola Produk"
(bisa diakses lewat tautan di halaman Impor atau Input Transaksi).


MEMBERSIHKAN DATA UJI COBA
-----------------------------------------------------------------------
Buka menu Impor → tautan "Kelola / hapus data hasil uji coba". Di sana
tersedia:
  - Hapus data dari satu sesi impor tertentu saja
  - Hapus SEMUA data transaksi + hasil prediksi + riwayat evaluasi
    model sekaligus (perlu mengetik teks konfirmasi "HAPUS SEMUA DATA")

Alternatif tercepat khusus untuk SQLite: karena seluruh database
adalah satu file (database.db), Anda juga bisa langsung MENGHAPUS
FILE database.db itu dari folder aplikasi kapan saja — database baru
yang kosong (lengkap dengan akun login) akan otomatis dibuat lagi saat
aplikasi dibuka ulang lewat browser.


ALUR PEMAKAIAN
-----------------------------------------------------------------------
1. Login dengan akun pemilik.
2. Impor data historis lewat menu "Impor" (atau input manual satu per
   satu lewat menu "Input" untuk transaksi harian ke depan).
3. Cek/atur data produk lewat menu "Kelola Produk" jika perlu — setiap
   produk punya KODE PRODUK unik (dibuat otomatis, bisa diedit manual)
   dan SATUAN yang dibatasi ke 3 pilihan baku: kg, Bungkus, Sak.
4. Setelah data historis cukup (2+ tahun sangat ideal untuk menangkap
   pola musiman), buka menu "Latih" dan klik "Mulai Latih Ulang" untuk
   melatih GLM Poisson & XGBoost, sistem otomatis memilih yang terbaik.
5. Buka menu "Prediksi" untuk melihat perkiraan penjualan ke depan,
   per produk atau semua produk sekaligus — hasilnya otomatis
   dikonversi ke KG (1 sak = 50 kg, 1 bungkus = 1 kg) di kolom
   "Setara (kg)" pada tabel rincian.


KODE PRODUK & SATUAN BAKU
-----------------------------------------------------------------------
- Setiap produk WAJIB punya kode unik (mis. "PAK-001"). Kalau dikosongkan
  saat menambah produk, kode dibuat otomatis dari kategori + nomor urut.
- Satuan produk dibatasi ke 3 pilihan: kg, Bungkus, Sak (lewat dropdown
  di menu Kelola Produk), agar konversi otomatis ke kg di halaman
  Prediksi bisa berjalan konsisten:
      1 sak     = 50 kg
      1 bungkus = 1 kg
      1 kg      = 1 kg
- Produk hasil IMPOR EXCEL yang satuannya di luar 3 pilihan itu (mis.
  data lama berisi "botol", "ikat", "buah") tetap bisa tersimpan apa
  adanya — hanya saja tidak dapat konversi kg otomatis (ditampilkan
  "—" di kolom Setara kg). Bisa diedit manual lewat Kelola Produk kalau
  memang setara dengan salah satu dari 3 satuan baku.
- Ejaan yang maknanya sama otomatis dirapikan saat impor Excel:
  "zak"/"karung" -> "sak", "pak"/"bks" -> "bungkus".


EDIT & HAPUS TRANSAKSI
-----------------------------------------------------------------------
Di menu "Riwayat", setiap baris transaksi punya tombol Edit dan Hapus:
  - Edit: buka form untuk mengubah produk, jumlah, tanggal, harga, atau
    catatan transaksi yang sudah tersimpan (total otomatis dihitung ulang).
  - Hapus: menghapus satu transaksi secara permanen (ada konfirmasi
    sebelum benar-benar terhapus).


PASANG SEBAGAI APLIKASI DI HP (PWA)
-----------------------------------------------------------------------
- Buka aplikasi lewat Chrome di Android (dari alamat server yang bisa
  diakses HP tersebut — untuk uji coba lokal, HP dan komputer harus
  satu jaringan WiFi, akses lewat http://[IP-komputer]/dashboard_toko_sabrina/).
- Ketuk menu titik tiga → "Tambahkan ke layar Utama" / "Install app".
- Aplikasi muncul sebagai ikon seperti aplikasi native, tanpa Play Store.


STRUKTUR FOLDER
-----------------------------------------------------------------------
dashboard_toko_sabrina/
├── assets/             -> CSS, JS, ikon, template Excel, file PWA
├── config/              -> pengaturan koneksi database SQLite & aplikasi
├── php/                 -> proses backend (login, simpan data, impor, dsb)
├── python/               -> pengolahan data & machine learning (GLM/XGBoost)
├── models/               -> tempat model .pkl hasil pelatihan disimpan
├── halaman/              -> tampilan tiap menu dashboard
├── database.db           -> (dibuat otomatis) file database SQLite
├── index.php             -> halaman utama setelah login (router menu)
├── login.php             -> halaman login
└── skema_database.sql    -> dokumentasi struktur tabel (referensi saja)


TROUBLESHOOTING UMUM
-----------------------------------------------------------------------
- "Gagal membuka database SQLite" → pastikan ekstensi pdo_sqlite aktif
  di php.ini (cari baris extension=pdo_sqlite, hapus tanda ";" di
  depannya jika ada, lalu restart Apache).
- Folder aplikasi harus BISA DITULIS oleh web server (agar database.db
  bisa dibuat) — biasanya tidak masalah di XAMPP lokal.
- Tombol "Latih Ulang" / "Prediksi" tidak merespons → pastikan
  shell_exec() tidak dinonaktifkan di php.ini (cari "disable_functions"),
  dan buka halaman cek_sistem.php untuk melihat perintah Python yang
  terdeteksi otomatis. Kalau salah, buat file python/python_bin.txt
  berisi path lengkap python.exe yang benar (lihat langkah 3 di atas).
- Model gagal dilatih ("data tidak cukup") → butuh minimal ±14 hari
  data transaksi per produk.
- File Excel gagal diimpor → cek pesan error di ringkasan hasil impor;
  biasanya karena format header kolom tidak dikenali (lihat bagian
  "CARA MENGIMPOR DATA TRANSAKSI HISTORIS" di atas).

=======================================================================

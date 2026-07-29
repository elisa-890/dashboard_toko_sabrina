# 📱 PANDUAN SETUP UNTUK ANDROID & iPhone
**Dashboard Toko Sabrina**

---

## ✅ YANG SUDAH SIAP DI SISTEM

Aplikasi Anda **SUDAH** dioptimalkan untuk mobile:

✓ PWA (Progressive Web App) — bisa install ke layar utama  
✓ Responsive design — otomatis menyesuaikan ukuran layar  
✓ Touch-friendly — tombol & input besar untuk jari  
✓ Service Worker — bisa buka cache offline (aset statis)  
✓ Dark mode ready — sesuai preferensi perangkat  
✓ Viewport optimized — untuk semua ukuran layar HP  

---

## 🚀 CARA INSTALL DI ANDROID

### **Metode 1: Langsung Install dari Chrome (MUDAH)**

1. **Buka HP Android Anda**
2. **Buka Chrome** (atau browser lain: Firefox, Samsung Internet)
3. **Ketik URL**:
   ```
   http://192.168.x.x:8080
   ```
   *(Ganti IP dengan IP komputer yang running aplikasi)*

4. **Tunggu 2-3 detik**, akan muncul popup:
   ```
   "Instal aplikasi?"
   [Instal] [Batal]
   ```

5. **Tap "Instal"** → Aplikasi langsung muncul di layar utama

6. **Selesai!** Tap ikon aplikasi untuk buka

---

### **Metode 2: Bookmark (Alternatif)**

Jika popup tidak muncul:

1. Buka URL aplikasi di Chrome
2. Tap menu (⋮) → **"Tambahkan ke layar utama"**
3. Atur nama & tap **"Tambahkan"**

---

## 🍎 CARA INSTALL DI iPhone

### **Metode 1: Buka di Safari (MUDAH)**

1. **Buka iPhone Anda**
2. **Buka Safari** (bukan Chrome/Firefox — harus Safari!)
3. **Ketik URL**:
   ```
   http://192.168.x.x:8080
   ```

4. **Tap tombol Share** (kotak dengan panah ↑ di bawah)
5. **Scroll down → "Add to Home Screen"** atau **"Bagikan ke Home"**
6. **Edit nama jika perlu**, tap **"Add"**
7. **Selesai!** Aplikasi muncul di layar utama iPhone

### **Metode 2: Manual Bookmark**

Jika metode 1 tidak berhasil:

1. Di Safari → Tap **Bookmark icon**
2. **Edit** atau **Add Bookmark**
3. **Save to Home Screen**

---

## 🌐 PERSIAPAN SERVER (PENTING!)

Agar bisa diakses dari HP di jaringan yang sama:

### **Windows (XAMPP/Aplikasi Desktop)**

1. **Pastikan Apache Running** ✓
2. **Cek IP komputer Anda**:
   - Tekan `Win + R` → ketik `cmd`
   - Ketik: `ipconfig`
   - Cari "IPv4 Address" (contoh: `192.168.1.100`)

3. **Akses dari HP**: 
   ```
   http://192.168.1.100
   ```
   *(Ganti dengan IP Anda)*

4. **Jika port bukan 80**, tambahkan `:PORT`:
   ```
   http://192.168.1.100:8080
   ```

---

### **Linux/Mac**

```bash
# Cek IP local
hostname -I          # Linux
ifconfig | grep inet # Mac

# Jalankan server (di folder aplikasi)
php -S 0.0.0.0:8000

# Akses dari HP: http://[IP]:8000
```

---

### **Pakai Ngrok (Untuk akses dari Internet)**

Jika ingin akses dari mana saja (bukan hanya lokal WiFi):

1. **Download Ngrok**: https://ngrok.com/download
2. **Jalankan**:
   ```bash
   ngrok http 8000
   ```
3. **Salin URL** yang ditampilkan (contoh: `https://abc123.ngrok.io`)
4. **Buka di HP**: `https://abc123.ngrok.io`

---

## 🔧 KONFIGURASI MOBILE (OPTIONAL)

File `assets/manifest.json` **sudah** dikonfigurasi optimal:

```json
{
  "name": "Dashboard Toko Sabrina",
  "display": "standalone",     // Tampil seperti app native
  "orientation": "portrait",   // Portrait mode utama
  "theme_color": "#1b4332",    // Warna status bar
  "background_color": "#f6f7f5"
}
```

**Jika ingin ubah**:
- Ganti `"theme_color"` untuk warna status bar
- Ganti icon-192.png & icon-512.png di `assets/icons/`

---

## 📊 CSS RESPONSIVE (SUDAH OPTIMIZED)

Aplikasi **otomatis menyesuaikan**:

- **Tablet (≥768px)**: 2 kolom
- **HP Landscape**: Full width optimal
- **HP Portrait**: 1 kolom, padding besar untuk jari
- **Tombol**: Min 48px height untuk tap mudah
- **Font**: Membesar otomatis di layar kecil

---

## 🔐 KEAMANAN UNTUK MOBILE

✓ **Session Timeout** 30 menit → Logout otomatis (sudah diperbaiki)  
✓ **HTTPS Ready** → Siap pakai SSL (Ngrok otomatis HTTPS)  
✓ **Secure Cookies** → Tidak bisa diakses JavaScript  
✓ **XSS Protected** → Semua input dicek  
✓ **CSRF Safe** → POST-only untuk data sensitif  

---

## 🐛 TROUBLESHOOTING

### **"Tidak bisa terhubung ke server"**
- ✅ Pastikan WiFi HP & komputer di jaringan yang sama
- ✅ Cek IP komputer: `ipconfig` (Windows) atau `ifconfig` (Linux)
- ✅ Cek firewall tidak memblokir port

### **"Popup install tidak muncul"**
- ✅ Pakai **Chrome** atau **Samsung Internet** (bukan Firefox)
- ✅ Aplikasi harus di **HTTPS** atau **localhost** untuk install (Ngrok = HTTPS otomatis)
- ✅ Manual: Tap menu → "Tambahkan ke layar utama"

### **"iPhone tidak bisa install"**
- ✅ **HARUS** pakai **Safari**, bukan Chrome/Firefox
- ✅ Tap kotak Share (↑) di bawah
- ✅ Scroll → "Add to Home Screen"

### **"Login terus timeout"**
- ✅ Session timeout 30 menit (normal, keamanan)
- ✅ Buka ulang aplikasi = login ulang
- ✅ Jika ingin lebih lama: edit `config/pengaturan.php` → ubah `1800` jadi `3600` (1 jam)

### **"Offline tidak bisa akses"**
- ✅ **NORMAL** — Halaman PHP butuh koneksi ke database
- ✅ Service Worker hanya cache aset (CSS/JS/icon), bukan data
- ✅ Jika ada data transaksi → harus online

---

## 📝 CHECKLIST SEBELUM DEPLOY KE PENGGUNA

- [ ] Ganti default password (`pemilik` / `sabrina2026`) ✅
- [ ] Test di 2-3 HP berbeda (Android + iPhone)
- [ ] Test offline mode (aset statis masih tampil)
- [ ] Cek icon tampil benar di home screen
- [ ] Cek status bar warna sesuai (#1b4332 hijau tua)
- [ ] Test semua fitur di mobile (input, prediksi, dll)
- [ ] Test logout & login timeout

---

## 🎯 VERSI FINAL

**Sistem siap digunakan di:**
- ✅ Desktop (Windows/Mac/Linux)
- ✅ Android Phone/Tablet
- ✅ iPhone/iPad (iOS 14+)
- ✅ Tablet (iPad)

**Fitur mobile lebih baik dengan:**
- 4G/WiFi terhubung
- Chrome (Android) atau Safari (iOS)
- Layar 5-10 inci (optimal di 6-7 inci)

---

## 📞 TIPS PENGGUNAAN

**Saat menggunakan di HP:**
1. **Portrait mode** untuk input data (lebih mudah ketik)
2. **Landscape mode** untuk lihat grafik (layar lebih lebar)
3. **Add to Home Screen** agar cepat dibuka (jangan ketik URL setiap kali)
4. **Bookmark** untuk akses cepat dari browser

**Best Practice:**
- Install di setiap HP yang pakai
- Logout saat selesai (terutama di perangkat bersama)
- Update nama pengguna per perangkat untuk tracking

---

**Selesai! Aplikasi Anda 100% ready untuk mobile.** 🚀

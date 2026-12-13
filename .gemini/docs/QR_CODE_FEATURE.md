# Fitur QR Code untuk Berbagi Aplikasi

## Deskripsi
Fitur ini memungkinkan pengguna untuk membagikan website/aplikasi English Learning melalui kode QR. Pengguna dapat men-scan kode QR untuk membuka website di perangkat lain atau menginstalnya sebagai PWA.

## Lokasi Tombol
- **Posisi**: Di header, sebelah kiri tombol Dark Mode
- **Ikon**: QR Code icon (fas fa-qrcode)
- **Label**: "Share" (di bawah ikon)

## Cara Menggunakan
1. Klik tombol QR Code di header
2. Modal akan muncul dengan judul "Bagikan Aplikasi"
3. Kode QR akan otomatis di-generate berdasarkan URL halaman saat ini
4. Scan kode QR menggunakan kamera smartphone
5. URL lengkap juga ditampilkan di bawah kode QR untuk referensi

## Teknologi
- **Library**: qrcode.js (CDN)
- **URL**: https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js
- **Ukuran QR**: 200x200 pixels
- **Error Correction**: High (Level H)

## File yang Dimodifikasi
1. `includes/header.php` - Menambahkan tombol QR dan modal
2. `assets/js/main.js` - Menambahkan QRManager untuk handle logic
3. `assets/css/components.css` - Styling untuk tombol

## Fitur
- ✅ Generate QR code dinamis berdasarkan URL saat ini
- ✅ Modal dengan desain konsisten
- ✅ Menampilkan URL lengkap untuk copy-paste manual
- ✅ Background putih pada QR code untuk kemudahan scanning
- ✅ Responsive dan mobile-friendly

## Testing
Untuk menguji fitur:
1. Buka website di browser
2. Klik tombol QR Code
3. Scan menggunakan aplikasi kamera atau QR scanner di smartphone
4. Verifikasi bahwa URL yang terbuka sesuai dengan halaman yang sedang dibuka

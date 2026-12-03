# Carton Process Tracking System

Prototipe aplikasi web untuk mencatat scan karton setelah titik awal PAC/PAD yang disepakati, menampilkan status terakhir beserta riwayat, menyimpan final inspection berbasis sampel, dan mengonfirmasi pengiriman. Aplikasi ini melengkapi—bukan menggantikan—barcode dan sistem perusahaan yang sudah ada.

## Kebutuhan

- PHP 8.2+
- Composer
- MySQL 8+ untuk penggunaan berbasis MySQL (SQLite tersedia untuk prototipe lokal)

## Menjalankan prototipe lokal

Pada workspace ini file `.env` lokal sudah menggunakan SQLite. Jalankan:

```powershell
composer install
php artisan migrate --seed
php artisan serve
```

Buka `http://127.0.0.1:8000`, lalu masuk menggunakan akun demo:

- Email: `operator@carton.local`
- Kata sandi: `Demo12345!`

Seeder membuat barcode demonstrasi, termasuk SSCC-18 `393591980115866459` dari contoh label, serta tahapan proses contoh. Data demonstrasi bukan data inventaris perusahaan dan akun demo tidak boleh dipakai untuk deployment.

## Menyiapkan MySQL

Buat database bernama `carton_tracking`, salin `.env.example` sebagai `.env`, lalu sesuaikan `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD`. Buat kunci aplikasi dan jalankan migrasi:

```powershell
php artisan key:generate
php artisan migrate --seed
```

Definisi database ada pada [database/migrations](./database/migrations). Tabel `cartons` menyimpan barcode unik per karton, `carton_events` menyimpan riwayat, `inspection_records` menyimpan pemeriksaan sampel, dan `shipment_batches` beserta tabel relasinya menyimpan konfirmasi pengiriman.

Tabel `warehouse_observations` disediakan untuk baris workbook yang bersifat agregat. Data Excel **tidak boleh** diubah menjadi satu baris karton per jumlah saldo: workbook tidak menyediakan barcode unik per karton dan saldo beberapa baris bernilai negatif. Dashboard prototipe hanya menghitung data yang dimasukkan ke aplikasi, bukan seluruh stok Excel.

## Fitur prototipe

- Login pengguna operator.
- Pendaftaran barcode dan pencarian karton berdasarkan barcode/order/PO/buyer.
- Pencatatan hasil validasi scan per barcode: layak lanjut atau tidak layak, beserta petugas, waktu, catatan, dan riwayat.
- Dashboard monitoring hasil scan, termasuk barcode yang belum terdaftar.
- Final inspection berbasis sampel yang terpisah dari status tiap karton.
- Draft shipment, validasi barcode terdaftar, dan konfirmasi keluar yang mencatat shipment dan event.

Pada alur scan, petugas memilih hasil dan tahap proses yang diperiksa setelah memvalidasi karton per batch. Tahap disimpan bersama hasil di tabel `eligibility_checks` untuk monitoring, tetapi tidak otomatis mengubah tahap karton. Riwayat karton menggabungkan catatan pendaftaran, hasil validasi, dan proses lama dalam satu timeline. Barcode yang belum terdaftar dapat dicatat sebagai tidak layak, tetapi tidak dapat dinyatakan layak. Kriteria QC dan urutan tahap belum ditetapkan, sehingga aplikasi tidak membuat keputusan kelayakan otomatis. Workbook Excel tidak diimpor dan tidak menjadi dasar hasil scan.

Data demo BSI memiliki barcode utama `001000000000816865428` serta alias scan `0046038691` dan UPC-A `400460386919` yang mengarah ke record demo yang sama. Alias ini hanya untuk demonstrasi; SKU/UPC produk tidak selalu unik untuk tiap karton. Jika satu alias cocok ke beberapa karton, sistem meminta barcode karton unik agar hasil scan tidak salah dicatat.

Sebelum dipakai dengan data operasional, konfirmasikan barcode yang benar-benar unik, kriteria validasi per batch, tahap proses, peran pengguna, referensi batch inspeksi, dan aturan shipment kepada pihak perusahaan. Ganti akun demo dengan provisioning pengguna resmi.

## Pengujian

```powershell
php artisan test
```

## Mencoba dari HP menggunakan Expo Go

Aplikasi pemindai berada di folder `mobile` dan dapat dijalankan melalui Expo Go dari Play Store; tidak perlu memasang APK terpisah.

Alur aplikasi: layar awal hanya memiliki **Pindai barcode** dan **Muat ulang**; tombol pindai membuka kamera penuh dengan bingkai bidik; setelah barcode terbaca, aplikasi menampilkan halaman tracking web dan tombol untuk scan lagi.

1. Pastikan HP dan komputer tersambung ke Wi-Fi yang sama.
2. Dari folder proyek, jalankan server Laravel agar bisa diakses perangkat lain:

   ```powershell
   php artisan serve --host=0.0.0.0 --port=8000
   ```

3. Buka terminal kedua, lalu jalankan Expo:

   ```powershell
   Set-Location mobile
   npm install
   npx expo start --lan --go
   ```

4. Buka Expo Go di HP dan pindai QR yang tampil di terminal, atau masukkan URL `exp://...` yang diberikan Expo.
5. Setelah aplikasi terbuka, masukkan alamat server web `http://<IPv4-komputer>:8000`. Cari IPv4 komputer dengan `ipconfig`; izinkan PHP melalui Windows Firewall pada jaringan privat jika diminta.
6. Masuk dengan akun demo, lalu ketuk **Pindai barcode**. Arahkan kamera ke barcode SSCC-18 pada label karton.

Ada dua alamat berbeda: URL `exp://...` untuk memuat aplikasi melalui Expo Go dan URL `http://<IPv4-komputer>:8000` untuk mengakses web/database Laravel. URL Expo dibuat saat server development dijalankan dan hanya berlaku selama server tersebut aktif.

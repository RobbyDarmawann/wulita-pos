# Sistem Informasi Penjualan (Kasir/POS) UMKM Wulita Handmade

Aplikasi kasir (*Point of Sale*) dan program loyalitas berbasis web untuk operasional toko fisik **UMKM Wulita Handmade** di Gorontalo. Sistem ini dibangun sebagai Tugas Besar Pemrograman Web Berbasis Framework dan mencakup pencatatan penjualan di titik transaksi (tunai maupun QRIS statis toko), pengelolaan master produk bervarian, buku besar poin dan kenaikan level pelanggan otomatis, penukaran poin berbantuan voucher/QR (**Model B**), serta pelaporan pemilik dengan ekspor Excel.

> **Cakupan Sistem:** Seluruh transaksi berlangsung langsung di toko fisik. Pemesanan daring, kurir/pengiriman, *payment gateway*, dan notifikasi eksternal berada di luar cakupan sesuai [RANCANGAN.md](RANCANGAN.md).

---

## 1. Stack Teknologi

| Komponen | Versi Terpasang | Peran dalam Sistem |
|---|---|---|
| PHP | `8.5` (min. `^8.3`) | Bahasa server & pemrosesan gambar GD |
| Laravel Framework | `13.44` | Inti aplikasi, Eloquent ORM, Policy/Gate, transaksi database |
| Livewire | `4.4` (komponen berbasis kelas + Alpine bawaan) | Antarmuka interaktif kasir, pemilik, member, dan katalog publik |
| Tailwind CSS + Vite | `4.3` + `vite 8` | Sistem desain bertoken kustom (`#B45309`, `#FCF9F1`, `#2D241E`, font lokal Poppins) |
| MySQL | `8.0` (InnoDB) | Basis data relasional dengan dukungan kunci baris `SELECT ... FOR UPDATE` |
| Maatwebsite Excel | `4.0.7` | Ekspor laporan penjualan & laporan penukaran poin ke `.xlsx` |
| Simple QR Code | `4.2.0` | Pembangkitan QR Code SVG dari kode server (`member_code` & kode voucher) |
| html5-qrcode | `2.3.8` | Pemindaian QR member & voucher melalui kamera browser (dengan cadangan input manual) |
| Chart.js | `4.6.2` | Grafik batang omzet harian 7 hari terakhir khusus halaman dashboard pemilik |
| Laravel Pint & PHPUnit | `1.32` & `12.5` (`require-dev`) | Pemeriksaan gaya kode PSR-12 dan pengujian otomatis pada database uji terpisah |

---

## 2. Cara Instalasi Singkat

Mengacu pada panduan instalasi lokal (Laragon / lingkungan PHP 8.3+, Composer, Node.js, dan MySQL dengan ekstensi `gd`, `zip`, `pdo_mysql` aktif):

1. **Pasang dependensi PHP dan frontend:**
   ```bash
   composer install
   npm install
   ```
2. **Siapkan berkas lingkungan dan kunci aplikasi:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
3. **Konfigurasi basis data MySQL di `.env`:**
   - Buat dua basis data kosong di MySQL: `wulita_pos` (basis data kerja lokal) dan `wulita_pos_test` (basis data khusus pengujian PHPUnit).
   - Pastikan `.env` memuat `APP_ENV=local`, `APP_LOCALE=id`, `APP_FALLBACK_LOCALE=id`, dan `DB_DATABASE=wulita_pos`.
4. **Hubungkan penyimpanan publik, jalankan migrasi + data demo, dan bangun aset:**
   ```bash
   php artisan storage:link
   php artisan migrate --seed
   npm run build
   ```
5. **Jalankan server pengembangan lokal:**
   ```bash
   php artisan serve
   ```
   Buka `http://localhost:8000` di peramban.

---

## 3. Akun Demo Lokal

 Perintah `php artisan migrate:fresh --seed` pada lingkungan lokal (`APP_ENV=local`) menjalankan `StafSeeder` dan `DemoSeeder` secara otomatis. Seluruh peran masuk melalui satu halaman terpadu **`/login`**:

| Peran | Identitas Masuk (`/login`) | Keterangan Awal |
|---|---|---|
| **Pemilik Toko** | `pemilik` (username) | Akses penuh area `/pemilik` |
| **Kasir** | `kasir1` (username) | Akses penuh area `/kasir` |
| **Member Bronze** | `081200000001` (nomor HP) | Ayu Hulontalo · `WLT-DEMO01` · `3` transaksi · `120 poin` |
| **Member Silver** | `081200000002` (nomor HP) | Ilham Monoarfa · `WLT-DEMO02` · `15` transaksi · `480 poin` |
| **Member Gold** | `081200000003` (nomor HP) | Dewi Katili · `WLT-DEMO03` · `35` transaksi · `1500 poin` |

> **Catatan Keamanan:** Nilai kata sandi akun demo lokal didefinisikan khusus pengembangan di dalam `database/seeders/StafSeeder.php` dan `database/seeders/DemoSeeder.php` (tidak ditulis di dokumentasi publik sesuai aturan keamanan proyek). Kedua seeder menolak dijalankan apabila `APP_ENV` bukan `local`.

Untuk simulasi riwayat operasional 21 hari tambahan secara opsional di lokal:
```bash
php artisan db:seed --class=DemoOperationalSeeder
```

---

## 4. Daftar Fitur per Aktor

### 4.1 Tamu (Publik Tanpa Login)
- Melihat katalog produk kerajinan beserta kategori, pencarian nama, harga promo, dan status ketersediaan stok di `/`.
- Mendaftar mandiri sebagai member pelanggan baru melalui `/member/daftar` dan masuk melalui `/login`.

### 4.2 Pemilik Toko (`/pemilik`)
1. **Dashboard:** Omzet hari ini & bulan berjalan (WITA), jumlah transaksi, jumlah penukaran poin terpakai, grafik batang omzet 7 hari terakhir (beserta ringkasan teks), 5 produk terlaris, dan daftar stok menipis (`stok <= 5`).
2. **Manajemen Kategori:** Tambah, ubah, dan hapus kategori produk beserta unggahan foto terkompresi.
3. **Manajemen Produk & Varian:** Tambah, ubah, dan hapus produk (kategori, deskripsi, harga, harga promo, foto + thumbnail otomatis, stok produk tanpa varian) serta pengelolaan varian (nama, harga khusus opsional, stok per varian).
4. **Pengaturan Penukaran Poin:** Penanda produk dapat ditukar poin, harga poin, dan syarat level minimum (`Bronze`, `Silver`, `Gold`).
5. **Manajemen Member:** Daftar member berhalaman, pencarian terproteksi *rate limit*, pendaftaran member baru, pratinjau QR identitas member (`WLT-XXXXXX`), dan buku besar riwayat poin per member.
6. **Manajemen Akun Kasir:** Daftar akun kasir, tambah akun kasir baru, serta nonaktifkan/aktifkan kembali akun kasir (dengan penjagaan penolakan bila kasir masih memiliki shift terbuka dan tanpa menghapus riwayat transaksi).
7. **Laporan Penjualan & Ekspor Excel:** Filter rentang tanggal, ringkasan total pendapatan, total item terjual, rincian metode bayar (`Tunai` / `QRIS`), dan ekspor `.xlsx`.
8. **Laporan Penukaran Poin & Ekspor Excel:** Filter rentang tanggal, total penukaran & poin terpakai, rincian produk dan kasir pemroses, serta ekspor `.xlsx` terpisah.

### 4.3 Petugas Kasir (`/kasir`)
1. **Shift Kerja:** Buka dan tutup shift kasir beserta riwayat shift pribadi; layar transaksi mewajibkan shift terbuka.
2. **Layar Transaksi Penjualan:** Pencarian produk & pemilihan varian, keranjang belanja, pengaitan member lewat nomor HP atau pemindaian QR kamera, pendaftaran member baru langsung dari kasir, pembayaran **Tunai** (hitung kembalian otomatis) atau **QRIS**, pengurangan stok ber-`lockForUpdate()`, pengkreditan poin & evaluasi kenaikan level otomatis, serta cetak struk hitam-di-atas-putih.
3. **Transaksi Penukaran Poin (Model B):** Verifikasi kode voucher manual / pemindaian QR voucher atau inisiasi langsung dari pencarian member, pemeriksaan ulang saldo poin, level, dan stok di dalam transaksi database, pemotongan poin, pengurangan stok, dan pencatatan kasir pemroses.
4. **Riwayat Kasir:** Riwayat penjualan (beserta cetak ulang struk) dan riwayat penukaran poin yang diproses kasir terkait.

### 4.4 Pelanggan / Member (`/member`)
1. **Beranda Member:** Kartu level aktif (`Bronze ×1`, `Silver ×1,5`, `Gold ×2`), progres transaksi menuju level berikutnya, saldo poin, dan kartu QR identitas member.
2. **Katalog Produk:** Penelusuran koleksi produk dan jumlah ketersediaan stok toko.
3. **Katalog Penukaran & Voucher Saya:** Pembuatan voucher penukaran sekali pakai tanpa batas kedaluwarsa (poin dan stok baru dipotong saat kasir memproses di toko), tampilan kode + QR voucher, serta pembatalan voucher berstatus *Menunggu*.
4. **Riwayat Transaksi & Riwayat Poin:** Daftar belanja pribadi beserta rincian snapshot item dan buku besar keluar-masuk poin dengan saldo berjalan.

---

## 5. Pengujian & Panduan Demo

- **Menjalankan seluruh pengujian otomatis (MySQL `wulita_pos_test`):**
  ```bash
  php artisan test
  ```
- **Memeriksa standar gaya kode PSR-12 dan build aset:**
  ```bash
  ./vendor/bin/pint --dirty --test
  npm run build
  ```
- **Skenario presentasi ujung-ke-ujung:** ikuti langkah berurutan pada [UJI-DEMO.md](UJI-DEMO.md).

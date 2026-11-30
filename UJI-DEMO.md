# Panduan & Daftar Periksa Uji Ujung-ke-Ujung (`UJI-DEMO.md`)

**Sistem Informasi Penjualan (Kasir/POS) UMKM Wulita Handmade — Gorontalo**

Dokumen ini memandu jalannya presentasi demo secara berurutan dari kondisi basis data lokal bersih (`php artisan migrate:fresh --seed`) hingga seluruh alur kasir, member, dan pemilik terverifikasi tanpa galat.

> **Peringatan Keamanan (`K7` & `P10`):** Seluruh akun dan kata sandi demo pada `StafSeeder` dan `DemoSeeder` **KHUSUS LINGKUNGAN LOKAL / PRESENTASI** (`APP_ENV=local`). Kedua seeder otomatis menolak dijalankan bila `APP_ENV` bukan `local`. Jangan pernah menjalankan `migrate:fresh` pada basis data selain lokal/uji.

---

## A. Persiapan Satu Perintah

1. Pastikan `APP_ENV=local` dan `DB_DATABASE=wulita_pos` pada `.env`, MySQL aktif, serta aset Vite sudah dibangun (`npm run build`).
2. Jalankan perintah penyegaran demo:
   ```bash
   php artisan migrate:fresh --seed
   ```
3. **Keadaan awal yang terbentuk:**
   - **Akun Staf (`2` akun, login di `/login` memakai username):**
     - Pemilik Toko: `pemilik` (kata sandi lokal demo pada `StafSeeder`)
     - Petugas Kasir: `kasir1` (kata sandi lokal demo pada `StafSeeder`)
   - **Akun Member Demo (`3` akun, login di `/login` memakai nomor HP, kata sandi lokal demo pada `DemoSeeder`):**
     | Nomor HP | Nama | Kode QR | Level | Total Transaksi Awal | Saldo Poin Awal (`"Saldo awal demo"`) |
     |---|---|---|---|---:|---:|
     | `081200000001` | Ayu Hulontalo | `WLT-DEMO01` | Bronze (`×1`) | `3` | `120 poin` |
     | `081200000002` | Ilham Monoarfa | `WLT-DEMO02` | Silver (`×1,5` floor) | `15` | `480 poin` |
     | `081200000003` | Dewi Katili | `WLT-DEMO03` | Gold (`×2`) | `35` | `1500 poin` |
   - **Katalog Kerajinan Gorontalo (`3` kategori, `12` produk, `7` varian):**
     - Kategori: `Anyaman`, `Rajut & Karawo`, `Aksesori Kayu & Manik`.
     - Produk bervarian (`3`): `Tas Anyaman Pandan Karawo` (`Natural Gading` stok `10`, `Cokelat Tanah` stok `8`), `Peci Upia Karanji Gorontalo` (`Ukuran M` stok `12`, `Ukuran L` stok `14`, `Ukuran XL` stok `4`), `Gelang Tenun Hulontalo` (`Merah Marun` stok `15`, `Amber Hangat` stok `12`).
     - Produk aktif penukaran poin (`4`): `Gantungan Kunci Miniatur Bele` (`60 poin`, min. `Bronze`, stok `25`), `Gelang Tenun Hulontalo` (`90 poin`, min. `Bronze`), `Pouch Rajut Motif Pinang` (`250 poin`, min. `Silver`, stok `18`), `Tas Anyaman Pandan Karawo` (`1200 poin`, min. `Gold`).
     - Produk stok menipis (`≤ 5`): `Bros Kayu Hitam Sulam Karawo` (`2`), `Tatakan Piring Lontar Set` (`3`), `Peci Upia Karanji Gorontalo — Ukuran XL` (`4`).
   - **Katalog Publik Tamu:** Buka `/` tanpa login -> seluruh 12 produk tampil rapi (kotak gading dengan ikon foto vektor tanpa gambar rusak) beserta lencana ketersediaan stok.

---

## B. Skenario Presentasi Berurutan

### Langkah 1 — Kasir Membuka Shift Kerja
- **Peran & URL:** Masuk di `/login` sebagai `kasir1` -> diarahkan ke `/kasir`.
- **Aksi:** Klik tombol **Buka Shift**.
- **Hasil yang diharapkan:**
  - Muncul notifikasi sukses `"Shift kerja berhasil dibuka pada pukul HH:MM WITA."`.
  - Status berubah menjadi shift aktif terbuka, dan halaman `/kasir/transaksi` kini menampilkan grid produk serta panel keranjang di sisi kanan.

### Langkah 2 — Transaksi Penjualan Tunai Terkait Member
- **Peran & URL:** `kasir1` pada `/kasir/transaksi`.
- **Aksi:**
  1. Klik produk `Keranjang Rotan Bele Bulat` (`Rp110.000`, stok awal `10`) sebanyak **1×**.
  2. Klik produk bervarian `Peci Upia Karanji Gorontalo`, pilih varian `Ukuran M` (`Rp85.000`, stok awal `12`), tambahkan **1×** -> Total keranjang menjadi **`Rp195.000`**.
  3. Pada bagian `Member (Opsional)`, ketik nomor HP `081200000002` lalu klik **Cari** (atau klik **Scan QR Member** dan arahkan ke QR `WLT-DEMO02`).
  4. Pastikan metode bayar **Tunai** terpilih, isi `Uang Diterima` = `200000`, periksa kembalian otomatis **`Rp5.000`**, lalu klik **Bayar**.
- **Hasil yang diharapkan:**
  - Nama `Ilham Monoarfa` (`Silver`, `480 poin`) terpasang sebelum bayar.
  - Sesudah klik **Bayar**, modal struk terbuka memuat kode `TRX-YYYYMMDD-XXXX`, rincian 2 item, Total **`Rp195.000`**, Tunai **`Rp200.000`**, Kembalian **`Rp5.000`**, dan poin yang diperoleh **`+292 poin`** (`⌊195.000 ÷ 1.000⌋ × 1,5 = 292`).
  - Saldo poin Ilham naik `480 + 292 =` **`772 poin`**, dan `total_transactions` naik `15 -> 16`.

### Langkah 3 — Transaksi Penjualan QRIS Umum (Tanpa Member)
- **Peran & URL:** `kasir1` pada `/kasir/transaksi`.
- **Aksi:**
  1. Klik **Transaksi Baru** pada modal struk (keranjang dan pilihan member kembali kosong).
  2. Klik produk promo `Dompet Anyam Eceng Gondok` (harga normal `Rp65.000`, harga promo **`Rp55.000`**, stok awal `16`) sebanyak **2×** -> Total keranjang menjadi **`Rp110.000`**.
  3. Biarkan `Member (Opsional)` kosong (penjualan umum anonim).
  4. Klik metode pembayaran **QRIS**, konfirmasi penerimaan pembayaran di QR statis toko, lalu klik **Bayar**.
- **Hasil yang diharapkan:**
  - Modal struk terbuka menampilkan metode `QRIS`, pelanggan `Umum`, Total **`Rp110.000`**, tanpa perolehan poin (`0 poin`).
  - Pada `/kasir/riwayat`, kedua transaksi (`Tunai Rp195.000` dan `QRIS Rp110.000`) tercatat atas nama `Kasir 1` dan struknya dapat dibuka kembali lewat tombol **Lihat Struk**.

### Langkah 4 — Member Membuat Voucher Penukaran Poin (Model B)
- **Peran & URL:** Keluar dari kasir (atau gunakan jendela penyamaran), masuk di `/login` sebagai member Silver `081200000002` (`Ilham Monoarfa`) -> `/member`.
- **Aksi:**
  1. Amati `/member` (Beranda Member): kartu `Level Silver`, `Saldo Poin: 772 poin`, `Total Transaksi: 16`, teks `16 transaksi — kurang 15 transaksi menuju Gold`, dan kartu `QR Identitas Member` (`WLT-DEMO02`).
  2. Buka menu **Penukaran** (`/member/penukaran`).
  3. Periksa bahwa `Tas Anyaman Pandan Karawo` (`1200 poin`, syarat minimum `Gold`) bertanda **Terkunci (Level Gold)**.
  4. Klik tombol **Tukar** pada produk `Pouch Rajut Motif Pinang` (`250 poin`, syarat minimum `Silver`, stok awal `18`).
- **Hasil yang diharapkan:**
  - Dialihkan ke `/member/voucher` dengan banner sukses pembuatan voucher `WLT-XXXXXX` berstatus **Menunggu** lengkap dengan QR Code hitam-di-atas-putih.
  - Sesuai **Model B**, sebelum kasir memproses voucher: saldo poin Ilham **tetap `772 poin`** dan stok `Pouch Rajut Motif Pinang` **tetap `18`**.

### Langkah 5 — Kasir Memproses Voucher Penukaran Poin
- **Peran & URL:** Masuk kembali sebagai `kasir1`, buka `/kasir/penukaran`.
- **Aksi:**
  1. Pada kartu `1. Punya Kode Voucher`, ketik kode voucher `WLT-XXXXXX` dari Langkah 4 lalu klik **Cari Voucher** (atau gunakan **Scan QR Voucher**).
  2. Periksa layar konfirmasi (`Ilham Monoarfa` — `Silver`, produk `Pouch Rajut Motif Pinang`, harga `250 poin`, saldo saat ini `772 poin`).
  3. Klik tombol **Proses Penukaran**.
- **Hasil yang diharapkan:**
  - Muncul alert hijau `"Penukaran voucher WLT-XXXXXX (250 poin) berhasil diproses."`.
  - Bila kode voucher yang sama dicari ulang di `/kasir/penukaran`, sistem menolak dengan pesan `"Voucher WLT-XXXXXX berstatus Terpakai dan tidak dapat diproses."`.

### Langkah 6 — Pemeriksaan Stok, Riwayat Transaksi, dan Saldo Poin
- **Peran & URL:**
  - Sebagai member `081200000002` pada `/member`, `/member/transaksi`, dan `/member/poin`.
  - Sebagai pemilik `pemilik` pada `/pemilik/produk` dan `/pemilik/member`.
- **Hasil yang diharapkan:**
  - **Stok berkurang tepat sesuai mutasi:**
    - `Keranjang Rotan Bele Bulat`: `10 -> 9`
    - `Peci Upia Karanji Gorontalo — Ukuran M`: `12 -> 11` (total stok produk varian: `30 -> 29`)
    - `Dompet Anyam Eceng Gondok`: `16 -> 14`
    - `Pouch Rajut Motif Pinang`: `18 -> 17`
  - **Saldo & buku besar poin Ilham konsisten (`480 + 292 - 250 = 522 poin`):**
    - Di `/member`: `Saldo Poin` = **`522 poin`**, `Voucher Menunggu (0)`.
    - Di `/member/transaksi`: tampil 1 transaksi milik Ilham (`Rp195.000`, `+292 poin`); klik **Lihat Rincian Item** menampilkan snapshot `Keranjang Rotan Bele Bulat` (`Rp110.000 × 1`) dan `Peci Upia Karanji Gorontalo — Ukuran M` (`Rp85.000 × 1`). Transaksi QRIS umum dari Langkah 3 **tidak** masuk ke riwayat Ilham.
    - Di `/member/poin` (urut terbaru dulu):
      1. `Tukar poin: Pouch Rajut Motif Pinang` (`-250 poin`) — `Saldo: 522 poin`
      2. Perolehan poin transaksi Langkah 2 (`+292 poin`) — `Saldo: 772 poin`
      3. `Saldo awal demo` (`+480 poin`) — `Saldo: 480 poin`

### Langkah 7 — Pemilik Membuka Dashboard & Mengekspor Kedua Laporan Excel
- **Peran & URL:** Masuk di `/login` sebagai `pemilik` -> `/pemilik`, `/pemilik/laporan`, dan `/pemilik/laporan-penukaran`.
- **Aksi & Hasil yang diharapkan:**
  1. **Dashboard (`/pemilik`):**
     - Kartu metrik menampilkan **Omzet Hari Ini: `Rp305.000`**, **Omzet Bulan Ini: `Rp305.000`**, **Transaksi Hari Ini: `2`**, dan **Penukaran Terpakai: `1`**.
     - Grafik batang 7 hari terakhir dan ringkasan teksnya menampilkan `Rp305.000` pada tanggal hari ini (WITA).
     - Daftar **Produk Terlaris** memuat `Dompet Anyam Eceng Gondok` (`2`), `Keranjang Rotan Bele Bulat` (`1`), dan `Peci Upia Karanji Gorontalo` (`1`).
     - Daftar **Stok Menipis (≤ 5)** menampilkan `Bros Kayu Hitam Sulam Karawo` (`2`), `Tatakan Piring Lontar Set` (`3`), dan `Peci Upia Karanji Gorontalo — Ukuran XL` (`4`).
  2. **Laporan Penjualan (`/pemilik/laporan`):**
     - Menampilkan total pendapatan **`Rp305.000`** dari **`2` transaksi** (`Tunai: Rp195.000` [1 transaksi], `QRIS: Rp110.000` [1 transaksi]).
     - Klik **Ekspor ke Excel** -> terunduh berkas `laporan-penjualan-...xlsx` berformat tabel bergaris dengan baris judul amber `#B45309` berhuruf putih tebal dan kolom nominal bertipe numerik.
  3. **Laporan Penukaran Poin (`/pemilik/laporan-penukaran`):**
     - Menampilkan **`1` penukaran** dengan total **`250 poin`** diproses oleh `Kasir 1`.
     - Klik **Ekspor ke Excel** -> terunduh berkas `laporan-penukaran-poin-...xlsx` terpisah berformat tabel bergaris dengan baris judul amber `#B45309` berhuruf putih tebal.

### Langkah 8 — Verifikasi Hak Akses Silang (Jalur DITOLAK / `DENIED`)
- **Peran & URL:**
  1. Saat login sebagai member (`081200000002`), buka `/pemilik`, `/pemilik/member/1`, dan `/kasir/transaksi` -> seluruhnya ditolak **403**.
  2. Saat login sebagai `kasir1`, buka `/pemilik` dan `/pemilik/laporan` -> ditolak **403**.
  3. Saat keluar (tamu), buka `/pemilik`, `/kasir`, dan `/member` -> seluruhnya dialihkan ke `/login`.

# Rancangan Final — Sistem Kasir (POS) Wulita Handmade

**Tugas Besar Pemrograman Web Berbasis Framework (pengganti UAS) — Kelompok 2 orang**
Pengembang sistem: Leonardo (Robby) · Penulis laporan: anggota kelompok 2
Status: BEKU — hasil pembahasan & keputusan 16 November 2026. Perubahan sesudah ini dicatat sebagai revisi, bukan edit diam-diam.

---

## 1. Identitas & Kesesuaian Tugas

- **Judul yang didaftarkan:** Sistem Informasi Penjualan (Kasir/POS) pada UMKM Wulita Handmade
- **Objek:** Wulita Handmade — UMKM kerajinan handmade, Gorontalo (toko fisik/offline)
- **Kesesuaian petunjuk dosen** (dari `Tugas_Besar_Pemrograman_Web.docx`):
  - Website dinamis & interaktif: **PHP (framework Laravel) + database MySQL** ✔
  - Topik 1 — Sistem Informasi Penjualan ✔ (POS = pencatatan penjualan di titik transaksi)
  - Topik 3 — Sistem Informasi Pengelolaan UMKM Lokal ✔ (objeknya UMKM lokal, sistemnya alat pengelolaan operasionalnya)
  - Topik dipilih bebas; sistem ini memenuhi dua topik sekaligus.
- **Sifat transaksi:** manual di toko fisik. Tidak ada pemesanan online, tidak ada kurir/pengiriman, tidak ada payment gateway. Pembayaran tunai dan QRIS **dicatat** oleh kasir (QRIS = QR statis toko, kasir mengonfirmasi penerimaan secara manual).
- **Stack (versi stabil terbaru saat pembangunan, dipilih berdasar kebutuhan sistem ini — bukan warisan proyek lama):** Laravel 13 (rilis terbaru 13.42, Nov 2026) di atas PHP 8.5, Livewire 4 (terbaru 4.4), Tailwind CSS 4 (terbaru 4.3), MySQL (Laragon), Maatwebsite Excel 4 (ekspor laporan), Simple QR Code 4.2 (pembangkit QR, tahap 2), html5-qrcode (pemindai QR di browser, tahap 2). Prinsipnya: `create-project` dan `composer require` tanpa nomor versi — Composer selalu mengambil versi stabil terbaru yang kompatibel; angka di atas hanya catatan keadaan saat rancangan ini ditulis.

## 2. Aktor & Hak Akses

| Aktor | Siapa | Akses inti |
|---|---|---|
| **Pemilik Toko** | Pemilik Wulita | Seluruh master data, laporan, pengaturan program loyalitas |
| **Kasir** | Petugas kasir toko | Transaksi penjualan, transaksi penukaran poin, pendaftaran member |
| **Pelanggan (Member)** | Pembeli yang terdaftar sebagai member | Read-only: katalog, riwayat transaksinya, poin & levelnya, katalog penukaran |

Prinsip: manajemen produk **hanya pemilik** (kasir tidak dapat mengubah produk/harga/stok master). Pelanggan tidak dapat mengubah data apa pun.

## 3. Daftar Fitur per Aktor

### 3.1 Pemilik Toko
1. Dashboard: omzet hari ini & bulan ini, jumlah transaksi, jumlah penukaran poin, produk terlaris, daftar stok menipis (stok ≤ 5)
2. Manajemen kategori: tambah/ubah/hapus kategori (nama, gambar)
3. Manajemen produk: tambah/ubah/hapus produk (kategori, nama, deskripsi, harga, harga promo, foto) + varian produk (nama varian, harga khusus opsional, stok per varian) + penyesuaian stok
4. Pengaturan penukaran pada produk: penanda bisa ditukar poin, harga poin, level minimum penukaran
5. Manajemen member: daftar member, level, saldo poin, riwayat poin per member
6. Manajemen akun kasir: tambah/nonaktifkan akun kasir
7. Laporan penjualan (filter tanggal): total pendapatan, jumlah transaksi, produk terlaris, rincian per metode bayar (tunai/QRIS) + **ekspor Excel**
8. Laporan penukaran poin: jumlah penukaran, total poin terpakai, produk yang ditukar, kasir pemroses + ekspor Excel (sheet terpisah dari laporan penjualan)

### 3.2 Kasir
1. Buka/tutup shift (waktu mulai, waktu selesai; transaksi terikat ke shift yang sedang terbuka)
2. Layar transaksi penjualan:
   - Cari/pilih produk (dan varian) → keranjang belanja
   - Kaitkan member dengan nomor HP (opsional — tanpa member = penjualan umum anonim)
   - Daftarkan member baru (nama + nomor HP) langsung dari layar kasir
   - Pilih metode bayar: **Tunai** (input uang diterima → kembalian otomatis) atau **QRIS** (konfirmasi sudah dibayar)
   - Simpan transaksi → stok berkurang otomatis → cetak struk
3. Transaksi penukaran poin:
   - Input kode voucher penukaran (tahap 1) / scan QR voucher (tahap 2), ATAU inisiasi langsung dari pencarian member
   - Layar konfirmasi: nama member, produk, harga poin, saldo poin
   - Proses penukaran → poin dipotong, stok berkurang, tercatat atas nama kasir
4. Riwayat transaksi yang diprosesnya + cetak ulang struk

### 3.3 Pelanggan (Member) — semua read-only kecuali membuat/membatalkan voucher
1. Login dengan nomor HP + kata sandi/PIN yang diatur saat pendaftaran
2. Lihat katalog produk + ketersediaan stok
3. Lihat riwayat transaksi miliknya (hanya transaksi yang dikaitkan ke member-nya)
4. Lihat saldo poin, riwayat poin (masuk/keluar), level member + progres ke level berikutnya ("kurang X transaksi menuju Silver")
5. Lihat katalog penukaran poin (produk yang boleh ditukar sesuai levelnya ditandai jelas)
6. Buat voucher penukaran (kode teks + QR) untuk produk yang dipilih; batalkan voucher miliknya yang masih menunggu

## 4. Alur Utama

### 4.1 Transaksi penjualan
Kasir membuka shift → pelanggan belanja di toko → kasir memasukkan produk ke keranjang → kasir menanyakan member: bila member, input nomor HP (tahap 2: scan QR member) → sistem menampilkan nama + level member → pelanggan membayar tunai/QRIS → kasir menyimpan → stok berkurang → bila ada member: poin dikreditkan dan hitungan transaksi member bertambah (level dapat naik, berlaku mulai transaksi berikutnya) → struk dicetak.

### 4.2 Penukaran poin (Model B)
Pelanggan memilih produk di katalog penukaran → sistem memeriksa saldo poin ≥ harga poin dan level memenuhi syarat minimum → sistem membuat **voucher**: kode unik sekali pakai + QR, status *menunggu*, **tanpa masa berlaku**, poin & stok **belum bergerak** → pelanggan datang ke toko menunjukkan voucher → kasir membuka Transaksi Penukaran Poin, memasukkan kode/scan QR (atau menginisiasi langsung dari pencarian member) → sistem **memeriksa ulang** saldo, level, dan stok saat itu → kasir menyerahkan barang dan klik Proses → dalam satu transaksi database: poin dipotong (tercatat di riwayat poin), stok berkurang, voucher ditandai *terpakai*, penukaran tercatat atas nama kasir → masuk laporan penukaran pemilik.
Jalan pintas tanpa voucher juga sah: kasir menginisiasi dari pencarian member — pemeriksaan dan pencatatannya identik.

### 4.3 Kenaikan level
Setiap transaksi lunas yang terkait member menambah `total_transaksi` member sebanyak 1 dan mengkreditkan poin. Sesudah transaksi tersimpan, level dihitung ulang dari `total_transaksi`. Level tidak pernah turun. Benefit level baru (pengali poin yang lebih besar) berlaku mulai transaksi berikutnya.

## 5. Aturan Bisnis (dikunci)

1. **Poin perolehan:** poin = ⌊total yang dibayar ÷ 1.000⌋ × pengali level. Total yang dibayar = total akhir transaksi (sesudah harga promo produk, bila ada). Pembulatan ke bawah.
2. **Level member** (berdasar jumlah transaksi lunas terkait member):
   | Level | Syarat | Pengali poin |
   |---|---|---|
   | Bronze | 0–10 transaksi | ×1 |
   | Silver | 11–30 transaksi | ×1,5 (hasil akhir dibulatkan ke bawah) |
   | Gold | ≥ 31 transaksi | ×2 |
3. **Diskon level: DITUNDA** — tidak dibangun pada versi ini (pola lama Silver 3% / Gold 5% dicatat sebagai pengembangan lanjutan).
4. **Level minimum penukaran:** syarat pada produk penukaran bersifat *minimum* — level lebih tinggi selalu lolos. Gold dapat menukar **seluruh** produk penukaran. Default produk penukaran: minimum Bronze (terbuka untuk semua).
5. **Ledger poin wajib:** setiap perubahan saldo poin (perolehan, penukaran) tercatat di `point_histories` dengan jumlah (+/−), keterangan, dan rujukan transaksinya. Saldo tidak boleh berubah tanpa catatan.
6. **Stok:** stok tinggal di varian bila produk bervarian (stok produk = jumlah stok variannya); produk tanpa varian menyimpan stok sendiri. Stok berkurang hanya pada dua peristiwa: transaksi penjualan lunas dan penukaran poin yang diproses. Penjualan/penukaran yang melebihi stok ditolak sistem.
7. **Pembayaran:** Tunai wajib mencatat uang diterima & kembalian. QRIS dicatat sebagai metode bayar dengan konfirmasi manual kasir. Tidak ada payment gateway.
8. **Voucher penukaran:** kode unik, sekali pakai, tanpa masa berlaku, dapat dibatalkan oleh pemilik voucher selama masih *menunggu*. Poin dipotong dan stok berkurang **hanya** saat kasir memproses (Model B) — bukan saat voucher dibuat.
9. **Identitas member:** nomor HP unik = identitas utama (tahap 1). QR member (berisi kode member) adalah tahap 2; input manual nomor HP tetap dipertahankan sebagai cadangan permanen.
10. **Transaksi tanpa member** tetap tercatat penuh sebagai penjualan (untuk laporan & stok), tetapi anonim: tidak masuk riwayat siapa pun dan tidak menghasilkan poin.

## 6. Di Luar Cakupan (eksplisit)
Pemesanan online & keranjang pelanggan · ongkir/kurir/pengiriman · payment gateway · upload bukti transfer · diskon level member (ditunda) · notifikasi WhatsApp · chat pelanggan · ulasan produk · kedaluwarsa poin.

## 7. Skema Tabel (MySQL)

| Tabel | Kolom kunci |
|---|---|
| `users` | id, name, username/email, password, role (`pemilik`/`kasir`), is_active |
| `members` | id, name, phone (UNIK), password (hash), level (`bronze`/`silver`/`gold`), points_balance, total_transactions, member_code (UNIK, untuk QR tahap 2) |
| `categories` | id, name, slug, image |
| `products` | id, category_id (FK), name, slug, description, price, discount_price (nullable, harga promo), image, stock (dipakai bila tanpa varian), is_redeemable (bool), point_price (nullable), min_level (`bronze`/`silver`/`gold`, default bronze) |
| `product_variants` | id, product_id (FK), name, price (nullable = ikut harga produk), stock |
| `shifts` | id, user_id (FK kasir), opened_at, closed_at (nullable) |
| `transactions` | id, code (UNIK, mis. TRX-YYYYMMDD-XXXX), user_id (FK kasir), shift_id (FK, nullable), member_id (FK, nullable), subtotal, total, payment_method (`tunai`/`qris`), amount_paid, change_amount, points_earned, status (`lunas`) |
| `transaction_items` | id, transaction_id (FK), product_id (FK), variant_id (FK, nullable), product_name (snapshot), variant_name (snapshot, nullable), price (snapshot), qty, subtotal |
| `point_histories` | id, member_id (FK), transaction_id (FK, nullable), redemption_id (FK, nullable), amount (+/−), description |
| `redemptions` | id, code (UNIK), member_id (FK), product_id (FK), variant_id (FK, nullable), points_spent, user_id (FK kasir pemroses, nullable), status (`menunggu`/`terpakai`/`dibatalkan`), processed_at (nullable) |

Catatan skema: harga & nama produk di `transaction_items` disimpan sebagai snapshot agar riwayat transaksi tidak berubah bila produk diedit/dihapus kemudian. Saldo poin di `members.points_balance` selalu sama dengan jumlah `point_histories` member tersebut.

## 8. Pentahapan Bangun
- **Tahap 1 (inti, wajib demo):** fondasi + auth 3 peran · master kategori/produk/varian · member via nomor HP · shift · transaksi kasir + struk · poin + level otomatis · penukaran via kode voucher · laporan + ekspor Excel · interface pelanggan.
- **Tahap 2 (sesudah inti jalan):** QR member (generate + scan) dan scan QR voucher di kasir (kamera browser), input manual tetap dipertahankan.
- **Pengembangan lanjutan (untuk bab penutup laporan):** diskon level, payment gateway, notifikasi WhatsApp.

## 9. Referensi Desain UI
Identitas visual mengikuti sistem Wulita sebelumnya: font **Poppins**, warna utama **amber-700 `#B45309`**, latar **ivory `#FCF9F1`**, teks **charcoal brown `#2D241E`**. Token warna ini terdefinisi paling rapi di versi Next.js (`app/globals.css`: `--wulita-primary`, `--wulita-bg`, `--wulita-dark`) — pakai itu sebagai acuan token; struktur komponen & pola Blade/Livewire mengikuti versi Laravel. Layar kasir adalah pengecualian: tata letaknya utilitarian (grid produk besar, tombol besar, keranjang selalu terlihat), tidak meniru halaman etalase.

Catatan Revisi — 30 Nov 2026 (keputusan developer): Pendaftaran member kini dapat dilakukan mandiri oleh pelanggan melalui halaman /member/daftar, selain oleh kasir/pemilik seperti sebelumnya. Seluruh aturan identitas lain (nomor HP unik sebagai identitas, member_code WLT- + 6 karakter, kata sandi awal) tidak berubah.

Catatan Revisi — 30 Nov 2026 (keputusan developer): Login ketiga peran disatukan dalam satu halaman /login (pemilik & kasir memakai username, pelanggan memakai nomor HP); halaman /member/login dihapus dan dialihkan ke /login. Halaman awal / untuk tamu kini menampilkan katalog publik tanpa login. Pendaftaran tetap khusus pelanggan melalui /member/daftar.

- **2 Des 2026 (keputusan developer):** Katalog publik untuk tamu kini menampilkan angka stok pasti ("Stok N"), sama seperti katalog member. Aturan lama "tamu hanya melihat penanda Tersedia/Habis tanpa angka stok persis" dinyatakan tidak berlaku lagi; lencana status stok tetap tampil di kedua katalog. Diimplementasikan lewat Prompt 11G (sisipan).

- **2 Des 2026 (keputusan developer):** Katalog tamu dan member kini berpaginasi 10 produk per halaman dengan tautan nomor halaman plus Sebelumnya/Berikutnya. Tersedia halaman detail produk untuk tamu (/produk/{slug}) dan member (/member/katalog/{slug}): galeri gambar yang dapat digeser, pemilihan varian mengganti gambar/harga/stok yang tampil, dan informasi produk lengkap. Kolom image ditambahkan pada varian produk agar tiap varian dapat memiliki foto sendiri, dapat dikelola dari editor produk pemilik. Diimplementasikan lewat Prompt 11H (sisipan).

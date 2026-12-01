# Paket Prompt Bertahap — Membangun POS Wulita Handmade

Untuk dipakai di Antigravity / VS Code (AI router) atau platform AI coding apa pun.

**Cara pakai (satu jalur, jangan dilompati):**
1. Selesaikan dulu `panduan-instalasi-laravel-pos-wulita.md`.
2. Simpan dua file konteks di root proyek dan jangan mengubah isinya: `RANCANGAN.md` (isi `rancangan-final-pos-wulita.md` — sumber kebenaran skema & aturan bisnis) dan `SKILL.md` (file skill final `wulita-pos-development`, 1.135 baris, tag `[Verified 2026-11-19]` — sumber kebenaran cara menulis kode, library, keamanan, UI, dan modularitas). Setiap prompt di paket ini memerintahkan platform membaca **keduanya** sebelum bekerja.
3. Jalankan prompt **berurutan, satu prompt per sesi**. Jangan menggabungkan dua prompt.
4. Sesudah tiap prompt: uji gerbang "Selesai bila" di akhir prompt itu, termasuk rujukan checklist Bagian 7 SKILL.md (format `C<n>. PASS | FAIL | N/A — bukti`) yang disebut di gerbangnya. Bila belum lolos, minta platform memperbaiki di sesi yang sama — jangan lanjut ke prompt berikutnya.
5. Commit Git sesudah tiap prompt lolos (pesan commit disarankan di tiap prompt, format P8 SKILL.md).
6. Setiap prompt mencantumkan **model yang dipakai** tepat di bawah judulnya (utama + cadangan). Pakai **satu model saja sepanjang satu sesi** — jangan diganti atau di-combo di tengah jalan. Claude Opus 5.5 (High) boleh menggantikan Sonnet kapan pun ia tersedia. **Gemini Carbon dilarang untuk semua prompt di paket ini** — cepat, tetapi longgar terhadap spek.

**Aturan tetap untuk semua prompt** (sudah tertulis di dalam tiap prompt, jangan dihapus): Laravel + Livewire + Tailwind CSS versi stabil terbaru yang terpasang lewat panduan instalasi (saat paket ini ditulis: Laravel 13.42, Livewire 4.4, Tailwind 4.3, PHP 8.5) + MySQL; bahasa UI Bahasa Indonesia; seluruh aturan SKILL.md bersifat wajib — kode aturan P1–P10, K1–K18, A1–A19, S1–S13, R1–R7, 5A–5E, Bagian 6, dan checklist Bagian 7 (C1–C22) dirujuk di dalam prompt dengan kodenya, dan laporan akhir tiap sesi mengikuti format P5 SKILL.md; identitas visual hanya lewat token di `resources/css/tokens.css` sesuai Bagian 4A SKILL.md (Poppins dari file lokal, **bukan** Google Fonts; nilai warna tidak ditulis sebagai label amber Tailwind dan kelas warna mentah Tailwind dilarang); jangan mengubah skema/aturan bisnis dari RANCANGAN.md tanpa melapor.

*Riwayat: paket ini diperbarui 20 November 2026 agar selaras dengan SKILL.md final — tidak ada fitur, skema, atau aturan bisnis yang berubah; yang berubah hanya penyiapan, penjagaan, dan gerbang yang diwajibkan skill. Pada pembaruan yang sama ditambahkan Prompt 12 (pengujian akhir E2E, hak akses, keamanan & kesiapan rilis) dan kewajiban laporan P5 di setiap prompt, atas permintaan Leonardo. 27 November 2026: ditambahkan rekomendasi model di setiap prompt (utama + cadangan), juga atas permintaan Leonardo; nama variannya kemudian disesuaikan di hari yang sama dengan pemilih model Antigravity yang benar-benar ia pakai (ekstensi Antigravity di VS Code, bukan 9Router) — varian usaha berpikir tertinggi di sana bernama (High), bukan (Thinking). Revisi foto asli untuk Prompt 10 TIDAK termasuk dalam pembaruan ini — masih draf terpisah menunggu persetujuan.*

---

## Prompt 0 — Fondasi: tema, auth 3 peran, kerangka layout

> **Model:** utama **Claude Opus 5.5 (High)** · cadangan Claude Sonnet 5.5 (High), lalu Gemini 4 Argon (High) bila keduanya tidak tersedia.

```
Kamu bekerja pada proyek Laravel "Wulita POS" (sistem kasir UMKM) di folder ini.
Baca RANCANGAN.md dan SKILL.md di root proyek sebelum menulis kode, lalu tulis rencana file sesuai P2 SKILL.md sebelum mulai. RANCANGAN.md adalah sumber kebenaran skema dan aturan bisnis; SKILL.md adalah sumber kebenaran cara menulis kode (aturan berkode P, K, A, S, R, 5A–5E, Bagian 6, Bagian 7). Jangan mengubah isi kedua file itu. Bila ada perintah di prompt ini yang terasa bertentangan dengan SKILL.md, berhenti dan laporkan konfliknya (aturan "How to use this skill" di SKILL.md).

Tugas sesi ini — FONDASI saja, tanpa fitur bisnis:
1. Penyiapan proyek yang diwajibkan SKILL.md, kerjakan semuanya di sesi ini:
   a. Bahasa (K3): tulis manual folder `lang/id/` berisi `validation.php`, `auth.php`, dan `pagination.php` (termasuk `attributes`, mis. `'name' => 'nama produk'`) — JANGAN memasang package terjemahan (dilarang di Bagian 2 SKILL.md). Atur `.env`: `APP_LOCALE=id`, `APP_FALLBACK_LOCALE=id`, `APP_FAKER_LOCALE=id_ID`.
   b. Zona waktu (Bagian 6 aturan 5): atur `'timezone' => 'Asia/Makassar'` di `config/app.php`.
   c. Format kode (P7): buat `pint.json` berisi `{ "preset": "psr12" }`.
   d. Livewire (Bagian 6 + K11): terbitkan `config/livewire.php`, atur `'make_command' => ['type' => 'class']` agar komponen selalu class-based (BUKAN Single File Component) dan `'temporary_file_upload' => ['rules' => 'file|mimes:jpg,jpeg,png,webp|max:2048']` agar unggahan sementara ditolak di atas 2 MB.
   e. Fondasi aplikasi (Bagian 6): tambahkan `Model::preventLazyLoading(! app()->isProduction())` di `AppServiceProvider::boot()`; arahkan `phpunit.xml` ke database uji MySQL khusus `wulita_pos_test` (BUKAN database kerja — uji penguncian K9 tidak terbukti di SQLite).
   f. Halaman error Bahasa Indonesia (K14): buat `resources/views/errors/` untuk 403, 404, 419, 429, 500, 503 memakai layout & komponen proyek.
2. Identitas visual persis Bagian 4A SKILL.md — salin blok tokennya, jangan menulis versi ringkas sendiri: buat `resources/css/tokens.css` (semua token `--wulita-*`, skala Tailwind yang dikosongkan, dan `@font-face` Poppins dari file lokal `resources/fonts/` bobot 400/500/600/700 beserta `OFL.txt`; font dari CDN/Google Fonts DILARANG di Bagian 2 SKILL.md), `resources/css/components.css`, dan `resources/css/print.css`; `resources/css/app.css` hanya berisi impor ketiganya. Nilai warna hanya hidup di tokens.css & print.css; kelas warna mentah Tailwind (mis. `bg-amber-700`, `bg-blue-600`, `text-gray-500`) dilarang. Pasangan teks/latar hanya yang berstatus PASS di tabel kontras 4A (perhatian khusus: teks `--wulita-primary` di atas `--wulita-surface-warm` GAGAL 4,39:1 — pakai aturan penggantinya).
3. Komponen UI bersama (Bagian 4D SKILL.md): buat satu kali di `resources/views/components/ui/` komponen `x-ui.button`, `x-ui.input`, `x-ui.card`, `x-ui.table`, `x-ui.badge`, `x-ui.confirm-modal`, `x-ui.empty-state`, `x-ui.page-header`, `x-ui.pagination`, `x-ui.alert`, `x-ui.money`, dan folder `x-ui.icons` (satu keluarga SVG outline, stroke 1.5). Semua halaman sesudah ini memakai komponen ini — bukan menyalin blok kelas Tailwind panjang per halaman.
4. Buat tiga layout area di `resources/views/layouts/` sesuai Bagian 4D/4E SKILL.md: `management` (pemilik), `cashier` (kasir), `member` (kerangka saja, isinya sesi lain) — semuanya `<html lang="id">`, memuat aset lewat `@vite`, dan mengikuti navigasi R3 (sidebar penuh di laptop, icon rail di tablet, top bar + bottom navigation/drawer di HP).
5. Buat migrasi & model untuk tabel users sesuai RANCANGAN.md (tambahkan kolom role dan is_active; role sebagai Enum `app/Enums/Role.php` sesuai Bagian 6 SKILL.md, `$fillable` sempit sesuai K5). Tabel bawaan Laravel untuk users sudah ada — sesuaikan lewat migrasi baru, jangan mengedit migrasi bawaan yang sudah dijalankan.
6. Bangun autentikasi staf (pemilik & kasir) memakai tabel users sesuai K18 & K12 SKILL.md: halaman login (regenerasi sesi sesudah login berhasil; pesan gagal generik "Email atau kata sandi salah."; rate limit 5 percobaan/menit per akun+IP dengan pesan Bahasa Indonesia), logout hanya lewat POST (invalidate sesi + regenerateToken), dan middleware role + penjagaan rute. Buat dua area kosong yang terlindungi: /pemilik (hanya role pemilik) dan /kasir (hanya role kasir), masing-masing dengan layout dari butir 4 dan menu Bahasa Indonesia sesuai daftar fitur aktornya di RANCANGAN.md (menu boleh masih menuju halaman kosong "dalam pengembangan"). Setiap aksi Livewire yang dibuat di sesi ini dan sesi-sesi berikutnya wajib memanggil `authorize` di awal metodenya (K1 — middleware ber-argumen seperti `role:...` tidak dipertahankan pada request update Livewire).
7. Buat MemberSeeder terpisah nanti; untuk sesi ini buat StafSeeder: satu akun pemilik (username: pemilik) dan satu akun kasir (username: kasir1), idempotent (aman dijalankan berulang). Kata sandi keduanya `password` dan bersifat KHUSUS LOKAL/DEMO, TIDAK UNTUK PRODUKSI (K7): StafSeeder wajib menolak berjalan bila `app()->isLocal()` bernilai false, dan akun-akun ini wajib diganti sebelum sistem dipakai sungguhan.
8. Halaman / diarahkan ke login bila belum masuk, atau ke area sesuai role bila sudah masuk.

Batasan: jangan membuat tabel/fitur lain di sesi ini. Semua teks UI Bahasa Indonesia (S13). Laporan akhir WAJIB disampaikan utuh di akhir sesi mengikuti format P5 SKILL.md (7 butir FINAL REPORT + butir checklist Bagian 7 yang dirujuk gerbang prompt ini, satu per satu dengan bukti perintah dan hasil sebenarnya) — laporan ini diteruskan developer ke peninjau eksternal untuk diverifikasi, jadi tulis apa adanya, termasuk kegagalan dan hal yang belum diuji.
Selesai bila: butir-butir checklist Bagian 7 SKILL.md yang relevan sesi ini (C1, C2, C3, C5, C7, C9, C10, C11, C12, C14) dilaporkan satu per satu dengan bukti; `php artisan migrate:fresh --seed` berjalan bersih di database LOKAL (sebutkan nama databasenya, P10); login sebagai pemilik masuk ke /pemilik dan DITOLAK dari /kasir dan sebaliknya (uji sisi ditolak, K15); `php artisan tinker --execute="echo now()->timezoneName;"` mencetak `Asia/Makassar`; pesan validasi tampil Bahasa Indonesia; `vendor/bin/pint --dirty --test` bersih; tidak ada tautan font CDN dan tidak ada kelas warna mentah Tailwind di resources (perintah periksa 4A SKILL.md kosong).
Commit yang disarankan: "feat: foundation, staff auth with roles, themed layouts"
```

## Prompt 1 — Master kategori & produk (sisi pemilik)

> **Model:** utama **Claude Sonnet 5.5 (High)** · cadangan Gemini 4 Argon (High).

```
Kamu bekerja pada proyek Laravel "Wulita POS". Baca RANCANGAN.md (skema tabel categories, products, product_variants di Bagian 7 dan aturan stok di Bagian 5 butir 6) dan SKILL.md (terutama K1, K3, K5, K11, Bagian 4, Bagian 6) sebelum menulis kode, lalu tulis rencana file sesuai P2.

Tugas sesi ini — MASTER DATA PRODUK, hanya di area pemilik (/pemilik):
1. Migrasi + model: categories, products, product_variants persis skema RANCANGAN.md, termasuk kolom is_redeemable, point_price, min_level pada products, dan relasi Eloquent-nya. `$fillable` sempit (K5); min_level dan nilai status memakai Enum (Bagian 6); kolom uang integer rupiah utuh. Implementasi mengikuti lapisan Bagian 6 SKILL.md: Controller/komponen Livewire class-based yang tipis (BUKAN Single File Component), validasi lewat FormRequest/aturan Livewire (K3), logika simpan lewat Action/Service — perubahan stok hanya lewat Action, bukan binding langsung properti Livewire ke model.
2. CRUD kategori: nama + unggah gambar (disk public, tampil lewat storage:link), validasi nama wajib.
3. CRUD produk: kategori, nama, deskripsi, harga, harga promo (nullable), foto, dan stok. Aturan stok: bila produk memiliki varian, stok produk = jumlah stok variannya (stok langsung pada produk diabaikan); bila tanpa varian, stok disimpan di products.stock. Form produk memiliki saklar "produk ini memiliki varian"; pengelolaan varian (nama, harga opsional, stok, tambah/ubah/hapus varian) ada di halaman edit produk.
4. Bagian "Penukaran Poin" pada form produk: saklar is_redeemable; bila aktif, tampil kolom point_price (wajib > 0) dan min_level (bronze/silver/gold, default bronze).
5. Daftar produk menampilkan foto, kategori, harga final (harga promo bila ada), total stok, dan lencana "Bisa ditukar poin" bila aktif. Ada peringatan visual untuk stok ≤ 5.
6. Semua halaman ini hanya dapat diakses role pemilik; kasir yang mencoba membuka URL-nya ditolak. Setiap aksi Livewire/Controller memanggil authorize/Policy di awal (K1, K15).
7. Unggah foto mengikuti K11 SKILL.md persis: validasi `mimes` DAN `extensions` (jpg/jpeg/png/webp), maksimal 2048 KB, nama acak dari server lewat Storage (bukan nama asli klien), SVG & file eksekusi ditolak. Sesudah foto tersimpan, buat thumbnail lewat satu Action khusus memakai GD bawaan PHP sesuai 5B-3 SKILL.md (turunan nama file di `products/thumbs/`, target ≤ 100 KB, WebP bila didukung server, JPEG bila tidak) — jangan memasang package gambar baru. Tampilan daftar memakai thumbnail dengan aspect-ratio tetap, `loading="lazy"`, dan `decoding="async"` (5B-3/5B-4).
8. Antarmuka memakai komponen `x-ui.*` dari Prompt 0 (page-header, input, button, table, card, badge dari Enum, pagination server-side). Aksi hapus hanya lewat `x-ui.confirm-modal` yang menyebut nama objeknya (S6), tidak ada hapus langsung. Harga selalu lewat `x-ui.money` (S4). Pencarian daftar (bila dibuat live) memakai debounce 300ms (5B-6); daftar memakai eager loading relasi kategori/varian dan pagination server (5B-7). Pasangan warna teks/latar hanya yang PASS di tabel kontras 4A.

Batasan: jangan menyentuh transaksi/member/poin di sesi ini. UI Bahasa Indonesia, ikuti token tema yang sudah ada. Laporan akhir WAJIB disampaikan utuh di akhir sesi mengikuti format P5 SKILL.md (7 butir FINAL REPORT + butir checklist Bagian 7 yang dirujuk gerbang prompt ini, satu per satu dengan bukti perintah dan hasil sebenarnya) — laporan ini diteruskan developer ke peninjau eksternal untuk diverifikasi, jadi tulis apa adanya, termasuk kegagalan dan hal yang belum diuji.
Selesai bila: gerbang lama sesi ini lolos (pemilik dapat membuat kategori, membuat produk tanpa varian dengan stok, membuat produk bervarian dan total stoknya terbukti sama dengan jumlah stok varian, mengaktifkan penukaran poin pada satu produk, dan akun kasir tidak dapat membuka halaman-halaman ini — dibuktikan dengan test sisi DITOLAK, K15); test unggah K11 lolos (file .svg, file .php, .jpg berisi teks, dan file 2,1 MB semuanya ditolak); thumbnail produk terbukti ada dan ≤ 100 KB; dan butir checklist Bagian 7 yang relevan (C2, C3, C6 untuk K11, C7, C9, C10, C17) dilaporkan dengan bukti.
Commit: "feat: owner master data for categories, products and variants"
```

## Prompt 2 — Member: pendaftaran, login member, area pelanggan dasar

> **Model:** utama **Claude Sonnet 5.5 (High)** · cadangan Gemini 4 Argon (High).

```
Kamu bekerja pada proyek Laravel "Wulita POS". Baca RANCANGAN.md (tabel members, aturan identitas Bagian 5 butir 9, fitur pelanggan Bagian 3.3) dan SKILL.md (terutama K2, K3, K12, K18, Bagian 4D–4E) sebelum menulis kode, lalu tulis rencana file sesuai P2.

Tugas sesi ini — MEMBER:
1. Migrasi + model members persis skema RANCANGAN.md (phone unik, level default bronze, points_balance default 0, total_transactions default 0, member_code unik yang dibangkitkan otomatis format "WLT-" + 6 karakter acak kapital-angka).
2. Autentikasi member TERPISAH dari staf: guard "member" pada tabel members, halaman login member (/member/login) memakai nomor HP + password. Member yang login diarahkan ke /member. Keamanan login member mengikuti SKILL.md K18 (regenerasi sesi sesudah login; pesan gagal generik yang tidak membedakan nomor tak terdaftar vs kata sandi salah) dan K12 (rate limit di dalam aksi memakai RateLimiter).
3. Pendaftaran member dilakukan dari sisi staf (pemilik & kasir): form nama + nomor HP + password awal. Validasi nomor HP unik — bila sudah terdaftar, tampilkan pesan jelas beserta nama pemilik nomor itu. Halaman daftar member di area pemilik (nama, no. HP, level, saldo poin, total transaksi) dan tombol pendaftaran yang sama juga tersedia di area kasir. Semua aksi Livewire memanggil authorize di awal metodenya (K1); validasi server mengikuti K3.
4. Area pelanggan (/member) tahap dasar: halaman Beranda member menampilkan nama, lencana level, saldo poin, dan progres level ("X transaksi — kurang Y transaksi menuju Silver/Gold"; untuk Gold tampilkan "Level tertinggi"). Halaman Katalog read-only: grid produk yang aktif dari master data (foto, nama, harga final, stok tersedia/habis), filter per kategori, tanpa tombol beli apa pun. Area member memakai layout `member` dari Prompt 0 (SKILL.md 4D: mobile-first, satu kolom `max-w-md`); lencana level memakai warna persis tabel lencana level 4A; foto katalog memakai thumbnail dari Prompt 1 dengan `loading="lazy"`, `decoding="async"`, dan rasio tetap (5B-3/5B-4); antarmuka memakai komponen `x-ui.*`.
5. Member tidak dapat mengakses /pemilik atau /kasir; staf tidak memakai login member.

Batasan: jangan membangun transaksi atau poin bergerak di sesi ini — saldo dan total transaksi masih 0 dan memang belum ada yang mengubahnya. Laporan akhir WAJIB disampaikan utuh di akhir sesi mengikuti format P5 SKILL.md (7 butir FINAL REPORT + butir checklist Bagian 7 yang dirujuk gerbang prompt ini, satu per satu dengan bukti perintah dan hasil sebenarnya) — laporan ini diteruskan developer ke peninjau eksternal untuk diverifikasi, jadi tulis apa adanya, termasuk kegagalan dan hal yang belum diuji.
Selesai bila: staf dapat mendaftarkan member; member dapat login dengan nomor HP-nya; katalog tampil benar termasuk penanda stok habis; pendaftaran dengan nomor HP duplikat ditolak dengan pesan yang jelas; uji sisi ditolak lolos (member yang membuka /pemilik atau /kasir ditolak — K15); butir checklist Bagian 7 SKILL.md yang relevan (C2, C3, C7, C15) dilaporkan dengan bukti.
Commit: "feat: members with own auth guard, staff-side registration, member catalog"
```

## Prompt 3 — Shift kasir

> **Model:** utama **Claude Sonnet 5.5 (High)** · cadangan Gemini 4 Argon (High).

```
Kamu bekerja pada proyek Laravel "Wulita POS". Baca RANCANGAN.md (tabel shifts, fitur kasir Bagian 3.2 butir 1) dan SKILL.md (terutama K1, K13, Bagian 6) sebelum menulis kode, lalu tulis rencana file sesuai P2.

Tugas sesi ini — SHIFT KASIR (ringkas):
1. Migrasi + model shifts sesuai skema. Satu kasir hanya boleh memiliki satu shift terbuka (closed_at NULL) pada satu waktu — tegakkan di server lewat Action/Service (Bagian 6 SKILL.md); setiap aksi memanggil authorize (K1).
2. Di area kasir: bila belum ada shift terbuka, tampilkan tombol "Buka Shift" yang menonjol; sesudah dibuka, tampilkan waktu mulai shift dan tombol "Tutup Shift" (dengan konfirmasi lewat `x-ui.confirm-modal`). Tombol buka/tutup memakai `wire:loading.attr="disabled"` agar klik ganda tidak membuat shift ganda (K13). Riwayat shift milik kasir itu sendiri tampil sederhana (tanggal, jam buka, jam tutup).
3. Sediakan fondasi untuk sesi berikutnya: sebuah cara terpusat (helper/service atau scope) untuk mengambil shift terbuka milik kasir yang sedang login — transaksi penjualan nanti wajib terikat ke shift ini.

Batasan: jangan membangun transaksi di sesi ini. Laporan akhir WAJIB disampaikan utuh di akhir sesi mengikuti format P5 SKILL.md (7 butir FINAL REPORT + butir checklist Bagian 7 yang dirujuk gerbang prompt ini, satu per satu dengan bukti perintah dan hasil sebenarnya) — laporan ini diteruskan developer ke peninjau eksternal untuk diverifikasi, jadi tulis apa adanya, termasuk kegagalan dan hal yang belum diuji.
Selesai bila: kasir dapat membuka shift, tidak dapat membuka shift kedua selama satu masih terbuka (termasuk lewat klik ganda), dapat menutupnya, dan riwayatnya tercatat; butir checklist Bagian 7 SKILL.md yang relevan (C2, C4) dilaporkan dengan bukti.
Commit: "feat: cashier shifts"
```

## Prompt 4 — Transaksi penjualan kasir (INTI)

> **Model:** utama **Claude Opus 5.5 (High)** · cadangan Claude Sonnet 5.5 (High), lalu Gemini 4 Argon (High) bila keduanya tidak tersedia.

```
Kamu bekerja pada proyek Laravel "Wulita POS". Baca RANCANGAN.md dengan saksama: alur 4.1, aturan stok & pembayaran (Bagian 5 butir 6–7 dan 10), skema transactions & transaction_items; dan SKILL.md terutama K1, K8, K9, K12, K13, K16, Bagian 4D (layar kasir), 4E, 5B-6, dan Bagian 6 (pemecahan subkomponen kasir). Tulis rencana file sesuai P2. Ini sesi terpenting; kerjakan perlahan dan uji tiap bagian.

Prasyarat dari sesi sebelumnya: master produk, member, dan shift sudah ada. Transaksi WAJIB terikat ke shift terbuka milik kasir yang login — bila tidak ada shift terbuka, layar transaksi tidak dapat dipakai dan mengarahkan ke pembukaan shift.

Tugas sesi ini — LAYAR KASIR (/kasir/transaksi). WAJIB dipecah sesuai Bagian 6 SKILL.md: subkomponen Livewire class-based `ProductGrid`, `CartPanel`, `MemberPicker`, `PaymentPanel`, `ReceiptModal` di `app/Livewire/Cashier/`, dirangkai satu komponen halaman yang tipis dan berkomunikasi lewat event Livewire (`dispatch` + `#[On]`) — BUKAN satu komponen raksasa:
1. Tata letak kasir (pengecualian dari tampilan etalase): kiri = pencarian + grid produk (foto, nama, harga final, stok; produk stok habis tidak dapat diklik); kanan = panel keranjang yang selalu terlihat (daftar item, ubah jumlah +/−, hapus item, subtotal & total berjalan). Memilih produk bervarian mewajibkan memilih varian dulu (stok & harga mengikuti varian; harga varian kosong = harga produk). Tata letak mengikuti SKILL.md 4D (layar kasir) dan 4E R5/R6: panel kanan `w-96` pada xl (`md:w-80` pada tablet), layar `h-dvh` tanpa scroll halaman — hanya grid produk dan daftar keranjang yang scroll di wadahnya masing-masing; panel ringkasan, total, dan tombol Bayar selalu terlihat; target klik ≥ 44px (S8/R7); fokus awal di kolom pencarian produk; pencarian produk memakai `wire:model.live.debounce.300ms` (5B-6).
2. Kaitkan member (opsional): kolom nomor HP → cari member → tampilkan nama, level, saldo poinnya; tombol "Lepas Member" untuk membatalkan. Ada jalan pintas "Daftarkan member baru" (nama + no. HP + password) tanpa meninggalkan layar ini. Tanpa member, transaksi berjalan sebagai penjualan umum. Pencarian member adalah pencarian sensitif (K12): dikirim eksplisit lewat Enter/tombol "Cari" — bukan live per ketukan — dan dibatasi RateLimiter di dalam aksinya.
3. Pembayaran: pilihan Tunai (kolom uang diterima; kembalian dihitung otomatis; tombol simpan nonaktif bila uang kurang) atau QRIS (satu tombol konfirmasi "Pembayaran QRIS diterima"). Harga yang dipakai selalu harga final (harga promo bila ada). Simpan snapshot nama produk, nama varian, dan harga ke transaction_items. Subtotal dan total TIDAK dipercaya dari klien: hitung ulang di server dari harga final di database, di dalam Action/Service (K16).
4. Penyimpanan dalam SATU transaksi database (DB::transaction): buat transactions (kode unik format TRX-YYYYMMDD-XXXX urut harian), buat semua transaction_items, kurangi stok (varian atau produk) dengan `lockForUpdate()` pada baris yang dikunci terurut id dan periksa ulang stoknya di dalam transaksi yang sama (K9) — tolak & batalkan seluruhnya bila stok salah satu item tidak cukup. Tombol Bayar memakai `wire:loading.attr="disabled"` dan status diperiksa ulang di dalam transaksi agar klik ganda tidak menggandakan transaksi (K13). Status transaksi: lunas.
5. Sesudah tersimpan: halaman/modal struk siap cetak (nama toko, kode transaksi, waktu, kasir, member bila ada, rincian item, total, metode bayar, uang diterima & kembalian untuk tunai) memakai `print.css` proyek dari Prompt 0 (SKILL.md 4A/5D-4: hitam di atas putih, hanya area struk yang tercetak); tombol "Transaksi Baru" mengosongkan layar.
6. Riwayat transaksi kasir (/kasir/riwayat): daftar transaksi yang diproses kasir yang login (dari semua shift-nya), klik untuk melihat & mencetak ulang struk.

Batasan: poin member TIDAK dihitung di sesi ini (kolom points_earned diisi 0 dulu) — itu sesi berikutnya. Jangan mengubah aturan di luar yang tertulis. Laporan akhir WAJIB disampaikan utuh di akhir sesi mengikuti format P5 SKILL.md (7 butir FINAL REPORT + butir checklist Bagian 7 yang dirujuk gerbang prompt ini, satu per satu dengan bukti perintah dan hasil sebenarnya) — laporan ini diteruskan developer ke peninjau eksternal untuk diverifikasi, jadi tulis apa adanya, termasuk kegagalan dan hal yang belum diuji.
Selesai bila: (a) transaksi tunai 2 produk tercatat, stok kedua produk berkurang tepat sejumlah qty, kembalian benar; (b) transaksi QRIS tercatat tanpa kolom uang; (c) transaksi dengan member terhubung ke member tersebut; (d) percobaan membeli melebihi stok ditolak dan TIDAK ada data transaksi yang tersimpan; (e) struk dapat dicetak ulang dari riwayat; (f) uji penguncian di MySQL lolos: stok 1 yang dibeli dua kali berurutan — pembelian kedua ditolak dan stok tidak pernah negatif (K9); (g) uji harga/total palsu dari klien: data tersimpan tetap hasil hitungan server (K16); (h) di DevTools 1280×720 dengan 10 item di keranjang, panel ringkasan, total, dan tombol Bayar terlihat penuh tanpa scroll halaman (4D/4E); butir checklist Bagian 7 SKILL.md yang relevan (C2, C3, C4, C6, C8, C15, C18) dilaporkan dengan bukti.
Commit: "feat: cashier sales transaction with stock decrement and receipt"
```

## Prompt 5 — Poin perolehan & level otomatis

> **Model:** utama **Claude Sonnet 5.5 (High)** · cadangan Gemini 4 Argon (High).

```
Kamu bekerja pada proyek Laravel "Wulita POS". Baca RANCANGAN.md: aturan poin & level (Bagian 5 butir 1–2 dan 5), alur 4.3, skema point_histories; dan SKILL.md terutama K8, K9, dan Bagian 6. Tulis rencana file sesuai P2.

Tugas sesi ini — POIN & LEVEL, menempel pada transaksi penjualan yang sudah ada:
1. Migrasi + model point_histories sesuai skema.
2. Pada penyimpanan transaksi penjualan yang memiliki member, di dalam transaksi database yang sama: hitung poin = floor(total_dibayar / 1000) × pengali level member SAAT ITU (bronze 1, silver 1.5, gold 2; hasil akhir dibulatkan ke bawah/floor). Simpan ke transactions.points_earned. Bila poin > 0: tambah members.points_balance dan tulis point_histories (amount positif, rujukan transaction_id, keterangan "Poin belanja <kode transaksi>"). Seluruh perhitungan tinggal di Action/Service (Bagian 6 SKILL.md), bukan di komponen Livewire; baris member dikunci `lockForUpdate()` di dalam transaksi yang sama agar dua transaksi bersamaan tidak merusak saldo (K9).
3. Tambah members.total_transactions sebanyak 1 untuk transaksi member tersebut, lalu hitung ulang level dari total terbaru (bronze 0–10, silver 11–30, gold ≥31). Level tidak pernah turun. Benefit level baru berlaku mulai transaksi berikutnya — karena poin transaksi ini dihitung memakai level SEBELUM transaksi ini, urutan di atas sudah benar; pertahankan urutan itu dan beri komentar penjelas di kode.
4. Tampilkan poin yang didapat pada struk (bila ada member) dan pada detail riwayat transaksi kasir.
5. Di area pemilik, halaman daftar member kini menampilkan saldo poin & level terkini; klik member membuka riwayat poinnya (dari point_histories: waktu, keterangan, +/−, rujukan).

Batasan: penukaran poin BELUM dibangun di sesi ini. Jangan mengubah rumus selain yang tertulis. Laporan akhir WAJIB disampaikan utuh di akhir sesi mengikuti format P5 SKILL.md (7 butir FINAL REPORT + butir checklist Bagian 7 yang dirujuk gerbang prompt ini, satu per satu dengan bukti perintah dan hasil sebenarnya) — laporan ini diteruskan developer ke peninjau eksternal untuk diverifikasi, jadi tulis apa adanya, termasuk kegagalan dan hal yang belum diuji.
Selesai bila: member bronze berbelanja Rp150.500 menerima 150 poin dan saldonya bertambah tepat 150 dengan satu catatan riwayat; member yang mencapai transaksi ke-11 berubah menjadi silver sesudah transaksi itu tersimpan, dan transaksi ke-12-nya memakai pengali 1,5; transaksi tanpa member tidak menghasilkan catatan poin apa pun; butir checklist Bagian 7 SKILL.md yang relevan (C4, C9, C10) dilaporkan dengan bukti.
Commit: "feat: point earning with level multiplier and automatic level-up"
```

## Prompt 5B (Sisipan) — Pendaftaran mandiri member

> **Model:** utama **Claude Sonnet 5.5 (High)** · cadangan Gemini 4 Argon (High).
> Sisipan atas keputusan developer 30 Nov 2026 — dijalankan sesudah Prompt 5 ter-commit, sebelum Prompt 6.

```
Kamu bekerja pada proyek Laravel "Wulita POS". Baca RANCANGAN.md (fitur pelanggan Bagian 3.3, aturan identitas Bagian 5 butir 9) dan SKILL.md (terutama K1, K2, K3, K5, K12, K18, Bagian 4D–4E) sebelum menulis kode, lalu tulis rencana file sesuai P2.

Keputusan developer yang melandasi sesi ini: pendaftaran member TIDAK lagi hanya dari sisi staf — pelanggan kini boleh mendaftar sendiri. Pendaftaran oleh kasir/pemilik yang sudah ada TIDAK berubah dan TIDAK dihapus.

Tugas sesi ini — PENDAFTARAN MANDIRI MEMBER:
1. Tambahkan catatan revisi bertanggal di akhir RANCANGAN.md dengan teks persis: "Catatan Revisi — 30 Nov 2026 (keputusan developer): Pendaftaran member kini dapat dilakukan mandiri oleh pelanggan melalui halaman /member/daftar, selain oleh kasir/pemilik seperti sebelumnya. Seluruh aturan identitas lain (nomor HP unik sebagai identitas, member_code WLT- + 6 karakter, kata sandi awal) tidak berubah." Jangan mengubah isi RANCANGAN.md selain penambahan catatan ini.
2. Halaman publik /member/daftar (hanya untuk tamu; member yang sudah login diarahkan ke /member): form nama + nomor HP + kata sandi + konfirmasi kata sandi, memakai layout yang ada dan komponen x-ui.*. Halaman login member (/member/login) mendapat tautan "Belum punya akun? Daftar"; halaman daftar memuat tautan "Sudah punya akun? Masuk".
3. Pembuatan member memakai SATU Action yang sama dengan pendaftaran sisi staf (ekstrak logika pendaftaran yang ada menjadi Action bersama bila belum ada — pendaftaran staf dan pendaftaran mandiri tidak boleh memiliki logika buat-member yang berbeda): validasi server (K3) identik, member_code dibangkitkan otomatis di dalam transaksi database, nomor HP unik. Satu-satunya perbedaan: pesan nomor duplikat di halaman publik bersifat generik ("Nomor HP sudah terdaftar. Silakan masuk, atau hubungi kasir bila ini nomor Anda.") dan TIDAK boleh memuat nama pemilik nomor; pesan di sisi staf tetap seperti sekarang.
4. Pendaftaran mandiri adalah aksi sensitif (K12): batasi percobaan memakai RateLimiter di dalam aksinya (maksimal 5 percobaan per menit per kombinasi nomor HP + IP), dengan pesan Bahasa Indonesia yang jelas bila batas tercapai.
5. Sesudah pendaftaran berhasil: member langsung login otomatis memakai guard "member" dengan regenerasi sesi (K18), lalu diarahkan ke beranda member (/member) dengan pesan sambutan. Kata sandi tersimpan ter-hash seperti pendaftaran staf; tidak ada kata sandi yang dicatat ke log (K14).

Batasan: jangan mengubah alur pendaftaran sisi staf, login member, atau data member yang sudah ada. Tidak ada verifikasi OTP/SMS di sesi ini. Laporan akhir WAJIB disampaikan utuh di akhir sesi mengikuti format P5 SKILL.md (7 butir FINAL REPORT + butir checklist Bagian 7 yang dirujuk gerbang prompt ini, satu per satu dengan bukti perintah dan hasil sebenarnya) — laporan ini diteruskan developer ke peninjau eksternal untuk diverifikasi, jadi tulis apa adanya, termasuk kegagalan dan hal yang belum diuji.
Selesai bila: tamu dapat mendaftar sendiri dan langsung masuk ke beranda member dengan member_code terbit otomatis; pendaftaran dengan nomor HP yang sudah terdaftar ditolak dengan pesan generik tanpa nama pemilik nomor; kata sandi dan konfirmasi yang tidak sama ditolak; batas RateLimiter terbukti menahan percobaan berlebih; pendaftaran oleh kasir tetap berjalan seperti sebelumnya (seluruh test lama lulus); butir checklist Bagian 7 SKILL.md yang relevan (C2, C3, C7, C15) dilaporkan dengan bukti.
Commit: "feat: member self-registration"
```

## Prompt 6 — Penukaran poin: voucher & pemrosesan di kasir (Model B)

> **Model:** utama **Claude Sonnet 5.5 (High)** · cadangan Gemini 4 Argon (High).

```
Kamu bekerja pada proyek Laravel "Wulita POS". Baca RANCANGAN.md: alur 4.2 (Model B), aturan Bagian 5 butir 4, 5, 8, skema redemptions; dan SKILL.md terutama K1, K9, K12, K13, Bagian 2 (syarat simple-qrcode), dan Bagian 6. Tulis rencana file sesuai P2.

Tugas sesi ini — PENUKARAN POIN:
1. Migrasi + model redemptions sesuai skema (code unik format "WLT-" + 6 karakter; status: menunggu/terpakai/dibatalkan). Status memakai Enum (Bagian 6 SKILL.md) dan code ditegakkan dengan index `unique` (K13).
2. Sisi member (/member/penukaran): katalog penukaran = produk dengan is_redeemable aktif (foto, nama, harga poin, syarat level). Produk yang syarat levelnya belum terpenuhi member ditampilkan terkunci dengan label syaratnya (Gold memenuhi semua syarat). Tombol "Tukar" aktif hanya bila saldo ≥ harga poin dan stok tersedia. Klik Tukar membuat redemptions berstatus menunggu — TANPA memotong poin dan TANPA mengurangi stok. Halaman "Voucher Saya": daftar voucher menunggu milik member (kode besar + QR dari kode memakai simple-qrcode — keluaran SVG saja dan isi QR HANYA kodenya, sesuai syarat Bagian 2 SKILL.md) dan tombol Batalkan untuk voucher menunggu (status menjadi dibatalkan, tanpa efek poin/stok).
3. Sisi kasir (/kasir/penukaran): dua jalan masuk menuju layar konfirmasi yang sama —
   a. Input kode voucher → muat redemption berstatus menunggu.
   b. Inisiasi langsung: cari member (nomor HP) → pilih produk penukaran yang memenuhi syarat untuk member itu → buat redemption atas nama kasir.
   Layar konfirmasi menampilkan: nama member + levelnya, foto & nama produk/varian, harga poin, saldo poin member saat ini. Pencarian kode voucher dan pencarian member di layar ini adalah pencarian sensitif (K12): dibatasi RateLimiter di dalam aksinya.
4. Tombol "Proses Penukaran" menjalankan SATU transaksi database dengan baris redemption dan baris member dikunci `lockForUpdate()` (K9/K13): periksa ulang (a) redemption masih menunggu, (b) saldo poin member ≥ points_spent, (c) level member memenuhi min_level produk, (d) stok cukup. Bila ada yang gagal: batalkan, tampilkan alasan spesifik. Bila lolos: kurangi points_balance, tulis point_histories (amount negatif, rujukan redemption_id, keterangan "Tukar poin: <nama produk>"), kurangi stok, isi redemptions.user_id = kasir pemroses, status = terpakai, processed_at = sekarang.
5. Riwayat penukaran kasir: daftar penukaran yang ia proses.

Batasan: jangan memberi masa berlaku pada voucher. Jangan memotong poin di tahap pembuatan voucher dalam keadaan apa pun. Laporan akhir WAJIB disampaikan utuh di akhir sesi mengikuti format P5 SKILL.md (7 butir FINAL REPORT + butir checklist Bagian 7 yang dirujuk gerbang prompt ini, satu per satu dengan bukti perintah dan hasil sebenarnya) — laporan ini diteruskan developer ke peninjau eksternal untuk diverifikasi, jadi tulis apa adanya, termasuk kegagalan dan hal yang belum diuji.
Selesai bila: member membuat voucher dan saldonya TIDAK berubah; kasir memproses voucher itu dan saldo berkurang tepat sebesar harga poin, stok berkurang 1, voucher tidak dapat diproses kedua kali; voucher yang dibatalkan member tidak dapat diproses kasir; percobaan memproses voucher saat saldo sudah tidak cukup (terpakai penukaran lain) ditolak dengan pesan jelas dan stok tidak berubah; butir checklist Bagian 7 SKILL.md yang relevan (C4, C6) dilaporkan dengan bukti.
Commit: "feat: point redemption vouchers processed by cashier (Model B)"
```

## Prompt 6B (Sisipan) — Halaman awal publik & login terpadu

> **Model:** utama **Claude Sonnet 5.5 (High)** · cadangan Gemini 4 Argon (High).
> Sisipan atas keputusan developer 30 Nov 2026 — dijalankan sesudah Prompt 6 ter-commit, sebelum Prompt 7.

```
Kamu bekerja pada proyek Laravel "Wulita POS". Baca RANCANGAN.md (fitur aktor Bagian 3, aturan identitas Bagian 5 butir 9, dan Catatan Revisi di akhir dokumen) dan SKILL.md (terutama K1, K2, K3, K5, K12, K15, K18, Bagian 4D–4E) sebelum menulis kode, lalu tulis rencana file sesuai P2.

Keputusan developer yang melandasi sesi ini: (1) halaman awal untuk tamu adalah katalog publik yang bisa dilihat tanpa login; (2) login KETIGA peran disatukan dalam SATU halaman & SATU form di /login — pemilik & kasir masuk dengan username, pelanggan masuk dengan nomor HP, TANPA kolom username baru di tabel members dan TANPA mengubah guard yang ada ("web" untuk staf, "member" untuk pelanggan tetap terpisah di balik layar); (3) pendaftaran tetap khusus pelanggan.

Tugas sesi ini — HALAMAN AWAL PUBLIK & LOGIN TERPADU:
1. Tambahkan catatan revisi bertanggal di akhir RANCANGAN.md dengan teks persis: "Catatan Revisi — 30 Nov 2026 (keputusan developer): Login ketiga peran disatukan dalam satu halaman /login (pemilik & kasir memakai username, pelanggan memakai nomor HP); halaman /member/login dihapus dan dialihkan ke /login. Halaman awal / untuk tamu kini menampilkan katalog publik tanpa login. Pendaftaran tetap khusus pelanggan melalui /member/daftar." Jangan mengubah isi RANCANGAN.md selain penambahan catatan ini.
2. Halaman awal publik: tamu yang membuka / melihat katalog publik (bukan diarahkan ke login) — grid produk aktif memakai sumber data & komponen yang sama dengan katalog member (ekstrak menjadi bersama bila masih terpisah, jangan menulis query katalog kedua yang berbeda): foto thumbnail, nama, harga final, filter per kategori, dan penanda ketersediaan kasar "Tersedia"/"Habis" (jangan tampilkan angka stok persis ke publik). Tanpa tombol beli/keranjang dalam bentuk apa pun. Di atasnya ada bilah navigasi publik: logo Wulita, tautan "Masuk" (ke /login) dan tombol "Daftar" (ke /member/daftar). Pengguna yang sudah login membuka / tetap diarahkan ke areanya masing-masing seperti perilaku Prompt 0.
3. Login terpadu di /login (halaman login staf yang sudah ada diubah menjadi satu-satunya halaman login): SATU form berisi satu kolom "Username atau Nomor HP" + kolom "Kata Sandi" + tombol "Masuk", teks petunjuk kecil "Pemilik & kasir masuk dengan username; pelanggan masuk dengan nomor HP.", dan tautan "Belum punya akun? Daftar sebagai pelanggan" ke /member/daftar. Logika autentikasi tinggal di SATU Action (bukan di controller): normalisasi identifier → cari staf berdasarkan username; bila ditemukan, percobaan login HANYA ke akun staf itu (guard "web"); bila tidak ditemukan, cari member berdasarkan nomor HP dan percobaan login hanya ke member itu (guard "member"). Hormati pemeriksaan akun nonaktif yang sudah berlaku pada masing-masing akun. Sesudah berhasil: regenerasi sesi (K18) dan arahkan sesuai peran — pemilik ke /pemilik, kasir ke /kasir, member ke /member.
4. Keamanan login terpadu (K12, K18): RateLimiter SATU pintu — maksimal 5 percobaan gagal per menit per kombinasi identifier + IP untuk kedua jalur. SEMUA kegagalan (identifier tidak dikenal, kata sandi salah, akun nonaktif) menampilkan pesan generik yang sama persis: "Username atau Nomor HP atau kata sandi salah." — tidak boleh ada perbedaan pesan yang membocorkan jenis akun atau keberadaan akun.
5. Hapus jalur login member terpisah: GET /member/login dialihkan (redirect) ke /login, pengalihan tamu dari area member kini menuju /login, dan implementasi controller/request login member lama dihapus (tidak boleh ada dua jalur login yang hidup). Tautan "Sudah punya akun? Masuk" di /member/daftar kini menuju /login. Perbarui test lama yang terdampak (login staf, login member, akses area) ke perilaku terpadu ini tanpa melemahkan matriks DITOLAK (K15): member tetap 403 di area staf, staf tetap terlarang di area member, tamu tetap dialihkan ke login dari area terproteksi.

Batasan: jangan mengubah skema database (tidak ada kolom username untuk member), jangan menggabungkan kedua guard menjadi satu, jangan mengubah alur pendaftaran mandiri Prompt 5B selain tautan masuknya. Laporan akhir WAJIB disampaikan utuh di akhir sesi mengikuti format P5 SKILL.md (7 butir FINAL REPORT + butir checklist Bagian 7 yang dirujuk gerbang prompt ini, satu per satu dengan bukti perintah dan hasil sebenarnya) — laporan ini diteruskan developer ke peninjau eksternal untuk diverifikasi, jadi tulis apa adanya, termasuk kegagalan dan hal yang belum diuji.
Selesai bila: tamu membuka / dan melihat katalog publik tanpa login; pemilik, kasir, dan pelanggan masing-masing dapat masuk dari form yang sama di /login dan mendarat di areanya; kata sandi salah untuk akun staf maupun member menghasilkan pesan generik yang identik; batas RateLimiter terpadu terbukti; /member/login mengalihkan ke /login; matriks DITOLAK lintas peran tetap lulus dan seluruh test (lama yang diperbarui + baru) hijau; butir checklist Bagian 7 SKILL.md yang relevan (C2, C3, C7, C15) dilaporkan dengan bukti.
Commit: "feat: public catalog landing and unified login"
```

## Prompt 7 — Dashboard & laporan pemilik + ekspor Excel

> **Model:** utama **Claude Sonnet 5.5 (High)** · cadangan Gemini 4 Argon (High).

```
Kamu bekerja pada proyek Laravel "Wulita POS". Baca RANCANGAN.md: fitur pemilik Bagian 3.1 butir 1, 7, 8; dan SKILL.md terutama Bagian 2 (syarat Chart.js & maatwebsite/excel), K17, S4, 5B-7, dan Bagian 6 aturan 5 (timezone). Tulis rencana file sesuai P2.

Tugas sesi ini — DASHBOARD & LAPORAN PEMILIK:
1. Dashboard /pemilik: kartu angka nyata dari database — omzet hari ini, omzet bulan berjalan, jumlah transaksi hari ini, jumlah penukaran terpakai (bulan berjalan), dan grafik batang omzet 7 hari terakhir (Chart.js sesuai syarat Bagian 2 SKILL.md: impor selektif tanpa `chart.js/auto`, modul `dashboard-chart.js` hanya dimuat di halaman dashboard, warna dibaca dari token CSS, animasi ≤ 200ms, wadah `wire:ignore`). "Hari ini" dan "bulan berjalan" dihitung pada timezone Asia/Makassar. Daftar "Stok Menipis": produk/varian dengan stok ≤ 5 beserta stoknya. Daftar 5 produk terlaris bulan berjalan (dari transaction_items).
2. Laporan Penjualan (/pemilik/laporan): filter rentang tanggal; ringkasan: total pendapatan, jumlah transaksi, total item terjual, rincian per metode bayar (tunai vs QRIS); tabel transaksi (kode, waktu, kasir, member/umum, total, metode). Ekspor Excel (Maatwebsite Excel) dengan isi yang sama dengan tampilan yang sedang difilter. Kelas ekspor tinggal di `app/Exports/` (satu kelas per laporan); sel teks dari input pengguna dinetralkan dari formula injection memakai `WithCustomValueBinder` (K17); kolom uang berisi angka dengan format angka, bukan teks "Rp" (S4).
3. Laporan Penukaran (/pemilik/laporan-penukaran): filter rentang tanggal; ringkasan: jumlah penukaran terpakai, total poin terpakai; tabel (waktu proses, member, produk, poin, kasir pemroses). Ekspor Excel terpisah dari laporan penjualan, dengan perlindungan K17 yang sama.
4. Semua halaman ini khusus role pemilik.

Batasan: angka harus dihitung dari data transaksi/redemption nyata — dilarang angka contoh/hardcode. Laporan akhir WAJIB disampaikan utuh di akhir sesi mengikuti format P5 SKILL.md (7 butir FINAL REPORT + butir checklist Bagian 7 yang dirujuk gerbang prompt ini, satu per satu dengan bukti perintah dan hasil sebenarnya) — laporan ini diteruskan developer ke peninjau eksternal untuk diverifikasi, jadi tulis apa adanya, termasuk kegagalan dan hal yang belum diuji.
Selesai bila: angka dashboard cocok dengan data transaksi yang dibuat manual untuk pengujian; ekspor Excel kedua laporan terbuka dan isinya sama dengan tampilan filter yang dipilih; ekspor yang memuat nama produk `=1+1` menampilkannya sebagai teks, bukan hasil hitungan (K17); butir checklist Bagian 7 SKILL.md yang relevan (C6, C7, C18) dilaporkan dengan bukti.
Commit: "feat: owner dashboard and sales/redemption reports with Excel export"
```

## Prompt 7B (Sisipan) — Seeder data operasional demo (transaksi & penukaran historis)

> **Model:** utama **Claude Sonnet 5.5 (High)** · cadangan Gemini 4 Argon (High).
> Sisipan atas permintaan developer 30 Nov 2026 — dijalankan sesudah Prompt 7 ter-commit, sebelum Prompt 8. Tujuannya: mengisi database lokal dengan data operasional yang konsisten agar dashboard, kedua laporan, dan ekspor Excel Prompt 7 dapat diverifikasi dengan data sungguhan (ekspor saat ini hanya berisi baris judul karena belum ada transaksi pada rentang tanggalnya).

```
Kamu bekerja pada proyek Laravel "Wulita POS". Baca RANCANGAN.md (aturan poin & level Bagian 5, alur 4.1–4.3, skema Bagian 7) dan SKILL.md (terutama K5, K7, K8, K9, Bagian 6) sebelum menulis kode, lalu tulis rencana file sesuai P2.

Tugas sesi ini — SEEDER DATA OPERASIONAL DEMO (hanya seeder + test-nya; JANGAN mengubah kode fitur apa pun):
1. Buat `database/seeders/DemoOperationalSeeder.php` yang dijalankan manual lewat `php artisan db:seed --class=DemoOperationalSeeder`. Penjagaan lingkungan sama seperti StafSeeder (K7): menolak berjalan bila `app()->isLocal()` bernilai false. Seluruh proses berjalan di dalam SATU DB::transaction — bila pemeriksaan konsistensi di butir 5 gagal, seeder melempar pengecualian dan tidak meninggalkan data setengah jadi.
2. Idempoten dengan sentinel: bila member demo ber-nomor HP `081299990001` sudah ada, seeder berhenti dan mencetak pesan bahwa data operasional demo sudah terpasang (untuk mengulang dari nol: `php artisan migrate:fresh --seed` lalu jalankan seeder ini lagi). Gunakan benih acak tetap (mis. `mt_srand(20261130)`) agar hasil setiap pemasangan dari nol identik dan dapat ditinjau.
3. Data yang dibuat (semua tanggal/waktu zona Asia/Makassar, tersebar 21 hari terakhir termasuk HARI INI beberapa transaksi agar kartu "hari ini" dashboard menyala):
   a. Satu akun kasir demo tambahan `kasir2` (password `password`, khusus lokal) di samping `kasir1` yang sudah ada.
   b. Katalog demo (firstOrCreate berdasarkan nama): ±10 produk kerajinan Gorontalo realistis pada kategori yang ada/dibuat (Kalung, Gelang, Gantungan Kunci, Tas Anyaman) — minimal 3 produk bervarian, minimal 4 produk aktif penukaran poin (harga poin & min_level campuran Bronze/Silver/Gold), stok awal besar (40–120). Foto boleh kosong; tampilan tanpa foto harus tetap rapi.
   c. Enam member demo (nomor HP 081299990001 s/d 081299990006, password `member123`) dengan riwayat belanja yang DIGENERASI KRONOLOGIS hari per hari, bukan diatur manual: jumlah transaksi per member bervariasi (mis. ±38, ±24, ±17, ±12, ±6, ±2) sehingga level akhir mereka campuran Gold/Silver/Bronze yang MUNCUL dari hitungan transaksi, bukan disetel langsung.
   d. Satu shift per kasir per hari aktif (dibuka pagi, ditutup malam; shift kasir1 HARI INI dibiarkan terbuka agar developer bisa langsung bertransaksi).
   e. Transaksi penjualan mengikuti simulasi kronologis yang sama: 1–4 item per transaksi (kuantitas 1–3, snapshot nama/harga dari produk/varian), kode format `TRX-YYYYMMDD-XXXX` unik, ±65% transaksi terkait member demo (sisanya "Umum"), pembayaran ±70% tunai (uang diterima dibulatkan ke atas ke kelipatan 5.000/10.000 dengan kembalian yang benar) dan ±30% QRIS (tanpa kolom uang), status lunas. Stok produk/varian dikurangi mengikuti penjualan di dalam simulasi; susun agar di akhir ada produk berstok ≤ 5 dan satu produk habis (stok 0) untuk daftar "Stok Menipis" dashboard, dan stok tidak pernah negatif.
   f. Poin dihitung PERSIS rumus sistem (floor(total/1000) × pengali level member PADA SAAT transaksi itu, level naik sesudah transaksi yang memicunya): setiap transaksi member menulis point_histories "Poin belanja <kode>" dan memperbarui points_balance, total_transactions, dan level member secara bertahap di dalam simulasi.
   g. Penukaran poin disisipkan pada hari-hari sesudah saldo member mencukupi: ±8 penukaran berstatus terpakai (point_histories negatif "Tukar poin: <nama produk>", stok berkurang 1, user_id = kasir pemroses, processed_at terisi), 3 voucher berstatus menunggu (tanpa catatan poin), dan 1 voucher dibatalkan. Saldo member tidak boleh negatif pada titik mana pun dalam simulasi.
4. Sesudah simulasi, seeder menjalankan pemeriksaan konsistensi dan mencetak ringkasan ke konsol (jumlah produk/member/transaksi/penukaran, rentang tanggal, total omzet): untuk SETIAP member demo — points_balance == jumlah point_histories-nya, level == level dari total_transactions-nya; tidak ada stok negatif; tidak ada saldo negatif.
5. Tulis `tests/Feature/DemoOperationalSeederTest.php` yang menjalankan seeder pada database uji dan membuktikan: transaksi demo ada untuk hari ini dan bulan berjalan; invariant butir 4 berlaku untuk seluruh member demo; penukaran terpakai memiliki catatan poin negatif yang cocok; menjalankan seeder kedua kali adalah no-op (jumlah baris tidak berubah).

Batasan: jangan mengubah DemoSeeder bawaan Prompt 10 yang direncanakan, jangan mengubah kode fitur/migrasi/skema, dan jangan menjalankan seeder ini pada database uji di luar test-nya. Laporan akhir WAJIB disampaikan utuh di akhir sesi mengikuti format P5 SKILL.md (7 butir FINAL REPORT + butir checklist Bagian 7 yang dirujuk gerbang prompt ini, satu per satu dengan bukti perintah dan hasil sebenarnya) — laporan ini diteruskan developer ke peninjau eksternal untuk diverifikasi, jadi tulis apa adanya, termasuk kegagalan dan hal yang belum diuji.
Selesai bila: satu perintah `php artisan db:seed --class=DemoOperationalSeeder` pada database lokal menghasilkan data operasional yang lolos seluruh pemeriksaan konsistensi (ringkasan konsol ditampilkan di laporan); dashboard /pemilik menampilkan angka nyata bukan nol; ekspor Excel laporan penjualan & penukaran berisi baris data sesuai filter; menjalankan seeder kedua kali tidak menggandakan data; butir checklist Bagian 7 SKILL.md yang relevan (C4, C12, C14) dilaporkan dengan bukti.
Commit: "chore: operational demo data seeder for reports verification"
```

## Prompt 7C (Sisipan) — Styling tabel ekspor Excel

> **Model:** utama **Claude Sonnet 5.5 (High)** · cadangan Gemini 4 Argon (High).
> Sisipan atas permintaan developer 30 Nov 2026 — dijalankan sesudah Prompt 7B ter-commit, sebelum Prompt 8. Latar: ekspor Excel Prompt 7 datanya sudah benar dan terproteksi K17, tetapi tampilannya polos — belum ada garis tabel dan baris judul belum berwarna.

```
Kamu bekerja pada proyek Laravel "Wulita POS". Baca SKILL.md (terutama S4, K17, Bagian 2 untuk maatwebsite/excel, dan Bagian 6) sebelum menulis kode, lalu tulis rencana file sesuai P2.

Tugas sesi ini — STYLING EKSPOR EXCEL (hanya menyentuh `app/Exports/SalesReportExport.php`, `app/Exports/RedemptionReportExport.php`, satu tempat styling bersama yang baru bila diperlukan, dan test ekspor yang ada):
1. Terapkan styling tabel yang IDENTIK pada kedua kelas ekspor:
   a. Baris judul (baris 1): isian warna solid `#B45309` (token `--wulita-primary`), huruf tebal berwarna putih `#FFFFFF`, perataan tengah horizontal dan tengah vertikal.
   b. Seluruh rentang tabel (baris judul + semua baris data): garis tepi tipis (`thin`) pada keempat sisi setiap sel, mengikuti garis tabel standar laporan.
   c. Baris data: latar putih polos (tanpa isian warna selang-seling), huruf warna bawaan gelap.
   d. Lebar kolom menyesuaikan isi (auto-size) agar tabel terbaca rapi.
2. Definisikan styling di SATU tempat bersama yang dipakai kedua ekspor (mis. trait/concern bersama) — jangan menyalin blok styling yang sama ke dua kelas.
3. JANGAN mengubah isi, urutan kolom, filter, atau perlindungan yang sudah ada: kolom angka tetap `TYPE_NUMERIC` berformat `#,##0` (S4) dan penetral formula injection `WithCustomValueBinder` (K17) tetap bekerja persis seperti Prompt 7. Seluruh test Prompt 7 harus tetap lulus tanpa dilemahkan.
4. Perluas test ekspor yang ada agar membuktikan styling dari berkas `.xlsx` unduhan asli via `IOFactory::load`: sel judul memiliki isian `#B45309` dan huruf putih tebal; sel data contoh memiliki garis tepi tipis; sel total tetap bertipe numerik; string berawalan `=` tetap bertipe string (K17 tidak regresi).

Batasan: jangan mengubah halaman laporan, dashboard, atau fitur lain; jangan memasang paket baru. Laporan akhir WAJIB disampaikan utuh di akhir sesi mengikuti format P5 SKILL.md (7 butir FINAL REPORT + butir checklist Bagian 7 yang dirujuk gerbang prompt ini, satu per satu dengan bukti perintah dan hasil sebenarnya) — laporan ini diteruskan developer ke peninjau eksternal untuk diverifikasi, jadi tulis apa adanya, termasuk kegagalan dan hal yang belum diuji.
Selesai bila: kedua ekspor menghasilkan tabel bergaris dengan baris judul amber #B45309 berhuruf putih tebal dan isi berlatar putih; test styling + seluruh test lama lulus; developer dapat mengekspor ulang laporan November dan melihat tabelnya berformat; butir checklist Bagian 7 SKILL.md yang relevan (C6, C11, C12, C14) dilaporkan dengan bukti.
Commit: "feat: styled Excel report exports"
```

## Prompt 8 — Kelengkapan area member

> **Model:** utama **Claude Sonnet 5.5 (High)** · cadangan Gemini 4 Argon (High).

```
Kamu bekerja pada proyek Laravel "Wulita POS". Baca RANCANGAN.md: fitur pelanggan Bagian 3.3; dan SKILL.md terutama K1, K2, dan Bagian 4D (layar member). Tulis rencana file sesuai P2.

Tugas sesi ini — melengkapi area /member yang sudah memiliki Beranda, Katalog, dan Penukaran:
1. Halaman Riwayat Transaksi member: daftar transaksi milik member yang login (kode, waktu, total, poin yang didapat), klik membuka rincian itemnya (snapshot nama/harga/jumlah dari transaction_items). Member hanya dapat melihat transaksinya sendiri — tegakkan di server berdasarkan member yang login, bukan parameter URL (K2 SKILL.md).
2. Halaman Riwayat Poin member: daftar point_histories miliknya (waktu, keterangan, +/−) dengan saldo berjalan yang dapat diverifikasi, urut terbaru dulu.
3. Beranda member disempurnakan: kartu level dengan warna per level (bronze/silver/gold) persis tabel lencana level 4A SKILL.md, saldo poin, total transaksi, progres menuju level berikutnya, dan daftar voucher menunggu miliknya (tautan cepat ke halaman penukaran).
4. Uji akses silang: member tidak dapat membuka halaman member lain, area kasir, maupun area pemilik.

Batasan: area member tetap read-only kecuali membuat/membatalkan voucher (sudah ada dari Prompt 6). Laporan akhir WAJIB disampaikan utuh di akhir sesi mengikuti format P5 SKILL.md (7 butir FINAL REPORT + butir checklist Bagian 7 yang dirujuk gerbang prompt ini, satu per satu dengan bukti perintah dan hasil sebenarnya) — laporan ini diteruskan developer ke peninjau eksternal untuk diverifikasi, jadi tulis apa adanya, termasuk kegagalan dan hal yang belum diuji.
Selesai bila: member melihat riwayat transaksi & poinnya sendiri dengan angka yang cocok dengan sisi kasir/pemilik; upaya membuka data member lain ditolak; butir checklist Bagian 7 SKILL.md yang relevan (C2, C15) dilaporkan dengan bukti.
Commit: "feat: member transaction and point history pages"
```

## Prompt 9 — Tahap 2: QR member & pemindaian QR di kasir

> **Model:** utama **Claude Sonnet 5.5 (High)** · cadangan Gemini 4 Argon (High).

```
Kamu bekerja pada proyek Laravel "Wulita POS". Baca RANCANGAN.md: aturan identitas Bagian 5 butir 9 dan pentahapan Bagian 8 (Tahap 2); dan SKILL.md terutama Bagian 2 (syarat simple-qrcode & html5-qrcode) dan K12. Tulis rencana file sesuai P2.

Prasyarat: seluruh alur berbasis nomor HP dan kode teks SUDAH berjalan (Prompt 2, 4, 6). Sesi ini hanya menambahkan lapisan QR di atas alur yang sama — dilarang mengubah aturan bisnis atau menghapus jalan manual.

Tugas sesi ini — QR:
1. QR member: di Beranda member, tampilkan QR Code (paket simple-qrcode yang sudah terpasang, keluaran SVG saja) yang isinya HANYA member_code member tersebut, untuk ditunjukkan ke kasir. Pemilik juga dapat melihat QR member dari halaman daftar member.
2. Pemindaian di kasir memakai paket npm html5-qrcode sesuai syarat Bagian 2 SKILL.md: diimpor dari modul `resources/js/modules/qr-scanner.js` yang hanya dimuat di halaman pemindaian lewat `@vite` dan terdaftar pada `input` di vite.config.js (BUKAN lewat CDN dan BUKAN dari app.js global); wadah pemindai memakai `wire:ignore`; kamera hanya diaktifkan bila `window.isSecureContext` bernilai true (HTTPS/localhost) — di luar itu tampilkan pesan "Kamera hanya bisa dipakai lewat HTTPS. Ketik kode secara manual." dan fokuskan input manual:
   a. Pada layar transaksi penjualan: tombol "Scan QR Member" membuka pemindai kamera; hasil scan (member_code) mengaitkan member persis seperti pencarian nomor HP. Bila kamera ditolak/gagal, kolom nomor HP tetap berfungsi seperti sebelumnya.
   b. Pada layar penukaran kasir: tombol "Scan QR Voucher" memindai QR voucher dan memuat redemption seperti input kode manual.
3. Tangani izin kamera dengan pesan Bahasa Indonesia yang jelas bila akses kamera ditolak; jangan biarkan halaman rusak. QR yang ditampilkan sistem selalu hitam di atas putih dengan margin cukup (syarat Bagian 2 SKILL.md) agar terbaca pemindai.

Batasan: hasil akhir pemindaian harus melewati validasi server yang sama dengan jalan manual (member/voucher dicari ulang di database; jangan percaya data dari QR selain kodenya). Laporan akhir WAJIB disampaikan utuh di akhir sesi mengikuti format P5 SKILL.md (7 butir FINAL REPORT + butir checklist Bagian 7 yang dirujuk gerbang prompt ini, satu per satu dengan bukti perintah dan hasil sebenarnya) — laporan ini diteruskan developer ke peninjau eksternal untuk diverifikasi, jadi tulis apa adanya, termasuk kegagalan dan hal yang belum diuji.
Selesai bila: member dapat dikaitkan ke transaksi lewat scan QR member; voucher dapat dimuat lewat scan QR voucher; kedua jalan manual (nomor HP & kode teks) tetap berfungsi penuh, termasuk pada halaman tanpa kamera atau di luar HTTPS; butir checklist Bagian 7 SKILL.md yang relevan (C6, C10) dilaporkan dengan bukti.
Commit: "feat: member QR and cashier QR scanning (phase 2)"
```

## Prompt 10 — Data demo (seeder) & uji ujung-ke-ujung

> **Model:** utama **Claude Sonnet 5.5 (High)** · cadangan Gemini 4 Argon (High).

```
Kamu bekerja pada proyek Laravel "Wulita POS". Baca ulang RANCANGAN.md dan SKILL.md seluruhnya sebelum sesi ini, lalu tulis rencana file sesuai P2.

Tugas sesi ini — DATA DEMO & PENYEGARAN AKHIR:
1. DemoSeeder (idempotent, dapat dijalankan berulang tanpa duplikasi — gunakan updateOrCreate/firstOrCreate berdasarkan kunci unik): 3 kategori kerajinan (mis. Anyaman, Rajut, Akses Kayu — sesuaikan dengan produk Wulita), minimal 12 produk realistis kerajinan Gorontalo dengan harga & stok masuk akal, minimal 3 produk bervarian, minimal 3 produk aktif sebagai penukaran poin dengan harga poin & min_level bervariasi (satu bronze, satu silver, satu gold). Foto produk: gunakan file placeholder yang sudah ada di proyek bila ada; bila tidak ada, produk demo boleh tanpa foto dan tampilan harus tetap rapi tanpa gambar rusak.
2. Akun demo: pemilik (username pemilik, password password), kasir1 (password password), dan 3 member demo dengan nomor HP 081200000001/2/3 (password: member123) pada level berbeda — atur total_transactions & riwayat poin awal member demo AGAR KONSISTEN dengan levelnya (bronze 3 transaksi, silver 15, gold 35) dan buat catatan point_histories awal bertanda "Saldo awal demo" sejumlah saldo awalnya (mis. bronze 120, silver 480, gold 1500) supaya saldo selalu sama dengan jumlah riwayat poinnya. Seluruh kata sandi demo di sesi ini KHUSUS lokal/presentasi, tidak untuk produksi (K7 SKILL.md) — DemoSeeder tunduk pada penjagaan lingkungan yang sama seperti StafSeeder Prompt 0 (menolak berjalan di luar lingkungan lokal).
3. Perbaiki DemoSeeder agar `php artisan migrate:fresh --seed` menghasilkan seluruh keadaan demo dalam satu perintah.
4. Susun daftar uji ujung-ke-ujung di file UJI-DEMO.md: langkah-langkah skenario presentasi berurutan (buka shift → transaksi tunai member → transaksi QRIS umum → member membuat voucher → kasir memproses penukaran → cek stok & saldo → pemilik membuka dashboard & mengekspor kedua laporan), masing-masing dengan hasil yang diharapkan. Jangan mengubah kode fitur di sesi ini kecuali perbaikan kecil yang ditemukan saat menyusun skenario — laporkan setiap perbaikan.

Batasan: jangan menambah fitur baru di sesi ini. Laporan akhir WAJIB disampaikan utuh di akhir sesi mengikuti format P5 SKILL.md (7 butir FINAL REPORT + butir checklist Bagian 7 yang dirujuk gerbang prompt ini, satu per satu dengan bukti perintah dan hasil sebenarnya) — laporan ini diteruskan developer ke peninjau eksternal untuk diverifikasi, jadi tulis apa adanya, termasuk kegagalan dan hal yang belum diuji.
Selesai bila: dari database kosong, satu perintah migrate:fresh --seed menghasilkan demo yang lengkap dan konsisten; seluruh skenario UJI-DEMO.md dapat dijalankan tanpa error; butir checklist Bagian 7 SKILL.md yang relevan (C12, C14) dilaporkan dengan bukti.
Commit: "chore: demo seeder and end-to-end demo checklist"
```

## Prompt 10B (Sisipan) — Manajemen akun kasir oleh pemilik

> **Model:** utama **Claude Sonnet 5.5 (High)** · cadangan Gemini 4 Argon (High).
> **Alasan sisipan:** RANCANGAN.md §3.1 butir 6 mewajibkan "Manajemen akun kasir: tambah/nonaktifkan akun kasir", tetapi halaman `/pemilik/akun-kasir` masih berupa placeholder sejak fondasi dan belum tercakup Prompt 1–10 (temuan tercatat pada laporan Prompt 8, 9, dan 10). Sisipan ini menutup celah fitur tersebut SEBELUM Prompt 11 (poles) dan Prompt 12 (audit akhir), agar gerbang Prompt 12 dapat memverifikasi seluruh fitur RANCANGAN.md tanpa kecuali.

```
Kamu bekerja pada proyek Laravel "Wulita POS". Baca ulang RANCANGAN.md dan SKILL.md seluruhnya sebelum sesi ini, lalu tulis rencana file sesuai P2.

Tugas sesi ini — MANAJEMEN AKUN KASIR (RANCANGAN.md §3.1 butir 6), menggantikan halaman placeholder `/pemilik/akun-kasir` yang ada:
1. Halaman Livewire kelas di area pemilik pada rute `/pemilik/akun-kasir` yang sudah ada (ganti isi placeholder-nya): daftar seluruh akun berperan kasir (nama, username, status aktif/nonaktif, waktu dibuat) dengan paginasi server bila daftarnya panjang, memakai komponen `x-ui.*` dan pola halaman manajemen yang sudah ada (daftar member/kasir lain di proyek ini).
2. Tambah akun kasir: form nama, username, kata sandi (beserta konfirmasi kata sandi) — validasi server Bahasa Indonesia (K3): username wajib unik di antara seluruh akun staf dan mengikuti pola username yang sudah berlaku untuk akun staf di proyek ini; kata sandi mengikuti aturan panjang minimum yang sudah berlaku untuk akun staf; kata sandi tersimpan ter-hash lewat cast model yang sudah ada (K18). Akun yang baru dibuat langsung dapat masuk lewat `/login` terpadu.
3. Nonaktifkan/Aktifkan akun kasir: pemilik dapat menonaktifkan dan mengaktifkan kembali akun kasir (akun TIDAK dihapus — riwayat shift & transaksi kasir harus tetap utuh). Akun nonaktif tidak dapat masuk dan ditolak pada area kasir sebagaimana perilaku `is_active` yang sudah teruji. Penonaktifan DITOLAK dengan pesan Bahasa Indonesia yang jelas bila kasir tersebut sedang memiliki shift terbuka (shift harus ditutup dulu).
4. Batasan keras: halaman ini HANYA mengelola akun berperan kasir — akun pemilik tidak tampil dan tidak dapat diubah dari halaman ini; pemilik tidak dapat menonaktifkan akunnya sendiri dari halaman mana pun; tidak ada penghapusan akun.
5. Otorisasi berlapis (K1, K2): hanya pemilik aktif yang dapat membuka halaman dan menjalankan setiap aksi (authorize di baris pertama setiap metode publik, mengikuti pola Policy yang sudah ada di proyek); kasir, member, pemilik nonaktif, dan tamu ditolak.
6. Feature test lengkap dengan nama test sisi DITOLAK (K15): pemilik membuat kasir baru dan kasir itu terbukti dapat login; username ganda ditolak; kasir nonaktif tidak dapat login/ditolak area kasir dan dapat diaktifkan kembali; penonaktifan kasir bershift terbuka ditolak tanpa mengubah status; akun pemilik tidak muncul di daftar; kasir/member/tamu ditolak membuka halaman maupun menjalankan aksi Livewire-nya.

Batasan: jangan mengubah mekanisme login terpadu, StafSeeder, atau DemoSeeder; jangan menambah peran baru. Laporan akhir WAJIB disampaikan utuh di akhir sesi mengikuti format P5 SKILL.md (7 butir FINAL REPORT + butir checklist Bagian 7 yang dirujuk gerbang prompt ini, satu per satu dengan bukti perintah dan hasil sebenarnya) — laporan ini diteruskan developer ke peninjau eksternal untuk diverifikasi, jadi tulis apa adanya, termasuk kegagalan dan hal yang belum diuji.
Selesai bila: pemilik dapat menambah akun kasir baru yang langsung dapat login, menonaktifkan kasir (yang kemudian tidak dapat login) dan mengaktifkannya kembali, penonaktifan kasir bershift terbuka ditolak dengan pesan Bahasa Indonesia, akun pemilik tidak terkelola dari halaman ini, dan seluruh test sisi DITOLAK lulus; butir checklist Bagian 7 SKILL.md yang relevan (C2, C3, C6, C9, C14) dilaporkan dengan bukti.
Commit: "feat: owner cashier account management"
```

## Prompt 11 — Poles akhir & kesiapan presentasi

> **Model:** utama **Claude Sonnet 5.5 (High)** · cadangan Gemini 4 Argon (High).

```
Kamu bekerja pada proyek Laravel "Wulita POS". Sesi ini adalah poles akhir; jangan menambah fitur. Baca ulang SKILL.md Bagian 4, 4E, dan 5 sebelum mulai, lalu tulis rencana file sesuai P2.

Tugas sesi ini:
1. Konsistensi UI: periksa semua halaman ketiga area (pemilik/kasir/member) memakai token tema yang sama (Poppins, #B45309, #FCF9F1, #2D241E), judul halaman Bahasa Indonesia, dan pesan error/validasi Bahasa Indonesia. Samakan bentuk tabel, tombol, dan lencana level di semua tempat. Semua halaman memakai komponen `x-ui.*` yang sama — tidak ada tombol/input/tabel/dialog mentah di luar folder komponen (perintah periksa 4D SKILL.md kosong atau terjustifikasi per temuan).
2. Keadaan kosong (empty state) yang sopan — memakai `x-ui.empty-state` (kalimat spesifik + satu aksi, S7) — untuk: katalog tanpa produk, riwayat tanpa data, laporan tanpa hasil filter, daftar stok menipis kosong.
3. Responsif & optimasi sesuai SKILL.md 4E dan Bagian 5: uji lebar R2 (390, 768, 834, 1280, 1440) — tidak ada scroll horizontal di luar pembungkus tabel (cek konsol R7 bernilai true di semua lebar uji), layar kasir lolos cek 1280×720 (panel, total, tombol Bayar selalu terlihat), area member lolos cek 360×640; uji CPU 4× + Slow 4G pada login, kasir, dan katalog (5B-8); jalankan Lighthouse mode mobile pada halaman login & katalog dan laporkan skor Performance & Accessibility yang sebenarnya (target ≥ 90, 5E-8) — jangan mengklaim tercapai tanpa angka.
4. README.md proyek: tulis ringkasan sistem, stack, cara instalasi singkat (mengacu panduan instalasi), akun demo, dan daftar fitur per aktor — bahan pendukung laporan.
5. Jalankan seluruh skenario UJI-DEMO.md sekali lagi dan laporkan hasilnya apa adanya, termasuk bila ada yang gagal.
6. Jalankan pemeriksaan akhir SKILL.md dan laporkan hasil sebenarnya per perintah: `vendor/bin/pint --dirty --test`, `php artisan test`, `npm run build`, perintah grep pemeriksaan 4A (warna di luar token) dan 4B (larangan AI-slop), serta checklist Bagian 7 (C1–C22) satu per satu untuk cakupan seluruh proyek. Laporan akhir WAJIB disampaikan utuh di akhir sesi mengikuti format P5 SKILL.md (7 butir FINAL REPORT + butir checklist Bagian 7 yang dirujuk gerbang prompt ini, satu per satu dengan bukti perintah dan hasil sebenarnya) — laporan ini diteruskan developer ke peninjau eksternal untuk diverifikasi, jadi tulis apa adanya, termasuk kegagalan dan hal yang belum diuji.

Selesai bila: tidak ada halaman dengan teks Inggris bawaan template yang tertinggal di UI utama, tidak ada gambar rusak, laporan hasil uji disampaikan, dan seluruh perintah periksa butir 6 dilaporkan apa adanya.
Commit: "chore: final polish and README"
```

## Prompt 11B (Sisipan) — Penyegaran visual tema pasir pesisir, grid produk kasir diperbesar, dropdown & popup kustom

> **Model:** utama **Claude Sonnet 5.5 (High)** · cadangan Gemini 4 Argon (High).
> **Alasan sisipan:** Umpan balik langsung developer 2026-11-30 19:40 disertai tangkapan layar layar transaksi kasir: (1) daftar produk di layar kasir tampil terlalu kecil dan baris item keranjang terpotong; (2) dropdown dan popup bawaan browser harus diganti komponen kustom bertema; (3) tampilan keseluruhan dinilai kaku — perpaduan garis form dan latar belum menyatu — dan developer meminta arah tema **pantai pasir pesisir** yang elegan, cantik, dan modern untuk SEMUA halaman, dengan UI/UX sebagai prioritas utama. Sisipan ini dijalankan SESUDAH Prompt 11 dan SEBELUM Prompt 12, agar audit akhir menilai tampilan final.

```
Kamu bekerja pada proyek Laravel "Wulita POS". Baca ulang RANCANGAN.md dan SKILL.md seluruhnya sebelum sesi ini, lalu tulis rencana file sesuai P2.

Tugas sesi ini — PENYEGARAN VISUAL & UX (tanpa mengubah logika bisnis, hitungan uang/stok/poin, rute, maupun otorisasi):

1. GRID PRODUK KASIR DIPERBESAR (prioritas utama, dari tangkapan layar developer): kartu produk pada layar transaksi kasir dibuat terasa besar dan mudah dipindai — atur grid dengan lebar kartu minimum ±200px sehingga kolom tidak dipadatkan (maksimal 3–4 kolom pada lebar panel kasir), nama produk berukuran dasar semibold dan tidak terpotong menyakitkan (line-clamp 2 diperbolehkan), harga tampil lebih menonjol dari teks stok, dan area gambar dibuat proporsional (rasio ±4:3; bila produk tanpa foto, tile ikon ringkas tidak boleh memakan lebih dari ±40% tinggi kartu). Perbaiki juga baris item keranjang yang pada tangkapan layar TERPOTONG di tepi bawah wadahnya: tombol stepper jumlah (− / +) dan harga baris harus selalu terlihat utuh, daftar keranjang memakai scroll internal yang tidak memotong item, dan panel pembayaran (Total, metode, Bayar) tetap selalu terlihat pada 1280×720 dengan 10 item keranjang (gerbang Prompt 4 tetap berlaku).

2. DROPDOWN KUSTOM: ganti tampilan dropdown bawaan browser di seluruh aplikasi dengan komponen dropdown kustom bertema Wulita — kembangkan `x-ui.select` menjadi dropdown berbasis Alpine (tombol pemicu bertema + panel daftar pilihan bertema, dapat dioperasikan dengan keyboard: panah atas/bawah, Enter, Esc, dan tetap terikat pada `wire:model`/form persis seperti `<select>` sebelumnya, termasuk pesan validasi per kolom). Sesudah sesi ini tidak ada lagi tampilan `<select>` bawaan Chrome yang terlihat di halaman mana pun (pemilik, kasir, member, publik).

3. POPUP KUSTOM & HAPUS SISA TAMPILAN BAWAAN: audit seluruh `resources/` dan `public/` — tidak boleh ada dialog bawaan browser (`alert(`, `confirm(`, `prompt(` dalam kode aplikasi); seluruh konfirmasi memakai `<x-ui.confirm-modal>` yang sudah ada dan seluruh pemberitahuan memakai `<x-ui.alert>` atau pola toast bertema yang konsisten dengan sistem yang sudah ada. Termasuk dalam butir ini: warna progress bar Livewire pada `config/livewire.php` diganti dari biru bawaan `#2299dd` menjadi warna primer Wulita `#B45309`.

4. TEMA PASIR PESISIR (coastal sand) UNTUK SEMUA HALAMAN: sesuaikan NILAI token pada `tokens.css` (dilarang menyebar hex liar per berkas — aturan 4A tetap berlaku) ke arah palet pasir pantai yang hangat dan lembut: latar pasir sangat muda, permukaan putih hangat, garis tepi bernuansa pasir yang menyatu lembut dengan latar (tidak kaku dan tidak kontras kasar), isian form berlatar lembut dengan garis halus, jarak antar elemen lebih lega dan konsisten, serta pola latar `pola-pos` tetap halus. Warna primer identitas Wulita (amber `#B45309`) TIDAK diganti — hanya paduan di sekitarnya yang dilembutkan; aksen pendukung bernuansa pesisir hanya boleh ditambah sebagai token baru yang terdokumentasi di `tokens.css`. Terapkan hasilnya secara konsisten ke seluruh halaman ketiga area + publik + login. Khusus halaman login: tambahkan tombol/tautan bertema yang jelas terlihat untuk kembali melihat katalog publik (mis. berlabel "Lihat Katalog"), agar pengunjung yang membuka halaman login dapat kembali menelusuri katalog tanpa masuk dulu — tautan mengarah ke katalog publik `/` dan tampil konsisten dengan tema baru. WAJIB: setiap pasangan warna teks/latar yang berubah diukur ulang dengan rumus luminansi relatif WCAG dan seluruh teks tetap lolos AA ≥ 4,5:1 (C21) — laporkan tabel pengukurannya; bila sebuah paduan baru tidak lolos, gelapkan/terangkan tokennya sampai lolos. Perhatian khusus latar halaman tamu: latar berpola halus pada halaman login dan pendaftaran saat ini HILANG dan hanya menyisakan krem polos (pola `pola-pos` pada layout tamu terverifikasi tampil pada 2026-11-27 dan kini tidak muncul lagi) — pulihkan lapisan pola latar halus tersebut pada layout tamu sebagai bagian dari tema pasir pesisir, dengan kehalusan yang sama atau lebih lembut dari sebelumnya, dan pastikan pola itu benar-benar ter-render di halaman login maupun pendaftaran (periksa hasil akhirnya, bukan hanya keberadaan kelas CSS-nya). Ilustrasi dekoratif merek (pola latar, pemisah, dan ilustrasi keadaan kosong di `public/images/elemen/`) serta warna grafik dashboard (yang membaca token CSS) wajib diperiksa keserasiannya dengan palet baru dan disesuaikan bila bertabrakan.

5. KEBERSIHAN KECIL: hapus dua berkas placeholder yatim `resources/views/management/placeholder.blade.php` dan `resources/views/cashier/placeholder.blade.php` (sudah tidak dirujuk rute mana pun — verifikasi dulu dengan pencarian referensi). Konversi font Poppins dari TTF ke woff2 bila perkakas konversi tersedia lewat npm; bila konversi gagal atau perkakas tidak tersedia, laporkan apa adanya tanpa memaksakan.

6. VERIFIKASI VISUAL NYATA KALI INI: developer membuka Google Chrome dengan remote debugging aktif sebelum sesi berjalan. Jalankan pemeriksaan C15 yang sebenarnya (lebar 390, 768, 1280; layar kasir 1280×720; area member 360×640; evaluasi konsol `document.documentElement.scrollWidth <= document.documentElement.clientWidth`) dan laporkan hasil sebenarnya per lebar. Selagi DevTools terhubung, jalankan sekalian pengukuran C19 (throttling CPU 4× + Slow 4G pada halaman login, kasir, dan katalog) dan C22 (Lighthouse mode mobile pada halaman login & katalog, target Performance & Accessibility ≥ 90) dan laporkan angka sebenarnya — dua butir ini berutang sejak Prompt 2 dan harus tertutup sebelum Prompt 12. Bila DevTools ternyata tetap tidak aktif, laporkan `not tested` secara eksplisit sesuai P4 — jangan mengklaim lolos dari pemeriksaan statis.

Batasan: jangan mengubah Action, Service, Policy, model, migrasi, atau hitungan apa pun; perubahan hanya pada lapisan tampilan (token CSS, komponen `x-ui.*`, Blade, konfigurasi tampilan Livewire, dan penghapusan dua berkas placeholder pada butir 5). Laporan akhir WAJIB disampaikan utuh di akhir sesi mengikuti format P5 SKILL.md (7 butir FINAL REPORT + butir checklist Bagian 7 yang dirujuk gerbang prompt ini, satu per satu dengan bukti perintah dan hasil sebenarnya) — laporan ini diteruskan developer ke peninjau eksternal untuk diverifikasi, jadi tulis apa adanya, termasuk kegagalan dan hal yang belum diuji.
Selesai bila: grid produk kasir terbukti lebih besar dan baris keranjang tidak terpotong (cek visual C15 pada butir 6), tidak ada dropdown/popup bawaan browser yang tersisa (pemeriksaan `alert(`/`confirm(`/`prompt(` bersih dan progress bar Livewire berwarna primer Wulita), tema pasir pesisir terpasang konsisten di semua halaman dengan tabel kontras WCAG yang tetap lolos AA, dan seluruh suite test tetap lulus tanpa satu pun test lama dilonggarkan; butir checklist Bagian 7 SKILL.md yang relevan (C7, C8, C9, C11, C12, C15, C19, C21, C22) dilaporkan dengan bukti.
Commit: "feat: coastal sand visual refresh, larger cashier grid, custom dropdowns and popups"
```

## Prompt 12 — Pengujian akhir: E2E, hak akses, keamanan & kesiapan rilis

> **Model:** utama **Claude Opus 5.5 (High)** · cadangan Claude Sonnet 5.5 (High), lalu Gemini 4 Argon (High) bila keduanya tidak tersedia.

```
Kamu bekerja pada proyek Laravel "Wulita POS". Sesi ini adalah gerbang akhir sebelum sistem dinyatakan siap terbit/demo — BUKAN sesi fitur. Baca RANCANGAN.md dan SKILL.md seluruhnya (terutama P4, P10, K1–K18, dan checklist Bagian 7), ditambah UJI-DEMO.md, lalu tulis rencana file sesuai P2.

Tugas sesi ini — AUDIT AKHIR, kerjakan berurutan dan laporkan angka sebenarnya (P4 — dilarang mengarang atau membulatkan hasil):
1. Suite otomatis penuh: jalankan `php artisan test` pada database uji MySQL `wulita_pos_test` (bukan SQLite, bukan database kerja), `vendor/bin/pint --dirty --test`, dan `npm run build`. Laporkan jumlah lulus/gagal apa adanya. Test yang gagal TIDAK boleh dihapus atau dilonggarkan — catat sebagai temuan.
2. E2E dari nol: pada database LOKAL kosong, jalankan `php artisan migrate:fresh --seed` (sebutkan nama databasenya, P10), lalu jalankan SELURUH skenario UJI-DEMO.md langkah demi langkah dan catat lulus/gagal per langkah. Tambahkan skenario tepi berikut dan uji juga: (a) transaksi multi-item yang item terakhirnya kurang stok → seluruh transaksi batal dan stok item lain tidak berubah; (b) klik ganda tombol Bayar → hanya satu transaksi tercatat; (c) voucher yang sama diproses dua kali → pemrosesan kedua ditolak; (d) saldo member berkurang di antara pembuatan dan pemrosesan voucher sampai tidak cukup → pemrosesan ditolak dan stok tidak berubah; (e) dua pembelian berebut stok terakhir → tepat satu yang berhasil dan stok tidak pernah negatif.
3. Uji hak akses (K15): susun matriks peran × aksi (pemilik, kasir, member, tamu) untuk semua rute & aksi Livewire utama, lalu UJI sisi ditolaknya satu per satu — tamu diarahkan ke login; kasir membuka area pemilik → 403; pemilik membuka layar transaksi kasir → 403; member membuka area staf → ditolak; member menebak URL data member lain → 403/404; setiap aksi Livewire diperiksa memanggil authorize (K1). Setiap sel yang lolos tanpa hak adalah temuan kritis.
4. Uji keamanan K1–K18 satu per satu dengan bukti, minimal: percobaan SQL injection pada semua kolom pencarian (K4); XSS lewat nama produk & nama member yang dirender di ketiga area (K6); mass assignment — kirim kolom role/points_balance/stock lewat form dan properti Livewire (K5/K2); unggahan .svg, .php, .jpg berisi teks, dan berkas 2,1 MB (K11); rate limit login staf & member serta pencarian sensitif (K12); harga/total palsu dari klien pada pembayaran (K16); ekspor Excel yang memuat nama `=1+1` (K17); sesi — ID sesi berubah sesudah login dan halaman terlindungi terkunci sesudah logout (K18); halaman error tidak membocorkan stack trace/query/path server dan berbahasa Indonesia (K14); perintah periksa rahasia K7 pada repo.
5. Gerbang UI & optimasi proyek penuh: checklist Bagian 7 butir C15–C22 untuk halaman login, katalog member, layar kasir, dan dashboard — lebar uji R2, cek konsol R7, uji data terpanjang (5A-2), thumbnail & lazy loading (5B-3/5B-4), hitungan query daftar 5 vs 50 baris (5E-4), CPU 4× + Slow 4G (5B-8), dan skor Lighthouse mobile halaman login & katalog dengan angka sebenarnya (5E-8).
6. Kesiapan rilis: susun daftar periksa produksi dan verifikasi satu per satu — `.env` produksi berisi APP_ENV=production, APP_DEBUG=false, SESSION_SECURE_COOKIE=true, SESSION_HTTP_ONLY=true, dan APP_URL yang benar; TIDAK ada akun/kata sandi demo yang aktif di produksi (penjagaan lingkungan StafSeeder & DemoSeeder utuh, K7); `storage:link` dan build aset produksi berjalan; migrasi di server memakai `php artisan migrate` (BUKAN fresh/refresh, P10) sesudah cadangan database dibuat, dan rencana rollback-nya tertulis; halaman error 403, 404, 419, 429, 500, 503 tampil berbahasa Indonesia.
7. Tulis seluruh hasil ke file `LAPORAN-UJI-AKHIR.md` di root proyek: angka suite otomatis, hasil E2E per langkah (termasuk skenario tepi), matriks hak akses beserta hasil ujinya, hasil uji keamanan per kode K, hasil gerbang C15–C22, daftar periksa rilis, dan daftar temuan bertingkat keparahan (kritis/tinggi/sedang/rendah). Akhiri laporan dengan keputusan GO atau NO-GO beserta alasannya: GO hanya bila tidak ada temuan kritis & tinggi yang terbuka.

Batasan: JANGAN menambah fitur. Perbaikan di sesi ini hanya untuk temuan kritis & tinggi, dikerjakan satu per satu dengan laporan risiko sebelumnya (P3) dan diuji ulang sesudah diperbaiki; temuan sedang/rendah dicatat sebagai tindak lanjut dan tidak diperbaiki diam-diam. Laporan akhir WAJIB disampaikan utuh di akhir sesi mengikuti format P5 SKILL.md (7 butir FINAL REPORT + butir checklist Bagian 7 yang dirujuk gerbang prompt ini, satu per satu dengan bukti perintah dan hasil sebenarnya) dan menunjuk ke LAPORAN-UJI-AKHIR.md — laporan ini diteruskan developer ke peninjau eksternal untuk diverifikasi, jadi tulis apa adanya, termasuk kegagalan dan hal yang belum diuji.
Selesai bila: LAPORAN-UJI-AKHIR.md ada dan lengkap dengan bukti per butir; matriks hak akses terisi hasil uji nyata; keputusan GO/NO-GO tertulis dengan alasan; seluruh temuan kritis & tinggi berstatus diperbaiki-dan-diuji-ulang, atau menjadi alasan NO-GO.
Commit: "test: final E2E, access and security audit with release report"
```

## Prompt 11C (Sisipan) — Penyeimbangan ulang layout layar transaksi kasir: produk lebih ringkas, keranjang lebih lebar

> **Model:** utama **Claude Sonnet 5.5 (High)** · cadangan Gemini 4 Argon (High).
> **Alasan sisipan:** Revisi visual pasca-GO atas umpan balik developer 2026-12-01 disertai tangkapan layar sesudah Prompt 11B: kartu produk kini besar dan terbaca serta baris keranjang tidak terpotong lagi, TETAPI daftar produk masih harus di-scroll panjang (hanya ±6 dari 12 produk terlihat) dan daftar transaksi (keranjang) diminta lebih lebar dan lega agar produk yang dibeli pelanggan terlihat penuh oleh kasir tanpa banyak scroll. Sisipan ini HANYA menyeimbangkan layout layar transaksi kasir — keputusan GO Prompt 12 untuk fungsi & keamanan tidak berubah, dan seluruh suite test wajib tetap lulus tanpa pelonggaran.

```
Kamu bekerja pada proyek Laravel "Wulita POS". Baca ulang RANCANGAN.md dan SKILL.md seluruhnya sebelum sesi ini, lalu tulis rencana file sesuai P2.

Tugas sesi ini — PENYEIMBANGAN LAYOUT LAYAR TRANSAKSI KASIR (`/kasir/transaksi`) agar scroll berkurang dan isi lebih terlihat penuh (tanpa mengubah logika bisnis, hitungan, rute, otorisasi, maupun ukuran huruf nama/harga produk yang ditetapkan Prompt 11B):

1. KARTU PRODUK LEBIH RINGKAS SECARA VERTIKAL (bukan huruf lebih kecil): padatkan tinggi kartu lewat jarak dan tile, bukan tipografi — kurangi padding kartu dan jarak antar kartu (gap lebih rapat), tile tanpa foto tetap ringkas (`h-16` atau lebih ramping), nama produk tetap `text-base font-semibold` line-clamp 2 dan harga tetap menonjol seperti hasil Prompt 11B. Target terukur: pada viewport 1280×720, grid produk menampilkan minimal 3 baris penuh (±9 produk) tanpa scroll pada area grid; pada layar lebar (2xl) grid menjadi 4 kolom. Kolom produk mendapat porsi layout lebih lebar daripada panel samping (panel samping berlebar tetap ±400–430px pada xl, sisa ruang untuk area produk).

2. DAFTAR TRANSAKSI (KERANJANG) LEBIH LEBAR & LEGA: lebarkan panel samping sesuai butir 1 dan padatkan baris item keranjang secara vertikal (padding baris lebih rapat, stepper dan harga baris tetap sebaris dan utuh dengan `shrink-0` seperti Prompt 11B) sehingga pada 1280×720 minimal 4 item keranjang beserta baris Subtotal terlihat tanpa scroll internal keranjang; area scroll internal keranjang tetap ada untuk item ke-5 dan seterusnya. Bila perlu, rapatkan jarak vertikal panel Member (Opsional) agar ruang keranjang bertambah, tanpa menghapus fungsi apa pun.

3. GERBANG LAMA TETAP BERLAKU: pada 1280×720 halaman tidak scroll (layout `h-dvh` dipertahankan), blok pembayaran (Total Bayar, pilihan Tunai/QRIS, Uang Diterima, Kembalian, tombol Bayar) selalu terlihat penuh, tidak ada scroll horizontal, target sentuh tombol stepper dan Bayar tetap ≥ 44px, dan tidak ada teks yang mengecil di bawah ukuran Prompt 11B.

4. TANPA REGRESI: hanya token dan kelas layout yang berubah (tidak ada hex liar, tidak ada perubahan nilai token warna — bila nilai token terpaksa berubah, ukur ulang kontras WCAG dan laporkan); dropdown kustom dan ketiadaan dialog bawaan browser dari Prompt 11B tetap utuh; seluruh suite test lulus tanpa satu pun test lama dihapus/dilonggarkan; perluas `CoastalSandVisualRefreshTest` atau buat test baru yang mengunci kelas layout hasil sesi ini (jumlah kolom grid, lebar panel, kerapatan kartu) sebagaimana pola Prompt 11B.

5. VERIFIKASI VISUAL: bila Chrome remote debugging aktif, jalankan pemeriksaan C15 nyata khusus `/kasir/transaksi` pada 1280×720 dan laporkan hasil sebenarnya (jumlah produk terlihat tanpa scroll, jumlah item keranjang terlihat, nilai konsol `scrollWidth <= clientWidth`); bila tidak aktif, laporkan `not tested` secara eksplisit sesuai P4 dan tulis langkah uji manual developer untuk menghitungnya sendiri.

Batasan: perubahan hanya pada berkas tampilan layar transaksi kasir dan layout kasir (Blade komponen ProductGrid, CartPanel, MemberPicker, PaymentPanel, layout kasir, dan seperlunya `components.css`/`tokens.css` untuk jarak) — jangan menyentuh Action, Service, Policy, model, atau komponen Livewire PHP selain penyesuaian kelas tampilan. Laporan akhir WAJIB disampaikan utuh di akhir sesi mengikuti format P5 SKILL.md (7 butir FINAL REPORT + butir checklist Bagian 7 yang dirujuk gerbang prompt ini, satu per satu dengan bukti perintah dan hasil sebenarnya) — laporan ini diteruskan developer ke peninjau eksternal untuk diverifikasi, jadi tulis apa adanya, termasuk kegagalan dan hal yang belum diuji.
Selesai bila: pada 1280×720 minimal 3 baris produk penuh terlihat tanpa scroll area grid dan minimal 4 item keranjang + Subtotal terlihat tanpa scroll internal, blok pembayaran selalu terlihat penuh dan halaman tidak scroll, seluruh suite test lulus tanpa pelonggaran; butir checklist Bagian 7 SKILL.md yang relevan (C7, C9, C11, C12, C15) dilaporkan dengan bukti.
Commit: "fix: rebalance cashier transaction layout for less scrolling"
```

## Prompt 11D (Sisipan) — Grid produk kasir sepadat POS minimarket: seluruh produk terlihat tanpa scroll

> **Model:** utama **Claude Sonnet 5.5 (High)** · cadangan Gemini 4 Argon (High).
> **Alasan sisipan:** Umpan balik developer 2026-12-01 22:38 disertai tangkapan layar sesudah Prompt 11C: target 11C sebenarnya tercapai (9 produk penuh terlihat, 4 item keranjang + seluruh panel pembayaran terlihat), tetapi developer meminta kepadatan maksimal ala layar kasir minimarket (Indomaret/Alfamart) — kartu produk jauh lebih ramping agar seluruh produk terlihat tanpa scroll sama sekali. **Keputusan developer ini menggantikan kunci tipografi grid produk dari Prompt 11B/11C khusus untuk grid produk kasir** (nama produk menjadi `text-sm`); seluruh area dan aturan lain tidak berubah.

```
Kamu bekerja pada proyek Laravel "Wulita POS". Baca ulang RANCANGAN.md dan SKILL.md seluruhnya sebelum sesi ini, lalu tulis rencana file sesuai P2.

Tugas sesi ini — PADATKAN GRID PRODUK LAYAR TRANSAKSI KASIR (`/kasir/transaksi`) sampai sepadat layar kasir minimarket, tanpa mengubah logika bisnis, panel samping, maupun hasil Prompt 11C di luar grid produk:

1. GRID PRODUK SEPADAT POS MINIMARKET: grid produk menjadi 4 kolom pada lg/xl dan 5–6 kolom pada 2xl; kartu dibuat ramping — padding `p-2`, tile tanpa foto `h-12`, tile foto `h-14` object-cover, nama produk `text-sm font-semibold` line-clamp 2, harga `text-sm font-bold` sebaris dengan teks stok `text-xs`. Target terukur: SELURUH 12 produk demo terlihat utuh tanpa scroll pada area grid di viewport 1280×720 (dan tetap seluruhnya terlihat pada 1600×900); scroll pada area grid baru muncul bila jumlah produk melebihi kapasitas tampil itu. Seluruh kartu tetap mudah diklik (tinggi kartu >= 44px dan area klik sebesar kartu penuh).

2. YANG TIDAK BERUBAH: panel samping tetap `xl:w-106` (424px) dengan seluruh hasil Prompt 11C utuh — baris keranjang satu baris dengan stepper/hapus 44×44px, panel Member ringkas dua baris, panel pembayaran selalu terlihat penuh, layout `h-dvh` tanpa scroll halaman dan tanpa scroll horizontal; nilai `tokens.css` tidak diubah; dropdown kustom dan ketiadaan dialog bawaan browser tetap utuh; kolom pencarian produk tetap ada dan berfungsi seperti sekarang.

3. TEST PENGUNCI DIPERBARUI, BUKAN DILONGGARKAN: perbarui test pengunci layout pada `CoastalSandVisualRefreshTest` agar mengunci kelas kepadatan baru sesi ini (jumlah kolom grid, tinggi tile, ukuran teks grid produk) menggantikan kunci tipografi grid produk Prompt 11B/11C yang memang digantikan keputusan developer; seluruh test lain tidak diubah dan suite penuh wajib lulus tanpa penghapusan/pelonggaran lain.

4. VERIFIKASI VISUAL: bila Chrome remote debugging aktif, ukur nyata pada 1280×720 dan laporkan jumlah produk yang terlihat tanpa scroll (target 12); bila tidak aktif, laporkan `not tested` secara eksplisit sesuai P4 dan tulis langkah uji manual developer memakai skrip konsol penghitung yang sama seperti Prompt 11C dengan target `visibleProductsWithoutScroll >= 12`.

Batasan: perubahan hanya pada berkas tampilan grid produk kasir (`product-grid.blade.php`, seperlunya `image-thumb.blade.php` varian kasir dan `transactions.blade.php` untuk kolom grid) plus test pengunci — jangan menyentuh CartPanel, MemberPicker, PaymentPanel, Action, Service, Policy, model, atau komponen Livewire PHP. Laporan akhir WAJIB disampaikan utuh di akhir sesi mengikuti format P5 SKILL.md (7 butir FINAL REPORT + butir checklist Bagian 7 yang dirujuk gerbang prompt ini, satu per satu dengan bukti perintah dan hasil sebenarnya) — laporan ini diteruskan developer ke peninjau eksternal untuk diverifikasi, jadi tulis apa adanya, termasuk kegagalan dan hal yang belum diuji.
Selesai bila: pada 1280×720 seluruh 12 produk demo terlihat utuh tanpa scroll area grid dengan kartu sepadat POS minimarket, panel samping dan seluruh gerbang Prompt 11C tetap utuh, dan seluruh suite test lulus dengan test pengunci yang diperbarui; butir checklist Bagian 7 SKILL.md yang relevan (C7, C9, C11, C12, C15) dilaporkan dengan bukti.
Commit: "fix: minimarket-density cashier product grid"
```

## Prompt 13 — Deployment ke Azure (revisi audit live, kesiapan produksi & runbook VM)

> **Model:** utama **Claude Sonnet 5.5 (High)** · cadangan Gemini 4 Argon (High).
> **Prasyarat:** Prompt 11C selesai, ter-audit, dan ter-commit; seluruh suite test lulus; semua perubahan ter-push ke GitHub. Keputusan **GO** Prompt 12 tetap berlaku dan deployment mengikuti Daftar Periksa Rilis Produksi di `LAPORAN-UJI-AKHIR.md`.
> **Catatan penting:** Bagian A prompt ini diisi Feign dari hasil audit live-nya atas aplikasi yang berjalan (1 Des 2026, lewat browser developer). **Jangan jalankan prompt ini sebelum Bagian A terisi atau dinyatakan kosong oleh Feign.** Sesudah laporan P5 prompt ini diaudit Feign, barulah developer menjalankan langkah server di `DEPLOY-AZURE.md` sendiri.

```
Kamu bekerja pada proyek Laravel "Wulita POS". Baca ulang RANCANGAN.md dan SKILL.md seluruhnya (terutama P3, P4, P10, K7), ditambah bagian Daftar Periksa Rilis Produksi pada LAPORAN-UJI-AKHIR.md, lalu tulis rencana file sesuai P2.

Tugas sesi ini — REVISI AUDIT LIVE, KESIAPAN PRODUKSI, DAN RUNBOOK DEPLOYMENT AZURE, kerjakan berurutan:

BAGIAN A — REVISI AUDIT LIVE (diisi Feign; bila tertulis "tidak ada temuan", lewati bagian ini):
BAGIAN A — REVISI AUDIT LIVE (diisi Feign dari audit live-nya sendiri lewat browser developer, 1 Des 2026 malam, jendela 1920×842; perbaiki satu per satu dengan laporan risiko P3 dan uji ulang, suite wajib tetap lulus):
A1. Katalog tamu vs katalog member tidak konsisten untuk produk yang sama: katalog tamu menampilkan 12 produk dengan harga promo + harga coret (mis. Kalung Liontin Tempurung Ukir Rp70.000 coret Rp75.000), katalog member menampilkan 18 data dengan harga normal tanpa coret (Kalung yang sama Rp75.000). Selaraskan keduanya agar memakai query bersama dan aturan tampilan harga yang sama sesuai keputusan Prompt 6B; laporkan penyebab perbedaan jumlah produk dan harga itu pada laporan P3 sebelum memperbaikinya.
A2. Data demo member tidak konsisten: beranda member Ilham Monoarfa (081200000002) menampilkan "Total Transaksi 15" dan kartu level Silver "15 transaksi", tetapi halaman riwayat transaksinya kosong. Perbaiki `DemoSeeder` agar member demo memiliki baris transaksi historis yang benar-benar sesuai dengan penghitung `total_transactions`-nya — JANGAN menurunkan penghitung atau mengubah saldo poin demo, karena skenario UJI-DEMO bergantung pada angka demo saat ini (Ilham Silver, saldo awal 480 poin); sesudah perubahan, seluruh langkah UJI-DEMO wajib tetap lulus dengan angka persis dan riwayat transaksi member demo tidak lagi kosong.
A3. Grafik "Omzet 7 Hari Terakhir" di dashboard pemilik menampilkan label sumbu Y "Rp1" yang berulang saat seluruh nilai data nol. Perbaiki konfigurasi sumbu grafik (mis. nilai maksimum saran / langkah ticks) agar tampil wajar pada data serba nol maupun data berisi, tanpa mengubah data atau warna token grafik.
A4. Dua perbaikan tampilan: (a) tautan "Lihat Katalog" di halaman /login berada di bawah lipatan pada viewport setinggi 842px — susun ulang agar terlihat tanpa scroll; (b) area member di layar desktop masih tampil seperti tampilan HP: wadah berupa kolom sempit di tengah (katalog hanya 2 kartu per baris pada 1920px, ruang kosong besar di kiri-kanan) dan navigasi bawah khas HP tetap dominan — ini juga keluhan langsung developer sesudah audit live. Sesuaikan area member agar responsif sungguhan: pada breakpoint lg ke atas wadah melebar mengikuti pola lebar area lain, katalog member menjadi 3–4 kolom per baris, halaman beranda/riwayat/poin/penukaran memakai susunan multi-kolom di desktop, dan navigasi member di desktop tampil sebagai bilah atas atau samping berisi tautan yang sama (Beranda, Katalog, Penukaran, Riwayat) — navigasi bawah hanya tampil di bawah lg. Tampilan dan perilaku pada lebar HP tidak berubah sama sekali; seluruh test lama tetap lulus (perbarui hanya test yang mengunci kelas layout member bila ada, dengan alasan tertulis di laporan).
A5. Verifikasi ulang layar transaksi kasir sesudah Prompt 11C dan 11D pada viewport 1280×720 memakai skrip konsol penghitung dari laporan Prompt 11C dan laporkan angka sebenarnya (target: `visibleProductsWithoutScroll >= 12` sesudah 11D, `visibleCartItemsWithoutScroll >= 4`, `asideWidthPx` 424, tanpa scroll halaman) sebagai penutup C15 khusus layar kasir; bila Chrome remote debugging tetap tidak aktif, nyatakan `not tested` dan jangan mengarang angka.
Perbaiki temuan Bagian A satu per satu dengan laporan risiko sebelumnya (P3) dan uji ulang sesudah tiap perbaikan; seluruh suite test wajib tetap lulus tanpa pelonggaran.

BAGIAN B — KESIAPAN PRODUKSI DI REPO:
1. Tutup temuan T-03 dari LAPORAN-UJI-AKHIR.md: tambahkan baris eksplisit `SESSION_SECURE_COOKIE` dan `SESSION_HTTP_ONLY` pada `.env.example` dengan nilai aman untuk produksi beserta komentar singkat berbahasa Indonesia.
2. Tulis `DEPLOY-AZURE.md` di root proyek: runbook SATU JALUR LINEAR tanpa cabang yang dijalankan developer sendiri, langkah bernomor dari awal sampai aplikasi hidup, berisi tepat:
   a. Portal Azure: buat Virtual Machine Ubuntu 24.04 LTS ukuran B1s, disk standar, aturan port masuk 22 (SSH), 80 (HTTP), 443 (HTTPS); catat IP publiknya.
   b. SSH ke VM, lalu instalasi: Nginx, PHP versi >= 8.3 beserta ekstensi Laravel (mbstring, xml, curl, zip, mysql, gd, intl, bcmath), MySQL 8, Composer, Node.js LTS, dan Certbot untuk Nginx.
   c. Buat database dan user MySQL khusus produksi (nama dan kata sandi diisi developer di server, tidak ditulis di file mana pun).
   d. `git clone` repo proyek ke `/var/www/wulita-pos`; salin `.env.example` menjadi `.env` dan isi nilai produksi: APP_ENV=production, APP_DEBUG=false, APP_URL memakai alamat final, kredensial database produksi. Catatan urutan wajib tertulis: `SESSION_SECURE_COOKIE=true` diaktifkan hanya SESUDAH HTTPS hidup (sebelum itu `false` agar login tidak terkunci), `SESSION_HTTP_ONLY=true` sejak awal.
   e. `composer install --no-dev --optimize-autoloader`, `npm ci`, `npm run build`, `php artisan key:generate`, `php artisan storage:link`, hak akses tulis `storage/` dan `bootstrap/cache/` untuk user web server, lalu `php artisan migrate` (BUKAN fresh/refresh, sesuai P10) sesudah cadangan awal dibuat.
   f. Buat akun pemilik produksi lewat `php artisan tinker` (BUKAN StafSeeder/DemoSeeder — keduanya wajib tetap menolak berjalan di luar lingkungan local, K7); kata sandi kuat dipilih developer sendiri di server dan tidak ditulis di file/chat/laporan.
   g. Konfigurasi Nginx: root menunjuk ke `public/`, `try_files` standar Laravel, PHP-FPM sesuai versi terpasang; uji konfigurasi dan muat ulang.
   h. HTTPS: jalankan Certbot untuk domain/IP yang dipakai, aktifkan pengalihan HTTP ke HTTPS, lalu ubah `SESSION_SECURE_COOKIE=true` dan `php artisan config:cache`.
   i. Daftar verifikasi akhir di server: halaman `/` tampil, login pemilik berhasil, dashboard dan grafiknya tampil, satu ekspor Excel terunduh valid, halaman 404 berbahasa Indonesia tampil, dan tidak ada akun demo (`pemilik`/`kasir1` berkatasandi `password`, member demo) yang aktif di produksi.
   j. Catatan rollback: kembali ke commit sebelumnya (`git checkout`), `composer install`, dan `php artisan migrate:rollback` bila migrasi baru bermasalah, dengan cadangan database sebagai jaring terakhir.

BAGIAN C — VERIFIKASI LOKAL SEBELUM DEPLOY: `php artisan test` lulus penuh pada MySQL `wulita_pos_test`, `npm run build` bersih, `./vendor/bin/pint --dirty --test` bersih, dan `git status` sesuai rencana file P2.

Batasan: JANGAN menjalankan perintah apa pun ke server Azure dari sesi ini — sesi ini hanya menyiapkan repo dan runbook; langkah server dijalankan developer sendiri mengikuti DEPLOY-AZURE.md. Tidak ada kredensial produksi, token, atau kata sandi sungguhan di file mana pun yang dibuat/diubah sesi ini. Laporan akhir WAJIB disampaikan utuh di akhir sesi mengikuti format P5 SKILL.md (7 butir FINAL REPORT + butir checklist Bagian 7 yang dirujuk gerbang prompt ini, satu per satu dengan bukti perintah dan hasil sebenarnya) — laporan ini diteruskan developer ke peninjau eksternal untuk diverifikasi, jadi tulis apa adanya, termasuk kegagalan dan hal yang belum diuji.
Selesai bila: Bagian A tuntas atau terkonfirmasi kosong; `.env.example` memuat baris sesi yang eksplisit; DEPLOY-AZURE.md lengkap satu jalur dari pembuatan VM sampai verifikasi akhir dan rollback; seluruh suite test lulus tanpa pelonggaran; butir checklist Bagian 7 SKILL.md yang relevan (C5, C11, C12) dilaporkan dengan bukti.
Commit: "docs: Azure deployment runbook and production readiness"
```

---

## Sesudah semua prompt selesai

Sistem dinyatakan siap demo bila: `migrate:fresh --seed` bersih, seluruh gerbang "Selesai bila" Prompt 0–12 pernah lolos, skenario `UJI-DEMO.md` berjalan ujung-ke-ujung tanpa error, dan Prompt 12 menghasilkan keputusan **GO** yang tertulis di `LAPORAN-UJI-AKHIR.md` (checklist Bagian 7 SKILL.md C1–C22 berstatus PASS atau N/A beralasan pada cakupannya). Simpan tangkapan layar tiap area dan `LAPORAN-UJI-AKHIR.md` untuk lampiran laporan.

# Prompt 11E — Layar Kasir: Minimal 10 Produk Terlihat Tanpa Gulir

**Model: Sonnet 5.5 (High).** Buka paket-prompt-pos-wulita.md, jalankan Prompt 11E saja. Baca dulu RANCANGAN.md dan SKILL.md seluruhnya sebelum mulai, berhenti di gerbang "Selesai bila" prompt ini, dan akhiri dengan laporan format P5.

> Prompt sisipan dari Feign (2 Des 2026), ditulis sesudah audit langsung kode produksi di server Azure. Prompt ini MENGGANTIKAN kunci tipografi grid produk kasir dari Prompt 11D khusus untuk area produk kasir — Leonardo sendiri yang meminta: pengalaman pengguna nomor satu, minimal 10 produk terlihat tanpa menggulir; gulir hanya bila produk memang lebih dari yang muat.

## Masalah (terbukti dari kode produksi, bukan dugaan)

Layar transaksi kasir (`resources/views/livewire/cashier/transactions.blade.php`, `product-grid.blade.php`, `app/Livewire/Cashier/ProductGrid.php`, `resources/views/layouts/cashier.blade.php`) masih memaksa kasir menggulir untuk melihat 12 produk demo, karena tumpukan biaya vertikal berikut:

1. **Bilah paginasi ikut memakan tinggi di DALAM wadah gulir produk.** `ProductGrid::render()` memakai `paginate(20)` sehingga 12 produk selalu satu halaman, tetapi `<x-ui.pagination>` tetap dirender di dalam `<div class="... md:overflow-y-auto">` yang sama — tingginya terbuang percuma.
2. **Blok pencarian bertinggi penuh.** `x-ui.input` pencarian dirender dengan label terlihat ("Cari produk") di atas kolom — sekitar 60-an px vertikal sebelum produk pertama muncul.
3. **Grid hanya 2 kolom di bawah `lg`.** Kelas grid saat ini `grid-cols-2 lg:grid-cols-4 2xl:grid-cols-5`. Laptop 1366×768 dengan skala tampilan Windows 125% (sangat umum) menghasilkan viewport CSS ±1093×614, dan pada 150% hanya ±911×512 — di bawah `lg` produk jatuh ke 2 kolom = 6 baris, pasti bergulir panjang. Bahkan pada 4 kolom, kartu ±138px (ubin h-12/h-14 + nama 2 baris + baris harga ber-border) membuat 3 baris nyaris memenuhi area pada viewport pendek.
4. **Gulir bersarang.** `<main>` di layout kasir sendiri `overflow-y-auto` sementara area produk juga `overflow-y-auto` — di ukuran yang tanggung, keduanya bisa bergulir dan membingungkan.

## Tugas

Rombak area produk layar transaksi kasir (file-file di atas + partial/komponen UI yang mereka pakai, sebatas kebutuhan) supaya memenuhi target di bawah, TANPA mengubah perilaku keranjang/member/pembayaran (aturan Prompt 11B/11C untuk panel kanan tetap berlaku) dan TANPA mengubah logika bisnis apa pun (stok, varian, pencarian awalan nama, paginasi data tetap `paginate(20)` atau lebih besar).

Kebebasan cara diberikan penuh — contoh arah yang boleh dipakai (silakan dikombinasikan/diganti selama target tercapai): naikkan kepadatan kolom lebih awal (mis. 3 kolom dari `md`, 4 dari `lg`, 5 dari `xl`), perkecil ubin gambar (h-10/h-11) khusus grid kasir, nama produk 1 baris dengan elipsis pada lebar sempit (judul penuh tetap terbaca lewat `title`/aria-label), baris harga+stok lebih ringkas, label pencarian jadi `sr-only` atau pencarian dibuat sebaris ringkas, paginasi disembunyikan bila hanya satu halaman (`hasPages()`) atau dipindah keluar wadah gulir, kurangi padding/gap kartu dan antar-blok.

## Selesai bila (semua terbukti, bukan diklaim)

a) **Uji geometri pada tiga viewport CSS: 1280×720, 1366×768, dan 1024×576** (yang terakhir mensimulasikan laptop berskala 125–150%): minimal **10 dari 12 produk demo terlihat PENUH** di area produk tanpa menggulir area produk sama sekali, dan halaman layar transaksi tidak ikut bergulir pada ketiga ukuran itu. Buktikan dengan perhitungan piksel per komponen seperti metode Prompt 11C/11D (tinggi tiap blok dijumlahkan terhadap tinggi area yang tersedia), ditulis eksplisit di laporan.
b) Area produk BARU boleh bergulir bila jumlah produk yang tampil memang melebihi yang muat (mis. hasil pencarian/paginasi halaman berikut) — gulir halaman ganda (main + area produk bersamaan) tidak boleh terjadi pada layar transaksi di ketiga viewport butir (a).
c) Bila DevTools/Chrome remote debugging aktif di mesin, ukur langsung di browser pada 1280×720 dan laporkan `visibleProductsWithoutScroll >= 10` serta `noPageVerticalScroll: true`; bila tidak aktif, tulis `not tested` dengan jujur seperti biasa — jangan mengarang angka live.
d) Lantai keterbacaan: nama produk ≥ 13px semibold, harga ≥ 13px bold di semua breakpoint; target sentuh kartu tetap ≥ 44px tingginya. (Butir ini menggantikan kunci `text-sm` Prompt 11D khusus grid produk kasir, atas instruksi pemilik.)
e) Paginasi tidak lagi memakan tinggi di dalam wadah gulir saat hasilnya satu halaman; pada banyak halaman, kontrol paginasi tetap bisa dijangkau tanpa hilang.
f) Pencarian produk tetap berfungsi persis seperti sebelumnya (awalan nama, debounce, tombol tampilkan semua, modal pilih varian) — dibuktikan tes yang ada tetap hijau.
g) Tes pengunci Prompt 11D yang menyangkut grid produk DIPERBARUI mengikuti spesifikasi baru ini (bukan dilonggarkan diam-diam): sebutkan di laporan baris/kelas apa yang berubah dan alasannya mengacu prompt ini. Seluruh test suite hijau penuh (`php artisan test`) dan `npm run build` bersih.
h) Tidak ada `<select>` native, `alert(`/`confirm(`/`prompt(` baru; tema coastal sand dan token warna tidak berubah; file di luar kebutuhan prompt ini tidak diubah (P2 tetap berlaku — cantumkan daftar file final di laporan).

<?php

// Menu per area mengikuti daftar fitur aktor di RANCANGAN.md Bagian 3.1 (pemilik) dan 3.2 (kasir).
return [

    'management' => [
        ['route' => 'pemilik.dashboard', 'label' => 'Dashboard', 'icon' => 'home'],
        ['route' => 'pemilik.kategori', 'label' => 'Kategori', 'icon' => 'tag'],
        ['route' => 'pemilik.produk', 'label' => 'Produk', 'icon' => 'cube'],
        ['route' => 'pemilik.member', 'label' => 'Member', 'icon' => 'users'],
        ['route' => 'pemilik.akun-kasir', 'label' => 'Akun Kasir', 'icon' => 'identification'],
        ['route' => 'pemilik.laporan', 'label' => 'Laporan Penjualan', 'icon' => 'chart-bar'],
        ['route' => 'pemilik.laporan-penukaran', 'label' => 'Laporan Penukaran', 'icon' => 'clipboard-document-list'],
    ],

    'cashier' => [
        ['route' => 'kasir.shift', 'label' => 'Shift', 'icon' => 'clock'],
        ['route' => 'kasir.transaksi', 'label' => 'Transaksi', 'icon' => 'shopping-cart'],
        ['route' => 'kasir.penukaran', 'label' => 'Penukaran Poin', 'icon' => 'gift'],
        ['route' => 'kasir.riwayat', 'label' => 'Riwayat', 'icon' => 'document-text'],
    ],

    'member' => [
        ['route' => 'member.beranda', 'label' => 'Beranda', 'icon' => 'home'],
        [
            'route' => 'member.katalog',
            'active' => ['member.katalog', 'member.katalog.detail'],
            'label' => 'Katalog',
            'icon' => 'cube',
        ],
        [
            'route' => 'member.penukaran',
            'active' => ['member.penukaran', 'member.voucher'],
            'label' => 'Penukaran',
            'icon' => 'gift',
        ],
        [
            'route' => 'member.transaksi',
            'active' => ['member.transaksi', 'member.poin'],
            'label' => 'Riwayat',
            'icon' => 'clock',
        ],
    ],

];

<?php

use App\Http\Controllers\Auth\StaffLoginController;
use App\Http\Controllers\HomeController;
use App\Livewire\Management\Categories\Index as CategoriesIndex;
use App\Livewire\Management\Products\Editor as ProductEditor;
use App\Livewire\Management\Products\Index as ProductsIndex;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [StaffLoginController::class, 'create'])->name('login');
    Route::post('/login', [StaffLoginController::class, 'store'])->name('login.store');
});

Route::post('/logout', [StaffLoginController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'role:pemilik'])->prefix('pemilik')->name('pemilik.')->group(function () {
    Route::view('/', 'management.placeholder', ['title' => 'Dashboard'])->name('dashboard');

    Route::get('/kategori', CategoriesIndex::class)->name('kategori');
    Route::get('/produk', ProductsIndex::class)->name('produk');
    Route::get('/produk/tambah', ProductEditor::class)->name('produk.tambah');
    Route::get('/produk/{product}/ubah', ProductEditor::class)->name('produk.ubah');

    Route::view('/member', 'management.placeholder', ['title' => 'Member'])->name('member');
    Route::view('/akun-kasir', 'management.placeholder', ['title' => 'Akun Kasir'])->name('akun-kasir');
    Route::view('/laporan', 'management.placeholder', ['title' => 'Laporan Penjualan'])->name('laporan');
    Route::view('/laporan-penukaran', 'management.placeholder', ['title' => 'Laporan Penukaran'])
        ->name('laporan-penukaran');
});

Route::middleware(['auth', 'role:kasir'])->prefix('kasir')->name('kasir.')->group(function () {
    Route::view('/', 'cashier.placeholder', ['title' => 'Shift'])->name('shift');
    Route::view('/transaksi', 'cashier.placeholder', ['title' => 'Transaksi'])->name('transaksi');
    Route::view('/penukaran', 'cashier.placeholder', ['title' => 'Penukaran Poin'])->name('penukaran');
    Route::view('/riwayat', 'cashier.placeholder', ['title' => 'Riwayat'])->name('riwayat');
});

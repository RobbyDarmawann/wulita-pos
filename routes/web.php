<?php

use App\Http\Controllers\Auth\MemberLoginController;
use App\Http\Controllers\Auth\MemberRegisterController;
use App\Http\Controllers\Auth\StaffLoginController;
use App\Http\Controllers\HomeController;
use App\Livewire\Cashier\History as CashierHistory;
use App\Livewire\Cashier\RedemptionHistory as CashierRedemptionHistory;
use App\Livewire\Cashier\Redemptions as CashierRedemptions;
use App\Livewire\Cashier\Shifts as CashierShifts;
use App\Livewire\Cashier\Transactions as CashierTransactions;
use App\Livewire\Management\Categories\Index as CategoriesIndex;
use App\Livewire\Management\Members\Index as MembersIndex;
use App\Livewire\Management\Members\PointHistory as MemberPointHistory;
use App\Livewire\Management\Products\Editor as ProductEditor;
use App\Livewire\Management\Products\Index as ProductsIndex;
use App\Livewire\Member\Catalog as MemberCatalog;
use App\Livewire\Member\Home as MemberHome;
use App\Livewire\Member\Redemptions as MemberRedemptions;
use App\Livewire\Member\Vouchers as MemberVouchers;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::middleware(['forbid_guard:member', 'guest:web'])->group(function () {
    Route::get('/login', [StaffLoginController::class, 'create'])->name('login');
    Route::post('/login', [StaffLoginController::class, 'store'])->name('login.store');
});

Route::post('/logout', [StaffLoginController::class, 'destroy'])->middleware('auth:web')->name('logout');

Route::prefix('member')->name('member.')->group(function () {
    Route::middleware(['forbid_guard:web', 'guest:member'])->group(function () {
        Route::get('/login', [MemberLoginController::class, 'create'])->name('login');
        Route::post('/login', [MemberLoginController::class, 'store'])->name('login.store');
        Route::get('/daftar', [MemberRegisterController::class, 'create'])->name('register');
        Route::post('/daftar', [MemberRegisterController::class, 'store'])->name('register.store');
    });

    Route::middleware(['forbid_guard:web', 'auth:member'])->group(function () {
        Route::get('/', MemberHome::class)->name('beranda');
        Route::get('/katalog', MemberCatalog::class)->name('katalog');
        Route::get('/penukaran', MemberRedemptions::class)->name('penukaran');
        Route::get('/voucher', MemberVouchers::class)->name('voucher');
        Route::post('/logout', [MemberLoginController::class, 'destroy'])->name('logout');
    });
});

Route::middleware(['forbid_guard:member', 'auth:web', 'role:pemilik'])
    ->prefix('pemilik')
    ->name('pemilik.')
    ->group(function () {
        Route::view('/', 'management.placeholder', ['title' => 'Dashboard'])->name('dashboard');

        Route::get('/kategori', CategoriesIndex::class)->name('kategori');
        Route::get('/produk', ProductsIndex::class)->name('produk');
        Route::get('/produk/tambah', ProductEditor::class)->name('produk.tambah');
        Route::get('/produk/{product}/ubah', ProductEditor::class)->name('produk.ubah');
        Route::get('/member', MembersIndex::class)->name('member');
        Route::get('/member/{member}', MemberPointHistory::class)->name('member.poin');

        Route::view('/akun-kasir', 'management.placeholder', ['title' => 'Akun Kasir'])->name('akun-kasir');
        Route::view('/laporan', 'management.placeholder', ['title' => 'Laporan Penjualan'])->name('laporan');
        Route::view('/laporan-penukaran', 'management.placeholder', ['title' => 'Laporan Penukaran'])
            ->name('laporan-penukaran');
    });

Route::middleware(['forbid_guard:member', 'auth:web', 'role:kasir'])
    ->prefix('kasir')
    ->name('kasir.')
    ->group(function () {
        Route::get('/', CashierShifts::class)->name('shift');
        Route::get('/transaksi', CashierTransactions::class)->name('transaksi');
        Route::get('/penukaran', CashierRedemptions::class)->name('penukaran');
        Route::get('/riwayat-penukaran', CashierRedemptionHistory::class)->name('riwayat-penukaran');
        Route::get('/riwayat', CashierHistory::class)->name('riwayat');
    });

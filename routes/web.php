<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\MemberRegisterController;
use App\Livewire\Cashier\History as CashierHistory;
use App\Livewire\Cashier\RedemptionHistory as CashierRedemptionHistory;
use App\Livewire\Cashier\Redemptions as CashierRedemptions;
use App\Livewire\Cashier\Shifts as CashierShifts;
use App\Livewire\Cashier\Transactions as CashierTransactions;
use App\Livewire\Management\Cashiers\Index as CashiersIndex;
use App\Livewire\Management\Categories\Index as CategoriesIndex;
use App\Livewire\Management\Dashboard as ManagementDashboard;
use App\Livewire\Management\Members\Index as MembersIndex;
use App\Livewire\Management\Members\PointHistory as MemberPointHistory;
use App\Livewire\Management\Products\Editor as ProductEditor;
use App\Livewire\Management\Products\Index as ProductsIndex;
use App\Livewire\Management\Reports\RedemptionReport;
use App\Livewire\Management\Reports\SalesReport;
use App\Livewire\Member\Catalog as MemberCatalog;
use App\Livewire\Member\Home as MemberHome;
use App\Livewire\Member\Points as MemberPoints;
use App\Livewire\Member\ProductDetail as MemberProductDetail;
use App\Livewire\Member\Redemptions as MemberRedemptions;
use App\Livewire\Member\Transactions as MemberTransactions;
use App\Livewire\Member\Vouchers as MemberVouchers;
use App\Livewire\PublicCatalog;
use App\Livewire\PublicProductDetail;
use Illuminate\Support\Facades\Route;

Route::get('/', PublicCatalog::class)->middleware('guest:web,member')->name('home');
Route::get('/produk/{product:slug}', PublicProductDetail::class)
    ->middleware('guest:web,member')
    ->name('produk.detail');

Route::middleware('guest:web,member')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::post('/logout', [LoginController::class, 'destroyStaff'])->middleware('auth:web')->name('logout');

Route::get('/member/login', fn () => redirect()->route('login'));

Route::prefix('member')->name('member.')->group(function () {
    Route::middleware(['forbid_guard:web', 'guest:member'])->group(function () {
        Route::get('/daftar', [MemberRegisterController::class, 'create'])->name('register');
        Route::post('/daftar', [MemberRegisterController::class, 'store'])->name('register.store');
    });

    Route::middleware(['forbid_guard:web', 'auth:member'])->group(function () {
        Route::get('/', MemberHome::class)->name('beranda');
        Route::get('/katalog', MemberCatalog::class)->name('katalog');
        Route::get('/katalog/{product:slug}', MemberProductDetail::class)->name('katalog.detail');
        Route::get('/penukaran', MemberRedemptions::class)->name('penukaran');
        Route::get('/voucher', MemberVouchers::class)->name('voucher');
        Route::get('/transaksi', MemberTransactions::class)->name('transaksi');
        Route::get('/poin', MemberPoints::class)->name('poin');
        Route::post('/logout', [LoginController::class, 'destroyMember'])->name('logout');
    });
});

Route::middleware(['forbid_guard:member', 'auth:web', 'role:pemilik'])
    ->prefix('pemilik')
    ->name('pemilik.')
    ->group(function () {
        Route::get('/', ManagementDashboard::class)->name('dashboard');

        Route::get('/kategori', CategoriesIndex::class)->name('kategori');
        Route::get('/produk', ProductsIndex::class)->name('produk');
        Route::get('/produk/tambah', ProductEditor::class)->name('produk.tambah');
        Route::get('/produk/{product}/ubah', ProductEditor::class)->name('produk.ubah');
        Route::get('/member', MembersIndex::class)->name('member');
        Route::get('/member/{member}', MemberPointHistory::class)->name('member.poin');

        Route::get('/akun-kasir', CashiersIndex::class)->name('akun-kasir');
        Route::get('/laporan', SalesReport::class)->name('laporan');
        Route::get('/laporan-penukaran', RedemptionReport::class)->name('laporan-penukaran');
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

<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\Staff\OperationsController;
use Illuminate\Support\Facades\Route;

// ---------- Public ----------
Route::get('/', [ShopController::class, 'home'])->name('home');
Route::get('/katalog', [ShopController::class, 'catalog'])->name('catalog');
Route::get('/kategori', [ShopController::class, 'categories'])->name('categories');
Route::get('/kategori/{category}', [ShopController::class, 'category'])->name('category');
Route::get('/produk/{product}', [ShopController::class, 'product'])->name('product');
Route::get('/paket-camping', [ShopController::class, 'packages'])->name('packages');
Route::get('/paket-camping/{package}', [ShopController::class, 'package'])->name('package');
Route::get('/lokasi', [ShopController::class, 'location'])->name('location');
Route::get('/lacak', [ShopController::class, 'track'])->name('track');
Route::get('/ketersediaan', [ShopController::class, 'availability'])->name('availability');
Route::get('/delivery/quote', [CheckoutController::class, 'quote'])->name('delivery.quote');

// ---------- Cart ----------
Route::get('/keranjang', [CartController::class, 'index'])->name('cart');
Route::post('/keranjang/tambah', [CartController::class, 'add'])->name('cart.add');
Route::post('/keranjang/periode', [CartController::class, 'period'])->name('cart.period');
Route::post('/keranjang/voucher', [CartController::class, 'voucher'])->name('cart.voucher');
Route::patch('/keranjang/{key}', [CartController::class, 'update'])->name('cart.update');
Route::delete('/keranjang/{key}', [CartController::class, 'remove'])->name('cart.remove');

// ---------- Auth ----------
Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthController::class, 'loginForm'])->name('login');
    Route::post('/masuk', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/daftar', [AuthController::class, 'registerForm'])->name('register');
    Route::post('/daftar', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::get('/auth/{provider}/redirect', [AuthController::class, 'socialRedirect'])->whereIn('provider', ['google', 'facebook'])->name('auth.social');
    Route::get('/auth/{provider}/callback', [AuthController::class, 'socialCallback'])->whereIn('provider', ['google', 'facebook'])->name('auth.social.callback');
});
Route::post('/keluar', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// Payment gateway callback (signature verified inside)
Route::post('/webhooks/payment', [PaymentController::class, 'webhook'])->name('webhooks.payment');

Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout');

// ---------- Customer ----------
Route::middleware(['auth', 'role:customer'])->group(function () {
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');

    Route::prefix('akun')->name('account.')->group(function () {
        Route::get('/', [AccountController::class, 'dashboard'])->name('dashboard');
        Route::get('/booking', [AccountController::class, 'bookings'])->name('bookings');
        Route::get('/booking/{booking}', [AccountController::class, 'show'])->name('bookings.show');
        Route::get('/booking/{booking}/invoice', [AccountController::class, 'invoice'])->name('bookings.invoice');
        Route::post('/booking/{booking}/metode', [AccountController::class, 'changeFulfillment'])->name('bookings.fulfillment');
        Route::post('/booking/{booking}/batal', [AccountController::class, 'cancel'])->name('bookings.cancel');
        Route::post('/booking/{booking}/bayar', [PaymentController::class, 'start'])->name('bookings.pay');
        Route::get('/pembayaran', [AccountController::class, 'payments'])->name('payments');
        Route::get('/pembayaran/{payment:reference}', [PaymentController::class, 'show'])->name('payments.show');
        Route::post('/pembayaran/{payment:reference}/bukti', [PaymentController::class, 'uploadProof'])->name('payments.proof');
        Route::post('/pembayaran/{payment:reference}/simulasi', [PaymentController::class, 'simulate'])->name('payments.simulate');
        Route::get('/notifikasi', [AccountController::class, 'notifications'])->name('notifications');
        Route::get('/profil', [AccountController::class, 'profile'])->name('profile');
        Route::put('/profil', [AccountController::class, 'updateProfile'])->name('profile.update');
    });
});

// ---------- Operations: Staff + Admin ----------
Route::middleware(['auth', 'role:staff,admin'])->prefix('staff')->name('staff.')->group(function () {
    Route::get('/', [OperationsController::class, 'dashboard'])->name('dashboard');
    Route::get('/booking', [OperationsController::class, 'bookings'])->name('bookings');
    Route::get('/booking/{booking}', [OperationsController::class, 'show'])->name('bookings.show');
    Route::get('/jadwal-pickup', [OperationsController::class, 'pickups'])->name('pickups');
    Route::get('/jadwal-return', [OperationsController::class, 'returns'])->name('returns');
    Route::post('/booking/{booking}/pembayaran', [OperationsController::class, 'recordPayment'])->name('bookings.payment');
    Route::post('/booking/{booking}/pembayaran/{payment}/verifikasi', [OperationsController::class, 'verifyPayment'])->name('bookings.verify');
    Route::post('/booking/{booking}/siapkan', [OperationsController::class, 'prepare'])->name('bookings.prepare');
    Route::get('/booking/{booking}/pickup', [OperationsController::class, 'pickupForm'])->name('bookings.pickup');
    Route::post('/booking/{booking}/pickup', [OperationsController::class, 'pickup'])->name('bookings.pickup.store');
    Route::get('/booking/{booking}/return', [OperationsController::class, 'returnForm'])->name('bookings.return');
    Route::post('/booking/{booking}/return', [OperationsController::class, 'processReturn'])->name('bookings.return.store');
    Route::post('/booking/{booking}/selesai', [OperationsController::class, 'settle'])->name('bookings.settle');
    Route::post('/booking/{booking}/metode', [OperationsController::class, 'changeFulfillment'])->name('bookings.fulfillment');
    Route::post('/booking/{booking}/batal', [OperationsController::class, 'cancel'])->name('bookings.cancel');
    Route::get('/pembayaran', [OperationsController::class, 'payments'])->name('payments');
    Route::get('/pembayaran/{payment:reference}', [OperationsController::class, 'paymentShow'])->name('payments.show');
    Route::post('/pembayaran/{payment:reference}/tolak', [OperationsController::class, 'rejectPayment'])->name('payments.reject');
    Route::get('/delivery', [OperationsController::class, 'deliveries'])->name('deliveries');
    Route::put('/delivery/{delivery}', [OperationsController::class, 'updateDelivery'])->name('deliveries.update');
    Route::get('/notifikasi', [OperationsController::class, 'notifications'])->name('notifications');
    Route::get('/pelanggan/{user}', [OperationsController::class, 'customer'])->name('customers.show');
});

// ---------- Admin ----------
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');
    Route::get('/analitik', [Admin\ReportController::class, 'analytics'])->name('analytics');
    Route::get('/laporan', [Admin\ReportController::class, 'index'])->name('reports');
    Route::get('/laporan/export', [Admin\ReportController::class, 'export'])->name('reports.export');

    Route::resource('produk', Admin\ProductController::class)->parameters(['produk' => 'product'])->except('show')->names('products');
    Route::resource('kategori', Admin\CategoryController::class)->parameters(['kategori' => 'category'])->only(['index', 'store', 'update', 'destroy'])->names('categories');
    Route::resource('brand', Admin\BrandController::class)->parameters(['brand' => 'brand'])->only(['index', 'store', 'update', 'destroy'])->names('brands');
    Route::resource('jenis-produk', Admin\ProductTypeController::class)->parameters(['jenis-produk' => 'productType'])->only(['index', 'store', 'update', 'destroy'])->names('product-types');
    Route::get('/inventori', [Admin\InventoryController::class, 'index'])->name('inventory');
    Route::post('/inventori', [Admin\InventoryController::class, 'store'])->name('inventory.store');
    Route::put('/inventori/{unit}', [Admin\InventoryController::class, 'update'])->name('inventory.update');
    Route::get('/inventori/{unit}', [Admin\InventoryController::class, 'show'])->name('inventory.show');
    Route::get('/pelanggan', [Admin\CustomerController::class, 'index'])->name('customers');
    Route::get('/deposit', [Admin\DepositController::class, 'index'])->name('deposits');
    Route::get('/kerusakan', [Admin\DamageController::class, 'index'])->name('damages');
    Route::put('/kerusakan/{damage}', [Admin\DamageController::class, 'update'])->name('damages.update');
    Route::get('/maintenance', [Admin\MaintenanceController::class, 'index'])->name('maintenance');
    Route::post('/maintenance', [Admin\MaintenanceController::class, 'store'])->name('maintenance.store');
    Route::put('/maintenance/{maintenance}', [Admin\MaintenanceController::class, 'update'])->name('maintenance.update');
    Route::resource('voucher', Admin\VoucherController::class)->parameters(['voucher' => 'voucher'])->except('show')->names('vouchers');
    Route::resource('paket', Admin\PackageController::class)->parameters(['paket' => 'package'])->except('show')->names('packages');
    Route::resource('staff', Admin\StaffController::class)->parameters(['staff' => 'staffUser'])->only(['index', 'store', 'update', 'destroy'])->names('staff');
    Route::get('/pengaturan', [Admin\SettingController::class, 'edit'])->name('settings');
    Route::put('/pengaturan', [Admin\SettingController::class, 'update'])->name('settings.update');
    Route::put('/pengaturan/zona-delivery', [Admin\SettingController::class, 'updateZones'])->name('settings.zones');
});

Route::post('/notifikasi/baca', function () {
    $q = \App\Models\AppNotification::whereNull('read_at');
    auth()->user()->isOperator() ? $q->where('audience', 'admin') : $q->where('user_id', auth()->id());
    $q->update(['read_at' => now()]);
    return back();
})->middleware('auth')->name('notifications.read');

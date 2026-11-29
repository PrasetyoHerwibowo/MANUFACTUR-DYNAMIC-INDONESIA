<?php

use App\Http\Controllers\Admin\AccountController;
use App\Http\Controllers\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\CompanyProfileController;
use App\Http\Controllers\Admin\CustomOrderController as AdminCustomOrderController;
use App\Http\Controllers\Admin\CustomerController as AdminCustomerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\MachineController as AdminMachineController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ServiceBookingController as AdminServiceBookingController;
use App\Http\Controllers\Admin\WarrantyClaimController as AdminWarrantyClaimController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Halaman Publik (Company Profile)
|--------------------------------------------------------------------------
*/

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/storage/image/{filename}', function (string $filename) {
    $path = base_path('storage/image/'.$filename);
    if (! file_exists($path)) {
        abort(404);
    }
    return response()->file($path);
})->where('filename', '.*');

Route::get('/tentang-kami', [PageController::class, 'about'])->name('about');

Route::get('/produk', [ProductController::class, 'index'])->name('products.index');
Route::get('/produk/cocoa-series', [ProductController::class, 'cocoaSeries'])->name('products.cocoa');
Route::get('/produk/coffee-series', [ProductController::class, 'coffeeSeries'])->name('products.coffee');
Route::redirect('/produk/kakao', '/produk/cocoa-series', 301);
Route::redirect('/produk/kopi', '/produk/coffee-series', 301);
Route::redirect('/produk/coffe-series', '/produk/coffee-series', 301);
Route::get('/produk/{machine}', [ProductController::class, 'show'])->name('products.show');

Route::get('/kontak', [PageController::class, 'contact'])->name('contact');

/*
|--------------------------------------------------------------------------
| Panel Admin (satu-satunya role: admin)
|--------------------------------------------------------------------------
*/

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('login', [AdminAuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AdminAuthController::class, 'login'])->name('login.attempt');
    Route::post('logout', [AdminAuthController::class, 'logout'])->name('logout');

    Route::middleware('admin')->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/realtime-pulse', [DashboardController::class, 'realtimePulse'])->name('realtime.pulse');

        // Jenis mesin sudah disederhanakan menjadi 2 seri tetap (MD-Coffee Series & MD-Cocoa Series)
        Route::redirect('categories', '/admin/machines');

        // Model mesin (fungsi mesin dan spesifikasi)
        Route::resource('machines', AdminMachineController::class)
            ->except('show')
            ->parameters(['machines' => 'machine']);

        // Profil perusahaan
        Route::get('profil', [CompanyProfileController::class, 'edit'])->name('profile.edit');
        Route::put('profil', [CompanyProfileController::class, 'update'])->name('profile.update');

        // Pesanan + pembayaran (ditampilkan dalam satu daftar)
        Route::get('pesanan', [AdminOrderController::class, 'index'])->name('orders.index');
        Route::get('pesanan/{order}', [AdminOrderController::class, 'show'])->name('orders.show');
        Route::delete('pesanan/{order}', [AdminOrderController::class, 'destroy'])->name('orders.destroy');
        Route::post('pesanan/{order}/pembayaran-baru', [AdminOrderController::class, 'renewPayment'])
            ->name('orders.payments.renew');
        Route::put('pesanan/{order}/verifikasi-bukti', [AdminOrderController::class, 'verifyProof'])
            ->name('orders.proof.verify');
        Route::put('pesanan/{order}/tahap-produksi', [AdminOrderController::class, 'updateProductionStage'])
            ->name('orders.stage.update');

        // Pembayaran: verifikasi lunas atau tandai gagal.
        Route::put('pembayaran/{payment}/lunas', [AdminOrderController::class, 'verifyPayment'])
            ->name('payments.verify');
        Route::put('pembayaran/{payment}/gagal', [AdminOrderController::class, 'failPayment'])
            ->name('payments.fail');

        // Pelanggan terdaftar
        Route::get('pelanggan', [AdminCustomerController::class, 'index'])->name('customers.index');
        Route::get('pelanggan/{customer}', [AdminCustomerController::class, 'show'])->name('customers.show');
        Route::delete('pelanggan/{customer}', [AdminCustomerController::class, 'destroy'])->name('customers.destroy');

        // Layanan Purna Jual: Booking Servis Teknisi
        Route::get('servis', [AdminServiceBookingController::class, 'index'])->name('services.index');
        Route::post('servis/jadwal', [AdminServiceBookingController::class, 'updateSchedule'])->name('services.schedule.update');
        Route::get('servis/{service}', [AdminServiceBookingController::class, 'show'])->name('services.show');
        Route::put('servis/{service}/verifikasi', [AdminServiceBookingController::class, 'verify'])->name('services.verify');
        Route::put('servis/{service}/tugaskan-teknisi', [AdminServiceBookingController::class, 'assignTechnician'])->name('services.assign');
        Route::put('servis/{service}/selesai', [AdminServiceBookingController::class, 'completeService'])->name('services.complete');
        Route::delete('servis/{service}', [AdminServiceBookingController::class, 'destroy'])->name('services.destroy');

        // Layanan Purna Jual: Klaim Garansi & Jadwal Kunjungan Perbaikan
        Route::get('custom-orders', [AdminCustomOrderController::class, 'index'])->name('custom_orders.index');
        Route::get('custom-orders/{customOrder}', [AdminCustomOrderController::class, 'show'])->name('custom_orders.show');
        Route::put('custom-orders/{customOrder}/quote', [AdminCustomOrderController::class, 'quote'])->name('custom_orders.quote');
        Route::put('custom-orders/{customOrder}/reject', [AdminCustomOrderController::class, 'reject'])->name('custom_orders.reject');
        Route::delete('custom-orders/{customOrder}', [AdminCustomOrderController::class, 'destroy'])->name('custom_orders.destroy');

        Route::get('garansi', [AdminWarrantyClaimController::class, 'index'])->name('warranties.index');
        Route::get('garansi/{warranty}', [AdminWarrantyClaimController::class, 'show'])->name('warranties.show');
        Route::put('garansi/{warranty}/verifikasi', [AdminWarrantyClaimController::class, 'verify'])->name('warranties.verify');
        Route::delete('garansi/{warranty}', [AdminWarrantyClaimController::class, 'destroy'])->name('warranties.destroy');

        // Akun admin
        Route::get('akun', [AccountController::class, 'edit'])->name('account.edit');
        Route::put('akun', [AccountController::class, 'update'])->name('account.update');
        Route::put('akun/password', [AccountController::class, 'updatePassword'])->name('account.password');
    });
});

// Callback Google OAuth 2.0 untuk Aplikasi Mobile
Route::get('/auth/google/callback', [\App\Http\Controllers\Api\AuthController::class, 'googleOAuthCallback'])
    ->name('google.oauth.callback');


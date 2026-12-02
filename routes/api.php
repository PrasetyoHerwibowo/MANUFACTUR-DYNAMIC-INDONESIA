<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CompanyInfoApiController;
use App\Http\Controllers\Api\CustomOrderApiController;
use App\Http\Controllers\Api\CustomerAddressApiController;
use App\Http\Controllers\Api\MachineApiController;
use App\Http\Controllers\Api\OrderApiController;
use App\Http\Controllers\Api\PaymentApiController;
use App\Http\Controllers\Api\ServiceApiController;
use App\Http\Controllers\Api\WarrantyClaimApiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| REST API Routes untuk Mobile App & E-Commerce Manufaktur
| Dilindungi Laravel Sanctum & Rate Limiting
|--------------------------------------------------------------------------
*/

// ==========================================
// 1. PUBLIC ROUTES (Dapat diakses tanpa login)
// ==========================================

// Catalog Mesin & Kategori (Halaman Home Mobile App)
Route::get('/company-info', [CompanyInfoApiController::class, 'show']);
Route::get('/addresses', [CustomerAddressApiController::class, 'index']);
Route::post('/addresses', [CustomerAddressApiController::class, 'store']);
Route::get('/machines', [MachineApiController::class, 'index']);
Route::get('/machines/{id}', [MachineApiController::class, 'show']);
Route::get('/categories', [MachineApiController::class, 'categories']);

// Jadwal Servis Tersedia & Ketersediaan Kuota (Dapat diakses publik)
Route::get('/services/available-dates', [ServiceApiController::class, 'availableDates']);

// Log Transaksi Pembayaran
Route::get('/payments', [PaymentApiController::class, 'index']);

// Custom Order (RFQ - harga penawaran ditetapkan admin)
Route::get('/custom-orders', [CustomOrderApiController::class, 'index']);
Route::post('/custom-orders', [CustomOrderApiController::class, 'store']);
Route::post('/custom-orders/{id}/accept', [CustomOrderApiController::class, 'accept']);
Route::post('/custom-orders/{id}/reject', [CustomOrderApiController::class, 'reject']);

// Layanan Servis & Garansi (Dapat diakses oleh Customer B2B)
Route::get('/services/my-machines', [ServiceApiController::class, 'myMachines']);
Route::get('/services/bookings', [ServiceApiController::class, 'listBookings']);
Route::post('/services/bookings', [ServiceApiController::class, 'bookingService']);
Route::get('/services/warranty-claims', [WarrantyClaimApiController::class, 'index']);
Route::post('/services/warranty-claims', [WarrantyClaimApiController::class, 'store']);

// Autentikasi Pengguna & Aktivasi Akun (Rate Limited untuk mencegah brute force)
Route::middleware('throttle:15,1')->group(function () {
    // Registrasi Akun Baru (Kirim 10 digit kode acak ke email)
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/auth/register', [AuthController::class, 'register']);

    // Aktivasi Akun (Memasukkan 10 digit kode verifikasi acak dari email)
    Route::post('/auth/verify-activation', [AuthController::class, 'verifyActivation']);
    Route::post('/verify-activation', [AuthController::class, 'verifyActivation']);

    // Kirim Ulang Kode Aktivasi 10 Digit
    Route::post('/auth/resend-code', [AuthController::class, 'resendActivationCode']);
    Route::post('/resend-code', [AuthController::class, 'resendActivationCode']);

    // Login Akun Biasa (Validasi password ketat & cek aktivasi akun)
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/auth/login', [AuthController::class, 'login']);

    // Login Admin API (Mendapatkan Sanctum Bearer Token khusus role Admin)
    Route::post('/admin/login', [AuthController::class, 'adminLogin']);

    // Login & Registrasi via Google OAuth
    Route::post('/auth/google/init', [AuthController::class, 'googleOAuthInit']);
    Route::post('/auth/google', [AuthController::class, 'googleAuth']);
    Route::post('/google', [AuthController::class, 'googleAuth']);
    Route::post('/auth/sso', [AuthController::class, 'sso']);
    Route::post('/sso', [AuthController::class, 'sso']);

    // Pemulihan Kata Sandi / Reset Password via Kode Acak 10 Digit ke Email
    Route::post('/auth/forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('/auth/verify-reset-code', [AuthController::class, 'verifyResetCode']);
    Route::post('/verify-reset-code', [AuthController::class, 'verifyResetCode']);
    Route::post('/auth/reset-password', [AuthController::class, 'resetPassword']);
    Route::post('/reset-password', [AuthController::class, 'resetPassword']);
});

// Polling status Google OAuth 2.0 (rate limit lebih longgar untuk polling 2 detik)
Route::middleware('throttle:60,1')->get('/auth/google/status/{state}', [AuthController::class, 'googleOAuthStatus']);

// ==========================================================
// 2. PROTECTED ROUTES (Wajib Login & Menggunakan Sanctum Bearer Token)
// ==========================================================

// Pesanan / Purchase Order: Wajib Token Sanctum valid
// - Customer hanya dapat mengakses pesanan miliknya sendiri
// - Admin dapat melihat seluruh pesanan menggunakan token admin yang valid
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/orders', [OrderApiController::class, 'index']);
    Route::post('/orders', [OrderApiController::class, 'store']);
    Route::get('/orders/{id}', [OrderApiController::class, 'show']);
    Route::post('/orders/{id}/pay-dp', [OrderApiController::class, 'uploadDpProof']);
    Route::post('/orders/{id}/pay-pelunasan', [OrderApiController::class, 'uploadPelunasanProof']);
    Route::post('/orders/{id}/confirm-installation', [OrderApiController::class, 'confirmInstallation']);
    Route::get('/orders/{id}/invoice', [OrderApiController::class, 'invoice']);
});

// Sesi Akun & Profil Pengguna (Khusus Customer)
Route::middleware(['auth:sanctum', 'api.customer'])->group(function () {
    // Sesi & Profil Pengguna
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/auth/complete-profile', [AuthController::class, 'completeProfile']);
    Route::post('/logout', [AuthController::class, 'logout']);
});

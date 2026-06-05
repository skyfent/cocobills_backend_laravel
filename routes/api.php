<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\UtilityController;

use App\Http\Controllers\AuthController;
use App\Http\Controllers\WalletController;
use App\Http\Controllers\BillController;
use App\Http\Controllers\PaystackWebhookController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\Api\ElectricityController;


Route::get('/categories/active', [UtilityController::class, 'getActiveCategories']);
Route::post('/user/validate-phone', [UtilityController::class, 'validatePhone']);
// Electricity endpoints (lookup and charge)
Route::get('/electricity/lookup', [ElectricityController::class, 'lookup']);
Route::post('/electricity/charge', [ElectricityController::class, 'charge']);

// Public
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
Route::post('/reset-password', [AuthController::class, 'resetPassword']);

Route::get('/categories', [BillController::class, 'categories']);
Route::get('/providers/{category}', [BillController::class, 'providers']);
Route::get('/rates', [BillController::class, 'rates']);
Route::get('/banners', [BillController::class, 'banners']);

// Paystack webhook - no auth
Route::post('/paystack/webhook', [PaystackWebhookController::class, 'handle'])
    ->middleware('paystack.signature');

// Protected - need Bearer token
Route::middleware('auth:sanctum')->group(function () {
    
    // Auth
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/profile', [AuthController::class, 'profile']);
    
    // Wallet
    Route::get('/wallet', [WalletController::class, 'index']);
    Route::post('/wallet/fund', [WalletController::class, 'fund']);
    Route::get('/wallet/transactions', [WalletController::class, 'transactions']);
    
    // Bills
    Route::post('/verify-meter', [BillController::class, 'verifyMeter']);
    Route::post('/verify-cable', [BillController::class, 'verifyCable']);
    Route::post('/verify-phone', [BillController::class, 'verifyPhone']);
    Route::post('/pay', [BillController::class, 'pay']);
    Route::get('/transactions', [BillController::class, 'transactions']);
    Route::get('/transaction/{reference}', [BillController::class, 'singleTransaction']);
    
    // Admin
    Route::middleware('admin')->prefix('admin')->group(function () {
        Route::get('/users', [AdminController::class, 'users']);
        Route::get('/transactions', [AdminController::class, 'transactions']);
        Route::post('/refund/{reference}', [AdminController::class, 'refund']);
        Route::get('/failed-jobs', [AdminController::class, 'failedJobs']);
    });
});
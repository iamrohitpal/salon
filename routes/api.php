<?php

use App\Http\Controllers\ApiController;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json(['status' => 'ok', 'app' => 'SalonHub']));

// Public API
Route::get('/salons', [ApiController::class, 'salons']);
Route::get('/salons/nearby', [ApiController::class, 'salons']);
Route::get('/salons/{slug}', [ApiController::class, 'salonDetail']);
Route::get('/salons/{slug}/availability', [ApiController::class, 'availability']);
Route::get('/salons/{slug}/qr', [ApiController::class, 'salonQr']);

// Payment Webhook
Route::post('/payments/razorpay/webhook', [ApiController::class, 'razorpayWebhook']);

// Protected Sanctum APIs
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/customer/bookings', [ApiController::class, 'customerBookings']);
    Route::post('/customer/bookings/{booking}/cancel', [ApiController::class, 'cancelCustomerBooking']);
    Route::get('/vendor/bookings', [ApiController::class, 'vendorBookings'])->middleware('role:vendor,super_admin');
});

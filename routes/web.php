<?php

use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CustomerDashboardController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\MarketplaceController;
use App\Http\Controllers\VendorDashboardController;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Language switcher
Route::post('/locale', [LocaleController::class, 'update'])->name('locale.update');

// Public Marketplace & Discovery
Route::get('/', [MarketplaceController::class, 'home'])->name('home');
Route::get('/salons', [MarketplaceController::class, 'home'])->name('salons.index');
Route::get('/salon/{slug}', [MarketplaceController::class, 'showSalon'])->name('salons.show');
Route::get('/pages/{slug}', [MarketplaceController::class, 'cmsPage'])->name('cms.show');

// Public Booking Availability, Checkout & Phone-Only Guest Booking
Route::get('/book/{slug}', [BookingController::class, 'checkoutPage'])->name('booking.checkout');
Route::post('/book/{slug}/slots', [BookingController::class, 'slots'])->name('booking.slots');
Route::post('/book/{slug}/quote', [BookingController::class, 'quote'])->name('booking.quote');
Route::post('/book/{slug}/reserve', [BookingController::class, 'reserveSlot'])->name('booking.reserve');
Route::post('/book/{slug}', [BookingController::class, 'store'])->name('booking.store');
Route::get('/booking/{code}/confirmation', [BookingController::class, 'confirmation'])->name('booking.confirmation');

// Auth
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
    Route::post('/auth/otp/send', [AuthController::class, 'sendOtp'])->name('auth.otp.send');
    Route::post('/auth/otp/verify', [AuthController::class, 'verifyOtp'])->name('auth.otp.verify');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.post');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Authenticated User Utilities
Route::middleware('auth')->group(function () {
    Route::post('/notifications/read', function (\Illuminate\Http\Request $request) {
        $request->user()->unreadNotifications->markAsRead();
        return back();
    })->name('notifications.read');

    Route::post('/impersonate/leave', function (\Illuminate\Http\Request $request) {
        $adminId = $request->session()->pull('impersonator_admin_id');
        if ($adminId) {
            $admin = User::where('id', $adminId)->where('role', 'super_admin')->first();
            if ($admin) {
                Auth::login($admin);
                return redirect('/admin/dashboard')->with('success', 'Returned to Super Admin panel.');
            }
        }
        return redirect('/');
    })->name('impersonate.leave');
});

// Customer Dashboard
Route::middleware(['auth', 'role:customer,super_admin'])->prefix('customer')->name('customer.')->group(function () {
    Route::get('/dashboard', [CustomerDashboardController::class, 'index'])->name('dashboard');
    Route::post('/bookings/{booking}/cancel', [CustomerDashboardController::class, 'cancel'])->name('bookings.cancel');
    Route::post('/bookings/{booking}/reschedule', [CustomerDashboardController::class, 'reschedule'])->name('bookings.reschedule');
    Route::post('/bookings/{booking}/review', [CustomerDashboardController::class, 'storeReview'])->name('bookings.review');
    Route::get('/bookings/{booking}/invoice', [CustomerDashboardController::class, 'downloadInvoice'])->name('bookings.invoice');
    Route::post('/favourites/toggle', [CustomerDashboardController::class, 'toggleFavourite'])->name('favourites.toggle');
    Route::post('/addresses', [CustomerDashboardController::class, 'storeAddress'])->name('addresses.store');
    Route::put('/profile', [CustomerDashboardController::class, 'updateProfile'])->name('profile.update');
});

// Vendor / Salon Owner Dashboard
Route::middleware(['auth', 'role:vendor,super_admin'])->prefix('vendor')->name('vendor.')->group(function () {
    Route::get('/dashboard', [VendorDashboardController::class, 'index'])->name('dashboard');
    Route::put('/salon', [VendorDashboardController::class, 'updateSalon'])->name('salon.update');
    Route::post('/salon', [VendorDashboardController::class, 'updateSalon'])->name('salon.update.post');
    Route::put('/hours', [VendorDashboardController::class, 'updateHours'])->name('hours.update');
    Route::post('/gallery', [VendorDashboardController::class, 'storeGalleryImage'])->name('gallery.store');
    Route::delete('/gallery/{image}', [VendorDashboardController::class, 'deleteGalleryImage'])->name('gallery.delete');
    Route::post('/services', [VendorDashboardController::class, 'storeService'])->name('services.store');
    Route::put('/services/{service}', [VendorDashboardController::class, 'updateService'])->name('services.update');
    Route::delete('/services/{service}', [VendorDashboardController::class, 'deleteService'])->name('services.delete');
    Route::post('/workers', [VendorDashboardController::class, 'storeWorker'])->name('workers.store');
    Route::put('/workers/{worker}', [VendorDashboardController::class, 'updateWorker'])->name('workers.update');
    Route::post('/blocked-slots', [VendorDashboardController::class, 'storeBlockedSlot'])->name('blocked-slots.store');
    Route::post('/bookings/{booking}/status', [VendorDashboardController::class, 'updateBookingStatus'])->name('bookings.status');
    Route::post('/qr/regenerate', [VendorDashboardController::class, 'regenerateQr'])->name('qr.regenerate');
    Route::post('/qr/toggle', [VendorDashboardController::class, 'toggleQr'])->name('qr.toggle');
    Route::get('/qr/download/{format}', [VendorDashboardController::class, 'downloadQr'])->name('qr.download');
    Route::post('/google-reviews/sync', [VendorDashboardController::class, 'syncGoogleReviews'])->name('google-reviews.sync');
});

// Super Admin Panel
Route::middleware(['auth', 'role:super_admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::post('/salons', [AdminDashboardController::class, 'storeSalon'])->name('salons.store');
    Route::put('/salons/{salon}', [AdminDashboardController::class, 'updateSalon'])->name('salons.update');
    Route::delete('/salons/{salon}', [AdminDashboardController::class, 'deleteSalon'])->name('salons.delete');
    Route::post('/salons/{salon}/status', [AdminDashboardController::class, 'updateSalonStatus'])->name('salons.status');
    Route::post('/salons/{salon}/payout', [AdminDashboardController::class, 'processPayout'])->name('salons.payout');
    Route::post('/salons/{salon}/sync-google-reviews', [AdminDashboardController::class, 'syncGoogleReviews'])->name('salons.sync-google-reviews');

    Route::post('/services', [AdminDashboardController::class, 'storeService'])->name('services.store');
    Route::put('/services/{service}', [AdminDashboardController::class, 'updateService'])->name('services.update');
    Route::delete('/services/{service}', [AdminDashboardController::class, 'deleteService'])->name('services.delete');

    Route::post('/workers', [AdminDashboardController::class, 'storeWorker'])->name('workers.store');
    Route::put('/workers/{worker}', [AdminDashboardController::class, 'updateWorker'])->name('workers.update');
    Route::delete('/workers/{worker}', [AdminDashboardController::class, 'deleteWorker'])->name('workers.delete');

    Route::post('/users', [AdminDashboardController::class, 'storeUser'])->name('users.store');
    Route::put('/users/{user}', [AdminDashboardController::class, 'updateUser'])->name('users.update');
    Route::delete('/users/{user}', [AdminDashboardController::class, 'deleteUser'])->name('users.delete');
    Route::post('/users/{user}/toggle', [AdminDashboardController::class, 'toggleUserStatus'])->name('users.toggle');
    Route::post('/users/{user}/impersonate', [AdminDashboardController::class, 'impersonateVendor'])->name('users.impersonate');

    Route::post('/bookings/{booking}/status', [AdminDashboardController::class, 'updateBookingStatus'])->name('bookings.status');

    Route::post('/qr/{qrCode}/toggle', [AdminDashboardController::class, 'toggleQr'])->name('qr.toggle');
    Route::post('/qr/{qrCode}/regenerate', [AdminDashboardController::class, 'regenerateQr'])->name('qr.regenerate');

    Route::put('/settings', [AdminDashboardController::class, 'updateSettings'])->name('settings.update');
    Route::post('/cities', [AdminDashboardController::class, 'storeCity'])->name('cities.store');
    Route::delete('/cities/{city}', [AdminDashboardController::class, 'deleteCity'])->name('cities.delete');
    Route::post('/categories', [AdminDashboardController::class, 'storeCategory'])->name('categories.store');
    Route::put('/categories/{category}', [AdminDashboardController::class, 'updateCategory'])->name('categories.update');
    Route::post('/categories/{category}/toggle', [AdminDashboardController::class, 'toggleCategory'])->name('categories.toggle');
    Route::delete('/categories/{category}', [AdminDashboardController::class, 'deleteCategory'])->name('categories.delete');
    Route::post('/service-types', [AdminDashboardController::class, 'storeServiceType'])->name('service-types.store');
    Route::put('/service-types/{serviceType}', [AdminDashboardController::class, 'updateServiceType'])->name('service-types.update');
    Route::post('/service-types/{serviceType}/toggle', [AdminDashboardController::class, 'toggleServiceType'])->name('service-types.toggle');
    Route::delete('/service-types/{serviceType}', [AdminDashboardController::class, 'deleteServiceType'])->name('service-types.delete');
    Route::post('/coupons', [AdminDashboardController::class, 'storeCoupon'])->name('coupons.store');
    Route::post('/coupons/{coupon}/toggle', [AdminDashboardController::class, 'toggleCoupon'])->name('coupons.toggle');
    Route::delete('/coupons/{coupon}', [AdminDashboardController::class, 'deleteCoupon'])->name('coupons.delete');
    Route::post('/cms-pages', [AdminDashboardController::class, 'storeCmsPage'])->name('cms.store');
    Route::put('/cms-pages/{cmsPage}', [AdminDashboardController::class, 'updateCmsPage'])->name('cms.update');
    Route::post('/faqs', [AdminDashboardController::class, 'storeFaq'])->name('faqs.store');
    Route::delete('/faqs/{faq}', [AdminDashboardController::class, 'deleteFaq'])->name('faqs.delete');
    Route::post('/reviews/{review}/moderate', [AdminDashboardController::class, 'moderateReview'])->name('reviews.moderate');
    Route::delete('/reviews/{review}', [AdminDashboardController::class, 'deleteReview'])->name('reviews.delete');
    Route::get('/export/bookings', [AdminDashboardController::class, 'exportBookingsCsv'])->name('export.bookings');
});

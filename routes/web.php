<?php

use App\Http\Controllers\LandingController;
use App\Http\Controllers\LiveViewController;
use App\Http\Controllers\PlayerAuthController;
use App\Http\Controllers\PrizeArtController;
use App\Http\Controllers\SpinActionController;
use App\Http\Controllers\SpinController;
use App\Http\Controllers\VoucherCodeController;
use App\Livewire\Player\PastPrizes;
use App\Livewire\Player\Register;
use App\Livewire\Player\RegistrationForm;
use App\Livewire\Player\VerifyOtp;
use App\Support\PrizeArt;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public
|--------------------------------------------------------------------------
*/
Route::get('/', [LandingController::class, 'index'])
    ->middleware('player.mobile')->name('home');

// Public event-screen display + its realtime bootstrap endpoint.
Route::get('/live-view', [LiveViewController::class, 'index'])->name('live-view');
Route::get('/live-view/active-spin', [LiveViewController::class, 'active'])->name('live-view.active');

// LED roadshow display — same adaptive stage and realtime endpoint as /live-view.
Route::get('/roadshow-live', [LiveViewController::class, 'roadshow'])->name('roadshow-live');

// Same as /roadshow-live, but idle shows an admin-uploaded image slideshow
// (full takeover) instead of the idle-spinning wheel.
Route::get('/front-view', [LiveViewController::class, 'frontView'])->name('front-view');

// A winner's ticket and its code images — the code itself is the secret, so
// these have no auth gate (same pattern as a password-reset link). The ticket is
// polled by every phone showing one, so it skips the session.
Route::get('/voucher/{code}/ticket', [VoucherCodeController::class, 'ticket'])
    ->withoutMiddleware('web')
    ->name('voucher.ticket');
Route::get('/voucher/{code}/qr', [VoucherCodeController::class, 'qr'])->name('voucher.qr');
Route::get('/voucher/{code}/barcode', [VoucherCodeController::class, 'barcode'])->name('voucher.barcode');

// Drawn voucher pictures for prizes without an uploaded image. Cacheable, so
// no session or cookies.
Route::get('/prize-art/{style}/{amount}', [PrizeArtController::class, 'voucher'])
    ->whereIn('style', [PrizeArt::STYLE_VOUCHER, PrizeArt::STYLE_COFFEE])
    ->where('amount', '[0-9]{1,4}')
    ->withoutMiddleware('web')
    ->name('prize-art.voucher');

/*
|--------------------------------------------------------------------------
| Player registration & OTP (guest-ish; guarded internally)
|--------------------------------------------------------------------------
*/
Route::middleware('player.mobile')->group(function () {
    Route::get('/register', Register::class)->name('player.register');
    Route::get('/verify-otp', VerifyOtp::class)->name('player.verify-otp');
});
Route::post('/logout', [PlayerAuthController::class, 'logout'])
    ->middleware('player.mobile')->name('player.logout');

/*
|--------------------------------------------------------------------------
| Authenticated player area
|--------------------------------------------------------------------------
*/
Route::middleware(['player.mobile', 'player'])->group(function () {
    // Dynamic registration form (must be completed before spinning).
    Route::get('/player/form', RegistrationForm::class)->name('player.form');

    // Spin experience requires the form to be complete.
    Route::middleware('player.form')->group(function () {
        Route::get('/spin', [SpinController::class, 'index'])->name('spin');
        Route::get('/result/{spin}', [SpinController::class, 'result'])->name('spin.result');
        Route::get('/my-prizes', PastPrizes::class)->name('player.prizes');

        // Secure spin action endpoints (session-authenticated JSON).
        Route::prefix('spin')->name('spin.')->group(function () {
            Route::get('/api/eligibility', [SpinActionController::class, 'eligibility'])->name('eligibility');
            Route::post('/api/geofence-check', [SpinActionController::class, 'geofenceCheck'])->name('geofence');
            Route::post('/api/queue', [SpinActionController::class, 'joinQueue'])
                ->middleware('throttle:30,1')->name('queue');
            Route::post('/api/start', [SpinActionController::class, 'start'])
                ->middleware('throttle:12,1')->name('start');
            Route::get('/api/active', [SpinActionController::class, 'active'])->name('active');
            Route::post('/api/{spin}/complete', [SpinActionController::class, 'complete'])->name('complete');
        });
    });
});

require __DIR__.'/admin.php';

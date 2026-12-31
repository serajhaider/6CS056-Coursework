<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\DiscoveryController;
use App\Http\Controllers\PlaceController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\StudioController;
use App\Http\Controllers\WalkController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DiscoveryController::class, 'home'])->name('home');
Route::get('/explore', [DiscoveryController::class, 'index'])->name('explore');
Route::get('/shoots/{package:slug}', [DiscoveryController::class, 'show'])->name('package');
Route::get('/photos/{photo}', [DiscoveryController::class, 'image'])->name('photo');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'login'])->name('login');
    Route::get('/email/{mode}', fn (string $mode) => view('auth', compact('mode')))->whereIn('mode', ['register', 'signin', 'code'])->name('email');
    Route::post('/email/{mode}', [AuthController::class, 'submit'])->whereIn('mode', ['register', 'signin', 'code'])->middleware('throttle:8,1,authenticate:')->name('authenticate');
    Route::view('/verify', 'auth', ['mode' => 'verify'])->name('verification.notice');
    Route::post('/verify', [AuthController::class, 'verify'])->middleware('throttle:10,1,verify:')->name('verify');
    Route::post('/resend', [AuthController::class, 'resend'])->middleware('throttle:4,5,resend:')->name('resend');
    Route::view('/forgot', 'auth', ['mode' => 'forgot'])->name('password.request');
    Route::post('/forgot', [AuthController::class, 'forgot'])->middleware('throttle:4,5,password.email:')->name('password.email');
    Route::get('/reset/{token}', fn (string $token) => view('auth', compact('token') + ['mode' => 'reset']))->name('password.reset');
    Route::post('/reset', [AuthController::class, 'reset'])->middleware('throttle:6,1,password.update:')->name('password.update');
});
Route::post('/google', [AuthController::class, 'google'])->middleware('throttle:10,1,google:')->name('google');
Route::get('/google/callback', [AuthController::class, 'callback'])->name('google.callback');
Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('/account', 'account')->name('account');
    Route::patch('/account', [AccountController::class, 'update'])->name('profile');
    Route::view('/sign-out', 'sign-out')->name('signout');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::middleware('can:customer')->group(function () {
        Route::get('/saved', [AccountController::class, 'saved'])->name('saved');
        Route::post('/saved/{kind}/{id}', [AccountController::class, 'toggle'])->whereIn('kind', ['shoots', 'places'])->whereNumber('id')->name('save');
    });
});

Route::middleware(['auth', 'verified', 'can:studio'])->prefix('studio')->group(function () {
    Route::get('/', [StudioController::class, 'dashboard'])->name('studio');
    Route::prefix('{section}')->where(['section' => 'packages|photos|locations|categories|slots|walks', 'record' => '[0-9]+'])->group(function () {
        Route::resource('records', StudioController::class);
    });
});

Route::get('/shoots/{package:slug}/slots', [BookingController::class, 'slots'])->middleware('throttle:60,1,slots:')->name('slots');
Route::middleware(['auth', 'verified'])->controller(BookingController::class)->group(function () {
    Route::get('/bookings', 'index')->name('bookings');
    Route::get('/bookings/{booking}', 'show')->name('bookings.show');
    Route::patch('/bookings/{booking}', 'decide')->name('bookings.decide');
    Route::prefix('shoots/{package:slug}/book')->middleware('can:customer')->group(function () {
        Route::get('/', 'create')->name('book');
        Route::post('/review', 'review')->name('book.review');
        Route::post('/', 'store')->name('book.store');
        Route::post('/discard', 'discard')->name('book.discard');
    });
});

Route::get('/places', [PlaceController::class, 'index'])->name('places.index');
Route::get('/places/{location}', [PlaceController::class, 'show'])->name('places.show');
Route::get('/places/{location}/forecast', [PlaceController::class, 'forecast'])->middleware('throttle:30,1,places.forecast:')->name('places.forecast');
Route::get('/studio/geocode', [PlaceController::class, 'geocode'])->middleware(['auth', 'verified', 'can:studio', 'throttle:12,1,geocode:'])->name('geocode');

Route::middleware(['auth', 'verified', 'can:customer'])->group(function () {
    Route::post('/walks/{walk}', [WalkController::class, 'register'])->name('walks.register');
    Route::delete('/walks/{walk}', [WalkController::class, 'withdraw'])->name('walks.withdraw');
    Route::post('/bookings/{booking}/reviews', [ReviewController::class, 'store'])->name('reviews.store');
    Route::resource('reviews', ReviewController::class)->only(['update', 'destroy']);
});
Route::post('/reviews/{review}/moderate', [ReviewController::class, 'moderate'])->middleware(['auth', 'verified', 'can:studio'])->name('reviews.moderate');

<?php

use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\RecoveryCodeController;
use Illuminate\Support\Facades\Route;

// Public pages
Route::view('/', 'home')->name('home');
Route::view('/terms', 'legal.terms')->name('terms');
Route::view('/privacy', 'legal.privacy')->name('privacy');

// Guests only (logged-in users are sent to their dashboard instead)
Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'create'])->name('register');

    Route::post('/register/alias', [RegisterController::class, 'regenerateAlias'])
        ->middleware('throttle:20,1')   // at most 20 new suggestions per minute
        ->name('register.alias');

    Route::post('/register', [RegisterController::class, 'store'])
        ->middleware('throttle:5,1')    // at most 5 sign-up attempts per minute
        ->name('register.store');

    // Temporary page until Step 3.3 builds the real login.
    Route::view('/login', 'auth.login-placeholder')->name('login');
});

// Logged-in users only
Route::middleware('auth')->group(function () {
    Route::view('/dashboard', 'dashboard')->name('dashboard');
    Route::get('/recovery-codes', [RecoveryCodeController::class, 'show'])->name('recovery-codes.show');
});
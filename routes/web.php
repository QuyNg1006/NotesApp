<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\ProfileController;

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\NewPasswordController;



Route::middleware('auth')->group(function () {

    Route::get('/email/verify', [
        EmailVerificationController::class,
        'notice'
    ])->name('verification.notice');

    Route::get('/email/verify/{id}/{hash}', [
        EmailVerificationController::class,
        'verify'
    ])
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');

    Route::post('/email/verification-notification', [
        EmailVerificationController::class,
        'resend'
    ])
        ->middleware('throttle:6,1')
        ->name('verification.send');

});




Route::middleware('guest')->group(function () {

    // Register
    Route::get('/register', [
        RegisteredUserController::class,
        'create'
    ])->name('register');

    Route::post('/register', [
        RegisteredUserController::class,
        'store'
    ])->middleware('throttle:6,1');


    // Login
    Route::get('/login', [
        AuthenticatedSessionController::class,
        'create'
    ])->name('login');

    Route::post('/login', [
        AuthenticatedSessionController::class,
        'store'
    ])->middleware('throttle:6,1');


    // Forgot Password
    Route::get('/forgot-password', [
        PasswordResetLinkController::class,
        'create'
    ])->name('password.request');

    Route::post('/forgot-password', [
        PasswordResetLinkController::class,
        'store'
    ])
        ->middleware('throttle:6,1')
        ->name('password.email');


    // Reset Password
    Route::get('/reset-password/{token}', [
        NewPasswordController::class,
        'create'
    ])->name('password.reset');

    Route::post('/reset-password', [
        NewPasswordController::class,
        'store'
    ])
        ->middleware('throttle:6,1')
        ->name('password.store');

});



Route::middleware('auth')->group(function () {

    // Dashboard
    Route::view('/', 'dashboard')
        ->name('dashboard');


    // Profile Management
    Route::get('/profile', [
        ProfileController::class,
        'edit'
    ])
        ->name('profile.edit');

    Route::patch('/profile', [
        ProfileController::class,
        'update'
    ])
        ->name('profile.update');


    Route::patch('/profile/password', [ProfileController::class, 'updatePassword'])
        ->middleware('throttle:6,1')->name('profile.password.update');
    Route::patch('/profile/preferences', [ProfileController::class, 'updatePreferences'])
        ->name('profile.preferences.update');

    // Avatar Management
    Route::post('/profile/avatar', [
        ProfileController::class,
        'updateAvatar'
    ])
        ->name('profile.avatar.update');

    Route::delete('/profile/avatar', [
        ProfileController::class,
        'deleteAvatar'
    ])
        ->name('profile.avatar.delete');


    // Logout
    Route::post('/logout', [
        AuthenticatedSessionController::class,
        'destroy'
    ])->name('logout');

});

require __DIR__.'/notes.php';
require __DIR__.'/advanced-notes.php';

<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\CurrencyController;
use App\Http\Controllers\Admin\SequenceController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\TaxRateController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\TwoFactorController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

// --- Invités ---
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:20,1');
    Route::get('/forgot-password', [PasswordController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [PasswordController::class, 'email'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordController::class, 'reset'])->name('password.reset');
    Route::post('/reset-password', [PasswordController::class, 'update'])->middleware('throttle:5,1')->name('password.update');
});
Route::post('/locale', [ProfileController::class, 'guestLocale'])->name('locale.guest');

// --- Connecté, avant la double authentification ---
Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/two-factor/challenge', [TwoFactorController::class, 'challenge'])->name('two-factor.challenge');
    Route::post('/two-factor/challenge', [TwoFactorController::class, 'verify'])->middleware('throttle:10,1');
    Route::get('/two-factor/setup', [TwoFactorController::class, 'setup'])->name('two-factor.setup');
    Route::post('/two-factor/setup', [TwoFactorController::class, 'confirm'])->middleware('throttle:10,1')->name('two-factor.confirm');
});

// --- Application ---
Route::middleware(['auth', 'active', '2fa'])->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::get('/two-factor/recovery-codes', [TwoFactorController::class, 'recovery'])->name('two-factor.recovery');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'password'])->name('profile.password');

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::middleware('permission:users.manage')->group(function () {
            Route::resource('users', UserController::class)->except(['show', 'destroy']);
            Route::post('users/{user}/reset-2fa', [UserController::class, 'resetTwoFactor'])->name('users.reset-2fa');
            Route::post('users/grant/{admin}', [UserController::class, 'grant'])->name('users.grant');
        });
        Route::middleware('permission:settings.manage')->group(function () {
            Route::get('settings', [SettingController::class, 'edit'])->name('settings.edit');
            Route::put('settings', [SettingController::class, 'update'])->name('settings.update');
            Route::resource('tax-rates', TaxRateController::class)->except(['show', 'destroy']);
            Route::get('currencies', [CurrencyController::class, 'index'])->name('currencies.index');
            Route::put('currencies', [CurrencyController::class, 'update'])->name('currencies.update');
            Route::get('sequences', [SequenceController::class, 'index'])->name('sequences.index');
            Route::put('sequences', [SequenceController::class, 'update'])->name('sequences.update');
        });
        Route::get('audit', AuditLogController::class)->middleware('permission:audit.view')->name('audit.index');
    });
});

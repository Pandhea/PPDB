<?php

use App\Http\Controllers\FoundationAuthController;
use App\Http\Controllers\FoundationDashboardController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/masuk', [FoundationAuthController::class, 'showLogin'])->name('account.login');
    Route::post('/masuk', [FoundationAuthController::class, 'login'])->middleware('throttle:10,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/keluar', [FoundationAuthController::class, 'logout'])->name('account.logout');
    Route::get('/', [FoundationDashboardController::class, 'index'])->name('dashboard');
});

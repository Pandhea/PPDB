<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\SchoolAdminController;
use App\Http\Controllers\WebAuthController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::get('/csrf-token', fn () => response()->json(['token' => csrf_token()]));
Route::post('/api/konversi/preview', [RegistrationController::class, 'previewConversionToken'])->middleware('throttle:10,1');
Route::post('/api/konversi/redeem', [RegistrationController::class, 'redeemConversionToken'])->middleware('throttle:10,1');
Route::get('/auth/google', [AuthController::class, 'redirectToGoogle']);
Route::get('/auth/google/callback', [AuthController::class, 'handleGoogleCallback']);

Route::middleware('guest')->group(function () {
    Route::get('/masuk', [WebAuthController::class, 'showLogin'])->name('account.login');
    Route::post('/masuk', [WebAuthController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/daftar-akun', [WebAuthController::class, 'showRegistration'])->name('account.register');
    Route::post('/daftar-akun', [WebAuthController::class, 'register'])->middleware('throttle:5,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/keluar', [WebAuthController::class, 'logout'])->name('account.logout');
    Route::get('/pendaftaran', [RegistrationController::class, 'create'])->name('registration.create');
    Route::post('/pendaftaran', [RegistrationController::class, 'storeOnline'])
        ->middleware('throttle:5,1')
        ->name('registration.store');
    Route::get('/dashboard-pendaftar', [RegistrationController::class, 'dashboard'])->name('registration.dashboard');
    Route::post('/pembayaran', [RegistrationController::class, 'submitPayment'])->name('registration.payment');
    Route::get('/bukti-pendaftaran', [RegistrationController::class, 'receipt'])->name('registration.receipt');
    Route::post('/konversi-sma/token', [RegistrationController::class, 'issueConversionToken'])
        ->middleware('throttle:5,1')
        ->name('registration.conversion-token');
    Route::post('/ppdb/registrations', [RegistrationController::class, 'store']);
});

Route::middleware(['auth', 'school-admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [SchoolAdminController::class, 'index'])->name('dashboard');
    Route::get('/jalur', [SchoolAdminController::class, 'pathways'])->name('pathways');
    Route::post('/jalur', [SchoolAdminController::class, 'storePathway'])->name('pathways.store');
    Route::patch('/jalur/{pathway}', [SchoolAdminController::class, 'updatePathway'])->name('pathways.update');
    Route::post('/jalur/{pathway}/hitung-ranking', [SchoolAdminController::class, 'calculateRanking'])->name('pathways.ranking');
    Route::get('/dokumen/{document}/file', [SchoolAdminController::class, 'downloadDocument'])->name('documents.download');
    Route::patch('/dokumen/{document}', [SchoolAdminController::class, 'verifyDocument'])->name('documents.verify');
    Route::post('/pendaftaran/{registration}/nilai', [SchoolAdminController::class, 'saveTestScore'])->name('scores.store');
    Route::post('/pendaftaran/{registration}/pengumuman', [SchoolAdminController::class, 'publishResult'])->name('announcements.publish');
    Route::patch('/pembayaran/{payment}', [SchoolAdminController::class, 'verifyPayment'])->name('payments.verify');
    Route::get('/pembayaran/{payment}/bukti', [SchoolAdminController::class, 'downloadPaymentProof'])->name('payments.download');
});

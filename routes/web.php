<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DownloadController;
use App\Http\Controllers\ToolController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ToolController::class, 'home'])->name('home');
Route::view('/privacy', 'legal', ['page' => 'privasi', 'title' => 'Privacy Policy'])->name('privacy');
Route::view('/terms', 'legal', ['page' => 'ketentuan', 'title' => 'Terms of Service'])->name('terms');
Route::get('/tools/{tool}', [ToolController::class, 'show'])->name('tools.show');

Route::get('/download', [DownloadController::class, 'page'])->name('download');
Route::post('/api/info', [DownloadController::class, 'info'])->name('download.info')->middleware('throttle:30,1');
Route::get('/api/download', [DownloadController::class, 'download'])->name('download.file')->middleware('throttle:30,1');
Route::post('/api/formats', [DownloadController::class, 'formats'])->name('download.formats');
Route::post('/api/start', [DownloadController::class, 'start'])->name('download.start')->middleware('throttle:30,1');
Route::get('/api/status/{id}', [DownloadController::class, 'status'])->name('download.status');
Route::get('/api/file/{id}', [DownloadController::class, 'file'])->name('download.result');


// Akun: masuk, daftar, lupa password, Google
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:6,1');
    Route::get('/forgot-password', [AuthController::class, 'showForgot'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendReset'])->middleware('throttle:30,1')->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'reset'])->middleware('throttle:10,1')->name('password.update');
    Route::get('/auth/google', [AuthController::class, 'googleRedirect'])->name('google.redirect');
    Route::get('/auth/google/callback', [AuthController::class, 'googleCallback'])->name('google.callback');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Alamat lama (bahasa Indonesia) tetap jalan, dialihkan permanen ke alamat baru
foreach (['masuk' => 'login', 'daftar' => 'register', 'lupa-password' => 'forgot-password', 'privasi' => 'privacy', 'ketentuan' => 'terms'] as $old => $new) {
    Route::permanentRedirect('/'.$old, '/'.$new);
}
Route::get('/alat/{tool}', fn (string $tool) => redirect()->route('tools.show', \App\Http\Controllers\ToolController::publicSlug($tool), 301));

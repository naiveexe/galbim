<?php

use App\Http\Controllers\DownloadController;
use App\Http\Controllers\OfficeController;
use App\Http\Controllers\ToolController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ToolController::class, 'home'])->name('home');
Route::get('/alat/{tool}', [ToolController::class, 'show'])->name('tools.show');

Route::get('/download', [DownloadController::class, 'page'])->name('download');
Route::post('/api/info', [DownloadController::class, 'info'])->name('download.info');
Route::get('/api/download', [DownloadController::class, 'download'])->name('download.file');
Route::post('/api/formats', [DownloadController::class, 'formats'])->name('download.formats');
Route::post('/api/start', [DownloadController::class, 'start'])->name('download.start');
Route::get('/api/status/{id}', [DownloadController::class, 'status'])->name('download.status');
Route::get('/api/file/{id}', [DownloadController::class, 'file'])->name('download.result');

Route::post('/api/office/{tool}', [OfficeController::class, 'convert'])->name('office.convert');

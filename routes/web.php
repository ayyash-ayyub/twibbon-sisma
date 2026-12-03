<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->to(auth()->check() ? '/home' : '/login');
});

Auth::routes();

Route::get('/home', [App\Http\Controllers\HomeController::class, 'index'])->name('home');

Route::middleware('auth')->group(function () {
    Route::get('/twibbon', [App\Http\Controllers\TwibbonController::class, 'index'])->name('twibbon.index');
});

// Publicly reachable so the device that scans the QR code (not necessarily
// the logged-in user) can view the card and record attendance.
Route::get('/presensi/{user}', [App\Http\Controllers\PresensiController::class, 'show'])->name('presensi.show');
Route::post('/presensi/{user}', [App\Http\Controllers\PresensiController::class, 'store'])->name('presensi.store');

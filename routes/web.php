<?php

use App\Http\Controllers\WeddingController;
use App\Http\Controllers\WeddingPhotoController;
use Illuminate\Support\Facades\Route;

Route::get('/wedding-artwork/{slot}', [WeddingPhotoController::class, 'show'])->name('wedding.artwork');
Route::post('/hosts/photos/{slot}', [WeddingPhotoController::class, 'save'])->middleware(['auth', 'throttle:30,1'])->name('wedding.artwork.save');

Route::controller(WeddingController::class)->group(function () {
    Route::get('/', 'home');
    Route::get('/wedding-photo', 'photo')->name('wedding.photo');
    Route::get('/rsvp/{invitation:token}', 'invitation')->name('invitation');
    Route::post('/rsvp/{invitation:token}', 'confirm')->middleware('throttle:20,1');
    Route::get('/hosts/login', 'loginForm')->middleware('guest')->name('login');
    Route::post('/hosts/login', 'login')->middleware(['guest', 'throttle:5,1']);
    Route::middleware('auth')->prefix('hosts')->group(function () {
        Route::get('/', 'dashboard')->name('dashboard');
        Route::get('/settings', 'settings')->name('wedding.settings');
        Route::post('/settings', 'saveSettings');
        Route::post('/guests', 'add');
        Route::get('/guests/print', 'printGuests');
        Route::get('/guests/{invitation}/qr', 'qr')->name('qr');
        Route::post('/logout', 'logout');
    });
});

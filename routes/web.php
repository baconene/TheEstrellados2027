<?php

use App\Http\Controllers\WeddingController;
use App\Support\InvitationImportKey;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::get('/invitation-import/status', function () {
    $seeder = app(\Database\Seeders\InitialGuestSeeder::class);
    $expected = collect($seeder->names())->map($seeder::nameKey(...))->unique();
    $existing = \App\Models\Invitation::pluck('invited_name')->map($seeder::nameKey(...));
    return response()->json([
        'public_key' => base64_encode(sodium_crypto_box_publickey(InvitationImportKey::pair())),
        'applied' => DB::table('migrations')->where('migration', '2026_12_07_010000_seed_initial_guest_invitations')->exists(),
        'matched' => $expected->intersect($existing)->count(),
    ])->header('Cache-Control', 'no-store');
});

Route::controller(WeddingController::class)->group(function () {
    Route::get('/', 'home');
    Route::get('/rsvp/{invitation:token}', 'invitation')->name('invitation');
    Route::post('/rsvp/{invitation:token}', 'confirm')->middleware('throttle:20,1');
    Route::get('/hosts/login', 'loginForm')->middleware('guest')->name('login');
    Route::post('/hosts/login', 'login')->middleware(['guest', 'throttle:5,1']);
    Route::middleware('auth')->prefix('hosts')->group(function () {
        Route::get('/', 'dashboard')->name('dashboard');
        Route::post('/guests', 'add');
        Route::get('/guests/print', 'printGuests');
        Route::get('/guests/{invitation}/qr', 'qr')->name('qr');
        Route::post('/logout', 'logout');
    });
});

<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PollingController;
use App\Http\Controllers\Api\NotifikasiController;

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth:sanctum');

// Route publik
Route::get('/polling', [PollingController::class, 'index']);
Route::get('/polling/{id}/pilihan', [PollingController::class, 'pilihan']);
Route::get('/polling/{id}/hasil', [PollingController::class, 'hasil']);
Route::get('/polling/{id}', [PollingController::class, 'show']);

// Route yang membutuhkan autentikasi
Route::middleware('auth:sanctum')->group(function () {

    // User
    Route::post('/polling/{id}/vote', [PollingController::class, 'vote']);
    Route::get('/riwayat-voting', [PollingController::class, 'riwayat']);
    Route::get('/profile', [AuthController::class, 'profile']);
    Route::post('/profile', [AuthController::class, 'updateProfile']);

    // Notifikasi (User & Admin)
    Route::get('/notifikasi', [NotifikasiController::class, 'index']);
    Route::post('/notifikasi/read-all', [NotifikasiController::class, 'markReadAll']);
    Route::post('/notifikasi/bulk-delete', [NotifikasiController::class, 'bulkDelete']);
    Route::delete('/notifikasi', [NotifikasiController::class, 'destroyAll']);
    Route::post('/notifikasi/{id}/read', [NotifikasiController::class, 'markRead']);
    Route::delete('/notifikasi/{id}', [NotifikasiController::class, 'destroy']);
});

if (app()->environment('local')) {
    $loginHandler = function (\Illuminate\Http\Request $r) {
        $data = $r->validate(['email' => 'required|email']);
        $user = \App\Models\User::where('email', $data['email'])
            ->where('role', 'user')->where('status', 'aktif')->firstOrFail();
        return response()->json(['success' => true, 'data' => [
            'user' => $user,
            'token' => $user->createToken('mobile-dev')->plainTextToken,
        ]]);
    };
    Route::post('/dev-login', $loginHandler);
    Route::post('/login', $loginHandler);
}

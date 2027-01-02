<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CheckInController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\StudioMediaController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::apiResource('media', MediaController::class)
    ->only(['index', 'show'])
    ->parameters(['media' => 'media']);


Route::middleware('auth:api')->group(function () {

    // Peminjaman dan pengembalian media (role user).
    Route::middleware('role:user')->group(function () {
        Route::get('/loans', [LoanController::class, 'index']);
        Route::post('/media/{media}/borrow', [LoanController::class, 'borrow']);
        Route::post('/loans/{loan}/return', [LoanController::class, 'returnMedia']);
    });

    // Akun
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/refresh', [AuthController::class, 'refresh']);

    // Pengguna & koleksi media (relasi many-to-many, Modul 4).
    // Koleksi bersifat pribadi: hanya pemiliknya yang boleh akses (dicek di UserController).
    Route::get('/users', [UserController::class, 'index']);
    Route::get('/users/{user}', [UserController::class, 'show']);
    Route::get('/users/{user}/collection', [UserController::class, 'collection']);
    Route::post('/users/{user}/collection', [UserController::class, 'addToCollection']);
    Route::delete('/users/{user}/collection/{media}', [UserController::class, 'removeFromCollection']);

        Route::prefix('studio')
        ->middleware('role:creator')
        ->group(function () {
            Route::apiResource('media', StudioMediaController::class)
                ->names('studio.media')
                ->parameters(['media' => 'media']);
        });

    // Daily check-in & streak
    Route::post('/check-ins', [CheckInController::class, 'store']);
    Route::get('/check-ins/status', [CheckInController::class, 'status']);
});

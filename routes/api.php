<?php

use App\Http\Controllers\MediaController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// ---------- CRUD Media ----------
// parameters() dipakai agar nama parameter tetap {media}
// (tanpa ini Laravel mengubah "media" menjadi "medium" dan route model binding gagal)
Route::apiResource('media', MediaController::class)->parameters(['media' => 'media']);

// ---------- Pengguna & koleksi media (relasi many-to-many) ----------
Route::get('/users', [UserController::class, 'index']);
Route::get('/users/{user}', [UserController::class, 'show']);
Route::get('/users/{user}/collection', [UserController::class, 'collection']);

// Custom action di luar CRUD standar (mengubah relasi / pivot table)
Route::post('/users/{user}/collection', [UserController::class, 'addToCollection']);
Route::delete('/users/{user}/collection/{media}', [UserController::class, 'removeFromCollection']);

<?php

use App\Http\Controllers\api\UserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;


Route::controller(UserController::class)->group(function () {


    Route::post('register', 'register');
    Route::post('login', 'login');

    // Rute Terproteksi (memerlukan autentikasi, contoh: Sanctum)
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout', 'logout');
        Route::post('refresh', 'refresh');
        Route::get('user', 'userProfile');
    });
});

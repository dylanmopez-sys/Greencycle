<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\TreesController;
use Illuminate\Support\Facades\Route;

// Anyone can register or log in; throttle:5,1 caps abuse at 5 attempts per minute per IP.
Route::post('register', [AuthController::class, 'register'])->middleware('throttle:5,1')->name('register');

Route::post('login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login');
Route::middleware('auth:sanctum')->group(function (): void {

    Route::post('logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('user', [AuthController::class, 'me'])->name('user');

    Route::get('/trees', [TreesController::class, 'index']);
    Route::get('/trees/{id}', [TreesController::class, 'show']);
    Route::post('/trees', [TreesController::class, 'create']);
    Route::post('/trees/{tree}/care', [TreesController::class, 'care']);

    Route::get('/shop/items', [ShopController::class, 'index']);
    Route::post('/shop/purchases', [ShopController::class, 'store']);

    Route::get('/inventory', [InventoryController::class, 'index']);
    Route::post('/inventory/{item}/use', [InventoryController::class, 'use']);

});

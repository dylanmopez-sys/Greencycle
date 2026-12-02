<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\TreesController;
use Illuminate\Support\Facades\Route;

// Cualquier persona puede registrarse o iniciar sesión; throttle:5,1 limita a 5 intentos por minuto por IP.
Route::post('register', [AuthController::class, 'register'])->middleware('throttle:5,1')->name('register');
Route::post('login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('api.login');

Route::middleware('auth:sanctum')->group(function (): void {

    Route::post('logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('user', [AuthController::class, 'me'])->name('user');

    Route::get('/trees', [TreesController::class, 'index']);
    Route::get('/trees/{id}', [TreesController::class, 'show']);
    Route::post('/trees', [TreesController::class, 'create']);
    Route::post('/trees/{tree}/care', [TreesController::class, 'care']);
    Route::post('/trees/{tree}/harvest', [TreesController::class, 'harvest']);

    Route::get('/shop/items', [ShopController::class, 'index']);
    Route::post('/shop/purchases', [ShopController::class, 'store']);

    Route::get('/inventory', [InventoryController::class, 'index']);
    Route::post('/inventory/{item}/use', [InventoryController::class, 'use']);

});

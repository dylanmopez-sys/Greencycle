<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\TreesController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::view('/login', 'login')->name('login');

Route::view('/login', 'login')->name('login');
Route::view('/tienda', 'shop')->name('shop');
Route::view('/inventario', 'inventory')->name('inventory');

// Plantar arbol
// Route::post('/trees/create/{user_id}/{seed_id}', [TreesController::class, 'create']);

// Mostrar lista de arboles
// Route::get('/trees/list', [TreesController::class, 'index']);

// Mostrar arbol por id
// Route::get('/trees/{id}', [TreesController::class, 'show']);

<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\StockMovementController;
use App\Http\Controllers\UserController;

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // AJAX endpoint para DataTables
    Route::get('products/data', [ProductController::class, 'data'])->name('products.data');

    // Stock movement endpoint (handled by StockMovementController)
    Route::post('stock-movement/{product}', [StockMovementController::class, 'store'])->name('stock-movement.store');

    // Users CRUD
    Route::get('users/data', [UserController::class, 'data'])->name('users.data');
    Route::resource('users', UserController::class);

    Route::resource('products', ProductController::class);
});

Route::get('/', function () {
    return view('index');
})->middleware('auth')->name('index');

require __DIR__.'/auth.php';

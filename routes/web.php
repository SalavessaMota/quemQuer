<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\InterestController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\MyItemController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('doacoes', [ItemController::class, 'index'])->name('items.index');
Route::inertia('sobre', 'About')->name('about');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('doar', [ItemController::class, 'create'])->name('items.create');
    Route::post('doacoes', [ItemController::class, 'store'])->middleware('throttle:20,1')->name('items.store');
    Route::get('doacoes/{item}/editar', [ItemController::class, 'edit'])->name('items.edit');
    // POST instead of PUT so photo uploads can be sent as multipart form data.
    Route::post('doacoes/{item}', [ItemController::class, 'update'])->name('items.update');
    Route::delete('doacoes/{item}', [ItemController::class, 'destroy'])->name('items.destroy');

    Route::get('minhas-doacoes', [MyItemController::class, 'index'])->name('items.mine');
    Route::patch('doacoes/{item}/estado', [MyItemController::class, 'updateStatus'])->name('items.status');

    Route::get('pedidos', [InterestController::class, 'index'])->name('interests.index');
    Route::post('doacoes/{item}/interesse', [InterestController::class, 'store'])->middleware('throttle:20,1')->name('interests.store');
    Route::patch('pedidos/{interest}', [InterestController::class, 'update'])->name('interests.update');
});

Route::get('doacoes/{item}', [ItemController::class, 'show'])->name('items.show');

require __DIR__.'/settings.php';

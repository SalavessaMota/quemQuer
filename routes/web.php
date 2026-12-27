<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\InterestController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\LegalController;
use App\Http\Controllers\MyItemController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', HomeController::class)->name('home');
Route::get('doacoes', [ItemController::class, 'index'])->name('items.index');
Route::inertia('sobre', 'About')->name('about');

Route::get('regras', [LegalController::class, 'rules'])->name('legal.rules');
Route::get('termos', [LegalController::class, 'terms'])->name('legal.terms');
Route::get('privacidade', [LegalController::class, 'privacy'])->name('legal.privacy');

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
    // A request may have been withdrawn in the meantime; say so instead of showing a 404.
    $requestGone = function () {
        Inertia::flash('toast', ['type' => 'warning', 'message' => 'Este pedido já não existe.']);

        return to_route('interests.index');
    };

    Route::patch('pedidos/{interest}', [InterestController::class, 'update'])->name('interests.update')->missing($requestGone);
    Route::delete('pedidos/{interest}', [InterestController::class, 'destroy'])->name('interests.destroy')->missing($requestGone);
});

Route::get('doacoes/{item}', [ItemController::class, 'show'])->name('items.show');

require __DIR__.'/settings.php';

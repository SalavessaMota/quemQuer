<?php

use App\Http\Controllers\Admin\ModerationController;
use App\Http\Controllers\BlockController;
use App\Http\Controllers\ConversationController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InterestController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\ItemPhotoController;
use App\Http\Controllers\LegalController;
use App\Http\Controllers\MyItemController;
use App\Http\Controllers\RatingController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\SuspendedAccountController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', HomeController::class)->name('home');
Route::get('sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('robots.txt', [SeoController::class, 'robots'])->name('robots');
Route::get('doacoes', [ItemController::class, 'index'])->name('items.index');
Route::inertia('sobre', 'About')->name('about');

Route::get('regras', [LegalController::class, 'rules'])->name('legal.rules');
Route::get('termos', [LegalController::class, 'terms'])->name('legal.terms');
Route::get('privacidade', [LegalController::class, 'privacy'])->name('legal.privacy');

Route::middleware('auth')->group(function () {
    Route::get('conta-suspensa', SuspendedAccountController::class)->name('account.suspended');
    Route::get('fotos/{photo}', [ItemPhotoController::class, 'show'])->name('items.photos.show');
});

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

    Route::get('pedidos/{interest}/conversa', [ConversationController::class, 'show'])->name('conversations.show')->missing($requestGone);
    Route::post('pedidos/{interest}/mensagens', [ConversationController::class, 'store'])->name('messages.store')->missing($requestGone);
    Route::post('pedidos/{interest}/telefone', [ConversationController::class, 'sharePhone'])->name('conversations.phone')->missing($requestGone);
    Route::post('pedidos/{interest}/avaliacao', [RatingController::class, 'store'])->name('ratings.store')->missing($requestGone);
    Route::post('bloqueios/{user}', [BlockController::class, 'store'])->name('blocks.store');
    Route::delete('bloqueios/{user}', [BlockController::class, 'destroy'])->where('user', '[0-9]{1,18}')->name('blocks.destroy');

    Route::post('denuncias', [ReportController::class, 'store'])->middleware('throttle:10,1,reports')->name('reports.store');
});

Route::middleware(['auth', 'verified', 'can:moderate'])->prefix('moderacao')->name('admin.')->group(function () {
    Route::get('/', [ModerationController::class, 'index'])->name('index');
    Route::patch('doacoes/{item}/aprovar', [ModerationController::class, 'approve'])->name('items.approve');
    Route::patch('doacoes/{item}/remover', [ModerationController::class, 'remove'])->name('items.remove');
    Route::patch('denuncias/{report}', [ModerationController::class, 'resolveReport'])->name('reports.resolve');
    Route::get('denuncias/{report}/conversa', [ModerationController::class, 'conversation'])->name('reports.conversation');
    Route::patch('contas/{user}/suspender', [ModerationController::class, 'suspend'])->name('users.suspend');
    Route::patch('contas/{user}/reativar', [ModerationController::class, 'reinstate'])->name('users.reinstate');
});

Route::get('doacoes/{item}', [ItemController::class, 'show'])->name('items.show');

require __DIR__.'/settings.php';

// Unknown addresses go through the web middleware, so the error page has the site layout.
Route::fallback(fn () => abort(404));

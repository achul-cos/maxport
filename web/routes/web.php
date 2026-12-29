<?php

use App\Http\Controllers\ConversationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\ExporterProfileController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductImageController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    // Fitur eksportir
    Route::middleware('role:exporter')->group(function () {
        Route::get('/products', [ProductController::class, 'index'])->name('products.index');
        Route::get('/products/new', [ProductController::class, 'create'])->name('products.create');
        Route::post('/products', [ProductController::class, 'store'])->name('products.store');
        Route::prefix('/products/{product}')->whereUuid('product')->name('products.')->group(function () {
            Route::get('/', [ProductController::class, 'show'])->name('show');
            Route::delete('/', [ProductController::class, 'destroy'])->name('destroy');
            Route::get('/type', [ProductController::class, 'editType'])->name('type');
            Route::put('/type', [ProductController::class, 'updateType'])->name('type.update');
            Route::get('/information', [ProductController::class, 'information'])->name('information');
            Route::put('/information', [ProductController::class, 'saveInformation'])->name('information.update');
            Route::get('/description', [ProductController::class, 'description'])->name('description');
            Route::put('/description', [ProductController::class, 'saveDescription'])->name('description.update');
            Route::get('/images', [ProductImageController::class, 'edit'])->name('images');
            Route::post('/images', [ProductImageController::class, 'store'])->name('images.store');
            Route::put('/images', [ProductImageController::class, 'finish'])->name('images.finish');
            Route::scopeBindings()->whereNumber('image')->group(function () {
                Route::get('/images/{image}', [ProductImageController::class, 'show'])->name('images.show');
                Route::delete('/images/{image}', [ProductImageController::class, 'destroy'])->name('images.destroy');
            });
        });

        // Halaman lama yang kini menjadi satu daftar produk.
        Route::redirect('/history', '/products');
        Route::redirect('/my-listings', '/products');

        Route::get('/business-profile', [ExporterProfileController::class, 'edit'])->name('business.edit');
        Route::put('/business-profile', [ExporterProfileController::class, 'update'])->name('business.update');

        // Export Documents (Generate Document module)
        Route::get('/documents', [DocumentController::class, 'index'])->name('documents.index');
        // Document History = export_documents of this user.
        Route::get('/documents/history', [DocumentController::class, 'history'])->name('documents.history');
        Route::get('/documents/products/{productId}', [DocumentController::class, 'types'])->whereUuid('productId')->name('documents.types');
        Route::get('/documents/products/{productId}/{type}/create', [DocumentController::class, 'create'])->whereUuid('productId')->name('documents.create');
        Route::post('/documents/products/{productId}/{type}', [DocumentController::class, 'store'])->whereUuid('productId')->name('documents.store');
        Route::get('/documents/{documentId}', [DocumentController::class, 'show'])->whereUuid('documentId')->name('documents.show');
        Route::get('/documents/{documentId}/edit', [DocumentController::class, 'edit'])->whereUuid('documentId')->name('documents.edit');
        Route::put('/documents/{documentId}', [DocumentController::class, 'update'])->whereUuid('documentId')->name('documents.update');
        Route::post('/documents/{documentId}/generate', [DocumentController::class, 'generate'])->whereUuid('documentId')->name('documents.generate');
        Route::get('/documents/{documentId}/download', [DocumentController::class, 'download'])->whereUuid('documentId')->name('documents.download');
    });

    // Chat buyer <-> eksportir
    Route::get('/messages', [ConversationController::class, 'index'])->name('messages.index');
    Route::middleware('role:buyer')->group(function () {
        Route::get('/messages/new', [ConversationController::class, 'create'])->name('messages.create');
        Route::post('/messages/with/{exporter}', [ConversationController::class, 'withExporter'])->whereNumber('exporter')->name('messages.with');
    });
    Route::get('/messages/{conversation}', [ConversationController::class, 'show'])->whereNumber('conversation')->name('messages.show');
    Route::get('/messages/{conversation}/updates', [ConversationController::class, 'updates'])->whereNumber('conversation')->name('messages.updates');
    Route::post('/messages/{conversation}', [ConversationController::class, 'send'])->whereNumber('conversation')->middleware('throttle:60,1')->name('messages.send');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';

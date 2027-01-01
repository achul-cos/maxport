<?php

use App\Http\Controllers\ConversationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\ListingController;
use App\Http\Controllers\ProductScreeningController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    // Fitur eksportir
    Route::middleware('role:exporter')->group(function () {
        Route::get('/products/new', [ProductScreeningController::class, 'create'])->name('products.create');
        Route::post('/products', [ProductScreeningController::class, 'store'])->name('products.store');
        Route::get('/products/{caseId}', [ProductScreeningController::class, 'show'])->name('products.show');
        Route::post('/products/{caseId}/technical', [ProductScreeningController::class, 'saveTechnical'])->name('products.technical.save');
        Route::get('/products/{caseId}/exporter', [ProductScreeningController::class, 'exporter'])->name('products.exporter');
        Route::post('/products/{caseId}/exporter', [ProductScreeningController::class, 'saveExporter'])->name('products.exporter.save');
        Route::get('/products/{caseId}/shipment', [ProductScreeningController::class, 'shipment'])->name('products.shipment');
        Route::post('/products/{caseId}/shipment', [ProductScreeningController::class, 'saveShipment'])->name('products.shipment.save');
        Route::get('/products/{caseId}/processing', [ProductScreeningController::class, 'processing'])->name('products.processing');
        Route::post('/products/{caseId}/classify', [ProductScreeningController::class, 'classify'])->name('products.classify');
        Route::get('/products/{caseId}/result', [ProductScreeningController::class, 'result'])->name('products.result');

        // Fitur screenings
        Route::get('/screenings', [ProductScreeningController::class, 'screenings'])->name('screenings.index');
        Route::get('/screenings/upload', [ProductScreeningController::class, 'screeningUpload'])->name('screenings.upload');
        Route::post('/screenings/upload', [ProductScreeningController::class, 'startScreening'])->name('screenings.upload.start');
        Route::get('/screenings/processing', [ProductScreeningController::class, 'screeningProcessing'])->name('screenings.processing');
        Route::get('/screenings/validation', [ProductScreeningController::class, 'screeningValidation'])->name('screenings.validation');

        Route::get('/history', [ProductScreeningController::class, 'history'])->name('history.index');

        // Export Documents (Generate Document module)
        Route::get('/documents', [DocumentController::class, 'index'])->name('documents.index');
        Route::get('/documents/cases/{caseId}', [DocumentController::class, 'types'])->whereUuid('caseId')->name('documents.types');
        Route::get('/documents/cases/{caseId}/{type}/create', [DocumentController::class, 'create'])->whereUuid('caseId')->name('documents.create');
        Route::post('/documents/cases/{caseId}/{type}', [DocumentController::class, 'store'])->whereUuid('caseId')->name('documents.store');
        Route::get('/documents/{documentId}', [DocumentController::class, 'show'])->whereUuid('documentId')->name('documents.show');
        Route::get('/documents/{documentId}/edit', [DocumentController::class, 'edit'])->whereUuid('documentId')->name('documents.edit');
        Route::put('/documents/{documentId}', [DocumentController::class, 'update'])->whereUuid('documentId')->name('documents.update');
        Route::post('/documents/{documentId}/generate', [DocumentController::class, 'generate'])->whereUuid('documentId')->name('documents.generate');
        Route::get('/documents/{documentId}/download', [DocumentController::class, 'download'])->whereUuid('documentId')->name('documents.download');

        Route::resource('my-listings', ListingController::class)
            ->parameters(['my-listings' => 'listing'])
            ->except(['index', 'show'])
            ->names('listings');
        Route::get('/my-listings', [ListingController::class, 'mine'])->name('listings.index');
    });

    // Katalog: dilihat buyer dan eksportir
    Route::get('/catalog', [ListingController::class, 'catalog'])->name('catalog.index');
    Route::get('/catalog/{listing}', [ListingController::class, 'show'])->whereNumber('listing')->name('catalog.show');
    Route::get('/catalog/{listing}/image', [ListingController::class, 'image'])->whereNumber('listing')->name('catalog.image');

    // Chat buyer <-> eksportir
    Route::get('/messages', [ConversationController::class, 'index'])->name('messages.index');
    Route::middleware('role:buyer')->group(function () {
        Route::get('/messages/new', [ConversationController::class, 'create'])->name('messages.create');
        Route::post('/messages/with/{exporter}', [ConversationController::class, 'withExporter'])->whereNumber('exporter')->name('messages.with');
        Route::post('/catalog/{listing}/message', [ConversationController::class, 'aboutListing'])->whereNumber('listing')->name('messages.about');
    });
    Route::get('/messages/{conversation}', [ConversationController::class, 'show'])->whereNumber('conversation')->name('messages.show');
    Route::get('/messages/{conversation}/updates', [ConversationController::class, 'updates'])->whereNumber('conversation')->name('messages.updates');
    Route::post('/messages/{conversation}', [ConversationController::class, 'send'])->whereNumber('conversation')->middleware('throttle:60,1')->name('messages.send');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';

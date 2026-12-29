<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\ProductScreeningController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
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

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';

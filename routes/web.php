<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ReceiptPdfController;
use App\Http\Controllers\ReceiptValidationController;

Route::view('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
    Route::livewire('receipts/create', 'receipts.create-receipt')->name('receipts.create');
});

Route::get('/receipts/{receipt}/pdf', [ReceiptPdfController::class, 'show'])
    ->name('receipts.pdf.show');

Route::get('/receipts/{receipt}/pdf/download', [ReceiptPdfController::class, 'download'])
    ->name('receipts.pdf.download');

Route::get('/receipts/validation/{uuid}', [ReceiptValidationController::class, 'show'])
    ->name('receipts.validation.show');

require __DIR__.'/settings.php';

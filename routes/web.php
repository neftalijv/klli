<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ReceiptPdfController;
use App\Http\Controllers\ReceiptValidationController;
use App\Http\Controllers\ReportController;

Route::view('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
    Route::livewire('receipts/create', 'receipts.create-receipt')->name('receipts.create');
    Route::livewire('receipts/list', 'receipts.list-receipts')->name('receipts.index');
    Route::livewire('reports/defaulters', 'reports.defaulters-report')->name('reports.defaulters');
    Route::livewire('units', 'units.list-units')->name('units.index');
    Route::livewire('buildings', 'buildings.list-buildings')->name('buildings.index');
});

Route::get('/reports/defaulters/pdf', [ReportController::class, 'defaultersPdf'])
    ->middleware(['auth', 'verified'])
    ->name('reports.defaulters.pdf');

Route::get('/receipts/{receipt}/pdf', [ReceiptPdfController::class, 'show'])
    ->name('receipts.pdf.show');

Route::get('/receipts/{receipt}/pdf/download', [ReceiptPdfController::class, 'download'])
    ->name('receipts.pdf.download');

Route::get('/receipts/validation/{uuid}', [ReceiptValidationController::class, 'show'])
    ->name('receipts.validation.show');

require __DIR__.'/settings.php';

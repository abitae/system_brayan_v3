<?php

use App\Http\Controllers\Facturacion\DespatcheController;
use App\Http\Controllers\Facturacion\InvoiceController;
use App\Http\Controllers\Facturacion\NoteController;
use App\Http\Controllers\Facturacion\TicketController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->prefix('facturacion')->name('facturacion.')->group(function () {
    Route::middleware('can:facturacion.ticket')->prefix('tickets')->name('tickets.')->group(function () {
        Route::get('/', [TicketController::class, 'index'])->name('index');
    });

    Route::middleware('can:facturacion.invoice')->prefix('comprobantes')->name('invoices.')->group(function () {
        Route::get('/', [InvoiceController::class, 'index'])->name('index');
        Route::get('{invoice}', [InvoiceController::class, 'show'])->name('show')->whereNumber('invoice');
    });

    Route::middleware('can:facturacion.create-invoice')->prefix('comprobantes')->name('invoices.')->group(function () {
        Route::get('crear', [InvoiceController::class, 'create'])->name('create');
        Route::post('/', [InvoiceController::class, 'store'])->name('store');
    });

    Route::middleware('can:facturacion.note')->prefix('notas')->name('notes.')->group(function () {
        Route::get('/', [NoteController::class, 'index'])->name('index');
        Route::get('{note}', [NoteController::class, 'show'])->name('show')->whereNumber('note');
    });

    Route::middleware('can:facturacion.create-note')->prefix('notas')->name('notes.')->group(function () {
        Route::get('crear', [NoteController::class, 'create'])->name('create');
        Route::get('buscar-comprobante', [NoteController::class, 'searchInvoice'])->name('search-invoice');
        Route::post('/', [NoteController::class, 'store'])->name('store');
    });

    Route::middleware('can:facturacion.despache')->prefix('guias')->name('despatches.')->group(function () {
        Route::get('/', [DespatcheController::class, 'index'])->name('index');
        Route::get('crear', [DespatcheController::class, 'create'])->name('create');
        Route::get('buscar-encomienda', [DespatcheController::class, 'searchEncomienda'])->name('search-encomienda');
        Route::post('/', [DespatcheController::class, 'store'])->name('store');
        Route::get('{despatche}', [DespatcheController::class, 'show'])->name('show')->whereNumber('despatche');
    });
});

<?php

use App\Http\Controllers\Facturacion\DespatcheController;
use App\Http\Controllers\Facturacion\InvoiceController;
use App\Http\Controllers\Facturacion\NoteController;
use App\Http\Controllers\Facturacion\SunatVoidController;
use App\Http\Controllers\Facturacion\TicketController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->prefix('facturacion')->name('facturacion.')->group(function () {
    Route::middleware('can:facturacion.ticket')->prefix('tickets')->name('tickets.')->group(function () {
        Route::get('/', [TicketController::class, 'index'])->name('index');
    });

    Route::middleware('can:facturacion.invoice')->prefix('comprobantes')->name('invoices.')->group(function () {
        Route::get('/', [InvoiceController::class, 'index'])->name('index');
        Route::get('export', [InvoiceController::class, 'export'])->name('export');
        Route::get('{invoice}', [InvoiceController::class, 'show'])->name('show')->whereNumber('invoice');
    });

    Route::middleware('can:facturacion.create-invoice')->prefix('comprobantes')->name('invoices.')->group(function () {
        Route::get('crear', [InvoiceController::class, 'create'])->name('create');
        Route::post('/', [InvoiceController::class, 'store'])->name('store');
    });

    Route::middleware('can:facturacion.sunat')->prefix('comprobantes')->name('invoices.')->group(function () {
        Route::post('enviar-lote', [InvoiceController::class, 'sendBatch'])->name('send-batch');
        Route::post('{invoice}/enviar-sunat', [InvoiceController::class, 'send'])->name('send')->whereNumber('invoice');
        Route::get('{invoice}/xml', [InvoiceController::class, 'downloadXml'])->name('xml')->whereNumber('invoice');
        Route::get('{invoice}/cdr', [InvoiceController::class, 'downloadCdr'])->name('cdr')->whereNumber('invoice');
        Route::get('{invoice}/estado-sunat', [InvoiceController::class, 'status'])->name('status')->whereNumber('invoice');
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

    Route::middleware('can:facturacion.sunat')->prefix('notas')->name('notes.')->group(function () {
        Route::post('enviar-lote', [NoteController::class, 'sendBatch'])->name('send-batch');
        Route::post('{note}/enviar-sunat', [NoteController::class, 'send'])->name('send')->whereNumber('note');
        Route::get('{note}/xml', [NoteController::class, 'downloadXml'])->name('xml')->whereNumber('note');
        Route::get('{note}/cdr', [NoteController::class, 'downloadCdr'])->name('cdr')->whereNumber('note');
        Route::get('{note}/estado-sunat', [NoteController::class, 'status'])->name('status')->whereNumber('note');
    });

    Route::middleware('can:facturacion.despache')->prefix('guias')->name('despatches.')->group(function () {
        Route::get('/', [DespatcheController::class, 'index'])->name('index');
        Route::get('export', [DespatcheController::class, 'export'])->name('export');
        Route::get('crear', [DespatcheController::class, 'create'])->name('create');
        Route::get('buscar-encomienda', [DespatcheController::class, 'searchEncomienda'])->name('search-encomienda');
        Route::post('/', [DespatcheController::class, 'store'])->name('store');
        Route::get('{despatche}', [DespatcheController::class, 'show'])->name('show')->whereNumber('despatche');
    });

    Route::middleware('can:facturacion.sunat')->prefix('guias')->name('despatches.')->group(function () {
        Route::post('enviar-lote', [DespatcheController::class, 'sendBatch'])->name('send-batch');
        Route::post('{despatche}/enviar-sunat', [DespatcheController::class, 'send'])->name('send')->whereNumber('despatche');
        Route::post('{despatche}/actualizar-estado', [DespatcheController::class, 'refreshStatus'])->name('refresh-status')->whereNumber('despatche');
        Route::get('{despatche}/xml', [DespatcheController::class, 'downloadXml'])->name('xml')->whereNumber('despatche');
        Route::get('{despatche}/cdr', [DespatcheController::class, 'downloadCdr'])->name('cdr')->whereNumber('despatche');
        Route::get('{despatche}/estado-sunat', [DespatcheController::class, 'status'])->name('status')->whereNumber('despatche');
    });

    Route::middleware('can:facturacion.anular')->prefix('anulaciones')->name('void.')->group(function () {
        Route::get('/', [SunatVoidController::class, 'index'])->name('index');
        Route::post('factura/{invoice}', [SunatVoidController::class, 'voidInvoice'])->name('invoice')->whereNumber('invoice');
        Route::post('resumen-boletas', [SunatVoidController::class, 'voidSummary'])->name('summary');
    });
});

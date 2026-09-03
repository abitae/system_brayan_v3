<?php

use App\Http\Controllers\PdfController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->prefix('pdf')->name('pdf.')->group(function () {
    Route::middleware('can:facturacion.ticket')
        ->get('tickets/{ticket}/{formato}', [PdfController::class, 'ticket'])
        ->whereNumber('ticket')->whereIn('formato', ['80mm', 'a4'])->name('ticket');

    Route::middleware('can:facturacion.invoice')
        ->get('comprobantes/{invoice}/{formato}', [PdfController::class, 'invoice'])
        ->whereNumber('invoice')->whereIn('formato', ['80mm', 'a4'])->name('invoice');

    Route::middleware('can:facturacion.note')
        ->get('notas/{note}/{formato}', [PdfController::class, 'note'])
        ->whereNumber('note')->whereIn('formato', ['80mm', 'a4'])->name('note');

    Route::middleware('can:facturacion.despache')
        ->get('guias/{despatche}/{formato}', [PdfController::class, 'despatche'])
        ->whereNumber('despatche')->whereIn('formato', ['80mm', 'a4'])->name('despatche');

    Route::middleware('can:package.record')->group(function () {
        Route::get('encomiendas/{encomienda}/sticker', [PdfController::class, 'stickerEncomienda'])
            ->whereNumber('encomienda')->name('sticker');
        Route::get('encomiendas/{encomienda}/declaracion', [PdfController::class, 'declaracionEnvio'])
            ->whereNumber('encomienda')->name('declaracion');
    });

    Route::middleware('can:caja.index')
        ->get('caja/{caja}', [PdfController::class, 'cajaReport'])
        ->whereNumber('caja')->name('caja');
});

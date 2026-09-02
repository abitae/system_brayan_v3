<?php

use App\Http\Controllers\Caja\CajaController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'can:caja.index'])->prefix('caja')->name('caja.')->group(function () {
    Route::get('/', [CajaController::class, 'index'])->name('index');
    Route::post('/', [CajaController::class, 'open'])->name('open');
    Route::post('cerrar', [CajaController::class, 'close'])->name('close');
    Route::post('ingresos', [CajaController::class, 'storeEntry'])->name('entries.store');
    Route::post('egresos', [CajaController::class, 'storeExit'])->name('exits.store');
    Route::get('historial', [CajaController::class, 'historial'])->name('historial');
    Route::get('{caja}', [CajaController::class, 'show'])->name('show')->whereNumber('caja');
});

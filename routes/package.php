<?php

use App\Http\Controllers\Package\CustomerController;
use App\Http\Controllers\Package\EncomiendaCobroController;
use App\Http\Controllers\Package\EncomiendaController;
use App\Http\Controllers\Package\EncomiendaEntregaController;
use App\Http\Controllers\Package\EncomiendaEnvioController;
use App\Http\Controllers\Package\EncomiendaRecepcionController;
use App\Http\Controllers\Package\EncomiendaRetornoController;
use App\Http\Controllers\Package\ManifiestoController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::get('clientes/buscar', [CustomerController::class, 'search'])->name('clientes.buscar');

    Route::middleware('can:package.customer')->prefix('clientes')->name('clientes.')->group(function () {
        Route::get('/', [CustomerController::class, 'index'])->name('index');
        Route::post('/', [CustomerController::class, 'store'])->name('store');
        Route::put('{customer}', [CustomerController::class, 'update'])->name('update');
        Route::patch('{customer}/toggle', [CustomerController::class, 'toggle'])->name('toggle');
        Route::delete('{customer}', [CustomerController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('encomiendas')->name('encomiendas.')->group(function () {
        Route::middleware('can:package.register')->group(function () {
            Route::get('registrar', [EncomiendaController::class, 'create'])->name('create');
            Route::post('/', [EncomiendaController::class, 'store'])->name('store');
        });

        Route::middleware('can:package.record')->group(function () {
            Route::get('historial', [EncomiendaController::class, 'historial'])->name('historial');
        });

        Route::middleware('can:package.send')->group(function () {
            Route::get('enviar', [EncomiendaEnvioController::class, 'index'])->name('enviar');
            Route::put('enviar/{encomienda}', [EncomiendaEnvioController::class, 'update'])->name('enviar.update');
            Route::post('enviar', [EncomiendaEnvioController::class, 'store'])->name('enviar.store');
        });

        Route::middleware('can:package.receive')->group(function () {
            Route::get('recibir', [EncomiendaRecepcionController::class, 'index'])->name('recibir');
            Route::post('recibir', [EncomiendaRecepcionController::class, 'store'])->name('recibir.store');
        });

        Route::middleware('can:package.deliver')->group(function () {
            Route::get('entregar', [EncomiendaEntregaController::class, 'index'])->name('entregar');
            Route::post('entregar/{encomienda}', [EncomiendaEntregaController::class, 'store'])->name('entregar.store');
        });

        Route::middleware('can:package.home')->group(function () {
            Route::get('domicilio', [EncomiendaEntregaController::class, 'home'])->name('domicilio');
            Route::post('domicilio/{encomienda}', [EncomiendaEntregaController::class, 'storeHome'])->name('domicilio.store');
        });

        Route::middleware('can:package.return')->group(function () {
            Route::get('retorno', [EncomiendaRetornoController::class, 'index'])->name('retorno');
            Route::post('retorno/{encomienda}/agencia', [EncomiendaRetornoController::class, 'agencia'])->name('retorno.agencia');
            Route::post('retorno/{encomienda}/domicilio', [EncomiendaRetornoController::class, 'home'])->name('retorno.home');
        });

        Route::middleware('can:package.manifiesto')->group(function () {
            Route::get('manifiestos', [ManifiestoController::class, 'index'])->name('manifiestos');
            Route::get('manifiestos/{manifiesto}/export', [ManifiestoController::class, 'export'])->name('manifiestos.export')->whereNumber('manifiesto');
        });

        Route::middleware('can:package.cobrar')->group(function () {
            Route::get('cobrar', [EncomiendaCobroController::class, 'index'])->name('cobrar');
            Route::get('cobrar/export', [EncomiendaCobroController::class, 'export'])->name('cobrar.export');
            Route::post('cobrar/{encomienda}', [EncomiendaCobroController::class, 'store'])->name('cobrar.store');
        });
    });
});

<?php

use App\Http\Controllers\Package\CustomerController;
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
});

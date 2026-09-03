<?php

use App\Http\Controllers\Frontend\MessageController;
use App\Http\Controllers\Frontend\ReclamacionController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::middleware('can:message.frontend')->prefix('mensajes')->name('mensajes.')->group(function () {
        Route::get('/', [MessageController::class, 'index'])->name('index');
        Route::patch('{message}/toggle', [MessageController::class, 'toggle'])->name('toggle');
    });

    Route::middleware('can:reclamaciones.frontend')->prefix('reclamos')->name('reclamos.')->group(function () {
        Route::get('/', [ReclamacionController::class, 'index'])->name('index');
        Route::patch('{reclamacion}/toggle', [ReclamacionController::class, 'toggle'])->name('toggle');
    });
});

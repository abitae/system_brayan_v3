<?php

use App\Http\Controllers\Reportes\ContableReportController;
use App\Http\Controllers\Reportes\EncomiendaReportController;
use App\Http\Controllers\Reportes\VentasReportController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->prefix('reportes')->name('reportes.')->group(function () {
    Route::middleware('can:report.encomienda')->get('encomiendas', [EncomiendaReportController::class, 'index'])->name('encomiendas');
    Route::middleware('can:report.encomienda')->get('encomiendas/export', [EncomiendaReportController::class, 'export'])->name('encomiendas.export');
    Route::middleware('can:report.contable')->get('contable', [ContableReportController::class, 'index'])->name('contable');
    Route::middleware('can:report.contable')->get('contable/export', [ContableReportController::class, 'export'])->name('contable.export');
    Route::middleware('can:report.ventas')->get('ventas', [VentasReportController::class, 'index'])->name('ventas');
    Route::middleware('can:report.ventas')->get('ventas/export', [VentasReportController::class, 'export'])->name('ventas.export');
});

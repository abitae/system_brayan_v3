<?php

use App\Http\Controllers\Frontend\MessageController;
use App\Http\Controllers\Frontend\ReclamacionController;
use App\Http\Controllers\Frontend\TrackingController;
use App\Http\Controllers\WebsiteController;
use Illuminate\Support\Facades\Route;

Route::get('/', [WebsiteController::class, 'home'])->name('home');
Route::get('nosotros', [WebsiteController::class, 'nosotros'])->name('nosotros');
Route::get('servicios', [WebsiteController::class, 'serviciosIndex'])->name('servicios.index');
Route::get('servicios/{servicio}', [WebsiteController::class, 'serviciosShow'])->name('servicios.show');
Route::get('terminos', [WebsiteController::class, 'terminos'])->name('terminos');
Route::get('prohibiciones', [WebsiteController::class, 'prohibiciones'])->name('prohibiciones');
Route::get('agencias', [WebsiteController::class, 'agencias'])->name('agencias');
Route::get('terminales', [WebsiteController::class, 'agencias'])->name('terminales');
Route::get('tarifario', [WebsiteController::class, 'tarifario'])->name('tarifario');
Route::get('rastrea', [WebsiteController::class, 'rastrea'])->name('rastrea');

Route::get('contacto', [MessageController::class, 'create'])->name('contacto.create');
Route::get('reclamaciones', [ReclamacionController::class, 'create'])->name('reclamaciones.create');

Route::middleware('throttle:5,1')->group(function () {
    Route::post('contacto', [MessageController::class, 'store'])->name('contacto.store');
    Route::post('reclamaciones', [ReclamacionController::class, 'store'])->name('reclamaciones.store');
});

Route::middleware('throttle:30,1')->group(function () {
    Route::get('/api/frontend/tracking', [TrackingController::class, 'show'])->name('api.tracking');
});

<?php

use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';
require __DIR__.'/configuration.php';
require __DIR__.'/package.php';
require __DIR__.'/caja.php';
require __DIR__.'/facturacion.php';

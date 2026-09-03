<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\SubscriptionNoticeController;
use App\Http\Controllers\TutorialController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::middleware('can:tutorial.video')->get('tutoriales', [TutorialController::class, 'index'])->name('tutoriales');

    Route::patch('subscription-notices/{subscriptionNotice}/cerrar', [SubscriptionNoticeController::class, 'close'])->name('subscription-notices.close');
});

require __DIR__.'/settings.php';
require __DIR__.'/configuration.php';
require __DIR__.'/package.php';
require __DIR__.'/caja.php';
require __DIR__.'/facturacion.php';
require __DIR__.'/pdf.php';
require __DIR__.'/reportes.php';
require __DIR__.'/frontend.php';
require __DIR__.'/website.php';

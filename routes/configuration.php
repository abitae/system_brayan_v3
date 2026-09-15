<?php

use App\Http\Controllers\Configuration\ActiveSucursalController;
use App\Http\Controllers\Configuration\CompanyController;
use App\Http\Controllers\Configuration\ImpersonateController;
use App\Http\Controllers\Configuration\RoleController;
use App\Http\Controllers\Configuration\SucursalConfigurationController;
use App\Http\Controllers\Configuration\SucursalController;
use App\Http\Controllers\Configuration\TransportistaController;
use App\Http\Controllers\Configuration\UserController;
use App\Http\Controllers\Configuration\VehiculoController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->prefix('configuration')->name('configuration.')->group(function () {
    Route::patch('active-sucursal', [ActiveSucursalController::class, 'update'])->name('active-sucursal.update');
    Route::post('impersonate/stop', [ImpersonateController::class, 'stop'])->name('impersonate.stop');

    Route::middleware('can:config.company')->group(function () {
        Route::get('company', [CompanyController::class, 'edit'])->name('company.edit');
        Route::put('company', [CompanyController::class, 'update'])->name('company.update');
    });

    Route::middleware('can:config.sucursal')->prefix('sucursales')->name('sucursales.')->group(function () {
        Route::get('/', [SucursalController::class, 'index'])->name('index');
        Route::post('/', [SucursalController::class, 'store'])->name('store');
        Route::put('{sucursal}', [SucursalController::class, 'update'])->name('update');
        Route::patch('{sucursal}/toggle', [SucursalController::class, 'toggle'])->name('toggle');
        Route::delete('{sucursal}', [SucursalController::class, 'destroy'])->name('destroy');
    });

    Route::middleware('can:config.ruta')->prefix('rutas')->name('rutas.')->group(function () {
        Route::get('/', [SucursalConfigurationController::class, 'index'])->name('index');
        Route::post('/', [SucursalConfigurationController::class, 'store'])->name('store');
        Route::patch('{ruta}/toggle', [SucursalConfigurationController::class, 'toggle'])->name('toggle');
        Route::delete('{ruta}', [SucursalConfigurationController::class, 'destroy'])->name('destroy');
    });

    Route::middleware('can:config.vehiculo')->prefix('vehiculos')->name('vehiculos.')->group(function () {
        Route::get('/', [VehiculoController::class, 'index'])->name('index');
        Route::post('/', [VehiculoController::class, 'store'])->name('store');
        Route::put('{vehiculo}', [VehiculoController::class, 'update'])->name('update');
        Route::patch('{vehiculo}/toggle', [VehiculoController::class, 'toggle'])->name('toggle');
        Route::delete('{vehiculo}', [VehiculoController::class, 'destroy'])->name('destroy');
    });

    Route::middleware('can:config.transportista')->prefix('transportistas')->name('transportistas.')->group(function () {
        Route::get('/', [TransportistaController::class, 'index'])->name('index');
        Route::post('/', [TransportistaController::class, 'store'])->name('store');
        Route::put('{transportista}', [TransportistaController::class, 'update'])->name('update');
        Route::patch('{transportista}/toggle', [TransportistaController::class, 'toggle'])->name('toggle');
        Route::delete('{transportista}', [TransportistaController::class, 'destroy'])->name('destroy');
    });

    Route::middleware('can:config.user')->prefix('usuarios')->name('usuarios.')->group(function () {
        Route::get('/', [UserController::class, 'index'])->name('index');
        Route::post('/', [UserController::class, 'store'])->name('store');
        Route::put('{user}', [UserController::class, 'update'])->name('update');
        Route::patch('{user}/toggle', [UserController::class, 'toggle'])->name('toggle');
        Route::delete('{user}', [UserController::class, 'destroy'])->name('destroy');
        Route::post('{user}/impersonate', [ImpersonateController::class, 'start'])->name('impersonate.start');
    });

    Route::middleware('can:config.role')->prefix('roles')->name('roles.')->group(function () {
        Route::get('/', [RoleController::class, 'index'])->name('index');
        Route::post('/', [RoleController::class, 'store'])->name('store');
        Route::put('{role}', [RoleController::class, 'update'])->name('update');
        Route::delete('{role}', [RoleController::class, 'destroy'])->name('destroy');
    });
});

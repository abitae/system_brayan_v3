<?php

use App\Models\Caja\Caja;
use App\Models\User;
use App\Services\CajaService;
use Illuminate\Validation\ValidationException;

it('impide abrir dos cajas activas para el mismo usuario', function () {
    $user = User::factory()->create();
    $service = app(CajaService::class);

    $first = $service->open($user, 50);
    $second = $service->open($user, 80);

    expect($first)->toBeInstanceOf(Caja::class)
        ->and($second)->toBeNull()
        ->and(Caja::query()->where('user_id', $user->id)->where('isActive', true)->count())->toBe(1);
});

it('cierra con el saldo efectivo calculado después de registrar movimientos', function () {
    $user = User::factory()->create();
    $service = app(CajaService::class);
    $caja = $service->open($user, 100);

    $service->entry($caja, 50, 'Ingreso efectivo', 'Efectivo', 'Otros');
    $service->entry($caja, 40, 'Ingreso Yape', 'Yape', 'Otros');
    $service->exit($caja, 20, 'Egreso efectivo', 'Efectivo', 'Otros');
    $closed = $service->close($user, 130);

    expect($closed->isActive)->toBeFalse()
        ->and((float) $closed->monto_cierre)->toBe(130.0);
});

it('rechaza movimientos cuando la caja ya fue cerrada', function () {
    $user = User::factory()->create();
    $service = app(CajaService::class);
    $caja = $service->open($user, 100);
    $service->close($user, 100);

    expect(fn () => $service->entry($caja, 10, 'Ingreso tardío', 'Efectivo', 'Otros'))
        ->toThrow(ValidationException::class);

    expect($caja->entries()->count())->toBe(0);
});

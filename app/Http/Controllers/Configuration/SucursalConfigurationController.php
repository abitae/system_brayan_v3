<?php

namespace App\Http\Controllers\Configuration;

use App\Http\Controllers\Controller;
use App\Http\Requests\Configuration\StoreRutaRequest;
use App\Models\Configuration\Sucursal;
use App\Models\Configuration\SucursalConfiguration;
use App\Models\Configuration\Transportista;
use App\Models\Configuration\Vehiculo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class SucursalConfigurationController extends Controller
{
    public function index(): Response
    {
        $user = request()->user();
        $isGlobalAdmin = $user !== null && $user->hasAnyRole(['SuperAdmin', 'Administrador']);

        $query = SucursalConfiguration::query()->with(['sucursal', 'destino', 'vehiculo', 'transportista']);

        if (! $isGlobalAdmin && $user?->sucursal_id) {
            $query->where('sucursal_id', $user->sucursal_id);
        }

        return Inertia::render('configuration/rutas/index', [
            'rutas' => $query->latest('id')->paginate(10)->withQueryString(),
            'sucursales' => Sucursal::query()->where('isActive', true)->orderBy('name')->get(),
            'vehiculos' => Vehiculo::query()->where('isActive', true)->orderBy('placa')->get(),
            'transportistas' => Transportista::query()->where('isActive', true)->orderBy('name')->get(),
            'isGlobalAdmin' => $isGlobalAdmin,
            'currentSucursalId' => $user?->sucursal_id,
        ]);
    }

    public function store(StoreRutaRequest $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user) {
            throw ValidationException::withMessages(['sucursal_id' => 'No tiene una sucursal asignada.']);
        }

        $isGlobalAdmin = $user->hasAnyRole(['SuperAdmin', 'Administrador']);

        $sucursalId = $isGlobalAdmin
            ? ($request->validated('sucursal_id') ?? $user->sucursal_id)
            : $user->sucursal_id;

        if (! $sucursalId) {
            throw ValidationException::withMessages(['sucursal_id' => 'No tiene una sucursal asignada.']);
        }

        if ((int) $sucursalId === (int) $request->validated('sucursal_destino_id')) {
            throw ValidationException::withMessages(['sucursal_destino_id' => 'La sucursal destino debe ser diferente a la sucursal origen.']);
        }

        SucursalConfiguration::query()->updateOrCreate(
            [
                'sucursal_id' => $sucursalId,
                'sucursal_destino_id' => $request->validated('sucursal_destino_id'),
            ],
            [
                'vehiculo_id' => $request->validated('vehiculo_id'),
                'transportista_id' => $request->validated('transportista_id'),
                'date_config' => Carbon::now(),
                'isActive' => true,
            ]
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Ruta configurada correctamente.']);

        return to_route('configuration.rutas.index');
    }

    public function toggle(SucursalConfiguration $ruta): RedirectResponse
    {
        $ruta->update(['isActive' => ! $ruta->isActive]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Estado de la ruta actualizado.']);

        return to_route('configuration.rutas.index');
    }

    public function destroy(SucursalConfiguration $ruta): RedirectResponse
    {
        $ruta->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Ruta eliminada correctamente.']);

        return to_route('configuration.rutas.index');
    }
}

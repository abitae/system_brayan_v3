<?php

namespace App\Http\Controllers\Configuration;

use App\Http\Controllers\Controller;
use App\Http\Requests\Configuration\StoreVehiculoRequest;
use App\Http\Requests\Configuration\UpdateVehiculoRequest;
use App\Models\Configuration\Vehiculo;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class VehiculoController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('configuration/vehiculos/index', [
            'vehiculos' => Vehiculo::query()->orderBy('placa')->paginate(10)->withQueryString(),
        ]);
    }

    public function store(StoreVehiculoRequest $request): RedirectResponse
    {
        $data = $request->safe()->except('images');
        $data['images'] = $this->storeImages($request);
        $data['isActive'] = true;

        Vehiculo::query()->create($data);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Vehículo creado correctamente.']);

        return to_route('configuration.vehiculos.index');
    }

    public function update(UpdateVehiculoRequest $request, Vehiculo $vehiculo): RedirectResponse
    {
        $data = $request->safe()->except('images');

        if ($request->hasFile('images')) {
            foreach ((array) $vehiculo->images as $path) {
                Storage::disk('public')->delete($path);
            }
            $data['images'] = $this->storeImages($request);
        }

        $vehiculo->update($data);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Vehículo actualizado correctamente.']);

        return to_route('configuration.vehiculos.index');
    }

    public function toggle(Vehiculo $vehiculo): RedirectResponse
    {
        $vehiculo->update(['isActive' => ! $vehiculo->isActive]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Estado actualizado correctamente.']);

        return to_route('configuration.vehiculos.index');
    }

    public function destroy(Vehiculo $vehiculo): RedirectResponse
    {
        try {
            $vehiculo->delete();
            Inertia::flash('toast', ['type' => 'success', 'message' => 'Vehículo eliminado correctamente.']);
        } catch (QueryException) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'No se puede eliminar el vehículo porque tiene información relacionada.']);
        }

        return to_route('configuration.vehiculos.index');
    }

    /**
     * @return array<int, string>
     */
    private function storeImages(StoreVehiculoRequest|UpdateVehiculoRequest $request): array
    {
        if (! $request->hasFile('images')) {
            return [];
        }

        return collect($request->file('images'))
            ->map(fn ($file) => $file->store('vehiculos', 'public'))
            ->all();
    }
}

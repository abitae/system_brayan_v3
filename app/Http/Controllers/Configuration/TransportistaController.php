<?php

namespace App\Http\Controllers\Configuration;

use App\Http\Controllers\Controller;
use App\Http\Requests\Configuration\StoreTransportistaRequest;
use App\Http\Requests\Configuration\UpdateTransportistaRequest;
use App\Models\Configuration\Transportista;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class TransportistaController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('configuration/transportistas/index', [
            'transportistas' => Transportista::query()->orderBy('name')->paginate(10)->withQueryString(),
        ]);
    }

    public function store(StoreTransportistaRequest $request): RedirectResponse
    {
        Transportista::query()->create([...$request->validated(), 'isActive' => true]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Transportista creado correctamente.']);

        return to_route('configuration.transportistas.index');
    }

    public function update(UpdateTransportistaRequest $request, Transportista $transportista): RedirectResponse
    {
        $transportista->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Transportista actualizado correctamente.']);

        return to_route('configuration.transportistas.index');
    }

    public function toggle(Transportista $transportista): RedirectResponse
    {
        $transportista->update(['isActive' => ! $transportista->isActive]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Estado actualizado correctamente.']);

        return to_route('configuration.transportistas.index');
    }

    public function destroy(Transportista $transportista): RedirectResponse
    {
        try {
            $transportista->delete();
            Inertia::flash('toast', ['type' => 'success', 'message' => 'Transportista eliminado correctamente.']);
        } catch (QueryException) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'No se puede eliminar el transportista porque tiene información relacionada.']);
        }

        return to_route('configuration.transportistas.index');
    }
}

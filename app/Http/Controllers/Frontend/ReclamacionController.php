<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Frontend\StoreReclamacionRequest;
use App\Models\Frontend\Reclamacion;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ReclamacionController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('public/reclamaciones');
    }

    public function index(): Response
    {
        $reclamaciones = Reclamacion::query()
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('frontend/reclamos/index', [
            'reclamaciones' => $reclamaciones,
        ]);
    }

    public function store(StoreReclamacionRequest $request): RedirectResponse
    {
        Reclamacion::query()->create([
            ...$request->validated(),
            'isActive' => true,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Tu reclamo fue registrado correctamente. Será atendido en un plazo máximo de 30 días hábiles.']);

        return to_route('reclamaciones.create');
    }

    public function toggle(Reclamacion $reclamacion): RedirectResponse
    {
        $reclamacion->update(['isActive' => ! $reclamacion->isActive]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Estado actualizado correctamente.']);

        return to_route('reclamos.index');
    }
}

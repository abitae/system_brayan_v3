<?php

namespace App\Http\Controllers\Configuration;

use App\Http\Controllers\Controller;
use App\Models\Configuration\Sucursal;
use App\Services\SucursalContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class ActiveSucursalController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->hasRole('SuperAdmin'), 403);

        $validated = $request->validate([
            'sucursal_id' => [
                'required',
                'integer',
                Rule::exists(Sucursal::class, 'id')->where('isActive', true),
            ],
        ]);

        $request->session()->put(SucursalContext::SESSION_KEY, (int) $validated['sucursal_id']);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Sucursal activa actualizada.',
        ]);

        return back();
    }
}

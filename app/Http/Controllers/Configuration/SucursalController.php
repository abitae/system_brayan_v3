<?php

namespace App\Http\Controllers\Configuration;

use App\Http\Controllers\Controller;
use App\Http\Requests\Configuration\StoreSucursalRequest;
use App\Http\Requests\Configuration\UpdateSucursalRequest;
use App\Models\Configuration\Sucursal;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class SucursalController extends Controller
{
    public function index(): Response
    {
        $sucursales = Sucursal::query()
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        $ubigeos = DB::table('ubigeo')
            ->whereNotNull('ubigeo2')
            ->orderBy('texto_ubigeo')
            ->get(['ubigeo2', 'dpto', 'prov', 'distrito'])
            ->map(fn ($row) => [
                'code' => $row->ubigeo2,
                'label' => "{$row->dpto} - {$row->prov} - {$row->distrito}",
            ]);

        return Inertia::render('configuration/sucursales/index', [
            'sucursales' => $sucursales,
            'ubigeos' => $ubigeos,
        ]);
    }

    public function store(StoreSucursalRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request): void {
            $sucursal = Sucursal::query()->create([...$request->validated(), 'isActive' => true]);

            $password = Str::password(12);

            User::query()->create([
                'name' => 'Admin '.$sucursal->name,
                'email' => 'admin.'.Str::slug($sucursal->code).'@'.parse_url((string) config('app.url'), PHP_URL_HOST),
                'password' => Hash::make($password),
                'sucursal_id' => $sucursal->id,
                'is_active' => true,
            ])->assignRole('Admin sucursal');

            Inertia::flash('toast', [
                'type' => 'success',
                'message' => "Sucursal creada. Usuario administrador generado con contraseña: {$password}",
            ]);
        });

        return to_route('configuration.sucursales.index');
    }

    public function update(UpdateSucursalRequest $request, Sucursal $sucursal): RedirectResponse
    {
        $sucursal->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Sucursal actualizada correctamente.']);

        return to_route('configuration.sucursales.index');
    }

    public function toggle(Sucursal $sucursal): RedirectResponse
    {
        $sucursal->update(['isActive' => ! $sucursal->isActive]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Estado actualizado correctamente.']);

        return to_route('configuration.sucursales.index');
    }

    public function destroy(Sucursal $sucursal): RedirectResponse
    {
        try {
            $sucursal->delete();
            Inertia::flash('toast', ['type' => 'success', 'message' => 'Sucursal eliminada correctamente.']);
        } catch (QueryException) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'No se puede eliminar la sucursal porque tiene información relacionada.']);
        }

        return to_route('configuration.sucursales.index');
    }
}

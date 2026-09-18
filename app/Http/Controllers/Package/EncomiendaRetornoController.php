<?php

namespace App\Http\Controllers\Package;

use App\Http\Controllers\Controller;
use App\Http\Requests\Package\RetornoEncomiendaRequest;
use App\Models\Configuration\SucursalConfiguration;
use App\Models\Package\Encomienda;
use App\Services\SucursalContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class EncomiendaRetornoController extends Controller
{
    public function __construct(private readonly SucursalContext $sucursalContext) {}

    public function index(Request $request): Response
    {
        $sucursal = $this->sucursalContext->active($request);

        abort_unless($sucursal !== null, 403, 'No existe una sucursal activa disponible.');

        $search = (string) $request->query('search', '');

        $encomiendas = Encomienda::query()
            ->with(['remitente', 'destinatario', 'sucursalRemitente'])
            ->where('sucursal_dest_id', $sucursal->id)
            ->where('estado_encomienda', 'RECIBIDO')
            ->where('isHome', true)
            ->where('isReturn', true)
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($inner) use ($search) {
                    $inner->where('code', 'like', "%{$search}%")
                        ->orWhereHas('destinatario', fn ($c) => $c->where('name', 'like', "%{$search}%"));
                });
            })
            ->latest('fecha_recepcion')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('package/encomiendas/retorno', [
            'encomiendas' => $encomiendas,
            'filters' => ['search' => $search],
        ]);
    }

    public function agencia(RetornoEncomiendaRequest $request, Encomienda $encomienda): RedirectResponse
    {
        return $this->processReturn($request, $encomienda, isHome: false);
    }

    public function home(RetornoEncomiendaRequest $request, Encomienda $encomienda): RedirectResponse
    {
        return $this->processReturn($request, $encomienda, isHome: true);
    }

    private function processReturn(RetornoEncomiendaRequest $request, Encomienda $encomienda, bool $isHome): RedirectResponse
    {
        $sucursal = $this->sucursalContext->active($request);

        abort_unless($sucursal !== null, 403, 'No existe una sucursal activa disponible.');
        abort_unless($encomienda->sucursal_dest_id === $sucursal->id, 403);
        abort_unless(
            $encomienda->isHome && $encomienda->isReturn && $encomienda->estado_encomienda === 'RECIBIDO',
            404,
        );

        $encomienda->loadMissing('destinatario');

        if ($encomienda->destinatario->code !== $request->validated('documento') || $encomienda->pin !== (int) $request->validated('pin')) {
            throw ValidationException::withMessages([
                'pin' => 'El documento o el PIN no coinciden con el destinatario.',
            ]);
        }

        $hasRutaActiva = SucursalConfiguration::query()
            ->where('sucursal_id', $sucursal->id)
            ->where('isActive', true)
            ->exists();

        if (! $hasRutaActiva) {
            throw ValidationException::withMessages([
                'ruta' => 'No existe una ruta activa configurada desde su sucursal para reingresar la encomienda al flujo.',
            ]);
        }

        $updated = false;

        DB::transaction(function () use ($encomienda, $sucursal, $isHome, &$updated) {
            $locked = Encomienda::query()->whereKey($encomienda->id)->lockForUpdate()->firstOrFail();

            if ($locked->estado_encomienda !== 'RECIBIDO' || ! $locked->isReturn) {
                return;
            }

            $locked->update([
                'sucursal_dest_id' => $locked->sucursal_id,
                'sucursal_id' => $sucursal->id,
                'fecha_creacion' => now(),
                'fecha_retorno' => now(),
                'estado_encomienda' => 'RETORNADO',
                'isHome' => $isHome,
                'isReturn' => false,
            ]);

            $updated = true;
        });

        if (! $updated) {
            throw ValidationException::withMessages([
                'encomienda' => 'La encomienda ya no está disponible para retorno.',
            ]);
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Encomienda {$encomienda->code} marcada como retornada.",
        ]);

        return to_route('encomiendas.retorno');
    }
}

<?php

namespace App\Http\Controllers\Package;

use App\Http\Controllers\Controller;
use App\Http\Requests\Package\ReceiveEncomiendasRequest;
use App\Models\Package\Encomienda;
use App\Services\SucursalContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EncomiendaRecepcionController extends Controller
{
    public function __construct(private readonly SucursalContext $sucursalContext) {}

    public function index(Request $request): Response
    {
        $sucursal = $this->sucursalContext->active($request);

        abort_unless($sucursal !== null, 403, 'No existe una sucursal activa disponible.');

        $search = (string) $request->query('search', '');
        $fecha = (string) $request->query('fecha', '');

        $encomiendas = Encomienda::query()
            ->with(['remitente', 'destinatario', 'sucursalRemitente'])
            ->where('sucursal_dest_id', $sucursal->id)
            ->where('estado_encomienda', 'ENVIADO')
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($inner) use ($search) {
                    $inner->where('code', 'like', "%{$search}%")
                        ->orWhereHas('remitente', fn ($c) => $c->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('destinatario', fn ($c) => $c->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($fecha !== '', fn ($q) => $q->whereDate('fecha_envio', $fecha))
            ->latest('fecha_envio')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('package/encomiendas/recibir', [
            'encomiendas' => $encomiendas,
            'filters' => ['search' => $search, 'fecha' => $fecha],
        ]);
    }

    public function store(ReceiveEncomiendasRequest $request): RedirectResponse
    {
        $sucursal = $this->sucursalContext->active($request);

        abort_unless($sucursal !== null, 403, 'No existe una sucursal activa disponible.');

        $ids = $request->validated('ids');

        $count = Encomienda::query()
            ->where('sucursal_dest_id', $sucursal->id)
            ->where('estado_encomienda', 'ENVIADO')
            ->whereIn('id', $ids)
            ->update([
                'estado_encomienda' => 'RECIBIDO',
                'fecha_recepcion' => now(),
            ]);

        if ($count !== count($ids)) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'Alguna encomienda seleccionada ya no está disponible para recepción.',
            ]);
        } else {
            Inertia::flash('toast', [
                'type' => 'success',
                'message' => 'Encomiendas recibidas correctamente.',
            ]);
        }

        return to_route('encomiendas.recibir');
    }
}

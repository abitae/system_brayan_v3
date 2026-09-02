<?php

namespace App\Http\Controllers\Facturacion;

use App\Http\Controllers\Controller;
use App\Http\Requests\Facturacion\StoreDespatcheRequest;
use App\Models\Configuration\Sucursal;
use App\Models\Facturacion\Despatche;
use App\Models\Package\Encomienda;
use App\Services\InvoiceEmissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class DespatcheController extends Controller
{
    public function index(Request $request): Response
    {
        $search = (string) $request->query('search', '');
        $fecha = (string) $request->query('fecha', '');

        $despatches = Despatche::query()
            ->with('remitente', 'destinatario')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('serie', 'like', "%{$search}%")
                        ->orWhere('correlativo', 'like', "%{$search}%")
                        ->orWhereHas('remitente', fn ($c) => $c->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($fecha !== '', fn ($query) => $query->whereDate('fechaEmision', $fecha))
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('facturacion/guias/index', [
            'despatches' => $despatches,
            'filters' => ['search' => $search, 'fecha' => $fecha],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('facturacion/guias/create', [
            'sucursales' => Sucursal::query()->where('isActive', true)->orderBy('name')->get([
                'id', 'name', 'serieGuiaRemision',
            ]),
        ]);
    }

    public function searchEncomienda(Request $request): JsonResponse
    {
        $code = (string) $request->query('code', '');

        $encomienda = Encomienda::query()
            ->with(['remitente', 'destinatario', 'transportista', 'vehiculo', 'sucursalRemitente', 'sucursalDestinatario'])
            ->where('code', $code)
            ->first();

        if ($encomienda && $encomienda->despatche()->exists()) {
            return response()->json(['encomienda' => null, 'message' => 'Esta encomienda ya tiene una guía de remisión emitida.']);
        }

        return response()->json(['encomienda' => $encomienda]);
    }

    public function store(StoreDespatcheRequest $request, InvoiceEmissionService $service): RedirectResponse
    {
        $encomienda = Encomienda::query()->findOrFail((int) $request->validated('encomienda_id'));
        $sucursal = Sucursal::query()->findOrFail((int) $request->validated('sucursal_id'));

        if ($encomienda->despatche()->exists()) {
            throw ValidationException::withMessages(['encomienda_id' => 'Esta encomienda ya tiene una guía de remisión emitida.']);
        }

        $overrides = array_filter(
            $request->safe()->only([
                'chofer_tipoDoc', 'chofer_nroDoc', 'chofer_licencia', 'chofer_nombres', 'chofer_apellidos',
                'vehiculo_placa', 'pesoTotal', 'undPesoTotal', 'llegada_ubigueo', 'llegada_direccion',
                'partida_ubigueo', 'partida_direccion',
            ]),
            fn ($value) => $value !== null && $value !== '',
        );

        $service->emitDespatche(
            encomienda: $encomienda,
            sucursal: $sucursal,
            codTraslado: $request->validated('codTraslado'),
            modTraslado: $request->validated('modTraslado'),
            overrides: $overrides,
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Guía de remisión emitida correctamente.']);

        return to_route('facturacion.despatches.index');
    }

    public function show(Despatche $despatche): Response
    {
        $despatche->load(['remitente', 'destinatario', 'details', 'encomienda']);

        return Inertia::render('facturacion/guias/show', [
            'despatche' => $despatche,
        ]);
    }
}

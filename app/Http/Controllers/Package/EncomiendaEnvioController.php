<?php

namespace App\Http\Controllers\Package;

use App\Http\Controllers\Controller;
use App\Http\Requests\Package\SendEncomiendasRequest;
use App\Http\Requests\Package\UpdateEncomiendaEnvioRequest;
use App\Models\Configuration\Sucursal;
use App\Models\Configuration\SucursalConfiguration;
use App\Models\Facturacion\SunatUnidadMedida;
use App\Models\Package\Encomienda;
use App\Models\Package\Manifiesto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class EncomiendaEnvioController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $sucursal = $user->sucursal;

        abort_unless($sucursal !== null, 403, 'El usuario no tiene una sucursal asignada.');

        $search = (string) $request->query('search', '');
        $fecha = (string) $request->query('fecha', '');

        $rutasActivas = SucursalConfiguration::query()
            ->where('sucursal_id', $sucursal->id)
            ->where('isActive', true)
            ->pluck('sucursal_destino_id');

        $destinos = Sucursal::query()->whereIn('id', $rutasActivas)->get();

        $sucursalDestId = (int) $request->query('sucursal_dest_id', (string) ($rutasActivas->first() ?? 0));

        $ruta = SucursalConfiguration::query()
            ->with(['destino', 'vehiculo', 'transportista'])
            ->where('sucursal_id', $sucursal->id)
            ->where('sucursal_destino_id', $sucursalDestId)
            ->where('isActive', true)
            ->first();

        $encomiendas = Encomienda::query()
            ->with(['remitente', 'destinatario', 'paquetes'])
            ->where('sucursal_id', $sucursal->id)
            ->where('sucursal_dest_id', $sucursalDestId)
            ->whereIn('estado_encomienda', ['REGISTRADO', 'RETORNADO'])
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($inner) use ($search) {
                    $inner->where('code', 'like', "%{$search}%")
                        ->orWhereHas('remitente', fn ($c) => $c->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('destinatario', fn ($c) => $c->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($fecha !== '', fn ($q) => $q->whereDate('fecha_creacion', $fecha))
            ->latest('fecha_creacion')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('package/encomiendas/enviar', [
            'encomiendas' => $encomiendas,
            'destinos' => $destinos,
            'ruta' => $ruta,
            'sucursalDestId' => $sucursalDestId,
            'unidades' => SunatUnidadMedida::query()->orderBy('codigo')->get(),
            'filters' => ['search' => $search, 'fecha' => $fecha],
        ]);
    }

    /**
     * Edición previa al envío: solo permitida para encomiendas con comprobante
     * Ticket en estado Registrado o Retornado (RF-ENC-13).
     */
    public function update(UpdateEncomiendaEnvioRequest $request, Encomienda $encomienda): RedirectResponse
    {
        $user = $request->user();

        abort_unless($encomienda->sucursal_id === $user->sucursal_id, 403);

        if ($encomienda->tipo_comprobante !== 'TICKET' || ! in_array($encomienda->estado_encomienda, ['REGISTRADO', 'RETORNADO'], true)) {
            throw ValidationException::withMessages([
                'encomienda' => 'Solo se pueden editar encomiendas con comprobante Ticket en estado Registrado o Retornado.',
            ]);
        }

        $isHome = $request->boolean('isHome');

        if ($isHome && ! $request->validated('destinatario_address') && ! $encomienda->destinatario->address) {
            throw ValidationException::withMessages([
                'destinatario_address' => 'La entrega a domicilio requiere la dirección del destinatario.',
            ]);
        }

        DB::transaction(function () use ($request, $encomienda, $isHome) {
            $destinatario = $encomienda->destinatario;
            $destinatario->update([
                'address' => $request->validated('destinatario_address') ?? $destinatario->address,
                'phone' => $request->validated('destinatario_phone') ?? $destinatario->phone,
            ]);

            $paquetesData = array_map(
                fn (array $p): array => [
                    'cantidad' => (float) $p['cantidad'],
                    'und_medida' => $p['und_medida'],
                    'description' => $p['description'],
                    'peso' => (string) $p['peso'],
                    'amount' => (float) $p['amount'],
                    'sub_total' => round((float) $p['amount'] * (float) $p['cantidad'], 2),
                ],
                $request->validated('paquetes'),
            );

            $encomienda->paquetes()->delete();
            foreach ($paquetesData as $paquete) {
                $encomienda->paquetes()->create($paquete);
            }

            $encomienda->update([
                'isHome' => $isHome,
                'monto' => round(array_sum(array_column($paquetesData, 'sub_total')), 2),
                'cantidad' => array_sum(array_column($paquetesData, 'cantidad')),
            ]);
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Encomienda {$encomienda->code} actualizada correctamente.",
        ]);

        return back();
    }

    /**
     * Envío masivo (RF-ENC-11/12): asigna vehículo/transportista de la ruta
     * activa, detecta transbordo, crea el Manifiesto y desactiva la ruta usada.
     */
    public function store(SendEncomiendasRequest $request): RedirectResponse
    {
        $user = $request->user();
        $sucursal = $user->sucursal;

        abort_unless($sucursal !== null, 403, 'El usuario no tiene una sucursal asignada.');

        $sucursalDestId = (int) $request->validated('sucursal_dest_id');
        $ids = $request->validated('ids');

        $ruta = SucursalConfiguration::query()
            ->where('sucursal_id', $sucursal->id)
            ->where('sucursal_destino_id', $sucursalDestId)
            ->where('isActive', true)
            ->first();

        if (! $ruta) {
            throw ValidationException::withMessages([
                'sucursal_dest_id' => 'No existe una ruta activa configurada desde su sucursal hacia el destino seleccionado.',
            ]);
        }

        $encomiendas = Encomienda::query()
            ->where('sucursal_id', $sucursal->id)
            ->where('sucursal_dest_id', $sucursalDestId)
            ->whereIn('estado_encomienda', ['REGISTRADO', 'RETORNADO'])
            ->whereIn('id', $ids)
            ->get();

        if ($encomiendas->count() !== count($ids)) {
            throw ValidationException::withMessages([
                'ids' => 'Alguna encomienda seleccionada ya no está disponible para el envío.',
            ]);
        }

        DB::transaction(function () use ($encomiendas, $ruta) {
            foreach ($encomiendas as $encomienda) {
                $isTransbordo = $encomienda->vehiculo_id !== $ruta->vehiculo_id
                    || $encomienda->transportista_id !== $ruta->transportista_id;

                $encomienda->update([
                    'estado_encomienda' => 'ENVIADO',
                    'fecha_envio' => now(),
                    'vehiculo_id' => $ruta->vehiculo_id,
                    'transportista_id' => $ruta->transportista_id,
                    'isTransbordo' => $isTransbordo,
                ]);
            }

            Manifiesto::query()->create([
                'sucursal_id' => $ruta->sucursal_id,
                'sucursal_destino_id' => $ruta->sucursal_destino_id,
                'ids' => $encomiendas->pluck('id')->all(),
            ]);

            $ruta->update(['isActive' => false]);
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Encomiendas enviadas correctamente. La ruta utilizada quedó desactivada.',
        ]);

        return to_route('encomiendas.enviar');
    }
}

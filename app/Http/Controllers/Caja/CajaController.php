<?php

namespace App\Http\Controllers\Caja;

use App\Http\Controllers\Controller;
use App\Http\Requests\Caja\CloseCajaRequest;
use App\Http\Requests\Caja\StoreCajaRequest;
use App\Http\Requests\Caja\StoreEntryCajaRequest;
use App\Http\Requests\Caja\StoreExitCajaRequest;
use App\Models\Caja\Caja;
use App\Services\CajaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class CajaController extends Controller
{
    public function __construct(private readonly CajaService $cajaService) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $caja = $this->cajaService->activeFor($user);

        if ($caja) {
            $caja->load([
                'entries' => fn ($query) => $query->latest(),
                'exits' => fn ($query) => $query->latest(),
            ]);
        }

        return Inertia::render('caja/index', [
            'caja' => $caja,
            'stats' => $caja ? $this->cajaService->stats($caja) : null,
            'metodosPago' => CajaService::METODOS_PAGO,
            'tiposIngreso' => CajaService::TIPOS_INGRESO,
            'tiposEgreso' => CajaService::TIPOS_EGRESO,
        ]);
    }

    public function open(StoreCajaRequest $request): RedirectResponse
    {
        $user = $request->user();

        if ($this->cajaService->activeFor($user)) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Ya tiene una caja abierta.']);

            return to_route('caja.index');
        }

        Caja::query()->create([
            'user_id' => $user->id,
            'monto_apertura' => $request->validated('monto_apertura'),
            'monto_cierre' => $request->validated('monto_apertura'),
            'isActive' => true,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Caja abierta correctamente.']);

        return to_route('caja.index');
    }

    public function close(CloseCajaRequest $request): RedirectResponse
    {
        $user = $request->user();
        $caja = $this->cajaService->activeFor($user);

        abort_unless($caja !== null, 404);

        $expected = $this->cajaService->expectedClosingAmount($caja);
        $declared = round((float) $request->validated('monto_cierre'), 2);

        if (abs($expected - $declared) > 0.004) {
            throw ValidationException::withMessages([
                'monto_cierre' => "El monto de cierre no coincide con el saldo en efectivo calculado (S/ {$expected}).",
            ]);
        }

        $caja->update(['monto_cierre' => $declared, 'isActive' => false]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Caja cerrada correctamente.']);

        return to_route('caja.index');
    }

    public function storeEntry(StoreEntryCajaRequest $request): RedirectResponse
    {
        $caja = $this->cajaService->activeFor($request->user());

        abort_unless($caja !== null, 404);

        $this->cajaService->entry(
            $caja,
            (float) $request->validated('monto_entry'),
            $request->validated('description'),
            $request->validated('metodo_pago'),
            $request->validated('tipo_entry'),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Ingreso registrado correctamente.']);

        return to_route('caja.index');
    }

    public function storeExit(StoreExitCajaRequest $request): RedirectResponse
    {
        $caja = $this->cajaService->activeFor($request->user());

        abort_unless($caja !== null, 404);

        $this->cajaService->exit(
            $caja,
            (float) $request->validated('monto_exit'),
            $request->validated('description'),
            $request->validated('metodo_pago'),
            $request->validated('tipo_exit'),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Egreso registrado correctamente.']);

        return to_route('caja.index');
    }

    public function historial(Request $request): Response
    {
        $cajas = Caja::query()
            ->where('user_id', $request->user()->id)
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('caja/historial', [
            'cajas' => $cajas,
        ]);
    }

    public function show(Request $request, Caja $caja): Response
    {
        abort_unless($caja->user_id === $request->user()->id, 403);

        $caja->load(['entries', 'exits']);

        return Inertia::render('caja/show', [
            'caja' => $caja,
            'stats' => $this->cajaService->stats($caja),
        ]);
    }
}

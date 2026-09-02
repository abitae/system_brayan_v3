<?php

namespace App\Http\Controllers\Facturacion;

use App\Http\Controllers\Controller;
use App\Models\Facturacion\Ticket;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TicketController extends Controller
{
    public function index(Request $request): Response
    {
        $search = (string) $request->query('search', '');
        $fecha = (string) $request->query('fecha', '');
        $formaPago = (string) $request->query('forma_pago', '');

        $tickets = Ticket::query()
            ->with('client')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('serie', 'like', "%{$search}%")
                        ->orWhere('correlativo', 'like', "%{$search}%")
                        ->orWhereHas('client', fn ($c) => $c->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($fecha !== '', fn ($query) => $query->whereDate('fechaEmision', $fecha))
            ->when($formaPago !== '', fn ($query) => $query->where('formaPago_tipo', $formaPago))
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('facturacion/tickets/index', [
            'tickets' => $tickets,
            'filters' => ['search' => $search, 'fecha' => $fecha, 'forma_pago' => $formaPago],
        ]);
    }
}

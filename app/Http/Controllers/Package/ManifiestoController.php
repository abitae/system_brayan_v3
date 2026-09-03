<?php

namespace App\Http\Controllers\Package;

use App\Exports\ManifiestoExport;
use App\Http\Controllers\Controller;
use App\Models\Package\Encomienda;
use App\Models\Package\Manifiesto;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ManifiestoController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $sucursal = $user->sucursal;

        abort_unless($sucursal !== null, 403, 'El usuario no tiene una sucursal asignada.');

        $manifiestos = Manifiesto::query()
            ->with(['sucursal', 'destino'])
            ->where(fn ($q) => $q->where('sucursal_id', $sucursal->id)->orWhere('sucursal_destino_id', $sucursal->id))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $allIds = collect($manifiestos->items())->flatMap(fn (Manifiesto $m) => $m->ids)->unique()->all();

        $encomiendasById = Encomienda::query()
            ->whereIn('id', $allIds)
            ->with(['remitente', 'destinatario'])
            ->get()
            ->keyBy('id');

        $manifiestos->getCollection()->transform(function (Manifiesto $manifiesto) use ($encomiendasById) {
            $manifiesto->setAttribute(
                'encomiendas',
                collect($manifiesto->ids)->map(fn ($id) => $encomiendasById->get($id))->filter()->values(),
            );

            return $manifiesto;
        });

        return Inertia::render('package/encomiendas/manifiestos', [
            'manifiestos' => $manifiestos,
        ]);
    }

    public function export(Manifiesto $manifiesto): BinaryFileResponse
    {
        return Excel::download(
            new ManifiestoExport($manifiesto),
            'manifiesto-'.$manifiesto->id.'.xlsx',
        );
    }
}

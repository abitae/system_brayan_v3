<?php

namespace App\Exports;

use App\Models\Package\Encomienda;
use App\Models\Package\Manifiesto;
use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * RF-XLS-05: detalle de un manifiesto, separado en agencia/domicilio/retorno
 * igual que v1.
 */
class ManifiestoExport implements FromView, WithColumnWidths, WithStyles
{
    use Exportable;

    public function __construct(public Manifiesto $manifiesto) {}

    public function view(): View
    {
        $encomiendas = Encomienda::query()
            ->whereIn('id', $this->manifiesto->ids)
            ->with(['remitente', 'destinatario', 'paquetes'])
            ->get();

        return view('excel.manifiesto', [
            'manifiesto' => $this->manifiesto,
            'encomiendas' => $encomiendas->where('isHome', false)->values(),
            'encomiendasIsHome' => $encomiendas->where('isHome', true)->values(),
            'encomiendasIsReturn' => $encomiendas->where('isReturn', true)->values(),
        ]);
    }

    public function columnWidths(): array
    {
        return [
            'A' => 20,
            'B' => 20,
            'C' => 50,
            'D' => 20,
            'E' => 40,
            'F' => 10,
            'G' => 50,
            'H' => 10,
            'I' => 10,
            'J' => 15,
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true, 'size' => 16]],
            7 => ['font' => ['bold' => true]],
            'B2' => ['font' => ['bold' => true]],
            'B3' => ['font' => ['bold' => true]],
            'D2' => ['font' => ['bold' => true]],
            'D3' => ['font' => ['bold' => true]],
        ];
    }
}

<?php

namespace App\Exports;

use App\Models\Facturacion\Despatche;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * RF-XLS-06.
 */
class GuiaTransportistaExport implements FromView, WithColumnWidths, WithStyles
{
    use Exportable;

    /**
     * @param  Collection<int, Despatche>  $despatches
     */
    public function __construct(public Collection $despatches) {}

    public function view(): View
    {
        return view('excel.reporte-guia-transportista', ['despatches' => $this->despatches]);
    }

    public function columnWidths(): array
    {
        return [
            'A' => 10,
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}

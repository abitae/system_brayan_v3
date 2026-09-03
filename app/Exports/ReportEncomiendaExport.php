<?php

namespace App\Exports;

use App\Models\Package\Encomienda;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * RF-XLS-01: usado tanto por el reporte de encomiendas como por cuentas por
 * cobrar, que comparten las mismas columnas.
 */
class ReportEncomiendaExport implements FromView, WithColumnWidths, WithStyles
{
    use Exportable;

    /**
     * @param  Collection<int, Encomienda>  $encomiendas
     */
    public function __construct(public Collection $encomiendas) {}

    public function view(): View
    {
        return view('excel.reporte-encomienda', ['encomiendas' => $this->encomiendas]);
    }

    public function columnWidths(): array
    {
        return [
            'A' => 20,
            'B' => 20,
            'C' => 30,
            'D' => 20,
            'E' => 20,
            'F' => 10,
            'G' => 30,
            'H' => 10,
            'I' => 10,
            'J' => 15,
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true, 'size' => 16]],
        ];
    }
}

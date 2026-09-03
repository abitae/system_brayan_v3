<?php

namespace App\Http\Controllers;

use App\Models\Caja\Caja;
use App\Models\Configuration\Company;
use App\Models\Facturacion\Despatche;
use App\Models\Facturacion\Invoice;
use App\Models\Facturacion\Note;
use App\Models\Facturacion\Ticket;
use App\Models\Package\Encomienda;
use App\Services\CajaService;
use App\Support\QrCodeGenerator;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as PdfWrapper;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

class PdfController extends Controller
{
    private const SUNAT_CONSULTA_URL = 'https://e-consulta.sunat.gob.pe/ol-ti-itconsvalicpe/ConsValiCpe.htm';

    public function ticket(Ticket $ticket, string $formato): Response
    {
        $ticket->loadMissing([
            'company', 'client', 'details',
            'encomienda.sucursalRemitente', 'encomienda.sucursalDestinatario',
            'encomienda.remitente', 'encomienda.destinatario',
            'encomienda.vehiculo', 'encomienda.transportista', 'encomienda.user',
        ]);

        $data = [
            'ticket' => $ticket,
            'logo' => $this->logoDataUri($ticket->company),
            'qrCode' => QrCodeGenerator::svgDataUri($ticket->encomienda->code),
        ];

        if ($formato === '80mm') {
            $pdf = $this->newPdf('pdf.ticket-80mm', $data);
            $pdf->setPaper([0, 0, $this->mm(80), $this->mm(220 + count($ticket->details) * 8)]);
        } else {
            $pdf = $this->newPdf('pdf.ticket-a4', $data)->setPaper('a4');
        }

        return $pdf->stream("ticket-{$ticket->serie}-{$ticket->correlativo}.pdf");
    }

    public function invoice(Invoice $invoice, string $formato): Response
    {
        $invoice->loadMissing(['company', 'sucursal', 'client', 'details', 'encomienda.despatche']);

        $accepted = $invoice->cdr_code === '0';

        $data = [
            'invoice' => $invoice,
            'logo' => $this->logoDataUri($invoice->company),
            'accepted' => $accepted,
            'qrCode' => $accepted ? QrCodeGenerator::svgDataUri(self::SUNAT_CONSULTA_URL, 120) : null,
            'sunatConsultaUrl' => self::SUNAT_CONSULTA_URL,
        ];

        if ($formato === '80mm') {
            $pdf = $this->newPdf('pdf.invoice-80mm', $data);
            $pdf->setPaper([0, 0, $this->mm(80), $this->mm(200 + count($invoice->details) * 8)]);
        } else {
            $pdf = $this->newPdf('pdf.invoice-a4', $data)->setPaper('a4');
        }

        return $pdf->stream("{$invoice->serie}-{$invoice->correlativo}.pdf");
    }

    public function note(Note $note, string $formato): Response
    {
        $note->loadMissing(['company', 'sucursal', 'client', 'details']);

        $accepted = $note->cdr_code === '0';

        $data = [
            'note' => $note,
            'logo' => $this->logoDataUri($note->company),
            'accepted' => $accepted,
            'qrCode' => $accepted ? QrCodeGenerator::svgDataUri(self::SUNAT_CONSULTA_URL, 120) : null,
            'sunatConsultaUrl' => self::SUNAT_CONSULTA_URL,
        ];

        if ($formato === '80mm') {
            $pdf = $this->newPdf('pdf.note-80mm', $data);
            $pdf->setPaper([0, 0, $this->mm(80), $this->mm(200 + count($note->details) * 8)]);
        } else {
            $pdf = $this->newPdf('pdf.note-a4', $data)->setPaper('a4');
        }

        return $pdf->stream("{$note->serie}-{$note->correlativo}.pdf");
    }

    public function despatche(Despatche $despatche, string $formato): Response
    {
        $despatche->loadMissing(['company', 'remitente', 'destinatario', 'details', 'encomienda']);

        $accepted = $despatche->cdr_code === '0';

        $data = [
            'despatche' => $despatche,
            'logo' => $this->logoDataUri($despatche->company),
            'accepted' => $accepted,
            'qrCode' => $accepted ? QrCodeGenerator::svgDataUri(self::SUNAT_CONSULTA_URL, 120) : null,
            'sunatConsultaUrl' => self::SUNAT_CONSULTA_URL,
        ];

        if ($formato === '80mm') {
            $pdf = $this->newPdf('pdf.despatche-80mm', $data);
            $pdf->setPaper([0, 0, $this->mm(80), $this->mm(310 + count($despatche->details) * 8)]);
        } else {
            $pdf = $this->newPdf('pdf.despatche-a4', $data)->setPaper('a4');
        }

        return $pdf->stream("{$despatche->serie}-{$despatche->correlativo}.pdf");
    }

    public function stickerEncomienda(Encomienda $encomienda): Response
    {
        $encomienda->loadMissing(['remitente', 'destinatario', 'sucursalRemitente', 'sucursalDestinatario', 'paquetes']);

        $data = [
            'encomienda' => $encomienda,
            'qrCode' => QrCodeGenerator::svgDataUri($encomienda->code, 220),
        ];

        $pdf = $this->newPdf('pdf.sticker-a5', $data)->setPaper('a5', 'landscape');

        return $pdf->stream("sticker-{$encomienda->code}.pdf");
    }

    public function declaracionEnvio(Encomienda $encomienda): Response
    {
        $encomienda->loadMissing(['remitente', 'sucursalRemitente', 'paquetes', 'ticket.company']);

        $pdf = $this->newPdf('pdf.declaracion-envio', ['encomienda' => $encomienda])->setPaper('a4');

        return $pdf->stream("declaracion-{$encomienda->code}.pdf");
    }

    public function cajaReport(Caja $caja, CajaService $cajaService): Response
    {
        $caja->loadMissing(['user', 'entries', 'exits']);

        $stats = $cajaService->stats($caja);
        $data = ['caja' => $caja, 'stats' => $stats];

        $pdf = $this->newPdf('pdf.caja-report', $data);
        $pdf->setPaper([0, 0, $this->mm(80), $this->mm(150 + $stats['movimientos'] * 8)]);

        return $pdf->stream("caja-{$caja->id}.pdf");
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function newPdf(string $view, array $data): PdfWrapper
    {
        // sys_get_temp_dir() can resolve to a non-writable directory depending on
        // the environment the PHP process was started from, which silently breaks
        // embedded image rendering (dompdf falls back to the alt text). Force a
        // temp dir we know is writable, same as v1 did.
        $tempDir = storage_path('app/dompdf-tmp');
        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0755, true);
        }

        return Pdf::loadView($view, $data)->setOption('temp_dir', $tempDir);
    }

    private function mm(float $millimeters): float
    {
        return $millimeters * 72 / 25.4;
    }

    private function logoDataUri(?Company $company): ?string
    {
        if (! $company || ! $company->logo_path) {
            return null;
        }

        $path = Storage::disk('public')->path($company->logo_path);

        if (! is_file($path)) {
            return null;
        }

        $mime = mime_content_type($path) ?: 'image/png';
        $contents = file_get_contents($path);

        if ($contents === false) {
            return null;
        }

        return "data:{$mime};base64,".base64_encode($contents);
    }
}

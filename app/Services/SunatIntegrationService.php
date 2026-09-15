<?php

namespace App\Services;

use App\Models\Configuration\Company;
use App\Models\Configuration\Sucursal;
use App\Models\Facturacion\Despatche;
use App\Models\Facturacion\DespatcheDetail;
use App\Models\Facturacion\Invoice;
use App\Models\Facturacion\InvoiceDetail;
use App\Models\Facturacion\Note;
use App\Models\Facturacion\NoteDetail;
use App\Models\Package\Customer;
use DateTime;
use DateTimeInterface;
use DOMDocument;
use DOMXPath;
use Greenter\Api;
use Greenter\Model\Client\Client as GreenterClient;
use Greenter\Model\Company\Address;
use Greenter\Model\Company\Company as GreenterCompany;
use Greenter\Model\Despatch\AdditionalDoc;
use Greenter\Model\Despatch\Despatch as GreenterDespatch;
use Greenter\Model\Despatch\DespatchDetail;
use Greenter\Model\Despatch\Direction;
use Greenter\Model\Despatch\Driver;
use Greenter\Model\Despatch\Shipment;
use Greenter\Model\Despatch\Transportist;
use Greenter\Model\Despatch\Vehicle;
use Greenter\Model\Response\BaseResult;
use Greenter\Model\Response\BillResult;
use Greenter\Model\Response\SummaryResult;
use Greenter\Model\Sale\Cuota;
use Greenter\Model\Sale\Detraction;
use Greenter\Model\Sale\FormaPagos\FormaPagoContado;
use Greenter\Model\Sale\FormaPagos\FormaPagoCredito;
use Greenter\Model\Sale\Invoice as GreenterInvoice;
use Greenter\Model\Sale\Legend;
use Greenter\Model\Sale\Note as GreenterNote;
use Greenter\Model\Sale\SaleDetail;
use Greenter\Model\Summary\Summary;
use Greenter\Model\Summary\SummaryDetail;
use Greenter\Model\Voided\Voided;
use Greenter\Model\Voided\VoidedDetail;
use Greenter\See;
use Greenter\Ws\Services\SunatEndpoints;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Integración real con SUNAT vía Greenter (Fase 7): construye los documentos
 * Greenter a partir de Invoice/Note/Despatche + Company/Sucursal/Customer,
 * firma con el certificado digital de la empresa y envía. Factura/Boleta/Nota
 * se envían de forma síncrona (SOAP, respuesta CDR inmediata); la Guía de
 * Remisión usa el API GRE (asíncrono, con ticket). La anulación usa
 * comunicación de baja (Voided) para Facturas y resumen diario (Summary)
 * para Boletas, ambos asíncronos vía SOAP.
 *
 * Todos los métodos públicos devuelven un array con al menos la clave
 * `success`; en caso de error incluyen `error.code` y `error.message` listos
 * para mostrarse al usuario, sin lanzar excepciones no controladas.
 */
class SunatIntegrationService
{
    private const GRE_BETA_ENDPOINTS = [
        'auth' => 'https://gre-test.nubefact.com/v1',
        'cpe' => 'https://gre-test.nubefact.com/v1',
    ];

    private const GRE_PROD_ENDPOINTS = [
        'auth' => 'https://api-seguridad.sunat.gob.pe/v1',
        'cpe' => 'https://api-cpe.sunat.gob.pe/v1',
    ];

    // Credenciales públicas de prueba del ambiente beta de GRE (Nubefact/SUNAT),
    // publicadas por Greenter para pruebas — no son secretos de producción.
    private const GRE_BETA_CLIENT_ID = 'test-85e5b0ae-255c-4891-a595-0b98c65c9854';

    private const GRE_BETA_CLIENT_SECRET = 'test-Hty/M6QshYvPgItX2P0+Kw==';

    private const GRE_BETA_SOL_USER = 'MODDATOS';

    private const GRE_BETA_SOL_PASS = 'MODDATOS';

    private const XML_DISK = 'local';

    /**
     * @return array<string, mixed>
     */
    public function sendInvoice(Invoice $invoice): array
    {
        $invoice->loadMissing(['company', 'client', 'details', 'sucursal']);

        if ($error = $this->ensureCredentials($invoice->company)) {
            return $error;
        }

        try {
            $see = $this->see($invoice->company);
            $document = $this->buildInvoiceDoc($invoice);
            $xml = $see->getXmlSigned($document);
        } catch (Throwable $e) {
            return $this->signingError($e);
        }

        if (! $xml) {
            return $this->xmlError();
        }

        $invoice->xml_path = $this->xmlPath($invoice);
        $invoice->xml_hash = $this->xmlHash($xml);
        Storage::disk(self::XML_DISK)->put($invoice->xml_path, $xml);
        $invoice->save();

        try {
            $result = $see->sendXmlFile($xml);
        } catch (Throwable $e) {
            return $this->networkError($e);
        }

        return $this->applySendResult($invoice, $result);
    }

    /**
     * @return array<string, mixed>
     */
    public function sendNote(Note $note): array
    {
        $note->loadMissing(['company', 'client', 'details', 'sucursal']);

        if ($error = $this->ensureCredentials($note->company)) {
            return $error;
        }

        try {
            $see = $this->see($note->company);
            $document = $this->buildNoteDoc($note);
            $xml = $see->getXmlSigned($document);
        } catch (Throwable $e) {
            return $this->signingError($e);
        }

        if (! $xml) {
            return $this->xmlError();
        }

        $note->xml_path = $this->xmlPath($note);
        $note->xml_hash = $this->xmlHash($xml);
        Storage::disk(self::XML_DISK)->put($note->xml_path, $xml);
        $note->save();

        try {
            $result = $see->sendXmlFile($xml);
        } catch (Throwable $e) {
            return $this->networkError($e);
        }

        return $this->applySendResult($note, $result);
    }

    /**
     * Envía la guía de remisión al API GRE y obtiene el ticket de
     * procesamiento asíncrono. El CDR se obtiene después con
     * checkDespatcheStatus().
     *
     * @return array<string, mixed>
     */
    public function sendDespatche(Despatche $despatche): array
    {
        $despatche->loadMissing(['company', 'remitente', 'destinatario', 'details']);

        if ($error = $this->ensureCredentials($despatche->company, forGre: true)) {
            return $error;
        }

        try {
            $api = $this->api($despatche->company);
            $document = $this->buildDespatchDoc($despatche);
            $result = $api->send($document);
        } catch (Throwable $e) {
            return $this->networkError($e);
        }

        if (! $result || ! $result->isSuccess()) {
            $error = $result?->getError();
            $despatche->errorCode = $error?->getCode() ?? 'DESCONOCIDO';
            $despatche->errorMessage = $error?->getMessage() ?? 'SUNAT rechazó el envío de la guía.';
            $despatche->save();

            return ['success' => false, 'error' => ['code' => $despatche->errorCode, 'message' => $despatche->errorMessage]];
        }

        $xml = $api->getLastXml();
        if ($xml) {
            $despatche->xml_path = $this->xmlPath($despatche);
            $despatche->xml_hash = $this->xmlHash($xml);
            Storage::disk(self::XML_DISK)->put($despatche->xml_path, $xml);
        }

        $despatche->ticket = $result instanceof SummaryResult ? $result->getTicket() : null;
        $despatche->estado = 'Enviado';
        $despatche->errorCode = null;
        $despatche->errorMessage = null;
        $despatche->save();

        return ['success' => true, 'ticket' => $despatche->ticket];
    }

    /**
     * Consulta el ticket de una guía enviada y, si SUNAT ya terminó de
     * procesarla, guarda el CDR resultante.
     *
     * @return array<string, mixed>
     */
    public function checkDespatcheStatus(Despatche $despatche): array
    {
        $despatche->loadMissing('company');

        if (! $despatche->ticket) {
            return ['success' => false, 'error' => ['code' => 'TICKET', 'message' => 'La guía aún no ha sido enviada a SUNAT (no tiene ticket).']];
        }

        if ($error = $this->ensureCredentials($despatche->company, forGre: true)) {
            return $error;
        }

        try {
            $api = $this->api($despatche->company);
            $result = $api->getStatus($despatche->ticket);
        } catch (Throwable $e) {
            return $this->networkError($e);
        }

        if ($result->getCode() === '98') {
            return ['success' => false, 'pending' => true, 'error' => ['code' => '98', 'message' => 'SUNAT aún está procesando la guía. Intente nuevamente en unos minutos.']];
        }

        if (! $result->isSuccess()) {
            $error = $result->getError();
            $despatche->errorCode = $error?->getCode() ?? 'DESCONOCIDO';
            $despatche->errorMessage = $error?->getMessage() ?? 'SUNAT rechazó la guía.';
            $despatche->estado = 'Rechazado';
            $despatche->save();

            return ['success' => false, 'error' => ['code' => $despatche->errorCode, 'message' => $despatche->errorMessage]];
        }

        $cdr = $result->getCdrResponse();
        $despatche->cdr_code = $cdr !== null ? (string) $cdr->getCode() : null;
        $despatche->cdr_description = $cdr?->getDescription();
        $despatche->cdr_note = $cdr?->getNotes() ? implode("\n", $cdr->getNotes()) : null;
        $despatche->estado = $despatche->cdr_code === '0' ? 'Aceptado' : 'Observado';

        if ($result->getCdrZip()) {
            $despatche->cdr_path = $this->cdrPath($despatche);
            Storage::disk(self::XML_DISK)->put($despatche->cdr_path, $result->getCdrZip());
        }

        $despatche->errorCode = null;
        $despatche->errorMessage = null;
        $despatche->save();

        return [
            'success' => true,
            'cdr' => ['code' => $despatche->cdr_code, 'description' => $despatche->cdr_description, 'notes' => $cdr?->getNotes() ?? []],
        ];
    }

    /**
     * Anula una Factura (tipoDoc 01) mediante comunicación de baja
     * individual. Solo aplica a comprobantes aceptados por SUNAT
     * (cdr_code = 0), no anulados y dentro de los 7 días calendario desde
     * la emisión.
     *
     * @return array<string, mixed>
     */
    public function voidInvoice(Invoice $invoice, string $motivo): array
    {
        $invoice->loadMissing(['company', 'sucursal', 'client']);

        if ($error = $this->validateVoidable($invoice, '01')) {
            return $error;
        }

        $motivo = trim($motivo);
        if (mb_strlen($motivo) < 4) {
            return ['success' => false, 'error' => ['code' => 'MOTIVO', 'message' => 'El motivo de anulación debe tener al menos 4 caracteres.']];
        }

        if ($error = $this->ensureCredentials($invoice->company)) {
            return $error;
        }

        $detalle = (new VoidedDetail)
            ->setTipoDoc($invoice->tipoDoc)
            ->setSerie($invoice->serie)
            ->setCorrelativo((string) $invoice->correlativo)
            ->setDesMotivoBaja($this->escapeXml($motivo));

        $voided = (new Voided)
            ->setCorrelativo($this->nextBajaCorrelativo((int) $invoice->company_id))
            ->setFecGeneracion($this->toDateTime($invoice->fechaEmision))
            ->setFecComunicacion(new DateTime)
            ->setCompany($this->buildCompany($invoice->company, $invoice->sucursal))
            ->setDetails([$detalle]);

        try {
            $see = $this->see($invoice->company);
            $result = $this->sendAsyncDocument($see, $voided);
        } catch (Throwable $e) {
            return $this->networkError($e);
        }

        if (! $result['success']) {
            $invoice->errorCode = $result['error']['code'] ?? null;
            $invoice->errorMessage = $result['error']['message'] ?? 'Error desconocido';
            if (! empty($result['ticket'])) {
                $invoice->baja_ticket = $result['ticket'];
            }
            $invoice->save();

            return $result;
        }

        $invoice->baja_cdr_path = $this->bajaCdrPath((string) $result['documentName']);
        Storage::disk(self::XML_DISK)->put($invoice->baja_cdr_path, $result['cdrZip']);

        $invoice->estado = 'ANULADO';
        $invoice->baja_motivo = $motivo;
        $invoice->baja_ticket = $result['ticket'];
        $invoice->errorCode = null;
        $invoice->errorMessage = null;
        $invoice->save();

        return $result;
    }

    /**
     * Anula todas las Boletas (tipoDoc 03) aceptadas por SUNAT de una
     * sucursal en una fecha, mediante resumen diario (estado "3" = dado de
     * baja). SUNAT no admite anular una boleta individual: solo resumen.
     *
     * @return array<string, mixed>
     */
    public function voidInvoicesSummary(Sucursal $sucursal, DateTimeInterface $fecha, string $motivo): array
    {
        $motivo = trim($motivo);
        if (mb_strlen($motivo) < 4) {
            return ['success' => false, 'error' => ['code' => 'MOTIVO', 'message' => 'El motivo de anulación debe tener al menos 4 caracteres.']];
        }

        $company = Company::query()->firstOrFail();

        $invoices = Invoice::query()
            ->where('sucursal_id', $sucursal->id)
            ->where('tipoDoc', '03')
            ->where('cdr_code', '0')
            ->where(fn ($q) => $q->whereNull('estado')->orWhere('estado', '!=', 'ANULADO'))
            ->whereDate('fechaEmision', $fecha->format('Y-m-d'))
            ->with(['client'])
            ->get();

        if ($invoices->isEmpty()) {
            return ['success' => false, 'error' => ['code' => 'VACIO', 'message' => 'No hay boletas aceptadas por anular en la fecha seleccionada.']];
        }

        foreach ($invoices as $invoice) {
            if (! $this->withinVoidWindow($invoice->fechaEmision)) {
                return ['success' => false, 'error' => ['code' => 'PLAZO', 'message' => "La boleta {$invoice->serie}-{$invoice->correlativo} superó el plazo de 7 días calendario para anulación."]];
            }
        }

        if ($error = $this->ensureCredentials($company)) {
            return $error;
        }

        $details = $invoices->map(fn (Invoice $invoice) => $this->buildSummaryDetail($invoice))->all();

        $summary = (new Summary)
            ->setFecGeneracion($this->toDateTime($invoices->first()->fechaEmision))
            ->setFecResumen(new DateTime)
            ->setCorrelativo($this->nextBajaCorrelativo((int) $company->id))
            ->setCompany($this->buildCompany($company, $sucursal))
            ->setDetails($details);

        try {
            $see = $this->see($company);
            $result = $this->sendAsyncDocument($see, $summary);
        } catch (Throwable $e) {
            return $this->networkError($e);
        }

        if (! $result['success']) {
            foreach ($invoices as $invoice) {
                $invoice->errorCode = $result['error']['code'] ?? null;
                $invoice->errorMessage = $result['error']['message'] ?? 'Error desconocido';
                $invoice->save();
            }

            return $result;
        }

        $bajaCdrPath = $this->bajaCdrPath((string) $result['documentName']);
        Storage::disk(self::XML_DISK)->put($bajaCdrPath, $result['cdrZip']);

        foreach ($invoices as $invoice) {
            $invoice->estado = 'ANULADO';
            $invoice->baja_motivo = $motivo;
            $invoice->baja_ticket = $result['ticket'];
            $invoice->baja_cdr_path = $bajaCdrPath;
            $invoice->errorCode = null;
            $invoice->errorMessage = null;
            $invoice->save();
        }

        return ['success' => true, 'ticket' => $result['ticket'], 'count' => $invoices->count()];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function validateVoidable(Invoice $invoice, string $expectedTipoDoc): ?array
    {
        if ($invoice->estado === 'ANULADO') {
            return ['success' => false, 'error' => ['code' => 'ANULADO', 'message' => 'El comprobante ya está anulado.']];
        }

        if ($invoice->tipoDoc !== $expectedTipoDoc) {
            return ['success' => false, 'error' => ['code' => 'TIPO', 'message' => 'Tipo de comprobante no anulable mediante comunicación de baja individual.']];
        }

        if ($invoice->cdr_code !== '0') {
            return ['success' => false, 'error' => ['code' => 'CDR', 'message' => 'Solo se pueden anular comprobantes aceptados por SUNAT.']];
        }

        if (! $this->withinVoidWindow($invoice->fechaEmision)) {
            return ['success' => false, 'error' => ['code' => 'PLAZO', 'message' => 'El plazo de anulación es de 7 días calendario desde la emisión.']];
        }

        return null;
    }

    private function withinVoidWindow(string $fechaEmision): bool
    {
        return Carbon::parse($fechaEmision, 'America/Lima')->startOfDay()
            ->diffInDays(Carbon::now('America/Lima')->startOfDay()) <= 7;
    }

    /**
     * @return array<string, mixed>
     */
    private function sendAsyncDocument(See $see, Voided|Summary $document): array
    {
        $sendResult = $see->send($document);

        if (! $sendResult || ! $sendResult->isSuccess()) {
            $error = $sendResult?->getError();

            return ['success' => false, 'error' => ['code' => $error?->getCode() ?? 'ENVIO', 'message' => $error?->getMessage() ?? 'Error al enviar la comunicación a SUNAT.']];
        }

        $ticket = $sendResult instanceof SummaryResult ? $sendResult->getTicket() : null;
        $statusResult = $see->getStatus($ticket);

        if (! $statusResult->isSuccess()) {
            $error = $statusResult->getError();

            return [
                'success' => false,
                'ticket' => $ticket,
                'error' => ['code' => $error?->getCode() ?? 'ESTADO', 'message' => $error?->getMessage() ?? 'No se pudo consultar el estado en SUNAT.'],
            ];
        }

        $cdr = $statusResult->getCdrResponse();

        return [
            'success' => true,
            'ticket' => $ticket,
            'documentName' => $document->getName(),
            'cdr' => ['code' => $cdr !== null ? (string) $cdr->getCode() : null, 'description' => $cdr?->getDescription(), 'notes' => $cdr?->getNotes() ?? []],
            'cdrZip' => $statusResult->getCdrZip(),
        ];
    }

    private function buildSummaryDetail(Invoice $invoice): SummaryDetail
    {
        return (new SummaryDetail)
            ->setTipoDoc($invoice->tipoDoc)
            ->setSerieNro($invoice->serie.'-'.$invoice->correlativo)
            ->setEstado('3')
            ->setClienteTipo($invoice->client->type_code)
            ->setClienteNro($invoice->client->code)
            ->setTotal((float) $invoice->mtoImpVenta)
            ->setMtoOperGravadas((float) $invoice->mtoOperGravadas)
            ->setMtoIGV((float) $invoice->mtoIGV);
    }

    private function nextBajaCorrelativo(int $companyId): string
    {
        $count = Invoice::query()
            ->where('company_id', $companyId)
            ->whereNotNull('baja_ticket')
            ->whereDate('updated_at', Carbon::now('America/Lima')->toDateString())
            ->count();

        return str_pad((string) ($count + 1), 5, '0', STR_PAD_LEFT);
    }

    /**
     * @return array<string, mixed>
     */
    private function applySendResult(Invoice|Note $document, ?BaseResult $result): array
    {
        if (! $result instanceof BillResult || ! $result->isSuccess()) {
            $error = $result?->getError();
            $document->errorCode = $error?->getCode() ?? 'DESCONOCIDO';
            $document->errorMessage = $error?->getMessage() ?? 'SUNAT rechazó el envío.';
            $document->estado = 'Rechazado';
            $document->save();

            return ['success' => false, 'error' => ['code' => $document->errorCode, 'message' => $document->errorMessage]];
        }

        $cdr = $result->getCdrResponse();
        $document->cdr_code = $cdr !== null ? (string) $cdr->getCode() : null;
        $document->cdr_description = $cdr?->getDescription();
        $document->cdr_note = $cdr?->getNotes() ? implode("\n", $cdr->getNotes()) : null;
        $document->estado = $document->cdr_code === '0' ? 'Aceptado' : 'Observado';

        if ($result->getCdrZip()) {
            $document->cdr_path = $this->cdrPath($document);
            Storage::disk(self::XML_DISK)->put($document->cdr_path, $result->getCdrZip());
        }

        $document->errorCode = null;
        $document->errorMessage = null;
        $document->save();

        return [
            'success' => true,
            'cdr' => ['code' => $document->cdr_code, 'description' => $document->cdr_description, 'notes' => $cdr?->getNotes() ?? []],
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function ensureCredentials(Company $company, bool $forGre = false): ?array
    {
        if (! $company->ruc || ! $company->sol_user || ! $company->sol_pass) {
            return ['success' => false, 'error' => ['code' => 'CONFIG', 'message' => 'Configure las credenciales SOL (RUC, usuario y clave) de la empresa en Configuración > Empresa.']];
        }

        if (! $company->cert_path || ! Storage::disk('public')->exists($company->cert_path)) {
            return ['success' => false, 'error' => ['code' => 'CONFIG', 'message' => 'Configure el certificado digital de la empresa en Configuración > Empresa antes de enviar comprobantes a SUNAT.']];
        }

        if ($forGre && $company->production && (! $company->client_id || ! $company->client_secret)) {
            return ['success' => false, 'error' => ['code' => 'CONFIG', 'message' => 'Configure las credenciales de API (client_id / client_secret) para el envío de guías de remisión en producción.']];
        }

        return null;
    }

    private function see(Company $company): See
    {
        $see = new See;
        $see->setCertificate((string) Storage::disk('public')->get($company->cert_path));
        $see->setService($company->production ? SunatEndpoints::FE_PRODUCCION : SunatEndpoints::FE_BETA);
        $see->setClaveSOL($company->ruc, $company->sol_user, $company->sol_pass);

        return $see;
    }

    private function api(Company $company): Api
    {
        $endpoints = $company->production ? self::GRE_PROD_ENDPOINTS : self::GRE_BETA_ENDPOINTS;

        $api = new Api($endpoints);
        $api->setBuilderOptions([
            'strict_variables' => true,
            'optimization' => 0,
            'debug' => true,
            'cache' => false,
        ])->setApiCredentials(
            $company->production ? (string) $company->client_id : self::GRE_BETA_CLIENT_ID,
            $company->production ? (string) $company->client_secret : self::GRE_BETA_CLIENT_SECRET,
        )->setClaveSOL(
            $company->ruc,
            $company->production ? $company->sol_user : self::GRE_BETA_SOL_USER,
            $company->production ? $company->sol_pass : self::GRE_BETA_SOL_PASS,
        )->setCertificate(
            (string) Storage::disk('public')->get($company->cert_path),
        );

        return $api;
    }

    private function buildInvoiceDoc(Invoice $invoice): GreenterInvoice
    {
        $document = (new GreenterInvoice)
            ->setUblVersion('2.1')
            ->setTipoOperacion($invoice->tipoOperacion)
            ->setTipoDoc($invoice->tipoDoc)
            ->setSerie($invoice->serie)
            ->setCorrelativo($invoice->correlativo)
            ->setFechaEmision($this->toDateTime($invoice->fechaEmision))
            ->setFormaPago($invoice->formaPago_tipo === 'Contado' ? new FormaPagoContado : new FormaPagoCredito((float) $invoice->mtoImpVenta, $invoice->tipoMoneda))
            ->setTipoMoneda($invoice->tipoMoneda)
            ->setMtoOperGravadas((float) $invoice->mtoOperGravadas)
            ->setMtoIGV((float) $invoice->mtoIGV)
            ->setTotalImpuestos((float) $invoice->totalImpuestos)
            ->setValorVenta((float) $invoice->valorVenta)
            ->setSubTotal((float) $invoice->subTotal)
            ->setMtoImpVenta((float) $invoice->mtoImpVenta)
            ->setObservacion($this->escapeXml($invoice->observacion))
            ->setCompany($this->buildCompany($invoice->company, $invoice->sucursal))
            ->setClient($this->buildClient($invoice->client))
            ->setDetails($this->buildSaleDetails($invoice->details))
            ->setLegends($this->buildLegends($invoice->legends));

        if ($invoice->formaPago_tipo === 'Credito' && $invoice->fecha_vencimiento) {
            $document->setCuotas([
                (new Cuota)
                    ->setMoneda($invoice->tipoMoneda)
                    ->setMonto((float) $invoice->mtoImpVenta)
                    ->setFechaPago($invoice->fecha_vencimiento),
            ]);
        }

        if ($invoice->tipoOperacion === '1001') {
            $document->setDetraccion(
                (new Detraction)
                    ->setCodBienDetraccion($invoice->codBienDetraccion)
                    ->setCodMedioPago($invoice->codMedioPago ?? '001')
                    ->setCtaBanco($invoice->ctaBanco ?? $invoice->company->ctaBanco)
                    ->setPercent((float) $invoice->setPercent)
                    ->setMount((float) $invoice->setMount),
            );
        }

        return $document;
    }

    private function buildNoteDoc(Note $note): GreenterNote
    {
        return (new GreenterNote)
            ->setUblVersion($note->ublVersion ?: '2.1')
            ->setTipoDoc($note->tipoDoc)
            ->setSerie($note->serie)
            ->setCorrelativo($note->correlativo)
            ->setFechaEmision($this->toDateTime($note->fechaEmision))
            ->setTipDocAfectado($note->tipoDocAfectado)
            ->setNumDocfectado($note->numDocfectado)
            ->setCodMotivo($note->codMotivo)
            ->setDesMotivo($this->escapeXml($note->desMotivo))
            ->setTipoMoneda($note->tipoMoneda)
            ->setCompany($this->buildCompany($note->company, $note->sucursal))
            ->setClient($this->buildClient($note->client))
            ->setMtoOperGravadas((float) $note->mtoOperGravadas)
            ->setTotalImpuestos((float) $note->mtoIGV)
            ->setMtoIGV((float) $note->mtoIGV)
            ->setMtoImpVenta((float) $note->mtoImpVenta)
            ->setDetails($this->buildSaleDetails($note->details))
            ->setLegends($this->buildLegends($note->legends));
    }

    private function buildDespatchDoc(Despatche $despatche): GreenterDespatch
    {
        $destinatario = (new GreenterClient)
            ->setTipoDoc($despatche->destinatario->type_code)
            ->setNumDoc($despatche->destinatario->code)
            ->setRznSocial($this->escapeXml($despatche->destinatario->name));

        $document = (new GreenterDespatch)
            ->setVersion('2022')
            ->setTipoDoc($despatche->tipoDoc)
            ->setSerie($despatche->serie)
            ->setCorrelativo($despatche->correlativo)
            ->setFechaEmision($this->toDateTime($despatche->fechaEmision))
            ->setCompany($this->buildGreCompany($despatche->company))
            ->setDestinatario($destinatario)
            ->setEnvio($this->buildShipment($despatche))
            ->setDetails($this->buildDespatchDetails($despatche->details));

        $addDocs = $this->buildAdditionalDocs($despatche);
        if ($addDocs !== []) {
            $document->setAddDocs($addDocs);
        }

        return $document;
    }

    /**
     * El remitente de una Guía de Remisión Transportista es la propia
     * empresa emisora (la transportista), por eso Shipment no expone un
     * cliente "remitente" separado — solo el indicador de quién paga el
     * flete, ya cubierto por setIndicadores().
     */
    private function buildShipment(Despatche $despatche): Shipment
    {
        $transportista = (new Transportist)
            ->setTipoDoc('6')
            ->setNumDoc($despatche->company->ruc)
            ->setRznSocial($this->escapeXml($despatche->company->razonSocial))
            ->setNroMtc($despatche->company->nroMtc ?? '1553682CNG');

        return (new Shipment)
            ->setCodTraslado($despatche->codTraslado)
            ->setModTraslado($despatche->modTraslado)
            ->setFecTraslado(new DateTime($despatche->fecTraslado ?? $despatche->fechaEmision))
            ->setPesoTotal((float) ($despatche->pesoTotal ?? 0))
            ->setUndPesoTotal($despatche->undPesoTotal ?? 'KGM')
            ->setTransportista($transportista)
            ->setVehiculo($this->buildVehicle($despatche))
            ->setChoferes($this->buildDrivers($despatche))
            ->setIndicadores(['SUNAT_Envio_IndicadorPagadorFlete_Remitente'])
            ->setLlegada(new Direction($despatche->llegada_ubigueo, $despatche->llegada_direccion))
            ->setPartida(new Direction($despatche->partida_ubigueo, $despatche->partida_direccion));
    }

    private function buildVehicle(Despatche $despatche): Vehicle
    {
        return (new Vehicle)->setPlaca($despatche->vehiculo_placa);
    }

    /**
     * @return Driver[]
     */
    private function buildDrivers(Despatche $despatche): array
    {
        if (! $despatche->chofer_nroDoc) {
            return [];
        }

        return [
            (new Driver)
                ->setTipo('Principal')
                ->setTipoDoc($despatche->chofer_tipoDoc)
                ->setNroDoc($despatche->chofer_nroDoc)
                ->setLicencia($despatche->chofer_licencia)
                ->setNombres($this->escapeXml($despatche->chofer_nombres))
                ->setApellidos($this->escapeXml($despatche->chofer_apellidos)),
        ];
    }

    /**
     * @return AdditionalDoc[]
     */
    private function buildAdditionalDocs(Despatche $despatche): array
    {
        $docs = [];
        foreach ($despatche->docsTraslado ?? [] as $doc) {
            if (! is_array($doc) || empty($doc['nro'])) {
                continue;
            }

            $docs[] = (new AdditionalDoc)
                ->setTipo((string) ($doc['tipo'] ?? '01'))
                ->setTipoDesc((string) ($doc['tipoDesc'] ?? 'Factura'))
                ->setNro((string) $doc['nro'])
                ->setEmisor((string) ($doc['emisor'] ?? $despatche->company->ruc));
        }

        return $docs;
    }

    private function buildGreCompany(Company $company): GreenterCompany
    {
        return (new GreenterCompany)
            ->setRuc($company->ruc)
            ->setRazonSocial($this->escapeXml($company->razonSocial));
    }

    private function buildCompany(Company $company, ?Sucursal $sucursal): GreenterCompany
    {
        $address = (new Address)
            ->setUbigueo($sucursal !== null ? $sucursal->ubigeo : $company->ubigeo)
            ->setCodigoPais('PE')
            ->setDepartamento($sucursal !== null ? $sucursal->departamento : 'LIMA')
            ->setProvincia($sucursal !== null ? $sucursal->provincia : 'LIMA')
            ->setDistrito($sucursal !== null ? $sucursal->distrito : 'LIMA')
            ->setDireccion($sucursal !== null ? $sucursal->address : $company->address)
            ->setUrbanizacion($sucursal !== null ? $sucursal->urbanizacion : 'LIMA')
            ->setCodLocal($sucursal !== null ? $sucursal->codeSunat : '0000');

        return (new GreenterCompany)
            ->setRuc($company->ruc)
            ->setRazonSocial($this->escapeXml($company->razonSocial))
            ->setNombreComercial($this->escapeXml($company->nombreComercial))
            ->setAddress($address);
    }

    private function buildClient(Customer $customer): GreenterClient
    {
        $address = (new Address)
            ->setUbigueo($customer->ubigeo)
            ->setCodigoPais('PE')
            ->setDireccion($customer->address);

        return (new GreenterClient)
            ->setTipoDoc($customer->type_code)
            ->setNumDoc($customer->code)
            ->setRznSocial($this->escapeXml($customer->name))
            ->setAddress($address);
    }

    /**
     * @param  iterable<int, InvoiceDetail|NoteDetail>  $details
     * @return SaleDetail[]
     */
    private function buildSaleDetails(iterable $details): array
    {
        $items = [];
        foreach ($details as $detail) {
            $items[] = (new SaleDetail)
                ->setTipAfeIgv($detail->tipAfeIgv)
                ->setCodProducto($detail->codProducto)
                ->setUnidad($detail->unidad)
                ->setDescripcion($this->escapeXml($detail->descripcion))
                ->setCantidad((float) $detail->cantidad)
                ->setMtoValorUnitario((float) $detail->mtoValorUnitario)
                ->setMtoValorVenta((float) $detail->mtoValorVenta)
                ->setMtoBaseIgv((float) $detail->mtoBaseIgv)
                ->setPorcentajeIgv((float) $detail->porcentajeIgv)
                ->setIgv((float) $detail->igv)
                ->setTotalImpuestos((float) $detail->totalImpuestos)
                ->setMtoPrecioUnitario((float) $detail->mtoPrecioUnitario);
        }

        return $items;
    }

    /**
     * @param  iterable<int, DespatcheDetail>  $details
     * @return DespatchDetail[]
     */
    private function buildDespatchDetails(iterable $details): array
    {
        $items = [];
        foreach ($details as $detail) {
            $items[] = (new DespatchDetail)
                ->setCantidad((float) $detail->cantidad)
                ->setUnidad($detail->unidad)
                ->setDescripcion($this->escapeXml($detail->descripcion))
                ->setCodigo($detail->codProducto);
        }

        return $items;
    }

    /**
     * @param  array<int, mixed>|null  $legends
     * @return Legend[]
     */
    private function buildLegends(?array $legends): array
    {
        $items = [];
        foreach ($legends ?? [] as $legend) {
            if (! is_array($legend) || ! isset($legend['code'], $legend['value'])) {
                continue;
            }

            $items[] = (new Legend)
                ->setCode((string) $legend['code'])
                ->setValue((string) $legend['value']);
        }

        return $items;
    }

    private function toDateTime(DateTimeInterface|string $value): DateTimeInterface
    {
        return $value instanceof DateTimeInterface ? $value : new DateTime($value);
    }

    private function escapeXml(?string $value): ?string
    {
        return $value === null ? null : htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function xmlHash(string $xml): ?string
    {
        $document = new DOMDocument;
        if (! @$document->loadXML($xml)) {
            return null;
        }

        $xpath = new DOMXPath($document);
        $xpath->registerNamespace('ext', 'urn:oasis:names:specification:ubl:schema:xsd:CommonExtensionComponents-2');
        $xpath->registerNamespace('ds', 'http://www.w3.org/2000/09/xmldsig#');

        $nodes = $xpath->query('//ext:UBLExtensions/ext:UBLExtension/ext:ExtensionContent/ds:Signature/ds:SignedInfo/ds:Reference/ds:DigestValue');

        return $nodes && $nodes->length > 0 ? $nodes->item(0)->nodeValue : null;
    }

    private function xmlPath(Invoice|Note|Despatche $document): string
    {
        return sprintf('xml/%s-%s-%s-%s.xml', $document->company->ruc, $document->tipoDoc, $document->serie, $document->correlativo);
    }

    private function cdrPath(Invoice|Note|Despatche $document): string
    {
        return sprintf('cdr/R-%s-%s-%s-%s.zip', $document->company->ruc, $document->tipoDoc, $document->serie, $document->correlativo);
    }

    private function bajaCdrPath(string $documentName): string
    {
        return sprintf('cdr/baja/R-%s.zip', $documentName);
    }

    /**
     * @return array<string, mixed>
     */
    private function xmlError(): array
    {
        return ['success' => false, 'error' => ['code' => 'XML', 'message' => 'No se pudo generar el XML firmado. Verifique el certificado digital configurado.']];
    }

    /**
     * @return array<string, mixed>
     */
    private function networkError(Throwable $e): array
    {
        return ['success' => false, 'error' => ['code' => 'RED', 'message' => 'No se pudo conectar con SUNAT: '.$e->getMessage()]];
    }

    /**
     * @return array<string, mixed>
     */
    private function signingError(Throwable $e): array
    {
        return ['success' => false, 'error' => ['code' => 'FIRMA', 'message' => 'No se pudo firmar el XML. Verifique que el certificado digital configurado sea válido: '.$e->getMessage()]];
    }
}

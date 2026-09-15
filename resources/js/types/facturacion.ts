import type { Transportista, Vehiculo } from '@/types/configuration';
import type { Customer } from '@/types/package';
import type { Paquete } from '@/types/package';

export type ComprobanteDetail = {
    id: number;
    codProducto: string;
    unidad: string;
    descripcion: string;
    cantidad: string;
    mtoValorUnitario: string;
    mtoValorVenta: string;
    mtoBaseIgv: string;
    porcentajeIgv: string;
    igv: string;
    totalImpuestos: string;
    mtoPrecioUnitario: string;
};

export type Ticket = {
    id: number;
    encomienda_id: number;
    tipoDoc: string;
    tipoOperacion: string;
    serie: string;
    correlativo: string;
    fechaEmision: string;
    formaPago_moneda: string;
    formaPago_tipo: string;
    fecha_vencimiento: string | null;
    tipoMoneda: string;
    client_id: number;
    mtoOperGravadas: string;
    mtoIGV: string;
    totalImpuestos: string;
    valorVenta: string;
    subTotal: string;
    mtoImpVenta: string;
    client?: Customer;
    details?: ComprobanteDetail[];
};

export type InvoiceLegend = { code: string; value: string };

export type SunatEstado = {
    cdr_code: string | null;
    cdr_description: string | null;
    cdr_note: string | null;
    errorCode: string | null;
    errorMessage: string | null;
    xml_path: string | null;
    cdr_path: string | null;
};

export type Invoice = {
    id: number;
    encomienda_id: number | null;
    sucursal_id: number | null;
    client_id: number;
    tipoDoc: string;
    tipoOperacion: string;
    serie: string;
    correlativo: string;
    fechaEmision: string;
    formaPago_moneda: string;
    formaPago_tipo: string;
    tipoMoneda: string;
    mtoOperGravadas: string;
    mtoIGV: string;
    totalImpuestos: string;
    valorVenta: string;
    subTotal: string;
    mtoImpVenta: string;
    monto_letras: string;
    codBienDetraccion: string | null;
    setPercent: string | null;
    setMount: string | null;
    observacion: string | null;
    legends: InvoiceLegend[] | null;
    estado: string | null;
    xml_path: string | null;
    cdr_path: string | null;
    cdr_code: string | null;
    cdr_description: string | null;
    cdr_note: string | null;
    errorCode: string | null;
    errorMessage: string | null;
    baja_ticket: string | null;
    baja_motivo: string | null;
    client?: Customer;
    details?: ComprobanteDetail[];
};

export type Note = {
    id: number;
    company_id: number | null;
    customer_id: number | null;
    sucursal_id: number | null;
    tipoDoc: string;
    serie: string;
    correlativo: string;
    fechaEmision: string;
    tipoDocAfectado: string;
    numDocfectado: string;
    codMotivo: string;
    desMotivo: string;
    tipoMoneda: string;
    mtoOperGravadas: string;
    mtoIGV: string;
    totalImpuestos: string;
    mtoImpVenta: string;
    monto_letras: string;
    estado: string | null;
    xml_path: string | null;
    cdr_path: string | null;
    cdr_code: string | null;
    cdr_description: string | null;
    cdr_note: string | null;
    errorCode: string | null;
    errorMessage: string | null;
    client?: Customer;
    details?: ComprobanteDetail[];
};

export type Despatche = {
    id: number;
    encomienda_id: number;
    tipoDoc: string;
    serie: string;
    correlativo: string;
    fechaEmision: string;
    codTraslado: string;
    modTraslado: string;
    pesoTotal: string | null;
    undPesoTotal: string | null;
    llegada_ubigueo: string | null;
    llegada_direccion: string | null;
    partida_ubigueo: string | null;
    partida_direccion: string | null;
    chofer_nombres: string | null;
    chofer_apellidos: string | null;
    chofer_nroDoc: string | null;
    chofer_licencia: string | null;
    vehiculo_placa: string | null;
    monto_letras: string;
    mtoIGV: string | null;
    valorVenta: string | null;
    mtoImpVenta: string | null;
    estado: string | null;
    ticket: string | null;
    xml_path: string | null;
    cdr_path: string | null;
    cdr_code: string | null;
    cdr_description: string | null;
    cdr_note: string | null;
    errorCode: string | null;
    errorMessage: string | null;
    remitente?: Customer;
    destinatario?: Customer;
    details?: ComprobanteDetail[];
};

export type SunatMotivo = {
    codigo: string;
    descripcion: string;
};

export type SunatTipoDocumento = {
    codigo: string;
    sigla: string;
};

export type FacturacionSucursal = {
    id: number;
    name: string;
    serieFactura?: string;
    serieBoleta?: string;
    serieNotaCreditoFactura?: string;
    serieNotaCreditoBoleta?: string;
    serieGuiaRemision?: string;
};

export type EncomiendaForDespatche = {
    id: number;
    code: string;
    docsTraslado: unknown[] | null;
    llegada_direccion: string | null;
    llegada_ubigeo: string | null;
    partida_direccion: string | null;
    partida_ubigeo: string | null;
    remitente: Customer;
    destinatario: Customer;
    transportista: Transportista | null;
    vehiculo: Vehiculo | null;
    paquetes: Paquete[];
    sucursal_remitente: {
        id: number;
        ubigeo: string | null;
        address: string;
    } | null;
    sucursal_destinatario: {
        id: number;
        ubigeo: string | null;
        address: string;
    } | null;
};

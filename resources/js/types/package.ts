import type { Sucursal, Transportista, Vehiculo } from '@/types/configuration';
import type { Despatche, Invoice, Ticket } from '@/types/facturacion';

export type Customer = {
    id: number;
    type_code: string;
    code: string;
    name: string;
    phone: string | null;
    email: string | null;
    address: string | null;
    ubigeo: string | null;
    isActive: boolean;
};

export type DocTraslado = {
    tipoDoc: string;
    documento: string;
    ruc: string;
};

export type Paquete = {
    id: number;
    encomienda_id: number;
    cantidad: string;
    und_medida: string;
    description: string;
    peso: string;
    amount: string;
    sub_total: string;
};

export type Encomienda = {
    id: number;
    code: string;
    user_id: number;
    transportista_id: number | null;
    vehiculo_id: number | null;
    customer_id: number;
    sucursal_id: number;
    customer_dest_id: number;
    sucursal_dest_id: number;
    partida_direccion: string | null;
    partida_ubigeo: string | null;
    llegada_direccion: string | null;
    llegada_ubigeo: string | null;
    customer_fact_id: number;
    cantidad: string;
    monto: string;
    monto_descuento: string | null;
    motivo_descuento: string | null;
    doc_ticket: number | null;
    doc_guia: number | null;
    doc_factura: number | null;
    fecha_creacion: string | null;
    fecha_envio: string | null;
    fecha_recepcion: string | null;
    fecha_entrega: string | null;
    fecha_retorno: string | null;
    estado_pago: string;
    tipo_pago: string;
    metodo_pago: string | null;
    tipo_comprobante: string;
    estado_credito: string | null;
    docsTraslado: DocTraslado[] | null;
    glosa: string | null;
    observation: string | null;
    estado_encomienda: string;
    pin: number;
    isTransbordo: boolean;
    isHome: boolean;
    isReturn: boolean;
    isActive: boolean;
    remitente?: Customer;
    destinatario?: Customer;
    facturacion?: Customer;
    sucursal_remitente?: Sucursal;
    sucursal_destinatario?: Sucursal;
    paquetes?: Paquete[];
    ticket?: Ticket;
    invoice?: Invoice;
    despatche?: Despatche;
    transportista?: Transportista;
    vehiculo?: Vehiculo;
};

export type Manifiesto = {
    id: number;
    sucursal_id: number;
    sucursal_destino_id: number;
    ids: number[];
    created_at: string | null;
    sucursal?: Sucursal;
    destino?: Sucursal;
    encomiendas?: Encomienda[];
};

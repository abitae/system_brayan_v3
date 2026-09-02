export type Sucursal = {
    id: number;
    code: string;
    codeSunat: string;
    igv: string;
    serieFactura: string;
    serieBoleta: string;
    serieGuiaRemision: string;
    serieNotaCreditoFactura: string;
    serieNotaCreditoBoleta: string;
    serieNotaDebitoFactura: string;
    serieNotaDebitoBoleta: string;
    color: string | null;
    name: string;
    departamento: string | null;
    provincia: string | null;
    distrito: string | null;
    urbanizacion: string | null;
    address: string;
    phone: string | null;
    email: string | null;
    ubigeo: string | null;
    isActive: boolean;
};

export type Vehiculo = {
    id: number;
    placa: string;
    marca: string;
    modelo: string;
    tipo: string;
    color: string | null;
    largo: string | null;
    ancho: string | null;
    alto: string | null;
    pesoBruto: string | null;
    pesoNeto: string | null;
    images: string[] | null;
    mtc: string | null;
    nroCirculacion: string | null;
    codEmisor: string | null;
    nroAutorizacion: string | null;
    isActive: boolean;
};

export type Transportista = {
    id: number;
    type_code: string;
    dni: string;
    licencia: string;
    name: string;
    tipo: string;
    isActive: boolean;
};

export type SucursalConfiguration = {
    id: number;
    sucursal_id: number;
    sucursal_destino_id: number;
    vehiculo_id: number;
    transportista_id: number;
    date_config: string;
    isActive: boolean;
    sucursal?: Sucursal;
    destino?: Sucursal;
    vehiculo?: Vehiculo;
    transportista?: Transportista;
};

export type Role = {
    id: number;
    name: string;
    permissions?: { id: number; name: string }[];
};

export type Permission = {
    id: number;
    name: string;
};

export type ConfigurationUser = {
    id: number;
    name: string;
    email: string;
    is_active: boolean;
    sucursal_id: number | null;
    sucursal?: Sucursal;
    roles?: { id: number; name: string }[];
};

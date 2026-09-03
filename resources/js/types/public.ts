export type SucursalPublica = {
    id: number;
    name: string;
    address: string | null;
    departamento: string | null;
    provincia: string | null;
    distrito: string | null;
    phone: string | null;
    email: string | null;
};

export type ServicioResumen = {
    slug: string;
    title: string;
    summary: string;
};

export type Servicio = {
    title: string;
    summary: string;
    description: string;
    bullets: string[];
};

export type TrackingResult = {
    code: string;
    estado_encomienda: string;
    name_origen: string;
    lugar_origen: string;
    name_destino: string;
    lugar_destino: string;
    direccion_envio: string | null;
    isHome: boolean;
    fecha_creacion: string | null;
    fecha_envio: string | null;
    fecha_recepcion: string | null;
    fecha_entrega: string | null;
    fecha_retorno: string | null;
};

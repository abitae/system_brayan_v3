export type Message = {
    id: number;
    name: string;
    email: string;
    phone: string;
    select: string;
    message: string;
    isActive: boolean;
    created_at: string | null;
};

export type Reclamacion = {
    id: number;
    reclamo_nombre: string;
    reclamo_documento: string;
    reclamo_telefono: string;
    reclamo_email: string;
    reclamo_direccion: string;
    reclamo_tipo: string;
    reclamo_producto: string;
    reclamo_monto: string;
    reclamo_descripcion: string;
    reclamo_politicas: string;
    isActive: boolean;
    created_at: string | null;
};

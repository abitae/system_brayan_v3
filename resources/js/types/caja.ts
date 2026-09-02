export type EntryCaja = {
    id: number;
    caja_id: number;
    monto_entry: string;
    description: string;
    metodo_pago: string;
    tipo_entry: string | null;
    created_at: string | null;
};

export type ExitCaja = {
    id: number;
    caja_id: number;
    monto_exit: string;
    description: string;
    metodo_pago: string | null;
    tipo_exit: string | null;
    created_at: string | null;
};

export type Caja = {
    id: number;
    user_id: number;
    monto_apertura: string;
    monto_cierre: string;
    isActive: boolean;
    created_at: string | null;
    updated_at: string | null;
    entries?: EntryCaja[];
    exits?: ExitCaja[];
};

export type CajaStats = {
    apertura: number;
    ingresos_total: number;
    egresos_total: number;
    saldo_efectivo: number;
    ingresos_efectivo: number;
    ingresos_otros: number;
    egresos_efectivo: number;
    egresos_otros: number;
    movimientos: number;
};

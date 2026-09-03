import { Head, router } from '@inertiajs/react';
import { CircleDollarSign, FileSpreadsheet, Filter } from 'lucide-react';
import { FormEvent, useState } from 'react';
import { toast } from 'sonner';
import CustomerController from '@/actions/App/Http/Controllers/Package/CustomerController';
import EncomiendaCobroController from '@/actions/App/Http/Controllers/Package/EncomiendaCobroController';
import Heading from '@/components/heading';
import { IconActionButton } from '@/components/icon-action-button';
import InputError from '@/components/input-error';
import Pagination from '@/components/pagination';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { cobrar } from '@/routes/encomiendas';
import { exportMethod as exportCobrar } from '@/routes/encomiendas/cobrar';
import type { Sucursal } from '@/types/configuration';
import type { Customer, Encomienda } from '@/types/package';
import type { Paginated } from '@/types/pagination';

type Filters = {
    search: string;
    fecha_ini: string;
    fecha_fin: string;
    sucursal_id: string;
    estado_encomienda: string;
    estado_credito: string;
    metodo_pago: string;
};

type Props = {
    encomiendas: Paginated<Encomienda>;
    sucursales: Sucursal[];
    isGlobalAdmin: boolean;
    metodosPago: string[];
    filters: Filters;
};

const ESTADOS_ENCOMIENDA = ['REGISTRADO', 'ENVIADO', 'RECIBIDO', 'ENTREGADO'];
const ESTADOS_CREDITO = ['Pendiente', 'Cancelado'];

function money(value: string | number) {
    return `S/ ${Number(value).toFixed(2)}`;
}

export default function EncomiendasCobrar({
    encomiendas,
    sucursales,
    isGlobalAdmin,
    metodosPago,
    filters,
}: Props) {
    const [form, setForm] = useState<Filters>(filters);
    const [target, setTarget] = useState<Encomienda | null>(null);

    function submitFilters(e: FormEvent) {
        e.preventDefault();
        router.get(cobrar.url(), form, { preserveState: true, replace: true });
    }

    return (
        <>
            <Head title="Cuentas por cobrar" />

            <div className="space-y-6 p-4">
                <Heading
                    title="Cuentas por cobrar"
                    description="Cobro de encomiendas registradas a crédito, independientemente de su estado de entrega."
                />

                <form
                    onSubmit={submitFilters}
                    className="grid grid-cols-2 gap-2 md:grid-cols-4 lg:grid-cols-7"
                >
                    <Input
                        placeholder="Buscar"
                        value={form.search}
                        onChange={(e) =>
                            setForm((f) => ({ ...f, search: e.target.value }))
                        }
                    />
                    <Input
                        type="date"
                        value={form.fecha_ini}
                        onChange={(e) =>
                            setForm((f) => ({
                                ...f,
                                fecha_ini: e.target.value,
                            }))
                        }
                    />
                    <Input
                        type="date"
                        value={form.fecha_fin}
                        onChange={(e) =>
                            setForm((f) => ({
                                ...f,
                                fecha_fin: e.target.value,
                            }))
                        }
                    />
                    {isGlobalAdmin && (
                        <Select
                            value={form.sucursal_id || 'TODAS'}
                            onValueChange={(v) =>
                                setForm((f) => ({
                                    ...f,
                                    sucursal_id: v === 'TODAS' ? '' : v,
                                }))
                            }
                        >
                            <SelectTrigger>
                                <SelectValue placeholder="Sucursal" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="TODAS">
                                    Todas las sucursales
                                </SelectItem>
                                {sucursales.map((s) => (
                                    <SelectItem key={s.id} value={String(s.id)}>
                                        {s.name}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    )}
                    <Select
                        value={form.estado_encomienda || 'TODOS'}
                        onValueChange={(v) =>
                            setForm((f) => ({
                                ...f,
                                estado_encomienda: v === 'TODOS' ? '' : v,
                            }))
                        }
                    >
                        <SelectTrigger>
                            <SelectValue placeholder="Estado" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="TODOS">
                                Todos los estados
                            </SelectItem>
                            {ESTADOS_ENCOMIENDA.map((e) => (
                                <SelectItem key={e} value={e}>
                                    {e}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                    <Select
                        value={form.estado_credito || 'TODOS'}
                        onValueChange={(v) =>
                            setForm((f) => ({
                                ...f,
                                estado_credito: v === 'TODOS' ? '' : v,
                            }))
                        }
                    >
                        <SelectTrigger>
                            <SelectValue placeholder="Crédito" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="TODOS">
                                Todos los créditos
                            </SelectItem>
                            {ESTADOS_CREDITO.map((e) => (
                                <SelectItem key={e} value={e}>
                                    {e}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                    <IconActionButton
                        icon={Filter}
                        label="Filtrar"
                        variant="outline"
                        type="submit"
                    />
                    <IconActionButton
                        asChild
                        icon={FileSpreadsheet}
                        label="Exportar a Excel"
                        variant="secondary"
                        type="button"
                    >
                        <a
                            href={exportCobrar({ query: form }).url}
                            target="_blank"
                            rel="noopener noreferrer"
                        >
                            <FileSpreadsheet className="size-4" />
                        </a>
                    </IconActionButton>
                </form>

                <div className="overflow-hidden rounded-lg border">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Código</TableHead>
                                <TableHead>Remitente</TableHead>
                                <TableHead>Destinatario</TableHead>
                                <TableHead>Estado</TableHead>
                                <TableHead>Crédito</TableHead>
                                <TableHead className="text-right">
                                    Monto
                                </TableHead>
                                <TableHead className="text-right">
                                    Acciones
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {encomiendas.data.map((e) => (
                                <TableRow key={e.id}>
                                    <TableCell className="font-medium">
                                        {e.code}
                                    </TableCell>
                                    <TableCell>{e.remitente?.name}</TableCell>
                                    <TableCell>
                                        {e.destinatario?.name}
                                    </TableCell>
                                    <TableCell>
                                        <Badge variant="secondary">
                                            {e.estado_encomienda}
                                        </Badge>
                                    </TableCell>
                                    <TableCell>
                                        <Badge
                                            variant={
                                                e.estado_credito === 'Cancelado'
                                                    ? 'default'
                                                    : 'destructive'
                                            }
                                        >
                                            {e.estado_credito}
                                        </Badge>
                                    </TableCell>
                                    <TableCell className="text-right">
                                        {money(e.monto)}
                                    </TableCell>
                                    <TableCell className="text-right">
                                        {e.estado_credito === 'Pendiente' && (
                                            <IconActionButton
                                                icon={CircleDollarSign}
                                                label="Cobrar"
                                                variant="outline"
                                                onClick={() => setTarget(e)}
                                            />
                                        )}
                                    </TableCell>
                                </TableRow>
                            ))}
                            {encomiendas.data.length === 0 && (
                                <TableRow>
                                    <TableCell
                                        colSpan={7}
                                        className="text-muted-foreground text-center"
                                    >
                                        No hay cuentas por cobrar con los
                                        filtros seleccionados.
                                    </TableCell>
                                </TableRow>
                            )}
                        </TableBody>
                    </Table>
                </div>

                <Pagination paginator={encomiendas} />
            </div>

            {target && (
                <CobrarDialog
                    encomienda={target}
                    metodosPago={metodosPago}
                    onClose={() => setTarget(null)}
                />
            )}
        </>
    );
}

function CobrarDialog({
    encomienda,
    metodosPago,
    onClose,
}: {
    encomienda: Encomienda;
    metodosPago: string[];
    onClose: () => void;
}) {
    const [facturacion, setFacturacion] = useState<Customer | null>(
        encomienda.facturacion ?? encomienda.remitente ?? null,
    );
    const [facturacionTypeCode, setFacturacionTypeCode] = useState(
        encomienda.facturacion?.type_code ?? '1',
    );
    const [facturacionCode, setFacturacionCode] = useState(
        encomienda.facturacion?.code ?? '',
    );
    const [facturacionAddress, setFacturacionAddress] = useState(
        encomienda.facturacion?.address ?? '',
    );
    const [facturacionPhone, setFacturacionPhone] = useState(
        encomienda.facturacion?.phone ?? '',
    );
    const [searching, setSearching] = useState(false);

    const [tipoComprobante, setTipoComprobante] = useState(
        encomienda.tipo_comprobante,
    );
    const [metodoPago, setMetodoPago] = useState(
        encomienda.metodo_pago ?? metodosPago[0],
    );
    const [montoDescuento, setMontoDescuento] = useState('');
    const [motivoDescuento, setMotivoDescuento] = useState('');

    const [errors, setErrors] = useState<Record<string, string>>({});
    const [processing, setProcessing] = useState(false);

    async function searchFacturacion() {
        if (!facturacionCode) return;
        setSearching(true);
        try {
            const response = await fetch(
                CustomerController.search.url({
                    query: {
                        type_code: facturacionTypeCode,
                        code: facturacionCode,
                    },
                }),
                { headers: { Accept: 'application/json' } },
            );
            const json = await response.json();
            if (!json.customer) {
                toast.error('El cliente no existe. Verifique el documento.');
                setFacturacion(null);
                return;
            }
            setFacturacion(json.customer);
            setFacturacionAddress(json.customer.address ?? '');
            setFacturacionPhone(json.customer.phone ?? '');
        } finally {
            setSearching(false);
        }
    }

    function submit() {
        if (!facturacion) {
            toast.error('Busque y confirme el cliente de facturación.');
            return;
        }
        if (tipoComprobante === 'FACTURA' && facturacion.type_code !== '6') {
            toast.error('Una Factura requiere un cliente con RUC.');
            return;
        }

        setProcessing(true);
        router.post(
            EncomiendaCobroController.store.url({
                encomienda: encomienda.id,
            }),
            {
                customer_fact_id: facturacion.id,
                customer_fact_address: facturacionAddress,
                customer_fact_phone: facturacionPhone,
                tipo_comprobante: tipoComprobante,
                metodo_pago: metodoPago,
                monto_descuento: montoDescuento || null,
                motivo_descuento: motivoDescuento || null,
            },
            {
                preserveScroll: true,
                onSuccess: () => onClose(),
                onError: (e) =>
                    setErrors(e as unknown as Record<string, string>),
                onFinish: () => setProcessing(false),
            },
        );
    }

    return (
        <Dialog open onOpenChange={(open) => !open && onClose()}>
            <DialogContent className="max-w-lg">
                <DialogHeader>
                    <DialogTitle>
                        Cobrar encomienda {encomienda.code}
                    </DialogTitle>
                </DialogHeader>

                <div className="space-y-4 text-sm">
                    <Alert>
                        <AlertTitle>Monto a cobrar</AlertTitle>
                        <AlertDescription>
                            {money(encomienda.monto)}
                        </AlertDescription>
                    </Alert>

                    <div className="grid grid-cols-4 gap-2">
                        <Select
                            value={facturacionTypeCode}
                            onValueChange={setFacturacionTypeCode}
                        >
                            <SelectTrigger>
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="1">DNI</SelectItem>
                                <SelectItem value="6">RUC</SelectItem>
                                <SelectItem value="0">Otro</SelectItem>
                            </SelectContent>
                        </Select>
                        <Input
                            className="col-span-2"
                            placeholder="Documento"
                            value={facturacionCode}
                            onChange={(e) => setFacturacionCode(e.target.value)}
                        />
                        <Button
                            type="button"
                            onClick={searchFacturacion}
                            disabled={searching}
                        >
                            Buscar
                        </Button>
                    </div>
                    {facturacion && (
                        <p className="text-muted-foreground">
                            {facturacion.name} · {facturacion.code}
                        </p>
                    )}
                    <InputError message={errors.customer_fact_id} />

                    <div className="grid grid-cols-2 gap-2">
                        <div className="grid gap-2">
                            <Label>Comprobante</Label>
                            <Select
                                value={tipoComprobante}
                                onValueChange={setTipoComprobante}
                            >
                                <SelectTrigger>
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="TICKET">
                                        Ticket
                                    </SelectItem>
                                    <SelectItem value="BOLETA">
                                        Boleta
                                    </SelectItem>
                                    <SelectItem value="FACTURA">
                                        Factura
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                        <div className="grid gap-2">
                            <Label>Método de pago</Label>
                            <Select
                                value={metodoPago}
                                onValueChange={setMetodoPago}
                            >
                                <SelectTrigger>
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    {metodosPago.map((m) => (
                                        <SelectItem key={m} value={m}>
                                            {m}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>
                    </div>

                    {tipoComprobante === 'TICKET' && (
                        <div className="grid grid-cols-2 gap-2">
                            <div className="grid gap-2">
                                <Label>Descuento (opcional)</Label>
                                <Input
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    value={montoDescuento}
                                    onChange={(e) =>
                                        setMontoDescuento(e.target.value)
                                    }
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label>Motivo</Label>
                                <Input
                                    value={motivoDescuento}
                                    onChange={(e) =>
                                        setMotivoDescuento(e.target.value)
                                    }
                                />
                            </div>
                        </div>
                    )}
                    <InputError message={errors.monto_descuento} />
                    <InputError message={errors.encomienda} />
                    <InputError message={errors.caja} />
                </div>

                <DialogFooter>
                    <Button type="button" variant="outline" onClick={onClose}>
                        Cancelar
                    </Button>
                    <Button disabled={processing} onClick={submit}>
                        Confirmar cobro
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}

EncomiendasCobrar.layout = {
    breadcrumbs: [{ title: 'Cuentas por cobrar', href: cobrar() }],
};

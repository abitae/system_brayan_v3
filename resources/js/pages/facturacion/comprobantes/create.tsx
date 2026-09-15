import { Form, Head } from '@inertiajs/react';
import {
    Building2,
    CheckCircle2,
    FileCheck2,
    LockKeyhole,
    PackageCheck,
    ReceiptText,
    UserRound,
    X,
} from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';
import { toast } from 'sonner';
import InvoiceController from '@/actions/App/Http/Controllers/Facturacion/InvoiceController';
import Heading from '@/components/heading';
import { IconActionButton } from '@/components/icon-action-button';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import CustomerController from '@/actions/App/Http/Controllers/Package/CustomerController';
import { create as createEncomienda } from '@/routes/encomiendas';
import { create, index } from '@/routes/facturacion/invoices';
import type { Customer } from '@/types/package';
import type { FacturacionSucursal, SunatMotivo } from '@/types/facturacion';

const IGV_FACTOR = 0.18;
const DETRACCION_MIN = 400;
const TODAY = new Intl.DateTimeFormat('en-CA', {
    timeZone: 'America/Lima',
}).format(new Date());

function dateAfterDays(days: number) {
    const date = new Date(`${TODAY}T12:00:00`);
    date.setDate(date.getDate() + days);

    return new Intl.DateTimeFormat('en-CA', {
        timeZone: 'America/Lima',
    }).format(date);
}

type Line = {
    key: string;
    descripcion: string;
    unidad: string;
    cantidad: number;
    mtoPrecioUnitario: number;
};

type PrefillEncomienda = {
    id: number;
    code: string;
    sucursal_id: number;
    tipo_pago: string;
    client: Customer | null;
    lines: {
        descripcion: string;
        unidad: string;
        cantidad: number;
        mtoPrecioUnitario: number;
    }[];
};

type Props = {
    sucursales: FacturacionSucursal[];
    unidades: SunatMotivo[];
    prefillEncomienda: PrefillEncomienda | null;
    initialTipoDoc: '01' | '03';
    documentFlow: boolean;
    activeSucursalId: number | null;
};

function splitIgv(montoIncluyeIgv: number) {
    const base = Math.round((montoIncluyeIgv / (1 + IGV_FACTOR)) * 100) / 100;
    const igv = Math.round(base * IGV_FACTOR * 100) / 100;
    return { base, igv, total: Math.round((base + igv) * 100) / 100 };
}

export default function InvoiceCreate({
    sucursales,
    unidades,
    prefillEncomienda,
    initialTipoDoc,
    documentFlow,
    activeSucursalId,
}: Props) {
    const [client, setClient] = useState<Customer | null>(
        initialTipoDoc === '01' && prefillEncomienda?.client?.type_code !== '6'
            ? null
            : (prefillEncomienda?.client ?? null),
    );
    const [lookupTypeCode, setLookupTypeCode] = useState(
        initialTipoDoc === '01'
            ? '6'
            : (prefillEncomienda?.client?.type_code ?? '1'),
    );
    const [lookupCode, setLookupCode] = useState(
        initialTipoDoc === '01' && prefillEncomienda?.client?.type_code !== '6'
            ? ''
            : (prefillEncomienda?.client?.code ?? ''),
    );
    const [lookupLoading, setLookupLoading] = useState(false);
    const [lookupMessage, setLookupMessage] = useState<string | null>(
        initialTipoDoc === '01' && prefillEncomienda?.client?.type_code !== '6'
            ? 'Seleccione un cliente con RUC para emitir la factura.'
            : null,
    );
    const [clientPhone, setClientPhone] = useState(
        initialTipoDoc === '01' && prefillEncomienda?.client?.type_code !== '6'
            ? ''
            : (prefillEncomienda?.client?.phone ?? ''),
    );

    const [tipoDoc, setTipoDoc] = useState(initialTipoDoc);
    const [tipoOperacion, setTipoOperacion] = useState('0101');
    const [sucursalId, setSucursalId] = useState(
        prefillEncomienda
            ? String(prefillEncomienda.sucursal_id)
            : String(activeSucursalId ?? sucursales[0]?.id ?? ''),
    );
    const [formaPagoTipo, setFormaPagoTipo] = useState(
        prefillEncomienda?.tipo_pago ?? 'Contado',
    );
    const [paymentTermDays, setPaymentTermDays] = useState('15');
    const [fechaVencimiento, setFechaVencimiento] = useState(
        prefillEncomienda?.tipo_pago === 'Credito' ? dateAfterDays(15) : '',
    );
    const [tipoMoneda, setTipoMoneda] = useState('PEN');
    const [observacion, setObservacion] = useState('');

    const [lines, setLines] = useState<Line[]>(
        () =>
            prefillEncomienda?.lines.map((line) => ({
                key: crypto.randomUUID(),
                ...line,
            })) ?? [],
    );
    const [draftDescripcion, setDraftDescripcion] = useState('');
    const [draftUnidad, setDraftUnidad] = useState(
        unidades.find((u) => u.codigo === 'ZZ')?.codigo ??
            unidades[0]?.codigo ??
            'ZZ',
    );
    const [draftCantidad, setDraftCantidad] = useState('1');
    const [draftPrecio, setDraftPrecio] = useState('');

    const total = useMemo(
        () =>
            Math.round(
                lines.reduce(
                    (sum, line) => sum + line.cantidad * line.mtoPrecioUnitario,
                    0,
                ) * 100,
            ) / 100,
        [lines],
    );
    const split = useMemo(() => splitIgv(total), [total]);

    const requiereRuc = tipoDoc === '01';
    const clienteInvalido =
        requiereRuc && client !== null && client.type_code !== '6';
    const detraccionInvalida =
        tipoOperacion === '1001' && total < DETRACCION_MIN;
    const detraccionDisponible = tipoDoc === '01' && total >= DETRACCION_MIN;
    const vencimientoInvalido =
        formaPagoTipo === 'Credito' && !fechaVencimiento;
    const canSubmit =
        client !== null &&
        !clienteInvalido &&
        !detraccionInvalida &&
        !vencimientoInvalido &&
        lines.length > 0;

    useEffect(() => {
        if (tipoDoc === '01' && total >= DETRACCION_MIN) {
            setTipoOperacion('1001');
        } else {
            setTipoOperacion('0101');
        }
    }, [tipoDoc, total]);

    function handleTipoDocChange(value: string) {
        setTipoDoc(value as '01' | '03');

        if (value === '01') {
            setLookupTypeCode('6');

            if (client && client.type_code !== '6') {
                setClient(null);
                setClientPhone('');
                setLookupCode('');
                setLookupMessage(
                    'Seleccione un cliente con RUC para emitir la factura.',
                );
            }
        }
    }

    function handleLookupTypeChange(value: string) {
        setLookupTypeCode(value);
        setLookupCode('');
        setClient(null);
        setClientPhone('');
        setLookupMessage(null);
    }

    async function handleLookup() {
        if (!lookupCode) {
            return;
        }

        setLookupLoading(true);
        setLookupMessage(null);

        try {
            const response = await fetch(
                CustomerController.search.url({
                    query: { type_code: lookupTypeCode, code: lookupCode },
                }),
                { headers: { Accept: 'application/json' } },
            );
            const data = await response.json();

            if (data.customer) {
                setClient(data.customer);
                setClientPhone(data.customer.phone ?? '');
                toast.success(`Cliente encontrado: ${data.customer.name}`);
                return;
            }

            setLookupMessage(
                'No se encontró el cliente. Regístrelo primero en el módulo de Clientes.',
            );
        } catch {
            setLookupMessage('No se pudo consultar el cliente.');
        } finally {
            setLookupLoading(false);
        }
    }

    function addLine() {
        const cantidad = Number(draftCantidad);
        const precio = Number(draftPrecio);

        if (!draftDescripcion || !draftUnidad || cantidad <= 0 || precio <= 0) {
            toast.error(
                'Complete descripción, unidad, cantidad y precio unitario.',
            );
            return;
        }

        setLines((prev) => [
            ...prev,
            {
                key: crypto.randomUUID(),
                descripcion: draftDescripcion,
                unidad: draftUnidad,
                cantidad,
                mtoPrecioUnitario: precio,
            },
        ]);
        setDraftDescripcion('');
        setDraftCantidad('1');
        setDraftPrecio('');
    }

    function removeLine(key: string) {
        setLines((prev) => prev.filter((line) => line.key !== key));
    }

    return (
        <>
            <Head title="Emitir comprobante" />

            <div className="mx-auto max-w-6xl space-y-5 p-4 md:p-6">
                <div className="flex flex-col justify-between gap-4 border-b pb-5 md:flex-row md:items-end">
                    <div className="space-y-3">
                        <div className="flex flex-wrap items-center gap-2">
                            <Badge variant="secondary">
                                <FileCheck2 /> Documento local
                            </Badge>
                            <Badge variant="outline">
                                {tipoDoc === '01' ? 'Factura 01' : 'Boleta 03'}
                            </Badge>
                            {prefillEncomienda && (
                                <Badge variant="outline">
                                    <PackageCheck /> {prefillEncomienda.code}
                                </Badge>
                            )}
                        </div>
                        <Heading
                            title={
                                tipoDoc === '01'
                                    ? 'Crear factura'
                                    : 'Crear boleta de venta'
                            }
                            description="Revise la información fiscal antes de guardar el comprobante pendiente de envío a SUNAT."
                        />
                    </div>
                    <div className="bg-muted/40 min-w-44 rounded-xl border px-4 py-3 text-right">
                        <p className="text-muted-foreground text-xs font-medium tracking-wide uppercase">
                            Importe total
                        </p>
                        <p className="mt-1 text-2xl font-semibold tabular-nums">
                            S/ {split.total.toFixed(2)}
                        </p>
                    </div>
                </div>

                {prefillEncomienda && (
                    <div className="border-primary/20 bg-primary/5 flex items-start gap-3 rounded-xl border p-4 text-sm">
                        <PackageCheck className="text-primary mt-0.5 size-5 shrink-0" />
                        <div>
                            <p className="font-medium">
                                Comprobante de la encomienda{' '}
                                {prefillEncomienda.code}
                            </p>
                            <p className="text-muted-foreground mt-0.5">
                                Los productos e importes provienen del ticket y
                                están protegidos para mantener la consistencia
                                del pago.
                            </p>
                        </div>
                    </div>
                )}

                <Form
                    {...InvoiceController.store.form()}
                    options={{ preserveScroll: true }}
                    onSuccess={() =>
                        toast.success('Comprobante emitido correctamente.')
                    }
                    className="space-y-6"
                >
                    {({ errors, processing }) => (
                        <>
                            <section className="bg-card overflow-hidden rounded-xl border shadow-sm">
                                <div className="flex items-center gap-3 border-b px-5 py-4">
                                    <div className="bg-muted flex size-9 items-center justify-center rounded-lg">
                                        <UserRound className="size-4" />
                                    </div>
                                    <div>
                                        <h3 className="font-semibold">
                                            Cliente del comprobante
                                        </h3>
                                        <p className="text-muted-foreground text-xs">
                                            Puede corregir el cliente antes de
                                            guardar el documento.
                                        </p>
                                    </div>
                                </div>
                                <div className="space-y-3 p-5">
                                    <div className="grid grid-cols-1 gap-4 md:grid-cols-12">
                                        <div className="grid gap-2 md:col-span-3">
                                            <Label htmlFor="lookup_type_code">
                                                Tipo de documento
                                            </Label>
                                            <Select
                                                value={lookupTypeCode}
                                                onValueChange={
                                                    handleLookupTypeChange
                                                }
                                                disabled={requiereRuc}
                                            >
                                                <SelectTrigger
                                                    id="lookup_type_code"
                                                    className="w-full"
                                                >
                                                    <SelectValue />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    <SelectItem value="1">
                                                        DNI
                                                    </SelectItem>
                                                    <SelectItem value="6">
                                                        RUC
                                                    </SelectItem>
                                                    <SelectItem value="0">
                                                        Otro
                                                    </SelectItem>
                                                </SelectContent>
                                            </Select>
                                        </div>
                                        <div className="grid gap-2 md:col-span-4">
                                            <Label htmlFor="lookup_code">
                                                Número de documento
                                            </Label>
                                            <div className="flex w-full">
                                                <Input
                                                    id="lookup_code"
                                                    value={lookupCode}
                                                    onChange={(event) => {
                                                        setLookupCode(
                                                            event.target.value,
                                                        );
                                                        setClient(null);
                                                        setClientPhone('');
                                                    }}
                                                    onKeyDown={(event) => {
                                                        if (
                                                            event.key ===
                                                            'Enter'
                                                        ) {
                                                            event.preventDefault();
                                                            void handleLookup();
                                                        }
                                                    }}
                                                    placeholder="Ingrese documento"
                                                    className="min-w-0 flex-1 rounded-r-none"
                                                />
                                                <Button
                                                    type="button"
                                                    className="rounded-l-none"
                                                    disabled={
                                                        lookupLoading ||
                                                        !lookupCode
                                                    }
                                                    onClick={handleLookup}
                                                >
                                                    {lookupLoading
                                                        ? 'Buscando...'
                                                        : 'Buscar'}
                                                </Button>
                                            </div>
                                        </div>
                                        <div className="grid gap-2 md:col-span-5">
                                            <Label>Nombre / Razón social</Label>
                                            <Input
                                                value={client?.name ?? ''}
                                                placeholder="Se completará al buscar"
                                                readOnly
                                            />
                                        </div>
                                    </div>
                                    <div className="grid grid-cols-1 gap-4 md:grid-cols-12">
                                        <div className="grid gap-2 md:col-span-9">
                                            <Label>Dirección</Label>
                                            <Input
                                                value={client?.address ?? ''}
                                                placeholder="Sin dirección registrada"
                                                readOnly
                                            />
                                        </div>
                                        <div className="grid gap-2 md:col-span-3">
                                            <Label>Teléfono</Label>
                                            <Input
                                                name="client_phone"
                                                value={clientPhone}
                                                onChange={(event) =>
                                                    setClientPhone(
                                                        event.target.value,
                                                    )
                                                }
                                                placeholder="Sin teléfono registrado"
                                                disabled={!client}
                                            />
                                        </div>
                                    </div>
                                    {client && (
                                        <Badge variant="secondary">
                                            <CheckCircle2 /> Cliente encontrado
                                        </Badge>
                                    )}
                                    {lookupMessage && (
                                        <p className="text-muted-foreground text-sm">
                                            {lookupMessage}
                                        </p>
                                    )}
                                    <input
                                        type="hidden"
                                        name="client_id"
                                        value={client?.id ?? ''}
                                    />
                                    <input
                                        type="hidden"
                                        name="encomienda_id"
                                        value={prefillEncomienda?.id ?? ''}
                                    />
                                    <input
                                        type="hidden"
                                        name="document_flow"
                                        value={documentFlow ? '1' : '0'}
                                    />
                                    <InputError message={errors.client_id} />
                                    {clienteInvalido && (
                                        <p className="text-sm text-red-600 dark:text-red-400">
                                            Una Factura requiere un cliente con
                                            RUC. Cambie el tipo de documento a
                                            Boleta o seleccione un cliente con
                                            RUC.
                                        </p>
                                    )}
                                </div>
                            </section>

                            <section className="bg-card overflow-hidden rounded-xl border shadow-sm">
                                <div className="flex items-center gap-3 border-b px-5 py-4">
                                    <div className="bg-muted flex size-9 items-center justify-center rounded-lg">
                                        <Building2 className="size-4" />
                                    </div>
                                    <div>
                                        <h3 className="font-semibold">
                                            Datos del comprobante
                                        </h3>
                                        <p className="text-muted-foreground text-xs">
                                            Serie, operación, moneda y condición
                                            de pago.
                                        </p>
                                    </div>
                                </div>
                                <div className="grid grid-cols-1 gap-4 p-5 sm:grid-cols-2 lg:grid-cols-4">
                                    <div className="grid min-w-0 gap-2">
                                        <Label htmlFor="sucursal_id">
                                            Sucursal
                                        </Label>
                                        <Select
                                            value={sucursalId}
                                            onValueChange={setSucursalId}
                                            disabled={Boolean(
                                                prefillEncomienda,
                                            )}
                                        >
                                            <SelectTrigger
                                                id="sucursal_id"
                                                className="w-full"
                                            >
                                                <SelectValue />
                                            </SelectTrigger>
                                            <SelectContent>
                                                {sucursales.map((sucursal) => (
                                                    <SelectItem
                                                        key={sucursal.id}
                                                        value={String(
                                                            sucursal.id,
                                                        )}
                                                    >
                                                        {sucursal.name}
                                                    </SelectItem>
                                                ))}
                                            </SelectContent>
                                        </Select>
                                        <input
                                            type="hidden"
                                            name="sucursal_id"
                                            value={sucursalId}
                                        />
                                        <InputError
                                            message={errors.sucursal_id}
                                        />
                                    </div>
                                    <div className="grid min-w-0 gap-2">
                                        <Label htmlFor="tipoDoc">
                                            Tipo de documento
                                        </Label>
                                        <Select
                                            value={tipoDoc}
                                            onValueChange={handleTipoDocChange}
                                        >
                                            <SelectTrigger
                                                id="tipoDoc"
                                                className="w-full"
                                            >
                                                <SelectValue />
                                            </SelectTrigger>
                                            <SelectContent>
                                                <SelectItem value="03">
                                                    Boleta (03)
                                                </SelectItem>
                                                <SelectItem value="01">
                                                    Factura (01)
                                                </SelectItem>
                                            </SelectContent>
                                        </Select>
                                        <input
                                            type="hidden"
                                            name="tipoDoc"
                                            value={tipoDoc}
                                        />
                                        <InputError message={errors.tipoDoc} />
                                    </div>
                                    <div className="grid min-w-0 gap-2">
                                        <Label htmlFor="tipoOperacion">
                                            Tipo de operación
                                        </Label>
                                        <Select
                                            value={tipoOperacion}
                                            onValueChange={setTipoOperacion}
                                            disabled={detraccionDisponible}
                                        >
                                            <SelectTrigger
                                                id="tipoOperacion"
                                                className="w-full"
                                            >
                                                <SelectValue />
                                            </SelectTrigger>
                                            <SelectContent>
                                                <SelectItem value="0101">
                                                    Venta interna (0101)
                                                </SelectItem>
                                                <SelectItem
                                                    value="1001"
                                                    disabled={
                                                        !detraccionDisponible
                                                    }
                                                >
                                                    Sujeta a detracción (1001)
                                                </SelectItem>
                                            </SelectContent>
                                        </Select>
                                        <input
                                            type="hidden"
                                            name="tipoOperacion"
                                            value={tipoOperacion}
                                        />
                                        <InputError
                                            message={errors.tipoOperacion}
                                        />
                                        {detraccionDisponible && (
                                            <p className="text-muted-foreground text-xs">
                                                Se aplica automáticamente porque
                                                la factura es igual o mayor a S/
                                                400.
                                            </p>
                                        )}
                                    </div>
                                    <div className="grid min-w-0 gap-2">
                                        <Label htmlFor="tipoMoneda">
                                            Moneda
                                        </Label>
                                        <Select
                                            value={tipoMoneda}
                                            onValueChange={setTipoMoneda}
                                        >
                                            <SelectTrigger
                                                id="tipoMoneda"
                                                className="w-full"
                                            >
                                                <SelectValue />
                                            </SelectTrigger>
                                            <SelectContent>
                                                <SelectItem value="PEN">
                                                    Sol (PEN)
                                                </SelectItem>
                                                <SelectItem value="USD">
                                                    Dólar (USD)
                                                </SelectItem>
                                            </SelectContent>
                                        </Select>
                                        <input
                                            type="hidden"
                                            name="tipoMoneda"
                                            value={tipoMoneda}
                                        />
                                        <InputError
                                            message={errors.tipoMoneda}
                                        />
                                    </div>
                                    <div className="grid min-w-0 gap-2">
                                        <Label htmlFor="formaPago_tipo">
                                            Forma de pago
                                        </Label>
                                        <Select
                                            value={formaPagoTipo}
                                            onValueChange={(value) => {
                                                setFormaPagoTipo(value);
                                                if (value === 'Contado') {
                                                    setFechaVencimiento('');
                                                } else {
                                                    setFechaVencimiento(
                                                        dateAfterDays(
                                                            Number(
                                                                paymentTermDays,
                                                            ),
                                                        ),
                                                    );
                                                }
                                            }}
                                        >
                                            <SelectTrigger
                                                id="formaPago_tipo"
                                                className="w-full"
                                            >
                                                <SelectValue />
                                            </SelectTrigger>
                                            <SelectContent>
                                                <SelectItem value="Contado">
                                                    Contado
                                                </SelectItem>
                                                <SelectItem value="Credito">
                                                    Crédito
                                                </SelectItem>
                                            </SelectContent>
                                        </Select>
                                        <input
                                            type="hidden"
                                            name="formaPago_tipo"
                                            value={formaPagoTipo}
                                        />
                                        <InputError
                                            message={errors.formaPago_tipo}
                                        />
                                    </div>
                                    {formaPagoTipo === 'Credito' && (
                                        <div className="grid min-w-0 gap-2">
                                            <Label htmlFor="payment_term_days">
                                                Plazo
                                            </Label>
                                            <Select
                                                value={paymentTermDays}
                                                onValueChange={(value) => {
                                                    setPaymentTermDays(value);
                                                    setFechaVencimiento(
                                                        dateAfterDays(
                                                            Number(value),
                                                        ),
                                                    );
                                                }}
                                            >
                                                <SelectTrigger
                                                    id="payment_term_days"
                                                    className="w-full"
                                                >
                                                    <SelectValue />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    {[15, 30, 60, 90].map(
                                                        (days) => (
                                                            <SelectItem
                                                                key={days}
                                                                value={String(
                                                                    days,
                                                                )}
                                                            >
                                                                {days} días
                                                            </SelectItem>
                                                        ),
                                                    )}
                                                </SelectContent>
                                            </Select>
                                        </div>
                                    )}
                                    {formaPagoTipo === 'Credito' && (
                                        <div className="grid min-w-0 gap-2">
                                            <Label htmlFor="fecha_vencimiento">
                                                Fecha de vencimiento
                                            </Label>
                                            <Input
                                                id="fecha_vencimiento"
                                                name="fecha_vencimiento"
                                                type="date"
                                                min={TODAY}
                                                value={fechaVencimiento}
                                                onChange={(event) =>
                                                    setFechaVencimiento(
                                                        event.target.value,
                                                    )
                                                }
                                                required
                                            />
                                            <InputError
                                                message={
                                                    errors.fecha_vencimiento
                                                }
                                            />
                                        </div>
                                    )}
                                    <div className="grid min-w-0 gap-2 sm:col-span-2 lg:col-span-4">
                                        <Label htmlFor="observacion">
                                            Observación
                                        </Label>
                                        <Textarea
                                            id="observacion"
                                            name="observacion"
                                            value={observacion}
                                            onChange={(e) =>
                                                setObservacion(e.target.value)
                                            }
                                        />
                                        <InputError
                                            message={errors.observacion}
                                        />
                                    </div>
                                </div>
                            </section>

                            {detraccionInvalida && (
                                <p className="text-sm text-red-600 dark:text-red-400">
                                    El monto total no alcanza el mínimo para
                                    detracción (S/ {DETRACCION_MIN.toFixed(2)}).
                                </p>
                            )}

                            <section className="bg-card overflow-hidden rounded-xl border shadow-sm">
                                <div className="flex flex-col justify-between gap-3 border-b px-5 py-4 sm:flex-row sm:items-center">
                                    <div className="flex items-center gap-3">
                                        <div className="bg-muted flex size-9 items-center justify-center rounded-lg">
                                            <ReceiptText className="size-4" />
                                        </div>
                                        <div>
                                            <h3 className="font-semibold">
                                                Detalle del comprobante
                                            </h3>
                                            <p className="text-muted-foreground text-xs">
                                                Productos y servicios incluidos.
                                            </p>
                                        </div>
                                    </div>
                                    {prefillEncomienda && (
                                        <Badge variant="secondary">
                                            <LockKeyhole /> Importes protegidos
                                        </Badge>
                                    )}
                                </div>
                                <div className="space-y-4 p-5">
                                    {!prefillEncomienda && (
                                        <div className="grid grid-cols-1 gap-2 md:grid-cols-6">
                                            <Input
                                                placeholder="Descripción"
                                                className="col-span-2"
                                                value={draftDescripcion}
                                                onChange={(e) =>
                                                    setDraftDescripcion(
                                                        e.target.value,
                                                    )
                                                }
                                            />
                                            <Select
                                                value={draftUnidad}
                                                onValueChange={setDraftUnidad}
                                            >
                                                <SelectTrigger>
                                                    <SelectValue />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    {unidades.length === 0 && (
                                                        <SelectItem value="ZZ">
                                                            ZZ
                                                        </SelectItem>
                                                    )}
                                                    {unidades.map((unidad) => (
                                                        <SelectItem
                                                            key={unidad.codigo}
                                                            value={
                                                                unidad.codigo
                                                            }
                                                        >
                                                            {unidad.codigo} -{' '}
                                                            {unidad.descripcion}
                                                        </SelectItem>
                                                    ))}
                                                </SelectContent>
                                            </Select>
                                            <Input
                                                type="number"
                                                min="0.01"
                                                step="0.01"
                                                placeholder="Cantidad"
                                                value={draftCantidad}
                                                onChange={(e) =>
                                                    setDraftCantidad(
                                                        e.target.value,
                                                    )
                                                }
                                            />
                                            <Input
                                                type="number"
                                                min="0.01"
                                                step="0.01"
                                                placeholder="P. Unit. (inc. IGV)"
                                                value={draftPrecio}
                                                onChange={(e) =>
                                                    setDraftPrecio(
                                                        e.target.value,
                                                    )
                                                }
                                            />
                                            <Button
                                                type="button"
                                                variant="outline"
                                                onClick={addLine}
                                            >
                                                Agregar
                                            </Button>
                                        </div>
                                    )}

                                    <div className="overflow-x-auto rounded-lg border">
                                        <Table>
                                            <TableHeader>
                                                <TableRow>
                                                    <TableHead>
                                                        Descripción
                                                    </TableHead>
                                                    <TableHead>
                                                        Unidad
                                                    </TableHead>
                                                    <TableHead className="text-right">
                                                        Cantidad
                                                    </TableHead>
                                                    <TableHead className="text-right">
                                                        P. Unit.
                                                    </TableHead>
                                                    <TableHead className="text-right">
                                                        Subtotal
                                                    </TableHead>
                                                    <TableHead />
                                                </TableRow>
                                            </TableHeader>
                                            <TableBody>
                                                {lines.map((line) => (
                                                    <TableRow key={line.key}>
                                                        <TableCell>
                                                            {line.descripcion}
                                                        </TableCell>
                                                        <TableCell>
                                                            {line.unidad}
                                                        </TableCell>
                                                        <TableCell className="text-right">
                                                            {line.cantidad}
                                                        </TableCell>
                                                        <TableCell className="text-right">
                                                            S/{' '}
                                                            {line.mtoPrecioUnitario.toFixed(
                                                                2,
                                                            )}
                                                        </TableCell>
                                                        <TableCell className="text-right">
                                                            S/{' '}
                                                            {(
                                                                line.cantidad *
                                                                line.mtoPrecioUnitario
                                                            ).toFixed(2)}
                                                        </TableCell>
                                                        <TableCell>
                                                            {!prefillEncomienda && (
                                                                <IconActionButton
                                                                    icon={X}
                                                                    label="Quitar"
                                                                    variant="ghost"
                                                                    onClick={() =>
                                                                        removeLine(
                                                                            line.key,
                                                                        )
                                                                    }
                                                                />
                                                            )}
                                                        </TableCell>
                                                    </TableRow>
                                                ))}
                                                {lines.length === 0 && (
                                                    <TableRow>
                                                        <TableCell
                                                            colSpan={6}
                                                            className="text-muted-foreground text-center"
                                                        >
                                                            Agregue al menos una
                                                            línea de detalle.
                                                        </TableCell>
                                                    </TableRow>
                                                )}
                                            </TableBody>
                                        </Table>
                                    </div>
                                    <InputError message={errors.lines} />

                                    {lines.map((line, lineIndex) => (
                                        <div key={line.key}>
                                            <input
                                                type="hidden"
                                                name={`lines[${lineIndex}][descripcion]`}
                                                value={line.descripcion}
                                            />
                                            <input
                                                type="hidden"
                                                name={`lines[${lineIndex}][unidad]`}
                                                value={line.unidad}
                                            />
                                            <input
                                                type="hidden"
                                                name={`lines[${lineIndex}][cantidad]`}
                                                value={line.cantidad}
                                            />
                                            <input
                                                type="hidden"
                                                name={`lines[${lineIndex}][mtoPrecioUnitario]`}
                                                value={line.mtoPrecioUnitario}
                                            />
                                        </div>
                                    ))}
                                </div>
                            </section>

                            <div className="grid gap-4 lg:grid-cols-[1fr_360px]">
                                <div className="border-primary/20 bg-primary/5 flex items-start gap-3 rounded-xl border p-4 text-sm">
                                    <CheckCircle2 className="text-primary mt-0.5 size-5 shrink-0" />
                                    <div>
                                        <p className="font-medium">
                                            Listo para guardar
                                        </p>
                                        <p className="text-muted-foreground mt-1">
                                            El documento quedará pendiente. El
                                            envío a SUNAT se realiza desde el
                                            módulo de Facturación.
                                        </p>
                                    </div>
                                </div>
                                <div className="rounded-xl bg-zinc-950 p-5 text-sm text-zinc-300 shadow-sm dark:bg-zinc-100 dark:text-zinc-700">
                                    <div className="flex justify-between gap-4">
                                        <span>Operaciones gravadas</span>
                                        <span className="tabular-nums">
                                            S/ {split.base.toFixed(2)}
                                        </span>
                                    </div>
                                    <div className="mt-2 flex justify-between gap-4">
                                        <span>IGV (18%)</span>
                                        <span className="tabular-nums">
                                            S/ {split.igv.toFixed(2)}
                                        </span>
                                    </div>
                                    {tipoOperacion === '1001' &&
                                        total >= DETRACCION_MIN && (
                                            <div className="mt-2 flex justify-between gap-4">
                                                <span>Detracción (4%)</span>
                                                <span className="tabular-nums">
                                                    S/{' '}
                                                    {(
                                                        Math.round(
                                                            total * 0.04 * 100,
                                                        ) / 100
                                                    ).toFixed(2)}
                                                </span>
                                            </div>
                                        )}
                                    <div className="mt-4 flex items-end justify-between border-t border-zinc-700 pt-4 dark:border-zinc-300">
                                        <span className="font-medium text-white dark:text-zinc-950">
                                            Total
                                        </span>
                                        <span className="text-2xl font-semibold text-white tabular-nums dark:text-zinc-950">
                                            S/ {split.total.toFixed(2)}
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <div className="bg-background/95 sticky bottom-0 z-10 flex flex-col-reverse justify-end gap-2 border-t py-4 backdrop-blur sm:flex-row">
                                <Button type="button" variant="outline" asChild>
                                    <a
                                        href={
                                            documentFlow && prefillEncomienda
                                                ? createEncomienda({
                                                      query: {
                                                          registered:
                                                              prefillEncomienda.id,
                                                          guide: 0,
                                                          invoice:
                                                              initialTipoDoc,
                                                      },
                                                  }).url
                                                : index().url
                                        }
                                    >
                                        Cancelar
                                    </a>
                                </Button>
                                <Button
                                    className="min-w-44"
                                    disabled={processing || !canSubmit}
                                >
                                    {processing
                                        ? 'Guardando...'
                                        : `Crear ${tipoDoc === '01' ? 'factura' : 'boleta'}`}
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

InvoiceCreate.layout = {
    breadcrumbs: [
        { title: 'Comprobantes', href: index() },
        { title: 'Emitir', href: create() },
    ],
};

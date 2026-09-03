import { Form, Head } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import { toast } from 'sonner';
import InvoiceController from '@/actions/App/Http/Controllers/Facturacion/InvoiceController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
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
import { create, index } from '@/routes/facturacion/invoices';
import type { Customer } from '@/types/package';
import type { FacturacionSucursal, SunatMotivo } from '@/types/facturacion';

const IGV_FACTOR = 0.18;
const DETRACCION_MIN = 400;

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
}: Props) {
    const [client, setClient] = useState<Customer | null>(
        prefillEncomienda?.client ?? null,
    );
    const [lookupTypeCode, setLookupTypeCode] = useState('1');
    const [lookupCode, setLookupCode] = useState('');
    const [lookupLoading, setLookupLoading] = useState(false);
    const [lookupMessage, setLookupMessage] = useState<string | null>(null);

    const [tipoDoc, setTipoDoc] = useState('03');
    const [tipoOperacion, setTipoOperacion] = useState('0101');
    const [sucursalId, setSucursalId] = useState(
        prefillEncomienda
            ? String(prefillEncomienda.sucursal_id)
            : sucursales[0]
              ? String(sucursales[0].id)
              : '',
    );
    const [formaPagoTipo, setFormaPagoTipo] = useState('Contado');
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
    const canSubmit =
        client !== null &&
        !clienteInvalido &&
        !detraccionInvalida &&
        lines.length > 0;

    function handleTipoDocChange(value: string) {
        setTipoDoc(value);
        if (value === '03') {
            setTipoOperacion('0101');
        }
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

            <div className="max-w-4xl space-y-6 p-4">
                <Heading
                    title="Emitir comprobante"
                    description="Emisión manual de boleta o factura. El IGV se calcula automáticamente (18%); el backend recalcula y valida los totales de forma independiente."
                />

                {prefillEncomienda && (
                    <div className="bg-muted/40 rounded-md border p-3 text-sm">
                        Vinculado a la encomienda{' '}
                        <span className="font-medium">
                            {prefillEncomienda.code}
                        </span>
                        . Cliente y líneas precargados desde sus paquetes.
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
                            <div className="space-y-3 rounded-lg border p-4">
                                <Label>Cliente</Label>
                                {client ? (
                                    <div className="bg-muted/40 flex items-center justify-between rounded-md border p-3 text-sm">
                                        <div>
                                            <p className="font-medium">
                                                {client.name}
                                            </p>
                                            <p className="text-muted-foreground">
                                                {client.type_code === '6'
                                                    ? 'RUC'
                                                    : 'DNI'}{' '}
                                                · {client.code}
                                            </p>
                                        </div>
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            onClick={() => setClient(null)}
                                        >
                                            Cambiar
                                        </Button>
                                    </div>
                                ) : (
                                    <div className="grid grid-cols-3 gap-4">
                                        <div className="grid gap-2">
                                            <Label htmlFor="lookup_type_code">
                                                Tipo
                                            </Label>
                                            <Select
                                                value={lookupTypeCode}
                                                onValueChange={
                                                    setLookupTypeCode
                                                }
                                            >
                                                <SelectTrigger id="lookup_type_code">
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
                                        <div className="col-span-2 grid gap-2">
                                            <Label htmlFor="lookup_code">
                                                Nro. documento
                                            </Label>
                                            <div className="flex gap-2">
                                                <Input
                                                    id="lookup_code"
                                                    value={lookupCode}
                                                    onChange={(e) =>
                                                        setLookupCode(
                                                            e.target.value,
                                                        )
                                                    }
                                                />
                                                <Button
                                                    type="button"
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
                                        {lookupMessage && (
                                            <p className="text-muted-foreground col-span-3 text-sm">
                                                {lookupMessage}
                                            </p>
                                        )}
                                    </div>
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
                                <InputError message={errors.client_id} />
                                {clienteInvalido && (
                                    <p className="text-sm text-red-600 dark:text-red-400">
                                        Una Factura requiere un cliente con RUC.
                                        Cambie el tipo de documento a Boleta o
                                        seleccione un cliente con RUC.
                                    </p>
                                )}
                            </div>

                            <div className="grid grid-cols-2 gap-4 md:grid-cols-4">
                                <div className="grid gap-2">
                                    <Label htmlFor="sucursal_id">
                                        Sucursal
                                    </Label>
                                    <Select
                                        value={sucursalId}
                                        onValueChange={setSucursalId}
                                    >
                                        <SelectTrigger id="sucursal_id">
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {sucursales.map((sucursal) => (
                                                <SelectItem
                                                    key={sucursal.id}
                                                    value={String(sucursal.id)}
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
                                    <InputError message={errors.sucursal_id} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="tipoDoc">
                                        Tipo de documento
                                    </Label>
                                    <Select
                                        value={tipoDoc}
                                        onValueChange={handleTipoDocChange}
                                    >
                                        <SelectTrigger id="tipoDoc">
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
                                <div className="grid gap-2">
                                    <Label htmlFor="tipoOperacion">
                                        Tipo de operación
                                    </Label>
                                    <Select
                                        value={tipoOperacion}
                                        onValueChange={setTipoOperacion}
                                    >
                                        <SelectTrigger id="tipoOperacion">
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="0101">
                                                Venta interna (0101)
                                            </SelectItem>
                                            <SelectItem
                                                value="1001"
                                                disabled={tipoDoc === '03'}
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
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="tipoMoneda">Moneda</Label>
                                    <Select
                                        value={tipoMoneda}
                                        onValueChange={setTipoMoneda}
                                    >
                                        <SelectTrigger id="tipoMoneda">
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
                                    <InputError message={errors.tipoMoneda} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="formaPago_tipo">
                                        Forma de pago
                                    </Label>
                                    <Select
                                        value={formaPagoTipo}
                                        onValueChange={setFormaPagoTipo}
                                    >
                                        <SelectTrigger id="formaPago_tipo">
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
                                <div className="col-span-2 grid gap-2 md:col-span-3">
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
                                    <InputError message={errors.observacion} />
                                </div>
                            </div>

                            {detraccionInvalida && (
                                <p className="text-sm text-red-600 dark:text-red-400">
                                    El monto total no alcanza el mínimo para
                                    detracción (S/ {DETRACCION_MIN.toFixed(2)}).
                                </p>
                            )}

                            <div className="space-y-3 rounded-lg border p-4">
                                <Label>Líneas de detalle</Label>
                                <div className="grid grid-cols-6 gap-2">
                                    <Input
                                        placeholder="Descripción"
                                        className="col-span-2"
                                        value={draftDescripcion}
                                        onChange={(e) =>
                                            setDraftDescripcion(e.target.value)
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
                                                    value={unidad.codigo}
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
                                            setDraftCantidad(e.target.value)
                                        }
                                    />
                                    <Input
                                        type="number"
                                        min="0.01"
                                        step="0.01"
                                        placeholder="P. Unit. (inc. IGV)"
                                        value={draftPrecio}
                                        onChange={(e) =>
                                            setDraftPrecio(e.target.value)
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

                                <Table>
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead>Descripción</TableHead>
                                            <TableHead>Unidad</TableHead>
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
                                                    <Button
                                                        type="button"
                                                        variant="ghost"
                                                        size="sm"
                                                        onClick={() =>
                                                            removeLine(line.key)
                                                        }
                                                    >
                                                        Quitar
                                                    </Button>
                                                </TableCell>
                                            </TableRow>
                                        ))}
                                        {lines.length === 0 && (
                                            <TableRow>
                                                <TableCell
                                                    colSpan={6}
                                                    className="text-muted-foreground text-center"
                                                >
                                                    Agregue al menos una línea
                                                    de detalle.
                                                </TableCell>
                                            </TableRow>
                                        )}
                                    </TableBody>
                                </Table>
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

                            <div className="bg-muted/40 flex items-center justify-between rounded-lg border p-4 text-sm">
                                <div>
                                    <p>
                                        Op. gravadas: S/ {split.base.toFixed(2)}
                                    </p>
                                    <p>IGV (18%): S/ {split.igv.toFixed(2)}</p>
                                    {tipoOperacion === '1001' &&
                                        total >= DETRACCION_MIN && (
                                            <p>
                                                Detracción (4%): S/{' '}
                                                {(
                                                    Math.round(
                                                        total * 0.04 * 100,
                                                    ) / 100
                                                ).toFixed(2)}
                                            </p>
                                        )}
                                </div>
                                <p className="text-lg font-semibold">
                                    Total: S/ {split.total.toFixed(2)}
                                </p>
                            </div>

                            <div className="flex justify-end gap-2">
                                <Button type="button" variant="outline" asChild>
                                    <a href={index().url}>Cancelar</a>
                                </Button>
                                <Button disabled={processing || !canSubmit}>
                                    Emitir comprobante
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

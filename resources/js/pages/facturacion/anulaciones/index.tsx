import { Head, router, usePage } from '@inertiajs/react';
import { Ban, Filter } from 'lucide-react';
import { FormEvent, useState } from 'react';
import Heading from '@/components/heading';
import { IconActionButton } from '@/components/icon-action-button';
import Pagination from '@/components/pagination';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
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
import { Textarea } from '@/components/ui/textarea';
import {
    index,
    invoice as voidInvoice,
    summary as voidSummary,
} from '@/routes/facturacion/void';
import type { Invoice } from '@/types/facturacion';
import type { Paginated } from '@/types/pagination';

type SucursalOption = { id: number; name: string };

type Props = {
    invoices: Paginated<Invoice>;
    sucursales: SucursalOption[];
    filters: { search: string; fecha: string };
};

function formatMoney(value: string | number) {
    return `S/ ${Number(value).toFixed(2)}`;
}

function tipoDocLabel(tipoDoc: string) {
    return tipoDoc === '01' ? 'Factura' : 'Boleta';
}

function withinVoidWindow(fechaEmision: string): boolean {
    const emitido = new Date(fechaEmision.slice(0, 10));
    const diffDays = Math.floor((Date.now() - emitido.getTime()) / 86_400_000);
    return diffDays <= 7;
}

export default function AnulacionesIndex({
    invoices,
    sucursales,
    filters,
}: Props) {
    const { auth } = usePage().props;
    const permissions = auth.user?.permissions ?? [];
    const canVoid = permissions.includes('facturacion.anular');

    const [search, setSearch] = useState(filters.search ?? '');
    const [fecha, setFecha] = useState(filters.fecha ?? '');

    const [voidTarget, setVoidTarget] = useState<Invoice | null>(null);
    const [motivo, setMotivo] = useState('');
    const [processing, setProcessing] = useState(false);

    const [summarySucursal, setSummarySucursal] = useState(
        sucursales[0] ? String(sucursales[0].id) : '',
    );
    const [summaryFecha, setSummaryFecha] = useState('');
    const [summaryMotivo, setSummaryMotivo] = useState(
        'Anulacion de la operacion',
    );
    const [summaryProcessing, setSummaryProcessing] = useState(false);

    function submitFilters(e: FormEvent) {
        e.preventDefault();
        router.get(
            index().url,
            { search, fecha },
            { preserveState: true, replace: true },
        );
    }

    function openVoid(invoice: Invoice) {
        setVoidTarget(invoice);
        setMotivo('');
    }

    function submitVoid(e: FormEvent) {
        e.preventDefault();
        if (!voidTarget) return;

        setProcessing(true);
        router.post(
            voidInvoice(voidTarget.id).url,
            { motivo },
            {
                preserveScroll: true,
                onFinish: () => setProcessing(false),
                onSuccess: () => setVoidTarget(null),
            },
        );
    }

    function submitSummary(e: FormEvent) {
        e.preventDefault();
        setSummaryProcessing(true);
        router.post(
            voidSummary().url,
            {
                sucursal_id: summarySucursal,
                fecha: summaryFecha,
                motivo: summaryMotivo,
            },
            {
                preserveScroll: true,
                onFinish: () => setSummaryProcessing(false),
            },
        );
    }

    return (
        <>
            <Head title="Anulaciones" />

            <div className="space-y-6 p-4">
                <Heading
                    title="Anulaciones"
                    description="Comprobantes aceptados por SUNAT, dentro del plazo de 7 días calendario desde su emisión. Las Facturas se anulan de forma individual; las Boletas solo se anulan en bloque mediante el resumen diario de la sucursal."
                />

                {canVoid && (
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-sm font-medium">
                                Anular boletas del día (resumen diario)
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            <form
                                onSubmit={submitSummary}
                                className="grid grid-cols-1 gap-4 md:grid-cols-4"
                            >
                                <div className="grid gap-2">
                                    <Label>Sucursal</Label>
                                    <Select
                                        value={summarySucursal}
                                        onValueChange={setSummarySucursal}
                                    >
                                        <SelectTrigger>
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
                                </div>
                                <div className="grid gap-2">
                                    <Label>Fecha de emisión</Label>
                                    <Input
                                        type="date"
                                        value={summaryFecha}
                                        onChange={(e) =>
                                            setSummaryFecha(e.target.value)
                                        }
                                        required
                                    />
                                </div>
                                <div className="grid gap-2 md:col-span-2">
                                    <Label>Motivo</Label>
                                    <Input
                                        value={summaryMotivo}
                                        onChange={(e) =>
                                            setSummaryMotivo(e.target.value)
                                        }
                                        minLength={4}
                                        required
                                    />
                                </div>
                                <div className="md:col-span-4">
                                    <IconActionButton
                                        type="submit"
                                        icon={Ban}
                                        label="Anular boletas aceptadas de esa fecha"
                                        variant="destructive"
                                        disabled={
                                            summaryProcessing ||
                                            !summarySucursal
                                        }
                                    />
                                </div>
                            </form>
                        </CardContent>
                    </Card>
                )}

                <form
                    onSubmit={submitFilters}
                    className="flex flex-wrap items-center gap-2"
                >
                    <Input
                        placeholder="Buscar por serie, correlativo o cliente"
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        className="max-w-xs"
                    />
                    <Input
                        type="date"
                        value={fecha}
                        onChange={(e) => setFecha(e.target.value)}
                        className="max-w-40"
                    />
                    <IconActionButton
                        type="submit"
                        icon={Filter}
                        label="Filtrar"
                        variant="outline"
                    />
                </form>

                <div className="overflow-x-auto rounded-lg border">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Tipo</TableHead>
                                <TableHead>Serie-Correlativo</TableHead>
                                <TableHead>Fecha</TableHead>
                                <TableHead>Cliente</TableHead>
                                <TableHead className="text-right">
                                    Total
                                </TableHead>
                                <TableHead>Plazo</TableHead>
                                <TableHead className="text-right">
                                    Acciones
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {invoices.data.map((row) => {
                                const dentroPlazo = withinVoidWindow(
                                    row.fechaEmision,
                                );
                                return (
                                    <TableRow key={row.id}>
                                        <TableCell>
                                            {tipoDocLabel(row.tipoDoc)}
                                        </TableCell>
                                        <TableCell>
                                            {row.serie}-{row.correlativo}
                                        </TableCell>
                                        <TableCell>
                                            {row.fechaEmision}
                                        </TableCell>
                                        <TableCell>
                                            {row.client?.name ?? '—'}
                                        </TableCell>
                                        <TableCell className="text-right">
                                            {formatMoney(row.mtoImpVenta)}
                                        </TableCell>
                                        <TableCell>
                                            <Badge
                                                variant={
                                                    dentroPlazo
                                                        ? 'secondary'
                                                        : 'destructive'
                                                }
                                            >
                                                {dentroPlazo
                                                    ? 'Vigente'
                                                    : 'Vencido'}
                                            </Badge>
                                        </TableCell>
                                        <TableCell className="text-right">
                                            {canVoid && row.tipoDoc === '01' ? (
                                                <IconActionButton
                                                    icon={Ban}
                                                    label="Anular"
                                                    variant="destructive"
                                                    disabled={!dentroPlazo}
                                                    onClick={() =>
                                                        openVoid(row)
                                                    }
                                                />
                                            ) : (
                                                <span className="text-muted-foreground text-xs">
                                                    Anular por resumen diario
                                                </span>
                                            )}
                                        </TableCell>
                                    </TableRow>
                                );
                            })}
                            {invoices.data.length === 0 && (
                                <TableRow>
                                    <TableCell
                                        colSpan={7}
                                        className="text-muted-foreground text-center"
                                    >
                                        No hay comprobantes anulables.
                                    </TableCell>
                                </TableRow>
                            )}
                        </TableBody>
                    </Table>
                </div>

                <Pagination paginator={invoices} />
            </div>

            <Dialog
                open={!!voidTarget}
                onOpenChange={(open) => !open && setVoidTarget(null)}
            >
                <DialogContent className="max-w-lg">
                    <DialogHeader>
                        <DialogTitle>
                            Anular{' '}
                            {voidTarget
                                ? `${voidTarget.serie}-${voidTarget.correlativo}`
                                : ''}
                        </DialogTitle>
                    </DialogHeader>

                    <form onSubmit={submitVoid} className="space-y-4">
                        <div className="grid gap-2">
                            <Label htmlFor="motivo">Motivo de anulación</Label>
                            <Textarea
                                id="motivo"
                                value={motivo}
                                onChange={(e) => setMotivo(e.target.value)}
                                minLength={4}
                                required
                            />
                        </div>

                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setVoidTarget(null)}
                            >
                                Cancelar
                            </Button>
                            <Button
                                type="submit"
                                variant="destructive"
                                disabled={processing}
                            >
                                Confirmar anulación
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </>
    );
}

AnulacionesIndex.layout = {
    breadcrumbs: [{ title: 'Anulaciones', href: index() }],
};

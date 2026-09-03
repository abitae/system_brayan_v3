import { Head, router } from '@inertiajs/react';
import { Ban, FileSpreadsheet, Filter, Printer } from 'lucide-react';
import { FormEvent, useState } from 'react';
import Heading from '@/components/heading';
import { IconActionButton } from '@/components/icon-action-button';
import Pagination from '@/components/pagination';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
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
import { contable as contableReport } from '@/routes/reportes';
import { exportMethod as exportContableReport } from '@/routes/reportes/contable';
import { index as voidIndex } from '@/routes/facturacion/void';
import { invoice as invoicePdf, note as notePdf } from '@/routes/pdf';
import type { Paginated } from '@/types/pagination';
import type { ContableRegistro, ReporteSucursal } from '@/types/reportes';

type Filters = {
    sucursal_id: string;
    desde: string;
    hasta: string;
    search: string;
    tipo_doc: string;
    estado_sunat: string;
};

type Totales = {
    documentos: number;
    base: number;
    igv: number;
    ventas: number;
};

type Props = {
    registros: Paginated<ContableRegistro>;
    totales: Totales;
    sucursales: ReporteSucursal[];
    isGlobalAdmin: boolean;
    filters: Filters;
};

const ALL = 'TODOS';

const TIPOS_DOC = [
    { value: '01', label: 'Factura' },
    { value: '03', label: 'Boleta' },
    { value: '07', label: 'Nota de crédito' },
];

const ESTADOS_SUNAT = [
    { value: 'aceptado', label: 'Aceptado SUNAT' },
    { value: 'pendiente', label: 'Pendiente envío' },
    { value: 'error', label: 'Con error' },
    { value: 'anulado', label: 'Anulado' },
];

function money(value: number) {
    return `S/ ${value.toFixed(2)}`;
}

function estadoVariant(
    registro: ContableRegistro,
): 'default' | 'secondary' | 'destructive' | 'outline' {
    if (registro.estado_sunat === 'Anulado') return 'destructive';
    if (registro.estado_sunat === 'Error') return 'destructive';
    if (registro.estado_sunat === 'Aceptado') return 'default';
    return 'secondary';
}

export default function ContableReporte({
    registros,
    totales,
    sucursales,
    isGlobalAdmin,
    filters,
}: Props) {
    const [sucursalId, setSucursalId] = useState(filters.sucursal_id || ALL);
    const [desde, setDesde] = useState(filters.desde ?? '');
    const [hasta, setHasta] = useState(filters.hasta ?? '');
    const [search, setSearch] = useState(filters.search ?? '');
    const [tipoDoc, setTipoDoc] = useState(filters.tipo_doc || ALL);
    const [estadoSunat, setEstadoSunat] = useState(filters.estado_sunat || ALL);

    function currentFilters() {
        return {
            sucursal_id: sucursalId === ALL ? '' : sucursalId,
            desde,
            hasta,
            search,
            tipo_doc: tipoDoc === ALL ? '' : tipoDoc,
            estado_sunat: estadoSunat === ALL ? '' : estadoSunat,
        };
    }

    function submitFilters(e: FormEvent) {
        e.preventDefault();
        router.get(contableReport().url, currentFilters(), {
            preserveState: true,
            replace: true,
        });
    }

    return (
        <>
            <Head title="Reporte contable" />

            <div className="space-y-6 p-4">
                <Heading
                    title="Reporte contable"
                    description="Registro cronológico de comprobantes y notas de crédito, con signo (la nota resta) y totales excluyendo anulados."
                />

                <form
                    onSubmit={submitFilters}
                    className="flex flex-wrap items-end gap-2"
                >
                    {isGlobalAdmin && (
                        <div className="grid gap-1.5">
                            <span className="text-muted-foreground text-xs">
                                Sucursal
                            </span>
                            <Select
                                value={sucursalId}
                                onValueChange={setSucursalId}
                            >
                                <SelectTrigger className="w-40">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value={ALL}>Todas</SelectItem>
                                    {sucursales.map((s) => (
                                        <SelectItem
                                            key={s.id}
                                            value={String(s.id)}
                                        >
                                            {s.name}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>
                    )}
                    <div className="grid gap-1.5">
                        <span className="text-muted-foreground text-xs">
                            Desde
                        </span>
                        <Input
                            type="date"
                            value={desde}
                            onChange={(e) => setDesde(e.target.value)}
                            className="max-w-40"
                        />
                    </div>
                    <div className="grid gap-1.5">
                        <span className="text-muted-foreground text-xs">
                            Hasta
                        </span>
                        <Input
                            type="date"
                            value={hasta}
                            onChange={(e) => setHasta(e.target.value)}
                            className="max-w-40"
                        />
                    </div>
                    <div className="grid gap-1.5">
                        <span className="text-muted-foreground text-xs">
                            Buscar
                        </span>
                        <Input
                            placeholder="Serie, correlativo o cliente"
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            className="max-w-xs"
                        />
                    </div>
                    <div className="grid gap-1.5">
                        <span className="text-muted-foreground text-xs">
                            Tipo de documento
                        </span>
                        <Select value={tipoDoc} onValueChange={setTipoDoc}>
                            <SelectTrigger className="w-40">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value={ALL}>Todos</SelectItem>
                                {TIPOS_DOC.map((t) => (
                                    <SelectItem key={t.value} value={t.value}>
                                        {t.label}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </div>
                    <div className="grid gap-1.5">
                        <span className="text-muted-foreground text-xs">
                            Estado SUNAT
                        </span>
                        <Select
                            value={estadoSunat}
                            onValueChange={setEstadoSunat}
                        >
                            <SelectTrigger className="w-44">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value={ALL}>Todos</SelectItem>
                                {ESTADOS_SUNAT.map((e) => (
                                    <SelectItem key={e.value} value={e.value}>
                                        {e.label}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </div>
                    <IconActionButton
                        type="submit"
                        icon={Filter}
                        label="Filtrar"
                        variant="outline"
                    />
                    <IconActionButton
                        asChild
                        icon={FileSpreadsheet}
                        label="Exportar a Excel"
                        variant="secondary"
                    >
                        <a
                            href={
                                exportContableReport({
                                    query: currentFilters(),
                                }).url
                            }
                            target="_blank"
                            rel="noopener noreferrer"
                        >
                            <FileSpreadsheet className="size-4" />
                        </a>
                    </IconActionButton>
                </form>

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-muted-foreground text-sm font-medium">
                                Documentos (activos)
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="text-2xl font-semibold">
                            {totales.documentos}
                        </CardContent>
                    </Card>
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-muted-foreground text-sm font-medium">
                                Base imponible
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="text-2xl font-semibold">
                            {money(totales.base)}
                        </CardContent>
                    </Card>
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-muted-foreground text-sm font-medium">
                                IGV
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="text-2xl font-semibold">
                            {money(totales.igv)}
                        </CardContent>
                    </Card>
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-muted-foreground text-sm font-medium">
                                Total ventas
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="text-2xl font-semibold">
                            {money(totales.ventas)}
                        </CardContent>
                    </Card>
                </div>

                <div className="overflow-x-auto rounded-lg border">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Tipo</TableHead>
                                <TableHead>Número</TableHead>
                                <TableHead>Fecha</TableHead>
                                <TableHead>Cliente</TableHead>
                                <TableHead>Sucursal</TableHead>
                                <TableHead>Forma de pago</TableHead>
                                <TableHead className="text-right">
                                    Base
                                </TableHead>
                                <TableHead className="text-right">
                                    IGV
                                </TableHead>
                                <TableHead className="text-right">
                                    Total
                                </TableHead>
                                <TableHead>Estado</TableHead>
                                <TableHead className="text-right">
                                    Acciones
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {registros.data.map((registro) => (
                                <TableRow
                                    key={`${registro.origen}-${registro.id}`}
                                >
                                    <TableCell>{registro.tipo_label}</TableCell>
                                    <TableCell>{registro.numero}</TableCell>
                                    <TableCell>
                                        {registro.fecha_emision}
                                    </TableCell>
                                    <TableCell>
                                        {registro.cliente_nombre ?? '—'}
                                    </TableCell>
                                    <TableCell>
                                        {registro.sucursal ?? '—'}
                                    </TableCell>
                                    <TableCell>{registro.forma_pago}</TableCell>
                                    <TableCell className="text-right">
                                        {registro.factor < 0 && '-'}
                                        {money(registro.base)}
                                    </TableCell>
                                    <TableCell className="text-right">
                                        {registro.factor < 0 && '-'}
                                        {money(registro.igv)}
                                    </TableCell>
                                    <TableCell className="text-right">
                                        {registro.factor < 0 && '-'}
                                        {money(registro.total)}
                                    </TableCell>
                                    <TableCell>
                                        <Badge
                                            variant={estadoVariant(registro)}
                                        >
                                            {registro.estado_sunat}
                                        </Badge>
                                    </TableCell>
                                    <TableCell className="text-right">
                                        <div className="flex flex-wrap justify-end gap-1">
                                            <IconActionButton
                                                asChild
                                                icon={Printer}
                                                label="PDF"
                                                variant="ghost"
                                            >
                                                <a
                                                    href={
                                                        (registro.origen ===
                                                        'invoice'
                                                            ? invoicePdf({
                                                                  invoice:
                                                                      registro.id,
                                                                  formato: 'a4',
                                                              })
                                                            : notePdf({
                                                                  note: registro.id,
                                                                  formato: 'a4',
                                                              })
                                                        ).url
                                                    }
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                >
                                                    <Printer className="size-4" />
                                                </a>
                                            </IconActionButton>
                                            {registro.puede_anular && (
                                                <IconActionButton
                                                    asChild
                                                    icon={Ban}
                                                    label="Anular"
                                                    variant="outline"
                                                >
                                                    <a href={voidIndex().url}>
                                                        <Ban className="size-4" />
                                                    </a>
                                                </IconActionButton>
                                            )}
                                        </div>
                                    </TableCell>
                                </TableRow>
                            ))}
                            {registros.data.length === 0 && (
                                <TableRow>
                                    <TableCell
                                        colSpan={11}
                                        className="text-muted-foreground text-center"
                                    >
                                        No hay registros para los filtros
                                        seleccionados.
                                    </TableCell>
                                </TableRow>
                            )}
                        </TableBody>
                    </Table>
                </div>

                <Pagination paginator={registros} />
            </div>
        </>
    );
}

ContableReporte.layout = {
    breadcrumbs: [{ title: 'Reporte contable', href: contableReport() }],
};

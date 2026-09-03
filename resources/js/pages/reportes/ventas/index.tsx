import { Head, router } from '@inertiajs/react';
import { FileSpreadsheet, Filter } from 'lucide-react';
import { FormEvent, useState } from 'react';
import Heading from '@/components/heading';
import { IconActionButton } from '@/components/icon-action-button';
import Pagination from '@/components/pagination';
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
import { ventas as ventasReport } from '@/routes/reportes';
import { exportMethod as exportVentasReport } from '@/routes/reportes/ventas';
import type { Paginated } from '@/types/pagination';
import type { ReporteSucursal, VentaLinea } from '@/types/reportes';

type Filters = { mes: string; sucursal_id: string; origen: string };

type Totales = {
    lineas: number;
    documentos: number;
    base: number;
    igv: number;
    ventas: number;
};

type Props = {
    lineas: Paginated<VentaLinea>;
    totales: Totales;
    sucursales: ReporteSucursal[];
    isGlobalAdmin: boolean;
    filters: Filters;
};

const ALL = 'TODOS';

const ORIGENES = [
    { value: 'todos', label: 'Comprobantes y notas' },
    { value: 'invoices', label: 'Solo comprobantes' },
    { value: 'notes', label: 'Solo notas de crédito' },
];

function money(value: number) {
    return `S/ ${value.toFixed(2)}`;
}

export default function VentasReporte({
    lineas,
    totales,
    sucursales,
    isGlobalAdmin,
    filters,
}: Props) {
    const [mes, setMes] = useState(filters.mes);
    const [sucursalId, setSucursalId] = useState(filters.sucursal_id || ALL);
    const [origen, setOrigen] = useState(filters.origen);

    function currentFilters() {
        return {
            mes,
            sucursal_id: sucursalId === ALL ? '' : sucursalId,
            origen,
        };
    }

    function submitFilters(e: FormEvent) {
        e.preventDefault();
        router.get(ventasReport().url, currentFilters(), {
            preserveState: true,
            replace: true,
        });
    }

    return (
        <>
            <Head title="Registro de ventas" />

            <div className="space-y-6 p-4">
                <Heading
                    title="Registro de ventas"
                    description="Registro mensual de ventas (formato PLE/SUNAT) a nivel de línea de detalle."
                />

                <form
                    onSubmit={submitFilters}
                    className="flex flex-wrap items-end gap-2"
                >
                    <div className="grid gap-1.5">
                        <span className="text-muted-foreground text-xs">
                            Mes
                        </span>
                        <Input
                            type="month"
                            value={mes}
                            onChange={(e) => setMes(e.target.value)}
                            className="max-w-40"
                        />
                    </div>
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
                            Origen
                        </span>
                        <Select value={origen} onValueChange={setOrigen}>
                            <SelectTrigger className="w-56">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                {ORIGENES.map((o) => (
                                    <SelectItem key={o.value} value={o.value}>
                                        {o.label}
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
                                exportVentasReport({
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

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-muted-foreground text-sm font-medium">
                                Líneas
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="text-2xl font-semibold">
                            {totales.lineas}
                        </CardContent>
                    </Card>
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-muted-foreground text-sm font-medium">
                                Documentos
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="text-2xl font-semibold">
                            {totales.documentos}
                        </CardContent>
                    </Card>
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-muted-foreground text-sm font-medium">
                                Base gravada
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
                                <TableHead>Fecha emisión</TableHead>
                                <TableHead>Tipo (SUNAT)</TableHead>
                                <TableHead>Serie-número</TableHead>
                                <TableHead>Cliente</TableHead>
                                <TableHead>Artículo</TableHead>
                                <TableHead className="text-right">
                                    Cant.
                                </TableHead>
                                <TableHead className="text-right">
                                    Base gravada
                                </TableHead>
                                <TableHead className="text-right">
                                    Exonerada
                                </TableHead>
                                <TableHead className="text-right">
                                    Inafecta
                                </TableHead>
                                <TableHead className="text-right">
                                    ISC
                                </TableHead>
                                <TableHead className="text-right">
                                    IGV
                                </TableHead>
                                <TableHead className="text-right">
                                    Otros trib.
                                </TableHead>
                                <TableHead className="text-right">
                                    Importe total
                                </TableHead>
                                <TableHead>Doc. referencia</TableHead>
                                <TableHead>Forma de pago</TableHead>
                                <TableHead>Estado SUNAT</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {lineas.data.map((linea, index) => (
                                <TableRow
                                    key={`${linea.document_key}-${index}`}
                                >
                                    <TableCell>{linea.fecha_emision}</TableCell>
                                    <TableCell>
                                        {linea.tipo_doc_sunat}
                                    </TableCell>
                                    <TableCell>
                                        {linea.serie}-{linea.numero}
                                    </TableCell>
                                    <TableCell>
                                        {linea.cliente_nombre ?? '—'}
                                    </TableCell>
                                    <TableCell>
                                        {linea.articulo || '—'}
                                    </TableCell>
                                    <TableCell className="text-right">
                                        {linea.cantidad}
                                    </TableCell>
                                    <TableCell className="text-right">
                                        {money(linea.base_gravada)}
                                    </TableCell>
                                    <TableCell className="text-right">
                                        {money(linea.exonerada)}
                                    </TableCell>
                                    <TableCell className="text-right">
                                        {money(linea.inafecta)}
                                    </TableCell>
                                    <TableCell className="text-right">
                                        {money(linea.isc)}
                                    </TableCell>
                                    <TableCell className="text-right">
                                        {money(linea.igv)}
                                    </TableCell>
                                    <TableCell className="text-right">
                                        {money(linea.otros_tributos)}
                                    </TableCell>
                                    <TableCell className="text-right font-medium">
                                        {money(linea.importe_total)}
                                    </TableCell>
                                    <TableCell>
                                        {linea.ref_serie
                                            ? `${linea.ref_serie}-${linea.ref_numero}`
                                            : '—'}
                                    </TableCell>
                                    <TableCell>{linea.forma_pago}</TableCell>
                                    <TableCell>
                                        {linea.descripcion_estado_sunat}
                                    </TableCell>
                                </TableRow>
                            ))}
                            {lineas.data.length === 0 && (
                                <TableRow>
                                    <TableCell
                                        colSpan={16}
                                        className="text-muted-foreground text-center"
                                    >
                                        No hay líneas de venta para el mes
                                        seleccionado.
                                    </TableCell>
                                </TableRow>
                            )}
                        </TableBody>
                    </Table>
                </div>

                <Pagination paginator={lineas} />
            </div>
        </>
    );
}

VentasReporte.layout = {
    breadcrumbs: [{ title: 'Registro de ventas', href: ventasReport() }],
};

import { Head, Link, router } from '@inertiajs/react';
import { Eye, FileSpreadsheet, Filter, Receipt } from 'lucide-react';
import { FormEvent, useState } from 'react';
import Heading from '@/components/heading';
import { IconActionButton } from '@/components/icon-action-button';
import Pagination from '@/components/pagination';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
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
import { encomiendas as encomiendasReport } from '@/routes/reportes';
import { exportMethod as exportEncomiendasReport } from '@/routes/reportes/encomiendas';
import { create as createInvoice } from '@/routes/facturacion/invoices';
import {
    declaracion as declaracionPdf,
    sticker as stickerPdf,
} from '@/routes/pdf';
import type { Encomienda } from '@/types/package';
import type { Paginated } from '@/types/pagination';
import type { ReporteSucursal } from '@/types/reportes';

type Filters = {
    search: string;
    desde: string;
    hasta: string;
    estado_encomienda: string;
    estado_pago: string;
    metodo_pago: string;
    tipo_comprobante: string;
    sucursal_id: string;
};

type Props = {
    encomiendas: Paginated<Encomienda>;
    sucursales: ReporteSucursal[];
    isGlobalAdmin: boolean;
    estados: string[];
    estadosPago: string[];
    metodosPago: string[];
    tiposComprobante: string[];
    filters: Filters;
};

function money(value: string | number) {
    return `S/ ${Number(value).toFixed(2)}`;
}

function estadoVariant(estado: string): 'default' | 'secondary' | 'outline' {
    if (estado === 'ENTREGADO') return 'default';
    if (estado === 'RETORNADO') return 'outline';
    return 'secondary';
}

const ALL = 'TODOS';

export default function EncomiendasReporte({
    encomiendas,
    sucursales,
    isGlobalAdmin,
    estados,
    estadosPago,
    metodosPago,
    tiposComprobante,
    filters,
}: Props) {
    const [search, setSearch] = useState(filters.search ?? '');
    const [desde, setDesde] = useState(filters.desde ?? '');
    const [hasta, setHasta] = useState(filters.hasta ?? '');
    const [estadoEncomienda, setEstadoEncomienda] = useState(
        filters.estado_encomienda || ALL,
    );
    const [estadoPago, setEstadoPago] = useState(filters.estado_pago || ALL);
    const [metodoPago, setMetodoPago] = useState(filters.metodo_pago || ALL);
    const [tipoComprobante, setTipoComprobante] = useState(
        filters.tipo_comprobante || ALL,
    );
    const [sucursalId, setSucursalId] = useState(filters.sucursal_id || ALL);
    const [detail, setDetail] = useState<Encomienda | null>(null);

    function currentFilters() {
        return {
            search,
            desde,
            hasta,
            estado_encomienda: estadoEncomienda === ALL ? '' : estadoEncomienda,
            estado_pago: estadoPago === ALL ? '' : estadoPago,
            metodo_pago: metodoPago === ALL ? '' : metodoPago,
            tipo_comprobante: tipoComprobante === ALL ? '' : tipoComprobante,
            sucursal_id: sucursalId === ALL ? '' : sucursalId,
        };
    }

    function submitFilters(e: FormEvent) {
        e.preventDefault();
        router.get(encomiendasReport().url, currentFilters(), {
            preserveState: true,
            replace: true,
        });
    }

    return (
        <>
            <Head title="Reporte de encomiendas" />

            <div className="space-y-6 p-4">
                <Heading
                    title="Reporte de encomiendas"
                    description="Detalle filtrable de encomiendas, con acceso directo a la emisión de boleta/factura."
                />

                <form
                    onSubmit={submitFilters}
                    className="flex flex-wrap items-end gap-2"
                >
                    <div className="grid gap-1.5">
                        <span className="text-muted-foreground text-xs">
                            Buscar
                        </span>
                        <Input
                            placeholder="Código, remitente o destinatario"
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            className="max-w-xs"
                        />
                    </div>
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
                            Estado
                        </span>
                        <Select
                            value={estadoEncomienda}
                            onValueChange={setEstadoEncomienda}
                        >
                            <SelectTrigger className="w-36">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value={ALL}>Todos</SelectItem>
                                {estados.map((e) => (
                                    <SelectItem key={e} value={e}>
                                        {e}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </div>
                    <div className="grid gap-1.5">
                        <span className="text-muted-foreground text-xs">
                            Estado de pago
                        </span>
                        <Select
                            value={estadoPago}
                            onValueChange={setEstadoPago}
                        >
                            <SelectTrigger className="w-36">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value={ALL}>Todos</SelectItem>
                                {estadosPago.map((e) => (
                                    <SelectItem key={e} value={e}>
                                        {e}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </div>
                    <div className="grid gap-1.5">
                        <span className="text-muted-foreground text-xs">
                            Método de pago
                        </span>
                        <Select
                            value={metodoPago}
                            onValueChange={setMetodoPago}
                        >
                            <SelectTrigger className="w-36">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value={ALL}>Todos</SelectItem>
                                {metodosPago.map((m) => (
                                    <SelectItem key={m} value={m}>
                                        {m}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </div>
                    <div className="grid gap-1.5">
                        <span className="text-muted-foreground text-xs">
                            Comprobante
                        </span>
                        <Select
                            value={tipoComprobante}
                            onValueChange={setTipoComprobante}
                        >
                            <SelectTrigger className="w-36">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value={ALL}>Todos</SelectItem>
                                {tiposComprobante.map((t) => (
                                    <SelectItem key={t} value={t}>
                                        {t}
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
                                exportEncomiendasReport({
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

                <div className="overflow-x-auto rounded-lg border">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Código</TableHead>
                                <TableHead>Fecha</TableHead>
                                <TableHead>Remitente</TableHead>
                                <TableHead>Destinatario</TableHead>
                                <TableHead>Ruta</TableHead>
                                <TableHead>Estado</TableHead>
                                <TableHead>Comprobante</TableHead>
                                <TableHead className="text-right">
                                    Monto
                                </TableHead>
                                <TableHead className="text-right">
                                    Acciones
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {encomiendas.data.map((encomienda) => (
                                <TableRow key={encomienda.id}>
                                    <TableCell className="font-medium">
                                        {encomienda.code}
                                    </TableCell>
                                    <TableCell>
                                        {encomienda.fecha_creacion?.slice(
                                            0,
                                            10,
                                        )}
                                    </TableCell>
                                    <TableCell>
                                        {encomienda.remitente?.name}
                                    </TableCell>
                                    <TableCell>
                                        {encomienda.destinatario?.name}
                                    </TableCell>
                                    <TableCell>
                                        {encomienda.sucursal_remitente?.code} →{' '}
                                        {encomienda.sucursal_destinatario?.code}
                                    </TableCell>
                                    <TableCell>
                                        <Badge
                                            variant={estadoVariant(
                                                encomienda.estado_encomienda,
                                            )}
                                        >
                                            {encomienda.estado_encomienda}
                                        </Badge>
                                    </TableCell>
                                    <TableCell>
                                        {encomienda.tipo_comprobante}
                                    </TableCell>
                                    <TableCell className="text-right">
                                        {money(encomienda.monto)}
                                    </TableCell>
                                    <TableCell className="text-right">
                                        <div className="flex flex-wrap justify-end gap-1">
                                            <IconActionButton
                                                icon={Eye}
                                                label="Ver"
                                                variant="outline"
                                                onClick={() =>
                                                    setDetail(encomienda)
                                                }
                                            />
                                            {!encomienda.doc_factura && (
                                                <IconActionButton
                                                    asChild
                                                    icon={Receipt}
                                                    label="Emitir boleta/factura"
                                                    variant="secondary"
                                                >
                                                    <Link
                                                        href={
                                                            createInvoice({
                                                                query: {
                                                                    encomienda_id:
                                                                        encomienda.id,
                                                                },
                                                            }).url
                                                        }
                                                    >
                                                        <Receipt className="size-4" />
                                                    </Link>
                                                </IconActionButton>
                                            )}
                                        </div>
                                    </TableCell>
                                </TableRow>
                            ))}
                            {encomiendas.data.length === 0 && (
                                <TableRow>
                                    <TableCell
                                        colSpan={9}
                                        className="text-muted-foreground text-center"
                                    >
                                        No hay encomiendas para los filtros
                                        seleccionados.
                                    </TableCell>
                                </TableRow>
                            )}
                        </TableBody>
                    </Table>
                </div>

                <Pagination paginator={encomiendas} />
            </div>

            <Dialog
                open={detail !== null}
                onOpenChange={(open) => !open && setDetail(null)}
            >
                <DialogContent className="max-w-2xl">
                    <DialogHeader>
                        <DialogTitle>Encomienda {detail?.code}</DialogTitle>
                    </DialogHeader>

                    {detail && (
                        <div className="space-y-4 text-sm">
                            <div className="grid grid-cols-2 gap-4">
                                <div>
                                    <p className="font-semibold">Remitente</p>
                                    <p>{detail.remitente?.name}</p>
                                    <p className="text-muted-foreground">
                                        {detail.remitente?.address ?? '—'}
                                    </p>
                                </div>
                                <div>
                                    <p className="font-semibold">
                                        Destinatario
                                    </p>
                                    <p>{detail.destinatario?.name}</p>
                                    <p className="text-muted-foreground">
                                        {detail.destinatario?.address ?? '—'}
                                    </p>
                                </div>
                            </div>

                            <div className="grid grid-cols-3 gap-4">
                                <div>
                                    <p className="text-muted-foreground">
                                        Ruta
                                    </p>
                                    <p>
                                        {detail.sucursal_remitente?.name} →{' '}
                                        {detail.sucursal_destinatario?.name}
                                    </p>
                                </div>
                                <div>
                                    <p className="text-muted-foreground">
                                        Estado
                                    </p>
                                    <Badge
                                        variant={estadoVariant(
                                            detail.estado_encomienda,
                                        )}
                                    >
                                        {detail.estado_encomienda}
                                    </Badge>
                                </div>
                                <div>
                                    <p className="text-muted-foreground">
                                        Estado de pago
                                    </p>
                                    <p>
                                        {detail.estado_pago} ({detail.tipo_pago}
                                        )
                                    </p>
                                </div>
                            </div>

                            <div>
                                <p className="mb-2 font-semibold">Paquetes</p>
                                <Table>
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead>Cantidad</TableHead>
                                            <TableHead>Unidad</TableHead>
                                            <TableHead>Descripción</TableHead>
                                            <TableHead className="text-right">
                                                Subtotal
                                            </TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {(detail.paquetes ?? []).map((p) => (
                                            <TableRow key={p.id}>
                                                <TableCell>
                                                    {p.cantidad}
                                                </TableCell>
                                                <TableCell>
                                                    {p.und_medida}
                                                </TableCell>
                                                <TableCell>
                                                    {p.description}
                                                </TableCell>
                                                <TableCell className="text-right">
                                                    {money(p.sub_total)}
                                                </TableCell>
                                            </TableRow>
                                        ))}
                                    </TableBody>
                                </Table>
                            </div>

                            <div className="grid grid-cols-3 gap-4">
                                <div>
                                    <p className="text-muted-foreground">
                                        Ticket
                                    </p>
                                    <p>
                                        {detail.ticket
                                            ? `${detail.ticket.serie}-${detail.ticket.correlativo}`
                                            : '—'}
                                    </p>
                                </div>
                                <div>
                                    <p className="text-muted-foreground">
                                        Comprobante SUNAT
                                    </p>
                                    <p>
                                        {detail.invoice
                                            ? `${detail.invoice.serie}-${detail.invoice.correlativo}`
                                            : '—'}
                                    </p>
                                </div>
                                <div>
                                    <p className="text-muted-foreground">
                                        Guía de remisión
                                    </p>
                                    <p>
                                        {detail.despatche
                                            ? `${detail.despatche.serie}-${detail.despatche.correlativo}`
                                            : '—'}
                                    </p>
                                </div>
                            </div>

                            <div className="flex flex-wrap gap-2">
                                <Button size="sm" variant="ghost" asChild>
                                    <a
                                        href={stickerPdf(detail.id).url}
                                        target="_blank"
                                        rel="noopener noreferrer"
                                    >
                                        Sticker
                                    </a>
                                </Button>
                                <Button size="sm" variant="ghost" asChild>
                                    <a
                                        href={declaracionPdf(detail.id).url}
                                        target="_blank"
                                        rel="noopener noreferrer"
                                    >
                                        Declaración
                                    </a>
                                </Button>
                            </div>
                        </div>
                    )}
                </DialogContent>
            </Dialog>
        </>
    );
}

EncomiendasReporte.layout = {
    breadcrumbs: [
        { title: 'Reporte de encomiendas', href: encomiendasReport() },
    ],
};

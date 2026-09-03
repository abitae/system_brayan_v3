import { Head, router } from '@inertiajs/react';
import { Eye, FileText, Filter, Tag } from 'lucide-react';
import { FormEvent, useState } from 'react';
import Heading from '@/components/heading';
import { IconActionButton } from '@/components/icon-action-button';
import Pagination from '@/components/pagination';
import { Badge } from '@/components/ui/badge';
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
import { historial } from '@/routes/encomiendas';
import {
    declaracion as declaracionPdf,
    sticker as stickerPdf,
} from '@/routes/pdf';
import type { Encomienda } from '@/types/package';
import type { Paginated } from '@/types/pagination';

type Props = {
    encomiendas: Paginated<Encomienda>;
    filters: { search: string; fecha: string; estado: string };
};

const ESTADOS = ['REGISTRADO', 'ENVIADO', 'RECIBIDO', 'ENTREGADO', 'RETORNADO'];

function money(value: string | number) {
    return `S/ ${Number(value).toFixed(2)}`;
}

function estadoVariant(estado: string): 'default' | 'secondary' | 'outline' {
    if (estado === 'ENTREGADO') return 'default';
    if (estado === 'RETORNADO') return 'outline';
    return 'secondary';
}

export default function EncomiendasHistorial({ encomiendas, filters }: Props) {
    const [search, setSearch] = useState(filters.search ?? '');
    const [fecha, setFecha] = useState(filters.fecha ?? '');
    const [estado, setEstado] = useState(filters.estado ?? 'TODOS');
    const [detail, setDetail] = useState<Encomienda | null>(null);

    function submitFilters(e: FormEvent) {
        e.preventDefault();
        router.get(
            historial().url,
            { search, fecha, estado: estado === 'TODOS' ? '' : estado },
            { preserveState: true, replace: true },
        );
    }

    return (
        <>
            <Head title="Historial de encomiendas" />

            <div className="space-y-6 p-4">
                <Heading
                    title="Historial de encomiendas"
                    description="Encomiendas registradas por su sucursal (origen o destino), en cualquier estado del ciclo de vida."
                />

                <form
                    onSubmit={submitFilters}
                    className="flex flex-wrap items-center gap-2"
                >
                    <Input
                        placeholder="Buscar por código, remitente o destinatario"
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
                    <Select value={estado} onValueChange={setEstado}>
                        <SelectTrigger className="max-w-48">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="TODOS">
                                Todos los estados
                            </SelectItem>
                            {ESTADOS.map((e) => (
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
                </form>

                <div className="overflow-hidden rounded-lg border">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Código</TableHead>
                                <TableHead>Remitente</TableHead>
                                <TableHead>Destinatario</TableHead>
                                <TableHead>Ruta</TableHead>
                                <TableHead>Estado</TableHead>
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
                                            <IconActionButton
                                                asChild
                                                icon={Tag}
                                                label="Sticker"
                                                variant="ghost"
                                            >
                                                <a
                                                    href={
                                                        stickerPdf(
                                                            encomienda.id,
                                                        ).url
                                                    }
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                >
                                                    <Tag className="size-4" />
                                                </a>
                                            </IconActionButton>
                                            <IconActionButton
                                                asChild
                                                icon={FileText}
                                                label="Declaración"
                                                variant="ghost"
                                            >
                                                <a
                                                    href={
                                                        declaracionPdf(
                                                            encomienda.id,
                                                        ).url
                                                    }
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                >
                                                    <FileText className="size-4" />
                                                </a>
                                            </IconActionButton>
                                        </div>
                                    </TableCell>
                                </TableRow>
                            ))}
                            {encomiendas.data.length === 0 && (
                                <TableRow>
                                    <TableCell
                                        colSpan={7}
                                        className="text-muted-foreground text-center"
                                    >
                                        No hay encomiendas registradas.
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
                                        Modalidad
                                    </p>
                                    <p>
                                        {detail.isHome
                                            ? 'Domicilio'
                                            : 'Agencia'}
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
                                        Comprobante
                                    </p>
                                    <p>{detail.tipo_comprobante}</p>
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
                                <div>
                                    <p className="text-muted-foreground">
                                        Total
                                    </p>
                                    <p className="font-semibold">
                                        {money(detail.monto)}
                                    </p>
                                </div>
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

                            {detail.glosa && (
                                <div>
                                    <p className="text-muted-foreground">
                                        Glosa
                                    </p>
                                    <p>{detail.glosa}</p>
                                </div>
                            )}
                            {detail.observation && (
                                <div>
                                    <p className="text-muted-foreground">
                                        Observación
                                    </p>
                                    <p>{detail.observation}</p>
                                </div>
                            )}
                        </div>
                    )}
                </DialogContent>
            </Dialog>
        </>
    );
}

EncomiendasHistorial.layout = {
    breadcrumbs: [{ title: 'Historial de encomiendas', href: historial() }],
};

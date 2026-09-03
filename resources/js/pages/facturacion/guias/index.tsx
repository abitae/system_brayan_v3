import { Head, Link, router, usePage } from '@inertiajs/react';
import { FormEvent, useState } from 'react';
import SunatStatusDialog from '@/components/facturacion/sunat-status-dialog';
import Heading from '@/components/heading';
import Pagination from '@/components/pagination';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import {
    create,
    index,
    sendBatch,
    show,
    send,
    refreshStatus,
    cdr as cdrRoute,
    xml as xmlRoute,
    exportMethod as exportDespatches,
} from '@/routes/facturacion/despatches';
import { despatche as despatchePdf } from '@/routes/pdf';
import type { Despatche } from '@/types/facturacion';
import type { Paginated } from '@/types/pagination';

type Props = {
    despatches: Paginated<Despatche>;
    filters: { search: string; fecha: string };
};

function estadoVariant(
    despatche: Despatche,
): 'default' | 'secondary' | 'destructive' | 'outline' {
    if (despatche.errorMessage) return 'destructive';
    if (despatche.cdr_code === '0') return 'default';
    if (despatche.cdr_code) return 'outline';
    if (despatche.ticket) return 'secondary';
    return 'secondary';
}

export default function DespatchesIndex({ despatches, filters }: Props) {
    const { auth } = usePage().props;
    const permissions = auth.user?.permissions ?? [];
    const canSunat = permissions.includes('facturacion.sunat');
    const [search, setSearch] = useState(filters.search ?? '');
    const [fecha, setFecha] = useState(filters.fecha ?? '');
    const [desde, setDesde] = useState('');
    const [hasta, setHasta] = useState('');
    const [statusOpen, setStatusOpen] = useState(false);
    const [selected, setSelected] = useState<Despatche | null>(null);
    const [working, setWorking] = useState<number | null>(null);

    function submitFilters(e: FormEvent) {
        e.preventDefault();
        router.get(
            index().url,
            { search, fecha },
            { preserveState: true, replace: true },
        );
    }

    function submitBatch(e: FormEvent) {
        e.preventDefault();
        router.post(
            sendBatch({ query: { desde, hasta } }).url,
            {},
            { preserveScroll: true },
        );
    }

    function sendToSunat(despatche: Despatche) {
        setWorking(despatche.id);
        router.post(
            send(despatche.id).url,
            {},
            { preserveScroll: true, onFinish: () => setWorking(null) },
        );
    }

    function updateStatus(despatche: Despatche) {
        setWorking(despatche.id);
        router.post(
            refreshStatus(despatche.id).url,
            {},
            { preserveScroll: true, onFinish: () => setWorking(null) },
        );
    }

    function openStatus(despatche: Despatche) {
        setSelected(despatche);
        setStatusOpen(true);
    }

    return (
        <>
            <Head title="Guías de remisión" />

            <div className="space-y-6 p-4">
                <div className="flex items-center justify-between">
                    <Heading
                        title="Guías de remisión transportista"
                        description="Guías emitidas para el traslado de encomiendas. El envío a SUNAT es asíncrono (API GRE): se obtiene un ticket y luego se consulta el estado."
                    />
                    {permissions.includes('facturacion.despache') && (
                        <Button asChild>
                            <Link href={create()}>Nueva guía</Link>
                        </Button>
                    )}
                </div>

                <form
                    onSubmit={submitFilters}
                    className="flex flex-wrap items-center gap-2"
                >
                    <Input
                        placeholder="Buscar por serie, correlativo o remitente"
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
                    <Button type="submit" variant="outline">
                        Filtrar
                    </Button>
                    <Button type="button" variant="secondary" asChild>
                        <a
                            href={
                                exportDespatches({ query: { search, fecha } })
                                    .url
                            }
                            target="_blank"
                            rel="noopener noreferrer"
                        >
                            Exportar a Excel
                        </a>
                    </Button>
                </form>

                {canSunat && (
                    <form
                        onSubmit={submitBatch}
                        className="flex flex-wrap items-end gap-2 rounded-lg border p-3"
                    >
                        <div className="flex flex-col gap-1">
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
                        <div className="flex flex-col gap-1">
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
                        <Button type="submit" variant="secondary">
                            Enviar / actualizar pendientes del rango
                        </Button>
                    </form>
                )}

                <div className="overflow-x-auto rounded-lg border">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Serie-Correlativo</TableHead>
                                <TableHead>Fecha</TableHead>
                                <TableHead>Remitente</TableHead>
                                <TableHead>Destinatario</TableHead>
                                <TableHead>Estado</TableHead>
                                <TableHead className="text-right">
                                    Acciones
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {despatches.data.map((despatche) => (
                                <TableRow key={despatche.id}>
                                    <TableCell>
                                        {despatche.serie}-
                                        {despatche.correlativo}
                                    </TableCell>
                                    <TableCell>
                                        {despatche.fechaEmision}
                                    </TableCell>
                                    <TableCell>
                                        {despatche.remitente?.name ?? '—'}
                                    </TableCell>
                                    <TableCell>
                                        {despatche.destinatario?.name ?? '—'}
                                    </TableCell>
                                    <TableCell>
                                        <Badge
                                            variant={estadoVariant(despatche)}
                                        >
                                            {despatche.estado ?? 'Pendiente'}
                                        </Badge>
                                    </TableCell>
                                    <TableCell className="text-right">
                                        <div className="flex flex-wrap justify-end gap-2">
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                asChild
                                            >
                                                <Link href={show(despatche.id)}>
                                                    Ver
                                                </Link>
                                            </Button>
                                            <Button
                                                size="sm"
                                                variant="ghost"
                                                asChild
                                            >
                                                <a
                                                    href={
                                                        despatchePdf({
                                                            despatche:
                                                                despatche.id,
                                                            formato: '80mm',
                                                        }).url
                                                    }
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                >
                                                    PDF 80mm
                                                </a>
                                            </Button>
                                            <Button
                                                size="sm"
                                                variant="ghost"
                                                asChild
                                            >
                                                <a
                                                    href={
                                                        despatchePdf({
                                                            despatche:
                                                                despatche.id,
                                                            formato: 'a4',
                                                        }).url
                                                    }
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                >
                                                    PDF A4
                                                </a>
                                            </Button>
                                            {canSunat && !despatche.ticket && (
                                                <Button
                                                    size="sm"
                                                    variant="outline"
                                                    disabled={
                                                        working === despatche.id
                                                    }
                                                    onClick={() =>
                                                        sendToSunat(despatche)
                                                    }
                                                >
                                                    Enviar a SUNAT
                                                </Button>
                                            )}
                                            {canSunat &&
                                                despatche.ticket &&
                                                !despatche.cdr_code && (
                                                    <Button
                                                        size="sm"
                                                        variant="outline"
                                                        disabled={
                                                            working ===
                                                            despatche.id
                                                        }
                                                        onClick={() =>
                                                            updateStatus(
                                                                despatche,
                                                            )
                                                        }
                                                    >
                                                        Actualizar estado
                                                    </Button>
                                                )}
                                            {canSunat && (
                                                <Button
                                                    size="sm"
                                                    variant="ghost"
                                                    onClick={() =>
                                                        openStatus(despatche)
                                                    }
                                                >
                                                    Estado
                                                </Button>
                                            )}
                                            {canSunat && despatche.xml_path && (
                                                <Button
                                                    size="sm"
                                                    variant="ghost"
                                                    asChild
                                                >
                                                    <a
                                                        href={
                                                            xmlRoute(
                                                                despatche.id,
                                                            ).url
                                                        }
                                                    >
                                                        XML
                                                    </a>
                                                </Button>
                                            )}
                                            {canSunat && despatche.cdr_path && (
                                                <Button
                                                    size="sm"
                                                    variant="ghost"
                                                    asChild
                                                >
                                                    <a
                                                        href={
                                                            cdrRoute(
                                                                despatche.id,
                                                            ).url
                                                        }
                                                    >
                                                        CDR
                                                    </a>
                                                </Button>
                                            )}
                                        </div>
                                    </TableCell>
                                </TableRow>
                            ))}
                            {despatches.data.length === 0 && (
                                <TableRow>
                                    <TableCell
                                        colSpan={6}
                                        className="text-muted-foreground text-center"
                                    >
                                        No hay guías de remisión registradas.
                                    </TableCell>
                                </TableRow>
                            )}
                        </TableBody>
                    </Table>
                </div>

                <Pagination paginator={despatches} />
            </div>

            <SunatStatusDialog
                open={statusOpen}
                onOpenChange={setStatusOpen}
                title={
                    selected
                        ? `Estado SUNAT — ${selected.serie}-${selected.correlativo}`
                        : 'Estado SUNAT'
                }
                document={selected}
                extra={
                    selected
                        ? [{ label: 'Ticket', value: selected.ticket }]
                        : []
                }
            />
        </>
    );
}

DespatchesIndex.layout = {
    breadcrumbs: [{ title: 'Guías de remisión', href: index() }],
};

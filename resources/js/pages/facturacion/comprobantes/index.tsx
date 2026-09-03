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
    cdr as cdrRoute,
    xml as xmlRoute,
    exportMethod as exportInvoices,
} from '@/routes/facturacion/invoices';
import { invoice as invoicePdf } from '@/routes/pdf';
import type { Invoice } from '@/types/facturacion';
import type { Paginated } from '@/types/pagination';

type Props = {
    invoices: Paginated<Invoice>;
    filters: { search: string; fecha: string; forma_pago: string };
};

function formatMoney(value: string | number) {
    return `S/ ${Number(value).toFixed(2)}`;
}

function tipoDocLabel(tipoDoc: string) {
    return tipoDoc === '01' ? 'Factura' : 'Boleta';
}

function estadoVariant(
    invoice: Invoice,
): 'default' | 'secondary' | 'destructive' | 'outline' {
    if (invoice.estado === 'ANULADO') return 'destructive';
    if (invoice.errorMessage) return 'destructive';
    if (invoice.cdr_code === '0') return 'default';
    if (invoice.cdr_code) return 'outline';
    return 'secondary';
}

export default function InvoicesIndex({ invoices, filters }: Props) {
    const { auth } = usePage().props;
    const permissions = auth.user?.permissions ?? [];
    const canSunat = permissions.includes('facturacion.sunat');
    const [search, setSearch] = useState(filters.search ?? '');
    const [fecha, setFecha] = useState(filters.fecha ?? '');
    const [desde, setDesde] = useState('');
    const [hasta, setHasta] = useState('');
    const [statusOpen, setStatusOpen] = useState(false);
    const [selected, setSelected] = useState<Invoice | null>(null);
    const [sending, setSending] = useState<number | null>(null);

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

    function sendToSunat(invoice: Invoice) {
        setSending(invoice.id);
        router.post(
            send(invoice.id).url,
            {},
            { preserveScroll: true, onFinish: () => setSending(null) },
        );
    }

    function openStatus(invoice: Invoice) {
        setSelected(invoice);
        setStatusOpen(true);
    }

    return (
        <>
            <Head title="Comprobantes" />

            <div className="space-y-6 p-4">
                <div className="flex items-center justify-between">
                    <Heading
                        title="Comprobantes"
                        description="Boletas y facturas emitidas, con envío y consulta de estado ante SUNAT."
                    />
                    {permissions.includes('facturacion.create-invoice') && (
                        <Button asChild>
                            <Link href={create()}>Nuevo comprobante</Link>
                        </Button>
                    )}
                </div>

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
                    <Button type="submit" variant="outline">
                        Filtrar
                    </Button>
                    <Button type="button" variant="secondary" asChild>
                        <a
                            href={
                                exportInvoices({ query: { search, fecha } }).url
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
                            Enviar pendientes del rango a SUNAT
                        </Button>
                    </form>
                )}

                <div className="overflow-x-auto rounded-lg border">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Tipo</TableHead>
                                <TableHead>Serie-Correlativo</TableHead>
                                <TableHead>Fecha</TableHead>
                                <TableHead>Cliente</TableHead>
                                <TableHead>Estado</TableHead>
                                <TableHead className="text-right">
                                    Total
                                </TableHead>
                                <TableHead className="text-right">
                                    Acciones
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {invoices.data.map((invoice) => (
                                <TableRow key={invoice.id}>
                                    <TableCell>
                                        {tipoDocLabel(invoice.tipoDoc)}
                                    </TableCell>
                                    <TableCell>
                                        {invoice.serie}-{invoice.correlativo}
                                    </TableCell>
                                    <TableCell>
                                        {invoice.fechaEmision}
                                    </TableCell>
                                    <TableCell>
                                        {invoice.client?.name ?? '—'}
                                    </TableCell>
                                    <TableCell>
                                        <Badge variant={estadoVariant(invoice)}>
                                            {invoice.estado ?? 'Pendiente'}
                                        </Badge>
                                    </TableCell>
                                    <TableCell className="text-right">
                                        {formatMoney(invoice.mtoImpVenta)}
                                    </TableCell>
                                    <TableCell className="text-right">
                                        <div className="flex flex-wrap justify-end gap-2">
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                asChild
                                            >
                                                <Link href={show(invoice.id)}>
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
                                                        invoicePdf({
                                                            invoice: invoice.id,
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
                                                        invoicePdf({
                                                            invoice: invoice.id,
                                                            formato: 'a4',
                                                        }).url
                                                    }
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                >
                                                    PDF A4
                                                </a>
                                            </Button>
                                            {canSunat &&
                                                invoice.estado !==
                                                    'ANULADO' && (
                                                    <Button
                                                        size="sm"
                                                        variant="outline"
                                                        disabled={
                                                            sending ===
                                                            invoice.id
                                                        }
                                                        onClick={() =>
                                                            sendToSunat(invoice)
                                                        }
                                                    >
                                                        Enviar a SUNAT
                                                    </Button>
                                                )}
                                            {canSunat && (
                                                <Button
                                                    size="sm"
                                                    variant="ghost"
                                                    onClick={() =>
                                                        openStatus(invoice)
                                                    }
                                                >
                                                    Estado
                                                </Button>
                                            )}
                                            {canSunat && invoice.xml_path && (
                                                <Button
                                                    size="sm"
                                                    variant="ghost"
                                                    asChild
                                                >
                                                    <a
                                                        href={
                                                            xmlRoute(invoice.id)
                                                                .url
                                                        }
                                                    >
                                                        XML
                                                    </a>
                                                </Button>
                                            )}
                                            {canSunat && invoice.cdr_path && (
                                                <Button
                                                    size="sm"
                                                    variant="ghost"
                                                    asChild
                                                >
                                                    <a
                                                        href={
                                                            cdrRoute(invoice.id)
                                                                .url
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
                            {invoices.data.length === 0 && (
                                <TableRow>
                                    <TableCell
                                        colSpan={7}
                                        className="text-muted-foreground text-center"
                                    >
                                        No hay comprobantes registrados.
                                    </TableCell>
                                </TableRow>
                            )}
                        </TableBody>
                    </Table>
                </div>

                <Pagination paginator={invoices} />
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
            />
        </>
    );
}

InvoicesIndex.layout = {
    breadcrumbs: [{ title: 'Comprobantes', href: index() }],
};

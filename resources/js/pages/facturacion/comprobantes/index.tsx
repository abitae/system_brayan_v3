import { Head, Link, router, usePage } from '@inertiajs/react';
import { FormEvent, useState } from 'react';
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
import { create, index, show } from '@/routes/facturacion/invoices';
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

export default function InvoicesIndex({ invoices, filters }: Props) {
    const { auth } = usePage().props;
    const permissions = auth.user?.permissions ?? [];
    const [search, setSearch] = useState(filters.search ?? '');
    const [fecha, setFecha] = useState(filters.fecha ?? '');

    function submitFilters(e: FormEvent) {
        e.preventDefault();
        router.get(
            index().url,
            { search, fecha },
            { preserveState: true, replace: true },
        );
    }

    return (
        <>
            <Head title="Comprobantes" />

            <div className="space-y-6 p-4">
                <div className="flex items-center justify-between">
                    <Heading
                        title="Comprobantes"
                        description="Boletas y facturas emitidas. El envío a SUNAT (XML, CDR) se habilitará en la fase de integración."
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
                </form>

                <div className="overflow-hidden rounded-lg border">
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
                                        <Badge variant="secondary">
                                            {invoice.estado ?? 'Pendiente'}
                                        </Badge>
                                    </TableCell>
                                    <TableCell className="text-right">
                                        {formatMoney(invoice.mtoImpVenta)}
                                    </TableCell>
                                    <TableCell className="text-right">
                                        <Button
                                            size="sm"
                                            variant="outline"
                                            asChild
                                        >
                                            <Link href={show(invoice.id)}>
                                                Ver
                                            </Link>
                                        </Button>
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
        </>
    );
}

InvoicesIndex.layout = {
    breadcrumbs: [{ title: 'Comprobantes', href: index() }],
};

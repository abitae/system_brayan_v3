import { Head, router } from '@inertiajs/react';
import { FormEvent, useState } from 'react';
import Heading from '@/components/heading';
import Pagination from '@/components/pagination';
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
import { index } from '@/routes/facturacion/tickets';
import { ticket as ticketPdf } from '@/routes/pdf';
import type { Ticket } from '@/types/facturacion';
import type { Paginated } from '@/types/pagination';

type Props = {
    tickets: Paginated<Ticket>;
    filters: { search: string; fecha: string; forma_pago: string };
};

function formatMoney(value: string | number) {
    return `S/ ${Number(value).toFixed(2)}`;
}

export default function TicketsIndex({ tickets, filters }: Props) {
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
            <Head title="Tickets" />

            <div className="space-y-6 p-4">
                <Heading
                    title="Tickets"
                    description="Comprobantes internos generados automáticamente al registrar encomiendas. Este listado se completará al implementar el módulo de Encomiendas."
                />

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
                                <TableHead>Serie-Correlativo</TableHead>
                                <TableHead>Fecha</TableHead>
                                <TableHead>Cliente</TableHead>
                                <TableHead>Forma de pago</TableHead>
                                <TableHead className="text-right">
                                    Total
                                </TableHead>
                                <TableHead className="text-right">
                                    Imprimir
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {tickets.data.map((ticket) => (
                                <TableRow key={ticket.id}>
                                    <TableCell>
                                        {ticket.serie}-{ticket.correlativo}
                                    </TableCell>
                                    <TableCell>{ticket.fechaEmision}</TableCell>
                                    <TableCell>
                                        {ticket.client?.name ?? '—'}
                                    </TableCell>
                                    <TableCell>
                                        {ticket.formaPago_tipo}
                                    </TableCell>
                                    <TableCell className="text-right">
                                        {formatMoney(ticket.mtoImpVenta)}
                                    </TableCell>
                                    <TableCell className="text-right">
                                        <div className="flex justify-end gap-2">
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                asChild
                                            >
                                                <a
                                                    href={
                                                        ticketPdf({
                                                            ticket: ticket.id,
                                                            formato: '80mm',
                                                        }).url
                                                    }
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                >
                                                    80mm
                                                </a>
                                            </Button>
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                asChild
                                            >
                                                <a
                                                    href={
                                                        ticketPdf({
                                                            ticket: ticket.id,
                                                            formato: 'a4',
                                                        }).url
                                                    }
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                >
                                                    A4
                                                </a>
                                            </Button>
                                        </div>
                                    </TableCell>
                                </TableRow>
                            ))}
                            {tickets.data.length === 0 && (
                                <TableRow>
                                    <TableCell
                                        colSpan={6}
                                        className="text-muted-foreground text-center"
                                    >
                                        No hay tickets registrados todavía.
                                    </TableCell>
                                </TableRow>
                            )}
                        </TableBody>
                    </Table>
                </div>

                <Pagination paginator={tickets} />
            </div>
        </>
    );
}

TicketsIndex.layout = {
    breadcrumbs: [{ title: 'Tickets', href: index() }],
};

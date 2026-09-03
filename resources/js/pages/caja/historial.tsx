import { Head, Link } from '@inertiajs/react';
import { Eye, Printer } from 'lucide-react';
import Heading from '@/components/heading';
import { IconActionButton } from '@/components/icon-action-button';
import Pagination from '@/components/pagination';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { historial, index, show } from '@/routes/caja';
import { caja as cajaPdf } from '@/routes/pdf';
import type { Caja } from '@/types/caja';
import type { Paginated } from '@/types/pagination';

type Props = {
    cajas: Paginated<Caja>;
};

function formatMoney(value: string) {
    return `S/ ${Number(value).toFixed(2)}`;
}

export default function CajaHistorial({ cajas }: Props) {
    return (
        <>
            <Head title="Historial de caja" />

            <div className="space-y-6 p-4">
                <div className="flex items-center justify-between">
                    <Heading
                        title="Historial de caja"
                        description="Aperturas y cierres de caja registrados por usted."
                    />
                    <Button variant="outline" asChild>
                        <Link href={index()}>Volver a caja</Link>
                    </Button>
                </div>

                <div className="overflow-hidden rounded-lg border">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Estado</TableHead>
                                <TableHead>Apertura</TableHead>
                                <TableHead>Cierre</TableHead>
                                <TableHead className="text-right">
                                    Monto apertura
                                </TableHead>
                                <TableHead className="text-right">
                                    Monto cierre
                                </TableHead>
                                <TableHead className="text-right">
                                    Acciones
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {cajas.data.map((caja) => (
                                <TableRow key={caja.id}>
                                    <TableCell>
                                        <Badge
                                            variant={
                                                caja.isActive
                                                    ? 'default'
                                                    : 'secondary'
                                            }
                                        >
                                            {caja.isActive
                                                ? 'Abierta'
                                                : 'Cerrada'}
                                        </Badge>
                                    </TableCell>
                                    <TableCell>
                                        {caja.created_at
                                            ? new Date(
                                                  caja.created_at,
                                              ).toLocaleString()
                                            : '—'}
                                    </TableCell>
                                    <TableCell>
                                        {!caja.isActive && caja.updated_at
                                            ? new Date(
                                                  caja.updated_at,
                                              ).toLocaleString()
                                            : '—'}
                                    </TableCell>
                                    <TableCell className="text-right">
                                        {formatMoney(caja.monto_apertura)}
                                    </TableCell>
                                    <TableCell className="text-right">
                                        {formatMoney(caja.monto_cierre)}
                                    </TableCell>
                                    <TableCell className="text-right">
                                        <div className="flex flex-wrap justify-end gap-1">
                                            <IconActionButton
                                                asChild
                                                icon={Eye}
                                                label="Ver detalle"
                                                variant="outline"
                                            >
                                                <Link href={show(caja.id)}>
                                                    <Eye className="size-4" />
                                                </Link>
                                            </IconActionButton>
                                            <IconActionButton
                                                asChild
                                                icon={Printer}
                                                label="Imprimir"
                                                variant="ghost"
                                            >
                                                <a
                                                    href={cajaPdf(caja.id).url}
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                >
                                                    <Printer className="size-4" />
                                                </a>
                                            </IconActionButton>
                                        </div>
                                    </TableCell>
                                </TableRow>
                            ))}
                            {cajas.data.length === 0 && (
                                <TableRow>
                                    <TableCell
                                        colSpan={6}
                                        className="text-muted-foreground text-center"
                                    >
                                        No hay cajas registradas.
                                    </TableCell>
                                </TableRow>
                            )}
                        </TableBody>
                    </Table>
                </div>

                <Pagination paginator={cajas} />
            </div>
        </>
    );
}

CajaHistorial.layout = {
    breadcrumbs: [
        { title: 'Caja', href: index() },
        { title: 'Historial', href: historial() },
    ],
};

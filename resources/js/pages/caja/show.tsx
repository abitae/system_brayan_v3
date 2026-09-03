import { Head, Link } from '@inertiajs/react';
import { Printer } from 'lucide-react';
import Heading from '@/components/heading';
import { IconActionButton } from '@/components/icon-action-button';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { historial, index } from '@/routes/caja';
import { caja as cajaPdf } from '@/routes/pdf';
import type { Caja, CajaStats } from '@/types/caja';

type Props = {
    caja: Caja;
    stats: CajaStats;
};

function formatMoney(value: number | string) {
    return `S/ ${Number(value).toFixed(2)}`;
}

export default function CajaShow({ caja, stats }: Props) {
    const movimientos = [
        ...(caja.entries ?? []).map((entry) => ({
            id: `entry-${entry.id}`,
            tipo: 'Ingreso' as const,
            categoria: entry.tipo_entry,
            description: entry.description,
            metodo_pago: entry.metodo_pago,
            monto: Number(entry.monto_entry),
            created_at: entry.created_at,
        })),
        ...(caja.exits ?? []).map((exit) => ({
            id: `exit-${exit.id}`,
            tipo: 'Egreso' as const,
            categoria: exit.tipo_exit,
            description: exit.description,
            metodo_pago: exit.metodo_pago,
            monto: Number(exit.monto_exit),
            created_at: exit.created_at,
        })),
    ].sort((a, b) => (b.created_at ?? '').localeCompare(a.created_at ?? ''));

    return (
        <>
            <Head title={`Caja #${caja.id}`} />

            <div className="space-y-6 p-4">
                <div className="flex items-center justify-between">
                    <Heading
                        title={`Caja #${caja.id}`}
                        description={
                            caja.isActive
                                ? 'Caja actualmente abierta.'
                                : 'Caja cerrada.'
                        }
                    />
                    <div className="flex gap-2">
                        <IconActionButton
                            asChild
                            icon={Printer}
                            label="Imprimir reporte"
                            variant="outline"
                        >
                            <a
                                href={cajaPdf(caja.id).url}
                                target="_blank"
                                rel="noopener noreferrer"
                            >
                                <Printer className="size-4" />
                            </a>
                        </IconActionButton>
                        <Button variant="outline" asChild>
                            <Link href={historial()}>Volver al historial</Link>
                        </Button>
                    </div>
                </div>

                <div className="grid grid-cols-2 gap-4 md:grid-cols-4">
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-muted-foreground text-sm font-normal">
                                Estado
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            <Badge
                                variant={
                                    caja.isActive ? 'default' : 'secondary'
                                }
                            >
                                {caja.isActive ? 'Abierta' : 'Cerrada'}
                            </Badge>
                        </CardContent>
                    </Card>
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-muted-foreground text-sm font-normal">
                                Monto apertura
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="text-2xl font-semibold">
                            {formatMoney(caja.monto_apertura)}
                        </CardContent>
                    </Card>
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-muted-foreground text-sm font-normal">
                                Monto cierre
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="text-2xl font-semibold">
                            {formatMoney(caja.monto_cierre)}
                        </CardContent>
                    </Card>
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-muted-foreground text-sm font-normal">
                                Movimientos
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="text-2xl font-semibold">
                            {stats.movimientos}
                        </CardContent>
                    </Card>
                </div>

                <div className="text-muted-foreground grid grid-cols-1 gap-4 text-sm md:grid-cols-2">
                    <div className="rounded-lg border p-4">
                        <p className="text-foreground font-medium">Ingresos</p>
                        <p>Efectivo: {formatMoney(stats.ingresos_efectivo)}</p>
                        <p>
                            Otros métodos: {formatMoney(stats.ingresos_otros)}
                        </p>
                        <p>Total: {formatMoney(stats.ingresos_total)}</p>
                    </div>
                    <div className="rounded-lg border p-4">
                        <p className="text-foreground font-medium">Egresos</p>
                        <p>Efectivo: {formatMoney(stats.egresos_efectivo)}</p>
                        <p>Otros métodos: {formatMoney(stats.egresos_otros)}</p>
                        <p>Total: {formatMoney(stats.egresos_total)}</p>
                    </div>
                </div>

                <div className="overflow-hidden rounded-lg border">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Movimiento</TableHead>
                                <TableHead>Categoría</TableHead>
                                <TableHead>Descripción</TableHead>
                                <TableHead>Método</TableHead>
                                <TableHead className="text-right">
                                    Monto
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {movimientos.map((movimiento) => (
                                <TableRow key={movimiento.id}>
                                    <TableCell>
                                        <Badge
                                            variant={
                                                movimiento.tipo === 'Ingreso'
                                                    ? 'default'
                                                    : 'secondary'
                                            }
                                        >
                                            {movimiento.tipo}
                                        </Badge>
                                    </TableCell>
                                    <TableCell>
                                        {movimiento.categoria ?? '—'}
                                    </TableCell>
                                    <TableCell>
                                        {movimiento.description}
                                    </TableCell>
                                    <TableCell>
                                        {movimiento.metodo_pago ?? '—'}
                                    </TableCell>
                                    <TableCell className="text-right">
                                        {formatMoney(movimiento.monto)}
                                    </TableCell>
                                </TableRow>
                            ))}
                            {movimientos.length === 0 && (
                                <TableRow>
                                    <TableCell
                                        colSpan={5}
                                        className="text-muted-foreground text-center"
                                    >
                                        Sin movimientos registrados.
                                    </TableCell>
                                </TableRow>
                            )}
                        </TableBody>
                    </Table>
                </div>
            </div>
        </>
    );
}

CajaShow.layout = {
    breadcrumbs: [
        { title: 'Caja', href: index() },
        { title: 'Historial', href: historial() },
        { title: 'Detalle', href: historial() },
    ],
};

import { Form, Head, Link } from '@inertiajs/react';
import { Plus, Printer } from 'lucide-react';
import { useState } from 'react';
import CajaController from '@/actions/App/Http/Controllers/Caja/CajaController';
import Heading from '@/components/heading';
import { IconActionButton } from '@/components/icon-action-button';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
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
    caja: Caja | null;
    stats: CajaStats | null;
    metodosPago: string[];
    tiposIngreso: string[];
    tiposEgreso: string[];
};

function formatMoney(value: number | string) {
    return `S/ ${Number(value).toFixed(2)}`;
}

export default function CajaIndex({
    caja,
    stats,
    metodosPago,
    tiposIngreso,
    tiposEgreso,
}: Props) {
    const [entryOpen, setEntryOpen] = useState(false);
    const [exitOpen, setExitOpen] = useState(false);
    const [closeOpen, setCloseOpen] = useState(false);

    if (!caja || !stats) {
        return (
            <>
                <Head title="Caja" />

                <div className="mx-auto max-w-md space-y-6 p-4">
                    <div className="flex items-center justify-between">
                        <Heading
                            title="Caja"
                            description="No tiene una caja abierta. Aperture una para comenzar a operar."
                        />
                        <Button variant="outline" asChild>
                            <Link href={historial()}>Historial</Link>
                        </Button>
                    </div>

                    <Card>
                        <CardHeader>
                            <CardTitle>Abrir caja</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <Form
                                {...CajaController.open.form()}
                                options={{ preserveScroll: true }}
                                className="space-y-4"
                            >
                                {({ errors, processing }) => (
                                    <>
                                        <div className="grid gap-2">
                                            <Label htmlFor="monto_apertura">
                                                Monto de apertura
                                            </Label>
                                            <Input
                                                id="monto_apertura"
                                                name="monto_apertura"
                                                type="number"
                                                step="0.01"
                                                min="0"
                                                defaultValue={0}
                                            />
                                            <InputError
                                                message={errors.monto_apertura}
                                            />
                                        </div>
                                        <Button
                                            disabled={processing}
                                            className="w-full"
                                        >
                                            Abrir caja
                                        </Button>
                                    </>
                                )}
                            </Form>
                        </CardContent>
                    </Card>
                </div>
            </>
        );
    }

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
            <Head title="Caja" />

            <div className="space-y-6 p-4">
                <div className="flex items-center justify-between">
                    <Heading
                        title="Caja"
                        description={`Caja abierta el ${new Date(caja.created_at ?? '').toLocaleString()}`}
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
                            <Link href={historial()}>Historial</Link>
                        </Button>
                        <Button
                            variant="destructive"
                            onClick={() => setCloseOpen(true)}
                        >
                            Cerrar caja
                        </Button>
                    </div>
                </div>

                <div className="grid grid-cols-2 gap-4 md:grid-cols-4">
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-muted-foreground text-sm font-normal">
                                Saldo en efectivo
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="text-2xl font-semibold">
                            {formatMoney(stats.saldo_efectivo)}
                        </CardContent>
                    </Card>
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-muted-foreground text-sm font-normal">
                                Total ingresos
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="text-2xl font-semibold">
                            {formatMoney(stats.ingresos_total)}
                        </CardContent>
                    </Card>
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-muted-foreground text-sm font-normal">
                                Total egresos
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="text-2xl font-semibold">
                            {formatMoney(stats.egresos_total)}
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
                    </div>
                    <div className="rounded-lg border p-4">
                        <p className="text-foreground font-medium">Egresos</p>
                        <p>Efectivo: {formatMoney(stats.egresos_efectivo)}</p>
                        <p>Otros métodos: {formatMoney(stats.egresos_otros)}</p>
                    </div>
                </div>

                <div className="flex items-center gap-1">
                    <IconActionButton
                        icon={Plus}
                        label="Nuevo ingreso"
                        variant="default"
                        onClick={() => setEntryOpen(true)}
                    />
                    <IconActionButton
                        icon={Plus}
                        label="Nuevo egreso"
                        variant="outline"
                        onClick={() => setExitOpen(true)}
                    />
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

            <Dialog open={entryOpen} onOpenChange={setEntryOpen}>
                <DialogContent className="max-w-md">
                    <DialogHeader>
                        <DialogTitle>Nuevo ingreso</DialogTitle>
                    </DialogHeader>
                    <Form
                        {...CajaController.storeEntry.form()}
                        options={{ preserveScroll: true }}
                        onSuccess={() => setEntryOpen(false)}
                        className="space-y-4"
                    >
                        {({ errors, processing }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="entry_monto">Monto</Label>
                                    <Input
                                        id="entry_monto"
                                        name="monto_entry"
                                        type="number"
                                        step="0.01"
                                        min="0.01"
                                    />
                                    <InputError message={errors.monto_entry} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="entry_tipo">Tipo</Label>
                                    <Select
                                        name="tipo_entry"
                                        defaultValue={tiposIngreso[0]}
                                    >
                                        <SelectTrigger id="entry_tipo">
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {tiposIngreso.map((tipo) => (
                                                <SelectItem
                                                    key={tipo}
                                                    value={tipo}
                                                >
                                                    {tipo}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                    <InputError message={errors.tipo_entry} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="entry_metodo">
                                        Método de pago
                                    </Label>
                                    <Select
                                        name="metodo_pago"
                                        defaultValue={metodosPago[0]}
                                    >
                                        <SelectTrigger id="entry_metodo">
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {metodosPago.map((metodo) => (
                                                <SelectItem
                                                    key={metodo}
                                                    value={metodo}
                                                >
                                                    {metodo}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                    <InputError message={errors.metodo_pago} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="entry_description">
                                        Descripción
                                    </Label>
                                    <Textarea
                                        id="entry_description"
                                        name="description"
                                    />
                                    <InputError message={errors.description} />
                                </div>
                                <DialogFooter>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        onClick={() => setEntryOpen(false)}
                                    >
                                        Cancelar
                                    </Button>
                                    <Button disabled={processing}>
                                        Registrar ingreso
                                    </Button>
                                </DialogFooter>
                            </>
                        )}
                    </Form>
                </DialogContent>
            </Dialog>

            <Dialog open={exitOpen} onOpenChange={setExitOpen}>
                <DialogContent className="max-w-md">
                    <DialogHeader>
                        <DialogTitle>Nuevo egreso</DialogTitle>
                    </DialogHeader>
                    <Form
                        {...CajaController.storeExit.form()}
                        options={{ preserveScroll: true }}
                        onSuccess={() => setExitOpen(false)}
                        className="space-y-4"
                    >
                        {({ errors, processing }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="exit_monto">Monto</Label>
                                    <Input
                                        id="exit_monto"
                                        name="monto_exit"
                                        type="number"
                                        step="0.01"
                                        min="0.01"
                                    />
                                    <InputError message={errors.monto_exit} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="exit_tipo">Tipo</Label>
                                    <Select
                                        name="tipo_exit"
                                        defaultValue={tiposEgreso[0]}
                                    >
                                        <SelectTrigger id="exit_tipo">
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {tiposEgreso.map((tipo) => (
                                                <SelectItem
                                                    key={tipo}
                                                    value={tipo}
                                                >
                                                    {tipo}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                    <InputError message={errors.tipo_exit} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="exit_metodo">
                                        Método de pago
                                    </Label>
                                    <Select
                                        name="metodo_pago"
                                        defaultValue={metodosPago[0]}
                                    >
                                        <SelectTrigger id="exit_metodo">
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {metodosPago.map((metodo) => (
                                                <SelectItem
                                                    key={metodo}
                                                    value={metodo}
                                                >
                                                    {metodo}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                    <InputError message={errors.metodo_pago} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="exit_description">
                                        Descripción
                                    </Label>
                                    <Textarea
                                        id="exit_description"
                                        name="description"
                                    />
                                    <InputError message={errors.description} />
                                </div>
                                <DialogFooter>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        onClick={() => setExitOpen(false)}
                                    >
                                        Cancelar
                                    </Button>
                                    <Button disabled={processing}>
                                        Registrar egreso
                                    </Button>
                                </DialogFooter>
                            </>
                        )}
                    </Form>
                </DialogContent>
            </Dialog>

            <Dialog open={closeOpen} onOpenChange={setCloseOpen}>
                <DialogContent className="max-w-md">
                    <DialogHeader>
                        <DialogTitle>Cerrar caja</DialogTitle>
                    </DialogHeader>
                    <p className="text-muted-foreground text-sm">
                        Monto esperado en efectivo (apertura + ingresos efectivo
                        − egresos efectivo):{' '}
                        <span className="text-foreground font-medium">
                            {formatMoney(stats.saldo_efectivo)}
                        </span>
                    </p>
                    <Form
                        {...CajaController.close.form()}
                        options={{ preserveScroll: true }}
                        onSuccess={() => setCloseOpen(false)}
                        className="space-y-4"
                    >
                        {({ errors, processing }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="monto_cierre">
                                        Monto contado
                                    </Label>
                                    <Input
                                        id="monto_cierre"
                                        name="monto_cierre"
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        defaultValue={stats.saldo_efectivo}
                                    />
                                    <InputError message={errors.monto_cierre} />
                                </div>
                                <DialogFooter>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        onClick={() => setCloseOpen(false)}
                                    >
                                        Cancelar
                                    </Button>
                                    <Button
                                        variant="destructive"
                                        disabled={processing}
                                    >
                                        Confirmar cierre
                                    </Button>
                                </DialogFooter>
                            </>
                        )}
                    </Form>
                </DialogContent>
            </Dialog>
        </>
    );
}

CajaIndex.layout = {
    breadcrumbs: [{ title: 'Caja', href: index() }],
};

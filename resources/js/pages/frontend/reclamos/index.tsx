import { Head, router } from '@inertiajs/react';
import { CheckCheck, Eye } from 'lucide-react';
import { useState } from 'react';
import ReclamacionController from '@/actions/App/Http/Controllers/Frontend/ReclamacionController';
import Heading from '@/components/heading';
import { IconActionButton } from '@/components/icon-action-button';
import Pagination from '@/components/pagination';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { index } from '@/routes/reclamos';
import type { Reclamacion } from '@/types/frontend';
import type { Paginated } from '@/types/pagination';

type Props = {
    reclamaciones: Paginated<Reclamacion>;
};

function formatMoney(value: string) {
    const amount = Number(value);

    return Number.isFinite(amount) ? `S/ ${amount.toFixed(2)}` : value;
}

export default function ReclamosIndex({ reclamaciones }: Props) {
    const [selected, setSelected] = useState<Reclamacion | null>(null);

    function toggle(reclamacion: Reclamacion) {
        router.patch(
            ReclamacionController.toggle.url(reclamacion.id),
            {},
            { preserveScroll: true },
        );
    }

    return (
        <>
            <Head title="Libro de Reclamaciones" />

            <div className="space-y-6 p-4">
                <Heading
                    title="Libro de Reclamaciones"
                    description="Quejas y reclamos registrados desde el sitio público."
                />

                <div className="overflow-hidden rounded-lg border">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Estado</TableHead>
                                <TableHead>Tipo</TableHead>
                                <TableHead>Nombre</TableHead>
                                <TableHead>Producto/Servicio</TableHead>
                                <TableHead>Fecha</TableHead>
                                <TableHead className="text-right">
                                    Acciones
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {reclamaciones.data.map((reclamo) => (
                                <TableRow key={reclamo.id}>
                                    <TableCell>
                                        <Badge
                                            variant={
                                                reclamo.isActive
                                                    ? 'default'
                                                    : 'secondary'
                                            }
                                        >
                                            {reclamo.isActive
                                                ? 'No leído'
                                                : 'Leído'}
                                        </Badge>
                                    </TableCell>
                                    <TableCell className="capitalize">
                                        {reclamo.reclamo_tipo}
                                    </TableCell>
                                    <TableCell>
                                        {reclamo.reclamo_nombre}
                                    </TableCell>
                                    <TableCell>
                                        {reclamo.reclamo_producto}
                                    </TableCell>
                                    <TableCell>
                                        {reclamo.created_at ?? '—'}
                                    </TableCell>
                                    <TableCell className="text-right">
                                        <div className="flex justify-end gap-1">
                                            <IconActionButton
                                                icon={Eye}
                                                label="Ver"
                                                variant="outline"
                                                onClick={() =>
                                                    setSelected(reclamo)
                                                }
                                            />
                                            <IconActionButton
                                                icon={CheckCheck}
                                                label={
                                                    reclamo.isActive
                                                        ? 'Marcar leído'
                                                        : 'Marcar no leído'
                                                }
                                                variant="outline"
                                                onClick={() => toggle(reclamo)}
                                            />
                                        </div>
                                    </TableCell>
                                </TableRow>
                            ))}
                            {reclamaciones.data.length === 0 && (
                                <TableRow>
                                    <TableCell
                                        colSpan={6}
                                        className="text-muted-foreground text-center"
                                    >
                                        No hay reclamaciones registradas.
                                    </TableCell>
                                </TableRow>
                            )}
                        </TableBody>
                    </Table>
                </div>

                <Pagination paginator={reclamaciones} />
            </div>

            <Dialog
                open={selected !== null}
                onOpenChange={(open) => !open && setSelected(null)}
            >
                <DialogContent className="max-w-lg">
                    <DialogHeader>
                        <DialogTitle>
                            Reclamo de {selected?.reclamo_nombre}
                        </DialogTitle>
                    </DialogHeader>

                    {selected && (
                        <div className="space-y-3 text-sm">
                            <div className="grid grid-cols-2 gap-3">
                                <div>
                                    <p className="text-muted-foreground text-xs">
                                        Documento
                                    </p>
                                    <p>{selected.reclamo_documento}</p>
                                </div>
                                <div>
                                    <p className="text-muted-foreground text-xs">
                                        Teléfono
                                    </p>
                                    <p>{selected.reclamo_telefono}</p>
                                </div>
                            </div>
                            <div>
                                <p className="text-muted-foreground text-xs">
                                    Correo electrónico
                                </p>
                                <p>{selected.reclamo_email}</p>
                            </div>
                            <div>
                                <p className="text-muted-foreground text-xs">
                                    Dirección
                                </p>
                                <p>{selected.reclamo_direccion}</p>
                            </div>
                            <div className="grid grid-cols-2 gap-3">
                                <div>
                                    <p className="text-muted-foreground text-xs">
                                        Producto/Servicio
                                    </p>
                                    <p>{selected.reclamo_producto}</p>
                                </div>
                                <div>
                                    <p className="text-muted-foreground text-xs">
                                        Monto reclamado
                                    </p>
                                    <p>{formatMoney(selected.reclamo_monto)}</p>
                                </div>
                            </div>
                            <div>
                                <p className="text-muted-foreground text-xs">
                                    Descripción
                                </p>
                                <p className="whitespace-pre-wrap">
                                    {selected.reclamo_descripcion}
                                </p>
                            </div>
                        </div>
                    )}

                    <DialogFooter>
                        <Button
                            variant="outline"
                            onClick={() => setSelected(null)}
                        >
                            Cerrar
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </>
    );
}

ReclamosIndex.layout = {
    breadcrumbs: [{ title: 'Libro de Reclamaciones', href: index() }],
};

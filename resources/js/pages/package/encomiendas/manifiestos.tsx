import { Head } from '@inertiajs/react';
import { Eye, FileSpreadsheet } from 'lucide-react';
import { useState } from 'react';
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
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { manifiestos } from '@/routes/encomiendas';
import { exportMethod as exportManifiesto } from '@/routes/encomiendas/manifiestos';
import type { Manifiesto } from '@/types/package';
import type { Paginated } from '@/types/pagination';

type Props = {
    manifiestos: Paginated<Manifiesto>;
};

function money(value: string | number) {
    return `S/ ${Number(value).toFixed(2)}`;
}

export default function EncomiendasManifiestos({
    manifiestos: paginated,
}: Props) {
    const [detail, setDetail] = useState<Manifiesto | null>(null);

    return (
        <>
            <Head title="Manifiestos" />

            <div className="space-y-6 p-4">
                <Heading
                    title="Manifiestos"
                    description="Historial de manifiestos donde su sucursal es origen o destino."
                />

                <div className="overflow-hidden rounded-lg border">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Fecha</TableHead>
                                <TableHead>Origen</TableHead>
                                <TableHead>Destino</TableHead>
                                <TableHead className="text-right">
                                    Encomiendas
                                </TableHead>
                                <TableHead className="text-right">
                                    Acciones
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {paginated.data.map((m) => (
                                <TableRow key={m.id}>
                                    <TableCell>
                                        {m.created_at
                                            ? new Date(
                                                  m.created_at,
                                              ).toLocaleString()
                                            : '—'}
                                    </TableCell>
                                    <TableCell>{m.sucursal?.name}</TableCell>
                                    <TableCell>{m.destino?.name}</TableCell>
                                    <TableCell className="text-right">
                                        <Badge variant="secondary">
                                            {m.ids.length}
                                        </Badge>
                                    </TableCell>
                                    <TableCell className="text-right">
                                        <div className="flex justify-end gap-1">
                                            <IconActionButton
                                                icon={Eye}
                                                label="Ver detalle"
                                                variant="outline"
                                                onClick={() => setDetail(m)}
                                            />
                                            <IconActionButton
                                                asChild
                                                icon={FileSpreadsheet}
                                                label="Exportar a Excel"
                                                variant="secondary"
                                            >
                                                <a
                                                    href={
                                                        exportManifiesto(m.id)
                                                            .url
                                                    }
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                >
                                                    <FileSpreadsheet className="size-4" />
                                                </a>
                                            </IconActionButton>
                                        </div>
                                    </TableCell>
                                </TableRow>
                            ))}
                            {paginated.data.length === 0 && (
                                <TableRow>
                                    <TableCell
                                        colSpan={5}
                                        className="text-muted-foreground text-center"
                                    >
                                        No hay manifiestos registrados.
                                    </TableCell>
                                </TableRow>
                            )}
                        </TableBody>
                    </Table>
                </div>

                <Pagination paginator={paginated} />
            </div>

            <Dialog
                open={detail !== null}
                onOpenChange={(open) => !open && setDetail(null)}
            >
                <DialogContent className="max-w-2xl">
                    <DialogHeader>
                        <DialogTitle>
                            Manifiesto {detail?.sucursal?.code} →{' '}
                            {detail?.destino?.code}
                        </DialogTitle>
                    </DialogHeader>

                    {detail && (
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Código</TableHead>
                                    <TableHead>Remitente</TableHead>
                                    <TableHead>Destinatario</TableHead>
                                    <TableHead className="text-right">
                                        Monto
                                    </TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {(detail.encomiendas ?? []).map((e) => (
                                    <TableRow key={e.id}>
                                        <TableCell className="font-medium">
                                            {e.code}
                                        </TableCell>
                                        <TableCell>
                                            {e.remitente?.name}
                                        </TableCell>
                                        <TableCell>
                                            {e.destinatario?.name}
                                        </TableCell>
                                        <TableCell className="text-right">
                                            {money(e.monto)}
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    )}
                </DialogContent>
            </Dialog>
        </>
    );
}

EncomiendasManifiestos.layout = {
    breadcrumbs: [{ title: 'Manifiestos', href: manifiestos() }],
};

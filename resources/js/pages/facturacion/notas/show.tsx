import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { index } from '@/routes/facturacion/notes';
import type { Note } from '@/types/facturacion';

type Props = {
    note: Note;
};

function formatMoney(value: string | number) {
    return `S/ ${Number(value).toFixed(2)}`;
}

export default function NoteShow({ note }: Props) {
    return (
        <>
            <Head title={`${note.serie}-${note.correlativo}`} />

            <div className="space-y-6 p-4">
                <div className="flex items-center justify-between">
                    <Heading
                        title={`Nota de crédito ${note.serie}-${note.correlativo}`}
                        description={`Emitida el ${note.fechaEmision.slice(0, 10)} · Afecta a ${note.numDocfectado}`}
                    />
                    <Badge variant="secondary">
                        {note.estado ?? 'Pendiente'}
                    </Badge>
                </div>

                <p className="text-muted-foreground text-sm">
                    El envío a SUNAT se habilitará en la fase de integración
                    con Greenter. Esta nota queda registrada localmente en
                    estado «Pendiente».
                </p>

                <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-sm font-medium">
                                Cliente
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="text-sm">
                            <p>{note.client?.name}</p>
                            <p className="text-muted-foreground">
                                {note.client?.type_code === '6' ? 'RUC' : 'DNI'} · {note.client?.code}
                            </p>
                        </CardContent>
                    </Card>
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-sm font-medium">
                                Motivo
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="text-sm">
                            <p>{note.codMotivo} — {note.desMotivo}</p>
                            <p className="font-medium text-foreground">
                                Total: {formatMoney(note.mtoImpVenta)}
                            </p>
                            <p className="text-muted-foreground">
                                {note.monto_letras}
                            </p>
                        </CardContent>
                    </Card>
                </div>

                <div className="overflow-hidden rounded-lg border">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Descripción</TableHead>
                                <TableHead>Unidad</TableHead>
                                <TableHead className="text-right">
                                    Cantidad
                                </TableHead>
                                <TableHead className="text-right">
                                    P. Unit.
                                </TableHead>
                                <TableHead className="text-right">
                                    Subtotal
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {(note.details ?? []).map((detail) => (
                                <TableRow key={detail.id}>
                                    <TableCell>
                                        {detail.descripcion}
                                    </TableCell>
                                    <TableCell>{detail.unidad}</TableCell>
                                    <TableCell className="text-right">
                                        {detail.cantidad}
                                    </TableCell>
                                    <TableCell className="text-right">
                                        {formatMoney(
                                            detail.mtoPrecioUnitario,
                                        )}
                                    </TableCell>
                                    <TableCell className="text-right">
                                        {formatMoney(detail.mtoValorVenta)}
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                </div>
            </div>
        </>
    );
}

NoteShow.layout = {
    breadcrumbs: [
        { title: 'Notas de crédito', href: index() },
        { title: 'Detalle', href: index() },
    ],
};

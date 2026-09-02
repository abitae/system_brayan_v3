import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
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
import { create as createNote } from '@/routes/facturacion/notes';
import { index } from '@/routes/facturacion/invoices';
import type { Invoice } from '@/types/facturacion';

type Props = {
    invoice: Invoice;
};

function formatMoney(value: string | number | null) {
    return value === null ? '—' : `S/ ${Number(value).toFixed(2)}`;
}

function tipoDocLabel(tipoDoc: string) {
    return tipoDoc === '01' ? 'Factura' : 'Boleta';
}

export default function InvoiceShow({ invoice }: Props) {
    return (
        <>
            <Head title={`${invoice.serie}-${invoice.correlativo}`} />

            <div className="space-y-6 p-4">
                <div className="flex items-center justify-between">
                    <Heading
                        title={`${tipoDocLabel(invoice.tipoDoc)} ${invoice.serie}-${invoice.correlativo}`}
                        description={`Emitido el ${invoice.fechaEmision}`}
                    />
                    <div className="flex gap-2">
                        <Button variant="outline" asChild>
                            <Link href={createNote({ query: { invoice: invoice.id } })}>
                                Emitir nota de crédito
                            </Link>
                        </Button>
                        <Badge variant="secondary">
                            {invoice.estado ?? 'Pendiente'}
                        </Badge>
                    </div>
                </div>

                <p className="text-muted-foreground text-sm">
                    El envío a SUNAT (generación de XML, CDR) se habilitará en
                    la fase de integración con Greenter. Este comprobante
                    queda registrado localmente en estado «Pendiente».
                </p>

                <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-sm font-medium">
                                Cliente
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="text-sm">
                            <p>{invoice.client?.name}</p>
                            <p className="text-muted-foreground">
                                {invoice.client?.type_code === '6'
                                    ? 'RUC'
                                    : 'DNI'}{' '}
                                · {invoice.client?.code}
                            </p>
                        </CardContent>
                    </Card>
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-sm font-medium">
                                Totales
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-1 text-sm">
                            <p>
                                Op. gravadas:{' '}
                                {formatMoney(invoice.mtoOperGravadas)}
                            </p>
                            <p>IGV: {formatMoney(invoice.mtoIGV)}</p>
                            <p className="font-medium text-foreground">
                                Total: {formatMoney(invoice.mtoImpVenta)}
                            </p>
                            {invoice.setMount && (
                                <p>
                                    Detracción ({invoice.setPercent}%):{' '}
                                    {formatMoney(invoice.setMount)}
                                </p>
                            )}
                            <p className="text-muted-foreground">
                                {invoice.monto_letras}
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
                                    IGV
                                </TableHead>
                                <TableHead className="text-right">
                                    Subtotal
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {(invoice.details ?? []).map((detail) => (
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
                                        {formatMoney(detail.igv)}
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

InvoiceShow.layout = {
    breadcrumbs: [
        { title: 'Comprobantes', href: index() },
        { title: 'Detalle', href: index() },
    ],
};

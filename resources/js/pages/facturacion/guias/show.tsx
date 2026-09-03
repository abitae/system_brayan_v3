import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { index } from '@/routes/facturacion/despatches';
import type { Despatche } from '@/types/facturacion';

type Props = {
    despatche: Despatche;
};

export default function DespatcheShow({ despatche }: Props) {
    return (
        <>
            <Head title={`${despatche.serie}-${despatche.correlativo}`} />

            <div className="space-y-6 p-4">
                <div className="flex items-center justify-between">
                    <Heading
                        title={`Guía de remisión ${despatche.serie}-${despatche.correlativo}`}
                        description={`Emitida el ${despatche.fechaEmision}`}
                    />
                    <Badge variant="secondary">
                        {despatche.estado ?? 'Pendiente'}
                    </Badge>
                </div>

                <p className="text-muted-foreground text-sm">
                    El envío a SUNAT (XML, CDR) se habilitará en la fase de
                    integración con Greenter.
                </p>

                <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-sm font-medium">
                                Remitente / Destinatario
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="text-sm">
                            <p>Remitente: {despatche.remitente?.name}</p>
                            <p>Destinatario: {despatche.destinatario?.name}</p>
                        </CardContent>
                    </Card>
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-sm font-medium">
                                Traslado
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="text-sm">
                            <p>Partida: {despatche.partida_direccion ?? '—'}</p>
                            <p>Llegada: {despatche.llegada_direccion ?? '—'}</p>
                            <p>
                                Peso: {despatche.pesoTotal ?? '—'}{' '}
                                {despatche.undPesoTotal ?? ''}
                            </p>
                        </CardContent>
                    </Card>
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-sm font-medium">
                                Chofer
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="text-sm">
                            <p>
                                {despatche.chofer_nombres}{' '}
                                {despatche.chofer_apellidos}
                            </p>
                            <p className="text-muted-foreground">
                                Doc: {despatche.chofer_nroDoc ?? '—'} ·
                                Licencia: {despatche.chofer_licencia ?? '—'}
                            </p>
                        </CardContent>
                    </Card>
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-sm font-medium">
                                Vehículo
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="text-sm">
                            <p>Placa: {despatche.vehiculo_placa ?? '—'}</p>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </>
    );
}

DespatcheShow.layout = {
    breadcrumbs: [
        { title: 'Guías de remisión', href: index() },
        { title: 'Detalle', href: index() },
    ],
};

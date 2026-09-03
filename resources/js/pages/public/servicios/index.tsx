import { Head, Link } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { create as contactoCreate } from '@/routes/contacto';
import { show as serviciosShow } from '@/routes/servicios';
import type { ServicioResumen } from '@/types/public';

type Props = {
    servicios: ServicioResumen[];
};

export default function ServiciosIndex({ servicios }: Props) {
    return (
        <>
            <Head title="Servicios" />

            <div className="mx-auto max-w-6xl px-4 py-16">
                <h1 className="text-center text-3xl font-bold sm:text-4xl">
                    Nuestros Servicios de Transporte y Logística
                </h1>

                <div className="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    {servicios.map((servicio) => (
                        <Card key={servicio.slug}>
                            <CardHeader>
                                <CardTitle>{servicio.title}</CardTitle>
                            </CardHeader>
                            <CardContent>
                                <p className="text-muted-foreground text-sm">
                                    {servicio.summary}
                                </p>
                                <Button
                                    asChild
                                    variant="link"
                                    className="mt-2 h-auto p-0"
                                >
                                    <Link href={serviciosShow(servicio.slug)}>
                                        Ver más
                                        <ArrowRight className="size-4" />
                                    </Link>
                                </Button>
                            </CardContent>
                        </Card>
                    ))}
                </div>

                <div className="bg-muted/50 mt-12 rounded-xl p-8 text-center">
                    <h2 className="text-2xl font-semibold">
                        ¿Necesitas un servicio de transporte confiable?
                    </h2>
                    <p className="text-muted-foreground mx-auto mt-2 max-w-2xl">
                        Desde Lima hacia cualquier punto del Perú, nuestro
                        equipo está listo para brindarte la mejor solución
                        logística para tu negocio.
                    </p>
                    <Button asChild className="mt-4">
                        <Link href={contactoCreate()}>
                            Solicitar cotización
                        </Link>
                    </Button>
                </div>
            </div>
        </>
    );
}

import { Head, Link } from '@inertiajs/react';
import { MapPin, PackageSearch, Truck, Wallet } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { agencias, rastrea } from '@/routes';
import { create as contactoCreate } from '@/routes/contacto';
import { index as serviciosIndex } from '@/routes/servicios';

const FEATURES = [
    {
        icon: PackageSearch,
        title: 'Seguimiento en tiempo real',
        description:
            'Consulta el estado de tu envío en cualquier momento desde nuestra página de rastreo.',
    },
    {
        icon: Truck,
        title: 'Entregas programadas',
        description:
            'Coordina tus envíos con anticipación y recibe tu encomienda en agencia o a domicilio.',
    },
    {
        icon: Wallet,
        title: 'Tarifas competitivas',
        description:
            'Ofrecemos tarifas competitivas para tus envíos a nivel nacional.',
    },
];

export default function Home() {
    return (
        <>
            <Head title="Inicio" />

            <section className="bg-muted/30 border-b">
                <div className="mx-auto grid max-w-6xl items-center gap-10 px-4 py-16 md:grid-cols-2 md:py-24">
                    <div>
                        <h1 className="text-4xl font-bold tracking-tight sm:text-5xl">
                            Envíos seguros y confiables en todo el Perú
                        </h1>
                        <p className="text-muted-foreground mt-4 text-lg">
                            Corporación Logístico Brayan Brush E.I.R.L. conecta
                            Lima, Huancayo y Huancavelica con servicios de
                            courier, mudanza, almacenamiento y carga
                            especializada.
                        </p>
                        <div className="mt-8 flex flex-wrap gap-3">
                            <Button asChild size="lg">
                                <Link href={rastrea()}>Rastrear mi envío</Link>
                            </Button>
                            <Button asChild size="lg" variant="outline">
                                <Link href={contactoCreate()}>
                                    Solicitar información
                                </Link>
                            </Button>
                        </div>
                    </div>
                    <div className="bg-primary text-primary-foreground rounded-xl p-8">
                        <MapPin className="mb-3 size-8" />
                        <p className="text-lg font-semibold">
                            Agencias en Lima, Huancayo y Huancavelica
                        </p>
                        <p className="mt-2 text-sm opacity-90">
                            Encuentra la agencia más cercana para enviar o
                            recoger tu encomienda.
                        </p>
                        <Button asChild variant="secondary" className="mt-4">
                            <Link href={agencias()}>Ver agencias</Link>
                        </Button>
                    </div>
                </div>
            </section>

            <section className="mx-auto max-w-6xl px-4 py-16">
                <div className="grid gap-6 md:grid-cols-3">
                    {FEATURES.map((feature) => (
                        <Card key={feature.title}>
                            <CardHeader>
                                <feature.icon className="text-primary mb-2 size-8" />
                                <CardTitle>{feature.title}</CardTitle>
                            </CardHeader>
                            <CardContent className="text-muted-foreground text-sm">
                                {feature.description}
                            </CardContent>
                        </Card>
                    ))}
                </div>
            </section>

            <section className="bg-muted/30 border-t">
                <div className="mx-auto flex max-w-6xl flex-col items-center gap-4 px-4 py-16 text-center">
                    <h2 className="text-2xl font-bold sm:text-3xl">
                        ¿Necesitas un servicio de transporte confiable?
                    </h2>
                    <p className="text-muted-foreground max-w-2xl">
                        Desde Lima hacia cualquier punto del Perú, nuestro
                        equipo está listo para brindarte la mejor solución
                        logística.
                    </p>
                    <div className="flex flex-wrap justify-center gap-3">
                        <Button asChild>
                            <Link href={serviciosIndex()}>
                                Ver nuestros servicios
                            </Link>
                        </Button>
                        <Button asChild variant="outline">
                            <Link href={contactoCreate()}>Contactar</Link>
                        </Button>
                    </div>
                </div>
            </section>
        </>
    );
}

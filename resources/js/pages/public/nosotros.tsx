import { Head, Link } from '@inertiajs/react';
import { HandHeart, ShieldCheck, Zap } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { create as contactoCreate } from '@/routes/contacto';

const VALORES = [
    {
        icon: ShieldCheck,
        title: 'Confianza',
        description:
            'Construimos relaciones duraderas basadas en la confianza y la transparencia.',
    },
    {
        icon: Zap,
        title: 'Eficiencia',
        description:
            'Optimizamos cada proceso para garantizar la mejor experiencia.',
    },
    {
        icon: HandHeart,
        title: 'Compromiso',
        description:
            'Dedicados a superar las expectativas de nuestros clientes.',
    },
];

export default function Nosotros() {
    return (
        <>
            <Head title="Nosotros" />

            <section className="bg-muted/30 border-b">
                <div className="mx-auto max-w-6xl px-4 py-16">
                    <h1 className="text-4xl font-bold tracking-tight">
                        Sobre Nosotros
                    </h1>
                    <p className="text-muted-foreground mt-4 max-w-2xl text-lg">
                        Más de 15 años conectando destinos y entregando
                        confianza en todo el Perú.
                    </p>
                </div>
            </section>

            <section className="mx-auto max-w-6xl px-4 py-16">
                <div className="grid gap-10 md:grid-cols-2">
                    <div>
                        <h2 className="text-2xl font-bold">Nuestra Historia</h2>
                        <p className="text-muted-foreground mt-4">
                            Fundada en 2008, nuestra empresa nació con la visión
                            de transformar la industria del transporte y la
                            logística en el Perú. Desde entonces, hemos crecido
                            constantemente, innovando y adaptándonos a las
                            necesidades cambiantes del mercado.
                        </p>
                        <p className="text-muted-foreground mt-4">
                            Hoy, somos líderes en soluciones logísticas
                            integrales, ofreciendo servicios de primera calidad
                            a empresas de todos los tamaños.
                        </p>
                    </div>
                    <div className="bg-muted flex items-center justify-center rounded-xl p-10">
                        <span className="text-muted-foreground text-sm">
                            CORPORACIÓN LOGÍSTICO BRAYAN BRUSH E.I.R.L.
                        </span>
                    </div>
                </div>
            </section>

            <section className="bg-muted/30 border-y">
                <div className="mx-auto max-w-6xl px-4 py-16">
                    <div className="text-center">
                        <h2 className="text-2xl font-bold sm:text-3xl">
                            Nuestros Valores
                        </h2>
                        <p className="text-muted-foreground mt-2">
                            Los principios que guían nuestro trabajo diario
                        </p>
                    </div>
                    <div className="mt-10 grid gap-6 sm:grid-cols-3">
                        {VALORES.map((valor) => (
                            <Card key={valor.title}>
                                <CardHeader>
                                    <valor.icon className="text-primary mb-2 size-7" />
                                    <CardTitle>{valor.title}</CardTitle>
                                </CardHeader>
                                <CardContent className="text-muted-foreground text-sm">
                                    {valor.description}
                                </CardContent>
                            </Card>
                        ))}
                    </div>
                </div>
            </section>

            <section className="mx-auto max-w-6xl px-4 py-16 text-center">
                <h2 className="text-2xl font-bold sm:text-3xl">
                    ¿Listo para trabajar con nosotros?
                </h2>
                <p className="text-muted-foreground mt-2">
                    Contáctanos hoy mismo.
                </p>
                <Button asChild className="mt-6">
                    <Link href={contactoCreate()}>Contactar ahora</Link>
                </Button>
            </section>
        </>
    );
}

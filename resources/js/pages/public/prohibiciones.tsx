import { Head } from '@inertiajs/react';
import { AlertTriangle, Ban, Skull } from 'lucide-react';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';

const CATEGORIAS = [
    {
        icon: Ban,
        title: 'Materiales Peligrosos',
        items: [
            'Explosivos y materiales inflamables',
            'Sustancias tóxicas o corrosivas',
            'Gases comprimidos',
        ],
    },
    {
        icon: Skull,
        title: 'Artículos Ilegales',
        items: [
            'Drogas y estupefacientes',
            'Armas y municiones',
            'Mercancía de contrabando',
        ],
    },
    {
        icon: AlertTriangle,
        title: 'Restricciones Especiales',
        items: [
            'Dinero en efectivo',
            'Joyas y valores',
            'Documentos confidenciales',
        ],
    },
];

export default function Prohibiciones() {
    return (
        <>
            <Head title="Artículos Prohibidos" />

            <div className="mx-auto max-w-6xl px-4 py-16">
                <h1 className="text-center text-3xl font-bold">
                    Artículos Prohibidos para Transporte
                </h1>

                <div className="mt-10 grid gap-6 md:grid-cols-3">
                    {CATEGORIAS.map((categoria) => (
                        <Card key={categoria.title}>
                            <CardHeader>
                                <categoria.icon className="mb-2 size-8 text-red-500" />
                                <CardTitle>{categoria.title}</CardTitle>
                            </CardHeader>
                            <CardContent>
                                <ul className="text-muted-foreground space-y-2 text-sm">
                                    {categoria.items.map((item) => (
                                        <li key={item}>&bull; {item}</li>
                                    ))}
                                </ul>
                            </CardContent>
                        </Card>
                    ))}
                </div>

                <div className="mt-10 rounded-xl border border-red-200 bg-red-50 p-6 dark:border-red-900 dark:bg-red-950/40">
                    <h2 className="mb-2 text-xl font-semibold text-red-800 dark:text-red-300">
                        Aviso Importante
                    </h2>
                    <p className="text-sm text-red-700 dark:text-red-400">
                        El envío de artículos prohibidos está sujeto a sanciones
                        legales y puede resultar en la cancelación del servicio
                        sin derecho a reembolso.
                    </p>
                    <p className="mt-2 text-sm text-red-700 dark:text-red-400">
                        Si tienes dudas sobre algún artículo específico, por
                        favor contáctanos antes de realizar el envío.
                    </p>
                </div>
            </div>
        </>
    );
}

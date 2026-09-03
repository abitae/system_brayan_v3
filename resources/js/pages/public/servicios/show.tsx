import { Head, Link } from '@inertiajs/react';
import { Check } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { create as contactoCreate } from '@/routes/contacto';
import { index as serviciosIndex } from '@/routes/servicios';
import type { Servicio } from '@/types/public';

type Props = {
    slug: string;
    servicio: Servicio;
};

export default function ServiciosShow({ servicio }: Props) {
    return (
        <>
            <Head title={servicio.title} />

            <div className="bg-muted/30 border-b">
                <div className="mx-auto max-w-4xl px-4 py-16">
                    <h1 className="text-3xl font-bold sm:text-4xl">
                        {servicio.title}
                    </h1>
                    <p className="text-muted-foreground mt-4 text-lg">
                        {servicio.summary}
                    </p>
                </div>
            </div>

            <div className="mx-auto max-w-4xl px-4 py-16">
                <p className="text-muted-foreground leading-relaxed">
                    {servicio.description}
                </p>

                <ul className="mt-6 space-y-3">
                    {servicio.bullets.map((bullet) => (
                        <li key={bullet} className="flex items-start gap-2">
                            <Check className="text-primary mt-0.5 size-5 shrink-0" />
                            <span>{bullet}</span>
                        </li>
                    ))}
                </ul>

                <div className="mt-10 flex flex-wrap gap-3">
                    <Button asChild>
                        <Link href={contactoCreate()}>
                            Solicitar cotización
                        </Link>
                    </Button>
                    <Button asChild variant="outline">
                        <Link href={serviciosIndex()}>
                            Ver todos los servicios
                        </Link>
                    </Button>
                </div>
            </div>
        </>
    );
}

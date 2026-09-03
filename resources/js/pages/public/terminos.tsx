import { Head } from '@inertiajs/react';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';

const SECCIONES = [
    {
        title: '1. Servicio de Envíos',
        body: 'Ofrecemos servicio de transporte de mercadería a nivel nacional, respaldado por Guía de Remisión Transportista (GRT) y/o comprobante de pago. Utilizamos los medios de transporte más convenientes para garantizar un servicio eficiente.',
    },
    {
        title: '2. Responsabilidades del Cliente',
        items: [
            'Proporcionar información correcta y precisa para la GRT',
            'Asegurar el embalaje adecuado de la mercadería',
            'Verificar la documentación anexa al envío',
            'Cumplir con las restricciones de envíos prohibidos',
        ],
    },
    {
        title: '3. Seguridad y Verificación',
        items: [
            'Clave de seguridad para cada envío',
            'Presentación de DNI obligatoria para retiros',
            'Carta poder necesaria para retiros por terceros',
            'Verificación de identidad en caso de olvido de código',
        ],
    },
    {
        title: '4. Modificaciones y Cancelaciones',
        items: [
            'Plazo de anulación: 30 minutos después de solicitar el servicio',
            'Costo de retiro: S/ 7.00 o 10% del flete (envíos mayores a S/ 100.00)',
            'Modificaciones de destino sujetas a costos adicionales',
            'Retención de envíos disponible con costos adicionales',
        ],
    },
    {
        title: '5. Garantías y Protección',
        items: [
            'Servicio de garantía opcional con costo adicional',
            'Cobertura limitada para envíos sin garantía',
            'Plazo de reclamos: 3 días hábiles',
            'Proceso de conciliación en caso de extravío',
        ],
    },
    {
        title: '6. Limitaciones de Responsabilidad',
        body: 'No nos responsabilizamos por:',
        items: [
            'Eventos de fuerza mayor',
            'Demoras por factores externos',
            'Pérdidas comerciales indirectas',
            'Contenido no declarado o prohibido',
        ],
    },
    {
        title: '7. Servicios de Reparto',
        items: [
            'Horario regular: 9:00 a.m. a 6:00 p.m.',
            'Entregas fuera de horario disponibles con cargo adicional',
            'Costos variables según ubicación',
            'Servicio sujeto a disponibilidad',
        ],
    },
    {
        title: '8. Precios y Facturación',
        items: [
            'Tarifas basadas en peso y volumen',
            'Cargos adicionales por servicios especiales',
            'Cliente responsable de multas por información errónea',
            'Pagos requeridos antes del envío',
        ],
    },
];

export default function Terminos() {
    return (
        <>
            <Head title="Términos y Condiciones" />

            <div className="mx-auto max-w-5xl px-4 py-16">
                <h1 className="text-center text-3xl font-bold">
                    Términos y Condiciones del Servicio
                </h1>
                <p className="text-muted-foreground mt-2 text-center">
                    Corporación Logístico Brayan Brush E.I.R.L.
                </p>

                <div className="mt-10 grid gap-6 md:grid-cols-2">
                    {SECCIONES.map((seccion) => (
                        <Card key={seccion.title}>
                            <CardHeader>
                                <CardTitle>{seccion.title}</CardTitle>
                            </CardHeader>
                            <CardContent className="text-muted-foreground text-sm">
                                {seccion.body && <p>{seccion.body}</p>}
                                {seccion.items && (
                                    <ul className="mt-2 list-disc space-y-1 pl-4">
                                        {seccion.items.map((item) => (
                                            <li key={item}>{item}</li>
                                        ))}
                                    </ul>
                                )}
                            </CardContent>
                        </Card>
                    ))}
                </div>
            </div>
        </>
    );
}

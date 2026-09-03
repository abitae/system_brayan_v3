import { Head, Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { create as contactoCreate } from '@/routes/contacto';

const RANGOS = [
    { rango: 'Hasta 5 kg', descripcion: 'Documentos y paquetes pequeños' },
    { rango: '5 kg - 20 kg', descripcion: 'Paquetes medianos' },
    { rango: '20 kg - 50 kg', descripcion: 'Carga pesada' },
    { rango: 'Más de 50 kg', descripcion: 'Carga especial / consolidada' },
];

export default function Tarifario() {
    return (
        <>
            <Head title="Tarifario" />

            <div className="mx-auto max-w-4xl px-4 py-16">
                <h1 className="text-3xl font-bold">Tarifario</h1>
                <p className="text-muted-foreground mt-2">
                    Nuestras tarifas se calculan según el peso, volumen y
                    destino del envío. Escríbenos con el detalle de tu
                    encomienda y te enviaremos una cotización personalizada.
                </p>

                <div className="mt-8 overflow-hidden rounded-lg border">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Rango de peso</TableHead>
                                <TableHead>Tipo de envío</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {RANGOS.map((rango) => (
                                <TableRow key={rango.rango}>
                                    <TableCell className="font-medium">
                                        {rango.rango}
                                    </TableCell>
                                    <TableCell className="text-muted-foreground">
                                        {rango.descripcion}
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                </div>

                <p className="text-muted-foreground mt-6 text-sm">
                    Las tarifas finales dependen de la ruta, el volumen y los
                    servicios adicionales solicitados (garantía, entrega a
                    domicilio, embalaje especial, entre otros).
                </p>

                <Button asChild className="mt-6">
                    <Link href={contactoCreate()}>Solicitar cotización</Link>
                </Button>
            </div>
        </>
    );
}

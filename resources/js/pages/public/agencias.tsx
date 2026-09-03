import { Head } from '@inertiajs/react';
import { Building2, Mail, MapPin, Phone } from 'lucide-react';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import type { SucursalPublica } from '@/types/public';

type Props = {
    sucursales: SucursalPublica[];
};

function formatUbicacion(sucursal: SucursalPublica) {
    const partes = [
        sucursal.distrito,
        sucursal.provincia,
        sucursal.departamento,
    ].filter(Boolean);

    return partes.join(', ');
}

export default function Agencias({ sucursales }: Props) {
    return (
        <>
            <Head title="Agencias y Terminales" />

            <div className="mx-auto max-w-6xl px-4 py-16">
                <div className="mb-10 text-center">
                    <h1 className="text-3xl font-bold">
                        Nuestras Agencias y Terminales
                    </h1>
                    <p className="text-muted-foreground mt-2">
                        CORPORACIÓN LOGÍSTICO BRAYAN BRUSH E.I.R.L.
                    </p>
                </div>

                {sucursales.length === 0 && (
                    <p className="text-muted-foreground text-center">
                        Aún no hay agencias registradas.
                    </p>
                )}

                <div className="grid gap-6 md:grid-cols-2">
                    {sucursales.map((sucursal) => (
                        <Card key={sucursal.id}>
                            <CardHeader>
                                <div className="flex items-center gap-3">
                                    <Building2 className="text-primary size-6" />
                                    <CardTitle>{sucursal.name}</CardTitle>
                                </div>
                            </CardHeader>
                            <CardContent className="text-muted-foreground space-y-2 text-sm">
                                {(sucursal.address ||
                                    formatUbicacion(sucursal)) && (
                                    <p className="flex items-start gap-2">
                                        <MapPin className="mt-0.5 size-4 shrink-0" />
                                        <span>
                                            {sucursal.address ??
                                                formatUbicacion(sucursal)}
                                        </span>
                                    </p>
                                )}
                                {sucursal.phone && (
                                    <p className="flex items-start gap-2">
                                        <Phone className="mt-0.5 size-4 shrink-0" />
                                        <span>{sucursal.phone}</span>
                                    </p>
                                )}
                                {sucursal.email && (
                                    <p className="flex items-start gap-2">
                                        <Mail className="mt-0.5 size-4 shrink-0" />
                                        <span>{sucursal.email}</span>
                                    </p>
                                )}
                            </CardContent>
                        </Card>
                    ))}
                </div>
            </div>
        </>
    );
}

import { Head } from '@inertiajs/react';
import { CheckCircle2, Circle, Search } from 'lucide-react';
import { FormEvent, useState } from 'react';
import TrackingController from '@/actions/App/Http/Controllers/Frontend/TrackingController';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { TrackingResult } from '@/types/public';

const ESTADOS: Record<string, string> = {
    REGISTRADO: 'Registrado',
    ENVIADO: 'En camino',
    RECIBIDO: 'En agencia de destino',
    ENTREGADO: 'Entregado',
    RETORNADO: 'Retornado a origen',
};

const HITOS: {
    key: keyof TrackingResult;
    label: string;
}[] = [
    { key: 'fecha_creacion', label: 'Registrado' },
    { key: 'fecha_envio', label: 'Enviado' },
    { key: 'fecha_recepcion', label: 'Recibido en destino' },
    { key: 'fecha_entrega', label: 'Entregado' },
    { key: 'fecha_retorno', label: 'Retornado' },
];

type Status = 'idle' | 'loading' | 'found' | 'not-found' | 'error';

export default function Rastrea() {
    const [code, setCode] = useState('');
    const [document, setDocument] = useState('');
    const [status, setStatus] = useState<Status>('idle');
    const [result, setResult] = useState<TrackingResult | null>(null);
    const [errorMessage, setErrorMessage] = useState('');

    async function submit(e: FormEvent) {
        e.preventDefault();
        setStatus('loading');
        setResult(null);
        setErrorMessage('');

        try {
            const response = await fetch(
                TrackingController.show.url({
                    query: { code, document },
                }),
                { headers: { Accept: 'application/json' } },
            );

            if (response.status === 404) {
                setStatus('not-found');
                return;
            }

            if (!response.ok) {
                const body = await response.json().catch(() => null);
                setErrorMessage(
                    body?.message ??
                        'No se pudo completar la búsqueda. Intenta nuevamente.',
                );
                setStatus('error');
                return;
            }

            const data = (await response.json()) as TrackingResult;
            setResult(data);
            setStatus('found');
        } catch {
            setErrorMessage(
                'No se pudo conectar con el servicio de rastreo. Intenta nuevamente.',
            );
            setStatus('error');
        }
    }

    return (
        <>
            <Head title="Rastrea tu Envío" />

            <div className="mx-auto max-w-3xl px-4 py-16">
                <div className="mb-8 text-center">
                    <h1 className="text-3xl font-bold">Rastrea tu Envío</h1>
                    <p className="text-muted-foreground mt-2">
                        Ingresa el código de guía y el número de documento del
                        remitente o destinatario para conocer el estado de tu
                        encomienda.
                    </p>
                </div>

                <Card>
                    <CardContent>
                        <form
                            onSubmit={submit}
                            className="grid gap-4 sm:grid-cols-[1fr_1fr_auto] sm:items-end"
                        >
                            <div className="grid gap-2">
                                <Label htmlFor="code">Código de guía</Label>
                                <Input
                                    id="code"
                                    value={code}
                                    onChange={(e) => setCode(e.target.value)}
                                    placeholder="Ej. LIM-11"
                                    required
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="document">
                                    DNI o RUC (remitente o destinatario)
                                </Label>
                                <Input
                                    id="document"
                                    value={document}
                                    onChange={(e) =>
                                        setDocument(e.target.value)
                                    }
                                    placeholder="Ej. 12345678"
                                    required
                                />
                            </div>
                            <Button
                                type="submit"
                                disabled={status === 'loading'}
                            >
                                <Search className="size-4" />
                                {status === 'loading'
                                    ? 'Buscando...'
                                    : 'Rastrear'}
                            </Button>
                        </form>
                    </CardContent>
                </Card>

                {status === 'not-found' && (
                    <Alert variant="destructive" className="mt-6">
                        <AlertTitle>No se encontró la encomienda</AlertTitle>
                        <AlertDescription>
                            Verifica que el código de guía y el documento sean
                            correctos.
                        </AlertDescription>
                    </Alert>
                )}

                {status === 'error' && (
                    <Alert variant="destructive" className="mt-6">
                        <AlertTitle>
                            No se pudo completar la búsqueda
                        </AlertTitle>
                        <AlertDescription>{errorMessage}</AlertDescription>
                    </Alert>
                )}

                {status === 'found' && result && (
                    <Card className="mt-6">
                        <CardContent className="space-y-6">
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <p className="text-muted-foreground text-xs">
                                        Código de guía
                                    </p>
                                    <p className="text-lg font-semibold">
                                        {result.code}
                                    </p>
                                </div>
                                <Badge className="text-sm">
                                    {ESTADOS[result.estado_encomienda] ??
                                        result.estado_encomienda}
                                </Badge>
                            </div>

                            <div className="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <p className="text-muted-foreground text-xs">
                                        Origen
                                    </p>
                                    <p className="font-medium">
                                        {result.name_origen || '—'}
                                    </p>
                                    <p className="text-muted-foreground text-sm">
                                        {result.lugar_origen}
                                    </p>
                                </div>
                                <div>
                                    <p className="text-muted-foreground text-xs">
                                        Destino
                                    </p>
                                    <p className="font-medium">
                                        {result.name_destino || '—'}
                                    </p>
                                    <p className="text-muted-foreground text-sm">
                                        {result.lugar_destino}
                                    </p>
                                </div>
                            </div>

                            {result.isHome && result.direccion_envio && (
                                <div>
                                    <p className="text-muted-foreground text-xs">
                                        Entrega a domicilio
                                    </p>
                                    <p className="font-medium">
                                        {result.direccion_envio}
                                    </p>
                                </div>
                            )}

                            <div>
                                <p className="text-muted-foreground mb-3 text-xs">
                                    Historial
                                </p>
                                <ul className="space-y-3">
                                    {HITOS.map((hito) => {
                                        const fecha = result[hito.key];

                                        if (
                                            hito.key === 'fecha_retorno' &&
                                            !fecha
                                        ) {
                                            return null;
                                        }

                                        return (
                                            <li
                                                key={hito.key}
                                                className="flex items-center gap-3"
                                            >
                                                {fecha ? (
                                                    <CheckCircle2 className="size-5 shrink-0 text-green-600" />
                                                ) : (
                                                    <Circle className="text-muted-foreground size-5 shrink-0" />
                                                )}
                                                <span
                                                    className={
                                                        fecha
                                                            ? 'font-medium'
                                                            : 'text-muted-foreground'
                                                    }
                                                >
                                                    {hito.label}
                                                </span>
                                                {fecha && (
                                                    <span className="text-muted-foreground ml-auto text-sm">
                                                        {fecha}
                                                    </span>
                                                )}
                                            </li>
                                        );
                                    })}
                                </ul>
                            </div>
                        </CardContent>
                    </Card>
                )}
            </div>
        </>
    );
}

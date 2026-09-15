import { Form, Head } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import { toast } from 'sonner';
import DespatcheController from '@/actions/App/Http/Controllers/Facturacion/DespatcheController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    create,
    index,
    searchEncomienda,
} from '@/routes/facturacion/despatches';
import { create as createEncomienda } from '@/routes/encomiendas';
import type {
    EncomiendaForDespatche,
    FacturacionSucursal,
} from '@/types/facturacion';

type Props = {
    sucursales: FacturacionSucursal[];
    prefillEncomienda: EncomiendaForDespatche | null;
    nextInvoice: '01' | '03' | null;
    documentFlow: boolean;
    activeSucursalId: number | null;
};

export default function DespatcheCreate({
    sucursales,
    prefillEncomienda,
    nextInvoice,
    documentFlow,
    activeSucursalId,
}: Props) {
    const [code, setCode] = useState(prefillEncomienda?.code ?? '');
    const [searching, setSearching] = useState(false);
    const [encomienda, setEncomienda] = useState<EncomiendaForDespatche | null>(
        prefillEncomienda,
    );
    const [sucursalId, setSucursalId] = useState(
        prefillEncomienda?.sucursal_remitente
            ? String(prefillEncomienda.sucursal_remitente.id)
            : String(activeSucursalId ?? sucursales[0]?.id ?? ''),
    );
    const [codTraslado, setCodTraslado] = useState('01');
    const [modTraslado, setModTraslado] = useState('02');
    const pesoTotal = useMemo(
        () =>
            encomienda?.paquetes.reduce(
                (total, paquete) => total + Number(paquete.peso || 0),
                0,
            ) ?? 0,
        [encomienda],
    );

    async function handleSearch() {
        if (!code) {
            return;
        }

        setSearching(true);

        try {
            const response = await fetch(
                searchEncomienda.url({ query: { code } }),
                { headers: { Accept: 'application/json' } },
            );
            const data = await response.json();

            if (data.encomienda) {
                setEncomienda(data.encomienda);
            } else {
                setEncomienda(null);
                toast.error(
                    data.message ??
                        'No se encontró una encomienda con ese código.',
                );
            }
        } catch {
            toast.error('No se pudo buscar la encomienda.');
        } finally {
            setSearching(false);
        }
    }

    return (
        <>
            <Head title="Emitir guía de remisión" />

            <div className="max-w-3xl space-y-6 p-4">
                <Heading
                    title="Emitir guía de remisión transportista"
                    description="La guía se genera a partir de una encomienda existente; remitente, destinatario, direcciones y peso se completan automáticamente y pueden corregirse antes de emitir."
                />

                <div className="space-y-3 rounded-lg border p-4">
                    <Label htmlFor="encomienda_code">
                        Código de encomienda
                    </Label>
                    <div className="flex gap-2">
                        <Input
                            id="encomienda_code"
                            value={code}
                            onChange={(e) => setCode(e.target.value)}
                            placeholder="Ej. ENC-00001"
                        />
                        <Button
                            type="button"
                            variant="outline"
                            disabled={searching}
                            onClick={handleSearch}
                        >
                            {searching ? 'Buscando...' : 'Buscar'}
                        </Button>
                    </div>
                    {encomienda && (
                        <div className="bg-muted/40 rounded-md border p-3 text-sm">
                            <p className="font-medium">
                                Encomienda {encomienda.code}
                            </p>
                            <p className="text-muted-foreground">
                                Remitente: {encomienda.remitente.name} ·
                                Destinatario: {encomienda.destinatario.name}
                            </p>
                        </div>
                    )}
                </div>

                <Form
                    {...DespatcheController.store.form()}
                    options={{ preserveScroll: true }}
                    onSuccess={() =>
                        toast.success('Guía de remisión emitida correctamente.')
                    }
                    className="space-y-4"
                >
                    {({ errors, processing }) => (
                        <>
                            <input
                                type="hidden"
                                name="encomienda_id"
                                value={encomienda?.id ?? ''}
                            />
                            <input
                                type="hidden"
                                name="document_flow"
                                value={documentFlow ? '1' : '0'}
                            />
                            <input
                                type="hidden"
                                name="next_invoice"
                                value={nextInvoice ?? ''}
                            />
                            <InputError message={errors.encomienda_id} />

                            <div className="grid grid-cols-3 gap-4">
                                <div className="grid gap-2">
                                    <Label htmlFor="sucursal_id">
                                        Sucursal
                                    </Label>
                                    <Select
                                        value={sucursalId}
                                        onValueChange={setSucursalId}
                                    >
                                        <SelectTrigger id="sucursal_id">
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {sucursales.map((sucursal) => (
                                                <SelectItem
                                                    key={sucursal.id}
                                                    value={String(sucursal.id)}
                                                >
                                                    {sucursal.name}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                    <input
                                        type="hidden"
                                        name="sucursal_id"
                                        value={sucursalId}
                                    />
                                    <InputError message={errors.sucursal_id} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="codTraslado">
                                        Motivo de traslado
                                    </Label>
                                    <Select
                                        value={codTraslado}
                                        onValueChange={setCodTraslado}
                                    >
                                        <SelectTrigger id="codTraslado">
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="01">
                                                Venta (01)
                                            </SelectItem>
                                            <SelectItem value="04">
                                                Traslado entre establecimientos
                                                (04)
                                            </SelectItem>
                                            <SelectItem value="13">
                                                Otros (13)
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                    <input
                                        type="hidden"
                                        name="codTraslado"
                                        value={codTraslado}
                                    />
                                    <InputError message={errors.codTraslado} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="modTraslado">
                                        Modalidad de traslado
                                    </Label>
                                    <Select
                                        value={modTraslado}
                                        onValueChange={setModTraslado}
                                    >
                                        <SelectTrigger id="modTraslado">
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="01">
                                                Transporte público (01)
                                            </SelectItem>
                                            <SelectItem value="02">
                                                Transporte privado (02)
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                    <input
                                        type="hidden"
                                        name="modTraslado"
                                        value={modTraslado}
                                    />
                                    <InputError message={errors.modTraslado} />
                                </div>
                            </div>

                            <div className="grid grid-cols-2 gap-4">
                                <div className="grid gap-2">
                                    <Label htmlFor="partida_direccion">
                                        Dirección de partida
                                    </Label>
                                    <Input
                                        id="partida_direccion"
                                        name="partida_direccion"
                                        defaultValue={
                                            encomienda?.partida_direccion ??
                                            encomienda?.sucursal_remitente
                                                ?.address ??
                                            ''
                                        }
                                        key={`partida-${encomienda?.id ?? 'none'}`}
                                    />
                                    <InputError
                                        message={errors.partida_direccion}
                                    />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="partida_ubigueo">
                                        Ubigeo de partida
                                    </Label>
                                    <Input
                                        id="partida_ubigueo"
                                        name="partida_ubigueo"
                                        defaultValue={
                                            encomienda?.partida_ubigeo ??
                                            encomienda?.sucursal_remitente
                                                ?.ubigeo ??
                                            ''
                                        }
                                        key={`partida-ubigeo-${encomienda?.id ?? 'none'}`}
                                    />
                                    <InputError
                                        message={errors.partida_ubigueo}
                                    />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="llegada_direccion">
                                        Dirección de llegada
                                    </Label>
                                    <Input
                                        id="llegada_direccion"
                                        name="llegada_direccion"
                                        defaultValue={
                                            encomienda?.llegada_direccion ??
                                            encomienda?.sucursal_destinatario
                                                ?.address ??
                                            ''
                                        }
                                        key={`llegada-${encomienda?.id ?? 'none'}`}
                                    />
                                    <InputError
                                        message={errors.llegada_direccion}
                                    />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="llegada_ubigueo">
                                        Ubigeo de llegada
                                    </Label>
                                    <Input
                                        id="llegada_ubigueo"
                                        name="llegada_ubigueo"
                                        defaultValue={
                                            encomienda?.llegada_ubigeo ??
                                            encomienda?.sucursal_destinatario
                                                ?.ubigeo ??
                                            ''
                                        }
                                        key={`llegada-ubigeo-${encomienda?.id ?? 'none'}`}
                                    />
                                    <InputError
                                        message={errors.llegada_ubigueo}
                                    />
                                </div>
                            </div>

                            <div className="grid grid-cols-2 gap-4">
                                <div className="grid gap-2">
                                    <Label htmlFor="chofer_nombres">
                                        Nombres del chofer
                                    </Label>
                                    <Input
                                        id="chofer_nombres"
                                        name="chofer_nombres"
                                        defaultValue={
                                            encomienda?.transportista?.name ??
                                            ''
                                        }
                                        key={`chofer-nombres-${encomienda?.id ?? 'none'}`}
                                    />
                                    <InputError
                                        message={errors.chofer_nombres}
                                    />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="chofer_apellidos">
                                        Apellidos del chofer
                                    </Label>
                                    <Input
                                        id="chofer_apellidos"
                                        name="chofer_apellidos"
                                        defaultValue={
                                            encomienda?.transportista?.name ??
                                            ''
                                        }
                                        key={`chofer-apellidos-${encomienda?.id ?? 'none'}`}
                                    />
                                    <InputError
                                        message={errors.chofer_apellidos}
                                    />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="chofer_nroDoc">
                                        Nro. documento del chofer
                                    </Label>
                                    <Input
                                        id="chofer_nroDoc"
                                        name="chofer_nroDoc"
                                        defaultValue={
                                            encomienda?.transportista?.dni ?? ''
                                        }
                                        key={`chofer-doc-${encomienda?.id ?? 'none'}`}
                                    />
                                    <InputError
                                        message={errors.chofer_nroDoc}
                                    />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="chofer_licencia">
                                        Licencia del chofer
                                    </Label>
                                    <Input
                                        id="chofer_licencia"
                                        name="chofer_licencia"
                                        defaultValue={
                                            encomienda?.transportista
                                                ?.licencia ?? ''
                                        }
                                        key={`chofer-licencia-${encomienda?.id ?? 'none'}`}
                                    />
                                    <InputError
                                        message={errors.chofer_licencia}
                                    />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="vehiculo_placa">
                                        Placa del vehículo
                                    </Label>
                                    <Input
                                        id="vehiculo_placa"
                                        name="vehiculo_placa"
                                        defaultValue={
                                            encomienda?.vehiculo?.placa ?? ''
                                        }
                                        key={`vehiculo-${encomienda?.id ?? 'none'}`}
                                    />
                                    <InputError
                                        message={errors.vehiculo_placa}
                                    />
                                </div>
                                <div className="grid grid-cols-2 gap-2">
                                    <div className="grid gap-2">
                                        <Label htmlFor="pesoTotal">Peso</Label>
                                        <Input
                                            id="pesoTotal"
                                            name="pesoTotal"
                                            value={pesoTotal}
                                            readOnly
                                        />
                                        <InputError
                                            message={errors.pesoTotal}
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="undPesoTotal">
                                            Unidad
                                        </Label>
                                        <Input
                                            id="undPesoTotal"
                                            name="undPesoTotal"
                                            defaultValue="KGM"
                                        />
                                        <InputError
                                            message={errors.undPesoTotal}
                                        />
                                    </div>
                                </div>
                            </div>

                            <div className="flex justify-end gap-2">
                                <Button type="button" variant="outline" asChild>
                                    <a
                                        href={
                                            documentFlow && encomienda
                                                ? createEncomienda({
                                                      query: {
                                                          registered:
                                                              encomienda.id,
                                                          guide: 1,
                                                          invoice:
                                                              nextInvoice ??
                                                              'none',
                                                      },
                                                  }).url
                                                : index().url
                                        }
                                    >
                                        Cancelar
                                    </a>
                                </Button>
                                <Button disabled={processing || !encomienda}>
                                    Emitir guía de remisión
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

DespatcheCreate.layout = {
    breadcrumbs: [
        { title: 'Guías de remisión', href: index() },
        { title: 'Emitir', href: create() },
    ],
};

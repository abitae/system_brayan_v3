import { Head, router } from '@inertiajs/react';
import { Filter, Pencil, Send } from 'lucide-react';
import { FormEvent, useMemo, useState } from 'react';
import { toast } from 'sonner';
import EncomiendaEnvioController from '@/actions/App/Http/Controllers/Package/EncomiendaEnvioController';
import { enviar } from '@/routes/encomiendas';
import Heading from '@/components/heading';
import { IconActionButton } from '@/components/icon-action-button';
import InputError from '@/components/input-error';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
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
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import Pagination from '@/components/pagination';
import type { Sucursal, SucursalConfiguration } from '@/types/configuration';
import type { SunatMotivo } from '@/types/facturacion';
import type { Encomienda, Paquete } from '@/types/package';
import type { Paginated } from '@/types/pagination';

type Props = {
    encomiendas: Paginated<Encomienda>;
    destinos: Sucursal[];
    ruta: SucursalConfiguration | null;
    sucursalDestId: number;
    unidades: SunatMotivo[];
    filters: { search: string; fecha: string };
};

type PaqueteLine = {
    key: string;
    cantidad: number;
    und_medida: string;
    description: string;
    peso: number;
    amount: number;
};

function money(value: string | number) {
    return `S/ ${Number(value).toFixed(2)}`;
}

function toPaqueteLines(paquetes: Paquete[] | undefined): PaqueteLine[] {
    return (paquetes ?? []).map((p) => ({
        key: crypto.randomUUID(),
        cantidad: Number(p.cantidad),
        und_medida: p.und_medida,
        description: p.description,
        peso: Number(p.peso),
        amount: Number(p.amount),
    }));
}

export default function EncomiendasEnviar({
    encomiendas,
    destinos,
    ruta,
    sucursalDestId,
    unidades,
    filters,
}: Props) {
    const [search, setSearch] = useState(filters.search ?? '');
    const [fecha, setFecha] = useState(filters.fecha ?? '');
    const [selected, setSelected] = useState<number[]>([]);
    const [confirmOpen, setConfirmOpen] = useState(false);
    const [sending, setSending] = useState(false);
    const [editing, setEditing] = useState<Encomienda | null>(null);

    function navigate(params: Record<string, string>) {
        router.get(
            enviar.url(),
            {
                search,
                fecha,
                sucursal_dest_id: String(sucursalDestId),
                ...params,
            },
            { preserveState: true, replace: true },
        );
    }

    function submitFilters(e: FormEvent) {
        e.preventDefault();
        setSelected([]);
        navigate({});
    }

    function changeDestino(value: string) {
        setSelected([]);
        router.get(
            enviar.url(),
            { search, fecha, sucursal_dest_id: value },
            { preserveState: true, replace: true },
        );
    }

    const allSelected =
        encomiendas.data.length > 0 &&
        encomiendas.data.every((e) => selected.includes(e.id));

    function toggleAll(checked: boolean) {
        setSelected(checked ? encomiendas.data.map((e) => e.id) : []);
    }

    function toggleOne(id: number, checked: boolean) {
        setSelected((prev) =>
            checked ? [...prev, id] : prev.filter((i) => i !== id),
        );
    }

    function sendSelected() {
        if (selected.length === 0) return;
        setSending(true);
        router.post(
            EncomiendaEnvioController.store.url(),
            { ids: selected, sucursal_dest_id: sucursalDestId },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setSelected([]);
                    setConfirmOpen(false);
                },
                onError: () => toast.error('No se pudo enviar la selección.'),
                onFinish: () => setSending(false),
            },
        );
    }

    if (destinos.length === 0) {
        return (
            <>
                <Head title="Enviar encomiendas" />
                <div className="space-y-6 p-4">
                    <Heading
                        title="Enviar encomiendas"
                        description="Envío masivo de encomiendas hacia una sucursal destino."
                    />
                    <Alert variant="destructive">
                        <AlertTitle>
                            No hay rutas activas configuradas
                        </AlertTitle>
                        <AlertDescription>
                            Configure al menos una ruta activa desde su sucursal
                            en Configuración → Rutas antes de enviar
                            encomiendas.
                        </AlertDescription>
                    </Alert>
                </div>
            </>
        );
    }

    return (
        <>
            <Head title="Enviar encomiendas" />

            <div className="space-y-6 p-4">
                <Heading
                    title="Enviar encomiendas"
                    description="Envío masivo de encomiendas Registradas/Retornadas hacia una sucursal destino."
                />

                <div className="grid gap-2 rounded-lg border p-4 md:max-w-sm">
                    <Label>Sucursal destino</Label>
                    <Select
                        value={String(sucursalDestId)}
                        onValueChange={changeDestino}
                    >
                        <SelectTrigger>
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            {destinos.map((d) => (
                                <SelectItem key={d.id} value={String(d.id)}>
                                    {d.name}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                    {ruta && (
                        <p className="text-muted-foreground text-xs">
                            Vehículo: {ruta.vehiculo?.placa ?? '—'} ·
                            Transportista: {ruta.transportista?.name ?? '—'}
                        </p>
                    )}
                </div>

                <form
                    onSubmit={submitFilters}
                    className="flex flex-wrap items-center gap-2"
                >
                    <Input
                        placeholder="Buscar por código, remitente o destinatario"
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        className="max-w-xs"
                    />
                    <Input
                        type="date"
                        value={fecha}
                        onChange={(e) => setFecha(e.target.value)}
                        className="max-w-40"
                    />
                    <IconActionButton
                        icon={Filter}
                        label="Filtrar"
                        variant="outline"
                        type="submit"
                    />
                </form>

                <div className="flex items-center justify-between rounded-lg border px-4 py-2">
                    <p className="text-sm">
                        {selected.length} encomienda(s) seleccionada(s)
                    </p>
                    <IconActionButton
                        icon={Send}
                        label="Enviar seleccionadas"
                        variant="default"
                        disabled={selected.length === 0}
                        onClick={() => setConfirmOpen(true)}
                    />
                </div>

                <div className="overflow-hidden rounded-lg border">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead className="w-10">
                                    <Checkbox
                                        checked={allSelected}
                                        onCheckedChange={(v) =>
                                            toggleAll(v === true)
                                        }
                                    />
                                </TableHead>
                                <TableHead>Código</TableHead>
                                <TableHead>Remitente</TableHead>
                                <TableHead>Destinatario</TableHead>
                                <TableHead>Modalidad</TableHead>
                                <TableHead>Comprobante</TableHead>
                                <TableHead className="text-right">
                                    Monto
                                </TableHead>
                                <TableHead className="text-right">
                                    Acciones
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {encomiendas.data.map((e) => (
                                <TableRow key={e.id}>
                                    <TableCell>
                                        <Checkbox
                                            checked={selected.includes(e.id)}
                                            onCheckedChange={(v) =>
                                                toggleOne(e.id, v === true)
                                            }
                                        />
                                    </TableCell>
                                    <TableCell className="font-medium">
                                        {e.code}
                                    </TableCell>
                                    <TableCell>{e.remitente?.name}</TableCell>
                                    <TableCell>
                                        {e.destinatario?.name}
                                    </TableCell>
                                    <TableCell>
                                        <Badge variant="secondary">
                                            {e.isHome ? 'Domicilio' : 'Agencia'}
                                        </Badge>
                                    </TableCell>
                                    <TableCell>{e.tipo_comprobante}</TableCell>
                                    <TableCell className="text-right">
                                        {money(e.monto)}
                                    </TableCell>
                                    <TableCell className="text-right">
                                        {e.tipo_comprobante === 'TICKET' && (
                                            <IconActionButton
                                                icon={Pencil}
                                                label="Editar"
                                                variant="outline"
                                                onClick={() => setEditing(e)}
                                            />
                                        )}
                                    </TableCell>
                                </TableRow>
                            ))}
                            {encomiendas.data.length === 0 && (
                                <TableRow>
                                    <TableCell
                                        colSpan={8}
                                        className="text-muted-foreground text-center"
                                    >
                                        No hay encomiendas pendientes de envío
                                        para este destino.
                                    </TableCell>
                                </TableRow>
                            )}
                        </TableBody>
                    </Table>
                </div>

                <Pagination paginator={encomiendas} />
            </div>

            <Dialog open={confirmOpen} onOpenChange={setConfirmOpen}>
                <DialogContent className="max-w-md">
                    <DialogHeader>
                        <DialogTitle>Confirmar envío</DialogTitle>
                    </DialogHeader>
                    <div className="space-y-2 text-sm">
                        <p>
                            Se enviarán {selected.length} encomienda(s) hacia{' '}
                            <span className="font-medium">
                                {ruta?.destino?.name}
                            </span>
                            .
                        </p>
                        <p className="text-muted-foreground">
                            Vehículo: {ruta?.vehiculo?.placa ?? '—'} ·
                            Transportista: {ruta?.transportista?.name ?? '—'}
                        </p>
                        <p className="text-muted-foreground">
                            La ruta utilizada quedará desactivada al confirmar
                            el envío.
                        </p>
                    </div>
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => setConfirmOpen(false)}
                        >
                            Cancelar
                        </Button>
                        <Button disabled={sending} onClick={sendSelected}>
                            Confirmar envío
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>

            {editing && (
                <EditEncomiendaDialog
                    encomienda={editing}
                    unidades={unidades}
                    onClose={() => setEditing(null)}
                />
            )}
        </>
    );
}

function EditEncomiendaDialog({
    encomienda,
    unidades,
    onClose,
}: {
    encomienda: Encomienda;
    unidades: SunatMotivo[];
    onClose: () => void;
}) {
    const [destinatarioAddress, setDestinatarioAddress] = useState(
        encomienda.destinatario?.address ?? '',
    );
    const [destinatarioPhone, setDestinatarioPhone] = useState(
        encomienda.destinatario?.phone ?? '',
    );
    const [isHome, setIsHome] = useState(encomienda.isHome);
    const [paquetes, setPaquetes] = useState<PaqueteLine[]>(() =>
        toPaqueteLines(encomienda.paquetes),
    );
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [processing, setProcessing] = useState(false);

    const [draftCantidad, setDraftCantidad] = useState('1');
    const [draftUnd, setDraftUnd] = useState(unidades[0]?.codigo ?? '');
    const [draftDescripcion, setDraftDescripcion] = useState('');
    const [draftPeso, setDraftPeso] = useState('');
    const [draftAmount, setDraftAmount] = useState('');
    const guideDataLocked = encomienda.doc_guia !== null;
    const packagesLocked =
        guideDataLocked ||
        encomienda.estado_pago === 'PAGADO' ||
        encomienda.doc_factura !== null;

    const total = useMemo(
        () => paquetes.reduce((sum, p) => sum + p.cantidad * p.amount, 0),
        [paquetes],
    );

    function addPaquete() {
        const cantidad = Number(draftCantidad);
        const peso = Number(draftPeso);
        const amount = Number(draftAmount);
        if (!draftDescripcion || !draftUnd || cantidad <= 0 || amount <= 0) {
            toast.error('Complete cantidad, unidad, descripción y precio.');
            return;
        }
        setPaquetes((prev) => [
            ...prev,
            {
                key: crypto.randomUUID(),
                cantidad,
                und_medida: draftUnd,
                description: draftDescripcion,
                peso,
                amount,
            },
        ]);
        setDraftCantidad('1');
        setDraftDescripcion('');
        setDraftPeso('');
        setDraftAmount('');
    }

    function removePaquete(key: string) {
        setPaquetes((prev) => prev.filter((p) => p.key !== key));
    }

    function submit() {
        if (paquetes.length === 0) {
            toast.error('La encomienda debe tener al menos un paquete.');
            return;
        }
        setProcessing(true);
        router.put(
            EncomiendaEnvioController.update.url({
                encomienda: encomienda.id,
            }),
            {
                destinatario_address: destinatarioAddress,
                destinatario_phone: destinatarioPhone,
                isHome,
                paquetes,
            },
            {
                preserveScroll: true,
                onSuccess: () => onClose(),
                onError: (e) =>
                    setErrors(e as unknown as Record<string, string>),
                onFinish: () => setProcessing(false),
            },
        );
    }

    return (
        <Dialog open onOpenChange={(open) => !open && onClose()}>
            <DialogContent className="max-w-2xl">
                <DialogHeader>
                    <DialogTitle>
                        Editar encomienda {encomienda.code}
                    </DialogTitle>
                </DialogHeader>

                <div className="space-y-4">
                    {guideDataLocked && (
                        <Alert>
                            <AlertTitle>
                                Datos respaldados por una guía
                            </AlertTitle>
                            <AlertDescription>
                                La dirección, modalidad de entrega y paquetes no
                                pueden modificarse porque la guía de remisión ya
                                fue emitida. El teléfono todavía puede
                                corregirse.
                            </AlertDescription>
                        </Alert>
                    )}
                    {!guideDataLocked && packagesLocked && (
                        <Alert>
                            <AlertTitle>Importes bloqueados</AlertTitle>
                            <AlertDescription>
                                Los paquetes no pueden modificarse porque la
                                encomienda ya fue pagada o facturada.
                            </AlertDescription>
                        </Alert>
                    )}
                    <div className="grid grid-cols-2 gap-4">
                        <div className="grid gap-2">
                            <Label>Dirección destinatario</Label>
                            <Input
                                value={destinatarioAddress}
                                disabled={guideDataLocked}
                                onChange={(e) =>
                                    setDestinatarioAddress(e.target.value)
                                }
                            />
                        </div>
                        <div className="grid gap-2">
                            <Label>Teléfono destinatario</Label>
                            <Input
                                value={destinatarioPhone}
                                onChange={(e) =>
                                    setDestinatarioPhone(e.target.value)
                                }
                            />
                        </div>
                    </div>
                    <InputError message={errors.destinatario_address} />

                    <div className="flex items-center justify-between rounded-lg border px-4 py-3">
                        <p className="text-sm font-medium">
                            Entrega a domicilio
                        </p>
                        <Checkbox
                            checked={isHome}
                            disabled={guideDataLocked}
                            onCheckedChange={(v) => setIsHome(v === true)}
                        />
                    </div>

                    <div className="rounded-xl border p-4">
                        <div className="grid grid-cols-5 gap-2">
                            <Input
                                type="number"
                                min="0.01"
                                step="0.01"
                                placeholder="Cant."
                                value={draftCantidad}
                                disabled={packagesLocked}
                                onChange={(e) =>
                                    setDraftCantidad(e.target.value)
                                }
                            />
                            <Select
                                value={draftUnd}
                                onValueChange={setDraftUnd}
                                disabled={packagesLocked}
                            >
                                <SelectTrigger>
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    {unidades.map((u) => (
                                        <SelectItem
                                            key={u.codigo}
                                            value={u.codigo}
                                        >
                                            {u.codigo}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            <Input
                                placeholder="Descripción"
                                value={draftDescripcion}
                                disabled={packagesLocked}
                                onChange={(e) =>
                                    setDraftDescripcion(e.target.value)
                                }
                            />
                            <Input
                                type="number"
                                min="0"
                                step="0.01"
                                placeholder="Peso"
                                value={draftPeso}
                                disabled={packagesLocked}
                                onChange={(e) => setDraftPeso(e.target.value)}
                            />
                            <Input
                                type="number"
                                min="0.01"
                                step="0.01"
                                placeholder="P. Unit."
                                value={draftAmount}
                                disabled={packagesLocked}
                                onChange={(e) => setDraftAmount(e.target.value)}
                            />
                        </div>
                        <div className="mt-2 flex justify-end">
                            <Button
                                type="button"
                                size="sm"
                                onClick={addPaquete}
                                disabled={packagesLocked}
                            >
                                Agregar paquete
                            </Button>
                        </div>
                    </div>

                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Cant.</TableHead>
                                <TableHead>Descripción</TableHead>
                                <TableHead className="text-right">
                                    Subtotal
                                </TableHead>
                                <TableHead />
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {paquetes.map((p) => (
                                <TableRow key={p.key}>
                                    <TableCell>
                                        {p.cantidad} {p.und_medida}
                                    </TableCell>
                                    <TableCell>{p.description}</TableCell>
                                    <TableCell className="text-right">
                                        {money(p.cantidad * p.amount)}
                                    </TableCell>
                                    <TableCell>
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant="ghost"
                                            disabled={packagesLocked}
                                            onClick={() => removePaquete(p.key)}
                                        >
                                            Quitar
                                        </Button>
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                    <InputError message={errors.paquetes} />
                    <p className="text-right text-sm font-semibold">
                        Total: {money(total)}
                    </p>
                </div>

                <DialogFooter>
                    <Button type="button" variant="outline" onClick={onClose}>
                        Cancelar
                    </Button>
                    <Button disabled={processing} onClick={submit}>
                        Guardar cambios
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}

EncomiendasEnviar.layout = {
    breadcrumbs: [{ title: 'Enviar encomiendas', href: enviar() }],
};

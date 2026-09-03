import { router } from '@inertiajs/react';
import { Filter, PackageCheck } from 'lucide-react';
import { FormEvent, useState } from 'react';
import { toast } from 'sonner';
import CustomerController from '@/actions/App/Http/Controllers/Package/CustomerController';
import Heading from '@/components/heading';
import { IconActionButton } from '@/components/icon-action-button';
import InputError from '@/components/input-error';
import Pagination from '@/components/pagination';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    InputOTP,
    InputOTPGroup,
    InputOTPSlot,
} from '@/components/ui/input-otp';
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
import type { Customer, Encomienda } from '@/types/package';
import type { Paginated } from '@/types/pagination';

type Props = {
    title: string;
    description: string;
    encomiendas: Paginated<Encomienda>;
    filters: { search: string; fecha: string };
    metodosPago: string[];
    isHome: boolean;
    listUrl: string;
    storeUrl: (encomiendaId: number) => string;
};

function money(value: string | number) {
    return `S/ ${Number(value).toFixed(2)}`;
}

export function EncomiendaEntregaList({
    title,
    description,
    encomiendas,
    filters,
    metodosPago,
    isHome,
    listUrl,
    storeUrl,
}: Props) {
    const [search, setSearch] = useState(filters.search ?? '');
    const [fecha, setFecha] = useState(filters.fecha ?? '');
    const [target, setTarget] = useState<Encomienda | null>(null);

    function submitFilters(e: FormEvent) {
        e.preventDefault();
        router.get(
            listUrl,
            { search, fecha },
            { preserveState: true, replace: true },
        );
    }

    return (
        <>
            <div className="space-y-6 p-4">
                <Heading title={title} description={description} />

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
                        type="submit"
                        icon={Filter}
                        label="Filtrar"
                        variant="outline"
                    />
                </form>

                <div className="overflow-hidden rounded-lg border">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Código</TableHead>
                                <TableHead>Remitente</TableHead>
                                <TableHead>Destinatario</TableHead>
                                <TableHead>Pago</TableHead>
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
                                    <TableCell className="font-medium">
                                        {e.code}
                                    </TableCell>
                                    <TableCell>{e.remitente?.name}</TableCell>
                                    <TableCell>
                                        {e.destinatario?.name}
                                    </TableCell>
                                    <TableCell>
                                        <Badge
                                            variant={
                                                e.estado_pago === 'PAGADO'
                                                    ? 'default'
                                                    : 'secondary'
                                            }
                                        >
                                            {e.estado_pago}
                                        </Badge>
                                    </TableCell>
                                    <TableCell className="text-right">
                                        {money(e.monto)}
                                    </TableCell>
                                    <TableCell className="text-right">
                                        <IconActionButton
                                            icon={PackageCheck}
                                            label="Entregar"
                                            variant="default"
                                            onClick={() => setTarget(e)}
                                        />
                                    </TableCell>
                                </TableRow>
                            ))}
                            {encomiendas.data.length === 0 && (
                                <TableRow>
                                    <TableCell
                                        colSpan={6}
                                        className="text-muted-foreground text-center"
                                    >
                                        No hay encomiendas pendientes de
                                        entrega.
                                    </TableCell>
                                </TableRow>
                            )}
                        </TableBody>
                    </Table>
                </div>

                <Pagination paginator={encomiendas} />
            </div>

            {target && (
                <EntregaDialog
                    encomienda={target}
                    metodosPago={metodosPago}
                    isHome={isHome}
                    storeUrl={storeUrl(target.id)}
                    onClose={() => setTarget(null)}
                />
            )}
        </>
    );
}

function EntregaDialog({
    encomienda,
    metodosPago,
    isHome,
    storeUrl,
    onClose,
}: {
    encomienda: Encomienda;
    metodosPago: string[];
    isHome: boolean;
    storeUrl: string;
    onClose: () => void;
}) {
    const isContraEntrega = encomienda.estado_pago !== 'PAGADO';

    const [documento, setDocumento] = useState('');
    const [pin, setPin] = useState('');

    const [facturacion, setFacturacion] = useState<Customer | null>(
        encomienda.facturacion ?? null,
    );
    const [facturacionTypeCode, setFacturacionTypeCode] = useState(
        encomienda.facturacion?.type_code ?? '1',
    );
    const [facturacionCode, setFacturacionCode] = useState(
        encomienda.facturacion?.code ?? '',
    );
    const [facturacionAddress, setFacturacionAddress] = useState(
        encomienda.facturacion?.address ?? '',
    );
    const [facturacionPhone, setFacturacionPhone] = useState(
        encomienda.facturacion?.phone ?? '',
    );
    const [searching, setSearching] = useState(false);

    const [tipoComprobante, setTipoComprobante] = useState(
        encomienda.tipo_comprobante,
    );
    const [metodoPago, setMetodoPago] = useState(
        encomienda.metodo_pago ?? metodosPago[0],
    );
    const [montoDescuento, setMontoDescuento] = useState('');
    const [motivoDescuento, setMotivoDescuento] = useState('');

    const [errors, setErrors] = useState<Record<string, string>>({});
    const [processing, setProcessing] = useState(false);

    async function searchFacturacion() {
        if (!facturacionCode) return;
        setSearching(true);
        try {
            const response = await fetch(
                CustomerController.search.url({
                    query: {
                        type_code: facturacionTypeCode,
                        code: facturacionCode,
                    },
                }),
                { headers: { Accept: 'application/json' } },
            );
            const json = await response.json();
            if (!json.customer) {
                toast.error('El cliente no existe. Verifique el documento.');
                setFacturacion(null);
                return;
            }
            setFacturacion(json.customer);
            setFacturacionAddress(json.customer.address ?? '');
            setFacturacionPhone(json.customer.phone ?? '');
        } finally {
            setSearching(false);
        }
    }

    function submit() {
        if (!isHome && pin.length !== 3) {
            toast.error('Ingrese el PIN de 3 dígitos.');
            return;
        }
        if (isContraEntrega && !facturacion) {
            toast.error('Busque y confirme el cliente de facturación.');
            return;
        }
        if (
            isContraEntrega &&
            tipoComprobante === 'FACTURA' &&
            facturacion?.type_code !== '6'
        ) {
            toast.error('Una Factura requiere un cliente con RUC.');
            return;
        }

        setProcessing(true);
        router.post(
            storeUrl,
            {
                documento,
                pin: isHome ? '123' : pin,
                ...(isContraEntrega
                    ? {
                          customer_fact_id: facturacion?.id,
                          customer_fact_address: facturacionAddress,
                          customer_fact_phone: facturacionPhone,
                          tipo_comprobante: tipoComprobante,
                          metodo_pago: metodoPago,
                          monto_descuento: montoDescuento || null,
                          motivo_descuento: motivoDescuento || null,
                      }
                    : {}),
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
            <DialogContent className="max-w-lg">
                <DialogHeader>
                    <DialogTitle>
                        Entregar encomienda {encomienda.code}
                    </DialogTitle>
                </DialogHeader>

                <div className="space-y-4 text-sm">
                    <div className="grid gap-2">
                        <Label>Documento del destinatario</Label>
                        <Input
                            value={documento}
                            onChange={(e) => setDocumento(e.target.value)}
                            placeholder="DNI/RUC mostrado por el destinatario"
                        />
                        <InputError message={errors.documento} />
                    </div>

                    {!isHome && (
                        <div className="grid justify-items-center gap-2">
                            <Label>PIN de entrega</Label>
                            <InputOTP
                                maxLength={3}
                                value={pin}
                                onChange={setPin}
                            >
                                <InputOTPGroup>
                                    <InputOTPSlot index={0} />
                                    <InputOTPSlot index={1} />
                                    <InputOTPSlot index={2} />
                                </InputOTPGroup>
                            </InputOTP>
                        </div>
                    )}
                    <InputError message={errors.pin} />

                    {isContraEntrega && (
                        <div className="space-y-3 rounded-lg border p-4">
                            <Alert>
                                <AlertTitle>Cobro contra entrega</AlertTitle>
                                <AlertDescription>
                                    Monto a cobrar: {money(encomienda.monto)}
                                </AlertDescription>
                            </Alert>

                            <div className="grid grid-cols-4 gap-2">
                                <Select
                                    value={facturacionTypeCode}
                                    onValueChange={setFacturacionTypeCode}
                                >
                                    <SelectTrigger>
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="1">DNI</SelectItem>
                                        <SelectItem value="6">RUC</SelectItem>
                                        <SelectItem value="0">Otro</SelectItem>
                                    </SelectContent>
                                </Select>
                                <Input
                                    className="col-span-2"
                                    placeholder="Documento"
                                    value={facturacionCode}
                                    onChange={(e) =>
                                        setFacturacionCode(e.target.value)
                                    }
                                />
                                <Button
                                    type="button"
                                    onClick={searchFacturacion}
                                    disabled={searching}
                                >
                                    Buscar
                                </Button>
                            </div>
                            {facturacion && (
                                <p className="text-muted-foreground">
                                    {facturacion.name} · {facturacion.code}
                                </p>
                            )}
                            <InputError message={errors.customer_fact_id} />

                            <div className="grid grid-cols-2 gap-2">
                                <div className="grid gap-2">
                                    <Label>Comprobante</Label>
                                    <Select
                                        value={tipoComprobante}
                                        onValueChange={setTipoComprobante}
                                    >
                                        <SelectTrigger>
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="TICKET">
                                                Ticket
                                            </SelectItem>
                                            <SelectItem value="BOLETA">
                                                Boleta
                                            </SelectItem>
                                            <SelectItem value="FACTURA">
                                                Factura
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                </div>
                                <div className="grid gap-2">
                                    <Label>Método de pago</Label>
                                    <Select
                                        value={metodoPago}
                                        onValueChange={setMetodoPago}
                                    >
                                        <SelectTrigger>
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {metodosPago.map((m) => (
                                                <SelectItem key={m} value={m}>
                                                    {m}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </div>
                            </div>

                            {tipoComprobante === 'TICKET' && (
                                <div className="grid grid-cols-2 gap-2">
                                    <div className="grid gap-2">
                                        <Label>Descuento (opcional)</Label>
                                        <Input
                                            type="number"
                                            min="0"
                                            step="0.01"
                                            value={montoDescuento}
                                            onChange={(e) =>
                                                setMontoDescuento(
                                                    e.target.value,
                                                )
                                            }
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label>Motivo</Label>
                                        <Input
                                            value={motivoDescuento}
                                            onChange={(e) =>
                                                setMotivoDescuento(
                                                    e.target.value,
                                                )
                                            }
                                        />
                                    </div>
                                </div>
                            )}
                            <InputError message={errors.monto_descuento} />
                        </div>
                    )}
                    <InputError message={errors.encomienda} />
                    <InputError message={errors.caja} />
                </div>

                <DialogFooter>
                    <Button type="button" variant="outline" onClick={onClose}>
                        Cancelar
                    </Button>
                    <Button disabled={processing} onClick={submit}>
                        Confirmar entrega
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}

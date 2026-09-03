import { Head, router } from '@inertiajs/react';
import { Filter, ShieldCheck } from 'lucide-react';
import { FormEvent, useState } from 'react';
import { toast } from 'sonner';
import EncomiendaRetornoController from '@/actions/App/Http/Controllers/Package/EncomiendaRetornoController';
import Heading from '@/components/heading';
import { IconActionButton } from '@/components/icon-action-button';
import InputError from '@/components/input-error';
import Pagination from '@/components/pagination';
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
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { retorno } from '@/routes/encomiendas';
import type { Encomienda } from '@/types/package';
import type { Paginated } from '@/types/pagination';

type Props = {
    encomiendas: Paginated<Encomienda>;
    filters: { search: string };
};

function money(value: string | number) {
    return `S/ ${Number(value).toFixed(2)}`;
}

export default function EncomiendasRetorno({ encomiendas, filters }: Props) {
    const [search, setSearch] = useState(filters.search ?? '');
    const [target, setTarget] = useState<Encomienda | null>(null);

    function submitFilters(e: FormEvent) {
        e.preventDefault();
        router.get(
            retorno.url(),
            { search },
            { preserveState: true, replace: true },
        );
    }

    return (
        <>
            <Head title="Retorno de encomiendas" />

            <div className="space-y-6 p-4">
                <Heading
                    title="Retorno de encomiendas"
                    description="Encomiendas a domicilio recibidas y marcadas para retorno tras un intento de entrega fallido."
                />

                <form
                    onSubmit={submitFilters}
                    className="flex flex-wrap items-center gap-2"
                >
                    <Input
                        placeholder="Buscar por código o destinatario"
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        className="max-w-xs"
                    />
                    <IconActionButton
                        icon={Filter}
                        label="Filtrar"
                        variant="outline"
                        type="submit"
                    />
                </form>

                <div className="overflow-hidden rounded-lg border">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Código</TableHead>
                                <TableHead>Remitente</TableHead>
                                <TableHead>Destinatario</TableHead>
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
                                    <TableCell className="text-right">
                                        {money(e.monto)}
                                    </TableCell>
                                    <TableCell className="text-right">
                                        <IconActionButton
                                            icon={ShieldCheck}
                                            label="Verificar"
                                            variant="outline"
                                            onClick={() => setTarget(e)}
                                        />
                                    </TableCell>
                                </TableRow>
                            ))}
                            {encomiendas.data.length === 0 && (
                                <TableRow>
                                    <TableCell
                                        colSpan={5}
                                        className="text-muted-foreground text-center"
                                    >
                                        No hay encomiendas pendientes de
                                        retorno.
                                    </TableCell>
                                </TableRow>
                            )}
                        </TableBody>
                    </Table>
                </div>

                <Pagination paginator={encomiendas} />
            </div>

            {target && (
                <RetornoDialog
                    encomienda={target}
                    onClose={() => setTarget(null)}
                />
            )}
        </>
    );
}

function RetornoDialog({
    encomienda,
    onClose,
}: {
    encomienda: Encomienda;
    onClose: () => void;
}) {
    const [documento, setDocumento] = useState('');
    const [pin, setPin] = useState('');
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [processing, setProcessing] = useState(false);

    function submit(mode: 'agencia' | 'domicilio') {
        if (pin.length !== 3) {
            toast.error('Ingrese el PIN de 3 dígitos.');
            return;
        }
        setProcessing(true);
        const url =
            mode === 'agencia'
                ? EncomiendaRetornoController.agencia.url({
                      encomienda: encomienda.id,
                  })
                : EncomiendaRetornoController.home.url({
                      encomienda: encomienda.id,
                  });

        router.post(
            url,
            { documento, pin },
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
            <DialogContent className="max-w-md">
                <DialogHeader>
                    <DialogTitle>
                        Retornar encomienda {encomienda.code}
                    </DialogTitle>
                </DialogHeader>

                <div className="space-y-4 text-sm">
                    <div className="grid gap-2">
                        <Label>Documento del destinatario</Label>
                        <Input
                            value={documento}
                            onChange={(e) => setDocumento(e.target.value)}
                        />
                        <InputError message={errors.documento} />
                    </div>
                    <div className="grid justify-items-center gap-2">
                        <Label>PIN de entrega</Label>
                        <InputOTP maxLength={3} value={pin} onChange={setPin}>
                            <InputOTPGroup>
                                <InputOTPSlot index={0} />
                                <InputOTPSlot index={1} />
                                <InputOTPSlot index={2} />
                            </InputOTPGroup>
                        </InputOTP>
                        <InputError message={errors.pin} />
                    </div>
                    <InputError message={errors.ruta} />
                    <InputError message={errors.encomienda} />
                </div>

                <DialogFooter className="gap-2">
                    <Button type="button" variant="outline" onClick={onClose}>
                        Cancelar
                    </Button>
                    <Button
                        type="button"
                        variant="secondary"
                        disabled={processing}
                        onClick={() => submit('domicilio')}
                    >
                        Reingresar a domicilio
                    </Button>
                    <Button
                        disabled={processing}
                        onClick={() => submit('agencia')}
                    >
                        Reingresar a agencia
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}

EncomiendasRetorno.layout = {
    breadcrumbs: [{ title: 'Retorno de encomiendas', href: retorno() }],
};

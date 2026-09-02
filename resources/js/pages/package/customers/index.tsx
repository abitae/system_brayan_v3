import { Form, Head, router } from '@inertiajs/react';
import { FormEvent, useState } from 'react';
import { toast } from 'sonner';
import CustomerController from '@/actions/App/Http/Controllers/Package/CustomerController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import Pagination from '@/components/pagination';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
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
import { index } from '@/routes/clientes';
import type { Customer } from '@/types/package';
import type { Paginated } from '@/types/pagination';

type Props = {
    customers: Paginated<Customer>;
    filters: { search: string };
};

const TIPOS_DOCUMENTO = [
    { value: '1', label: 'DNI' },
    { value: '6', label: 'RUC' },
    { value: '0', label: 'Otro' },
];

function tipoLabel(value: string) {
    return TIPOS_DOCUMENTO.find((tipo) => tipo.value === value)?.label ?? value;
}

export default function CustomersIndex({ customers, filters }: Props) {
    const [search, setSearch] = useState(filters.search ?? '');
    const [open, setOpen] = useState(false);
    const [editing, setEditing] = useState<Customer | null>(null);
    const [manualMode, setManualMode] = useState(false);
    const [prefill, setPrefill] = useState<{
        type_code: string;
        code: string;
    } | null>(null);
    const [lookupTypeCode, setLookupTypeCode] = useState('1');
    const [lookupCode, setLookupCode] = useState('');
    const [lookupLoading, setLookupLoading] = useState(false);
    const [lookupMessage, setLookupMessage] = useState<string | null>(null);

    function submitSearch(e: FormEvent) {
        e.preventDefault();
        router.get(
            index().url,
            { search },
            { preserveState: true, replace: true },
        );
    }

    function openCreate() {
        setEditing(null);
        setManualMode(false);
        setPrefill(null);
        setLookupTypeCode('1');
        setLookupCode('');
        setLookupMessage(null);
        setOpen(true);
    }

    function openEdit(customer: Customer) {
        setEditing(customer);
        setManualMode(true);
        setPrefill(null);
        setOpen(true);
    }

    function toggle(customer: Customer) {
        router.patch(
            CustomerController.toggle.url(customer.id),
            {},
            { preserveScroll: true },
        );
    }

    function destroy(customer: Customer) {
        if (confirm(`¿Eliminar al cliente "${customer.name}"?`)) {
            router.delete(CustomerController.destroy.url(customer.id), {
                preserveScroll: true,
            });
        }
    }

    async function handleLookup() {
        if (!lookupCode) {
            return;
        }

        setLookupLoading(true);
        setLookupMessage(null);

        try {
            const response = await fetch(
                CustomerController.search.url({
                    query: { type_code: lookupTypeCode, code: lookupCode },
                }),
                { headers: { Accept: 'application/json' } },
            );
            const data = await response.json();

            if (data.customer) {
                toast.success(`Cliente encontrado: ${data.customer.name}`);
                setOpen(false);
                router.reload({ only: ['customers'] });
                return;
            }

            setPrefill({ type_code: lookupTypeCode, code: lookupCode });
            setManualMode(true);
            setLookupMessage(
                'No se encontró el documento. Complete los datos manualmente.',
            );
        } catch {
            setPrefill({ type_code: lookupTypeCode, code: lookupCode });
            setManualMode(true);
            setLookupMessage(
                'No se pudo consultar el servicio externo. Complete los datos manualmente.',
            );
        } finally {
            setLookupLoading(false);
        }
    }

    return (
        <>
            <Head title="Clientes" />

            <div className="space-y-6 p-4">
                <div className="flex items-center justify-between">
                    <Heading
                        title="Clientes"
                        description="Administra los clientes registrados."
                    />
                    <Button onClick={openCreate}>Nuevo cliente</Button>
                </div>

                <form
                    onSubmit={submitSearch}
                    className="flex max-w-md items-center gap-2"
                >
                    <Input
                        placeholder="Buscar por código, nombre o email"
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                    />
                    <Button type="submit" variant="outline">
                        Buscar
                    </Button>
                </form>

                <div className="overflow-hidden rounded-lg border">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Documento</TableHead>
                                <TableHead>Nombre</TableHead>
                                <TableHead>Teléfono</TableHead>
                                <TableHead>Email</TableHead>
                                <TableHead>Estado</TableHead>
                                <TableHead className="text-right">
                                    Acciones
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {customers.data.map((customer) => (
                                <TableRow key={customer.id}>
                                    <TableCell>
                                        {tipoLabel(customer.type_code)} ·{' '}
                                        {customer.code}
                                    </TableCell>
                                    <TableCell>{customer.name}</TableCell>
                                    <TableCell>
                                        {customer.phone ?? '—'}
                                    </TableCell>
                                    <TableCell>
                                        {customer.email ?? '—'}
                                    </TableCell>
                                    <TableCell>
                                        <Badge
                                            variant={
                                                customer.isActive
                                                    ? 'default'
                                                    : 'secondary'
                                            }
                                        >
                                            {customer.isActive
                                                ? 'Activo'
                                                : 'Inactivo'}
                                        </Badge>
                                    </TableCell>
                                    <TableCell className="text-right">
                                        <div className="flex justify-end gap-2">
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                onClick={() =>
                                                    openEdit(customer)
                                                }
                                            >
                                                Editar
                                            </Button>
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                onClick={() =>
                                                    toggle(customer)
                                                }
                                            >
                                                {customer.isActive
                                                    ? 'Desactivar'
                                                    : 'Activar'}
                                            </Button>
                                            <Button
                                                size="sm"
                                                variant="destructive"
                                                onClick={() =>
                                                    destroy(customer)
                                                }
                                            >
                                                Eliminar
                                            </Button>
                                        </div>
                                    </TableCell>
                                </TableRow>
                            ))}
                            {customers.data.length === 0 && (
                                <TableRow>
                                    <TableCell
                                        colSpan={6}
                                        className="text-muted-foreground text-center"
                                    >
                                        No hay clientes registrados.
                                    </TableCell>
                                </TableRow>
                            )}
                        </TableBody>
                    </Table>
                </div>

                <Pagination paginator={customers} />
            </div>

            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent className="max-w-lg">
                    <DialogHeader>
                        <DialogTitle>
                            {editing ? 'Editar cliente' : 'Nuevo cliente'}
                        </DialogTitle>
                    </DialogHeader>

                    {!editing && !manualMode && (
                        <div className="space-y-4">
                            <p className="text-muted-foreground text-sm">
                                Busque el documento del cliente. Si existe en
                                el sistema o en el servicio de consulta
                                externo, se registrará automáticamente.
                            </p>
                            <div className="grid grid-cols-3 gap-4">
                                <div className="grid gap-2">
                                    <Label htmlFor="lookup_type_code">
                                        Tipo
                                    </Label>
                                    <Select
                                        value={lookupTypeCode}
                                        onValueChange={setLookupTypeCode}
                                    >
                                        <SelectTrigger id="lookup_type_code">
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {TIPOS_DOCUMENTO.map((tipo) => (
                                                <SelectItem
                                                    key={tipo.value}
                                                    value={tipo.value}
                                                >
                                                    {tipo.label}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </div>
                                <div className="col-span-2 grid gap-2">
                                    <Label htmlFor="lookup_code">
                                        Nro. documento
                                    </Label>
                                    <Input
                                        id="lookup_code"
                                        value={lookupCode}
                                        onChange={(e) =>
                                            setLookupCode(e.target.value)
                                        }
                                    />
                                </div>
                            </div>
                            {lookupMessage && (
                                <p className="text-muted-foreground text-sm">
                                    {lookupMessage}
                                </p>
                            )}
                            <DialogFooter>
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() => {
                                        setPrefill({
                                            type_code: lookupTypeCode,
                                            code: lookupCode,
                                        });
                                        setManualMode(true);
                                    }}
                                >
                                    Registrar manualmente
                                </Button>
                                <Button
                                    type="button"
                                    disabled={lookupLoading || !lookupCode}
                                    onClick={handleLookup}
                                >
                                    {lookupLoading
                                        ? 'Buscando...'
                                        : 'Buscar'}
                                </Button>
                            </DialogFooter>
                        </div>
                    )}

                    {(editing || manualMode) && (
                        <Form
                            key={editing?.id ?? prefill?.code ?? 'new'}
                            {...(editing
                                ? CustomerController.update.form(editing.id)
                                : CustomerController.store.form())}
                            options={{ preserveScroll: true }}
                            onSuccess={() => setOpen(false)}
                            className="space-y-4"
                        >
                            {({ errors, processing }) => (
                                <>
                                    <div className="grid grid-cols-3 gap-4">
                                        <div className="grid gap-2">
                                            <Label htmlFor="type_code">
                                                Tipo
                                            </Label>
                                            <Select
                                                name="type_code"
                                                defaultValue={
                                                    editing?.type_code ??
                                                    prefill?.type_code ??
                                                    '1'
                                                }
                                            >
                                                <SelectTrigger id="type_code">
                                                    <SelectValue />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    {TIPOS_DOCUMENTO.map(
                                                        (tipo) => (
                                                            <SelectItem
                                                                key={
                                                                    tipo.value
                                                                }
                                                                value={
                                                                    tipo.value
                                                                }
                                                            >
                                                                {tipo.label}
                                                            </SelectItem>
                                                        ),
                                                    )}
                                                </SelectContent>
                                            </Select>
                                            <InputError
                                                message={errors.type_code}
                                            />
                                        </div>
                                        <div className="col-span-2 grid gap-2">
                                            <Label htmlFor="code">
                                                Nro. documento
                                            </Label>
                                            <Input
                                                id="code"
                                                name="code"
                                                defaultValue={
                                                    editing?.code ??
                                                    prefill?.code
                                                }
                                            />
                                            <InputError
                                                message={errors.code}
                                            />
                                        </div>
                                        <div className="col-span-3 grid gap-2">
                                            <Label htmlFor="name">
                                                Nombre / Razón social
                                            </Label>
                                            <Input
                                                id="name"
                                                name="name"
                                                defaultValue={editing?.name}
                                            />
                                            <InputError
                                                message={errors.name}
                                            />
                                        </div>
                                        <div className="grid gap-2">
                                            <Label htmlFor="phone">
                                                Teléfono
                                            </Label>
                                            <Input
                                                id="phone"
                                                name="phone"
                                                defaultValue={
                                                    editing?.phone ?? undefined
                                                }
                                            />
                                            <InputError
                                                message={errors.phone}
                                            />
                                        </div>
                                        <div className="col-span-2 grid gap-2">
                                            <Label htmlFor="email">
                                                Email
                                            </Label>
                                            <Input
                                                id="email"
                                                name="email"
                                                type="email"
                                                defaultValue={
                                                    editing?.email ?? undefined
                                                }
                                            />
                                            <InputError
                                                message={errors.email}
                                            />
                                        </div>
                                        <div className="col-span-2 grid gap-2">
                                            <Label htmlFor="address">
                                                Dirección
                                            </Label>
                                            <Input
                                                id="address"
                                                name="address"
                                                defaultValue={
                                                    editing?.address ??
                                                    undefined
                                                }
                                            />
                                            <InputError
                                                message={errors.address}
                                            />
                                        </div>
                                        <div className="grid gap-2">
                                            <Label htmlFor="ubigeo">
                                                Ubigeo
                                            </Label>
                                            <Input
                                                id="ubigeo"
                                                name="ubigeo"
                                                defaultValue={
                                                    editing?.ubigeo ??
                                                    undefined
                                                }
                                            />
                                            <InputError
                                                message={errors.ubigeo}
                                            />
                                        </div>
                                    </div>

                                    <DialogFooter>
                                        <Button
                                            type="button"
                                            variant="outline"
                                            onClick={() => setOpen(false)}
                                        >
                                            Cancelar
                                        </Button>
                                        <Button disabled={processing}>
                                            Guardar
                                        </Button>
                                    </DialogFooter>
                                </>
                            )}
                        </Form>
                    )}
                </DialogContent>
            </Dialog>
        </>
    );
}

CustomersIndex.layout = {
    breadcrumbs: [{ title: 'Clientes', href: index() }],
};

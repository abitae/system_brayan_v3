import { Form, Head, router } from '@inertiajs/react';
import { Pencil, Plus, Power, Trash2 } from 'lucide-react';
import { useState } from 'react';
import TransportistaController from '@/actions/App/Http/Controllers/Configuration/TransportistaController';
import Heading from '@/components/heading';
import { IconActionButton } from '@/components/icon-action-button';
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
import { index } from '@/routes/configuration/transportistas';
import type { Transportista } from '@/types/configuration';
import type { Paginated } from '@/types/pagination';

type Props = {
    transportistas: Paginated<Transportista>;
};

const TIPOS_DOCUMENTO = [
    { value: '1', label: 'DNI' },
    { value: '4', label: 'Carné de extranjería' },
    { value: '7', label: 'Pasaporte' },
];

export default function TransportistasIndex({ transportistas }: Props) {
    const [open, setOpen] = useState(false);
    const [editing, setEditing] = useState<Transportista | null>(null);

    function openCreate() {
        setEditing(null);
        setOpen(true);
    }

    function openEdit(transportista: Transportista) {
        setEditing(transportista);
        setOpen(true);
    }

    function toggle(transportista: Transportista) {
        router.patch(
            TransportistaController.toggle.url(transportista.id),
            {},
            { preserveScroll: true },
        );
    }

    function destroy(transportista: Transportista) {
        if (confirm(`¿Eliminar al transportista "${transportista.name}"?`)) {
            router.delete(
                TransportistaController.destroy.url(transportista.id),
                { preserveScroll: true },
            );
        }
    }

    return (
        <>
            <Head title="Transportistas" />

            <div className="space-y-6 p-4">
                <div className="flex items-center justify-between">
                    <Heading
                        title="Transportistas"
                        description="Administra a los choferes / transportistas."
                    />
                    <IconActionButton
                        icon={Plus}
                        label="Nuevo transportista"
                        variant="default"
                        onClick={openCreate}
                    />
                </div>

                <div className="overflow-hidden rounded-lg border">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>DNI</TableHead>
                                <TableHead>Nombre</TableHead>
                                <TableHead>Licencia</TableHead>
                                <TableHead>Tipo</TableHead>
                                <TableHead>Estado</TableHead>
                                <TableHead className="text-right">
                                    Acciones
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {transportistas.data.map((transportista) => (
                                <TableRow key={transportista.id}>
                                    <TableCell>{transportista.dni}</TableCell>
                                    <TableCell>{transportista.name}</TableCell>
                                    <TableCell>
                                        {transportista.licencia}
                                    </TableCell>
                                    <TableCell>{transportista.tipo}</TableCell>
                                    <TableCell>
                                        <Badge
                                            variant={
                                                transportista.isActive
                                                    ? 'default'
                                                    : 'secondary'
                                            }
                                        >
                                            {transportista.isActive
                                                ? 'Activo'
                                                : 'Inactivo'}
                                        </Badge>
                                    </TableCell>
                                    <TableCell className="text-right">
                                        <div className="flex justify-end gap-1">
                                            <IconActionButton
                                                icon={Pencil}
                                                label="Editar"
                                                variant="outline"
                                                onClick={() =>
                                                    openEdit(transportista)
                                                }
                                            />
                                            <IconActionButton
                                                icon={Power}
                                                label={
                                                    transportista.isActive
                                                        ? 'Desactivar'
                                                        : 'Activar'
                                                }
                                                variant="outline"
                                                onClick={() =>
                                                    toggle(transportista)
                                                }
                                            />
                                            <IconActionButton
                                                icon={Trash2}
                                                label="Eliminar"
                                                variant="destructive"
                                                onClick={() =>
                                                    destroy(transportista)
                                                }
                                            />
                                        </div>
                                    </TableCell>
                                </TableRow>
                            ))}
                            {transportistas.data.length === 0 && (
                                <TableRow>
                                    <TableCell
                                        colSpan={6}
                                        className="text-muted-foreground text-center"
                                    >
                                        No hay transportistas registrados.
                                    </TableCell>
                                </TableRow>
                            )}
                        </TableBody>
                    </Table>
                </div>

                <Pagination paginator={transportistas} />
            </div>

            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent className="max-w-lg">
                    <DialogHeader>
                        <DialogTitle>
                            {editing
                                ? 'Editar transportista'
                                : 'Nuevo transportista'}
                        </DialogTitle>
                    </DialogHeader>

                    <Form
                        key={editing?.id ?? 'new'}
                        {...(editing
                            ? TransportistaController.update.form(editing.id)
                            : TransportistaController.store.form())}
                        options={{ preserveScroll: true }}
                        onSuccess={() => setOpen(false)}
                        className="space-y-4"
                    >
                        {({ errors, processing }) => (
                            <>
                                <div className="grid grid-cols-2 gap-4">
                                    <div className="grid gap-2">
                                        <Label htmlFor="type_code">
                                            Tipo de documento
                                        </Label>
                                        <Select
                                            name="type_code"
                                            defaultValue={
                                                editing?.type_code ?? '1'
                                            }
                                        >
                                            <SelectTrigger id="type_code">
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
                                        <InputError
                                            message={errors.type_code}
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="dni">
                                            Nro. documento
                                        </Label>
                                        <Input
                                            id="dni"
                                            name="dni"
                                            defaultValue={editing?.dni}
                                        />
                                        <InputError message={errors.dni} />
                                    </div>
                                    <div className="col-span-2 grid gap-2">
                                        <Label htmlFor="name">Nombre</Label>
                                        <Input
                                            id="name"
                                            name="name"
                                            defaultValue={editing?.name}
                                        />
                                        <InputError message={errors.name} />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="licencia">
                                            Licencia de conducir
                                        </Label>
                                        <Input
                                            id="licencia"
                                            name="licencia"
                                            defaultValue={editing?.licencia}
                                        />
                                        <InputError message={errors.licencia} />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="tipo">Tipo</Label>
                                        <Input
                                            id="tipo"
                                            name="tipo"
                                            defaultValue={editing?.tipo}
                                        />
                                        <InputError message={errors.tipo} />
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
                </DialogContent>
            </Dialog>
        </>
    );
}

TransportistasIndex.layout = {
    breadcrumbs: [{ title: 'Transportistas', href: index() }],
};

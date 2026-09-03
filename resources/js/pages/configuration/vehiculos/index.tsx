import { Form, Head, router } from '@inertiajs/react';
import { Pencil, Plus, Power, Trash2 } from 'lucide-react';
import { useState } from 'react';
import VehiculoController from '@/actions/App/Http/Controllers/Configuration/VehiculoController';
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
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { index } from '@/routes/configuration/vehiculos';
import type { Vehiculo } from '@/types/configuration';
import type { Paginated } from '@/types/pagination';

type Props = {
    vehiculos: Paginated<Vehiculo>;
};

export default function VehiculosIndex({ vehiculos }: Props) {
    const [open, setOpen] = useState(false);
    const [editing, setEditing] = useState<Vehiculo | null>(null);

    function openCreate() {
        setEditing(null);
        setOpen(true);
    }

    function openEdit(vehiculo: Vehiculo) {
        setEditing(vehiculo);
        setOpen(true);
    }

    function toggle(vehiculo: Vehiculo) {
        router.patch(
            VehiculoController.toggle.url(vehiculo.id),
            {},
            { preserveScroll: true },
        );
    }

    function destroy(vehiculo: Vehiculo) {
        if (confirm(`¿Eliminar el vehículo "${vehiculo.placa}"?`)) {
            router.delete(VehiculoController.destroy.url(vehiculo.id), {
                preserveScroll: true,
            });
        }
    }

    return (
        <>
            <Head title="Vehículos" />

            <div className="space-y-6 p-4">
                <div className="flex items-center justify-between">
                    <Heading
                        title="Vehículos"
                        description="Administra la flota de vehículos."
                    />
                    <IconActionButton
                        icon={Plus}
                        label="Nuevo vehículo"
                        variant="default"
                        onClick={openCreate}
                    />
                </div>

                <div className="overflow-hidden rounded-lg border">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Placa</TableHead>
                                <TableHead>Marca / Modelo</TableHead>
                                <TableHead>Tipo</TableHead>
                                <TableHead>Estado</TableHead>
                                <TableHead className="text-right">
                                    Acciones
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {vehiculos.data.map((vehiculo) => (
                                <TableRow key={vehiculo.id}>
                                    <TableCell>{vehiculo.placa}</TableCell>
                                    <TableCell>
                                        {vehiculo.marca} / {vehiculo.modelo}
                                    </TableCell>
                                    <TableCell>{vehiculo.tipo}</TableCell>
                                    <TableCell>
                                        <Badge
                                            variant={
                                                vehiculo.isActive
                                                    ? 'default'
                                                    : 'secondary'
                                            }
                                        >
                                            {vehiculo.isActive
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
                                                    openEdit(vehiculo)
                                                }
                                            />
                                            <IconActionButton
                                                icon={Power}
                                                label={
                                                    vehiculo.isActive
                                                        ? 'Desactivar'
                                                        : 'Activar'
                                                }
                                                variant="outline"
                                                onClick={() => toggle(vehiculo)}
                                            />
                                            <IconActionButton
                                                icon={Trash2}
                                                label="Eliminar"
                                                variant="destructive"
                                                onClick={() =>
                                                    destroy(vehiculo)
                                                }
                                            />
                                        </div>
                                    </TableCell>
                                </TableRow>
                            ))}
                            {vehiculos.data.length === 0 && (
                                <TableRow>
                                    <TableCell
                                        colSpan={5}
                                        className="text-muted-foreground text-center"
                                    >
                                        No hay vehículos registrados.
                                    </TableCell>
                                </TableRow>
                            )}
                        </TableBody>
                    </Table>
                </div>

                <Pagination paginator={vehiculos} />
            </div>

            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent className="max-h-[90vh] max-w-2xl overflow-y-auto">
                    <DialogHeader>
                        <DialogTitle>
                            {editing ? 'Editar vehículo' : 'Nuevo vehículo'}
                        </DialogTitle>
                    </DialogHeader>

                    <Form
                        key={editing?.id ?? 'new'}
                        {...(editing
                            ? VehiculoController.update.form(editing.id)
                            : VehiculoController.store.form())}
                        options={{ preserveScroll: true }}
                        onSuccess={() => setOpen(false)}
                        className="space-y-4"
                    >
                        {({ errors, processing }) => (
                            <>
                                <div className="grid grid-cols-2 gap-4">
                                    <div className="grid gap-2">
                                        <Label htmlFor="placa">Placa</Label>
                                        <Input
                                            id="placa"
                                            name="placa"
                                            defaultValue={editing?.placa}
                                        />
                                        <InputError message={errors.placa} />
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
                                    <div className="grid gap-2">
                                        <Label htmlFor="marca">Marca</Label>
                                        <Input
                                            id="marca"
                                            name="marca"
                                            defaultValue={editing?.marca}
                                        />
                                        <InputError message={errors.marca} />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="modelo">Modelo</Label>
                                        <Input
                                            id="modelo"
                                            name="modelo"
                                            defaultValue={editing?.modelo}
                                        />
                                        <InputError message={errors.modelo} />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="color">Color</Label>
                                        <Input
                                            id="color"
                                            name="color"
                                            defaultValue={
                                                editing?.color ?? undefined
                                            }
                                        />
                                        <InputError message={errors.color} />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="mtc">MTC</Label>
                                        <Input
                                            id="mtc"
                                            name="mtc"
                                            defaultValue={
                                                editing?.mtc ?? undefined
                                            }
                                        />
                                        <InputError message={errors.mtc} />
                                    </div>
                                </div>

                                <div className="grid grid-cols-3 gap-4 border-t pt-4">
                                    <div className="grid gap-2">
                                        <Label htmlFor="largo">Largo</Label>
                                        <Input
                                            id="largo"
                                            name="largo"
                                            defaultValue={
                                                editing?.largo ?? undefined
                                            }
                                        />
                                        <InputError message={errors.largo} />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="ancho">Ancho</Label>
                                        <Input
                                            id="ancho"
                                            name="ancho"
                                            defaultValue={
                                                editing?.ancho ?? undefined
                                            }
                                        />
                                        <InputError message={errors.ancho} />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="alto">Alto</Label>
                                        <Input
                                            id="alto"
                                            name="alto"
                                            defaultValue={
                                                editing?.alto ?? undefined
                                            }
                                        />
                                        <InputError message={errors.alto} />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="pesoBruto">
                                            Peso bruto
                                        </Label>
                                        <Input
                                            id="pesoBruto"
                                            name="pesoBruto"
                                            defaultValue={
                                                editing?.pesoBruto ?? undefined
                                            }
                                        />
                                        <InputError
                                            message={errors.pesoBruto}
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="pesoNeto">
                                            Peso neto
                                        </Label>
                                        <Input
                                            id="pesoNeto"
                                            name="pesoNeto"
                                            defaultValue={
                                                editing?.pesoNeto ?? undefined
                                            }
                                        />
                                        <InputError message={errors.pesoNeto} />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="codEmisor">
                                            Código emisor
                                        </Label>
                                        <Input
                                            id="codEmisor"
                                            name="codEmisor"
                                            defaultValue={
                                                editing?.codEmisor ?? undefined
                                            }
                                        />
                                        <InputError
                                            message={errors.codEmisor}
                                        />
                                    </div>
                                </div>

                                <div className="grid grid-cols-2 gap-4 border-t pt-4">
                                    <div className="grid gap-2">
                                        <Label htmlFor="nroCirculacion">
                                            Nro. circulación
                                        </Label>
                                        <Input
                                            id="nroCirculacion"
                                            name="nroCirculacion"
                                            defaultValue={
                                                editing?.nroCirculacion ??
                                                undefined
                                            }
                                        />
                                        <InputError
                                            message={errors.nroCirculacion}
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="nroAutorizacion">
                                            Nro. autorización
                                        </Label>
                                        <Input
                                            id="nroAutorizacion"
                                            name="nroAutorizacion"
                                            defaultValue={
                                                editing?.nroAutorizacion ??
                                                undefined
                                            }
                                        />
                                        <InputError
                                            message={errors.nroAutorizacion}
                                        />
                                    </div>
                                    <div className="col-span-2 grid gap-2">
                                        <Label htmlFor="images">Fotos</Label>
                                        <Input
                                            id="images"
                                            name="images"
                                            type="file"
                                            accept="image/*"
                                            multiple
                                        />
                                        {editing?.images &&
                                            editing.images.length > 0 && (
                                                <p className="text-muted-foreground text-sm">
                                                    {editing.images.length}{' '}
                                                    foto(s) actual(es). Sube
                                                    nuevas solo para
                                                    reemplazarlas.
                                                </p>
                                            )}
                                        <InputError
                                            message={errors['images.0']}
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
                </DialogContent>
            </Dialog>
        </>
    );
}

VehiculosIndex.layout = {
    breadcrumbs: [{ title: 'Vehículos', href: index() }],
};

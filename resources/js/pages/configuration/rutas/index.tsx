import { Form, Head, router } from '@inertiajs/react';
import { Pencil, Plus, Power, Trash2 } from 'lucide-react';
import { useState } from 'react';
import SucursalConfigurationController from '@/actions/App/Http/Controllers/Configuration/SucursalConfigurationController';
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
import { index } from '@/routes/configuration/rutas';
import type {
    Sucursal,
    SucursalConfiguration,
    Transportista,
    Vehiculo,
} from '@/types/configuration';
import type { Paginated } from '@/types/pagination';

type Props = {
    rutas: Paginated<SucursalConfiguration>;
    sucursales: Sucursal[];
    vehiculos: Vehiculo[];
    transportistas: Transportista[];
    isGlobalAdmin: boolean;
    currentSucursalId: number | null;
};

export default function RutasIndex({
    rutas,
    sucursales,
    vehiculos,
    transportistas,
    isGlobalAdmin,
    currentSucursalId,
}: Props) {
    const [open, setOpen] = useState(false);
    const [editing, setEditing] = useState<SucursalConfiguration | null>(null);

    function openCreate() {
        setEditing(null);
        setOpen(true);
    }

    function openEdit(ruta: SucursalConfiguration) {
        setEditing(ruta);
        setOpen(true);
    }

    function toggle(ruta: SucursalConfiguration) {
        router.patch(
            SucursalConfigurationController.toggle.url(ruta.id),
            {},
            { preserveScroll: true },
        );
    }

    function destroy(ruta: SucursalConfiguration) {
        if (confirm('¿Eliminar esta ruta configurada?')) {
            router.delete(
                SucursalConfigurationController.destroy.url(ruta.id),
                { preserveScroll: true },
            );
        }
    }

    return (
        <>
            <Head title="Rutas" />

            <div className="space-y-6 p-4">
                <div className="flex items-center justify-between">
                    <Heading
                        title="Rutas de envío"
                        description="Configura el vehículo y transportista por defecto entre sucursales. Solo puede existir una ruta activa por combinación origen-destino."
                    />
                    <IconActionButton
                        icon={Plus}
                        label="Nueva ruta"
                        variant="default"
                        onClick={openCreate}
                    />
                </div>

                <div className="overflow-hidden rounded-lg border">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Origen</TableHead>
                                <TableHead>Destino</TableHead>
                                <TableHead>Vehículo</TableHead>
                                <TableHead>Transportista</TableHead>
                                <TableHead>Estado</TableHead>
                                <TableHead className="text-right">
                                    Acciones
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {rutas.data.map((ruta) => (
                                <TableRow key={ruta.id}>
                                    <TableCell>{ruta.sucursal?.name}</TableCell>
                                    <TableCell>{ruta.destino?.name}</TableCell>
                                    <TableCell>
                                        {ruta.vehiculo?.placa}
                                    </TableCell>
                                    <TableCell>
                                        {ruta.transportista?.name}
                                    </TableCell>
                                    <TableCell>
                                        <Badge
                                            variant={
                                                ruta.isActive
                                                    ? 'default'
                                                    : 'secondary'
                                            }
                                        >
                                            {ruta.isActive
                                                ? 'Activa'
                                                : 'Inactiva'}
                                        </Badge>
                                    </TableCell>
                                    <TableCell className="text-right">
                                        <div className="flex justify-end gap-1">
                                            <IconActionButton
                                                icon={Pencil}
                                                label="Editar"
                                                variant="outline"
                                                onClick={() => openEdit(ruta)}
                                            />
                                            <IconActionButton
                                                icon={Power}
                                                label={
                                                    ruta.isActive
                                                        ? 'Desactivar'
                                                        : 'Activar'
                                                }
                                                variant="outline"
                                                onClick={() => toggle(ruta)}
                                            />
                                            <IconActionButton
                                                icon={Trash2}
                                                label="Eliminar"
                                                variant="destructive"
                                                onClick={() => destroy(ruta)}
                                            />
                                        </div>
                                    </TableCell>
                                </TableRow>
                            ))}
                            {rutas.data.length === 0 && (
                                <TableRow>
                                    <TableCell
                                        colSpan={6}
                                        className="text-muted-foreground text-center"
                                    >
                                        No hay rutas configuradas.
                                    </TableCell>
                                </TableRow>
                            )}
                        </TableBody>
                    </Table>
                </div>

                <Pagination paginator={rutas} />
            </div>

            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent className="max-w-lg">
                    <DialogHeader>
                        <DialogTitle>
                            {editing ? 'Editar ruta' : 'Nueva ruta'}
                        </DialogTitle>
                    </DialogHeader>

                    <Form
                        key={editing?.id ?? 'new'}
                        {...SucursalConfigurationController.store.form()}
                        options={{ preserveScroll: true }}
                        onSuccess={() => setOpen(false)}
                        className="space-y-4"
                    >
                        {({ errors, processing }) => (
                            <>
                                {isGlobalAdmin && (
                                    <div className="grid gap-2">
                                        <Label htmlFor="sucursal_id">
                                            Sucursal origen
                                        </Label>
                                        <Select
                                            name="sucursal_id"
                                            defaultValue={(
                                                editing?.sucursal_id ??
                                                currentSucursalId ??
                                                ''
                                            ).toString()}
                                        >
                                            <SelectTrigger id="sucursal_id">
                                                <SelectValue placeholder="Selecciona una sucursal" />
                                            </SelectTrigger>
                                            <SelectContent>
                                                {sucursales.map((s) => (
                                                    <SelectItem
                                                        key={s.id}
                                                        value={s.id.toString()}
                                                    >
                                                        {s.name}
                                                    </SelectItem>
                                                ))}
                                            </SelectContent>
                                        </Select>
                                        <InputError
                                            message={errors.sucursal_id}
                                        />
                                    </div>
                                )}

                                <div className="grid gap-2">
                                    <Label htmlFor="sucursal_destino_id">
                                        Sucursal destino
                                    </Label>
                                    <Select
                                        name="sucursal_destino_id"
                                        defaultValue={editing?.sucursal_destino_id?.toString()}
                                    >
                                        <SelectTrigger id="sucursal_destino_id">
                                            <SelectValue placeholder="Selecciona una sucursal" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {sucursales.map((s) => (
                                                <SelectItem
                                                    key={s.id}
                                                    value={s.id.toString()}
                                                >
                                                    {s.name}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                    <InputError
                                        message={errors.sucursal_destino_id}
                                    />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="vehiculo_id">
                                        Vehículo
                                    </Label>
                                    <Select
                                        name="vehiculo_id"
                                        defaultValue={editing?.vehiculo_id?.toString()}
                                    >
                                        <SelectTrigger id="vehiculo_id">
                                            <SelectValue placeholder="Selecciona un vehículo" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {vehiculos.map((v) => (
                                                <SelectItem
                                                    key={v.id}
                                                    value={v.id.toString()}
                                                >
                                                    {v.placa} - {v.marca}{' '}
                                                    {v.modelo}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                    <InputError message={errors.vehiculo_id} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="transportista_id">
                                        Transportista
                                    </Label>
                                    <Select
                                        name="transportista_id"
                                        defaultValue={editing?.transportista_id?.toString()}
                                    >
                                        <SelectTrigger id="transportista_id">
                                            <SelectValue placeholder="Selecciona un transportista" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {transportistas.map((t) => (
                                                <SelectItem
                                                    key={t.id}
                                                    value={t.id.toString()}
                                                >
                                                    {t.name}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                    <InputError
                                        message={errors.transportista_id}
                                    />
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

RutasIndex.layout = {
    breadcrumbs: [{ title: 'Rutas', href: index() }],
};

import { Form, Head, router } from '@inertiajs/react';
import { Pencil, Plus, Power, Trash2 } from 'lucide-react';
import { useState } from 'react';
import SucursalController from '@/actions/App/Http/Controllers/Configuration/SucursalController';
import Heading from '@/components/heading';
import { IconActionButton } from '@/components/icon-action-button';
import InputError from '@/components/input-error';
import Pagination from '@/components/pagination';
import {
    UbigeoCombobox,
    type UbigeoOption,
} from '@/components/ubigeo-combobox';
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
import { index } from '@/routes/configuration/sucursales';
import type { Sucursal } from '@/types/configuration';
import type { Paginated } from '@/types/pagination';

type Props = {
    sucursales: Paginated<Sucursal>;
    ubigeos: UbigeoOption[];
};

function UbigeoField({
    sucursal,
    ubigeos,
    error,
}: {
    sucursal: Sucursal | null;
    ubigeos: UbigeoOption[];
    error?: string;
}) {
    const [value, setValue] = useState(sucursal?.ubigeo ?? '');

    return (
        <div className="grid gap-2">
            <Label htmlFor="ubigeo">
                Ubigeo <span className="text-red-600">*</span>
            </Label>
            <UbigeoCombobox
                value={value}
                onChange={setValue}
                options={ubigeos}
            />
            <input type="hidden" name="ubigeo" value={value} />
            <InputError message={error} />
        </div>
    );
}

export default function SucursalesIndex({ sucursales, ubigeos }: Props) {
    const [open, setOpen] = useState(false);
    const [editing, setEditing] = useState<Sucursal | null>(null);

    function openCreate() {
        setEditing(null);
        setOpen(true);
    }

    function openEdit(sucursal: Sucursal) {
        setEditing(sucursal);
        setOpen(true);
    }

    function toggle(sucursal: Sucursal) {
        router.patch(
            SucursalController.toggle.url(sucursal.id),
            {},
            { preserveScroll: true },
        );
    }

    function destroy(sucursal: Sucursal) {
        if (
            confirm(
                `¿Eliminar la sucursal "${sucursal.name}"? Esta acción no se puede deshacer.`,
            )
        ) {
            router.delete(SucursalController.destroy.url(sucursal.id), {
                preserveScroll: true,
            });
        }
    }

    return (
        <>
            <Head title="Sucursales" />

            <div className="space-y-6 p-4">
                <div className="flex items-center justify-between">
                    <Heading
                        title="Sucursales"
                        description="Administra las agencias del sistema."
                    />
                    <IconActionButton
                        icon={Plus}
                        label="Nueva sucursal"
                        variant="default"
                        onClick={openCreate}
                    />
                </div>

                <div className="overflow-hidden rounded-lg border">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Código</TableHead>
                                <TableHead>Nombre</TableHead>
                                <TableHead>Dirección</TableHead>
                                <TableHead>Teléfono</TableHead>
                                <TableHead>Estado</TableHead>
                                <TableHead className="text-right">
                                    Acciones
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {sucursales.data.map((sucursal) => (
                                <TableRow key={sucursal.id}>
                                    <TableCell>{sucursal.code}</TableCell>
                                    <TableCell>{sucursal.name}</TableCell>
                                    <TableCell>{sucursal.address}</TableCell>
                                    <TableCell>{sucursal.phone}</TableCell>
                                    <TableCell>
                                        <Badge
                                            variant={
                                                sucursal.isActive
                                                    ? 'default'
                                                    : 'secondary'
                                            }
                                        >
                                            {sucursal.isActive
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
                                                    openEdit(sucursal)
                                                }
                                            />
                                            <IconActionButton
                                                icon={Power}
                                                label={
                                                    sucursal.isActive
                                                        ? 'Desactivar'
                                                        : 'Activar'
                                                }
                                                variant="outline"
                                                onClick={() => toggle(sucursal)}
                                            />
                                            <IconActionButton
                                                icon={Trash2}
                                                label="Eliminar"
                                                variant="destructive"
                                                onClick={() =>
                                                    destroy(sucursal)
                                                }
                                            />
                                        </div>
                                    </TableCell>
                                </TableRow>
                            ))}
                            {sucursales.data.length === 0 && (
                                <TableRow>
                                    <TableCell
                                        colSpan={6}
                                        className="text-muted-foreground text-center"
                                    >
                                        No hay sucursales registradas.
                                    </TableCell>
                                </TableRow>
                            )}
                        </TableBody>
                    </Table>
                </div>

                <Pagination paginator={sucursales} />
            </div>

            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent className="max-h-[90vh] max-w-2xl overflow-y-auto">
                    <DialogHeader>
                        <DialogTitle>
                            {editing ? 'Editar sucursal' : 'Nueva sucursal'}
                        </DialogTitle>
                    </DialogHeader>

                    <Form
                        key={editing?.id ?? 'new'}
                        {...(editing
                            ? SucursalController.update.form(editing.id)
                            : SucursalController.store.form())}
                        options={{ preserveScroll: true }}
                        onSuccess={() => setOpen(false)}
                        className="space-y-4"
                    >
                        {({ errors, processing }) => (
                            <>
                                <div className="grid grid-cols-2 gap-4">
                                    <div className="grid gap-2">
                                        <Label htmlFor="code">Código</Label>
                                        <Input
                                            id="code"
                                            name="code"
                                            maxLength={3}
                                            defaultValue={editing?.code}
                                        />
                                        <InputError message={errors.code} />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="codeSunat">
                                            Código SUNAT
                                        </Label>
                                        <Input
                                            id="codeSunat"
                                            name="codeSunat"
                                            maxLength={4}
                                            defaultValue={editing?.codeSunat}
                                        />
                                        <InputError
                                            message={errors.codeSunat}
                                        />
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
                                        <Label htmlFor="igv">IGV (%)</Label>
                                        <Input
                                            id="igv"
                                            name="igv"
                                            type="number"
                                            step="0.01"
                                            defaultValue={editing?.igv ?? '18'}
                                        />
                                        <InputError message={errors.igv} />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="color">Color</Label>
                                        <Input
                                            id="color"
                                            name="color"
                                            type="color"
                                            className="h-9 w-full p-1"
                                            defaultValue={
                                                editing?.color ?? '#2563eb'
                                            }
                                        />
                                        <InputError message={errors.color} />
                                    </div>
                                </div>

                                <div className="grid grid-cols-2 gap-4 border-t pt-4">
                                    <div className="grid gap-2">
                                        <Label htmlFor="serieFactura">
                                            Serie factura
                                        </Label>
                                        <Input
                                            id="serieFactura"
                                            name="serieFactura"
                                            defaultValue={editing?.serieFactura}
                                        />
                                        <InputError
                                            message={errors.serieFactura}
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="serieBoleta">
                                            Serie boleta
                                        </Label>
                                        <Input
                                            id="serieBoleta"
                                            name="serieBoleta"
                                            defaultValue={editing?.serieBoleta}
                                        />
                                        <InputError
                                            message={errors.serieBoleta}
                                        />
                                    </div>
                                    <div className="col-span-2 grid gap-2">
                                        <Label htmlFor="serieGuiaRemision">
                                            Serie guía de remisión
                                        </Label>
                                        <Input
                                            id="serieGuiaRemision"
                                            name="serieGuiaRemision"
                                            defaultValue={
                                                editing?.serieGuiaRemision
                                            }
                                        />
                                        <InputError
                                            message={errors.serieGuiaRemision}
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="serieNotaCreditoFactura">
                                            Serie N.C. factura
                                        </Label>
                                        <Input
                                            id="serieNotaCreditoFactura"
                                            name="serieNotaCreditoFactura"
                                            defaultValue={
                                                editing?.serieNotaCreditoFactura
                                            }
                                        />
                                        <InputError
                                            message={
                                                errors.serieNotaCreditoFactura
                                            }
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="serieNotaCreditoBoleta">
                                            Serie N.C. boleta
                                        </Label>
                                        <Input
                                            id="serieNotaCreditoBoleta"
                                            name="serieNotaCreditoBoleta"
                                            defaultValue={
                                                editing?.serieNotaCreditoBoleta
                                            }
                                        />
                                        <InputError
                                            message={
                                                errors.serieNotaCreditoBoleta
                                            }
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="serieNotaDebitoFactura">
                                            Serie N.D. factura
                                        </Label>
                                        <Input
                                            id="serieNotaDebitoFactura"
                                            name="serieNotaDebitoFactura"
                                            defaultValue={
                                                editing?.serieNotaDebitoFactura
                                            }
                                        />
                                        <InputError
                                            message={
                                                errors.serieNotaDebitoFactura
                                            }
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="serieNotaDebitoBoleta">
                                            Serie N.D. boleta
                                        </Label>
                                        <Input
                                            id="serieNotaDebitoBoleta"
                                            name="serieNotaDebitoBoleta"
                                            defaultValue={
                                                editing?.serieNotaDebitoBoleta
                                            }
                                        />
                                        <InputError
                                            message={
                                                errors.serieNotaDebitoBoleta
                                            }
                                        />
                                    </div>
                                </div>

                                <div className="grid grid-cols-2 gap-4 border-t pt-4">
                                    <div className="grid gap-2">
                                        <Label htmlFor="departamento">
                                            Departamento
                                        </Label>
                                        <Input
                                            id="departamento"
                                            name="departamento"
                                            defaultValue={
                                                editing?.departamento ??
                                                undefined
                                            }
                                        />
                                        <InputError
                                            message={errors.departamento}
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="provincia">
                                            Provincia
                                        </Label>
                                        <Input
                                            id="provincia"
                                            name="provincia"
                                            defaultValue={
                                                editing?.provincia ?? undefined
                                            }
                                        />
                                        <InputError
                                            message={errors.provincia}
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="distrito">
                                            Distrito
                                        </Label>
                                        <Input
                                            id="distrito"
                                            name="distrito"
                                            defaultValue={
                                                editing?.distrito ?? undefined
                                            }
                                        />
                                        <InputError message={errors.distrito} />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="urbanizacion">
                                            Urbanización
                                        </Label>
                                        <Input
                                            id="urbanizacion"
                                            name="urbanizacion"
                                            defaultValue={
                                                editing?.urbanizacion ??
                                                undefined
                                            }
                                        />
                                        <InputError
                                            message={errors.urbanizacion}
                                        />
                                    </div>
                                    <div className="col-span-2 grid gap-2">
                                        <Label htmlFor="address">
                                            Dirección
                                        </Label>
                                        <Input
                                            id="address"
                                            name="address"
                                            defaultValue={editing?.address}
                                        />
                                        <InputError message={errors.address} />
                                    </div>
                                    <UbigeoField
                                        sucursal={editing}
                                        ubigeos={ubigeos}
                                        error={errors.ubigeo}
                                    />
                                    <div className="grid gap-2">
                                        <Label htmlFor="phone">Teléfono</Label>
                                        <Input
                                            id="phone"
                                            name="phone"
                                            defaultValue={
                                                editing?.phone ?? undefined
                                            }
                                        />
                                        <InputError message={errors.phone} />
                                    </div>
                                    <div className="col-span-2 grid gap-2">
                                        <Label htmlFor="email">Email</Label>
                                        <Input
                                            id="email"
                                            name="email"
                                            type="email"
                                            defaultValue={
                                                editing?.email ?? undefined
                                            }
                                        />
                                        <InputError message={errors.email} />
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

SucursalesIndex.layout = {
    breadcrumbs: [{ title: 'Sucursales', href: index() }],
};

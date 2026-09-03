import { Form, Head, router } from '@inertiajs/react';
import { Pencil, Plus, Trash2 } from 'lucide-react';
import { useMemo, useState } from 'react';
import RoleController from '@/actions/App/Http/Controllers/Configuration/RoleController';
import Heading from '@/components/heading';
import { IconActionButton } from '@/components/icon-action-button';
import InputError from '@/components/input-error';
import Pagination from '@/components/pagination';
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
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { index } from '@/routes/configuration/roles';
import type { Permission, Role } from '@/types/configuration';
import type { Paginated } from '@/types/pagination';

type Props = {
    roles: Paginated<Role>;
    permissions: Permission[];
};

export default function RolesIndex({ roles, permissions }: Props) {
    const [open, setOpen] = useState(false);
    const [editing, setEditing] = useState<Role | null>(null);
    const [selected, setSelected] = useState<string[]>([]);

    const grouped = useMemo(() => {
        const groups = new Map<string, Permission[]>();
        for (const permission of permissions) {
            const [module] = permission.name.split('.');
            const list = groups.get(module) ?? [];
            list.push(permission);
            groups.set(module, list);
        }
        return Array.from(groups.entries()).sort(([a], [b]) =>
            a.localeCompare(b),
        );
    }, [permissions]);

    function openCreate() {
        setEditing(null);
        setSelected([]);
        setOpen(true);
    }

    function openEdit(role: Role) {
        setEditing(role);
        setSelected(role.permissions?.map((p) => p.name) ?? []);
        setOpen(true);
    }

    function togglePermission(name: string, checked: boolean) {
        setSelected((prev) =>
            checked ? [...prev, name] : prev.filter((p) => p !== name),
        );
    }

    function toggleModule(modulePermissions: Permission[], checked: boolean) {
        const names = modulePermissions.map((p) => p.name);
        setSelected((prev) =>
            checked
                ? Array.from(new Set([...prev, ...names]))
                : prev.filter((p) => !names.includes(p)),
        );
    }

    function destroy(role: Role) {
        if (confirm(`¿Eliminar el rol "${role.name}"?`)) {
            router.delete(RoleController.destroy.url(role.id), {
                preserveScroll: true,
            });
        }
    }

    return (
        <>
            <Head title="Roles" />

            <div className="space-y-6 p-4">
                <div className="flex items-center justify-between">
                    <Heading
                        title="Roles y permisos"
                        description="Administra los roles del sistema y sus permisos por módulo."
                    />
                    <IconActionButton
                        icon={Plus}
                        label="Nuevo rol"
                        variant="default"
                        onClick={openCreate}
                    />
                </div>

                <div className="overflow-hidden rounded-lg border">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Nombre</TableHead>
                                <TableHead>Permisos</TableHead>
                                <TableHead className="text-right">
                                    Acciones
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {roles.data.map((role) => (
                                <TableRow key={role.id}>
                                    <TableCell>{role.name}</TableCell>
                                    <TableCell>
                                        <Badge variant="secondary">
                                            {role.permissions?.length ?? 0}{' '}
                                            permiso(s)
                                        </Badge>
                                    </TableCell>
                                    <TableCell className="text-right">
                                        <div className="flex justify-end gap-1">
                                            <IconActionButton
                                                icon={Pencil}
                                                label="Editar"
                                                variant="outline"
                                                onClick={() => openEdit(role)}
                                            />
                                            <IconActionButton
                                                icon={Trash2}
                                                label="Eliminar"
                                                variant="destructive"
                                                onClick={() => destroy(role)}
                                            />
                                        </div>
                                    </TableCell>
                                </TableRow>
                            ))}
                            {roles.data.length === 0 && (
                                <TableRow>
                                    <TableCell
                                        colSpan={3}
                                        className="text-muted-foreground text-center"
                                    >
                                        No hay roles registrados.
                                    </TableCell>
                                </TableRow>
                            )}
                        </TableBody>
                    </Table>
                </div>

                <Pagination paginator={roles} />
            </div>

            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent className="max-h-[90vh] max-w-2xl overflow-y-auto">
                    <DialogHeader>
                        <DialogTitle>
                            {editing ? 'Editar rol' : 'Nuevo rol'}
                        </DialogTitle>
                    </DialogHeader>

                    <Form
                        key={editing?.id ?? 'new'}
                        {...(editing
                            ? RoleController.update.form(editing.id)
                            : RoleController.store.form())}
                        options={{ preserveScroll: true }}
                        onSuccess={() => setOpen(false)}
                        className="space-y-4"
                    >
                        {({ errors, processing }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="name">Nombre del rol</Label>
                                    <Input
                                        id="name"
                                        name="name"
                                        defaultValue={editing?.name}
                                    />
                                    <InputError message={errors.name} />
                                </div>

                                <div className="space-y-4">
                                    <Label>Permisos</Label>
                                    <div className="max-h-80 space-y-4 overflow-y-auto rounded-md border p-3">
                                        {grouped.map(
                                            ([module, modulePermissions]) => {
                                                const allChecked =
                                                    modulePermissions.every(
                                                        (p) =>
                                                            selected.includes(
                                                                p.name,
                                                            ),
                                                    );
                                                return (
                                                    <div key={module}>
                                                        <div className="mb-2 flex items-center gap-2">
                                                            <Checkbox
                                                                checked={
                                                                    allChecked
                                                                }
                                                                onCheckedChange={(
                                                                    checked,
                                                                ) =>
                                                                    toggleModule(
                                                                        modulePermissions,
                                                                        checked ===
                                                                            true,
                                                                    )
                                                                }
                                                            />
                                                            <span className="text-sm font-semibold capitalize">
                                                                {module}
                                                            </span>
                                                        </div>
                                                        <div className="ml-6 grid grid-cols-2 gap-x-4 gap-y-2">
                                                            {modulePermissions.map(
                                                                (
                                                                    permission,
                                                                ) => (
                                                                    <label
                                                                        key={
                                                                            permission.id
                                                                        }
                                                                        className="flex items-center gap-2 text-sm"
                                                                    >
                                                                        <Checkbox
                                                                            checked={selected.includes(
                                                                                permission.name,
                                                                            )}
                                                                            onCheckedChange={(
                                                                                checked,
                                                                            ) =>
                                                                                togglePermission(
                                                                                    permission.name,
                                                                                    checked ===
                                                                                        true,
                                                                                )
                                                                            }
                                                                        />
                                                                        {
                                                                            permission.name
                                                                        }
                                                                    </label>
                                                                ),
                                                            )}
                                                        </div>
                                                    </div>
                                                );
                                            },
                                        )}
                                    </div>
                                    <InputError message={errors.permissions} />
                                </div>

                                {selected.map((name) => (
                                    <input
                                        key={name}
                                        type="hidden"
                                        name="permissions[]"
                                        value={name}
                                    />
                                ))}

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

RolesIndex.layout = {
    breadcrumbs: [{ title: 'Roles', href: index() }],
};

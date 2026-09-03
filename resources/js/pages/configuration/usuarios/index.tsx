import { Form, Head, router, usePage } from '@inertiajs/react';
import { LogIn, Pencil, Plus, Power, Trash2 } from 'lucide-react';
import { useState } from 'react';
import ImpersonateController from '@/actions/App/Http/Controllers/Configuration/ImpersonateController';
import UserController from '@/actions/App/Http/Controllers/Configuration/UserController';
import Heading from '@/components/heading';
import { IconActionButton } from '@/components/icon-action-button';
import InputError from '@/components/input-error';
import Pagination from '@/components/pagination';
import PasswordInput from '@/components/password-input';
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
import { index } from '@/routes/configuration/usuarios';
import type { ConfigurationUser, Role, Sucursal } from '@/types/configuration';
import type { Paginated } from '@/types/pagination';

type Props = {
    users: Paginated<ConfigurationUser>;
    sucursales: Sucursal[];
    roles: Role[];
};

export default function UsuariosIndex({ users, sucursales, roles }: Props) {
    const { auth } = usePage().props;
    const isSuperAdmin = auth.user.roles?.includes('SuperAdmin') ?? false;
    const [open, setOpen] = useState(false);
    const [editing, setEditing] = useState<ConfigurationUser | null>(null);

    function openCreate() {
        setEditing(null);
        setOpen(true);
    }

    function openEdit(user: ConfigurationUser) {
        setEditing(user);
        setOpen(true);
    }

    function toggle(user: ConfigurationUser) {
        router.patch(
            UserController.toggle.url(user.id),
            {},
            { preserveScroll: true },
        );
    }

    function destroy(user: ConfigurationUser) {
        if (confirm(`¿Eliminar al usuario "${user.name}"?`)) {
            router.delete(UserController.destroy.url(user.id), {
                preserveScroll: true,
            });
        }
    }

    function impersonate(user: ConfigurationUser) {
        if (confirm(`¿Iniciar sesión como "${user.name}"?`)) {
            router.post(ImpersonateController.start.url(user.id));
        }
    }

    return (
        <>
            <Head title="Usuarios" />

            <div className="space-y-6 p-4">
                <div className="flex items-center justify-between">
                    <Heading
                        title="Usuarios"
                        description="Administra las cuentas internas del sistema."
                    />
                    <IconActionButton
                        icon={Plus}
                        label="Nuevo usuario"
                        variant="default"
                        onClick={openCreate}
                    />
                </div>

                <div className="overflow-hidden rounded-lg border">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Nombre</TableHead>
                                <TableHead>Email</TableHead>
                                <TableHead>Sucursal</TableHead>
                                <TableHead>Rol</TableHead>
                                <TableHead>Estado</TableHead>
                                <TableHead className="text-right">
                                    Acciones
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {users.data.map((user) => (
                                <TableRow key={user.id}>
                                    <TableCell>{user.name}</TableCell>
                                    <TableCell>{user.email}</TableCell>
                                    <TableCell>
                                        {user.sucursal?.name ?? '—'}
                                    </TableCell>
                                    <TableCell>
                                        {user.roles?.[0]?.name ?? '—'}
                                    </TableCell>
                                    <TableCell>
                                        <Badge
                                            variant={
                                                user.is_active
                                                    ? 'default'
                                                    : 'secondary'
                                            }
                                        >
                                            {user.is_active
                                                ? 'Activo'
                                                : 'Inactivo'}
                                        </Badge>
                                    </TableCell>
                                    <TableCell className="text-right">
                                        <div className="flex justify-end gap-1">
                                            {isSuperAdmin && (
                                                <IconActionButton
                                                    icon={LogIn}
                                                    label="Iniciar sesión"
                                                    variant="outline"
                                                    onClick={() =>
                                                        impersonate(user)
                                                    }
                                                />
                                            )}
                                            <IconActionButton
                                                icon={Pencil}
                                                label="Editar"
                                                variant="outline"
                                                onClick={() => openEdit(user)}
                                            />
                                            <IconActionButton
                                                icon={Power}
                                                label={
                                                    user.is_active
                                                        ? 'Desactivar'
                                                        : 'Activar'
                                                }
                                                variant="outline"
                                                onClick={() => toggle(user)}
                                            />
                                            <IconActionButton
                                                icon={Trash2}
                                                label="Eliminar"
                                                variant="destructive"
                                                onClick={() => destroy(user)}
                                            />
                                        </div>
                                    </TableCell>
                                </TableRow>
                            ))}
                            {users.data.length === 0 && (
                                <TableRow>
                                    <TableCell
                                        colSpan={6}
                                        className="text-muted-foreground text-center"
                                    >
                                        No hay usuarios registrados.
                                    </TableCell>
                                </TableRow>
                            )}
                        </TableBody>
                    </Table>
                </div>

                <Pagination paginator={users} />
            </div>

            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent className="max-w-lg">
                    <DialogHeader>
                        <DialogTitle>
                            {editing ? 'Editar usuario' : 'Nuevo usuario'}
                        </DialogTitle>
                    </DialogHeader>

                    <Form
                        key={editing?.id ?? 'new'}
                        {...(editing
                            ? UserController.update.form(editing.id)
                            : UserController.store.form())}
                        options={{ preserveScroll: true }}
                        onSuccess={() => setOpen(false)}
                        className="space-y-4"
                    >
                        {({ errors, processing }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="name">Nombre</Label>
                                    <Input
                                        id="name"
                                        name="name"
                                        defaultValue={editing?.name}
                                    />
                                    <InputError message={errors.name} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="email">Email</Label>
                                    <Input
                                        id="email"
                                        name="email"
                                        type="email"
                                        defaultValue={editing?.email}
                                    />
                                    <InputError message={errors.email} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="sucursal_id">
                                        Sucursal
                                    </Label>
                                    <Select
                                        name="sucursal_id"
                                        defaultValue={editing?.sucursal_id?.toString()}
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
                                    <InputError message={errors.sucursal_id} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="role">Rol</Label>
                                    <Select
                                        name="role"
                                        defaultValue={editing?.roles?.[0]?.name}
                                    >
                                        <SelectTrigger id="role">
                                            <SelectValue placeholder="Selecciona un rol" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {roles.map((r) => (
                                                <SelectItem
                                                    key={r.id}
                                                    value={r.name}
                                                >
                                                    {r.name}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                    <InputError message={errors.role} />
                                </div>

                                {editing && (
                                    <div className="grid gap-2">
                                        <Label htmlFor="password">
                                            Nueva contraseña
                                        </Label>
                                        <PasswordInput
                                            id="password"
                                            name="password"
                                            placeholder="•••• (sin cambios)"
                                        />
                                        <InputError message={errors.password} />
                                    </div>
                                )}

                                {!editing && (
                                    <p className="text-muted-foreground text-sm">
                                        Se generará una contraseña aleatoria que
                                        se mostrará al guardar.
                                    </p>
                                )}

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

UsuariosIndex.layout = {
    breadcrumbs: [{ title: 'Usuarios', href: index() }],
};

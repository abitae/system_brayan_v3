import { Head, router } from '@inertiajs/react';
import { CheckCheck, Eye } from 'lucide-react';
import { useState } from 'react';
import MessageController from '@/actions/App/Http/Controllers/Frontend/MessageController';
import Heading from '@/components/heading';
import { IconActionButton } from '@/components/icon-action-button';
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
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { index } from '@/routes/mensajes';
import type { Message } from '@/types/frontend';
import type { Paginated } from '@/types/pagination';

type Props = {
    messages: Paginated<Message>;
};

export default function MessagesIndex({ messages }: Props) {
    const [selected, setSelected] = useState<Message | null>(null);

    function toggle(message: Message) {
        router.patch(
            MessageController.toggle.url(message.id),
            {},
            { preserveScroll: true },
        );
    }

    return (
        <>
            <Head title="Mensajes" />

            <div className="space-y-6 p-4">
                <Heading
                    title="Mensajes"
                    description="Mensajes de contacto recibidos desde el sitio público."
                />

                <div className="overflow-hidden rounded-lg border">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Estado</TableHead>
                                <TableHead>Nombre</TableHead>
                                <TableHead>Asunto</TableHead>
                                <TableHead>Fecha</TableHead>
                                <TableHead className="text-right">
                                    Acciones
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {messages.data.map((message) => (
                                <TableRow key={message.id}>
                                    <TableCell>
                                        <Badge
                                            variant={
                                                message.isActive
                                                    ? 'default'
                                                    : 'secondary'
                                            }
                                        >
                                            {message.isActive
                                                ? 'No leído'
                                                : 'Leído'}
                                        </Badge>
                                    </TableCell>
                                    <TableCell>{message.name}</TableCell>
                                    <TableCell>{message.select}</TableCell>
                                    <TableCell>
                                        {message.created_at ?? '—'}
                                    </TableCell>
                                    <TableCell className="text-right">
                                        <div className="flex justify-end gap-1">
                                            <IconActionButton
                                                icon={Eye}
                                                label="Ver"
                                                variant="outline"
                                                onClick={() =>
                                                    setSelected(message)
                                                }
                                            />
                                            <IconActionButton
                                                icon={CheckCheck}
                                                label={
                                                    message.isActive
                                                        ? 'Marcar leído'
                                                        : 'Marcar no leído'
                                                }
                                                variant="outline"
                                                onClick={() => toggle(message)}
                                            />
                                        </div>
                                    </TableCell>
                                </TableRow>
                            ))}
                            {messages.data.length === 0 && (
                                <TableRow>
                                    <TableCell
                                        colSpan={5}
                                        className="text-muted-foreground text-center"
                                    >
                                        No hay mensajes recibidos.
                                    </TableCell>
                                </TableRow>
                            )}
                        </TableBody>
                    </Table>
                </div>

                <Pagination paginator={messages} />
            </div>

            <Dialog
                open={selected !== null}
                onOpenChange={(open) => !open && setSelected(null)}
            >
                <DialogContent className="max-w-lg">
                    <DialogHeader>
                        <DialogTitle>Mensaje de {selected?.name}</DialogTitle>
                    </DialogHeader>

                    {selected && (
                        <div className="space-y-3 text-sm">
                            <div>
                                <p className="text-muted-foreground text-xs">
                                    Correo electrónico
                                </p>
                                <p>{selected.email}</p>
                            </div>
                            <div>
                                <p className="text-muted-foreground text-xs">
                                    Teléfono
                                </p>
                                <p>{selected.phone}</p>
                            </div>
                            <div>
                                <p className="text-muted-foreground text-xs">
                                    Asunto
                                </p>
                                <p>{selected.select}</p>
                            </div>
                            <div>
                                <p className="text-muted-foreground text-xs">
                                    Mensaje
                                </p>
                                <p className="whitespace-pre-wrap">
                                    {selected.message}
                                </p>
                            </div>
                        </div>
                    )}

                    <DialogFooter>
                        <Button
                            variant="outline"
                            onClick={() => setSelected(null)}
                        >
                            Cerrar
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </>
    );
}

MessagesIndex.layout = {
    breadcrumbs: [{ title: 'Mensajes', href: index() }],
};

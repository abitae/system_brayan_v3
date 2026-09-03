import { Head, Link, router, usePage } from '@inertiajs/react';
import { FormEvent, useState } from 'react';
import SunatStatusDialog from '@/components/facturacion/sunat-status-dialog';
import Heading from '@/components/heading';
import Pagination from '@/components/pagination';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import {
    create,
    index,
    sendBatch,
    show,
    send,
    cdr as cdrRoute,
    xml as xmlRoute,
} from '@/routes/facturacion/notes';
import { note as notePdf } from '@/routes/pdf';
import type { Note } from '@/types/facturacion';
import type { Paginated } from '@/types/pagination';

type Props = {
    notes: Paginated<Note>;
    filters: { search: string; fecha: string };
};

function formatMoney(value: string | number) {
    return `S/ ${Number(value).toFixed(2)}`;
}

function estadoVariant(
    note: Note,
): 'default' | 'secondary' | 'destructive' | 'outline' {
    if (note.errorMessage) return 'destructive';
    if (note.cdr_code === '0') return 'default';
    if (note.cdr_code) return 'outline';
    return 'secondary';
}

export default function NotesIndex({ notes, filters }: Props) {
    const { auth } = usePage().props;
    const permissions = auth.user?.permissions ?? [];
    const canSunat = permissions.includes('facturacion.sunat');
    const [search, setSearch] = useState(filters.search ?? '');
    const [fecha, setFecha] = useState(filters.fecha ?? '');
    const [desde, setDesde] = useState('');
    const [hasta, setHasta] = useState('');
    const [statusOpen, setStatusOpen] = useState(false);
    const [selected, setSelected] = useState<Note | null>(null);
    const [sending, setSending] = useState<number | null>(null);

    function submitFilters(e: FormEvent) {
        e.preventDefault();
        router.get(
            index().url,
            { search, fecha },
            { preserveState: true, replace: true },
        );
    }

    function submitBatch(e: FormEvent) {
        e.preventDefault();
        router.post(
            sendBatch({ query: { desde, hasta } }).url,
            {},
            { preserveScroll: true },
        );
    }

    function sendToSunat(note: Note) {
        setSending(note.id);
        router.post(
            send(note.id).url,
            {},
            { preserveScroll: true, onFinish: () => setSending(null) },
        );
    }

    function openStatus(note: Note) {
        setSelected(note);
        setStatusOpen(true);
    }

    return (
        <>
            <Head title="Notas de crédito" />

            <div className="space-y-6 p-4">
                <div className="flex items-center justify-between">
                    <Heading
                        title="Notas de crédito"
                        description="Notas de crédito emitidas sobre boletas o facturas."
                    />
                    {permissions.includes('facturacion.create-note') && (
                        <Button asChild>
                            <Link href={create()}>Nueva nota de crédito</Link>
                        </Button>
                    )}
                </div>

                <form
                    onSubmit={submitFilters}
                    className="flex flex-wrap items-center gap-2"
                >
                    <Input
                        placeholder="Buscar por serie, correlativo o cliente"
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
                    <Button type="submit" variant="outline">
                        Filtrar
                    </Button>
                </form>

                {canSunat && (
                    <form
                        onSubmit={submitBatch}
                        className="flex flex-wrap items-end gap-2 rounded-lg border p-3"
                    >
                        <div className="flex flex-col gap-1">
                            <span className="text-muted-foreground text-xs">
                                Desde
                            </span>
                            <Input
                                type="date"
                                value={desde}
                                onChange={(e) => setDesde(e.target.value)}
                                className="max-w-40"
                            />
                        </div>
                        <div className="flex flex-col gap-1">
                            <span className="text-muted-foreground text-xs">
                                Hasta
                            </span>
                            <Input
                                type="date"
                                value={hasta}
                                onChange={(e) => setHasta(e.target.value)}
                                className="max-w-40"
                            />
                        </div>
                        <Button type="submit" variant="secondary">
                            Enviar pendientes del rango a SUNAT
                        </Button>
                    </form>
                )}

                <div className="overflow-x-auto rounded-lg border">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Serie-Correlativo</TableHead>
                                <TableHead>Fecha</TableHead>
                                <TableHead>Cliente</TableHead>
                                <TableHead>Doc. afectado</TableHead>
                                <TableHead>Estado</TableHead>
                                <TableHead className="text-right">
                                    Total
                                </TableHead>
                                <TableHead className="text-right">
                                    Acciones
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {notes.data.map((note) => (
                                <TableRow key={note.id}>
                                    <TableCell>
                                        {note.serie}-{note.correlativo}
                                    </TableCell>
                                    <TableCell>
                                        {note.fechaEmision.slice(0, 10)}
                                    </TableCell>
                                    <TableCell>
                                        {note.client?.name ?? '—'}
                                    </TableCell>
                                    <TableCell>{note.numDocfectado}</TableCell>
                                    <TableCell>
                                        <Badge variant={estadoVariant(note)}>
                                            {note.estado ?? 'Pendiente'}
                                        </Badge>
                                    </TableCell>
                                    <TableCell className="text-right">
                                        {formatMoney(note.mtoImpVenta)}
                                    </TableCell>
                                    <TableCell className="text-right">
                                        <div className="flex flex-wrap justify-end gap-2">
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                asChild
                                            >
                                                <Link href={show(note.id)}>
                                                    Ver
                                                </Link>
                                            </Button>
                                            <Button
                                                size="sm"
                                                variant="ghost"
                                                asChild
                                            >
                                                <a
                                                    href={
                                                        notePdf({
                                                            note: note.id,
                                                            formato: '80mm',
                                                        }).url
                                                    }
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                >
                                                    PDF 80mm
                                                </a>
                                            </Button>
                                            <Button
                                                size="sm"
                                                variant="ghost"
                                                asChild
                                            >
                                                <a
                                                    href={
                                                        notePdf({
                                                            note: note.id,
                                                            formato: 'a4',
                                                        }).url
                                                    }
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                >
                                                    PDF A4
                                                </a>
                                            </Button>
                                            {canSunat && (
                                                <Button
                                                    size="sm"
                                                    variant="outline"
                                                    disabled={
                                                        sending === note.id
                                                    }
                                                    onClick={() =>
                                                        sendToSunat(note)
                                                    }
                                                >
                                                    Enviar a SUNAT
                                                </Button>
                                            )}
                                            {canSunat && (
                                                <Button
                                                    size="sm"
                                                    variant="ghost"
                                                    onClick={() =>
                                                        openStatus(note)
                                                    }
                                                >
                                                    Estado
                                                </Button>
                                            )}
                                            {canSunat && note.xml_path && (
                                                <Button
                                                    size="sm"
                                                    variant="ghost"
                                                    asChild
                                                >
                                                    <a
                                                        href={
                                                            xmlRoute(note.id)
                                                                .url
                                                        }
                                                    >
                                                        XML
                                                    </a>
                                                </Button>
                                            )}
                                            {canSunat && note.cdr_path && (
                                                <Button
                                                    size="sm"
                                                    variant="ghost"
                                                    asChild
                                                >
                                                    <a
                                                        href={
                                                            cdrRoute(note.id)
                                                                .url
                                                        }
                                                    >
                                                        CDR
                                                    </a>
                                                </Button>
                                            )}
                                        </div>
                                    </TableCell>
                                </TableRow>
                            ))}
                            {notes.data.length === 0 && (
                                <TableRow>
                                    <TableCell
                                        colSpan={7}
                                        className="text-muted-foreground text-center"
                                    >
                                        No hay notas de crédito registradas.
                                    </TableCell>
                                </TableRow>
                            )}
                        </TableBody>
                    </Table>
                </div>

                <Pagination paginator={notes} />
            </div>

            <SunatStatusDialog
                open={statusOpen}
                onOpenChange={setStatusOpen}
                title={
                    selected
                        ? `Estado SUNAT — ${selected.serie}-${selected.correlativo}`
                        : 'Estado SUNAT'
                }
                document={selected}
            />
        </>
    );
}

NotesIndex.layout = {
    breadcrumbs: [{ title: 'Notas de crédito', href: index() }],
};

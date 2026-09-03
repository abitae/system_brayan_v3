import { Head, router } from '@inertiajs/react';
import { Filter, PackageCheck } from 'lucide-react';
import { FormEvent, useState } from 'react';
import { toast } from 'sonner';
import EncomiendaRecepcionController from '@/actions/App/Http/Controllers/Package/EncomiendaRecepcionController';
import { recibir } from '@/routes/encomiendas';
import Heading from '@/components/heading';
import { IconActionButton } from '@/components/icon-action-button';
import Pagination from '@/components/pagination';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import type { Encomienda } from '@/types/package';
import type { Paginated } from '@/types/pagination';

type Props = {
    encomiendas: Paginated<Encomienda>;
    filters: { search: string; fecha: string };
};

function money(value: string | number) {
    return `S/ ${Number(value).toFixed(2)}`;
}

export default function EncomiendasRecibir({ encomiendas, filters }: Props) {
    const [search, setSearch] = useState(filters.search ?? '');
    const [fecha, setFecha] = useState(filters.fecha ?? '');
    const [selected, setSelected] = useState<number[]>([]);
    const [processing, setProcessing] = useState(false);

    function submitFilters(e: FormEvent) {
        e.preventDefault();
        setSelected([]);
        router.get(
            recibir.url(),
            { search, fecha },
            { preserveState: true, replace: true },
        );
    }

    const allSelected =
        encomiendas.data.length > 0 &&
        encomiendas.data.every((e) => selected.includes(e.id));

    function toggleAll(checked: boolean) {
        setSelected(checked ? encomiendas.data.map((e) => e.id) : []);
    }

    function toggleOne(id: number, checked: boolean) {
        setSelected((prev) =>
            checked ? [...prev, id] : prev.filter((i) => i !== id),
        );
    }

    function receiveSelected() {
        if (selected.length === 0) return;
        setProcessing(true);
        router.post(
            EncomiendaRecepcionController.store.url(),
            { ids: selected },
            {
                preserveScroll: true,
                onSuccess: () => setSelected([]),
                onError: () => toast.error('No se pudo recibir la selección.'),
                onFinish: () => setProcessing(false),
            },
        );
    }

    return (
        <>
            <Head title="Recibir encomiendas" />

            <div className="space-y-6 p-4">
                <Heading
                    title="Recibir encomiendas"
                    description="Recepción en lote de encomiendas enviadas hacia su sucursal."
                />

                <form
                    onSubmit={submitFilters}
                    className="flex flex-wrap items-center gap-2"
                >
                    <Input
                        placeholder="Buscar por código, remitente o destinatario"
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
                    <IconActionButton
                        icon={Filter}
                        label="Filtrar"
                        variant="outline"
                        type="submit"
                    />
                </form>

                <div className="flex items-center justify-between rounded-lg border px-4 py-2">
                    <p className="text-sm">
                        {selected.length} encomienda(s) seleccionada(s)
                    </p>
                    <IconActionButton
                        icon={PackageCheck}
                        label="Recibir seleccionadas"
                        variant="default"
                        disabled={selected.length === 0 || processing}
                        onClick={receiveSelected}
                    />
                </div>

                <div className="overflow-hidden rounded-lg border">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead className="w-10">
                                    <Checkbox
                                        checked={allSelected}
                                        onCheckedChange={(v) =>
                                            toggleAll(v === true)
                                        }
                                    />
                                </TableHead>
                                <TableHead>Código</TableHead>
                                <TableHead>Origen</TableHead>
                                <TableHead>Remitente</TableHead>
                                <TableHead>Destinatario</TableHead>
                                <TableHead className="text-right">
                                    Monto
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {encomiendas.data.map((e) => (
                                <TableRow key={e.id}>
                                    <TableCell>
                                        <Checkbox
                                            checked={selected.includes(e.id)}
                                            onCheckedChange={(v) =>
                                                toggleOne(e.id, v === true)
                                            }
                                        />
                                    </TableCell>
                                    <TableCell className="font-medium">
                                        {e.code}
                                    </TableCell>
                                    <TableCell>
                                        {e.sucursal_remitente?.name}
                                    </TableCell>
                                    <TableCell>{e.remitente?.name}</TableCell>
                                    <TableCell>
                                        {e.destinatario?.name}
                                    </TableCell>
                                    <TableCell className="text-right">
                                        {money(e.monto)}
                                    </TableCell>
                                </TableRow>
                            ))}
                            {encomiendas.data.length === 0 && (
                                <TableRow>
                                    <TableCell
                                        colSpan={6}
                                        className="text-muted-foreground text-center"
                                    >
                                        No hay encomiendas pendientes de
                                        recepción.
                                    </TableCell>
                                </TableRow>
                            )}
                        </TableBody>
                    </Table>
                </div>

                <Pagination paginator={encomiendas} />
            </div>
        </>
    );
}

EncomiendasRecibir.layout = {
    breadcrumbs: [{ title: 'Recibir encomiendas', href: recibir() }],
};

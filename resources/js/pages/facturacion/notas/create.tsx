import { Form, Head } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import NoteController from '@/actions/App/Http/Controllers/Facturacion/NoteController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { create, index, searchInvoice } from '@/routes/facturacion/notes';
import type {
    FacturacionSucursal,
    Invoice,
    SunatMotivo,
} from '@/types/facturacion';

type InvoiceOption = Pick<
    Invoice,
    'id' | 'tipoDoc' | 'serie' | 'correlativo' | 'mtoImpVenta'
> & {
    client?: { name: string };
};

type Props = {
    sucursales: FacturacionSucursal[];
    motivos: SunatMotivo[];
    invoice: Invoice | null;
};

function tipoDocLabel(tipoDoc: string) {
    return tipoDoc === '01' ? 'Factura' : 'Boleta';
}

export default function NoteCreate({ sucursales, motivos, invoice }: Props) {
    const [selected, setSelected] = useState<InvoiceOption | Invoice | null>(
        invoice,
    );
    const [search, setSearch] = useState('');
    const [results, setResults] = useState<InvoiceOption[]>([]);
    const [searching, setSearching] = useState(false);
    const [sucursalId, setSucursalId] = useState(
        sucursales[0] ? String(sucursales[0].id) : '',
    );
    const [codMotivo, setCodMotivo] = useState(motivos[0]?.codigo ?? '');

    async function handleSearch() {
        setSearching(true);

        try {
            const response = await fetch(
                searchInvoice.url({ query: { search } }),
                { headers: { Accept: 'application/json' } },
            );
            const data = await response.json();
            setResults(data.invoices ?? []);
        } catch {
            toast.error('No se pudo buscar comprobantes.');
        } finally {
            setSearching(false);
        }
    }

    return (
        <>
            <Head title="Emitir nota de crédito" />

            <div className="max-w-2xl space-y-6 p-4">
                <Heading
                    title="Emitir nota de crédito"
                    description="La nota de crédito anula el total del comprobante seleccionado; el backend recalcula IGV y montos de forma independiente."
                />

                <div className="space-y-3 rounded-lg border p-4">
                    <Label>Comprobante afectado</Label>
                    {selected ? (
                        <div className="bg-muted/40 flex items-center justify-between rounded-md border p-3 text-sm">
                            <div>
                                <p className="font-medium">
                                    {tipoDocLabel(selected.tipoDoc)}{' '}
                                    {selected.serie}-{selected.correlativo}
                                </p>
                                <p className="text-muted-foreground">
                                    {selected.client?.name ?? '—'} · Total S/{' '}
                                    {Number(selected.mtoImpVenta).toFixed(2)}
                                </p>
                            </div>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                onClick={() => setSelected(null)}
                            >
                                Cambiar
                            </Button>
                        </div>
                    ) : (
                        <>
                            <div className="flex gap-2">
                                <Input
                                    placeholder="Buscar por serie, correlativo o cliente"
                                    value={search}
                                    onChange={(e) => setSearch(e.target.value)}
                                />
                                <Button
                                    type="button"
                                    variant="outline"
                                    disabled={searching}
                                    onClick={handleSearch}
                                >
                                    {searching ? 'Buscando...' : 'Buscar'}
                                </Button>
                            </div>
                            <div className="max-h-56 space-y-1 overflow-y-auto">
                                {results.map((option) => (
                                    <button
                                        type="button"
                                        key={option.id}
                                        onClick={() => setSelected(option)}
                                        className="hover:bg-muted/60 flex w-full items-center justify-between rounded-md border p-2 text-left text-sm"
                                    >
                                        <span>
                                            {tipoDocLabel(option.tipoDoc)}{' '}
                                            {option.serie}-{option.correlativo}{' '}
                                            · {option.client?.name ?? '—'}
                                        </span>
                                        <span>
                                            S/{' '}
                                            {Number(option.mtoImpVenta).toFixed(
                                                2,
                                            )}
                                        </span>
                                    </button>
                                ))}
                                {results.length === 0 && (
                                    <p className="text-muted-foreground text-sm">
                                        Busque el comprobante a anular por
                                        serie, correlativo o cliente.
                                    </p>
                                )}
                            </div>
                        </>
                    )}
                </div>

                <Form
                    {...NoteController.store.form()}
                    options={{ preserveScroll: true }}
                    onSuccess={() =>
                        toast.success('Nota de crédito emitida correctamente.')
                    }
                    className="space-y-4"
                >
                    {({ errors, processing }) => (
                        <>
                            <input
                                type="hidden"
                                name="invoice_id"
                                value={selected?.id ?? ''}
                            />
                            <InputError message={errors.invoice_id} />

                            <div className="grid grid-cols-2 gap-4">
                                <div className="grid gap-2">
                                    <Label htmlFor="sucursal_id">
                                        Sucursal
                                    </Label>
                                    <Select
                                        value={sucursalId}
                                        onValueChange={setSucursalId}
                                    >
                                        <SelectTrigger id="sucursal_id">
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {sucursales.map((sucursal) => (
                                                <SelectItem
                                                    key={sucursal.id}
                                                    value={String(sucursal.id)}
                                                >
                                                    {sucursal.name}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                    <input
                                        type="hidden"
                                        name="sucursal_id"
                                        value={sucursalId}
                                    />
                                    <InputError message={errors.sucursal_id} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="codMotivo">Motivo</Label>
                                    <Select
                                        value={codMotivo}
                                        onValueChange={setCodMotivo}
                                    >
                                        <SelectTrigger id="codMotivo">
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {motivos.map((motivo) => (
                                                <SelectItem
                                                    key={motivo.codigo}
                                                    value={motivo.codigo}
                                                >
                                                    {motivo.descripcion}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                    <input
                                        type="hidden"
                                        name="codMotivo"
                                        value={codMotivo}
                                    />
                                    <InputError message={errors.codMotivo} />
                                </div>
                            </div>

                            <div className="flex justify-end gap-2">
                                <Button type="button" variant="outline" asChild>
                                    <a href={index().url}>Cancelar</a>
                                </Button>
                                <Button disabled={processing || !selected}>
                                    Emitir nota de crédito
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

NoteCreate.layout = {
    breadcrumbs: [
        { title: 'Notas de crédito', href: index() },
        { title: 'Emitir', href: create() },
    ],
};

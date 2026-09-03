import { Head } from '@inertiajs/react';
import EncomiendaEntregaController from '@/actions/App/Http/Controllers/Package/EncomiendaEntregaController';
import { EncomiendaEntregaList } from '@/components/encomienda-entrega-list';
import { entregar } from '@/routes/encomiendas';
import type { Encomienda } from '@/types/package';
import type { Paginated } from '@/types/pagination';

type Props = {
    encomiendas: Paginated<Encomienda>;
    filters: { search: string; fecha: string };
    metodosPago: string[];
};

export default function EncomiendasEntregar({
    encomiendas,
    filters,
    metodosPago,
}: Props) {
    return (
        <>
            <Head title="Entregar encomiendas" />
            <EncomiendaEntregaList
                title="Entregar encomiendas"
                description="Entrega en agencia de encomiendas recibidas, con validación de identidad y PIN."
                encomiendas={encomiendas}
                filters={filters}
                metodosPago={metodosPago}
                isHome={false}
                listUrl={entregar.url()}
                storeUrl={(id) =>
                    EncomiendaEntregaController.store.url({ encomienda: id })
                }
            />
        </>
    );
}

EncomiendasEntregar.layout = {
    breadcrumbs: [{ title: 'Entregar encomiendas', href: entregar() }],
};

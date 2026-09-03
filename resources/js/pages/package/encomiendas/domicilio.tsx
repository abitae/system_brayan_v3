import { Head } from '@inertiajs/react';
import EncomiendaEntregaController from '@/actions/App/Http/Controllers/Package/EncomiendaEntregaController';
import { EncomiendaEntregaList } from '@/components/encomienda-entrega-list';
import { domicilio } from '@/routes/encomiendas';
import type { Encomienda } from '@/types/package';
import type { Paginated } from '@/types/pagination';

type Props = {
    encomiendas: Paginated<Encomienda>;
    filters: { search: string; fecha: string };
    metodosPago: string[];
};

export default function EncomiendasDomicilio({
    encomiendas,
    filters,
    metodosPago,
}: Props) {
    return (
        <>
            <Head title="Entregar a domicilio" />
            <EncomiendaEntregaList
                title="Entregar a domicilio"
                description="Entrega a domicilio de encomiendas recibidas, con PIN fijo de entrega."
                encomiendas={encomiendas}
                filters={filters}
                metodosPago={metodosPago}
                isHome
                listUrl={domicilio.url()}
                storeUrl={(id) =>
                    EncomiendaEntregaController.storeHome.url({
                        encomienda: id,
                    })
                }
            />
        </>
    );
}

EncomiendasDomicilio.layout = {
    breadcrumbs: [{ title: 'Entregar a domicilio', href: domicilio() }],
};

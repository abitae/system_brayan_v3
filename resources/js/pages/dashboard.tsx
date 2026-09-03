import { Head, router } from '@inertiajs/react';
import { FormEvent, useState } from 'react';
import {
    Bar,
    BarChart,
    CartesianGrid,
    Line,
    LineChart,
    Pie,
    PieChart,
    XAxis,
    YAxis,
} from 'recharts';
import Heading from '@/components/heading';
import {
    ChartContainer,
    ChartTooltip,
    ChartTooltipContent,
    type ChartConfig,
} from '@/components/ui/chart';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { dashboard } from '@/routes';

type Kpis = {
    total: number;
    monto: number;
    entregadas: number;
    en_proceso: number;
};

type EvolucionPunto = { label: string; monto: number };
type TipoPagoPunto = { label: string; monto: number };
type EstadoPunto = { estado: string; total: number };
type MetodoPagoPunto = { metodo: string; monto: number };

type Props = {
    kpis: Kpis;
    evolucion: EvolucionPunto[];
    tipoPago: TipoPagoPunto[];
    porEstado: EstadoPunto[];
    porMetodoPago: MetodoPagoPunto[];
    filters: { periodo: string; desde: string; hasta: string };
    sucursalNombre: string | null;
    isGlobalAdmin: boolean;
};

function money(value: number) {
    return `S/ ${value.toFixed(2)}`;
}

const evolucionConfig = {
    monto: { label: 'Recaudado', color: 'var(--chart-1)' },
} satisfies ChartConfig;

const tipoPagoConfig = {
    Contado: { label: 'Contado', color: 'var(--chart-1)' },
    Credito: { label: 'Crédito', color: 'var(--chart-2)' },
} satisfies ChartConfig;

const estadoConfig = {
    total: { label: 'Encomiendas', color: 'var(--chart-3)' },
} satisfies ChartConfig;

const metodoPagoConfig = {
    monto: { label: 'Monto', color: 'var(--chart-4)' },
} satisfies ChartConfig;

export default function Dashboard({
    kpis,
    evolucion,
    tipoPago,
    porEstado,
    porMetodoPago,
    filters,
    sucursalNombre,
    isGlobalAdmin,
}: Props) {
    const [periodo, setPeriodo] = useState(filters.periodo);
    const [desde, setDesde] = useState(filters.desde);
    const [hasta, setHasta] = useState(filters.hasta);

    function changePeriodo(value: string) {
        setPeriodo(value);
        router.get(
            dashboard().url,
            { periodo: value },
            { preserveState: true, replace: true },
        );
    }

    function submitRango(e: FormEvent) {
        e.preventDefault();
        router.get(
            dashboard().url,
            { periodo, desde, hasta },
            { preserveState: true, replace: true },
        );
    }

    const tipoPagoData = tipoPago.map((item) => ({
        ...item,
        fill:
            item.label === 'Contado'
                ? 'var(--color-Contado)'
                : 'var(--color-Credito)',
    }));

    return (
        <>
            <Head title="Dashboard" />

            <div className="space-y-6 p-4">
                <Heading
                    title="Dashboard"
                    description={
                        isGlobalAdmin
                            ? 'Estadísticas de todas las sucursales.'
                            : sucursalNombre
                              ? `Estadísticas — ${sucursalNombre}`
                              : 'Estadísticas — sin sucursal asignada'
                    }
                />

                <form
                    onSubmit={submitRango}
                    className="flex flex-wrap items-end gap-2"
                >
                    <div className="grid gap-1.5">
                        <span className="text-muted-foreground text-xs">
                            Periodo
                        </span>
                        <Select value={periodo} onValueChange={changePeriodo}>
                            <SelectTrigger className="w-36">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="anio">Año</SelectItem>
                                <SelectItem value="mes">Mes</SelectItem>
                                <SelectItem value="dia">Día</SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                    <div className="grid gap-1.5">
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
                    <div className="grid gap-1.5">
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
                    <Button type="submit" variant="outline">
                        Filtrar
                    </Button>
                </form>

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-muted-foreground text-sm font-medium">
                                Total encomiendas
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="text-2xl font-semibold">
                            {kpis.total}
                        </CardContent>
                    </Card>
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-muted-foreground text-sm font-medium">
                                Monto recaudado
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="text-2xl font-semibold">
                            {money(kpis.monto)}
                        </CardContent>
                    </Card>
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-muted-foreground text-sm font-medium">
                                Entregadas
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="text-2xl font-semibold">
                            {kpis.entregadas}
                        </CardContent>
                    </Card>
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-muted-foreground text-sm font-medium">
                                En proceso
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="text-2xl font-semibold">
                            {kpis.en_proceso}
                        </CardContent>
                    </Card>
                </div>

                <div className="grid gap-4 lg:grid-cols-2">
                    <Card>
                        <CardHeader>
                            <CardTitle>Evolución del monto recaudado</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <ChartContainer
                                config={evolucionConfig}
                                className="h-64 w-full"
                            >
                                <LineChart data={evolucion}>
                                    <CartesianGrid vertical={false} />
                                    <XAxis
                                        dataKey="label"
                                        tickLine={false}
                                        axisLine={false}
                                        minTickGap={20}
                                    />
                                    <ChartTooltip
                                        content={<ChartTooltipContent />}
                                    />
                                    <Line
                                        type="monotone"
                                        dataKey="monto"
                                        stroke="var(--color-monto)"
                                        strokeWidth={2}
                                        dot={false}
                                    />
                                </LineChart>
                            </ChartContainer>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle>Contado vs Crédito</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <ChartContainer
                                config={tipoPagoConfig}
                                className="mx-auto h-64 w-full max-w-64"
                            >
                                <PieChart>
                                    <ChartTooltip
                                        content={<ChartTooltipContent />}
                                    />
                                    <Pie
                                        data={tipoPagoData}
                                        dataKey="monto"
                                        nameKey="label"
                                        innerRadius={50}
                                    />
                                </PieChart>
                            </ChartContainer>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle>Encomiendas por estado</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <ChartContainer
                                config={estadoConfig}
                                className="h-64 w-full"
                            >
                                <BarChart data={porEstado} layout="vertical">
                                    <CartesianGrid horizontal={false} />
                                    <XAxis type="number" hide />
                                    <YAxis
                                        dataKey="estado"
                                        type="category"
                                        tickLine={false}
                                        axisLine={false}
                                        width={90}
                                    />
                                    <ChartTooltip
                                        content={<ChartTooltipContent />}
                                    />
                                    <Bar
                                        dataKey="total"
                                        fill="var(--color-total)"
                                        radius={4}
                                    />
                                </BarChart>
                            </ChartContainer>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle>
                                Recaudación por método de pago
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            <ChartContainer
                                config={metodoPagoConfig}
                                className="h-64 w-full"
                            >
                                <BarChart data={porMetodoPago}>
                                    <CartesianGrid vertical={false} />
                                    <XAxis
                                        dataKey="metodo"
                                        tickLine={false}
                                        axisLine={false}
                                    />
                                    <ChartTooltip
                                        content={<ChartTooltipContent />}
                                    />
                                    <Bar
                                        dataKey="monto"
                                        fill="var(--color-monto)"
                                        radius={4}
                                    />
                                </BarChart>
                            </ChartContainer>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [{ title: 'Dashboard', href: dashboard() }],
};

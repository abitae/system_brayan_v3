import { Head, useForm } from '@inertiajs/react';
import {
    Check,
    Eraser,
    Home,
    Loader2,
    MapPin,
    Package,
    Plus,
    RotateCcw,
    Search,
    Truck,
    User,
    UserCheck,
    X,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useEffect, useMemo, useRef, useState } from 'react';
import { toast } from 'sonner';
import CustomerController from '@/actions/App/Http/Controllers/Package/CustomerController';
import EncomiendaController from '@/actions/App/Http/Controllers/Package/EncomiendaController';
import Heading from '@/components/heading';
import { IconActionButton } from '@/components/icon-action-button';
import InputError from '@/components/input-error';
import {
    UbigeoCombobox,
    type UbigeoOption,
} from '@/components/ubigeo-combobox';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    InputOTP,
    InputOTPGroup,
    InputOTPSlot,
} from '@/components/ui/input-otp';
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
import { Textarea } from '@/components/ui/textarea';
import { cn } from '@/lib/utils';
import { create as createEncomienda } from '@/routes/encomiendas';
import type { Sucursal, SucursalConfiguration } from '@/types/configuration';
import type { SunatMotivo, SunatTipoDocumento } from '@/types/facturacion';
import type { Customer } from '@/types/package';

type PaqueteLine = {
    key: string;
    cantidad: number;
    und_medida: string;
    description: string;
    peso: number;
    amount: number;
};

type DocTrasladoLine = {
    key: string;
    tipoDoc: string;
    documento: string;
    ruc: string;
};

type Props = {
    sucursalOrigen: Sucursal;
    rutas: SucursalConfiguration[];
    unidades: SunatMotivo[];
    tiposDocumento: SunatTipoDocumento[];
    metodosPago: string[];
    ubigeos: UbigeoOption[];
};

const STEPS = [
    { id: 1, title: 'Remitente' },
    { id: 2, title: 'Destinatario' },
    { id: 3, title: 'Paquetes' },
    { id: 4, title: 'Destino' },
    { id: 5, title: 'Facturación' },
] as const;

function detectTipoDoc(documento: string): string {
    switch (documento.trim().charAt(0).toUpperCase()) {
        case 'F':
            return 'Factura';
        case 'B':
            return 'Boleta';
        case 'T':
            return 'Guía de Remisión';
        case 'V':
            return 'Guía de Transportista';
        default:
            return 'Otro documento';
    }
}

function money(value: number) {
    return `S/ ${value.toFixed(2)}`;
}

async function searchCustomer(
    typeCode: string,
    code: string,
): Promise<Customer | null> {
    const response = await fetch(
        CustomerController.search.url({ query: { type_code: typeCode, code } }),
        { headers: { Accept: 'application/json' } },
    );
    const json = await response.json();
    return json.customer ?? null;
}

function getCsrfToken(): string {
    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]*)/);
    return match ? decodeURIComponent(match[1]) : '';
}

type NewCustomerInput = {
    type_code: string;
    code: string;
    name: string;
    phone: string;
    address: string;
    email: string;
};

type CreateCustomerResult =
    | { customer: Customer; errors?: undefined }
    | { customer?: undefined; errors: Record<string, string[]> };

async function createCustomer(
    input: NewCustomerInput,
): Promise<CreateCustomerResult> {
    const response = await fetch(CustomerController.store.url(), {
        method: 'POST',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-XSRF-TOKEN': getCsrfToken(),
        },
        body: JSON.stringify(input),
    });
    const json = await response.json();
    if (!response.ok) {
        return { errors: json.errors ?? {} };
    }
    return { customer: json.customer as Customer };
}

type CustomerSearchCardProps = {
    icon: LucideIcon;
    title: string;
    description: string;
    tiposDocumento: SunatTipoDocumento[];
    typeCode: string;
    onTypeCodeChange: (value: string) => void;
    code: string;
    onCodeChange: (value: string) => void;
    onSearch: () => void;
    loading: boolean;
    customer: Customer | null;
    name: string;
    onNameChange: (value: string) => void;
    address: string;
    onAddressChange: (value: string) => void;
    phone: string;
    onPhoneChange: (value: string) => void;
    addressRequired?: boolean;
    autoFocus?: boolean;
};

function CustomerSearchCard({
    icon: Icon,
    title,
    description,
    tiposDocumento,
    typeCode,
    onTypeCodeChange,
    code,
    onCodeChange,
    onSearch,
    loading,
    customer,
    name,
    onNameChange,
    address,
    onAddressChange,
    phone,
    onPhoneChange,
    addressRequired,
    autoFocus,
}: CustomerSearchCardProps) {
    const codeInputRef = useRef<HTMLInputElement>(null);
    const searchable = typeCode === '1' || typeCode === '6';

    useEffect(() => {
        if (autoFocus) {
            codeInputRef.current?.focus();
        }
    }, [autoFocus]);

    return (
        <div className="rounded-xl border">
            <div className="bg-muted/30 flex items-center gap-3 border-b px-4 py-3">
                <Icon className="text-muted-foreground h-5 w-5" />
                <div>
                    <h3 className="font-semibold">{title}</h3>
                    <p className="text-muted-foreground text-xs">
                        {searchable
                            ? description
                            : 'Documento no buscable: ingrese los datos manualmente.'}
                    </p>
                </div>
            </div>
            <div className="space-y-4 p-4">
                <div className="grid grid-cols-4 gap-4">
                    <div className="grid gap-2">
                        <Label>Tipo</Label>
                        <Select
                            value={typeCode}
                            onValueChange={onTypeCodeChange}
                        >
                            <SelectTrigger>
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                {tiposDocumento.map((tipo) => (
                                    <SelectItem
                                        key={tipo.codigo}
                                        value={tipo.codigo}
                                    >
                                        {tipo.sigla}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </div>
                    <div className="grid gap-2">
                        <Label>
                            Número de documento
                            <span className="text-red-600"> *</span>
                        </Label>
                        {searchable ? (
                            <div className="flex">
                                <Input
                                    ref={codeInputRef}
                                    value={code}
                                    onChange={(e) =>
                                        onCodeChange(e.target.value)
                                    }
                                    onKeyDown={(e) => {
                                        if (e.key === 'Enter') {
                                            e.preventDefault();
                                            onSearch();
                                        }
                                    }}
                                    placeholder="Ingrese documento"
                                    className="rounded-r-none"
                                />
                                {loading ? (
                                    <IconActionButton
                                        label="Buscando..."
                                        variant="default"
                                        disabled
                                        className="size-9 rounded-l-none"
                                    >
                                        <Loader2 className="size-4 animate-spin" />
                                    </IconActionButton>
                                ) : (
                                    <IconActionButton
                                        icon={Search}
                                        label="Buscar"
                                        variant="default"
                                        onClick={onSearch}
                                        disabled={!code}
                                        className="size-9 rounded-l-none"
                                    />
                                )}
                            </div>
                        ) : (
                            <Input
                                ref={codeInputRef}
                                value={code}
                                onChange={(e) => onCodeChange(e.target.value)}
                                placeholder="Ingrese documento"
                            />
                        )}
                    </div>
                    <div className="col-span-2 grid gap-2">
                        <Label>
                            Nombre / Razón social
                            <span className="text-red-600"> *</span>
                        </Label>
                        <Input
                            value={name}
                            onChange={(e) => onNameChange(e.target.value)}
                            disabled={!!customer}
                        />
                    </div>
                </div>
                <div className="grid grid-cols-2 gap-4">
                    <div className="grid gap-2">
                        <Label>
                            Dirección
                            {addressRequired && (
                                <span className="text-red-600"> *</span>
                            )}
                        </Label>
                        <Input
                            value={address}
                            onChange={(e) => onAddressChange(e.target.value)}
                        />
                    </div>
                    <div className="grid gap-2">
                        <Label>Teléfono</Label>
                        <Input
                            value={phone}
                            onChange={(e) => onPhoneChange(e.target.value)}
                        />
                    </div>
                </div>
            </div>
        </div>
    );
}

export default function EncomiendaRegister({
    sucursalOrigen,
    rutas,
    unidades,
    tiposDocumento,
    metodosPago,
    ubigeos,
}: Props) {
    const [step, setStep] = useState(1);
    const primeraRuta = rutas[0] ?? null;

    const [remitente, setRemitente] = useState<Customer | null>(null);
    const [remitenteTypeCode, setRemitenteTypeCode] = useState('1');
    const [remitenteCode, setRemitenteCode] = useState('');
    const [remitenteName, setRemitenteName] = useState('');
    const [remitenteLoading, setRemitenteLoading] = useState(false);

    const [destinatario, setDestinatario] = useState<Customer | null>(null);
    const [destinatarioTypeCode, setDestinatarioTypeCode] = useState('1');
    const [destinatarioCode, setDestinatarioCode] = useState('');
    const [destinatarioName, setDestinatarioName] = useState('');
    const [destinatarioLoading, setDestinatarioLoading] = useState(false);

    const [facturacion, setFacturacion] = useState<Customer | null>(null);
    const [facturacionTypeCode, setFacturacionTypeCode] = useState('1');
    const [facturacionCode, setFacturacionCode] = useState('');
    const [facturacionName, setFacturacionName] = useState('');
    const [facturacionLoading, setFacturacionLoading] = useState(false);
    const [facturacionSameAsRemitente, setFacturacionSameAsRemitente] =
        useState(true);

    const [confirmOpen, setConfirmOpen] = useState(false);

    const { data, setData, post, processing, errors, reset } = useForm({
        remitente_id: null as number | null,
        remitente_address: '',
        remitente_phone: '',
        destinatario_id: null as number | null,
        destinatario_address: '',
        destinatario_phone: '',
        isHome: false,
        isPickupHome: false,
        isReturn: false,
        sucursal_dest_id: primeraRuta
            ? String(primeraRuta.sucursal_destino_id)
            : '',
        paquetes: [] as PaqueteLine[],
        customer_fact_id: null as number | null,
        customer_fact_address: '',
        customer_fact_phone: '',
        estado_pago: 'PAGADO',
        tipo_comprobante: 'TICKET',
        metodo_pago: 'Efectivo',
        glosa: '',
        observation: '',
        docsTraslado: [] as DocTrasladoLine[],
        partida_direccion: sucursalOrigen.address ?? '',
        partida_ubigeo: sucursalOrigen.ubigeo ?? '',
        llegada_direccion: primeraRuta?.destino?.address ?? '',
        llegada_ubigeo: primeraRuta?.destino?.ubigeo ?? '',
        pin1: '',
        pin2: '',
    });

    const totalPaquetes = useMemo(
        () => data.paquetes.reduce((sum, p) => sum + p.cantidad * p.amount, 0),
        [data.paquetes],
    );
    const cantidadBultos = useMemo(
        () => data.paquetes.reduce((sum, p) => sum + p.cantidad, 0),
        [data.paquetes],
    );

    const isContraEntrega = data.estado_pago === 'CONTRA ENTREGA';
    const tipoComprobanteEfectivo = isContraEntrega
        ? 'TICKET'
        : data.tipo_comprobante;
    const willGenerateGuia =
        tipoComprobanteEfectivo !== 'TICKET' ||
        data.docsTraslado.length > 0 ||
        data.isHome ||
        data.isPickupHome;

    function updateLlegadaFromSucursal(nextSucursalDestId: string) {
        const ruta = rutas.find(
            (r) => String(r.sucursal_destino_id) === String(nextSucursalDestId),
        );
        setData((prev) => ({
            ...prev,
            llegada_direccion: ruta?.destino?.address ?? '',
            llegada_ubigeo: ruta?.destino?.ubigeo ?? '',
        }));
    }

    function handleRemitenteTypeChange(value: string) {
        setRemitenteTypeCode(value);
        if (remitente) {
            setRemitente(null);
            setData('remitente_id', null);
        }
    }

    function handleDestinatarioTypeChange(value: string) {
        setDestinatarioTypeCode(value);
        if (destinatario) {
            setDestinatario(null);
            setData('destinatario_id', null);
        }
    }

    function handleFacturacionTypeChange(value: string) {
        setFacturacionTypeCode(value);
        if (facturacion) {
            setFacturacion(null);
            setData('customer_fact_id', null);
        }
    }

    function applyRemitente(found: Customer) {
        setRemitente(found);
        setRemitenteName(found.name);
        setData((prev) => ({
            ...prev,
            remitente_id: found.id,
            remitente_address: found.address ?? '',
            remitente_phone: found.phone ?? '',
        }));
        if (facturacionSameAsRemitente) {
            setFacturacion(found);
            setFacturacionName(found.name);
            setData((prev) => ({
                ...prev,
                customer_fact_id: found.id,
                customer_fact_address: found.address ?? '',
                customer_fact_phone: found.phone ?? '',
            }));
        }
    }

    async function handleSearchRemitente() {
        if (!remitenteCode) return;
        setRemitenteLoading(true);
        try {
            const found = await searchCustomer(
                remitenteTypeCode,
                remitenteCode,
            );
            if (!found) {
                toast.error(
                    'Cliente no encontrado. Complete los datos para registrarlo.',
                );
                setRemitente(null);
                setData('remitente_id', null);
                return;
            }
            applyRemitente(found);
            toast.success('Cliente encontrado.');
        } finally {
            setRemitenteLoading(false);
        }
    }

    function applyDestinatario(found: Customer) {
        setDestinatario(found);
        setDestinatarioName(found.name);
        setData((prev) => ({
            ...prev,
            destinatario_id: found.id,
            destinatario_address: found.address ?? '',
            destinatario_phone: found.phone ?? '',
        }));
    }

    async function handleSearchDestinatario() {
        if (!destinatarioCode) return;
        setDestinatarioLoading(true);
        try {
            const found = await searchCustomer(
                destinatarioTypeCode,
                destinatarioCode,
            );
            if (!found) {
                toast.error(
                    'Cliente no encontrado. Complete los datos para registrarlo.',
                );
                setDestinatario(null);
                setData('destinatario_id', null);
                return;
            }
            applyDestinatario(found);
            toast.success('Cliente encontrado.');
        } finally {
            setDestinatarioLoading(false);
        }
    }

    function applyFacturacion(found: Customer) {
        setFacturacion(found);
        setFacturacionName(found.name);
        setData((prev) => ({
            ...prev,
            customer_fact_id: found.id,
            customer_fact_address: found.address ?? '',
            customer_fact_phone: found.phone ?? '',
        }));
    }

    async function handleSearchFacturacion() {
        if (!facturacionCode) return;
        setFacturacionLoading(true);
        try {
            const found = await searchCustomer(
                facturacionTypeCode,
                facturacionCode,
            );
            if (!found) {
                toast.error(
                    'Cliente no encontrado. Complete los datos para registrarlo.',
                );
                setFacturacion(null);
                setData('customer_fact_id', null);
                return;
            }
            applyFacturacion(found);
            toast.success('Cliente encontrado.');
        } finally {
            setFacturacionLoading(false);
        }
    }

    function toggleFacturacionSameAsRemitente(checked: boolean) {
        setFacturacionSameAsRemitente(checked);
        if (checked && remitente) {
            setFacturacion(remitente);
            setFacturacionName(remitente.name);
            setData((prev) => ({
                ...prev,
                customer_fact_id: remitente.id,
                customer_fact_address: remitente.address ?? '',
                customer_fact_phone: remitente.phone ?? '',
            }));
        } else if (!checked) {
            setFacturacion(null);
            setFacturacionCode('');
            setFacturacionName('');
            setData((prev) => ({
                ...prev,
                customer_fact_id: null,
                customer_fact_address: '',
                customer_fact_phone: '',
            }));
        }
    }

    async function createAndApply(
        typeCode: string,
        code: string,
        name: string,
        address: string,
        phone: string,
        apply: (found: Customer) => void,
    ): Promise<boolean> {
        const result = await createCustomer({
            type_code: typeCode,
            code,
            name,
            address,
            phone,
            email: '',
        });
        if (result.errors) {
            const firstError = Object.values(result.errors)[0]?.[0];
            toast.error(firstError ?? 'No se pudo registrar el cliente.');
            return false;
        }
        apply(result.customer);
        toast.success('Cliente registrado correctamente.');
        return true;
    }

    function handleIsHomeChange(checked: boolean) {
        if (checked) {
            setData((prev) => ({
                ...prev,
                isHome: true,
                llegada_direccion: '',
                llegada_ubigeo: '',
            }));
            return;
        }
        setData((prev) => ({ ...prev, isHome: false }));
        updateLlegadaFromSucursal(data.sucursal_dest_id);
    }

    function handlePickupHomeChange(checked: boolean) {
        if (checked) {
            setData((prev) => ({
                ...prev,
                isPickupHome: true,
                partida_direccion: '',
                partida_ubigeo: '',
            }));
            return;
        }
        setData((prev) => ({
            ...prev,
            isPickupHome: false,
            partida_direccion: sucursalOrigen.address ?? '',
            partida_ubigeo: sucursalOrigen.ubigeo ?? '',
        }));
    }

    function handleSucursalDestChange(value: string) {
        setData((prev) => ({ ...prev, sucursal_dest_id: value }));
        if (!data.isHome) {
            updateLlegadaFromSucursal(value);
        }
    }

    const [draftCantidad, setDraftCantidad] = useState('1');
    const [draftUnd, setDraftUnd] = useState(
        unidades.find((u) => u.codigo === 'NIU')?.codigo ??
            unidades[0]?.codigo ??
            '',
    );
    const [draftDescripcion, setDraftDescripcion] = useState('');
    const [draftPeso, setDraftPeso] = useState('');
    const [draftAmount, setDraftAmount] = useState('');

    function addPaquete() {
        const cantidad = Number(draftCantidad);
        const peso = Number(draftPeso);
        const amount = Number(draftAmount);
        if (
            !draftDescripcion ||
            !draftUnd ||
            cantidad <= 0 ||
            peso < 0 ||
            amount <= 0
        ) {
            toast.error(
                'Complete cantidad, unidad, descripción, peso y precio unitario.',
            );
            return;
        }
        setData('paquetes', [
            ...data.paquetes,
            {
                key: crypto.randomUUID(),
                cantidad,
                und_medida: draftUnd,
                description: draftDescripcion,
                peso,
                amount,
            },
        ]);
        setDraftCantidad('1');
        setDraftDescripcion('');
        setDraftPeso('');
        setDraftAmount('');
    }

    function removePaquete(key: string) {
        setData(
            'paquetes',
            data.paquetes.filter((p) => p.key !== key),
        );
    }

    function clearPaquetes() {
        setData('paquetes', []);
    }

    const [draftDocumento, setDraftDocumento] = useState('');
    const [draftRuc, setDraftRuc] = useState('');
    const [docsTrasladoOpen, setDocsTrasladoOpen] = useState(false);

    function handleDocsTrasladoToggle(checked: boolean) {
        setDocsTrasladoOpen(checked);
        if (!checked) {
            setData('docsTraslado', []);
            setDraftDocumento('');
            setDraftRuc('');
        }
    }

    function addDocTraslado() {
        if (!draftDocumento || !draftRuc) {
            toast.error('Ingrese el documento y el RUC del emisor.');
            return;
        }
        setData('docsTraslado', [
            ...data.docsTraslado,
            {
                key: crypto.randomUUID(),
                tipoDoc: detectTipoDoc(draftDocumento),
                documento: draftDocumento.toUpperCase(),
                ruc: draftRuc,
            },
        ]);
        setDraftDocumento('');
        setDraftRuc('');
    }

    function removeDocTraslado(key: string) {
        setData(
            'docsTraslado',
            data.docsTraslado.filter((d) => d.key !== key),
        );
    }

    const [advancing, setAdvancing] = useState(false);

    async function goNext() {
        setAdvancing(true);
        try {
            if (step === 1) {
                if (!data.remitente_id) {
                    if (!remitenteCode || !remitenteName) {
                        toast.error(
                            'Busque o complete los datos del remitente.',
                        );
                        return;
                    }
                    const ok = await createAndApply(
                        remitenteTypeCode,
                        remitenteCode,
                        remitenteName,
                        data.remitente_address,
                        data.remitente_phone,
                        applyRemitente,
                    );
                    if (!ok) return;
                }
            }
            if (step === 2) {
                if (!data.destinatario_id) {
                    if (!destinatarioCode || !destinatarioName) {
                        toast.error(
                            'Busque o complete los datos del destinatario.',
                        );
                        return;
                    }
                    const ok = await createAndApply(
                        destinatarioTypeCode,
                        destinatarioCode,
                        destinatarioName,
                        data.destinatario_address,
                        data.destinatario_phone,
                        applyDestinatario,
                    );
                    if (!ok) return;
                }
            }
            if (step === 3) {
                if (data.paquetes.length === 0) {
                    toast.error('Agregue al menos un paquete.');
                    return;
                }
            }
            if (step === 5 && !isContraEntrega) {
                if (!data.customer_fact_id) {
                    if (facturacionSameAsRemitente) {
                        toast.error('Busque y confirme un remitente primero.');
                        return;
                    }
                    if (!facturacionCode || !facturacionName) {
                        toast.error(
                            'Busque o complete los datos del cliente de facturación.',
                        );
                        return;
                    }
                    const ok = await createAndApply(
                        facturacionTypeCode,
                        facturacionCode,
                        facturacionName,
                        data.customer_fact_address,
                        data.customer_fact_phone,
                        applyFacturacion,
                    );
                    if (!ok) return;
                }
                if (
                    data.tipo_comprobante === 'FACTURA' &&
                    facturacion?.type_code !== '6'
                ) {
                    toast.error(
                        'Una Factura requiere un cliente de facturación con RUC.',
                    );
                    return;
                }
            }
            setStep((s) => Math.min(s + 1, 5));
        } finally {
            setAdvancing(false);
        }
    }

    function goPrev() {
        setStep((s) => Math.max(s - 1, 1));
    }

    function goToStep(id: number) {
        setStep((s) => (id <= s ? id : s));
    }

    function openConfirm() {
        if (
            willGenerateGuia &&
            (!data.partida_direccion ||
                !data.partida_ubigeo ||
                !data.llegada_direccion ||
                !data.llegada_ubigeo)
        ) {
            toast.error(
                'Complete los puntos de partida y llegada para la guía de remisión.',
            );
            return;
        }
        if (data.isHome) {
            setData((prev) => ({ ...prev, pin1: '123', pin2: '123' }));
        } else {
            setData((prev) => ({ ...prev, pin1: '', pin2: '' }));
        }
        setConfirmOpen(true);
    }

    function resetWizard() {
        setConfirmOpen(false);
        setStep(1);
        setRemitente(null);
        setRemitenteCode('');
        setRemitenteName('');
        setDestinatario(null);
        setDestinatarioCode('');
        setDestinatarioName('');
        setFacturacion(null);
        setFacturacionCode('');
        setFacturacionName('');
        setFacturacionSameAsRemitente(true);
        setDraftCantidad('1');
        setDraftUnd(
            unidades.find((u) => u.codigo === 'NIU')?.codigo ??
                unidades[0]?.codigo ??
                '',
        );
        setDraftDescripcion('');
        setDraftPeso('');
        setDraftAmount('');
        setDraftDocumento('');
        setDraftRuc('');
        setDocsTrasladoOpen(false);
        reset();
    }

    function submit() {
        if (!data.isHome) {
            if (data.pin1.length !== 3 || data.pin2.length !== 3) {
                toast.error('El PIN debe tener 3 dígitos.');
                return;
            }
            if (data.pin1 !== data.pin2) {
                toast.error('El PIN de confirmación no coincide.');
                return;
            }
        }
        post(EncomiendaController.store.url(), {
            preserveScroll: true,
            onSuccess: resetWizard,
            onError: () => toast.error('Verifique los datos ingresados.'),
        });
    }

    if (rutas.length === 0) {
        return (
            <>
                <Head title="Registrar encomienda" />
                <div className="space-y-6 p-4">
                    <Heading
                        title="Registrar encomienda"
                        description="Registro de una nueva encomienda de agencia a agencia o a domicilio."
                    />
                    <Alert variant="destructive">
                        <AlertTitle>
                            No hay rutas activas configuradas
                        </AlertTitle>
                        <AlertDescription>
                            Configure al menos una ruta activa desde su sucursal
                            en Configuración → Rutas antes de registrar
                            encomiendas.
                        </AlertDescription>
                    </Alert>
                </div>
            </>
        );
    }

    return (
        <>
            <Head title="Registrar encomienda" />

            <div className="max-w-5xl space-y-6 p-4">
                <div className="flex items-center justify-between">
                    <Heading
                        title="Registrar encomienda"
                        description={`Sucursal origen: ${sucursalOrigen.name} (${sucursalOrigen.code})`}
                    />
                    {data.paquetes.length > 0 && (
                        <div className="bg-muted/30 flex gap-4 rounded-lg border px-4 py-2 text-right text-sm">
                            <div>
                                <p className="text-muted-foreground text-xs">
                                    Bultos
                                </p>
                                <p className="font-bold">{cantidadBultos}</p>
                            </div>
                            <div>
                                <p className="text-muted-foreground text-xs">
                                    Total
                                </p>
                                <p className="font-bold">
                                    {money(totalPaquetes)}
                                </p>
                            </div>
                        </div>
                    )}
                </div>

                <div className="flex items-center rounded-lg border p-3">
                    {STEPS.map((s, index) => {
                        const isCompleted = s.id < step;
                        const isCurrent = s.id === step;
                        const isClickable = s.id <= step;
                        return (
                            <div
                                key={s.id}
                                className="flex flex-1 items-center last:flex-none"
                            >
                                <button
                                    type="button"
                                    disabled={!isClickable}
                                    onClick={() => goToStep(s.id)}
                                    className={`flex items-center gap-2 rounded-md px-1 py-1 text-sm ${
                                        isClickable
                                            ? 'cursor-pointer'
                                            : 'cursor-default'
                                    }`}
                                >
                                    <span
                                        className={`flex size-7 shrink-0 items-center justify-center rounded-full border-2 text-xs font-semibold ${
                                            isCompleted
                                                ? 'border-primary bg-primary text-primary-foreground'
                                                : isCurrent
                                                  ? 'border-primary text-primary'
                                                  : 'border-muted-foreground/30 text-muted-foreground'
                                        }`}
                                    >
                                        {isCompleted ? (
                                            <Check className="size-4" />
                                        ) : (
                                            s.id
                                        )}
                                    </span>
                                    <span
                                        className={`hidden sm:inline ${
                                            isCurrent
                                                ? 'font-semibold'
                                                : isCompleted
                                                  ? 'text-foreground'
                                                  : 'text-muted-foreground'
                                        }`}
                                    >
                                        {s.title}
                                    </span>
                                </button>
                                {index < STEPS.length - 1 && (
                                    <div
                                        className={`mx-1 h-0.5 flex-1 ${
                                            isCompleted
                                                ? 'bg-primary'
                                                : 'bg-muted-foreground/20'
                                        }`}
                                    />
                                )}
                            </div>
                        );
                    })}
                </div>

                {step === 1 && (
                    <CustomerSearchCard
                        icon={User}
                        title="Datos del remitente"
                        description="Busque por documento (DNI/RUC)"
                        tiposDocumento={tiposDocumento}
                        typeCode={remitenteTypeCode}
                        onTypeCodeChange={handleRemitenteTypeChange}
                        code={remitenteCode}
                        onCodeChange={setRemitenteCode}
                        onSearch={handleSearchRemitente}
                        loading={remitenteLoading}
                        customer={remitente}
                        name={remitenteName}
                        onNameChange={setRemitenteName}
                        address={data.remitente_address}
                        onAddressChange={(v) => setData('remitente_address', v)}
                        phone={data.remitente_phone}
                        onPhoneChange={(v) => setData('remitente_phone', v)}
                        autoFocus
                    />
                )}

                {step === 2 && (
                    <CustomerSearchCard
                        icon={UserCheck}
                        title="Datos del destinatario"
                        description="Busque por documento (DNI/RUC)"
                        tiposDocumento={tiposDocumento}
                        typeCode={destinatarioTypeCode}
                        onTypeCodeChange={handleDestinatarioTypeChange}
                        code={destinatarioCode}
                        onCodeChange={setDestinatarioCode}
                        onSearch={handleSearchDestinatario}
                        loading={destinatarioLoading}
                        customer={destinatario}
                        name={destinatarioName}
                        onNameChange={setDestinatarioName}
                        address={data.destinatario_address}
                        onAddressChange={(v) =>
                            setData('destinatario_address', v)
                        }
                        phone={data.destinatario_phone}
                        onPhoneChange={(v) => setData('destinatario_phone', v)}
                        autoFocus
                    />
                )}

                {step === 3 && (
                    <div className="space-y-4">
                        <div className="rounded-xl border p-4">
                            <div className="mb-3 flex items-center gap-3">
                                <Package className="text-muted-foreground h-5 w-5" />
                                <h3 className="font-semibold">
                                    Detalle de paquetes
                                </h3>
                            </div>
                            <div className="flex items-end gap-2">
                                <div className="grid w-20 shrink-0 gap-1.5">
                                    <Label className="text-muted-foreground truncate text-xs">
                                        Cantidad
                                    </Label>
                                    <Input
                                        type="number"
                                        min="0.01"
                                        step="0.01"
                                        value={draftCantidad}
                                        onChange={(e) =>
                                            setDraftCantidad(e.target.value)
                                        }
                                    />
                                </div>
                                <div className="grid w-40 min-w-0 shrink-0 gap-1.5">
                                    <Label className="text-muted-foreground truncate text-xs">
                                        Unidad
                                    </Label>
                                    <Select
                                        value={draftUnd}
                                        onValueChange={setDraftUnd}
                                    >
                                        <SelectTrigger className="w-full min-w-0">
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {unidades.map((u) => (
                                                <SelectItem
                                                    key={u.codigo}
                                                    value={u.codigo}
                                                >
                                                    {u.codigo} - {u.descripcion}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </div>
                                <div className="grid min-w-0 flex-1 gap-1.5">
                                    <Label className="text-muted-foreground truncate text-xs">
                                        Descripción
                                    </Label>
                                    <Input
                                        value={draftDescripcion}
                                        onChange={(e) =>
                                            setDraftDescripcion(e.target.value)
                                        }
                                    />
                                </div>
                                <div className="grid w-24 shrink-0 gap-1.5">
                                    <Label className="text-muted-foreground truncate text-xs">
                                        Peso (KG)
                                    </Label>
                                    <Input
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        value={draftPeso}
                                        onChange={(e) =>
                                            setDraftPeso(e.target.value)
                                        }
                                    />
                                </div>
                                <div className="grid w-24 shrink-0 gap-1.5">
                                    <Label className="text-muted-foreground truncate text-xs">
                                        P. Unit. S/
                                    </Label>
                                    <Input
                                        type="number"
                                        min="0.01"
                                        step="0.01"
                                        value={draftAmount}
                                        onChange={(e) =>
                                            setDraftAmount(e.target.value)
                                        }
                                        onKeyDown={(e) => {
                                            if (e.key === 'Enter') {
                                                e.preventDefault();
                                                addPaquete();
                                            }
                                        }}
                                    />
                                </div>
                                <div className="flex shrink-0 gap-1">
                                    <IconActionButton
                                        icon={Eraser}
                                        label="Limpiar"
                                        variant="outline"
                                        size="icon"
                                        className="size-9"
                                        onClick={clearPaquetes}
                                    />
                                    <IconActionButton
                                        icon={Plus}
                                        label="Agregar paquete"
                                        variant="default"
                                        size="icon"
                                        className="size-9"
                                        onClick={addPaquete}
                                    />
                                </div>
                            </div>
                        </div>

                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Cantidad</TableHead>
                                    <TableHead>Unidad</TableHead>
                                    <TableHead>Descripción</TableHead>
                                    <TableHead>Peso</TableHead>
                                    <TableHead className="text-right">
                                        P. Unit.
                                    </TableHead>
                                    <TableHead className="text-right">
                                        Subtotal
                                    </TableHead>
                                    <TableHead />
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {data.paquetes.map((p) => (
                                    <TableRow key={p.key}>
                                        <TableCell>{p.cantidad}</TableCell>
                                        <TableCell>{p.und_medida}</TableCell>
                                        <TableCell>{p.description}</TableCell>
                                        <TableCell>{p.peso} KG</TableCell>
                                        <TableCell className="text-right">
                                            {money(p.amount)}
                                        </TableCell>
                                        <TableCell className="text-right">
                                            {money(p.cantidad * p.amount)}
                                        </TableCell>
                                        <TableCell>
                                            <IconActionButton
                                                icon={X}
                                                label="Quitar"
                                                variant="ghost"
                                                onClick={() =>
                                                    removePaquete(p.key)
                                                }
                                            />
                                        </TableCell>
                                    </TableRow>
                                ))}
                                {data.paquetes.length === 0 && (
                                    <TableRow>
                                        <TableCell
                                            colSpan={7}
                                            className="text-muted-foreground text-center"
                                        >
                                            No hay paquetes registrados.
                                        </TableCell>
                                    </TableRow>
                                )}
                            </TableBody>
                        </Table>
                        <InputError message={errors.paquetes} />
                    </div>
                )}

                {step === 5 && (
                    <div className="space-y-4">
                        <div className="grid grid-cols-1 gap-4 rounded-lg border p-4 md:grid-cols-3">
                            <div className="grid gap-2">
                                <Label>Estado de pago</Label>
                                <Select
                                    value={data.estado_pago}
                                    onValueChange={(v) =>
                                        setData('estado_pago', v)
                                    }
                                >
                                    <SelectTrigger>
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="PAGADO">
                                            Pagado
                                        </SelectItem>
                                        <SelectItem value="CONTRA ENTREGA">
                                            Contra entrega
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                            {!isContraEntrega && (
                                <>
                                    <div className="grid gap-2">
                                        <Label>Tipo de comprobante</Label>
                                        <Select
                                            value={data.tipo_comprobante}
                                            onValueChange={(v) =>
                                                setData('tipo_comprobante', v)
                                            }
                                        >
                                            <SelectTrigger>
                                                <SelectValue />
                                            </SelectTrigger>
                                            <SelectContent>
                                                <SelectItem value="TICKET">
                                                    Ticket
                                                </SelectItem>
                                                <SelectItem value="BOLETA">
                                                    Boleta
                                                </SelectItem>
                                                <SelectItem value="FACTURA">
                                                    Factura
                                                </SelectItem>
                                            </SelectContent>
                                        </Select>
                                    </div>
                                    <div className="grid gap-2">
                                        <Label>Método de pago</Label>
                                        <Select
                                            value={data.metodo_pago}
                                            onValueChange={(v) =>
                                                setData('metodo_pago', v)
                                            }
                                        >
                                            <SelectTrigger>
                                                <SelectValue />
                                            </SelectTrigger>
                                            <SelectContent>
                                                {metodosPago.map((m) => (
                                                    <SelectItem
                                                        key={m}
                                                        value={m}
                                                    >
                                                        {m}
                                                    </SelectItem>
                                                ))}
                                            </SelectContent>
                                        </Select>
                                    </div>
                                </>
                            )}
                        </div>

                        {isContraEntrega && (
                            <Alert>
                                <AlertTitle>Contra entrega</AlertTitle>
                                <AlertDescription>
                                    Se emitirá Ticket, método de pago Efectivo,
                                    cliente de facturación = destinatario y tipo
                                    de pago Crédito (cuenta por cobrar
                                    pendiente). No se registrará ingreso en caja
                                    hasta el cobro en la entrega.
                                </AlertDescription>
                            </Alert>
                        )}

                        {!isContraEntrega && (
                            <div className="space-y-3 rounded-lg border p-4">
                                <div className="flex items-center justify-between">
                                    <p className="text-sm font-semibold">
                                        Cliente de facturación
                                    </p>
                                    <label className="flex items-center gap-2 text-sm">
                                        <Checkbox
                                            checked={facturacionSameAsRemitente}
                                            onCheckedChange={(v) =>
                                                toggleFacturacionSameAsRemitente(
                                                    v === true,
                                                )
                                            }
                                        />
                                        Usar el remitente
                                    </label>
                                </div>
                                {facturacionSameAsRemitente ? (
                                    <p className="text-muted-foreground text-sm">
                                        {facturacion
                                            ? `${facturacion.name} · ${facturacion.code}`
                                            : 'Sin remitente seleccionado.'}
                                    </p>
                                ) : (
                                    <CustomerSearchCard
                                        icon={UserCheck}
                                        title="Cliente de facturación"
                                        description="Busque por documento (DNI/RUC)"
                                        tiposDocumento={tiposDocumento}
                                        typeCode={facturacionTypeCode}
                                        onTypeCodeChange={
                                            handleFacturacionTypeChange
                                        }
                                        code={facturacionCode}
                                        onCodeChange={setFacturacionCode}
                                        onSearch={handleSearchFacturacion}
                                        loading={facturacionLoading}
                                        customer={facturacion}
                                        name={facturacionName}
                                        onNameChange={setFacturacionName}
                                        autoFocus
                                        address={data.customer_fact_address}
                                        onAddressChange={(v) =>
                                            setData('customer_fact_address', v)
                                        }
                                        phone={data.customer_fact_phone}
                                        onPhoneChange={(v) =>
                                            setData('customer_fact_phone', v)
                                        }
                                    />
                                )}
                                {data.tipo_comprobante === 'FACTURA' &&
                                    facturacion &&
                                    facturacion.type_code !== '6' && (
                                        <p className="text-sm text-red-600 dark:text-red-400">
                                            Una Factura requiere un cliente de
                                            facturación con RUC.
                                        </p>
                                    )}
                                <InputError message={errors.customer_fact_id} />
                            </div>
                        )}

                        <div className="grid gap-2">
                            <Label>Glosa</Label>
                            <Input
                                value={data.glosa}
                                onChange={(e) =>
                                    setData('glosa', e.target.value)
                                }
                            />
                        </div>
                    </div>
                )}

                {step === 4 && (
                    <div className="space-y-3">
                        <div className="flex items-center justify-between gap-4 rounded-xl border p-4">
                            <div className="flex items-center gap-3">
                                <MapPin className="text-muted-foreground h-5 w-5" />
                                <h3 className="font-semibold">Destino</h3>
                            </div>
                            <div className="grid w-full max-w-xs gap-1">
                                <Select
                                    value={data.sucursal_dest_id}
                                    onValueChange={handleSucursalDestChange}
                                >
                                    <SelectTrigger className="w-full">
                                        <SelectValue placeholder="Sucursal destino" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {rutas
                                            .filter(
                                                (ruta) =>
                                                    ruta.sucursal_destino_id !==
                                                    sucursalOrigen.id,
                                            )
                                            .map((ruta) => (
                                                <SelectItem
                                                    key={
                                                        ruta.sucursal_destino_id
                                                    }
                                                    value={String(
                                                        ruta.sucursal_destino_id,
                                                    )}
                                                >
                                                    {ruta.destino?.name}
                                                </SelectItem>
                                            ))}
                                    </SelectContent>
                                </Select>
                                <InputError message={errors.sucursal_dest_id} />
                            </div>
                        </div>

                        <div className="space-y-3 rounded-xl border p-4">
                            <div className="flex items-center gap-3">
                                <Home className="text-muted-foreground h-5 w-5" />
                                <div>
                                    <h3 className="font-semibold">
                                        Recojo y entrega a domicilio
                                    </h3>
                                    <p className="text-muted-foreground text-xs">
                                        Independientes de las direcciones de
                                        remitente y destinatario.
                                    </p>
                                </div>
                            </div>
                            <div className="grid grid-cols-1 gap-3 md:grid-cols-2">
                                <div
                                    className={cn(
                                        'rounded-lg border px-4 py-3 transition-colors',
                                        data.isPickupHome &&
                                            'border-primary bg-primary/5',
                                    )}
                                >
                                    <div className="flex items-center justify-between">
                                        <div>
                                            <p className="text-sm font-medium">
                                                Recojo a domicilio
                                            </p>
                                            <p className="text-muted-foreground text-xs">
                                                El transportista recoge el
                                                paquete en una dirección
                                                particular.
                                            </p>
                                        </div>
                                        <Checkbox
                                            checked={data.isPickupHome}
                                            onCheckedChange={(v) =>
                                                handlePickupHomeChange(
                                                    v === true,
                                                )
                                            }
                                        />
                                    </div>
                                </div>
                                <div
                                    className={cn(
                                        'rounded-lg border px-4 py-3 transition-colors',
                                        data.isHome &&
                                            'border-primary bg-primary/5',
                                    )}
                                >
                                    <div className="flex items-center justify-between">
                                        <div>
                                            <p className="text-sm font-medium">
                                                Entrega a domicilio
                                            </p>
                                            <p className="text-muted-foreground text-xs">
                                                Se entrega en una dirección
                                                particular y usa un PIN fijo de
                                                entrega.
                                            </p>
                                        </div>
                                        <Checkbox
                                            checked={data.isHome}
                                            onCheckedChange={(v) =>
                                                handleIsHomeChange(v === true)
                                            }
                                        />
                                    </div>
                                </div>
                            </div>

                            {willGenerateGuia && (
                                <div className="grid grid-cols-1 gap-3 border-t pt-3 md:grid-cols-2">
                                    <div className="space-y-2">
                                        <p className="text-sm font-semibold">
                                            {data.isPickupHome
                                                ? 'Dirección de recojo'
                                                : 'Punto de partida (agencia)'}
                                        </p>
                                        <div className="grid gap-2">
                                            <Label>Dirección</Label>
                                            <Input
                                                value={data.partida_direccion}
                                                onChange={(e) =>
                                                    setData(
                                                        'partida_direccion',
                                                        e.target.value,
                                                    )
                                                }
                                                placeholder={
                                                    data.isPickupHome
                                                        ? 'Dirección donde se recoge el paquete'
                                                        : undefined
                                                }
                                            />
                                        </div>
                                        <div className="grid gap-2">
                                            <Label>Ubigeo</Label>
                                            <UbigeoCombobox
                                                value={data.partida_ubigeo}
                                                onChange={(code) =>
                                                    setData(
                                                        'partida_ubigeo',
                                                        code,
                                                    )
                                                }
                                                options={ubigeos}
                                            />
                                        </div>
                                    </div>
                                    <div className="space-y-2">
                                        <p className="text-sm font-semibold">
                                            {data.isHome
                                                ? 'Dirección de entrega'
                                                : 'Punto de llegada (agencia)'}
                                        </p>
                                        <div className="grid gap-2">
                                            <Label>Dirección</Label>
                                            <Input
                                                value={data.llegada_direccion}
                                                onChange={(e) =>
                                                    setData(
                                                        'llegada_direccion',
                                                        e.target.value,
                                                    )
                                                }
                                                placeholder={
                                                    data.isHome
                                                        ? 'Dirección donde se entrega el paquete'
                                                        : undefined
                                                }
                                            />
                                        </div>
                                        <div className="grid gap-2">
                                            <Label>Ubigeo</Label>
                                            <UbigeoCombobox
                                                value={data.llegada_ubigeo}
                                                onChange={(code) =>
                                                    setData(
                                                        'llegada_ubigeo',
                                                        code,
                                                    )
                                                }
                                                options={ubigeos}
                                            />
                                        </div>
                                    </div>
                                </div>
                            )}
                        </div>

                        <div className="divide-y rounded-xl border">
                            <div className="flex items-center justify-between px-4 py-3">
                                <div className="flex items-center gap-3">
                                    <RotateCcw className="text-muted-foreground h-5 w-5" />
                                    <div>
                                        <p className="text-sm font-medium">
                                            Retorno de guía
                                        </p>
                                        <p className="text-muted-foreground text-xs">
                                            Flujo de retorno si no se concreta
                                            la entrega.
                                        </p>
                                    </div>
                                </div>
                                <Checkbox
                                    checked={data.isReturn}
                                    onCheckedChange={(v) =>
                                        setData('isReturn', v === true)
                                    }
                                />
                            </div>

                            <div className="px-4 py-3">
                                <div className="flex items-center justify-between">
                                    <div className="flex items-center gap-3">
                                        <Truck className="text-muted-foreground h-5 w-5" />
                                        <div>
                                            <p className="text-sm font-medium">
                                                Documentos de traslado
                                            </p>
                                            <p className="text-muted-foreground text-xs">
                                                Opcional. Genera la guía de
                                                remisión electrónica.
                                            </p>
                                        </div>
                                    </div>
                                    <Checkbox
                                        checked={docsTrasladoOpen}
                                        onCheckedChange={(v) =>
                                            handleDocsTrasladoToggle(v === true)
                                        }
                                    />
                                </div>

                                {docsTrasladoOpen && (
                                    <div className="mt-3 space-y-3 border-t pt-3">
                                        <div className="grid grid-cols-1 gap-2 md:grid-cols-3">
                                            <div className="grid gap-1.5">
                                                <Label className="text-muted-foreground text-xs">
                                                    Documento (Ej. F001-123)
                                                </Label>
                                                <Input
                                                    value={draftDocumento}
                                                    onChange={(e) =>
                                                        setDraftDocumento(
                                                            e.target.value,
                                                        )
                                                    }
                                                />
                                            </div>
                                            <div className="grid gap-1.5">
                                                <Label className="text-muted-foreground text-xs">
                                                    RUC del emisor
                                                </Label>
                                                <Input
                                                    value={draftRuc}
                                                    onChange={(e) =>
                                                        setDraftRuc(
                                                            e.target.value,
                                                        )
                                                    }
                                                    onKeyDown={(e) => {
                                                        if (e.key === 'Enter') {
                                                            e.preventDefault();
                                                            addDocTraslado();
                                                        }
                                                    }}
                                                />
                                            </div>
                                            <Button
                                                type="button"
                                                variant="outline"
                                                onClick={addDocTraslado}
                                                className="self-end"
                                            >
                                                Agregar documento
                                            </Button>
                                        </div>
                                        <Table>
                                            <TableHeader>
                                                <TableRow>
                                                    <TableHead>Tipo</TableHead>
                                                    <TableHead>
                                                        Documento
                                                    </TableHead>
                                                    <TableHead>RUC</TableHead>
                                                    <TableHead />
                                                </TableRow>
                                            </TableHeader>
                                            <TableBody>
                                                {data.docsTraslado.map((d) => (
                                                    <TableRow key={d.key}>
                                                        <TableCell>
                                                            {d.tipoDoc}
                                                        </TableCell>
                                                        <TableCell>
                                                            {d.documento}
                                                        </TableCell>
                                                        <TableCell>
                                                            {d.ruc}
                                                        </TableCell>
                                                        <TableCell>
                                                            <IconActionButton
                                                                icon={X}
                                                                label="Quitar"
                                                                variant="ghost"
                                                                onClick={() =>
                                                                    removeDocTraslado(
                                                                        d.key,
                                                                    )
                                                                }
                                                            />
                                                        </TableCell>
                                                    </TableRow>
                                                ))}
                                                {data.docsTraslado.length ===
                                                    0 && (
                                                    <TableRow>
                                                        <TableCell
                                                            colSpan={4}
                                                            className="text-muted-foreground text-center"
                                                        >
                                                            Sin documentos
                                                            agregados.
                                                        </TableCell>
                                                    </TableRow>
                                                )}
                                            </TableBody>
                                        </Table>
                                    </div>
                                )}
                            </div>
                        </div>

                        <div className="grid gap-2">
                            <Label>Observaciones</Label>
                            <Textarea
                                rows={3}
                                value={data.observation}
                                onChange={(e) =>
                                    setData('observation', e.target.value)
                                }
                            />
                        </div>
                    </div>
                )}

                <div className="flex justify-between">
                    <Button
                        type="button"
                        variant="outline"
                        onClick={goPrev}
                        disabled={step === 1 || advancing}
                    >
                        Atrás
                    </Button>
                    {step < 5 ? (
                        <Button
                            type="button"
                            onClick={goNext}
                            disabled={advancing}
                        >
                            {advancing && (
                                <Loader2 className="size-4 animate-spin" />
                            )}
                            Siguiente
                        </Button>
                    ) : (
                        <Button type="button" onClick={openConfirm}>
                            Finalizar registro
                        </Button>
                    )}
                </div>
            </div>

            <Dialog open={confirmOpen} onOpenChange={setConfirmOpen}>
                <DialogContent className="max-w-md">
                    <DialogHeader>
                        <DialogTitle>Confirmar registro</DialogTitle>
                    </DialogHeader>

                    <div className="space-y-3 text-sm">
                        <p>
                            <span className="text-muted-foreground">
                                Remitente:
                            </span>{' '}
                            {remitente?.name}
                        </p>
                        <p>
                            <span className="text-muted-foreground">
                                Destinatario:
                            </span>{' '}
                            {destinatario?.name}
                        </p>
                        <p>
                            <span className="text-muted-foreground">
                                Bultos:
                            </span>{' '}
                            {cantidadBultos} ·{' '}
                            <span className="text-muted-foreground">
                                Total:
                            </span>{' '}
                            {money(totalPaquetes)}
                        </p>
                        <p>
                            <span className="text-muted-foreground">
                                Comprobante:
                            </span>{' '}
                            {tipoComprobanteEfectivo} ·{' '}
                            <span className="text-muted-foreground">Pago:</span>{' '}
                            {data.estado_pago}
                        </p>

                        {data.isHome ? (
                            <Alert>
                                <AlertDescription>
                                    Envío a domicilio: se usará el PIN fijo de
                                    entrega (123).
                                </AlertDescription>
                            </Alert>
                        ) : (
                            <div className="grid grid-cols-2 gap-4">
                                <div className="grid justify-items-center gap-2">
                                    <Label>PIN</Label>
                                    <InputOTP
                                        maxLength={3}
                                        value={data.pin1}
                                        onChange={(v) => setData('pin1', v)}
                                    >
                                        <InputOTPGroup>
                                            <InputOTPSlot index={0} />
                                            <InputOTPSlot index={1} />
                                            <InputOTPSlot index={2} />
                                        </InputOTPGroup>
                                    </InputOTP>
                                </div>
                                <div className="grid justify-items-center gap-2">
                                    <Label>Confirmar PIN</Label>
                                    <InputOTP
                                        maxLength={3}
                                        value={data.pin2}
                                        onChange={(v) => setData('pin2', v)}
                                    >
                                        <InputOTPGroup>
                                            <InputOTPSlot index={0} />
                                            <InputOTPSlot index={1} />
                                            <InputOTPSlot index={2} />
                                        </InputOTPGroup>
                                    </InputOTP>
                                </div>
                            </div>
                        )}
                        <InputError message={errors.pin1 ?? errors.pin2} />
                    </div>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => setConfirmOpen(false)}
                        >
                            Cancelar
                        </Button>
                        <Button
                            type="button"
                            disabled={processing}
                            onClick={submit}
                        >
                            Confirmar registro
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </>
    );
}

EncomiendaRegister.layout = {
    breadcrumbs: [{ title: 'Registrar encomienda', href: createEncomienda() }],
};

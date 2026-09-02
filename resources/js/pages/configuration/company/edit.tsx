import { Form, Head } from '@inertiajs/react';
import CompanyController from '@/actions/App/Http/Controllers/Configuration/CompanyController';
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
import { edit } from '@/routes/configuration/company';

type Company = {
    id: number;
    ruc: string;
    razonSocial: string;
    nombreComercial: string;
    address: string;
    email: string | null;
    telephone: string | null;
    ubigeo: string | null;
    ctaBanco: string | null;
    pin: string | null;
    nroMtc: string | null;
    sol_user: string;
    client_id: string | null;
    production: boolean;
} | null;

type Props = {
    company: Company;
    logoUrl: string | null;
    hasCertificate: boolean;
};

export default function CompanyEdit({
    company,
    logoUrl,
    hasCertificate,
}: Props) {
    return (
        <>
            <Head title="Empresa" />

            <div className="space-y-6 p-4">
                <Heading
                    title="Datos de la empresa"
                    description="Configura los datos generales, credenciales de facturación electrónica y ambiente SUNAT."
                />

                <Form
                    {...CompanyController.update.form()}
                    options={{ preserveScroll: true }}
                    className="max-w-3xl space-y-8"
                >
                    {({ errors, processing }) => (
                        <>
                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="ruc">RUC</Label>
                                    <Input
                                        id="ruc"
                                        name="ruc"
                                        maxLength={11}
                                        defaultValue={company?.ruc}
                                        placeholder="20123456789"
                                    />
                                    <InputError message={errors.ruc} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="nombreComercial">
                                        Nombre comercial
                                    </Label>
                                    <Input
                                        id="nombreComercial"
                                        name="nombreComercial"
                                        defaultValue={company?.nombreComercial}
                                    />
                                    <InputError
                                        message={errors.nombreComercial}
                                    />
                                </div>

                                <div className="grid gap-2 sm:col-span-2">
                                    <Label htmlFor="razonSocial">
                                        Razón social
                                    </Label>
                                    <Input
                                        id="razonSocial"
                                        name="razonSocial"
                                        defaultValue={company?.razonSocial}
                                    />
                                    <InputError message={errors.razonSocial} />
                                </div>

                                <div className="grid gap-2 sm:col-span-2">
                                    <Label htmlFor="address">Dirección</Label>
                                    <Input
                                        id="address"
                                        name="address"
                                        defaultValue={company?.address}
                                    />
                                    <InputError message={errors.address} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="ubigeo">Ubigeo</Label>
                                    <Input
                                        id="ubigeo"
                                        name="ubigeo"
                                        defaultValue={
                                            company?.ubigeo ?? undefined
                                        }
                                    />
                                    <InputError message={errors.ubigeo} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="nroMtc">Número MTC</Label>
                                    <Input
                                        id="nroMtc"
                                        name="nroMtc"
                                        defaultValue={
                                            company?.nroMtc ?? undefined
                                        }
                                    />
                                    <InputError message={errors.nroMtc} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="email">Email</Label>
                                    <Input
                                        id="email"
                                        name="email"
                                        type="email"
                                        defaultValue={
                                            company?.email ?? undefined
                                        }
                                    />
                                    <InputError message={errors.email} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="telephone">Teléfono</Label>
                                    <Input
                                        id="telephone"
                                        name="telephone"
                                        defaultValue={
                                            company?.telephone ?? undefined
                                        }
                                    />
                                    <InputError message={errors.telephone} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="ctaBanco">
                                        Cuenta bancaria
                                    </Label>
                                    <Input
                                        id="ctaBanco"
                                        name="ctaBanco"
                                        defaultValue={
                                            company?.ctaBanco ?? undefined
                                        }
                                    />
                                    <InputError message={errors.ctaBanco} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="pin">
                                        PIN de confirmación
                                    </Label>
                                    <Input
                                        id="pin"
                                        name="pin"
                                        defaultValue={company?.pin ?? undefined}
                                    />
                                    <InputError message={errors.pin} />
                                </div>
                            </div>

                            <div className="grid grid-cols-1 gap-4 border-t pt-6 sm:grid-cols-2">
                                <div className="grid gap-2 sm:col-span-2">
                                    <Label htmlFor="logo">Logotipo</Label>
                                    {logoUrl && (
                                        <img
                                            src={logoUrl}
                                            alt="Logo actual"
                                            className="h-16 w-auto rounded border object-contain"
                                        />
                                    )}
                                    <Input
                                        id="logo"
                                        name="logo"
                                        type="file"
                                        accept="image/*"
                                    />
                                    <InputError message={errors.logo} />
                                </div>

                                <div className="grid gap-2 sm:col-span-2">
                                    <Label htmlFor="certificate">
                                        Certificado digital (.pfx / .pem)
                                    </Label>
                                    {hasCertificate && (
                                        <p className="text-muted-foreground text-sm">
                                            Ya existe un certificado cargado.
                                            Sube uno nuevo solo si deseas
                                            reemplazarlo.
                                        </p>
                                    )}
                                    <Input
                                        id="certificate"
                                        name="certificate"
                                        type="file"
                                        accept=".pfx,.pem"
                                    />
                                    <InputError message={errors.certificate} />
                                </div>
                            </div>

                            <div className="grid grid-cols-1 gap-4 border-t pt-6 sm:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="sol_user">
                                        Usuario SOL
                                    </Label>
                                    <Input
                                        id="sol_user"
                                        name="sol_user"
                                        defaultValue={company?.sol_user}
                                    />
                                    <InputError message={errors.sol_user} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="sol_pass">Clave SOL</Label>
                                    <Input
                                        id="sol_pass"
                                        name="sol_pass"
                                        type="password"
                                        placeholder="•••• (sin cambios)"
                                    />
                                    <InputError message={errors.sol_pass} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="client_id">
                                        Client ID (Guías de remisión)
                                    </Label>
                                    <Input
                                        id="client_id"
                                        name="client_id"
                                        defaultValue={
                                            company?.client_id ?? undefined
                                        }
                                    />
                                    <InputError message={errors.client_id} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="client_secret">
                                        Client Secret (Guías de remisión)
                                    </Label>
                                    <Input
                                        id="client_secret"
                                        name="client_secret"
                                        type="password"
                                        placeholder="•••• (sin cambios)"
                                    />
                                    <InputError
                                        message={errors.client_secret}
                                    />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="production">
                                        Ambiente SUNAT
                                    </Label>
                                    <Select
                                        name="production"
                                        defaultValue={
                                            company?.production ? '1' : '0'
                                        }
                                    >
                                        <SelectTrigger id="production">
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="0">
                                                Pruebas (beta)
                                            </SelectItem>
                                            <SelectItem value="1">
                                                Producción
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                    <InputError message={errors.production} />
                                </div>
                            </div>

                            <div className="flex items-center gap-4">
                                <Button disabled={processing}>Guardar</Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

CompanyEdit.layout = {
    breadcrumbs: [{ title: 'Empresa', href: edit() }],
};

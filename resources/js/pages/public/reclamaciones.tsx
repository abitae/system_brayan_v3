import { Head, Link, useForm } from '@inertiajs/react';
import { FormEvent } from 'react';
import ReclamacionController from '@/actions/App/Http/Controllers/Frontend/ReclamacionController';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { terminos } from '@/routes';

export default function Reclamaciones() {
    const { data, setData, post, processing, errors, reset } = useForm({
        reclamo_nombre: '',
        reclamo_documento: '',
        reclamo_telefono: '',
        reclamo_email: '',
        reclamo_direccion: '',
        reclamo_tipo: '',
        reclamo_producto: '',
        reclamo_monto: '',
        reclamo_descripcion: '',
        reclamo_politicas: false,
    });

    function submit(e: FormEvent) {
        e.preventDefault();
        post(ReclamacionController.store.url(), {
            preserveScroll: true,
            onSuccess: () => reset(),
        });
    }

    return (
        <>
            <Head title="Libro de Reclamaciones" />

            <div className="mx-auto max-w-2xl px-4 py-16">
                <div className="mb-8 text-center">
                    <h1 className="text-3xl font-bold">
                        Libro de Reclamaciones
                    </h1>
                    <p className="text-muted-foreground mt-2">
                        Registra aquí tu reclamo o queja formal. Daremos
                        seguimiento a tu caso según la normativa vigente.
                    </p>
                </div>

                <form onSubmit={submit} className="space-y-5">
                    <div className="rounded-lg border p-4">
                        <h2 className="mb-4 text-sm font-semibold">
                            Datos del consumidor
                        </h2>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="grid gap-2">
                                <Label htmlFor="reclamo_nombre">
                                    Nombre completo *
                                </Label>
                                <Input
                                    id="reclamo_nombre"
                                    value={data.reclamo_nombre}
                                    onChange={(e) =>
                                        setData(
                                            'reclamo_nombre',
                                            e.target.value,
                                        )
                                    }
                                />
                                <InputError message={errors.reclamo_nombre} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="reclamo_documento">
                                    DNI/CE/Pasaporte *
                                </Label>
                                <Input
                                    id="reclamo_documento"
                                    value={data.reclamo_documento}
                                    onChange={(e) =>
                                        setData(
                                            'reclamo_documento',
                                            e.target.value,
                                        )
                                    }
                                />
                                <InputError
                                    message={errors.reclamo_documento}
                                />
                            </div>
                        </div>

                        <div className="mt-4 grid gap-4 sm:grid-cols-2">
                            <div className="grid gap-2">
                                <Label htmlFor="reclamo_telefono">
                                    Teléfono *
                                </Label>
                                <Input
                                    id="reclamo_telefono"
                                    value={data.reclamo_telefono}
                                    onChange={(e) =>
                                        setData(
                                            'reclamo_telefono',
                                            e.target.value,
                                        )
                                    }
                                />
                                <InputError message={errors.reclamo_telefono} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="reclamo_email">
                                    Correo electrónico *
                                </Label>
                                <Input
                                    id="reclamo_email"
                                    type="email"
                                    value={data.reclamo_email}
                                    onChange={(e) =>
                                        setData('reclamo_email', e.target.value)
                                    }
                                />
                                <InputError message={errors.reclamo_email} />
                            </div>
                        </div>

                        <div className="mt-4 grid gap-2">
                            <Label htmlFor="reclamo_direccion">
                                Dirección *
                            </Label>
                            <Input
                                id="reclamo_direccion"
                                value={data.reclamo_direccion}
                                onChange={(e) =>
                                    setData('reclamo_direccion', e.target.value)
                                }
                            />
                            <InputError message={errors.reclamo_direccion} />
                        </div>
                    </div>

                    <div className="rounded-lg border p-4">
                        <h2 className="mb-4 text-sm font-semibold">
                            Detalles de la reclamación
                        </h2>

                        <div className="grid gap-2">
                            <Label htmlFor="reclamo_tipo">Tipo *</Label>
                            <Select
                                value={data.reclamo_tipo}
                                onValueChange={(value) =>
                                    setData('reclamo_tipo', value)
                                }
                            >
                                <SelectTrigger id="reclamo_tipo">
                                    <SelectValue placeholder="Selecciona un tipo" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="queja">
                                        Queja: disconformidad no relacionada con
                                        productos o servicios
                                    </SelectItem>
                                    <SelectItem value="reclamo">
                                        Reclamo: disconformidad relacionada con
                                        productos o servicios
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            <InputError message={errors.reclamo_tipo} />
                        </div>

                        <div className="mt-4 grid gap-2">
                            <Label htmlFor="reclamo_producto">
                                Producto o servicio reclamado *
                            </Label>
                            <Input
                                id="reclamo_producto"
                                value={data.reclamo_producto}
                                onChange={(e) =>
                                    setData('reclamo_producto', e.target.value)
                                }
                            />
                            <InputError message={errors.reclamo_producto} />
                        </div>

                        <div className="mt-4 grid gap-2">
                            <Label htmlFor="reclamo_monto">
                                Monto reclamado (S/)
                            </Label>
                            <Input
                                id="reclamo_monto"
                                type="number"
                                step="0.01"
                                min="0"
                                value={data.reclamo_monto}
                                onChange={(e) =>
                                    setData('reclamo_monto', e.target.value)
                                }
                            />
                            <InputError message={errors.reclamo_monto} />
                        </div>

                        <div className="mt-4 grid gap-2">
                            <Label htmlFor="reclamo_descripcion">
                                Descripción *
                            </Label>
                            <Textarea
                                id="reclamo_descripcion"
                                rows={4}
                                value={data.reclamo_descripcion}
                                onChange={(e) =>
                                    setData(
                                        'reclamo_descripcion',
                                        e.target.value,
                                    )
                                }
                            />
                            <InputError message={errors.reclamo_descripcion} />
                        </div>
                    </div>

                    <div className="flex items-start gap-3">
                        <Checkbox
                            id="reclamo_politicas"
                            checked={data.reclamo_politicas}
                            onCheckedChange={(checked) =>
                                setData('reclamo_politicas', checked === true)
                            }
                        />
                        <Label
                            htmlFor="reclamo_politicas"
                            className="text-muted-foreground text-sm font-normal"
                        >
                            Acepto la{' '}
                            <Link
                                href={terminos()}
                                className="text-primary underline"
                            >
                                política de privacidad
                            </Link>{' '}
                            y declaro que los datos proporcionados son verídicos
                            *
                        </Label>
                    </div>
                    <InputError message={errors.reclamo_politicas} />

                    <Button
                        type="submit"
                        disabled={processing}
                        className="w-full"
                    >
                        Registrar reclamo
                    </Button>

                    <p className="text-muted-foreground text-xs">
                        Los campos marcados con * son obligatorios. Tu reclamo
                        será atendido en un plazo máximo de 30 días hábiles.
                    </p>
                </form>
            </div>
        </>
    );
}

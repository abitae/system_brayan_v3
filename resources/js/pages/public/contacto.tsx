import { Head, Link, useForm } from '@inertiajs/react';
import { FormEvent } from 'react';
import MessageController from '@/actions/App/Http/Controllers/Frontend/MessageController';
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
import { create as reclamacionesCreate } from '@/routes/reclamaciones';

const MOTIVOS = [
    'Información general',
    'Cotización',
    'Soporte técnico',
    'Otro',
];

export default function Contacto() {
    const { data, setData, post, processing, errors, reset } = useForm({
        name: '',
        email: '',
        phone: '',
        select: '',
        message: '',
        politicas: false,
    });

    function submit(e: FormEvent) {
        e.preventDefault();
        post(MessageController.store.url(), {
            preserveScroll: true,
            onSuccess: () => reset(),
        });
    }

    return (
        <>
            <Head title="Contáctanos" />

            <div className="mx-auto max-w-2xl px-4 py-16">
                <div className="mb-8 text-center">
                    <h1 className="text-3xl font-bold">Contáctanos</h1>
                    <p className="text-muted-foreground mt-2">
                        Estamos aquí para responder tus preguntas y ayudarte en
                        lo que necesites.
                    </p>
                    <p className="text-muted-foreground mt-1 text-sm">
                        ¿Buscas presentar una queja o reclamo formal?{' '}
                        <Link
                            href={reclamacionesCreate()}
                            className="text-primary underline"
                        >
                            Ve al Libro de Reclamaciones
                        </Link>
                        .
                    </p>
                </div>

                <form onSubmit={submit} className="space-y-5">
                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="grid gap-2">
                            <Label htmlFor="name">Nombre completo *</Label>
                            <Input
                                id="name"
                                value={data.name}
                                onChange={(e) =>
                                    setData('name', e.target.value)
                                }
                            />
                            <InputError message={errors.name} />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="email">Correo electrónico *</Label>
                            <Input
                                id="email"
                                type="email"
                                value={data.email}
                                onChange={(e) =>
                                    setData('email', e.target.value)
                                }
                            />
                            <InputError message={errors.email} />
                        </div>
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="grid gap-2">
                            <Label htmlFor="phone">Teléfono *</Label>
                            <Input
                                id="phone"
                                value={data.phone}
                                onChange={(e) =>
                                    setData('phone', e.target.value)
                                }
                            />
                            <InputError message={errors.phone} />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="select">Asunto *</Label>
                            <Select
                                value={data.select}
                                onValueChange={(value) =>
                                    setData('select', value)
                                }
                            >
                                <SelectTrigger id="select">
                                    <SelectValue placeholder="Selecciona un asunto" />
                                </SelectTrigger>
                                <SelectContent>
                                    {MOTIVOS.map((motivo) => (
                                        <SelectItem key={motivo} value={motivo}>
                                            {motivo}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            <InputError message={errors.select} />
                        </div>
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="message">Mensaje *</Label>
                        <Textarea
                            id="message"
                            rows={5}
                            value={data.message}
                            onChange={(e) => setData('message', e.target.value)}
                        />
                        <InputError message={errors.message} />
                    </div>

                    <div className="flex items-start gap-3">
                        <Checkbox
                            id="politicas"
                            checked={data.politicas}
                            onCheckedChange={(checked) =>
                                setData('politicas', checked === true)
                            }
                        />
                        <Label
                            htmlFor="politicas"
                            className="text-muted-foreground text-sm font-normal"
                        >
                            Acepto la{' '}
                            <Link
                                href={terminos()}
                                className="text-primary underline"
                            >
                                política de privacidad
                            </Link>{' '}
                            y el tratamiento de mis datos personales *
                        </Label>
                    </div>
                    <InputError message={errors.politicas} />

                    <Button
                        type="submit"
                        disabled={processing}
                        className="w-full"
                    >
                        Enviar mensaje
                    </Button>

                    <p className="text-muted-foreground text-xs">
                        Los campos marcados con * son obligatorios.
                    </p>
                </form>
            </div>
        </>
    );
}

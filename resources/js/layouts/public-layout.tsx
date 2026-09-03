import { Link } from '@inertiajs/react';
import { Facebook, Instagram, Mail, MapPin, Menu, Phone } from 'lucide-react';
import { type ReactNode, useState } from 'react';
import AppLogoIcon from '@/components/app-logo-icon';
import { Button } from '@/components/ui/button';
import {
    Sheet,
    SheetContent,
    SheetHeader,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
import { useCurrentUrl } from '@/hooks/use-current-url';
import {
    agencias,
    home,
    nosotros,
    prohibiciones,
    rastrea,
    tarifario,
    terminos,
} from '@/routes';
import { create as contactoCreate } from '@/routes/contacto';
import { create as reclamacionesCreate } from '@/routes/reclamaciones';
import { index as serviciosIndex } from '@/routes/servicios';

const NAV_LINKS = [
    { title: 'Inicio', href: home() },
    { title: 'Nosotros', href: nosotros() },
    { title: 'Servicios', href: serviciosIndex() },
    { title: 'Rastrea tu envío', href: rastrea() },
    { title: 'Agencias', href: agencias() },
    { title: 'Contáctanos', href: contactoCreate() },
];

const FOOTER_LINKS = [
    { title: 'Términos y condiciones', href: terminos() },
    { title: 'Tarifario', href: tarifario() },
    { title: 'Prohibiciones', href: prohibiciones() },
    { title: 'Libro de Reclamaciones', href: reclamacionesCreate() },
];

function BrandMark() {
    return (
        <Link href={home()} className="flex items-center gap-2">
            <div className="bg-primary text-primary-foreground flex size-9 items-center justify-center rounded-md">
                <AppLogoIcon className="size-5 fill-current" />
            </div>
            <div className="leading-tight">
                <div className="text-sm font-bold tracking-tight">
                    Brayan Brush
                </div>
                <div className="text-muted-foreground text-[11px]">
                    Transporte &amp; Logística
                </div>
            </div>
        </Link>
    );
}

function PublicHeader() {
    const { isCurrentUrl } = useCurrentUrl();
    const [open, setOpen] = useState(false);

    return (
        <header className="bg-background/95 supports-[backdrop-filter]:bg-background/80 sticky top-0 z-40 border-b backdrop-blur">
            <div className="mx-auto flex h-16 max-w-6xl items-center justify-between px-4">
                <BrandMark />

                <nav className="hidden items-center gap-1 md:flex">
                    {NAV_LINKS.map((link) => (
                        <Link
                            key={link.title}
                            href={link.href}
                            className={`rounded-md px-3 py-2 text-sm font-medium transition-colors ${
                                isCurrentUrl(link.href)
                                    ? 'bg-accent text-accent-foreground'
                                    : 'text-muted-foreground hover:bg-accent hover:text-accent-foreground'
                            }`}
                        >
                            {link.title}
                        </Link>
                    ))}
                </nav>

                <div className="hidden md:block">
                    <Button asChild size="sm">
                        <Link href={rastrea()}>Rastrear envío</Link>
                    </Button>
                </div>

                <Sheet open={open} onOpenChange={setOpen}>
                    <SheetTrigger asChild>
                        <Button
                            variant="outline"
                            size="icon"
                            className="md:hidden"
                        >
                            <Menu className="size-5" />
                        </Button>
                    </SheetTrigger>
                    <SheetContent side="right">
                        <SheetHeader>
                            <SheetTitle>Menú</SheetTitle>
                        </SheetHeader>
                        <nav className="flex flex-col gap-1 px-4">
                            {NAV_LINKS.map((link) => (
                                <Link
                                    key={link.title}
                                    href={link.href}
                                    onClick={() => setOpen(false)}
                                    className="hover:bg-accent rounded-md px-3 py-2 text-sm font-medium"
                                >
                                    {link.title}
                                </Link>
                            ))}
                            {FOOTER_LINKS.map((link) => (
                                <Link
                                    key={link.title}
                                    href={link.href}
                                    onClick={() => setOpen(false)}
                                    className="text-muted-foreground hover:bg-accent rounded-md px-3 py-2 text-sm"
                                >
                                    {link.title}
                                </Link>
                            ))}
                        </nav>
                    </SheetContent>
                </Sheet>
            </div>
        </header>
    );
}

function PublicFooter() {
    return (
        <footer className="bg-foreground text-background mt-16">
            <div className="mx-auto grid max-w-6xl gap-8 px-4 py-12 md:grid-cols-3">
                <div>
                    <h3 className="mb-3 text-lg font-bold">
                        CORPORACIÓN LOGÍSTICO BRAYAN BRUSH E.I.R.L.
                    </h3>
                    <p className="text-background/70 mb-4 text-sm">
                        Tu mejor opción para envíos seguros y confiables en todo
                        el país.
                    </p>
                    <div className="flex gap-4">
                        <a
                            href="https://fb.com/BrayanBrushTransporte"
                            target="_blank"
                            rel="noopener noreferrer"
                            className="text-background/70 hover:text-background"
                            aria-label="Facebook"
                        >
                            <Facebook className="size-5" />
                        </a>
                        <a
                            href="https://www.instagram.com/brayan_brush"
                            target="_blank"
                            rel="noopener noreferrer"
                            className="text-background/70 hover:text-background"
                            aria-label="Instagram"
                        >
                            <Instagram className="size-5" />
                        </a>
                    </div>
                </div>

                <div>
                    <h3 className="mb-3 text-sm font-semibold tracking-wide uppercase">
                        Enlaces Importantes
                    </h3>
                    <ul className="space-y-2 text-sm">
                        {FOOTER_LINKS.map((link) => (
                            <li key={link.title}>
                                <Link
                                    href={link.href}
                                    className="text-background/70 hover:text-background"
                                >
                                    {link.title}
                                </Link>
                            </li>
                        ))}
                    </ul>
                </div>

                <div>
                    <h3 className="mb-3 text-sm font-semibold tracking-wide uppercase">
                        Contacto
                    </h3>
                    <ul className="text-background/70 space-y-2 text-sm">
                        <li className="flex items-start gap-2">
                            <MapPin className="mt-0.5 size-4 shrink-0" />
                            <span>Av. Principal 123, Lima, Perú</span>
                        </li>
                        <li className="flex items-start gap-2">
                            <Phone className="mt-0.5 size-4 shrink-0" />
                            <span>+51 123 456 789</span>
                        </li>
                        <li className="flex items-start gap-2">
                            <Mail className="mt-0.5 size-4 shrink-0" />
                            <span>contacto@brayan.pe</span>
                        </li>
                    </ul>
                </div>
            </div>
            <div className="border-background/10 text-background/60 border-t px-4 py-6 text-center text-xs">
                &copy; {new Date().getFullYear()} Corporación Logístico Brayan
                Brush E.I.R.L. Todos los derechos reservados.
            </div>
        </footer>
    );
}

export default function PublicLayout({ children }: { children: ReactNode }) {
    return (
        <div className="flex min-h-screen flex-col">
            <PublicHeader />
            <main className="flex-1">{children}</main>
            <PublicFooter />
        </div>
    );
}

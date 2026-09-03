import { Link, usePage } from '@inertiajs/react';
import {
    BookOpen,
    FolderGit2,
    GraduationCap,
    LayoutGrid,
    Users,
    Wallet,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavConfiguration } from '@/components/nav-configuration';
import { NavFacturacion } from '@/components/nav-facturacion';
import { NavFooter } from '@/components/nav-footer';
import { NavFrontend } from '@/components/nav-frontend';
import { NavMain } from '@/components/nav-main';
import { NavPackage } from '@/components/nav-package';
import { NavReportes } from '@/components/nav-reportes';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard, tutoriales } from '@/routes';
import { index as indexCaja } from '@/routes/caja';
import { index as indexClientes } from '@/routes/clientes';
import type { NavItem } from '@/types';

const footerNavItems: NavItem[] = [
    {
        title: 'Repository',
        href: 'https://github.com/laravel/react-starter-kit',
        icon: FolderGit2,
    },
    {
        title: 'Documentation',
        href: 'https://laravel.com/docs/starter-kits#react',
        icon: BookOpen,
    },
];

export function AppSidebar() {
    const { auth } = usePage().props;
    const permissions = auth.user?.permissions ?? [];

    const mainNavItems: (NavItem & { permission?: string })[] = [
        {
            title: 'Dashboard',
            href: dashboard(),
            icon: LayoutGrid,
        },
        {
            title: 'Clientes',
            href: indexClientes(),
            icon: Users,
            permission: 'package.customer',
        },
        {
            title: 'Caja',
            href: indexCaja(),
            icon: Wallet,
            permission: 'caja.index',
        },
        {
            title: 'Tutoriales',
            href: tutoriales(),
            icon: GraduationCap,
            permission: 'tutorial.video',
        },
    ].filter(
        (item) => !item.permission || permissions.includes(item.permission),
    );

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={mainNavItems} />
                <NavPackage />
                <NavFacturacion />
                <NavFrontend />
                <NavReportes />
                <NavConfiguration />
            </SidebarContent>

            <SidebarFooter>
                <NavFooter items={footerNavItems} className="mt-auto" />
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}

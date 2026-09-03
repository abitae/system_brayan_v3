import { Link, usePage } from '@inertiajs/react';
import {
    ChevronRight,
    CircleDollarSign,
    History,
    Home,
    PackageCheck,
    PackagePlus,
    PackageSearch,
    RotateCcw,
    Send,
    Truck,
} from 'lucide-react';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import {
    SidebarGroup,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarMenuSub,
    SidebarMenuSubButton,
    SidebarMenuSubItem,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/hooks/use-current-url';
import {
    cobrar,
    create,
    domicilio,
    entregar,
    enviar,
    historial,
    manifiestos,
    recibir,
    retorno,
} from '@/routes/encomiendas';
import type { NavItem } from '@/types';

export function NavPackage() {
    const { auth } = usePage().props;
    const { isCurrentOrParentUrl } = useCurrentUrl();
    const permissions = auth.user?.permissions ?? [];

    const items: (NavItem & { permission: string })[] = [
        {
            title: 'Registrar',
            href: create(),
            icon: PackagePlus,
            permission: 'package.register',
        },
        {
            title: 'Enviar',
            href: enviar(),
            icon: Send,
            permission: 'package.send',
        },
        {
            title: 'Recibir',
            href: recibir(),
            icon: PackageCheck,
            permission: 'package.receive',
        },
        {
            title: 'Entregar',
            href: entregar(),
            icon: Truck,
            permission: 'package.deliver',
        },
        {
            title: 'Domicilio',
            href: domicilio(),
            icon: Home,
            permission: 'package.home',
        },
        {
            title: 'Retorno',
            href: retorno(),
            icon: RotateCcw,
            permission: 'package.return',
        },
        {
            title: 'Manifiestos',
            href: manifiestos(),
            icon: History,
            permission: 'package.manifiesto',
        },
        {
            title: 'Cobrar',
            href: cobrar(),
            icon: CircleDollarSign,
            permission: 'package.cobrar',
        },
        {
            title: 'Historial',
            href: historial(),
            icon: History,
            permission: 'package.record',
        },
    ];

    const visibleItems = items.filter((item) =>
        permissions.includes(item.permission),
    );

    if (visibleItems.length === 0) {
        return null;
    }

    const isGroupActive = visibleItems.some((item) =>
        isCurrentOrParentUrl(item.href),
    );

    return (
        <SidebarGroup className="px-2 py-0">
            <SidebarGroupLabel>Encomiendas</SidebarGroupLabel>
            <SidebarMenu>
                <Collapsible
                    defaultOpen={isGroupActive}
                    className="group/collapsible"
                >
                    <SidebarMenuItem>
                        <CollapsibleTrigger asChild>
                            <SidebarMenuButton
                                tooltip={{ children: 'Encomiendas' }}
                            >
                                <PackageSearch />
                                <span>Encomiendas</span>
                                <ChevronRight className="ml-auto transition-transform group-data-[state=open]/collapsible:rotate-90" />
                            </SidebarMenuButton>
                        </CollapsibleTrigger>
                        <CollapsibleContent>
                            <SidebarMenuSub>
                                {visibleItems.map((item) => (
                                    <SidebarMenuSubItem key={item.title}>
                                        <SidebarMenuSubButton
                                            asChild
                                            isActive={isCurrentOrParentUrl(
                                                item.href,
                                            )}
                                        >
                                            <Link href={item.href}>
                                                {item.icon && <item.icon />}
                                                <span>{item.title}</span>
                                            </Link>
                                        </SidebarMenuSubButton>
                                    </SidebarMenuSubItem>
                                ))}
                            </SidebarMenuSub>
                        </CollapsibleContent>
                    </SidebarMenuItem>
                </Collapsible>
            </SidebarMenu>
        </SidebarGroup>
    );
}

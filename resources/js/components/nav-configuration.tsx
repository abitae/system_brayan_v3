import { Link, usePage } from '@inertiajs/react';
import {
    Building2,
    ChevronRight,
    Map,
    Settings,
    Shield,
    Truck,
    UserRound,
    Users,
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
import { edit as editCompany } from '@/routes/configuration/company';
import { index as indexRoles } from '@/routes/configuration/roles';
import { index as indexRutas } from '@/routes/configuration/rutas';
import { index as indexSucursales } from '@/routes/configuration/sucursales';
import { index as indexTransportistas } from '@/routes/configuration/transportistas';
import { index as indexUsuarios } from '@/routes/configuration/usuarios';
import { index as indexVehiculos } from '@/routes/configuration/vehiculos';
import type { NavItem } from '@/types';

export function NavConfiguration() {
    const { auth } = usePage().props;
    const { isCurrentOrParentUrl } = useCurrentUrl();
    const permissions = auth.user?.permissions ?? [];

    const items: (NavItem & { permission: string })[] = [
        {
            title: 'Empresa',
            href: editCompany(),
            icon: Building2,
            permission: 'config.company',
        },
        {
            title: 'Sucursales',
            href: indexSucursales(),
            icon: Map,
            permission: 'config.sucursal',
        },
        {
            title: 'Rutas',
            href: indexRutas(),
            icon: Truck,
            permission: 'config.ruta',
        },
        {
            title: 'Vehículos',
            href: indexVehiculos(),
            icon: Truck,
            permission: 'config.vehiculo',
        },
        {
            title: 'Transportistas',
            href: indexTransportistas(),
            icon: UserRound,
            permission: 'config.transportista',
        },
        {
            title: 'Usuarios',
            href: indexUsuarios(),
            icon: Users,
            permission: 'config.user',
        },
        {
            title: 'Roles',
            href: indexRoles(),
            icon: Shield,
            permission: 'config.role',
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
            <SidebarGroupLabel>Administración</SidebarGroupLabel>
            <SidebarMenu>
                <Collapsible
                    defaultOpen={isGroupActive}
                    className="group/collapsible"
                >
                    <SidebarMenuItem>
                        <CollapsibleTrigger asChild>
                            <SidebarMenuButton
                                tooltip={{ children: 'Configuración' }}
                            >
                                <Settings />
                                <span>Configuración</span>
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

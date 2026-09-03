import { Link, usePage } from '@inertiajs/react';
import {
    ChartNoAxesCombined,
    ChevronRight,
    FileSpreadsheet,
    Package,
    Receipt,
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
import { contable, encomiendas, ventas } from '@/routes/reportes';
import type { NavItem } from '@/types';

export function NavReportes() {
    const { auth } = usePage().props;
    const { isCurrentOrParentUrl } = useCurrentUrl();
    const permissions = auth.user?.permissions ?? [];

    const items: (NavItem & { permission: string })[] = [
        {
            title: 'Encomiendas',
            href: encomiendas(),
            icon: Package,
            permission: 'report.encomienda',
        },
        {
            title: 'Contable',
            href: contable(),
            icon: Receipt,
            permission: 'report.contable',
        },
        {
            title: 'Ventas',
            href: ventas(),
            icon: FileSpreadsheet,
            permission: 'report.ventas',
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
            <SidebarGroupLabel>Reportes</SidebarGroupLabel>
            <SidebarMenu>
                <Collapsible
                    defaultOpen={isGroupActive}
                    className="group/collapsible"
                >
                    <SidebarMenuItem>
                        <CollapsibleTrigger asChild>
                            <SidebarMenuButton
                                tooltip={{ children: 'Reportes' }}
                            >
                                <ChartNoAxesCombined />
                                <span>Reportes</span>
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

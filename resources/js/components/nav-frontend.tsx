import { Link, usePage } from '@inertiajs/react';
import {
    ChevronRight,
    Mail,
    Megaphone,
    MessageSquareWarning,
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
import { index as mensajesIndex } from '@/routes/mensajes';
import { index as reclamosIndex } from '@/routes/reclamos';
import type { NavItem } from '@/types';

export function NavFrontend() {
    const { auth } = usePage().props;
    const { isCurrentOrParentUrl } = useCurrentUrl();
    const permissions = auth.user?.permissions ?? [];

    const items: (NavItem & { permission: string })[] = [
        {
            title: 'Mensajes',
            href: mensajesIndex(),
            icon: Mail,
            permission: 'message.frontend',
        },
        {
            title: 'Libro de Reclamaciones',
            href: reclamosIndex(),
            icon: MessageSquareWarning,
            permission: 'reclamaciones.frontend',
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
            <SidebarGroupLabel>Frontend</SidebarGroupLabel>
            <SidebarMenu>
                <Collapsible
                    defaultOpen={isGroupActive}
                    className="group/collapsible"
                >
                    <SidebarMenuItem>
                        <CollapsibleTrigger asChild>
                            <SidebarMenuButton
                                tooltip={{ children: 'Frontend' }}
                            >
                                <Megaphone />
                                <span>Frontend</span>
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

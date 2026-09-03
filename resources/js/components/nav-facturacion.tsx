import { Link, usePage } from '@inertiajs/react';
import {
    ChevronRight,
    FilePlus,
    FileText,
    Receipt,
    ReceiptText,
    Truck,
    XCircle,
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
    create as createInvoice,
    index as indexInvoices,
} from '@/routes/facturacion/invoices';
import {
    create as createNote,
    index as indexNotes,
} from '@/routes/facturacion/notes';
import {
    create as createDespatche,
    index as indexDespatches,
} from '@/routes/facturacion/despatches';
import { index as indexTickets } from '@/routes/facturacion/tickets';
import { index as indexVoid } from '@/routes/facturacion/void';
import type { NavItem } from '@/types';

export function NavFacturacion() {
    const { auth } = usePage().props;
    const { isCurrentOrParentUrl } = useCurrentUrl();
    const permissions = auth.user?.permissions ?? [];

    const items: (NavItem & { permission: string })[] = [
        {
            title: 'Tickets',
            href: indexTickets(),
            icon: Receipt,
            permission: 'facturacion.ticket',
        },
        {
            title: 'Comprobantes',
            href: indexInvoices(),
            icon: ReceiptText,
            permission: 'facturacion.invoice',
        },
        {
            title: 'Emitir comprobante',
            href: createInvoice(),
            icon: FilePlus,
            permission: 'facturacion.create-invoice',
        },
        {
            title: 'Notas de crédito',
            href: indexNotes(),
            icon: FileText,
            permission: 'facturacion.note',
        },
        {
            title: 'Emitir nota de crédito',
            href: createNote(),
            icon: FilePlus,
            permission: 'facturacion.create-note',
        },
        {
            title: 'Guías de remisión',
            href: indexDespatches(),
            icon: Truck,
            permission: 'facturacion.despache',
        },
        {
            title: 'Emitir guía',
            href: createDespatche(),
            icon: FilePlus,
            permission: 'facturacion.despache',
        },
        {
            title: 'Anulaciones',
            href: indexVoid(),
            icon: XCircle,
            permission: 'facturacion.anular',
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
            <SidebarGroupLabel>Facturación</SidebarGroupLabel>
            <SidebarMenu>
                <Collapsible
                    defaultOpen={isGroupActive}
                    className="group/collapsible"
                >
                    <SidebarMenuItem>
                        <CollapsibleTrigger asChild>
                            <SidebarMenuButton
                                tooltip={{ children: 'Facturación' }}
                            >
                                <ReceiptText />
                                <span>Facturación</span>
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

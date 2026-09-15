import { router, usePage } from '@inertiajs/react';
import { Building2 } from 'lucide-react';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { update } from '@/routes/configuration/active-sucursal';

export function SucursalSwitcher() {
    const { branchContext } = usePage().props;

    if (!branchContext?.canSwitch || !branchContext.active) {
        return null;
    }

    return (
        <div className="ml-auto flex min-w-0 items-center gap-2">
            <Building2 className="text-muted-foreground hidden size-4 shrink-0 sm:block" />
            <span className="text-muted-foreground hidden text-xs font-medium lg:inline">
                Sucursal activa
            </span>
            <Select
                value={String(branchContext.active.id)}
                onValueChange={(sucursalId) =>
                    router.patch(
                        update.url(),
                        { sucursal_id: Number(sucursalId) },
                        { preserveScroll: true },
                    )
                }
            >
                <SelectTrigger
                    className="w-[180px] sm:w-[230px]"
                    aria-label="Sucursal activa"
                >
                    <SelectValue />
                </SelectTrigger>
                <SelectContent align="end">
                    {branchContext.options.map((sucursal) => (
                        <SelectItem
                            key={sucursal.id}
                            value={String(sucursal.id)}
                        >
                            {sucursal.name} ({sucursal.code})
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
        </div>
    );
}

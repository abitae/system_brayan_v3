import { useEffect, useMemo, useRef, useState } from 'react';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';

export type UbigeoOption = {
    code: string;
    label: string;
};

type UbigeoComboboxProps = {
    value: string;
    onChange: (code: string) => void;
    options: UbigeoOption[];
};

export function UbigeoCombobox({
    value,
    onChange,
    options,
}: UbigeoComboboxProps) {
    const [open, setOpen] = useState(false);
    const [query, setQuery] = useState('');
    const containerRef = useRef<HTMLDivElement>(null);

    const selected = options.find((o) => o.code === value);

    useEffect(() => {
        function handleClickOutside(e: MouseEvent) {
            if (
                containerRef.current &&
                !containerRef.current.contains(e.target as Node)
            ) {
                setOpen(false);
            }
        }
        document.addEventListener('mousedown', handleClickOutside);
        return () =>
            document.removeEventListener('mousedown', handleClickOutside);
    }, []);

    const filtered = useMemo(() => {
        const q = query.trim().toLowerCase();
        if (!q) return options.slice(0, 50);
        return options
            .filter(
                (o) =>
                    o.label.toLowerCase().includes(q) ||
                    o.code.toLowerCase().includes(q),
            )
            .slice(0, 50);
    }, [query, options]);

    return (
        <div ref={containerRef} className="relative">
            <Input
                value={open ? query : (selected?.label ?? value)}
                onChange={(e) => {
                    setQuery(e.target.value);
                    if (!open) setOpen(true);
                }}
                onFocus={() => {
                    setOpen(true);
                    setQuery('');
                }}
                placeholder="Buscar dpto - prov - distrito"
                autoComplete="off"
            />
            {open && (
                <div className="bg-popover text-popover-foreground absolute z-50 mt-1 max-h-64 w-full overflow-auto rounded-md border shadow-md">
                    {filtered.length === 0 ? (
                        <p className="text-muted-foreground p-3 text-sm">
                            Sin resultados.
                        </p>
                    ) : (
                        filtered.map((o, index) => (
                            <button
                                key={`${o.code}-${index}`}
                                type="button"
                                className={cn(
                                    'hover:bg-accent hover:text-accent-foreground flex w-full items-center gap-2 px-3 py-2 text-left text-sm',
                                    o.code === value && 'bg-accent',
                                )}
                                onClick={() => {
                                    onChange(o.code);
                                    setQuery('');
                                    setOpen(false);
                                }}
                            >
                                <span className="text-muted-foreground w-14 shrink-0 font-mono text-xs">
                                    {o.code}
                                </span>
                                <span className="truncate">{o.label}</span>
                            </button>
                        ))
                    )}
                </div>
            )}
        </div>
    );
}

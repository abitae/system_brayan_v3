import { type LucideIcon } from 'lucide-react';
import { Button, buttonVariants } from '@/components/ui/button';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { cn } from '@/lib/utils';
import { type VariantProps } from 'class-variance-authority';

type IconActionButtonProps = React.ComponentProps<'button'> &
    VariantProps<typeof buttonVariants> & {
        icon?: LucideIcon;
        label: string;
        asChild?: boolean;
    };

export function IconActionButton({
    icon: Icon,
    label,
    variant = 'ghost',
    size = 'icon',
    className,
    asChild,
    children,
    ...props
}: IconActionButtonProps) {
    return (
        <Tooltip>
            <TooltipTrigger asChild>
                <Button
                    type="button"
                    variant={variant}
                    size={size}
                    asChild={asChild}
                    aria-label={label}
                    className={cn('size-7', className)}
                    {...props}
                >
                    {asChild || !Icon ? children : <Icon className="size-4" />}
                </Button>
            </TooltipTrigger>
            <TooltipContent>{label}</TooltipContent>
        </Tooltip>
    );
}

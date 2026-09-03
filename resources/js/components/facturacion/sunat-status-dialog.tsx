import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import type { SunatEstado } from '@/types/facturacion';

type Props = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    title: string;
    document: SunatEstado | null;
    extra?: { label: string; value: string | null }[];
};

export default function SunatStatusDialog({
    open,
    onOpenChange,
    title,
    document,
    extra = [],
}: Props) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="max-w-lg">
                <DialogHeader>
                    <DialogTitle>{title}</DialogTitle>
                </DialogHeader>

                {document && (
                    <dl className="space-y-3 text-sm">
                        {extra.map((item) => (
                            <div key={item.label}>
                                <dt className="text-muted-foreground">
                                    {item.label}
                                </dt>
                                <dd className="font-medium">
                                    {item.value ?? '—'}
                                </dd>
                            </div>
                        ))}
                        <div>
                            <dt className="text-muted-foreground">
                                Código CDR
                            </dt>
                            <dd className="font-medium">
                                {document.cdr_code ?? 'Sin enviar'}
                            </dd>
                        </div>
                        <div>
                            <dt className="text-muted-foreground">
                                Descripción CDR
                            </dt>
                            <dd className="font-medium">
                                {document.cdr_description ?? '—'}
                            </dd>
                        </div>
                        {document.cdr_note && (
                            <div>
                                <dt className="text-muted-foreground">
                                    Observaciones
                                </dt>
                                <dd className="font-medium whitespace-pre-line">
                                    {document.cdr_note}
                                </dd>
                            </div>
                        )}
                        {document.errorMessage && (
                            <div>
                                <dt className="text-muted-foreground">
                                    Error ({document.errorCode ?? 's/c'})
                                </dt>
                                <dd className="font-medium text-red-600 dark:text-red-400">
                                    {document.errorMessage}
                                </dd>
                            </div>
                        )}
                    </dl>
                )}
            </DialogContent>
        </Dialog>
    );
}

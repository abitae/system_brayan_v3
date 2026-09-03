import { router, usePage } from '@inertiajs/react';
import { TriangleAlert, X } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { close } from '@/routes/subscription-notices';

export function SubscriptionNoticeBanner() {
    const { subscriptionNotice } = usePage().props;

    if (!subscriptionNotice) {
        return null;
    }

    function closeNotice() {
        if (!subscriptionNotice) {
            return;
        }

        router.patch(
            close(subscriptionNotice.id).url,
            {},
            { preserveScroll: true },
        );
    }

    return (
        <div className="border-b border-amber-300 bg-amber-50 px-4 py-2 text-amber-900 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-200">
            <div className="flex items-center justify-between gap-3">
                <div className="flex items-center gap-2 text-sm">
                    <TriangleAlert className="size-4 shrink-0" />
                    <p>
                        Su suscripción del sistema está por vencer o ha vencido.
                        {subscriptionNotice.fecha_vencimiento && (
                            <>
                                {' '}
                                Fecha de vencimiento:{' '}
                                <span className="font-semibold">
                                    {subscriptionNotice.fecha_vencimiento}
                                </span>
                                .
                            </>
                        )}{' '}
                        Contacte al administrador para renovar el servicio.
                    </p>
                </div>
                <Button
                    size="icon"
                    variant="ghost"
                    className="size-6 shrink-0 text-amber-900 hover:bg-amber-100 dark:text-amber-200 dark:hover:bg-amber-900"
                    onClick={closeNotice}
                >
                    <X className="size-4" />
                </Button>
            </div>
        </div>
    );
}

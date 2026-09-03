import { router, usePage } from '@inertiajs/react';
import { UserCog } from 'lucide-react';
import { Button } from '@/components/ui/button';
import ImpersonateController from '@/actions/App/Http/Controllers/Configuration/ImpersonateController';

export function ImpersonationBanner() {
    const { impersonating } = usePage().props;

    if (!impersonating) {
        return null;
    }

    function stop() {
        router.post(ImpersonateController.stop.url());
    }

    return (
        <div className="border-b border-violet-300 bg-violet-50 px-4 py-2 text-violet-900 dark:border-violet-900 dark:bg-violet-950 dark:text-violet-200">
            <div className="flex items-center justify-between gap-3">
                <div className="flex items-center gap-2 text-sm">
                    <UserCog className="size-4 shrink-0" />
                    <p>
                        Está usando el sistema como otro usuario, con la sesión
                        de{' '}
                        <span className="font-semibold">
                            {impersonating.original_name}
                        </span>
                        .
                    </p>
                </div>
                <Button
                    size="sm"
                    variant="outline"
                    className="shrink-0 border-violet-300 bg-transparent text-violet-900 hover:bg-violet-100 dark:border-violet-800 dark:text-violet-200 dark:hover:bg-violet-900"
                    onClick={stop}
                >
                    Volver a mi cuenta
                </Button>
            </div>
        </div>
    );
}

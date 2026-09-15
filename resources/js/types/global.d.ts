import type { Auth } from '@/types/auth';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

export type SubscriptionNotice = {
    id: number;
    fecha_vencimiento: string | null;
    is_activo: boolean;
    is_close: boolean;
};

export type Impersonating = {
    original_name: string;
};

export type BranchContext = {
    canSwitch: boolean;
    active: { id: number; code: string; name: string } | null;
    options: { id: number; code: string; name: string }[];
};

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            auth: Auth;
            sidebarOpen: boolean;
            subscriptionNotice: SubscriptionNotice | null;
            impersonating: Impersonating | null;
            branchContext: BranchContext;
            [key: string]: unknown;
        };
    }
}

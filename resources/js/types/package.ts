export type Customer = {
    id: number;
    type_code: string;
    code: string;
    name: string;
    phone: string | null;
    email: string | null;
    address: string | null;
    ubigeo: string | null;
    isActive: boolean;
};

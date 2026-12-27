export type User = {
    id: number;
    name: string;
    email: string;
    phone: string | null;
    email_notifications: boolean;
    is_admin: boolean;
    email_verified_at: string | null;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type Auth = {
    user: User | null;
};

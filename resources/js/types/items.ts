export type Option = {
    value: string;
    label: string;
};

export type CategoryOption = Option & {
    count: number;
};

export type ItemPhoto = {
    id: number;
    url: string;
};

export type Item = {
    id: number;
    title: string;
    description: string;
    category: Option;
    condition: Option;
    district: Option;
    locality: string | null;
    status: Option;
    published: string;
    photos?: ItemPhoto[];
    donor?: { id: number; name: string };
    pending_interests?: number;
};

export type Contact = {
    name: string;
    email: string;
    phone: string | null;
};

export type ItemFilters = {
    q: string | null;
    categoria: string[];
    estado: string[];
    distrito: string | null;
    reservados: boolean;
    ordem: 'recentes' | 'antigas';
};

export type InterestSummary = {
    id: number;
    message: string | null;
    status: Option;
    created: string;
    item: {
        id: number;
        title: string;
        photo: string | null;
        status: Option;
    };
    contact: Contact | null;
};

export type ReceivedInterest = InterestSummary & { requester: string };

export type SentInterest = InterestSummary & { donor: string };

export type Operator = {
    name: string | null;
    tax_id: string | null;
    address: string | null;
    email: string | null;
};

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
    review: Option;
    removal_reason?: string | null;
    published: string;
    photos?: ItemPhoto[];
    donor?: { id: number; name: string };
    pending_interests?: number;
};

export type ConversationSummary = {
    unread: number;
    last: string | null;
};

export type ConversationMessage = {
    id: number;
    mine: boolean;
    author: string;
    kind: 'text' | 'phone';
    body: string | null;
    phone: string | null;
    warning: boolean;
    time: string;
    read: boolean;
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
        id: number | null;
        title: string;
        photo: string | null;
        status: Option;
    };
    conversation: ConversationSummary | null;
    party_id: number;
    my_rating: Option | null;
    blocked: boolean;
};

export type Reputation = {
    good: number;
    no_show: number;
};

export type BlockedPerson = {
    id: number;
    name: string;
};

export type ReceivedInterest = InterestSummary & {
    requester: string;
    reputation: Reputation;
};

export type SentInterest = InterestSummary & { donor: string | null };

export type Operator = {
    name: string | null;
    tax_id: string | null;
    address: string | null;
    email: string | null;
};

export type AccountSummary = {
    id: number;
    name: string;
    email: string;
    is_admin: boolean;
    suspended: boolean;
};

export type ModerationItem = {
    id: number;
    title: string;
    photo: string | null;
    review: Option;
    donor: AccountSummary;
};

export type PendingItem = ModerationItem & {
    description: string;
    locality: string | null;
    note: string | null;
    previous_removal: string | null;
    created: string;
    version: string;
};

export type OpenReport = {
    id: number;
    reason: string;
    details: string | null;
    created: string;
    reporter: AccountSummary;
    item: ModerationItem | null;
    user: AccountSummary | null;
    conversation: { title: string; user: AccountSummary | null } | null;
};

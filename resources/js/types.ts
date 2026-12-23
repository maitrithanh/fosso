export interface SharedProps {
    auth: { id: number; name: string; email: string; isAdmin: boolean; verified: boolean } | null;
    /** Không có ở trang lỗi nằm ngoài nhóm route web, ví dụ 404. */
    flash?: { status: string | null; success: string | null; error: string | null };
    [key: string]: unknown;
}

interface Person {
    id: number;
    name: string;
    email: string;
}

export interface Log {
    id: number;
    event: string;
    meta: Record<string, unknown> | null;
    ip: string | null;
    userAgent: string | null;
    createdAt: string;
    user: Person | null;
    actor: Person | null;
    client: { id: string; name: string } | null;
}

export interface LoginSession {
    id: string;
    ip: string | null;
    userAgent: string | null;
    lastSeenAt: string;
    createdAt: string;
    current: boolean;
    apps: string[];
}

export interface User extends Person {
    isAdmin: boolean;
    verified: boolean;
    twoFactor: boolean;
    lockedAt: string | null;
    lastLoginAt: string | null;
    createdAt: string;
}

export interface Client {
    id: string;
    name: string;
    confidential: boolean;
    homeUrl: string | null;
    redirectUris: string[];
    postLogoutRedirectUris: string[];
    backchannelLogoutUri: string | null;
    skipConsent: boolean;
    createdAt: string;
}

export interface Page<T> {
    data: T[];
    prev_page_url: string | null;
    next_page_url: string | null;
    from: number | null;
    to: number | null;
    total?: number;
}

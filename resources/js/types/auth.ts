export type User = {
    id: string;
    name: string;
    first_name?: string | null;
    last_name?: string | null;
    email: string;
    pending_email?: string | null;
    job_title?: string | null;
    timezone?: string | null;
    avatar?: string;
    email_verified_at: string | null;
    two_factor_enabled?: boolean;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type Team = {
    id: string;
    name: string;
    is_suspended: boolean;
};

export type Auth = {
    user: User;
    currentTeam: Team | null;
    teams: Team[];
};

export type Passkey = {
    id: string;
    name: string;
    authenticator: string | null;
    created_at_diff: string;
    last_used_at_diff: string | null;
};

export type TwoFactorSetupData = {
    svg: string;
    url: string;
};

export type TwoFactorSecretKey = {
    secretKey: string;
};

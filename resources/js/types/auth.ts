export type User = { id: number; name: string };
export type UserRole = 'user' | 'management' | 'superadmin';

export type Auth = {
    user: User | null;
    viewAs: Exclude<UserRole, 'superadmin'> | null;
    effectiveRole: UserRole | null;
};

/* @chisel-passkeys */
export type Passkey = {
    id: number;
    name: string;
    authenticator: string | null;
    created_at_diff: string;
    last_used_at_diff: string | null;
};
/* @end-chisel-passkeys */

export type TwoFactorConfigContent = {
    title: string;
    description: string;
    buttonText: string;
};

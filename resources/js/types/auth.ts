import type { AuthUser } from './shared';

export type User = AuthUser;

export type Auth = {
    user: AuthUser | null;
};
